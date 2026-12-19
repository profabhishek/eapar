<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FieldStage;
use App\Enums\FieldType;
use App\Http\Controllers\Controller;
use App\Models\FormTemplate;
use App\Services\FormDefinition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FormTemplateController extends Controller
{
    public function index(): View
    {
        $templates = FormTemplate::withCount(['fields', 'designations'])->orderBy('name')->get();

        return view('admin.forms.index', compact('templates'));
    }

    public function create(): View
    {
        return $this->builder(null);
    }

    public function edit(FormTemplate $form): View
    {
        return $this->builder($form);
    }

    private function builder(?FormTemplate $form): View
    {
        return view('admin.forms.builder', [
            'form' => $form,
            'definition' => FormDefinition::toBuilder($form),
            'types' => collect(FieldType::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label(), 'options' => $t->hasOptions(), 'limit' => $t->limitMeaning(), 'input' => $t->isInput()])->all(),
            'stages' => collect(FieldStage::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $meta = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150', 'unique:form_templates,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);
        $definition = FormDefinition::parse($request->input('definition'));

        $form = new FormTemplate($meta);
        $form->save();
        FormDefinition::save($form, $definition, $request->user(), true);

        return redirect()->route('admin.forms.edit', $form)->with('status', 'Form created.');
    }

    public function update(Request $request, FormTemplate $form): RedirectResponse
    {
        $meta = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150', Rule::unique('form_templates', 'name')->ignore($form->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);
        $definition = FormDefinition::parse($request->input('definition'));

        $form->fill($meta);
        FormDefinition::save($form, $definition, $request->user(), false);

        return redirect()->route('admin.forms.edit', $form)
            ->with('status', "Form saved as version {$form->version}. APARs already started keep the version they started with.");
    }
}
