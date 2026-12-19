<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AparStage;
use App\Http\Controllers\Controller;
use App\Models\Apar;
use App\Models\AparCycle;
use App\Models\Office;
use App\Services\AparWorkflow;
use App\Services\Reminders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Monitoring, acceptance, representation decisions and the year-wise archive. */
class AparAdminController extends Controller
{
    public function __construct(private AparWorkflow $workflow) {}

    public function monitor(Request $request): View
    {
        $filters = $request->validate([
            'cycle' => ['nullable', 'integer', Rule::exists('apar_cycles', 'id')],
            'stage' => ['nullable', Rule::enum(AparStage::class)],
            'office' => ['nullable', 'integer', Rule::exists('offices', 'id')],
            'overdue' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $cycles = AparCycle::orderByDesc('period_from')->get();
        $cycleId = $filters['cycle'] ?? $cycles->firstWhere('status.value', 'active')?->id ?? $cycles->first()?->id;
        $cycle = $cycles->firstWhere('id', $cycleId);

        $base = Apar::query()->where('apar_cycle_id', $cycleId);
        $counts = (clone $base)->toBase()->select('stage', DB::raw('count(*) as n'))->groupBy('stage')->pluck('n', 'stage');
        $overdueCount = (clone $base)->overdue()->count();

        $byOffice = (clone $base)->toBase()->join('users', 'users.id', '=', 'apars.employee_id')
            ->join('offices', 'offices.id', '=', 'users.office_id')
            ->select('offices.name', 'apars.stage', DB::raw('count(*) as n'))
            ->groupBy('offices.name', 'apars.stage')->get()
            ->groupBy('name')->map(fn ($rows) => $rows->pluck('n', 'stage'));

        $list = (clone $base)->with(['employee.office', 'reportingOfficer', 'reviewingOfficer', 'cycle', 'pendingTransfer'])
            ->when($filters['stage'] ?? null, fn ($q, $s) => $q->where('stage', $s))
            ->when($filters['office'] ?? null, fn ($q, $o) => $q->whereHas('employee', fn ($e) => $e->where('office_id', $o)))
            ->when($filters['overdue'] ?? false, fn ($q) => $q->overdue())
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->whereHas('employee', fn ($e) => $e->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($s, '%_\\').'%')->orWhere('employee_code', $s))))
            ->orderBy('id')->paginate(50)->withQueryString();

        return view('admin.monitor', [
            'cycles' => $cycles, 'cycle' => $cycle, 'counts' => $counts, 'overdueCount' => $overdueCount,
            'byOffice' => $byOffice, 'list' => $list, 'filters' => $filters,
            'offices' => Office::orderBy('name')->get(),
        ]);
    }

    public function accept(Request $request, Apar $apar): RedirectResponse
    {
        $this->workflow->adminAccept($apar, $request->user());

        return redirect()->route('apars.show', $apar)->with('status', 'APAR accepted.');
    }

    public function returnBack(Request $request, Apar $apar): RedirectResponse
    {
        $this->workflow->adminReturn($apar, $request->user(), (string) $request->input('to'), (string) $request->input('remark', ''));

        return redirect()->route('admin.monitor')->with('status', 'APAR returned.');
    }

    public function decide(Request $request, Apar $apar): RedirectResponse
    {
        $this->workflow->decideRepresentation($apar, $request->user(), $request->only(['outcome', 'decision', 'revised_score']));

        return redirect()->route('apars.show', $apar)->with('status', 'Decision recorded and APAR finalised.');
    }

    public function remind(Reminders $reminders): RedirectResponse
    {
        $sent = $reminders->sendOverdue(true);

        return back()->with('status', "Reminder emails queued: {$sent}.");
    }

    public function archive(Request $request): View
    {
        $filters = $request->validate([
            'cycle' => ['nullable', 'integer', Rule::exists('apar_cycles', 'id')],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $cycles = AparCycle::orderByDesc('period_from')->get();
        $list = Apar::with(['employee', 'cycle'])->where('stage', AparStage::Finalised->value)
            ->when($filters['cycle'] ?? null, fn ($q, $c) => $q->where('apar_cycle_id', $c))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->whereHas('employee', fn ($e) => $e->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($s, '%_\\').'%')->orWhere('employee_code', $s))))
            ->orderByDesc('finalised_at')->paginate(50)->withQueryString();

        return view('admin.archive', compact('cycles', 'list', 'filters'));
    }
}
