@extends('layouts.app')
@section('title', 'Grading scale')
@section('content')
<h1 class="h3 mb-1">Grading scale</h1>
<p class="small-muted">The overall score (1–10) gets the grade whose minimum it reaches. The lowest grade must start at 0. APARs already started keep the scale they started with.</p>
@php($rows = old('bands', $bands->map(fn ($b) => ['label' => $b->label, 'min_score' => (float) $b->min_score])->all()))
@php($rows = array_pad($rows, max(count($rows), 6), ['label' => '', 'min_score' => '']))
<form method="POST" action="{{ route('admin.grade-bands.update') }}" class="card col-lg-7" novalidate>
    @csrf @method('PUT')
    <div class="card-body">
        <table class="table">
            <thead><tr><th>Grade name</th><th>Minimum score (inclusive)</th></tr></thead>
            <tbody>
            @foreach($rows as $i => $b)
                <tr>
                    <td><label class="visually-hidden" for="bl{{ $i }}">Grade name</label><input class="form-control" id="bl{{ $i }}" name="bands[{{ $i }}][label]" value="{{ $b['label'] }}" maxlength="50"></td>
                    <td><label class="visually-hidden" for="bm{{ $i }}">Minimum</label><input class="form-control" id="bm{{ $i }}" type="number" step="0.01" min="0" max="10" name="bands[{{ $i }}][min_score]" value="{{ $b['min_score'] }}"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="small-muted">Leave both boxes empty in a row you do not need.</p>
        <button class="btn btn-primary" type="submit">Save scale</button>
    </div>
</form>
@endsection
