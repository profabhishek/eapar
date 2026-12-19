<?php

namespace App\Http\Controllers\Super;

use App\Enums\AparStage;
use App\Enums\TransferStatus;
use App\Http\Controllers\Controller;
use App\Models\Apar;
use App\Models\AparTransfer;
use App\Models\User;
use App\Services\AparWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReassignController extends Controller
{
    /** Stuck cases: declined/old pending transfers and APARs whose officer is inactive. */
    public function index(): View
    {
        $declined = AparTransfer::with(['apar.employee', 'apar.cycle', 'fromUser', 'toUser'])
            ->where('status', TransferStatus::Declined->value)
            ->whereHas('apar', fn ($q) => $q->whereIn('stage', [AparStage::Reporting->value, AparStage::Reviewing->value]))
            ->latest('responded_at')->limit(50)->get();

        $oldPending = AparTransfer::with(['apar.employee', 'fromUser', 'toUser'])
            ->where('status', TransferStatus::Pending->value)
            ->where('created_at', '<', now()->subDays(7))->get();

        $inactiveOfficer = Apar::with(['employee', 'reportingOfficer', 'reviewingOfficer'])
            ->where(fn ($q) => $q->where(fn ($r) => $r->where('stage', AparStage::Reporting->value)->whereHas('reportingOfficer', fn ($u) => $u->where('is_active', false)))
                ->orWhere(fn ($r) => $r->where('stage', AparStage::Reviewing->value)->whereHas('reviewingOfficer', fn ($u) => $u->where('is_active', false))))
            ->get();

        return view('super.reassign.index', compact('declined', 'oldPending', 'inactiveOfficer'));
    }

    public function edit(Apar $apar): View
    {
        $apar->load(['employee.designation', 'reportingOfficer', 'reviewingOfficer', 'cycle', 'pendingTransfer.toUser']);
        $officers = User::active()->with(['designation', 'office'])->whereKeyNot($apar->employee_id)
            ->whereHas('designation', fn ($q) => $q->where('level', '>', $apar->employee->designation->level))
            ->orderBy('name')->get();

        return view('super.reassign.edit', compact('apar', 'officers'));
    }

    public function update(Request $request, Apar $apar, AparWorkflow $workflow): RedirectResponse
    {
        $workflow->reassign($apar, $request->user(), $request->input('reporting_officer_id'), $request->input('reviewing_officer_id'), (string) $request->input('reason', ''));

        return redirect()->route('super.reassign.index')->with('status', 'Officers reassigned and everyone concerned informed.');
    }
}
