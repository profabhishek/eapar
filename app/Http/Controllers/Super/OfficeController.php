<?php

namespace App\Http\Controllers\Super;

use App\Enums\OfficeType;
use App\Http\Controllers\Controller;
use App\Models\Office;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Headquarters, Regional Offices and Missions/Posts. Deactivated, never deleted. */
class OfficeController extends Controller
{
    public function index(): View
    {
        return view('super.offices.index', [
            'offices' => Office::withCount(['users' => fn ($q) => $q->where('is_active', true)])->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('super.offices.form', ['office' => new Office(['is_active' => true, 'country' => 'India'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $o = Office::create($this->validated($request, null));
        Audit::log('office.created', "Created office {$o->name}", $o);

        return redirect()->route('super.offices.index')->with('status', 'Office added.');
    }

    public function edit(Office $office): View
    {
        return view('super.offices.form', compact('office'));
    }

    public function update(Request $request, Office $office): RedirectResponse
    {
        $data = $this->validated($request, $office);
        if ($office->is_active && ! $data['is_active'] && $office->users()->where('is_active', true)->exists()) {
            return back()->withInput()->withErrors(['is_active' => 'Active employees are posted in this office. Move them first.']);
        }
        $office->update($data);
        Audit::log('office.updated', "Updated office {$office->name}", $office, ['changed' => array_keys($office->getChanges())]);

        return redirect()->route('super.offices.index')->with('status', 'Office saved.');
    }

    private function validated(Request $request, ?Office $o): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', "regex:/^[\pL\pN\s.,'()&\/\-]+$/u", Rule::unique('offices', 'name')->ignore($o?->id)],
            'type' => ['required', Rule::enum(OfficeType::class)],
            'city' => ['nullable', 'string', 'max:100', "regex:/^[\pL\s.'\-]+$/u"],
            'country' => ['required', 'string', 'max:100', "regex:/^[\pL\s.'\-]+$/u"],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['is_active'] = (bool) $data['is_active'];

        return $data;
    }
}
