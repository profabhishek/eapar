@extends('layouts.app')
@section('title', $designation->exists ? 'Edit designation' : 'New designation')
@section('content')
<h1 class="h3 mb-3">{{ $designation->exists ? 'Edit designation' : 'New designation' }}</h1>
<form method="POST" action="{{ $designation->exists ? route('super.designations.update', $designation) : route('super.designations.store') }}" class="card col-lg-8" novalidate>
    @csrf @if($designation->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <div class="col-md-8"><label class="form-label fw-semibold" for="name">Designation name</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $designation->name) }}" maxlength="150" required></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="service_group">Group</label>
            <select class="form-select" id="service_group" name="service_group" required>
                @foreach(\App\Enums\ServiceGroup::cases() as $g)<option value="{{ $g->value }}" @selected(old('service_group', $designation->service_group?->value) === $g->value)>{{ $g->label() }}</option>@endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="level">Seniority level (1–100)</label>
            <input class="form-control @error('level') is-invalid @enderror" type="number" id="level" name="level" min="1" max="100" value="{{ old('level', $designation->level) }}" required>
            <div class="form-text">Higher = more senior. e.g. MTS 10, Assistant 20, Programme Officer 40, Director 70, DG 90.</div></div>
        <div class="col-md-8"><label class="form-label fw-semibold" for="form_template_id">APAR form for this designation</label>
            <select class="form-select @error('form_template_id') is-invalid @enderror" id="form_template_id" name="form_template_id">
                <option value="">— None —</option>
                @foreach($templates as $t)<option value="{{ $t->id }}" @selected((string) old('form_template_id', $designation->form_template_id) === (string) $t->id) @disabled(! $t->is_active)>{{ $t->name }}{{ $t->is_active ? '' : ' (inactive)' }}</option>@endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="is_active">Status</label>
            <select class="form-select" id="is_active" name="is_active">
                <option value="1" @selected((string) old('is_active', (int) $designation->is_active) === '1')>Active</option>
                <option value="0" @selected((string) old('is_active', (int) $designation->is_active) === '0')>Inactive</option>
            </select></div>
    </div>
    <div class="card-footer d-flex gap-2"><button class="btn btn-primary" type="submit">Save</button><a class="btn btn-outline-secondary" href="{{ route('super.designations.index') }}">Cancel</a></div>
</form>
@endsection
