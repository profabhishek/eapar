<?php

namespace Tests\Feature;

use App\Enums\AparStage;
use App\Models\Apar;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    public function test_full_workflow_to_finalised_pdf(): void
    {
        $apar = $this->submittedApar();
        $this->assertSame(AparStage::Reporting, $apar->stage);

        $this->roSubmit($apar, '8.5');
        $this->assertSame(AparStage::Reviewing, $apar->fresh()->stage);
        $this->assertSame('8.50', $apar->fresh()->reporting_score);

        $this->rvoSubmitAgree($apar);
        $apar->refresh();
        $this->assertSame(AparStage::AdminReview, $apar->stage);
        $this->assertSame($apar->reporting_grades, $apar->reviewing_grades);

        $this->actingAs($this->admin)->post(route('admin.apars.accept', $apar))->assertSessionHasNoErrors();
        $apar->refresh();
        $this->assertSame(AparStage::Disclosed, $apar->stage);
        $this->assertSame('8.50', $apar->final_score);
        $this->assertSame('Very Good', $apar->final_grade);

        $this->actingAs($this->emp)->post(route('apars.accept', $apar))->assertSessionHasNoErrors();
        $apar->refresh();
        $this->assertSame(AparStage::Finalised, $apar->stage);
        Storage::disk('local')->assertExists($apar->pdf_path);
        $this->assertSame(hash('sha256', Storage::disk('local')->get($apar->pdf_path)), $apar->pdf_sha256);

        $this->actingAs($this->emp)->get(route('apars.pdf', $apar))->assertOk();
        $this->actingAs($this->ddg)->get(route('apars.pdf', $apar))->assertForbidden();
        $this->assertTrue(AuditLog::where('action', 'apar.finalised')->exists());
    }

    public function test_confidential_data_is_encrypted_in_database(): void
    {
        $apar = $this->submittedApar();
        $this->roSubmit($apar, '9.0');
        $raw = \DB::table('apars')->where('id', $apar->id)->first();
        $this->assertStringNotContainsString('dependable officer', $raw->reporting_data);
        $this->assertStringNotContainsString('9.0', (string) $raw->reporting_grades);
        $this->assertStringNotContainsString('delegations', $raw->employee_data);
    }

    public function test_employee_cannot_see_grades_until_disclosed(): void
    {
        $apar = $this->submittedApar();
        $this->roSubmit($apar);
        $this->rvoSubmitAgree($apar);

        $page = $this->actingAs($this->emp)->get(route('apars.show', $apar))->assertOk();
        $page->assertDontSee('dependable officer');
        $page->assertDontSee('Agree with the Reporting Officer');
        $page->assertSee('Sealed');

        $this->actingAs($this->admin)->post(route('admin.apars.accept', $apar));
        $this->actingAs($this->emp)->get(route('apars.show', $apar))->assertSee('dependable officer')->assertSee('Very Good');
    }

    public function test_reporting_officer_cannot_see_reviewing_part_or_final(): void
    {
        $apar = $this->submittedApar();
        $this->roSubmit($apar);
        $this->actingAs($this->dg)->post(route('apars.reviewing', $apar), [
            'action' => 'submit', 'agree' => 'no', 'grades' => $this->allGrades($apar, '7.0'),
            'remarks' => 'Moderated for consistency across the division.',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.apars.accept', $apar));

        $this->actingAs($this->ddg)->get(route('apars.show', $apar))->assertOk()
            ->assertDontSee('Moderated for consistency')->assertDontSee('Final grade');
        $this->assertSame('7.00', $apar->fresh()->final_score);
    }

    public function test_reporting_officer_has_no_access_before_submission_and_strangers_never(): void
    {
        $apar = $this->initiateFor($this->emp);
        $this->actingAs($this->ddg)->get(route('apars.show', $apar))->assertForbidden();
        $this->actingAs($this->asst)->get(route('apars.show', $apar))->assertForbidden();
        $apar = $this->submittedApar();
        $this->actingAs($this->dir)->get(route('apars.show', $apar))->assertForbidden();
        $this->actingAs($this->dir)->post(route('apars.reporting', $apar), ['action' => 'submit'])->assertForbidden();
    }

    public function test_officer_selection_rules(): void
    {
        $apar = $this->initiateFor($this->emp);
        $post = fn ($ro, $rvo) => $this->actingAs($this->emp)->post(route('apars.self', $apar), [
            'action' => 'submit', 'answers' => $this->selfAnswers(), 'reporting_officer_id' => $ro, 'reviewing_officer_id' => $rvo,
        ]);

        $post($this->emp->id, $this->dg->id)->assertSessionHasErrors('reporting_officer_id');        // self
        $post($this->asst->id, $this->dg->id)->assertSessionHasErrors('reporting_officer_id');       // junior
        $post($this->ddg->id, $this->ddg->id)->assertSessionHasErrors('reviewing_officer_id');       // same person
        $post($this->ddg->id, $this->dir->id)->assertSessionHasErrors('reviewing_officer_id');       // RVO junior to RO
        $post(999999, $this->dg->id)->assertSessionHasErrors('reporting_officer_id');                // does not exist
        $post('abc', $this->dg->id)->assertSessionHasErrors('reporting_officer_id');                 // not an integer
        $this->assertSame(AparStage::SelfAppraisal, $apar->fresh()->stage);

        $post($this->ddg->id, $this->dg->id)->assertSessionHasNoErrors();
        $this->assertSame(AparStage::Reporting, $apar->fresh()->stage);
    }

    public function test_double_submit_is_rejected(): void
    {
        $apar = $this->submittedApar();
        $this->actingAs($this->emp)->post(route('apars.self', $apar), [
            'action' => 'submit', 'answers' => $this->selfAnswers(),
            'reporting_officer_id' => $this->ddg->id, 'reviewing_officer_id' => $this->dg->id,
        ])->assertSessionHasErrors('workflow');
    }

    public function test_grades_out_of_range_or_missing_are_rejected(): void
    {
        $apar = $this->submittedApar();
        $base = ['action' => 'submit', 'integrity' => 'beyond_doubt', 'fitness' => 'fit', 'answers' => ['ro_targets_agreed' => 'Yes'],
            'pen_picture' => 'A dependable officer who handles a heavy schedule with care.'];

        foreach (['11', '0', '8.55', 'ten', ''] as $bad) {
            $g = $this->allGrades($apar, '8');
            $g[array_key_first($g)] = $bad;
            $this->actingAs($this->ddg)->post(route('apars.reporting', $apar), $base + ['grades' => $g])->assertSessionHasErrors();
        }
        $this->actingAs($this->ddg)->post(route('apars.reporting', $apar), array_merge($base, ['grades' => $this->allGrades($apar, '8'), 'integrity' => 'maybe']))
            ->assertSessionHasErrors('integrity');
        $this->actingAs($this->ddg)->post(route('apars.reporting', $apar), array_merge($base, ['grades' => $this->allGrades($apar, '8'), 'integrity' => 'doubtful']))
            ->assertSessionHasErrors('integrity_note');
        $this->assertSame(AparStage::Reporting, $apar->fresh()->stage);
    }

    public function test_reviewing_officer_must_give_reason_when_disagreeing(): void
    {
        $apar = $this->submittedApar();
        $this->roSubmit($apar);
        $this->actingAs($this->dg)->post(route('apars.reviewing', $apar), [
            'action' => 'submit', 'agree' => 'no', 'grades' => $this->allGrades($apar, '6'), 'remarks' => 'No.',
        ])->assertSessionHasErrors('remarks');
    }

    public function test_return_paths(): void
    {
        $apar = $this->submittedApar();
        $this->actingAs($this->ddg)->post(route('apars.return', $apar), ['remark' => 'short'])->assertSessionHasErrors('remark');
        $this->actingAs($this->ddg)->post(route('apars.return', $apar), ['remark' => 'Please add the training details.'])->assertSessionHasNoErrors();
        $this->assertSame(AparStage::SelfAppraisal, $apar->fresh()->stage);
        $this->actingAs($this->emp)->get(route('apars.show', $apar))->assertSee('Please add the training details.');
    }

    public function test_representation_and_decision(): void
    {
        $apar = $this->submittedApar();
        $this->roSubmit($apar, '7.0');
        $this->rvoSubmitAgree($apar);
        $this->actingAs($this->admin)->post(route('admin.apars.accept', $apar));

        $this->actingAs($this->emp)->post(route('apars.representation', $apar), ['representation' => 'too short'])->assertSessionHasErrors('representation');
        $this->actingAs($this->emp)->post(route('apars.representation', $apar), [
            'representation' => 'My achievements exceeded every target; the grade does not reflect this.',
        ])->assertSessionHasNoErrors();
        $this->assertSame(AparStage::Representation, $apar->fresh()->stage);

        $this->actingAs($this->emp)->post(route('admin.apars.decide', $apar), [])->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.apars.decide', $apar), ['outcome' => 'modified', 'decision' => 'Accepted in part.', 'revised_score' => '11'])
            ->assertSessionHasErrors('revised_score');
        $this->actingAs($this->admin)->post(route('admin.apars.decide', $apar), ['outcome' => 'modified', 'decision' => 'Accepted in part.', 'revised_score' => '8.2'])
            ->assertSessionHasNoErrors();
        $apar->refresh();
        $this->assertSame(AparStage::Finalised, $apar->stage);
        $this->assertSame('8.20', $apar->final_score);
        $this->assertSame('Very Good', $apar->final_grade);
    }

    public function test_expired_representation_window_finalises(): void
    {
        $apar = $this->submittedApar();
        $this->roSubmit($apar);
        $this->rvoSubmitAgree($apar);
        $this->actingAs($this->admin)->post(route('admin.apars.accept', $apar));
        $this->travel(20)->days();
        $this->artisan('apar:finalise-expired')->assertSuccessful();
        $this->assertSame(AparStage::Finalised, $apar->fresh()->stage);
    }

    public function test_rvo_stage_off_goes_straight_to_admin(): void
    {
        $this->cycle->update(['reviewing_enabled' => false]);
        $apar = $this->initiateFor($this->emp);
        $this->assertNull($apar->reviewing_officer_id);
        $this->actingAs($this->emp)->post(route('apars.self', $apar), [
            'action' => 'submit', 'answers' => $this->selfAnswers(), 'reporting_officer_id' => $this->ddg->id, 'reviewing_officer_id' => $this->dg->id,
        ])->assertSessionHasErrors('reviewing_officer_id');
        $this->actingAs($this->emp)->post(route('apars.self', $apar), [
            'action' => 'submit', 'answers' => $this->selfAnswers(), 'reporting_officer_id' => $this->ddg->id,
        ])->assertSessionHasNoErrors();
        $this->roSubmit($apar);
        $this->assertSame(AparStage::AdminReview, $apar->fresh()->stage);
    }

    public function test_initiation_is_idempotent(): void
    {
        $this->initiateFor($this->emp);
        $this->initiateFor($this->emp);
        $this->assertSame(1, Apar::where('employee_id', $this->emp->id)->count());
    }

    public function test_admin_role_gives_no_early_view_or_control_of_own_apar(): void
    {
        $apar = $this->initiateFor($this->admin);
        $this->actingAs($this->admin)->post(route('apars.self', $apar), [
            'action' => 'submit', 'answers' => $this->selfAnswers(), 'reporting_officer_id' => $this->dir->id, 'reviewing_officer_id' => $this->ddg->id,
        ])->assertSessionHasNoErrors();
        $this->roSubmit($apar, '6.0', $this->dir);
        $this->actingAs($this->ddg)->post(route('apars.reviewing', $apar), [
            'action' => 'submit', 'agree' => 'yes', 'remarks' => 'Agree with the Reporting Officer.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('apars.show', $apar))->assertOk()
            ->assertDontSee('dependable officer')->assertDontSee('Accept and disclose');
        $this->actingAs($this->admin)->post(route('admin.apars.accept', $apar))->assertForbidden();
        $this->assertSame(AparStage::AdminReview, $apar->fresh()->stage);

        // Another admin (here the Super Admin) can accept it.
        $this->actingAs($this->super)->post(route('admin.apars.accept', $apar))->assertSessionHasNoErrors();
        $this->assertSame(AparStage::Disclosed, $apar->fresh()->stage);
    }
}
