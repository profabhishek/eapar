<?php

namespace App\Services;

use App\Enums\FieldStage;
use App\Enums\FieldType;
use App\Models\FormTemplate;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validates and saves a form definition coming from the drag-and-drop builder.
 * The builder posts one JSON document; nothing in it is trusted until checked here.
 */
class FormDefinition
{
    public const MAX_FIELDS = 150;

    /** @throws ValidationException */
    public static function parse(?string $json): array
    {
        $data = json_decode((string) $json, true, 8);
        if (! is_array($data)) {
            throw ValidationException::withMessages(['definition' => 'The form definition could not be read. Reload the page and try again.']);
        }

        $v = Validator::make($data, [
            'fields' => ['present', 'array', 'max:'.self::MAX_FIELDS],
            'fields.*' => ['array:key,stage,type,label,help_text,required,options,min,max'],
            'fields.*.key' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{0,49}$/', 'distinct'],
            'fields.*.stage' => ['required', Rule::enum(FieldStage::class)],
            'fields.*.type' => ['required', Rule::enum(FieldType::class)],
            'fields.*.label' => ['required', 'string', 'min:2', 'max:300'],
            'fields.*.help_text' => ['nullable', 'string', 'max:500'],
            'fields.*.required' => ['required', 'boolean'],
            'fields.*.options' => ['nullable', 'array', 'max:100'],
            'fields.*.options.*' => ['required', 'string', 'min:1', 'max:200'],
            'fields.*.min' => ['nullable', 'numeric', 'min:-999999999999', 'max:999999999999'],
            'fields.*.max' => ['nullable', 'numeric', 'min:-999999999999', 'max:999999999999'],

            'grading' => ['required', 'array', 'min:1', 'max:10'],
            'grading.*' => ['array:name,weight,parameters'],
            'grading.*.name' => ['required', 'string', 'min:2', 'max:150', 'distinct:ignore_case'],
            'grading.*.weight' => ['required', 'integer', 'min:1', 'max:100'],
            'grading.*.parameters' => ['required', 'array', 'min:1', 'max:20'],
            'grading.*.parameters.*' => ['array:name'],
            'grading.*.parameters.*.name' => ['required', 'string', 'min:2', 'max:200'],
        ], [
            'fields.*.key.regex' => 'Field :position has an invalid internal key.',
            'grading.required' => 'Add at least one grading section.',
        ]);

        $v->after(function ($v) use ($data) {
            $fields = $data['fields'] ?? [];
            if (! is_array($fields)) {
                return;
            }
            $employeeInputs = 0;
            foreach ($fields as $i => $f) {
                if (! is_array($f)) {
                    continue;
                }
                $n = $i + 1;
                $type = FieldType::tryFrom((string) ($f['type'] ?? ''));
                $label = '"'.($f['label'] ?? 'field '.$n).'"';
                if (! $type) {
                    continue;
                }
                if ($type->isInput() && ($f['stage'] ?? null) === FieldStage::Employee->value) {
                    $employeeInputs++;
                }
                $opts = $f['options'] ?? [];
                if ($type->hasOptions()) {
                    if (! is_array($opts) || count($opts) < 2) {
                        $v->errors()->add("fields.$i.options", "Field $label needs at least 2 options.");
                    } elseif (count(array_unique(array_map('mb_strtolower', array_map('trim', $opts)))) !== count($opts)) {
                        $v->errors()->add("fields.$i.options", "Field $label has duplicate options.");
                    }
                }
                $min = $f['min'] ?? null;
                $max = $f['max'] ?? null;
                if ($min !== null && $max !== null && is_numeric($min) && is_numeric($max) && $min > $max) {
                    $v->errors()->add("fields.$i.min", "Field $label: minimum is greater than maximum.");
                }
                $meaning = $type->limitMeaning();
                if ($meaning === 'length' || $meaning === 'selections') {
                    foreach (['min' => $min, 'max' => $max] as $k => $val) {
                        if ($val !== null && (! is_numeric($val) || (float) $val != (int) $val || $val < 0)) {
                            $v->errors()->add("fields.$i.$k", "Field $label: $k must be a whole number of 0 or more.");
                        }
                    }
                    if ($meaning === 'length' && $max !== null && is_numeric($max) && $max > $type->defaultMaxLength()) {
                        $v->errors()->add("fields.$i.max", "Field $label: maximum length cannot exceed ".$type->defaultMaxLength().'.');
                    }
                    if ($meaning === 'selections' && is_array($opts) && $max !== null && is_numeric($max) && $max > count($opts)) {
                        $v->errors()->add("fields.$i.max", "Field $label: maximum selections cannot exceed the number of options.");
                    }
                }
            }
            if ($employeeInputs === 0) {
                $v->errors()->add('fields', 'The form needs at least one input field for the employee (self-appraisal).');
            }
            $grading = $data['grading'] ?? [];
            if (is_array($grading) && $grading !== []) {
                $sum = array_sum(array_map(fn ($s) => is_array($s) ? (int) ($s['weight'] ?? 0) : 0, $grading));
                if ($sum !== 100) {
                    $v->errors()->add('grading', "Grading section weights must add up to 100% (now {$sum}%).");
                }
                foreach ($grading as $i => $s) {
                    $names = array_map(fn ($p) => mb_strtolower(trim((string) ($p['name'] ?? ''))), (array) ($s['parameters'] ?? []));
                    if (count(array_unique($names)) !== count($names)) {
                        $v->errors()->add("grading.$i.parameters", 'Section "'.($s['name'] ?? '').'" has duplicate parameters.');
                    }
                }
            }
        });

        $valid = $v->validate();

        // Normalise: drop settings that do not apply to a type, so nothing meaningless is stored.
        $fields = [];
        foreach ($valid['fields'] as $i => $f) {
            $type = FieldType::from($f['type']);
            $meaning = $type->limitMeaning();
            $fields[] = [
                'field_key' => $f['key'],
                'stage' => $f['stage'],
                'type' => $type->value,
                'label' => trim($f['label']),
                'help_text' => isset($f['help_text']) && trim((string) $f['help_text']) !== '' ? trim($f['help_text']) : null,
                'is_required' => $type->isInput() ? (bool) $f['required'] : false,
                'options' => $type->hasOptions() ? array_values(array_map('trim', $f['options'])) : null,
                'min_value' => $meaning ? ($f['min'] ?? null) : null,
                'max_value' => $meaning ? ($f['max'] ?? null) : null,
                'sort_order' => $i + 1,
            ];
        }

        $grading = [];
        foreach ($valid['grading'] as $i => $s) {
            $grading[] = [
                'name' => trim($s['name']),
                'weight' => (int) $s['weight'],
                'sort_order' => $i + 1,
                'parameters' => array_map(fn ($p, $j) => ['name' => trim($p['name']), 'sort_order' => $j + 1], $s['parameters'], array_keys($s['parameters'])),
            ];
        }

        return ['fields' => $fields, 'grading' => $grading];
    }

    /** Replace a template's fields and grading. APARs already initiated keep their own frozen copy. */
    public static function save(FormTemplate $template, array $definition, User $by, bool $isNew): void
    {
        DB::transaction(function () use ($template, $definition, $by, $isNew) {
            $template->fields()->delete();
            $template->gradingSections()->delete(); // parameters cascade
            foreach ($definition['fields'] as $f) {
                $template->fields()->create($f);
            }
            foreach ($definition['grading'] as $s) {
                $section = $template->gradingSections()->create(['name' => $s['name'], 'weight' => $s['weight'], 'sort_order' => $s['sort_order']]);
                foreach ($s['parameters'] as $p) {
                    $section->parameters()->create($p);
                }
            }
            if (! $isNew) {
                $template->version = $template->version + 1;
            }
            $template->updated_by = $by->id;
            $template->save();
        });

        Audit::log($isNew ? 'form.created' : 'form.updated', ($isNew ? 'Created' : 'Updated')." APAR form \"{$template->name}\" (version {$template->version})", $template, [
            'fields' => count($definition['fields']), 'sections' => count($definition['grading']),
        ]);
    }

    /** Current definition in the builder's JSON shape. */
    public static function toBuilder(?FormTemplate $template): array
    {
        if (! $template) {
            return ['fields' => [], 'grading' => [
                ['name' => 'Work output', 'weight' => 40, 'parameters' => [['name' => 'Accomplishment of planned work'], ['name' => 'Quality of output'], ['name' => 'Analytical ability']]],
                ['name' => 'Personal attributes', 'weight' => 30, 'parameters' => [['name' => 'Attitude to work'], ['name' => 'Sense of responsibility'], ['name' => 'Communication skills']]],
                ['name' => 'Functional competency', 'weight' => 30, 'parameters' => [['name' => 'Knowledge of rules and procedures'], ['name' => 'Coordination ability']]],
            ]];
        }
        $template->load(['fields', 'gradingSections.parameters']);

        return [
            'fields' => $template->fields->map(fn ($f) => [
                'key' => $f->field_key,
                'stage' => $f->stage->value,
                'type' => $f->type->value,
                'label' => $f->label,
                'help_text' => $f->help_text,
                'required' => $f->is_required,
                'options' => $f->options ?? [],
                'min' => $f->min_value !== null ? (float) $f->min_value : null,
                'max' => $f->max_value !== null ? (float) $f->max_value : null,
            ])->values()->all(),
            'grading' => $template->gradingSections->map(fn ($s) => [
                'name' => $s->name,
                'weight' => $s->weight,
                'parameters' => $s->parameters->map(fn ($p) => ['name' => $p->name])->values()->all(),
            ])->values()->all(),
        ];
    }
}
