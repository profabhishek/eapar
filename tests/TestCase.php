<?php

namespace Tests;

use App\Enums\CycleStatus;
use App\Enums\Role;
use App\Models\Apar;
use App\Models\AparCycle;
use App\Models\Designation;
use App\Models\Office;
use App\Models\User;
use App\Services\AparWorkflow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected User $super;

    protected User $admin;

    protected User $dg;

    protected User $ddg;

    protected User $dir;

    protected User $emp;

    protected User $asst;

    protected AparCycle $cycle;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $this->super = $this->person('SA1', 'Super Admin', 'Director', Role::SuperAdmin);
        $this->admin = $this->person('AD1', 'Admin Person', 'Assistant Programme Officer', Role::Admin);
        $this->dg = $this->person('DG1', 'Anita Rao', 'Director General');
        $this->ddg = $this->person('DDG1', 'Rakesh Verma', 'Deputy Director General');
        $this->dir = $this->person('DIR1', 'Meera Kapoor', 'Director');
        $this->emp = $this->person('E1', 'Priya Sharma', 'Programme Officer');
        $this->asst = $this->person('E2', 'Amit Kumar', 'Assistant');

        $this->cycle = AparCycle::create([
            'name' => '2025-26', 'period_from' => '2025-04-01', 'period_to' => '2026-03-31',
            'self_appraisal_due' => now()->addDays(10)->toDateString(), 'reporting_due' => now()->addDays(20)->toDateString(),
            'reviewing_due' => now()->addDays(30)->toDateString(), 'admin_due' => now()->addDays(40)->toDateString(),
            'reviewing_enabled' => true, 'representation_enabled' => true, 'representation_days' => 15,
            'reminder_days' => '7,2', 'status' => CycleStatus::Active,
        ]);
    }

    protected function person(string $code, string $name, string $designation, Role $role = Role::Employee): User
    {
        $u = new User([
            'employee_code' => $code, 'name' => $name, 'email' => strtolower($code).'@example.gov.in',
            'designation_id' => Designation::where('name', $designation)->firstOrFail()->id,
            'office_id' => Office::firstOrFail()->id, 'is_active' => true,
        ]);
        $u->role = $role;
        $u->password = 'Secret#Pass1234';
        $u->save();

        return $u;
    }

    protected function initiateFor(User $employee): Apar
    {
        app(AparWorkflow::class)->initiate($this->cycle, collect([$employee]), $this->admin);

        return Apar::where('employee_id', $employee->id)->firstOrFail();
    }

    /** Valid self-appraisal answers for the seeded standard form. */
    protected function selfAnswers(): array
    {
        return [
            'duties' => 'Coordination of cultural delegations and grants files.',
            'targets' => 'Six outgoing delegations; grant files within 30 days.',
            'achievements' => 'Eight delegations sent; grant files cleared in 21 days on average.',
            'property_return' => 'Yes',
        ];
    }

    protected function allGrades(Apar $apar, string $score): array
    {
        $g = [];
        foreach ($apar->grading() as $s) {
            foreach ($s['parameters'] as $p) {
                $g[$p['id']] = $score;
            }
        }

        return $g;
    }

    /** Apar with self-appraisal submitted to $this->ddg (RO) and $this->dg (RVO). */
    protected function submittedApar(): Apar
    {
        $apar = $this->initiateFor($this->emp);
        $this->actingAs($this->emp)->post(route('apars.self', $apar), [
            'action' => 'submit', 'answers' => $this->selfAnswers(),
            'reporting_officer_id' => $this->ddg->id, 'reviewing_officer_id' => $this->dg->id,
        ])->assertSessionHasNoErrors();

        return $apar->fresh();
    }

    protected function roSubmit(Apar $apar, string $score = '8.5', ?User $ro = null): void
    {
        $this->actingAs($ro ?? $this->ddg)->post(route('apars.reporting', $apar), [
            'action' => 'submit', 'grades' => $this->allGrades($apar, $score),
            'answers' => ['ro_targets_agreed' => 'Yes'],
            'integrity' => 'beyond_doubt', 'fitness' => 'fit',
            'pen_picture' => 'A dependable officer who handles a heavy schedule with care.',
        ])->assertSessionHasNoErrors();
    }

    protected function rvoSubmitAgree(Apar $apar): void
    {
        $this->actingAs($this->dg)->post(route('apars.reviewing', $apar), [
            'action' => 'submit', 'agree' => 'yes', 'remarks' => 'Agree with the Reporting Officer.',
        ])->assertSessionHasNoErrors();
    }
}
