<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Numerical grading on a 1–10 scale (one decimal place), weighted by section.
 */
class Grading
{
    /**
     * Validate grades for every parameter in the frozen grading definition.
     *
     * @return array<string,string> parameter id => score (string with one decimal)
     *
     * @throws ValidationException
     */
    public static function validate(array $grading, mixed $input, bool $final): array
    {
        $input = is_array($input) ? $input : [];
        $rules = [];
        $attributes = [];
        foreach ($grading as $section) {
            foreach ($section['parameters'] as $p) {
                $name = 'grades.'.$p['id'];
                $rules[$name] = [$final ? 'required' : 'nullable', 'numeric', 'decimal:0,1', 'min:1', 'max:10'];
                $attributes[$name] = '"'.$p['name'].'"';
            }
        }
        $validated = Validator::make(['grades' => $input], $rules, [], $attributes)->validate();

        $out = [];
        foreach ($grading as $section) {
            foreach ($section['parameters'] as $p) {
                $v = $validated['grades'][$p['id']] ?? null;
                $out[(string) $p['id']] = ($v === null || $v === '') ? null : number_format((float) $v, 1, '.', '');
            }
        }

        return $out;
    }

    public static function isComplete(array $grading, ?array $grades): bool
    {
        foreach ($grading as $section) {
            foreach ($section['parameters'] as $p) {
                if (! isset($grades[(string) $p['id']]) || $grades[(string) $p['id']] === null) {
                    return false;
                }
            }
        }

        return $grading !== [];
    }

    /** Section averages. @return array<int,float> section index => average */
    public static function sectionAverages(array $grading, ?array $grades): array
    {
        $avgs = [];
        foreach ($grading as $i => $section) {
            $vals = [];
            foreach ($section['parameters'] as $p) {
                $v = $grades[(string) $p['id']] ?? null;
                if ($v !== null) {
                    $vals[] = (float) $v;
                }
            }
            $avgs[$i] = $vals ? array_sum($vals) / count($vals) : null;
        }

        return $avgs;
    }

    /** Weighted overall score rounded to 2 decimals, as a string. */
    public static function overall(array $grading, array $grades): string
    {
        $total = 0.0;
        foreach (self::sectionAverages($grading, $grades) as $i => $avg) {
            $total += ($avg ?? 0) * $grading[$i]['weight'] / 100;
        }

        return number_format(round($total, 2), 2, '.', '');
    }

    /** Grade label from the frozen bands (sorted by min descending). */
    public static function band(array $bands, string|float $score): string
    {
        usort($bands, fn ($a, $b) => $b['min'] <=> $a['min']);
        foreach ($bands as $band) {
            if ((float) $score >= (float) $band['min']) {
                return $band['label'];
            }
        }

        return end($bands)['label'] ?? '—';
    }
}
