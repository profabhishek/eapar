<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradeBand;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Grading scale (e.g. 9+ Outstanding). New APARs freeze the scale at initiation. */
class GradeBandController extends Controller
{
    public function edit(): View
    {
        return view('admin.grade-bands', ['bands' => GradeBand::orderByDesc('min_score')->get()]);
    }

    public function update(Request $request): RedirectResponse
    {
        // Drop rows left completely empty on the form.
        $rows = $request->input('bands');
        if (is_array($rows)) {
            $request->merge(['bands' => array_values(array_filter($rows, fn ($r) => ! is_array($r)
                || (($r['label'] ?? null) !== null && $r['label'] !== '') || (($r['min_score'] ?? null) !== null && $r['min_score'] !== '')))]);
        }

        $data = $request->validate([
            'bands' => ['required', 'array', 'min:2', 'max:10'],
            'bands.*' => ['array:label,min_score'],
            'bands.*.label' => ['required', 'string', 'min:2', 'max:50', 'distinct:ignore_case'],
            'bands.*.min_score' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:10', 'distinct'],
        ], [], ['bands.*.label' => 'grade name', 'bands.*.min_score' => 'minimum score']);

        $mins = array_map(fn ($b) => (float) $b['min_score'], $data['bands']);
        if (min($mins) != 0.0) {
            throw ValidationException::withMessages(['bands' => 'The lowest grade must start at 0 so that every score has a grade.']);
        }

        DB::transaction(function () use ($data) {
            GradeBand::query()->delete();
            foreach ($data['bands'] as $b) {
                GradeBand::create(['label' => trim($b['label']), 'min_score' => $b['min_score']]);
            }
        });
        Audit::log('grade_bands.updated', 'Updated grading scale', null, ['bands' => $data['bands']]);

        return back()->with('status', 'Grading scale saved. It applies to APARs initiated from now on.');
    }
}
