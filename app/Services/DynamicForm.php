<?php

namespace App\Services;

use App\Enums\FieldType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Server-side validation of answers to an admin-built form.
 *
 * Every field type has strict rules. Only keys defined in the frozen form are ever stored:
 * anything else in the request is dropped. Draft saves check types and limits but not "required".
 */
class DynamicForm
{
    /**
     * @param  array  $fields  field definitions from the APAR's form snapshot (one stage)
     * @param  array  $input  raw "answers" array from the request
     * @param  bool  $final  true on submit (required fields enforced), false for draft save
     * @return array cleaned answers keyed by field key
     *
     * @throws ValidationException
     */
    public static function validate(array $fields, array $input, bool $final): array
    {
        $rules = [];
        $attributes = [];

        foreach ($fields as $field) {
            $type = FieldType::from($field['type']);
            if (! $type->isInput()) {
                continue;
            }
            $key = $field['key'];
            $name = 'answers.'.$key;
            $attributes[$name] = '"'.$field['label'].'"';
            $presence = ($final && $field['required']) ? 'required' : 'nullable';
            $min = $field['min'];
            $max = $field['max'];

            switch ($type) {
                case FieldType::Text:
                case FieldType::Textarea:
                    $hardMax = $type->defaultMaxLength();
                    $r = [$presence, 'string', 'max:'.(int) min($max ?? $hardMax, $hardMax)];
                    if ($final && $min !== null && $min > 0) {
                        $r[] = 'min:'.(int) $min;
                    }
                    // No control characters other than tab/newline.
                    $r[] = 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/';
                    $rules[$name] = $r;
                    break;

                case FieldType::Number:
                    $r = [$presence, 'numeric', 'decimal:0,2'];
                    $r[] = 'min:'.($min ?? -999999999999);
                    $r[] = 'max:'.($max ?? 999999999999);
                    $rules[$name] = $r;
                    break;

                case FieldType::Date:
                    $rules[$name] = [$presence, 'date_format:Y-m-d', 'after_or_equal:1950-01-01', 'before_or_equal:2100-12-31'];
                    break;

                case FieldType::Email:
                    $rules[$name] = [$presence, 'string', 'max:191', 'email:rfc'];
                    break;

                case FieldType::Select:
                case FieldType::Radio:
                    $rules[$name] = [$presence, 'string', Rule::in($field['options'])];
                    break;

                case FieldType::YesNo:
                    $rules[$name] = [$presence, 'string', Rule::in(['Yes', 'No'])];
                    break;

                case FieldType::Checkboxes:
                    $maxSel = $max !== null ? min((int) $max, count($field['options'])) : count($field['options']);
                    $r = [$presence, 'array', 'max:'.$maxSel];
                    if ($final && $field['required']) {
                        $r[] = 'min:'.max(1, (int) ($min ?? 1));
                    }
                    $rules[$name] = $r;
                    $rules[$name.'.*'] = ['string', 'distinct', Rule::in($field['options'])];
                    break;

                default:
                    break;
            }
        }

        $data = ['answers' => is_array($input) ? $input : []];
        $validator = Validator::make($data, $rules, [], $attributes);

        // Non-required checkboxes with a minimum: if any are ticked, the minimum applies.
        $validator->after(function ($v) use ($fields, $data, $final) {
            if (! $final) {
                return;
            }
            foreach ($fields as $field) {
                if ($field['type'] !== FieldType::Checkboxes->value || $field['required'] || ! $field['min']) {
                    continue;
                }
                $chosen = $data['answers'][$field['key']] ?? [];
                if (is_array($chosen) && count($chosen) > 0 && count($chosen) < $field['min']) {
                    $v->errors()->add('answers.'.$field['key'], 'Select at least '.(int) $field['min'].' options for "'.$field['label'].'".');
                }
            }
        });

        $validated = $validator->validate();

        return self::clean($fields, $validated['answers'] ?? []);
    }

    /** Keep only defined keys, normalise types. */
    private static function clean(array $fields, array $answers): array
    {
        $out = [];
        foreach ($fields as $field) {
            $type = FieldType::from($field['type']);
            if (! $type->isInput()) {
                continue;
            }
            $value = $answers[$field['key']] ?? null;
            if ($value === null || $value === '' || $value === []) {
                $out[$field['key']] = null;

                continue;
            }
            $out[$field['key']] = match ($type) {
                FieldType::Checkboxes => array_values(array_intersect($field['options'], $value)), // option order, no dupes
                FieldType::Number => (string) $value,
                default => (string) $value,
            };
        }

        return $out;
    }

    /** Are all required fields of a stage filled in already-stored data? Used before final transitions. */
    public static function missingRequired(array $fields, ?array $data): array
    {
        $missing = [];
        foreach ($fields as $field) {
            if (FieldType::from($field['type'])->isInput() && $field['required']) {
                $v = $data[$field['key']] ?? null;
                if ($v === null || $v === '' || $v === []) {
                    $missing[] = $field['label'];
                }
            }
        }

        return $missing;
    }
}
