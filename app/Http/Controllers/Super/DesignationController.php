<?php

namespace App\Http\Controllers\Super;

use App\Enums\ServiceGroup;
use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\FormTemplate;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Designations are never deleted (old APARs and users refer to them); they can be deactivated.
 */
class DesignationController extends Controller
{
    public function index(): View
    {
        return view('super.designations.index', [
            'designations' => Designation::with('formTemplate')->withCount(['users' => fn ($q) => $q->where('is_active', true)])
                ->orderByDesc('level')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('super.designations.form', ['designation' => new Designation(['is_active' => true]), 'templates' => FormTemplate::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = Designation::create($this->validated($request, null));
        Audit::log('designation.created', "Created designation {$d->name}", $d);

        return redirect()->route('super.designations.index')->with('status', 'Designation added.');
    }

    public function edit(Designation $designation): View
    {
        return view('super.designations.form', ['designation' => $designation, 'templates' => FormTemplate::orderBy('name')->get()]);
    }

    public function update(Request $request, Designation $designation): RedirectResponse
    {
        $data = $this->validated($request, $designation);
        if ($designation->is_active && ! $data['is_active'] && $designation->users()->where('is_active', true)->exists()) {
            return back()->withInput()->withErrors(['is_active' => 'Active employees hold this designation. Move them to another designation first.']);
        }
        $designation->update($data);
        Audit::log('designation.updated', "Updated designation {$designation->name}", $designation, ['changed' => array_keys($designation->getChanges())]);

        return redirect()->route('super.designations.index')->with('status', 'Designation saved.');
    }

    private function validated(Request $request, ?Designation $d): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', "regex:/^[\pL\pN\s.,'()&\/\-]+$/u", Rule::unique('designations', 'name')->ignore($d?->id)],
            'service_group' => ['required', Rule::enum(ServiceGroup::class)],
            'level' => ['required', 'integer', 'min:1', 'max:100'],
            'form_template_id' => ['nullable', 'integer', Rule::exists('form_templates', 'id')->where('is_active', true)],
            'is_active' => ['required', 'boolean'],
        ], ['name.regex' => 'The name contains characters that are not allowed.'], ['form_template_id' => 'APAR form', 'level' => 'seniority level']);
        $data['is_active'] = (bool) $data['is_active'];

        return $data;
    }
}
