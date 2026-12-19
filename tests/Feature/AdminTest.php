<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\AparNotification;
use App\Notifications\SetPasswordNotification;
use App\Services\EmployeeImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminTest extends TestCase
{
    private function xlsx(array $rows): UploadedFile
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray(array_merge([EmployeeImport::HEADERS], $rows), null, 'A1', true);
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        (new Xlsx($book))->save($path);

        return new UploadedFile($path, 'employees.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_import_is_all_or_nothing(): void
    {
        $file = $this->xlsx([
            ['N1', 'New Person', 'new1@example.gov.in', '9876543210', 'Assistant', 'ICCR Headquarters, New Delhi', 'DIR1', 'DDG1'],
            ['N2', 'Bad Designation', 'new2@example.gov.in', '', 'Astronaut', 'ICCR Headquarters, New Delhi', '', ''],
            ['N3', 'Dup Email', 'new1@example.gov.in', '', 'Assistant', 'ICCR Headquarters, New Delhi', '', ''],
            ['N4', 'Junior RO', 'new4@example.gov.in', '', 'Director', 'ICCR Headquarters, New Delhi', 'E2', ''],
            ['N5', 'Bad<script>', 'new5@example.gov.in', '12', 'Assistant', 'Nowhere', 'GHOST', ''],
        ]);
        $this->actingAs($this->admin)->post(route('admin.import.upload'), ['file' => $file])->assertSessionHas('import_errors');
        $this->assertFalse(User::whereIn('employee_code', ['N1', 'N2', 'N3', 'N4', 'N5'])->exists());
        $errors = session('import_errors');
        $this->assertGreaterThanOrEqual(6, count($errors));
    }

    public function test_valid_import_creates_and_updates(): void
    {
        $file = $this->xlsx([
            ['N1', 'New Person', 'new1@example.gov.in', '+919876543210', 'Assistant', 'ICCR Headquarters, New Delhi', 'N2', 'DDG1'],
            ['N2', 'New Officer', 'new2@example.gov.in', '', 'Director', 'ICCR Headquarters, New Delhi', '', ''],
            ['E1', 'Priya Sharma Updated', 'e1@example.gov.in', '', 'Senior Programme Director', 'ICCR Headquarters, New Delhi', '', ''],
        ]);
        $this->actingAs($this->admin)->post(route('admin.import.upload'), ['file' => $file])->assertSessionHasNoErrors()->assertSessionMissing('import_errors');
        $n1 = User::where('employee_code', 'N1')->firstOrFail();
        $this->assertSame(User::where('employee_code', 'N2')->value('id'), $n1->default_reporting_officer_id);
        $this->assertNull($n1->password);
        $this->assertSame('Priya Sharma Updated', $this->emp->fresh()->name);
        $this->assertSame(Role::Employee, $this->emp->fresh()->role);
        Notification::assertSentTo($n1, SetPasswordNotification::class);
        Notification::assertNotSentTo($this->emp, SetPasswordNotification::class);
    }

    public function test_import_rejects_wrong_file_and_headers(): void
    {
        $this->actingAs($this->admin)->post(route('admin.import.upload'), ['file' => UploadedFile::fake()->create('x.csv', 2, 'text/csv')])->assertSessionHasErrors('file');
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([['code', 'name']], null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        (new Xlsx($book))->save($path);
        $this->actingAs($this->admin)->post(route('admin.import.upload'), ['file' => new UploadedFile($path, 'a.xlsx', null, null, true)])->assertSessionHas('import_errors');
    }

    public function test_super_admin_creates_login_with_validation(): void
    {
        $base = ['employee_code' => 'NEW-9', 'name' => 'Kavita Das', 'email' => 'Kavita.Das@Example.gov.in', 'mobile' => '',
            'designation_id' => $this->asst->designation_id, 'office_id' => $this->asst->office_id, 'role' => 'employee',
            'default_reporting_officer_id' => $this->dir->id, 'default_reviewing_officer_id' => $this->ddg->id, 'is_active' => '1'];

        $this->actingAs($this->admin)->post(route('super.users.store'), $base)->assertForbidden();
        $this->actingAs($this->super)->post(route('super.users.store'), ['email' => 'e1@example.gov.in'] + $base)->assertSessionHasErrors('email');
        $this->actingAs($this->super)->post(route('super.users.store'), ['role' => 'god'] + $base)->assertSessionHasErrors('role');
        $this->actingAs($this->super)->post(route('super.users.store'), ['default_reporting_officer_id' => $this->emp->id, 'designation_id' => $this->ddg->designation_id] + $base)
            ->assertSessionHasErrors('default_reporting_officer_id');
        $this->assertFalse(User::where('employee_code', 'NEW-9')->exists()); // failed seniority check left nothing behind

        $this->actingAs($this->super)->post(route('super.users.store'), $base)->assertSessionHasNoErrors();
        $u = User::where('employee_code', 'NEW-9')->firstOrFail();
        $this->assertSame('kavita.das@example.gov.in', $u->email);
        Notification::assertSentTo($u, SetPasswordNotification::class);
    }

    public function test_last_super_admin_cannot_be_demoted_and_busy_officer_cannot_be_deactivated(): void
    {
        $apar = $this->submittedApar();
        $data = fn (User $u, array $o = []) => array_merge(['employee_code' => $u->employee_code, 'name' => $u->name, 'email' => $u->email,
            'designation_id' => $u->designation_id, 'office_id' => $u->office_id, 'role' => $u->role->value, 'is_active' => '1'], $o);

        $this->actingAs($this->super)->put(route('super.users.update', $this->super), $data($this->super, ['role' => 'employee']))->assertSessionHasErrors('role');
        $this->actingAs($this->super)->put(route('super.users.update', $this->ddg), $data($this->ddg, ['is_active' => '0']))->assertSessionHasErrors('is_active');
    }

    public function test_designation_and_office_masters(): void
    {
        $this->actingAs($this->super)->post(route('super.designations.store'), ['name' => 'Cultural Attaché', 'service_group' => 'A', 'level' => 60, 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($this->super)->post(route('super.designations.store'), ['name' => 'Assistant', 'service_group' => 'C', 'level' => 20, 'is_active' => '1'])->assertSessionHasErrors('name');
        $this->actingAs($this->super)->post(route('super.designations.store'), ['name' => 'X<script>', 'service_group' => 'Z', 'level' => 500, 'is_active' => '1'])->assertSessionHasErrors(['name', 'service_group', 'level']);
        $this->actingAs($this->super)->post(route('super.offices.store'), ['name' => 'Indian Cultural Centre, Tokyo', 'type' => 'mission', 'city' => 'Tokyo', 'country' => 'Japan', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($this->super)->put(route('super.offices.update', $this->emp->office), ['name' => $this->emp->office->name, 'type' => 'headquarters', 'country' => 'India', 'is_active' => '0'])->assertSessionHasErrors('is_active');
    }

    public function test_cycle_validation(): void
    {
        $ok = ['name' => '2026-27', 'period_from' => '2026-04-01', 'period_to' => '2027-03-31', 'self_appraisal_due' => '2027-04-30',
            'reporting_due' => '2027-05-31', 'reviewing_due' => '2027-06-30', 'admin_due' => '2027-07-15', 'reviewing_enabled' => '1',
            'representation_enabled' => '1', 'representation_days' => '15', 'reminder_days' => '7, 2', 'status' => 'draft'];
        $this->actingAs($this->admin)->post(route('admin.cycles.store'), ['name' => '2026-28'] + $ok)->assertSessionHasErrors('name');
        $this->actingAs($this->admin)->post(route('admin.cycles.store'), ['reporting_due' => '2027-04-01'] + $ok)->assertSessionHasErrors('reporting_due');
        $this->actingAs($this->admin)->post(route('admin.cycles.store'), ['status' => 'active'] + $ok)->assertSessionHasErrors('status'); // 2025-26 already active
        $this->actingAs($this->admin)->post(route('admin.cycles.store'), ['reminder_days' => '7;x'] + $ok)->assertSessionHasErrors('reminder_days');
        $this->actingAs($this->admin)->post(route('admin.cycles.store'), $ok)->assertSessionHasNoErrors();
    }

    public function test_grade_band_validation(): void
    {
        $this->actingAs($this->admin)->put(route('admin.grade-bands.update'), ['bands' => [['label' => 'Good', 'min_score' => '5'], ['label' => 'Great', 'min_score' => '8']]])
            ->assertSessionHasErrors('bands');
        $this->actingAs($this->admin)->put(route('admin.grade-bands.update'), ['bands' => [['label' => 'Good', 'min_score' => '0'], ['label' => 'good', 'min_score' => '8']]])
            ->assertSessionHasErrors();
        $this->actingAs($this->admin)->put(route('admin.grade-bands.update'), ['bands' => [['label' => 'Fair', 'min_score' => '0'], ['label' => 'Great', 'min_score' => '8'], ['label' => null, 'min_score' => null]]])
            ->assertSessionHasNoErrors();
    }

    public function test_pages_render(): void
    {
        $this->submittedApar();
        foreach (['admin.monitor', 'admin.cycles.index', 'admin.cycles.create', 'admin.forms.index', 'admin.forms.create', 'admin.grade-bands.edit', 'admin.import.show', 'admin.archive',
            'super.users.index', 'super.users.create', 'super.designations.index', 'super.offices.index', 'super.reassign.index', 'super.audit', 'super.verify', 'dashboard', 'password.edit'] as $r) {
            $this->actingAs($this->super)->get(route($r))->assertOk();
        }
        $this->actingAs($this->super)->get(route('admin.import.template'))->assertOk();
        $this->actingAs($this->ddg)->get(route('dashboard'))->assertOk()->assertSee('Priya Sharma');
    }

    public function test_reminders_are_sent_for_overdue(): void
    {
        $apar = $this->submittedApar();
        $this->travel(25)->days();
        $this->actingAs($this->admin)->post(route('admin.reminders'))->assertSessionHas('status', 'Reminder emails queued: 1.');
        Notification::assertSentTo($this->ddg, AparNotification::class);
    }

    public function test_admin_cannot_change_admin_section_accounts_by_upload(): void
    {
        $file = $this->xlsx([
            ['SA1', 'Super Admin', 'attacker@example.gov.in', '', 'Director', 'ICCR Headquarters, New Delhi', '', ''],
        ]);
        $this->actingAs($this->admin)->post(route('admin.import.upload'), ['file' => $file])->assertSessionHas('import_errors');
        $this->assertSame('sa1@example.gov.in', $this->super->fresh()->email);
    }

    public function test_login_page_shows_captcha(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Security code')->assertSee(route('captcha'), false);
    }
}
