<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Designation;
use App\Models\Office;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

/**
 * Employee upload from the Excel template.
 *
 * All-or-nothing: every row is validated first (including duplicates inside the file and officer codes
 * that refer to other rows). If any row has an error, nothing is written and the full error list is shown.
 * New employees get a "set your password" email; existing employees (same code) are updated, never their role.
 */
class EmployeeImport
{
    public const HEADERS = [
        'employee_code', 'name', 'email', 'mobile', 'designation', 'office',
        'reporting_officer_code', 'reviewing_officer_code',
    ];

    public const MAX_ROWS = 5000;

    public static function template(): string
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Employees');
        foreach (self::HEADERS as $i => $h) {
            $sheet->setCellValue([$i + 1, 1], $h);
            $sheet->getColumnDimensionByColumn($i + 1)->setWidth(26);
        }
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $sheet->getStyle('A1:H1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCE6F1');
        $sheet->setCellValueExplicit('A2', 'ICCR-0001', DataType::TYPE_STRING);
        $sheet->fromArray(['Sample Name', 'sample.name@iccr.gov.in', '9876543210', Designation::where('is_active', true)->value('name') ?? 'Programme Officer', Office::where('is_active', true)->value('name') ?? 'ICCR Headquarters, New Delhi', '', ''], null, 'B2');
        $sheet->getStyle('A:H')->getNumberFormat()->setFormatCode('@');

        $help = $book->createSheet()->setTitle('Instructions');
        $help->fromArray([
            ['Column', 'Rule'],
            ['employee_code', 'Required. 2–30 characters: letters, digits, - and /. Unique. If it already exists, that employee is updated.'],
            ['name', 'Required. Letters, spaces, dot, apostrophe, hyphen. Max 150.'],
            ['email', 'Required. Unique official email.'],
            ['mobile', 'Optional. 10–15 digits, may start with +.'],
            ['designation', 'Required. Must match an active designation exactly (see list below).'],
            ['office', 'Required. Must match an active office exactly (see list below).'],
            ['reporting_officer_code', 'Optional. Employee code of the default Reporting Officer (in the portal or in this file). Must be senior.'],
            ['reviewing_officer_code', 'Optional. Employee code of the default Reviewing Officer. Must not be junior to the RO.'],
            ['', 'Delete the sample row before uploading. Upload is all-or-nothing: fix every error shown, then upload again.'],
            ['', ''],
            ['Active designations', ''],
        ], null, 'A1');
        $r = 13;
        foreach (Designation::where('is_active', true)->orderBy('name')->pluck('name') as $d) {
            $help->setCellValue("A{$r}", $d);
            $r++;
        }
        $r++;
        $help->setCellValue("A{$r}", 'Active offices');
        $r++;
        foreach (Office::where('is_active', true)->orderBy('name')->pluck('name') as $o) {
            $help->setCellValue("A{$r}", $o);
            $r++;
        }
        $help->getColumnDimension('A')->setWidth(40);
        $help->getColumnDimension('B')->setWidth(110);
        $book->setActiveSheetIndex(0);

        $tmp = tempnam(sys_get_temp_dir(), 'tpl');
        (new XlsxWriter($book))->save($tmp);
        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    /**
     * @return array{ok:bool, errors:array<int,string>, created:int, updated:int}
     */
    public static function import(string $path, User $by): array
    {
        $reader = new Xlsx;
        $reader->setReadDataOnly(true);
        try {
            $book = $reader->load($path);
        } catch (\Throwable) {
            return ['ok' => false, 'errors' => ['The file could not be read. Use the .xlsx template downloaded from this page.'], 'created' => 0, 'updated' => 0];
        }
        $rows = $book->getSheet(0)->toArray(null, false, false, false);
        if (! $rows) {
            return ['ok' => false, 'errors' => ['The file is empty.'], 'created' => 0, 'updated' => 0];
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_slice($rows[0], 0, count(self::HEADERS)));
        if ($header !== self::HEADERS) {
            return ['ok' => false, 'errors' => ['The column headings do not match the template. Expected: '.implode(', ', self::HEADERS).'.'], 'created' => 0, 'updated' => 0];
        }

        $designations = Designation::where('is_active', true)->get()->keyBy(fn ($d) => mb_strtolower($d->name));
        $offices = Office::where('is_active', true)->get()->keyBy(fn ($o) => mb_strtolower($o->name));

        $errors = [];
        $records = [];
        $codesInFile = [];
        $emailsInFile = [];

        foreach (array_slice($rows, 1) as $i => $raw) {
            $line = $i + 2;
            $raw = array_slice(array_pad($raw, count(self::HEADERS), null), 0, count(self::HEADERS));
            $row = array_combine(self::HEADERS, array_map(fn ($v) => $v === null ? '' : trim((string) $v), $raw));
            if (implode('', $row) === '') {
                continue; // blank line
            }
            if (count($records) >= self::MAX_ROWS) {
                $errors[] = 'The file has more than '.self::MAX_ROWS.' rows. Split it into smaller files.';
                break;
            }
            $row['email'] = mb_strtolower($row['email']);

            $existing = User::where('employee_code', $row['employee_code'])->first();
            // Only the Super Admin may change the details (e.g. email) of Admin Section / Super Admin accounts,
            // otherwise an Admin could redirect a Super Admin's password-reset email to themselves.
            if ($existing && $existing->role !== Role::Employee && ! $by->isSuperAdmin()) {
                $errors[] = "Row {$line}: {$row['employee_code']} has an Admin Section role. Only the Super Admin can change this person's details.";
            }
            $v = Validator::make($row, [
                'employee_code' => ['required', 'string', 'min:2', 'max:30', 'regex:/^[A-Za-z0-9\-\/]+$/'],
                'name' => ['required', 'string', 'min:2', 'max:150', "regex:/^[\pL\s.'\-]+$/u"],
                'email' => ['required', 'string', 'max:191', 'email:rfc', Rule::unique('users', 'email')->ignore($existing?->id)],
                'mobile' => ['nullable', 'regex:/^\+?[0-9]{10,15}$/'],
                'designation' => ['required', 'string', 'max:150'],
                'office' => ['required', 'string', 'max:150'],
                'reporting_officer_code' => ['nullable', 'string', 'max:30'],
                'reviewing_officer_code' => ['nullable', 'string', 'max:30'],
            ]);
            foreach ($v->errors()->all() as $msg) {
                $errors[] = "Row {$line}: {$msg}";
            }

            $code = mb_strtolower($row['employee_code']);
            if (isset($codesInFile[$code])) {
                $errors[] = "Row {$line}: employee code {$row['employee_code']} also appears in row {$codesInFile[$code]}.";
            }
            $codesInFile[$code] = $line;
            if ($row['email'] !== '' && isset($emailsInFile[$row['email']])) {
                $errors[] = "Row {$line}: email {$row['email']} also appears in row {$emailsInFile[$row['email']]}.";
            }
            $emailsInFile[$row['email']] = $line;

            $designation = $designations[mb_strtolower($row['designation'])] ?? null;
            if ($row['designation'] !== '' && ! $designation) {
                $errors[] = "Row {$line}: designation \"{$row['designation']}\" is not an active designation.";
            }
            $office = $offices[mb_strtolower($row['office'])] ?? null;
            if ($row['office'] !== '' && ! $office) {
                $errors[] = "Row {$line}: office \"{$row['office']}\" is not an active office.";
            }

            $records[] = ['line' => $line, 'row' => $row, 'existing' => $existing, 'designation' => $designation, 'office' => $office];
        }

        if (! $records && ! $errors) {
            $errors[] = 'The file has no employee rows.';
        }

        // Officer codes: must exist in the portal or in this file, be active, not the employee, and be senior.
        $levelOf = [];
        foreach ($records as $r) {
            if ($r['designation']) {
                $levelOf[mb_strtolower($r['row']['employee_code'])] = $r['designation']->level;
            }
        }
        foreach ($records as $r) {
            $row = $r['row'];
            $empLevel = $r['designation']?->level;
            $roLevel = null;
            foreach (['reporting_officer_code' => 'Reporting Officer', 'reviewing_officer_code' => 'Reviewing Officer'] as $col => $label) {
                $oc = $row[$col];
                if ($oc === '') {
                    continue;
                }
                if (mb_strtolower($oc) === mb_strtolower($row['employee_code'])) {
                    $errors[] = "Row {$r['line']}: an employee cannot be their own {$label}.";

                    continue;
                }
                $level = $levelOf[mb_strtolower($oc)] ?? null;
                if ($level === null) {
                    $officer = User::with('designation')->where('employee_code', $oc)->first();
                    if (! $officer || ! $officer->is_active) {
                        $errors[] = "Row {$r['line']}: {$label} code {$oc} is not an active employee in the portal or in this file.";

                        continue;
                    }
                    $level = $officer->designation->level;
                }
                if ($empLevel !== null && $level <= $empLevel) {
                    $errors[] = "Row {$r['line']}: {$label} {$oc} must hold a more senior designation than the employee.";
                }
                if ($col === 'reporting_officer_code') {
                    $roLevel = $level;
                } elseif ($roLevel !== null && $level < $roLevel) {
                    $errors[] = "Row {$r['line']}: Reviewing Officer {$oc} must not be junior to the Reporting Officer.";
                }
            }
            if ($row['reporting_officer_code'] !== '' && mb_strtolower($row['reporting_officer_code']) === mb_strtolower($row['reviewing_officer_code'])) {
                $errors[] = "Row {$r['line']}: Reporting and Reviewing Officer must be different.";
            }
        }

        if ($errors) {
            return ['ok' => false, 'errors' => array_values(array_unique($errors)), 'created' => 0, 'updated' => 0];
        }

        $created = 0;
        $updated = 0;
        $newUsers = [];
        DB::transaction(function () use ($records, &$created, &$updated, &$newUsers) {
            $ids = [];
            foreach ($records as $r) {
                $row = $r['row'];
                $user = $r['existing'] ?? new User;
                $user->fill([
                    'employee_code' => $row['employee_code'],
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'mobile' => $row['mobile'] !== '' ? $row['mobile'] : null,
                    'designation_id' => $r['designation']->id,
                    'office_id' => $r['office']->id,
                ]);
                if (! $user->exists) {
                    $user->is_active = true;
                    $created++;
                    $newUsers[] = $user;
                } else {
                    $updated++;
                }
                $user->save();
                $ids[mb_strtolower($row['employee_code'])] = $user->id;
            }
            foreach ($records as $r) {
                $row = $r['row'];
                $user = User::find($ids[mb_strtolower($row['employee_code'])]);
                $resolve = fn (string $c) => $c === '' ? null : ($ids[mb_strtolower($c)] ?? User::where('employee_code', $c)->value('id'));
                $user->default_reporting_officer_id = $resolve($row['reporting_officer_code']);
                $user->default_reviewing_officer_id = $resolve($row['reviewing_officer_code']);
                $user->save();
            }
        });

        foreach ($newUsers as $u) {
            try {
                Password::broker()->sendResetLink(['email' => $u->email]);
            } catch (\Throwable $e) {
                report($e); // account exists; Super Admin can resend the link
            }
        }
        Audit::log('employees.imported', "Excel import: {$created} created, {$updated} updated", null, ['created' => $created, 'updated' => $updated], $by->id);

        return ['ok' => true, 'errors' => [], 'created' => $created, 'updated' => $updated];
    }
}
