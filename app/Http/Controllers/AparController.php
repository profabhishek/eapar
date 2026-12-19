<?php

namespace App\Http\Controllers;

use App\Enums\AparStage;
use App\Models\Apar;
use App\Models\AparTransfer;
use App\Models\User;
use App\Services\AparWorkflow;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Employee and officer actions on one APAR. Every state change is delegated to AparWorkflow,
 * which re-checks the actor and stage under a row lock.
 */
class AparController extends Controller
{
    public function __construct(private AparWorkflow $workflow) {}

    public function show(Request $request, Apar $apar): View
    {
        Gate::authorize('view', $apar);
        $apar->load(['cycle', 'employee.designation', 'employee.office', 'reportingOfficer.designation', 'reviewingOfficer.designation',
            'transfers.fromUser', 'transfers.toUser', 'representation', 'pendingTransfer']);

        $user = $request->user();
        if ($apar->employee_id !== $user->id) {
            Audit::log('apar.viewed', "Viewed APAR of {$apar->employee->name} ({$apar->cycle->name})", $apar);
        }

        $officers = collect();
        $needOfficerList = ($apar->stage === AparStage::SelfAppraisal && $apar->employee_id === $user->id)
            || (in_array($apar->stage, [AparStage::Reporting, AparStage::Reviewing], true)
                && in_array($user->id, [$apar->reporting_officer_id, $apar->reviewing_officer_id], true));
        if ($needOfficerList) {
            $officers = User::active()->with(['designation', 'office'])
                ->whereKeyNot($apar->employee_id)
                ->whereHas('designation', fn ($q) => $q->where('level', '>', $apar->employee->designation->level))
                ->orderBy('name')->get();
        }

        return view('apars.show', compact('apar', 'officers'));
    }

    public function saveSelf(Request $request, Apar $apar): RedirectResponse
    {
        $submit = $request->input('action') === 'submit';
        $this->workflow->saveSelfAppraisal(
            $apar, $request->user(), (array) $request->input('answers', []),
            $request->input('reporting_officer_id'), $request->input('reviewing_officer_id'), $submit
        );

        return redirect()->route('apars.show', $apar)->with('status', $submit
            ? 'Self-appraisal submitted to your Reporting Officer.'
            : 'Draft saved. Remember to submit before the due date.');
    }

    public function saveReporting(Request $request, Apar $apar): RedirectResponse
    {
        $submit = $request->input('action') === 'submit';
        $this->workflow->saveReporting($apar, $request->user(), $this->officerInput($request, ['pen_picture', 'integrity', 'integrity_note', 'fitness']), $submit);

        return $submit
            ? redirect()->route('dashboard')->with('status', 'Assessment submitted.')
            : redirect()->route('apars.show', $apar)->with('status', 'Draft saved.');
    }

    public function saveReviewing(Request $request, Apar $apar): RedirectResponse
    {
        $submit = $request->input('action') === 'submit';
        $this->workflow->saveReviewing($apar, $request->user(), $this->officerInput($request, ['agree', 'remarks']), $submit);

        return $submit
            ? redirect()->route('dashboard')->with('status', 'Review submitted to the Administration Section.')
            : redirect()->route('apars.show', $apar)->with('status', 'Draft saved.');
    }

    public function returnBack(Request $request, Apar $apar): RedirectResponse
    {
        $remark = (string) $request->input('remark', '');
        $user = $request->user();
        if ($apar->stage === AparStage::Reporting) {
            $this->workflow->returnToEmployee($apar, $user, $remark);
        } elseif ($apar->stage === AparStage::Reviewing) {
            $this->workflow->returnToReporting($apar, $user, $remark);
        } else {
            abort(403);
        }

        return redirect()->route('dashboard')->with('status', 'APAR returned with your remark.');
    }

    public function requestTransfer(Request $request, Apar $apar): RedirectResponse
    {
        $this->workflow->requestTransfer($apar, $request->user(), $request->input('to_user_id'), (string) $request->input('reason', ''));

        return redirect()->route('dashboard')->with('status', 'Transfer request sent. The APAR stays with you until the other officer accepts.');
    }

    public function respondTransfer(Request $request, AparTransfer $transfer): RedirectResponse
    {
        $accept = $request->input('response') === 'accept';
        if (! in_array($request->input('response'), ['accept', 'decline'], true)) {
            abort(422);
        }
        $this->workflow->respondTransfer($transfer, $request->user(), $accept, $request->input('response_remark'));

        return $accept
            ? redirect()->route('apars.show', $transfer->apar_id)->with('status', 'Transfer accepted. The APAR is now with you.')
            : redirect()->route('dashboard')->with('status', 'Transfer declined.');
    }

    public function cancelTransfer(Request $request, AparTransfer $transfer): RedirectResponse
    {
        $this->workflow->cancelTransfer($transfer, $request->user());

        return redirect()->route('dashboard')->with('status', 'Transfer request cancelled.');
    }

    public function acceptDisclosed(Request $request, Apar $apar): RedirectResponse
    {
        $this->workflow->employeeAccept($apar, $request->user());

        return redirect()->route('apars.show', $apar)->with('status', 'You have accepted the APAR. It is now final.');
    }

    public function representation(Request $request, Apar $apar): RedirectResponse
    {
        $this->workflow->submitRepresentation($apar, $request->user(), (string) $request->input('representation', ''));

        return redirect()->route('apars.show', $apar)->with('status', 'Representation submitted.');
    }

    public function pdf(Request $request, Apar $apar): StreamedResponse
    {
        Gate::authorize('downloadPdf', $apar);
        abort_unless(Storage::disk('local')->exists($apar->pdf_path), 404);
        Audit::log('apar.pdf_downloaded', "Downloaded APAR PDF of {$apar->employee->name} ({$apar->cycle->name})", $apar);

        return Storage::disk('local')->download($apar->pdf_path, 'APAR_'.$apar->cycle->name.'_'.$apar->employee->employee_code.'.pdf');
    }

    /** Only the expected keys go to the workflow. */
    private function officerInput(Request $request, array $fixed): array
    {
        $in = $request->only($fixed);
        $in['answers'] = (array) $request->input('answers', []);
        $in['grades'] = (array) $request->input('grades', []);

        return $in;
    }
}
