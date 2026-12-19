{{--
    $grading  frozen grading definition
    $values   parameter id => score
    $editable inputs or read-only
    $compare  optional second set (shown as a read-only column, e.g. RO grades beside RVO inputs)
    $compareLabel, $label
--}}
@php($values = $values ?? [])
@php($compare = $compare ?? null)
<div class="table-responsive" @if($editable) data-grade-table @endif>
<table class="table align-middle">
    <thead>
    <tr class="small-muted">
        <th>Parameter</th>
        @if($compare !== null)<th>{{ $compareLabel }}</th>@endif
        <th>{{ $label }} (1–10)</th>
    </tr>
    </thead>
    <tbody>
    @foreach($grading as $si => $section)
        @php($avg = \App\Services\Grading::sectionAverages([$section], $values)[0])
        <tr class="table-light" data-section="{{ $si }}" data-weight="{{ $section['weight'] }}">
            <th colspan="{{ $compare !== null ? 2 : 1 }}">{{ $section['name'] }} ({{ $section['weight'] }}%)</th>
            <th>Average <span data-section-avg>{{ $avg !== null ? number_format($avg, 2) : '—' }}</span></th>
        </tr>
        @foreach($section['parameters'] as $p)
            @php($v = $editable ? old('grades.'.$p['id'], $values[(string) $p['id']] ?? null) : ($values[(string) $p['id']] ?? null))
            <tr>
                <td><label @if($editable) for="grade_{{ $p['id'] }}" @endif>{{ $p['name'] }}</label></td>
                @if($compare !== null)<td>{{ $compare[(string) $p['id']] ?? '—' }}</td>@endif
                <td>
                    @if($editable)
                        <input class="form-control grade-input @error('grades.'.$p['id']) is-invalid @enderror" id="grade_{{ $p['id'] }}" type="number" name="grades[{{ $p['id'] }}]"
                               min="1" max="10" step="0.1" value="{{ $v }}" data-grade data-section="{{ $si }}" inputmode="decimal">
                        @error('grades.'.$p['id'])<div class="text-danger small">{{ $message }}</div>@enderror
                    @else
                        <strong>{{ $v ?? '—' }}</strong>
                    @endif
                </td>
            </tr>
        @endforeach
    @endforeach
    </tbody>
    @if($editable)
        <tfoot><tr><th colspan="{{ $compare !== null ? 2 : 1 }}" class="text-end">Overall (weighted, calculated again on the server)</th><th><span data-overall>—</span></th></tr></tfoot>
    @endif
</table>
</div>
