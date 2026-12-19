<?php

namespace Tests\Feature;

use App\Enums\AparStage;
use App\Enums\TransferStatus;
use App\Models\AparTransfer;
use Tests\TestCase;

class TransferTest extends TestCase
{
    public function test_transfer_moves_only_after_acceptance(): void
    {
        $apar = $this->submittedApar();
        // RO saves a draft, then realises it is not their reportee.
        $this->actingAs($this->ddg)->post(route('apars.reporting', $apar), ['action' => 'draft', 'grades' => $this->allGrades($apar, '5')])->assertSessionHasNoErrors();

        $this->actingAs($this->ddg)->post(route('apars.transfer', $apar), ['to_user_id' => $this->dir->id, 'reason' => 'short'])->assertSessionHasErrors('reason');
        $this->actingAs($this->ddg)->post(route('apars.transfer', $apar), ['to_user_id' => $this->dir->id, 'reason' => 'Employee reported to Director (Culture).'])->assertSessionHasNoErrors();
        $t = AparTransfer::firstOrFail();
        $this->assertSame($this->ddg->id, $apar->fresh()->reporting_officer_id);

        // While pending, nobody can submit the RO part and a second transfer is refused.
        $this->roSubmitExpectingError($apar);
        $this->actingAs($this->ddg)->post(route('apars.transfer', $apar), ['to_user_id' => $this->dg->id, 'reason' => 'Another attempt at transfer'])->assertSessionHasErrors('workflow');

        // Recipient can see the self-appraisal but not the draft grades.
        $this->actingAs($this->dir)->get(route('apars.show', $apar))->assertOk()->assertSee('Coordination of cultural delegations');

        // Only the recipient can answer.
        $this->actingAs($this->dg)->post(route('transfers.respond', $t), ['response' => 'accept'])->assertForbidden();
        $this->actingAs($this->dir)->post(route('transfers.respond', $t), ['response' => 'accept'])->assertSessionHasNoErrors();

        $apar->refresh();
        $this->assertSame($this->dir->id, $apar->reporting_officer_id);
        $this->assertNull($apar->reporting_grades);           // new officer starts afresh
        $this->assertSame(TransferStatus::Accepted, $t->fresh()->status);
        $this->actingAs($this->ddg)->get(route('apars.show', $apar))->assertForbidden();

        $this->roSubmit($apar, '8', $this->dir);
        $this->assertSame(AparStage::Reviewing, $apar->fresh()->stage);
    }

    private function roSubmitExpectingError($apar): void
    {
        $this->actingAs($this->ddg)->post(route('apars.reporting', $apar), [
            'action' => 'submit', 'grades' => $this->allGrades($apar, '8'), 'integrity' => 'beyond_doubt', 'fitness' => 'fit',
            'answers' => ['ro_targets_agreed' => 'Yes'], 'pen_picture' => 'A dependable officer.',
        ])->assertSessionHasErrors('workflow');
    }

    public function test_decline_needs_reason_and_keeps_officer(): void
    {
        $apar = $this->submittedApar();
        $this->actingAs($this->ddg)->post(route('apars.transfer', $apar), ['to_user_id' => $this->dir->id, 'reason' => 'Employee reported to Director (Culture).']);
        $t = AparTransfer::firstOrFail();
        $this->actingAs($this->dir)->post(route('transfers.respond', $t), ['response' => 'decline'])->assertSessionHasErrors('response_remark');
        $this->actingAs($this->dir)->post(route('transfers.respond', $t), ['response' => 'decline', 'response_remark' => 'Never reported to me.'])->assertSessionHasNoErrors();
        $this->assertSame($this->ddg->id, $apar->fresh()->reporting_officer_id);
        $this->assertSame(TransferStatus::Declined, $t->fresh()->status);
        $this->actingAs($this->dir)->post(route('transfers.respond', $t), ['response' => 'accept'])->assertSessionHasErrors('workflow');
    }

    public function test_cannot_transfer_to_junior_or_self(): void
    {
        $apar = $this->submittedApar();
        $this->actingAs($this->ddg)->post(route('apars.transfer', $apar), ['to_user_id' => $this->asst->id, 'reason' => 'Some long enough reason'])->assertSessionHasErrors();
        $this->actingAs($this->ddg)->post(route('apars.transfer', $apar), ['to_user_id' => $this->ddg->id, 'reason' => 'Some long enough reason'])->assertSessionHasErrors('to_user_id');
        $this->actingAs($this->ddg)->post(route('apars.transfer', $apar), ['to_user_id' => $this->dg->id, 'reason' => 'Some long enough reason'])->assertSessionHasErrors(); // RVO cannot also be RO
        $this->assertSame(0, AparTransfer::count());
    }

    public function test_super_admin_reassign_overrides_and_cancels_pending(): void
    {
        $apar = $this->submittedApar();
        $this->actingAs($this->ddg)->post(route('apars.transfer', $apar), ['to_user_id' => $this->dir->id, 'reason' => 'Employee reported to Director (Culture).']);

        $this->actingAs($this->admin)->put(route('super.reassign.update', $apar), [])->assertForbidden();
        $this->actingAs($this->super)->put(route('super.reassign.update', $apar), [
            'reporting_officer_id' => $this->dir->id, 'reviewing_officer_id' => $this->dg->id, 'reason' => 'short',
        ])->assertSessionHasErrors('reason');
        $this->actingAs($this->super)->put(route('super.reassign.update', $apar), [
            'reporting_officer_id' => $this->dir->id, 'reviewing_officer_id' => $this->dg->id, 'reason' => 'Confirmed by office order 12/2026.',
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->dir->id, $apar->fresh()->reporting_officer_id);
        $this->assertSame(TransferStatus::Cancelled, AparTransfer::firstOrFail()->status);
    }

    public function test_reassign_blocked_after_stage_completed(): void
    {
        $apar = $this->submittedApar();
        $this->roSubmit($apar);
        $this->actingAs($this->super)->put(route('super.reassign.update', $apar), [
            'reporting_officer_id' => $this->dir->id, 'reviewing_officer_id' => $this->dg->id, 'reason' => 'Trying to change after RO stage.',
        ])->assertSessionHasErrors('reporting_officer_id');
    }
}
