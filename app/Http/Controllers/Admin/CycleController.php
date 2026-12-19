<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AparStage;
use App\Enums\CycleStatus;
use App\Http\Controllers\Controller;
use App\Models\AparCycle;
use App\Models\Office;
use App\Models\User;
use App\Services\AparWorkflow;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** APAR cycles (years), workflow switches and timelines. */
class CycleController extends Controller
{
    public function index(): View
    {
        $cycles = AparCycle::withCount('apars')->orderByDesc('period_from')->get();

        return view('admin.cycles.index', compact('cycles'));
    }

    public function create(): View
    {
        return view('admin.cycles.form', ['cycle' => new AparCycle([
            'reviewing_enabled' => true, 'representation_enabled' => true, 'representation_days' => 15, 'reminder_days' => '7,2', 'status' => CycleStatus::Draft,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cycle = AparCycle::create($this->validated($request, null));
        Audit::log('cycle.created', "Created APAR cycle {$cycle->name}", $cycle);

        return redirect()->route('admin.cycles.index')->with('status', "Cycle {$cycle->name} created.");
    }

    public function edit(AparCycle $cycle): View
    {
        return view('admin.cycles.form', ['cycle' => $cycle, 'offices' => Office::where('is_active', true)->orderBy('name')->get()]);
    }

    public function update(Request $request, AparCycle $cycle): RedirectResponse
    {
        $data = $this->validated($request, $cycle);

        // Switching the review stage off is unsafe while APARs are sitting with Reviewing Officers.
        if ($cycle->reviewing_enabled && ! $data['reviewing_enabled']
            && $cycle->apars()->where('stage', AparStage::Reviewing->value)->exists()) {
            return back()->withInput()->withErrors(['reviewing_enabled' => 'Some APARs are with Reviewing Officers now. Finish or return them before switching this stage off.']);
        }
        if ($cycle->representation_enabled && ! $data['representation_enabled']
            && $cycle->apars()->whereIn('stage', [AparStage::Disclosed->value, AparStage::Representation->value])->exists()) {
            return back()->withInput()->withErrors(['representation_enabled' => 'Some APARs are in the disclosure/representation stage. Switch this off only after they are final.']);
        }

        $cycle->update($data);
        Audit::log('cycle.updated', "Updated APAR cycle {$cycle->name}", $cycle, ['changed' => array_keys($cycle->getChanges())]);

        return redirect()->route('admin.cycles.index')->with('status', "Cycle {$cycle->name} saved. Due dates and reminders now follow the new settings.");
    }

    public function initiate(Request $request, AparCycle $cycle, AparWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['required', Rule::in(['all', 'office'])],
            'office_id' => ['exclude_unless:scope,office', 'required', 'integer', Rule::exists('offices', 'id')],
        ]);
        $q = User::active()->with(['designation.formTemplate', 'office']);
        if ($data['scope'] === 'office') {
            $q->where('office_id', $data['office_id']);
        }
        $result = $workflow->initiate($cycle, $q->orderBy('id')->get(), $request->user());

        return redirect()->route('admin.cycles.edit', $cycle)
            ->with('status', "{$result['created']} APAR(s) initiated.")
            ->with('skipped', $result['skipped']);
    }

    private function validated(Request $request, ?AparCycle $cycle): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/', Rule::unique('apar_cycles', 'name')->ignore($cycle?->id)],
            'period_from' => ['required', 'date_format:Y-m-d'],
            'period_to' => ['required', 'date_format:Y-m-d', 'after:period_from'],
            'self_appraisal_due' => ['required', 'date_format:Y-m-d', 'after:period_from'],
            'reporting_due' => ['required', 'date_format:Y-m-d', 'after_or_equal:self_appraisal_due'],
            'reviewing_due' => ['required', 'date_format:Y-m-d', 'after_or_equal:reporting_due'],
            'admin_due' => ['required', 'date_format:Y-m-d', 'after_or_equal:reviewing_due'],
            'reviewing_enabled' => ['required', 'boolean'],
            'representation_enabled' => ['required', 'boolean'],
            'representation_days' => ['required', 'integer', 'min:1', 'max:90'],
            'reminder_days' => ['required', 'string', 'max:30', 'regex:/^\s*\d{1,2}(\s*,\s*\d{1,2})*\s*$/'],
            'status' => ['required', Rule::enum(CycleStatus::class)],
        ], [
            'name.regex' => 'Use the format 2025-26.',
            'reminder_days.regex' => 'Enter days as numbers separated by commas, e.g. 7,2.',
        ]);

        [$y1, $y2] = explode('-', $data['name']);
        if ((int) substr($y1, 2) + 1 !== (int) $y2 % 100 && ! ((int) substr($y1, 2) === 99 && (int) $y2 === 0)) {
            throw ValidationException::withMessages(['name' => 'The second year must follow the first, e.g. 2025-26.']);
        }
        $data['reminder_days'] = implode(',', array_unique(array_map(fn ($d) => (int) trim($d), explode(',', $data['reminder_days']))));
        if ($data['status'] === CycleStatus::Active->value
            && AparCycle::where('status', CycleStatus::Active->value)->when($cycle, fn ($q) => $q->whereKeyNot($cycle->id))->exists()) {
            throw ValidationException::withMessages(['status' => 'Another cycle is already active. Close it first.']);
        }

        return $data;
    }
}
