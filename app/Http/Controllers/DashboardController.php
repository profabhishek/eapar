<?php

namespace App\Http\Controllers;

use App\Enums\AparStage;
use App\Enums\TransferStatus;
use App\Models\Apar;
use App\Models\AparTransfer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $myApars = Apar::with('cycle')->where('employee_id', $user->id)
            ->orderByDesc('apar_cycle_id')->get();

        $asReporting = Apar::with(['cycle', 'employee', 'pendingTransfer.toUser'])
            ->where('reporting_officer_id', $user->id)
            ->where('stage', AparStage::Reporting->value)
            ->orderBy('id')->get();

        $asReviewing = Apar::with(['cycle', 'employee', 'pendingTransfer.toUser'])
            ->where('reviewing_officer_id', $user->id)
            ->where('stage', AparStage::Reviewing->value)
            ->orderBy('id')->get();

        $incoming = AparTransfer::with(['apar.employee', 'apar.cycle', 'fromUser'])
            ->where('to_user_id', $user->id)
            ->where('status', TransferStatus::Pending->value)
            ->latest()->get();

        $outgoing = AparTransfer::with(['apar.employee', 'toUser'])
            ->where('from_user_id', $user->id)
            ->latest()->limit(10)->get();

        $completedAsOfficer = Apar::with(['cycle', 'employee'])
            ->where(function ($q) use ($user) {
                $q->where(fn ($r) => $r->where('reporting_officer_id', $user->id)->whereNotNull('reporting_submitted_at'))
                    ->orWhere(fn ($r) => $r->where('reviewing_officer_id', $user->id)->whereNotNull('reviewing_submitted_at'));
            })
            ->latest('updated_at')->limit(15)->get();

        return view('dashboard', compact('myApars', 'asReporting', 'asReviewing', 'incoming', 'outgoing', 'completedAsOfficer'));
    }
}
