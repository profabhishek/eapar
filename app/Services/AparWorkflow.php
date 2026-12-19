<?php

namespace App\Services;

use App\Enums\AparStage;
use App\Enums\FieldStage;
use App\Enums\Role;
use App\Enums\TransferStatus;
use App\Models\Apar;
use App\Models\AparCycle;
use App\Models\AparTransfer;
use App\Models\Representation;
use App\Models\User;
use App\Notifications\AparNotification;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Every change of an APAR's state goes through this class.
 *
 * Each method locks the APAR row (SELECT … FOR UPDATE) inside a transaction and re-checks the stage
 * and the acting person, so double clicks, two tabs or two officers acting at once can never
 * produce an invalid state.
 */
class AparWorkflow
{
    public function __construct(private AparPdf $pdf) {}

    /* ------------------------------------------------------------------ initiation */

    /**
     * Create APARs for the given employees in a cycle.
     *
     * @return array{created:int, skipped:array<int,string>}
     */
    public function initiate(AparCycle $cycle, Collection $employees, User $by): array
    {
        if (! $cycle->isActive()) {
            throw ValidationException::withMessages(['cycle' => 'APARs can only be initiated in an active cycle.']);
        }

        $created = 0;
        $skipped = [];

        foreach ($employees as $employee) {
            $employee->loadMissing(['designation.formTemplate', 'office']);
            $template = $employee->designation?->formTemplate;

            if (! $employee->is_active) {
                $skipped[] = "{$employee->employee_code} {$employee->name}: inactive";

                continue;
            }
            if (! $template || ! $template->is_active) {
                $skipped[] = "{$employee->employee_code} {$employee->name}: no active APAR form for designation \"{$employee->designation?->name}\"";

                continue;
            }
            $snapshot = $template->toSnapshot();
            if ($snapshot['grading'] === [] || $snapshot['bands'] === []) {
                $skipped[] = "{$employee->employee_code} {$employee->name}: form \"{$template->name}\" has no grading parameters or grade bands";

                continue;
            }

            $made = DB::transaction(function () use ($cycle, $employee, $template, $snapshot) {
                if (Apar::where('apar_cycle_id', $cycle->id)->where('employee_id', $employee->id)->lockForUpdate()->exists()) {
                    return false;
                }
                $apar = new Apar;
                $apar->reference = (string) Str::uuid();
                $apar->apar_cycle_id = $cycle->id;
                $apar->employee_id = $employee->id;
                $apar->form_template_id = $template->id;
                $apar->form_snapshot = $snapshot;
                $apar->employee_designation = $employee->designation->name;
                $apar->employee_office = $employee->office->name;
                $apar->reporting_officer_id = $this->usableDefault($employee, $employee->default_reporting_officer_id);
                $apar->reviewing_officer_id = $cycle->reviewing_enabled
                    ? $this->usableDefault($employee, $employee->default_reviewing_officer_id, $apar->reporting_officer_id)
                    : null;
                $apar->stage = AparStage::SelfAppraisal;
                $apar->save();

                return $apar;
            });

            if ($made === false) {
                $skipped[] = "{$employee->employee_code} {$employee->name}: already has an APAR in {$cycle->name}";

                continue;
            }
            $created++;
            $employee->notify(new AparNotification(
                "APAR {$cycle->name}: please fill your self-appraisal",
                ["Your APAR for {$cycle->name} has been opened.", 'Please complete your self-appraisal by '.$cycle->self_appraisal_due->format('d M Y').'.'],
                'Open e-APAR', route('apars.show', $made)
            ));
        }

        Audit::log('apar.initiated', "Initiated {$created} APAR(s) in cycle {$cycle->name}; skipped ".count($skipped), $cycle, ['created' => $created, 'skipped' => count($skipped)], $by->id);

        return ['created' => $created, 'skipped' => $skipped];
    }

    private function usableDefault(User $employee, ?int $officerId, ?int $notId = null): ?int
    {
        if (! $officerId || $officerId === $employee->id || $officerId === $notId) {
            return null;
        }
        $officer = User::with('designation')->find($officerId);

        return $officer && $officer->is_active ? $officer->id : null;
    }

    /* ------------------------------------------------------------------ officer choice rules */

    /**
     * Check a proposed RO/RVO pair for an APAR. Returns [ro, rvo] users.
     *
     * @throws ValidationException
     */
    public function checkOfficers(Apar $apar, mixed $roId, mixed $rvoId, bool $required): array
    {
        $needsRvo = $apar->cycle->reviewing_enabled;
        $v = Validator::make(
            ['reporting_officer_id' => $roId, 'reviewing_officer_id' => $rvoId],
            [
                'reporting_officer_id' => [$required ? 'required' : 'nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
                'reviewing_officer_id' => $needsRvo
                    ? [$required ? 'required' : 'nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)]
                    : ['prohibited'],
            ],
            ['prohibited' => 'Reviewing Officer stage is switched off for this cycle.'],
            ['reporting_officer_id' => 'Reporting Officer', 'reviewing_officer_id' => 'Reviewing Officer']
        );
        $v->validate();

        $employee = $apar->employee->loadMissing('designation');
        $ro = $roId ? User::with('designation')->find((int) $roId) : null;
        $rvo = ($needsRvo && $rvoId) ? User::with('designation')->find((int) $rvoId) : null;

        $errors = [];
        if ($ro && $ro->id === $employee->id) {
            $errors['reporting_officer_id'] = 'You cannot be your own Reporting Officer.';
        }
        if ($rvo && $rvo->id === $employee->id) {
            $errors['reviewing_officer_id'] = 'You cannot be your own Reviewing Officer.';
        }
        if ($ro && $rvo && $ro->id === $rvo->id) {
            $errors['reviewing_officer_id'] = 'Reporting and Reviewing Officer must be different persons.';
        }
        if ($ro && $ro->designation->level <= $employee->designation->level) {
            $errors['reporting_officer_id'] = 'The Reporting Officer must hold a more senior designation than the employee.';
        }
        if ($ro && $rvo && $rvo->designation->level < $ro->designation->level) {
            $errors['reviewing_officer_id'] = 'The Reviewing Officer must not be junior to the Reporting Officer.';
        }
        if ($rvo && ! $ro && $rvo->designation->level <= $employee->designation->level) {
            $errors['reviewing_officer_id'] = 'The Reviewing Officer must hold a more senior designation than the employee.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [$ro, $rvo];
    }

    /* ------------------------------------------------------------------ employee */

    public function saveSelfAppraisal(Apar $apar, User $user, array $answers, mixed $roId, mixed $rvoId, bool $submit): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($user, $answers, $roId, $rvoId, $submit) {
            $this->expectStage($a, AparStage::SelfAppraisal);
            $this->expectActor($a->employee_id === $user->id);
            $this->expectCycleOpen($a);

            $clean = DynamicForm::validate($a->fieldsFor(FieldStage::Employee->value), $answers, $submit);
            [$ro, $rvo] = $this->checkOfficers($a, $roId, $rvoId, $submit);

            $a->employee_data = $clean;
            $a->reporting_officer_id = $ro?->id;
            $a->reviewing_officer_id = $rvo?->id;

            if ($submit) {
                $a->stage = AparStage::Reporting;
                $a->self_submitted_at = now();
                $a->return_remark = null;
            }
            $a->save();

            Audit::log($submit ? 'apar.self_submitted' : 'apar.self_saved', ($submit ? 'Submitted' : 'Saved draft of').' self-appraisal', $a);
            if ($submit) {
                $ro->notify(new AparNotification(
                    "APAR of {$a->employee->name} is pending with you",
                    ["{$a->employee->name} ({$a->employee_designation}) has submitted the self-appraisal for {$a->cycle->name} and selected you as Reporting Officer.",
                        'If this employee did not report to you, open the APAR and use "Transfer" to send it to the correct officer.',
                        'Due date: '.$a->cycle->reporting_due->format('d M Y').'.'],
                    'Open APAR', route('apars.show', $a)
                ));
            }

            return $a;
        });
    }

    /* ------------------------------------------------------------------ reporting officer */

    public function saveReporting(Apar $apar, User $user, array $input, bool $submit): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($user, $input, $submit) {
            $this->expectStage($a, AparStage::Reporting);
            $this->expectActor($a->reporting_officer_id === $user->id);
            $this->expectNoPendingTransfer($a);

            $fixed = $this->validateOfficerFixedFields($input, $submit, 'reporting');
            $custom = DynamicForm::validate($a->fieldsFor(FieldStage::Reporting->value), $input['answers'] ?? [], $submit);
            $grades = Grading::validate($a->grading(), $input['grades'] ?? [], $submit);

            $a->reporting_data = $fixed + ['custom' => $custom];
            $a->reporting_grades = $grades;

            if ($submit) {
                $a->reporting_score = Grading::overall($a->grading(), $grades);
                $a->reporting_submitted_at = now();
                $a->return_remark = null;
                $a->stage = ($a->cycle->reviewing_enabled && $a->reviewing_officer_id) ? AparStage::Reviewing : AparStage::AdminReview;
            }
            $a->save();

            Audit::log($submit ? 'apar.reporting_submitted' : 'apar.reporting_saved', ($submit ? 'Submitted' : 'Saved draft of')." Reporting Officer assessment for {$a->employee->name}", $a);

            if ($submit && $a->stage === AparStage::Reviewing) {
                $a->reviewingOfficer->notify(new AparNotification(
                    "APAR of {$a->employee->name} is pending for your review",
                    ["The Reporting Officer has completed the assessment of {$a->employee->name} ({$a->employee_designation}) for {$a->cycle->name}.",
                        'Due date: '.$a->cycle->reviewing_due->format('d M Y').'.'],
                    'Open APAR', route('apars.show', $a)
                ));
            } elseif ($submit) {
                $this->notifyAdmins($a, "APAR of {$a->employee->name} is ready for acceptance");
            }

            return $a;
        });
    }

    /** Built-in fields every Reporting / Reviewing Officer fills. */
    private function validateOfficerFixedFields(array $input, bool $final, string $who): array
    {
        $req = $final ? 'required' : 'nullable';
        if ($who === 'reporting') {
            $data = Validator::make($input, [
                'pen_picture' => [$req, 'string', 'max:1500', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', function ($attr, $value, $fail) {
                    if (is_string($value) && str_word_count($value) > 150) {
                        $fail('The pen picture must not exceed 150 words.');
                    }
                }],
                'integrity' => [$req, Rule::in(['beyond_doubt', 'doubtful'])],
                'integrity_note' => [Rule::requiredIf($final && ($input['integrity'] ?? null) === 'doubtful'), 'nullable', 'string', 'max:1000'],
                'fitness' => [$req, Rule::in(['fit', 'not_yet_fit', 'not_applicable'])],
            ], [], [
                'pen_picture' => 'pen picture', 'integrity_note' => 'integrity details', 'fitness' => 'fitness for promotion',
            ])->validate();

            return [
                'pen_picture' => $data['pen_picture'] ?? null,
                'integrity' => $data['integrity'] ?? null,
                'integrity_note' => ($data['integrity'] ?? null) === 'doubtful' ? ($data['integrity_note'] ?? null) : null,
                'fitness' => $data['fitness'] ?? null,
            ];
        }

        $data = Validator::make($input, [
            'agree' => [$req, Rule::in(['yes', 'no'])],
            'remarks' => [$req, 'string', 'max:2000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',
                Rule::when($final && ($input['agree'] ?? null) === 'no', ['min:20'])],
        ], ['remarks.min' => 'When you modify the Reporting Officer\'s grades, give the reason in at least 20 characters.'],
            ['agree' => 'agreement with Reporting Officer', 'remarks' => 'remarks'])->validate();

        return ['agree' => $data['agree'] ?? null, 'remarks' => $data['remarks'] ?? null];
    }

    public function returnToEmployee(Apar $apar, User $user, string $remark): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($user, $remark) {
            $this->expectStage($a, AparStage::Reporting);
            $this->expectActor($a->reporting_officer_id === $user->id);
            $this->expectNoPendingTransfer($a);
            $remark = $this->validRemark($remark);

            $a->stage = AparStage::SelfAppraisal;
            $a->self_submitted_at = null;
            $a->return_remark = $remark;
            $a->save();

            Audit::log('apar.returned_to_employee', "Reporting Officer returned APAR to {$a->employee->name}", $a);
            $a->employee->notify(new AparNotification(
                'Your self-appraisal was returned for correction',
                ['Your Reporting Officer has returned your self-appraisal. Please read the remark, correct and submit again.'],
                'Open e-APAR', route('apars.show', $a)
            ));

            return $a;
        });
    }

    /* ------------------------------------------------------------------ reviewing officer */

    public function saveReviewing(Apar $apar, User $user, array $input, bool $submit): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($user, $input, $submit) {
            $this->expectStage($a, AparStage::Reviewing);
            $this->expectActor($a->reviewing_officer_id === $user->id);
            $this->expectNoPendingTransfer($a);

            $fixed = $this->validateOfficerFixedFields($input, $submit, 'reviewing');
            $custom = DynamicForm::validate($a->fieldsFor(FieldStage::Reviewing->value), $input['answers'] ?? [], $submit);

            if (($fixed['agree'] ?? null) === 'no') {
                $grades = Grading::validate($a->grading(), $input['grades'] ?? [], $submit);
            } else {
                $grades = $a->reporting_grades; // agreeing copies the RO grades exactly
            }

            $a->reviewing_data = $fixed + ['custom' => $custom];
            $a->reviewing_grades = $grades;

            if ($submit) {
                $a->reviewing_score = Grading::overall($a->grading(), $grades);
                $a->reviewing_submitted_at = now();
                $a->return_remark = null;
                $a->stage = AparStage::AdminReview;
            }
            $a->save();

            Audit::log($submit ? 'apar.reviewing_submitted' : 'apar.reviewing_saved', ($submit ? 'Submitted' : 'Saved draft of')." review for {$a->employee->name}", $a);
            if ($submit) {
                $this->notifyAdmins($a, "APAR of {$a->employee->name} is ready for acceptance");
            }

            return $a;
        });
    }

    public function returnToReporting(Apar $apar, User $user, string $remark): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($user, $remark) {
            $this->expectStage($a, AparStage::Reviewing);
            $this->expectActor($a->reviewing_officer_id === $user->id);
            $this->expectNoPendingTransfer($a);
            $remark = $this->validRemark($remark);

            $a->stage = AparStage::Reporting;
            $a->reporting_submitted_at = null;
            $a->reporting_score = null;
            $a->return_remark = $remark;
            $a->save();

            Audit::log('apar.returned_to_reporting', "Reviewing Officer returned APAR of {$a->employee->name} to Reporting Officer", $a);
            $a->reportingOfficer->notify(new AparNotification(
                "APAR of {$a->employee->name} returned to you",
                ['The Reviewing Officer has returned this APAR to you with a remark.'],
                'Open APAR', route('apars.show', $a)
            ));

            return $a;
        });
    }

    /* ------------------------------------------------------------------ administration */

    public function adminAccept(Apar $apar, User $admin): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($admin) {
            $this->expectStage($a, AparStage::AdminReview);
            $this->expectActor($admin->isAdmin() && $a->employee_id !== $admin->id);

            $grading = $a->grading();
            $grades = $a->reviewing_submitted_at ? $a->reviewing_grades : $a->reporting_grades;
            if (! Grading::isComplete($grading, $grades)) {
                throw ValidationException::withMessages(['workflow' => 'Grades are incomplete. Return the APAR to the officer.']);
            }
            $score = Grading::overall($grading, $grades);
            $a->final_score = $score;
            $a->final_grade = Grading::band($a->form_snapshot['bands'], $score);
            $a->accepted_at = now();
            $a->accepted_by = $admin->id;
            $a->disclosed_at = now();
            $a->return_remark = null;

            if ($a->cycle->representation_enabled) {
                $a->stage = AparStage::Disclosed;
                $a->representation_due = now()->addDays($a->cycle->representation_days)->toDateString();
                $a->save();
                Audit::log('apar.accepted', "Accepted and disclosed APAR of {$a->employee->name}", $a);
                $a->employee->notify(new AparNotification(
                    "Your APAR {$a->cycle->name} has been disclosed",
                    ['Your APAR has been accepted and is now open for you to see.',
                        'If you wish to make a representation, submit it by '.$a->representation_due->format('d M Y').'. After that date the APAR becomes final.'],
                    'View my APAR', route('apars.show', $a)
                ));
            } else {
                $a->save();
                Audit::log('apar.accepted', "Accepted APAR of {$a->employee->name}", $a);
                $this->finaliseLocked($a, 'Accepted; representation stage switched off for the cycle');
            }

            return $a;
        });
    }

    public function adminReturn(Apar $apar, User $admin, string $to, string $remark): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($admin, $to, $remark) {
            $this->expectStage($a, AparStage::AdminReview);
            $this->expectActor($admin->isAdmin() && $a->employee_id !== $admin->id);
            $remark = $this->validRemark($remark);

            if ($to === 'reviewing' && $a->reviewing_officer_id && $a->cycle->reviewing_enabled) {
                $a->stage = AparStage::Reviewing;
                $a->reviewing_submitted_at = null;
                $a->reviewing_score = null;
                $officer = $a->reviewingOfficer;
            } elseif ($to === 'reporting') {
                $a->stage = AparStage::Reporting;
                $a->reporting_submitted_at = null;
                $a->reporting_score = null;
                $a->reviewing_submitted_at = null;
                $a->reviewing_score = null;
                $officer = $a->reportingOfficer;
            } else {
                throw ValidationException::withMessages(['to' => 'Choose whom to return the APAR to.']);
            }
            $a->return_remark = $remark;
            $a->save();

            Audit::log('apar.admin_returned', "Administration returned APAR of {$a->employee->name} to the ".($to === 'reporting' ? 'Reporting' : 'Reviewing').' Officer', $a);
            $officer->notify(new AparNotification(
                "APAR of {$a->employee->name} returned by Administration",
                ['The Administration Section has returned this APAR to you with a remark.'],
                'Open APAR', route('apars.show', $a)
            ));

            return $a;
        });
    }

    /* ------------------------------------------------------------------ disclosure, representation */

    public function employeeAccept(Apar $apar, User $user): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($user) {
            $this->expectStage($a, AparStage::Disclosed);
            $this->expectActor($a->employee_id === $user->id);
            $this->finaliseLocked($a, 'Accepted by employee');

            return $a;
        });
    }

    public function submitRepresentation(Apar $apar, User $user, string $text): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($user, $text) {
            $this->expectStage($a, AparStage::Disclosed);
            $this->expectActor($a->employee_id === $user->id);
            if ($a->representation_due && now()->startOfDay()->gt($a->representation_due)) {
                throw ValidationException::withMessages(['representation' => 'The last date for representation has passed.']);
            }
            $data = Validator::make(['representation' => $text], [
                'representation' => ['required', 'string', 'min:20', 'max:5000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'],
            ])->validate();

            $rep = new Representation;
            $rep->apar_id = $a->id;
            $rep->representation = $data['representation'];
            $rep->submitted_at = now();
            $rep->status = 'pending';
            $rep->save();

            $a->stage = AparStage::Representation;
            $a->save();

            Audit::log('apar.representation_submitted', "{$a->employee->name} submitted a representation", $a);
            $this->notifyAdmins($a, "Representation received from {$a->employee->name}");

            return $a;
        });
    }

    public function decideRepresentation(Apar $apar, User $admin, array $input): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($admin, $input) {
            $this->expectStage($a, AparStage::Representation);
            $this->expectActor($admin->isAdmin() && $a->employee_id !== $admin->id);

            $data = Validator::make($input, [
                'outcome' => ['required', Rule::in(['upheld', 'modified'])],
                'decision' => ['required', 'string', 'min:10', 'max:5000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'],
                'revised_score' => ['exclude_unless:outcome,modified', 'required', 'numeric', 'decimal:0,2', 'min:1', 'max:10'],
            ], [], ['revised_score' => 'revised overall score'])->validate();

            $rep = $a->representation()->lockForUpdate()->firstOrFail();
            $rep->status = $data['outcome'];
            $rep->decision = $data['decision'];
            $rep->decided_by = $admin->id;
            $rep->decided_at = now();
            if ($data['outcome'] === 'modified') {
                $score = number_format((float) $data['revised_score'], 2, '.', '');
                $rep->revised_score = $score;
                $a->final_score = $score;
                $a->final_grade = Grading::band($a->form_snapshot['bands'], $score);
            }
            $rep->save();

            Audit::log('apar.representation_decided', "Representation of {$a->employee->name} decided: {$data['outcome']}", $a);
            $this->finaliseLocked($a, 'Representation decided ('.$data['outcome'].')');

            return $a;
        });
    }

    /** Scheduled: disclosed APARs whose representation window has closed become final. */
    public function finaliseExpired(): int
    {
        $count = 0;
        Apar::where('stage', AparStage::Disclosed->value)
            ->whereDate('representation_due', '<', now()->toDateString())
            ->pluck('id')
            ->each(function ($id) use (&$count) {
                $this->locked(Apar::findOrFail($id), function (Apar $a) use (&$count) {
                    if ($a->stage === AparStage::Disclosed && $a->representation_due && $a->representation_due->lt(now()->startOfDay())) {
                        $this->finaliseLocked($a, 'Representation period ended');
                        $count++;
                    }
                });
            });

        return $count;
    }

    /** Must be called inside locked(). */
    private function finaliseLocked(Apar $a, string $why): void
    {
        $a->stage = AparStage::Finalised;
        $a->finalised_at = now();
        $a->save();
        [$path, $hash] = $this->pdf->generate($a);
        $a->pdf_path = $path;
        $a->pdf_sha256 = $hash;
        $a->save();

        Audit::log('apar.finalised', "APAR of {$a->employee->name} finalised: {$why}", $a, ['sha256' => $hash]);
        $a->employee->notify(new AparNotification(
            "Your APAR {$a->cycle->name} is final",
            ['Your APAR has been finalised and archived. You can download the PDF from the portal.'],
            'Open e-APAR', route('apars.show', $a)
        ));
    }

    /* ------------------------------------------------------------------ transfers */

    public function requestTransfer(Apar $apar, User $from, mixed $toId, string $reason): AparTransfer
    {
        return $this->locked($apar, function (Apar $a) use ($from, $toId, $reason) {
            $role = match (true) {
                $a->stage === AparStage::Reporting && $a->reporting_officer_id === $from->id => 'reporting',
                $a->stage === AparStage::Reviewing && $a->reviewing_officer_id === $from->id => 'reviewing',
                default => null,
            };
            $this->expectActor($role !== null);
            $this->expectNoPendingTransfer($a);

            $data = Validator::make(['to_user_id' => $toId, 'reason' => $reason], [
                'to_user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
                'reason' => ['required', 'string', 'min:10', 'max:500', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'],
            ], [], ['to_user_id' => 'officer'])->validate();

            $to = (int) $data['to_user_id'];
            if ($to === $from->id) {
                throw ValidationException::withMessages(['to_user_id' => 'Choose a different officer.']);
            }
            // The new officer must also pass the RO/RVO rules for this employee.
            if ($role === 'reporting') {
                $this->checkOfficers($a, $to, $a->reviewing_officer_id, false);
            } else {
                $this->checkOfficers($a, $a->reporting_officer_id, $to, false);
            }

            $t = new AparTransfer;
            $t->apar_id = $a->id;
            $t->officer_role = $role;
            $t->from_user_id = $from->id;
            $t->to_user_id = $to;
            $t->reason = $data['reason'];
            $t->status = TransferStatus::Pending;
            $t->save();

            Audit::log('transfer.requested', "{$from->name} requested transfer of {$t->roleLabel()} role for APAR of {$a->employee->name} to ".$t->toUser->name, $a, ['transfer_id' => $t->id]);
            $t->toUser->notify(new AparNotification(
                "Transfer request: APAR of {$a->employee->name}",
                ["{$from->name} says the APAR of {$a->employee->name} ({$a->employee_designation}) should be handled by you as {$t->roleLabel()}.",
                    'Please accept or decline the request in the portal.'],
                'Review request', route('dashboard')
            ));

            return $t;
        });
    }

    public function respondTransfer(AparTransfer $transfer, User $user, bool $accept, ?string $remark): AparTransfer
    {
        return $this->locked($transfer->apar, function (Apar $a) use ($transfer, $user, $accept, $remark) {
            $t = AparTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            if ($t->status !== TransferStatus::Pending) {
                throw ValidationException::withMessages(['workflow' => 'This transfer request has already been dealt with.']);
            }
            $this->expectActor($t->to_user_id === $user->id);

            $remark = $remark !== null ? trim($remark) : null;
            if (! $accept && ($remark === null || mb_strlen($remark) < 5 || mb_strlen($remark) > 500)) {
                throw ValidationException::withMessages(['response_remark' => 'Give a reason (5–500 characters) for declining.']);
            }
            if ($remark !== null && mb_strlen($remark) > 500) {
                throw ValidationException::withMessages(['response_remark' => 'The remark may not be longer than 500 characters.']);
            }

            $stageOk = ($t->officer_role === 'reporting' && $a->stage === AparStage::Reporting && $a->reporting_officer_id === $t->from_user_id)
                || ($t->officer_role === 'reviewing' && $a->stage === AparStage::Reviewing && $a->reviewing_officer_id === $t->from_user_id);
            if (! $stageOk) {
                $t->status = TransferStatus::Cancelled;
                $t->response_remark = 'Cancelled automatically: the APAR moved on before the request was answered.';
                $t->responded_at = now();
                $t->save();
                throw ValidationException::withMessages(['workflow' => 'This request is no longer valid because the APAR has moved on.']);
            }

            if ($accept) {
                // Re-check the rules now: designations may have changed since the request.
                if ($t->officer_role === 'reporting') {
                    $this->checkOfficers($a, $user->id, $a->reviewing_officer_id, false);
                    $a->reporting_officer_id = $user->id;
                    $a->reporting_data = null;   // the new officer starts afresh
                    $a->reporting_grades = null;
                } else {
                    $this->checkOfficers($a, $a->reporting_officer_id, $user->id, false);
                    $a->reviewing_officer_id = $user->id;
                    $a->reviewing_data = null;
                    $a->reviewing_grades = null;
                }
                $a->save();
            }

            $t->status = $accept ? TransferStatus::Accepted : TransferStatus::Declined;
            $t->response_remark = $remark ?: null;
            $t->responded_at = now();
            $t->save();

            Audit::log($accept ? 'transfer.accepted' : 'transfer.declined', "{$user->name} ".($accept ? 'accepted' : 'declined')." transfer for APAR of {$a->employee->name}", $a, ['transfer_id' => $t->id]);

            $t->fromUser->notify(new AparNotification(
                "Transfer request {$t->status->value}: APAR of {$a->employee->name}",
                ["{$user->name} has {$t->status->value} your request to transfer the APAR of {$a->employee->name}.",
                    $accept ? 'The APAR is no longer with you.' : 'The APAR is still with you. You may complete it, or contact the Administration Section.'],
                'Open e-APAR', route('dashboard')
            ));
            if ($accept) {
                $a->employee->notify(new AparNotification(
                    'Change of officer for your APAR',
                    ["Your APAR {$a->cycle->name} is now with {$user->name} as {$t->roleLabel()}."],
                    'Open e-APAR', route('apars.show', $a)
                ));
            }

            return $t;
        });
    }

    public function cancelTransfer(AparTransfer $transfer, User $user): AparTransfer
    {
        return $this->locked($transfer->apar, function (Apar $a) use ($transfer, $user) {
            $t = AparTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            $this->expectActor($t->from_user_id === $user->id);
            if ($t->status !== TransferStatus::Pending) {
                throw ValidationException::withMessages(['workflow' => 'This transfer request has already been dealt with.']);
            }
            $t->status = TransferStatus::Cancelled;
            $t->responded_at = now();
            $t->save();
            Audit::log('transfer.cancelled', "{$user->name} cancelled transfer request for APAR of {$a->employee->name}", $a, ['transfer_id' => $t->id]);

            return $t;
        });
    }

    /* ------------------------------------------------------------------ super admin override */

    public function reassign(Apar $apar, User $superAdmin, mixed $roId, mixed $rvoId, string $reason): Apar
    {
        return $this->locked($apar, function (Apar $a) use ($superAdmin, $roId, $rvoId, $reason) {
            $this->expectActor($superAdmin->isSuperAdmin() && $a->employee_id !== $superAdmin->id);

            $allowedRo = [AparStage::SelfAppraisal, AparStage::Reporting];
            $allowedRvo = [AparStage::SelfAppraisal, AparStage::Reporting, AparStage::Reviewing];

            $roId = $roId !== null && $roId !== '' ? (int) $roId : null;
            $rvoId = $rvoId !== null && $rvoId !== '' ? (int) $rvoId : null;
            $roChanged = $roId !== $a->reporting_officer_id;
            $rvoChanged = $a->cycle->reviewing_enabled && $rvoId !== $a->reviewing_officer_id;

            if (! $roChanged && ! $rvoChanged) {
                throw ValidationException::withMessages(['reporting_officer_id' => 'Nothing to change: choose a different officer.']);
            }
            if ($roChanged && ! in_array($a->stage, $allowedRo, true)) {
                throw ValidationException::withMessages(['reporting_officer_id' => 'The Reporting Officer can no longer be changed: the RO stage is complete.']);
            }
            if ($rvoChanged && ! in_array($a->stage, $allowedRvo, true)) {
                throw ValidationException::withMessages(['reviewing_officer_id' => 'The Reviewing Officer can no longer be changed: the review stage is complete.']);
            }
            $reason = Validator::make(['reason' => $reason], ['reason' => ['required', 'string', 'min:10', 'max:500']])->validate()['reason'];

            // Officers are required once the APAR has left the employee.
            $required = $a->stage !== AparStage::SelfAppraisal;
            [$ro, $rvo] = $this->checkOfficers($a, $roId, $a->cycle->reviewing_enabled ? $rvoId : null, $required);

            $oldRo = $a->reporting_officer_id;
            $oldRvo = $a->reviewing_officer_id;
            if ($roChanged) {
                $a->reporting_officer_id = $ro?->id;
                $a->reporting_data = null;
                $a->reporting_grades = null;
            }
            if ($rvoChanged) {
                $a->reviewing_officer_id = $rvo?->id;
                $a->reviewing_data = null;
                $a->reviewing_grades = null;
            }
            $a->save();

            // Any open transfer request is now meaningless.
            AparTransfer::where('apar_id', $a->id)->where('status', TransferStatus::Pending->value)->update([
                'status' => TransferStatus::Cancelled->value,
                'response_remark' => 'Cancelled: officers reassigned by Super Admin.',
                'responded_at' => now(),
            ]);

            Audit::log('apar.reassigned', "Super Admin reassigned officers for APAR of {$a->employee->name}. Reason: {$reason}", $a, [
                'old_ro' => $oldRo, 'new_ro' => $a->reporting_officer_id, 'old_rvo' => $oldRvo, 'new_rvo' => $a->reviewing_officer_id,
            ]);

            $notify = collect([$ro, $rvo, $a->employee])->filter()->unique('id');
            Notification::send($notify, new AparNotification(
                "Officers changed for APAR of {$a->employee->name}",
                ['The Super Admin has changed the Reporting / Reviewing Officer for this APAR.'],
                'Open e-APAR', route('apars.show', $a)
            ));

            return $a;
        });
    }

    /* ------------------------------------------------------------------ helpers */

    /** Run $fn with a freshly loaded, row-locked copy of the APAR inside a transaction. */
    private function locked(Apar $apar, callable $fn): mixed
    {
        return DB::transaction(function () use ($apar, $fn) {
            $fresh = Apar::whereKey($apar->id)->lockForUpdate()->firstOrFail();
            $fresh->load(['cycle', 'employee.designation', 'reportingOfficer', 'reviewingOfficer']);
            $result = $fn($fresh);
            $apar->setRawAttributes($fresh->getAttributes(), true);

            return $result;
        }, 3);
    }

    private function expectStage(Apar $a, AparStage $stage): void
    {
        if ($a->stage !== $stage) {
            throw ValidationException::withMessages(['workflow' => 'This action is not possible now: the APAR is at the "'.$a->stage->label().'" stage.']);
        }
    }

    private function expectActor(bool $ok): void
    {
        if (! $ok) {
            abort(403, 'You are not allowed to do this for this APAR.');
        }
    }

    private function expectCycleOpen(Apar $a): void
    {
        if (! $a->cycle->isActive()) {
            throw ValidationException::withMessages(['workflow' => 'This APAR cycle is not active.']);
        }
    }

    private function expectNoPendingTransfer(Apar $a): void
    {
        if (AparTransfer::where('apar_id', $a->id)->where('status', TransferStatus::Pending->value)->exists()) {
            throw ValidationException::withMessages(['workflow' => 'A transfer request for this APAR is pending. Wait for the reply or cancel the request first.']);
        }
    }

    private function validRemark(string $remark): string
    {
        return Validator::make(['remark' => $remark], [
            'remark' => ['required', 'string', 'min:10', 'max:1000', 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'],
        ])->validate()['remark'];
    }

    private function notifyAdmins(Apar $a, string $subject): void
    {
        $admins = User::active()->where('role', Role::Admin->value)->get();
        if ($admins->isEmpty()) {
            $admins = User::active()->where('role', Role::SuperAdmin->value)->get();
        }
        Notification::send($admins, new AparNotification(
            $subject,
            ["APAR {$a->cycle->name} of {$a->employee->name} ({$a->employee_designation}, {$a->employee_office}) needs action by the Administration Section."],
            'Open APAR', route('apars.show', $a)
        ));
    }
}
