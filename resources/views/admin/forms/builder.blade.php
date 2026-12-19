@extends('layouts.app')
@section('title', $form ? 'Edit form – '.$form->name : 'New APAR form')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0">{{ $form ? 'Edit APAR form' : 'New APAR form' }}</h1>
        @if($form)<div class="small-muted">Version {{ $form->version }} · used by {{ $form->designations()->count() }} designation(s). Saving creates version {{ $form->version + 1 }}; APARs already started keep their own version.</div>@endif
    </div>
    <a class="btn btn-outline-secondary" href="{{ route('admin.forms.index') }}">Back to forms</a>
</div>

<form method="POST" action="{{ $form ? route('admin.forms.update', $form) : route('admin.forms.store') }}" id="builder-form" novalidate>
    @csrf
    @if($form) @method('PUT') @endif
    <input type="hidden" name="definition" id="definition">

    <div class="card mb-4"><div class="card-body row g-3">
        <div class="col-md-5">
            <label class="form-label fw-semibold" for="name">Form name</label>
            <input class="form-control" id="name" name="name" value="{{ old('name', $form?->name) }}" maxlength="150" required>
        </div>
        <div class="col-md-5">
            <label class="form-label fw-semibold" for="description">Description</label>
            <input class="form-control" id="description" name="description" value="{{ old('description', $form?->description) }}" maxlength="500">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-semibold" for="is_active">Status</label>
            <select class="form-select" id="is_active" name="is_active">
                <option value="1" @selected((string) old('is_active', $form ? (int) $form->is_active : 1) === '1')>Active</option>
                <option value="0" @selected((string) old('is_active', $form ? (int) $form->is_active : 1) === '0')>Inactive</option>
            </select>
        </div>
    </div></div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>Form fields</strong><span class="small-muted">Drag <i class="bi bi-grip-vertical"></i> to change the order. Click a field to edit it.</span>
                </div>
                <div class="card-body">
                    <div id="fields-list" class="d-flex flex-column gap-2"></div>
                    <p id="fields-empty" class="small-muted mb-0">No fields yet. Add fields from the list on the right.</p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>Numerical grading (filled by Reporting and Reviewing Officers, 1–10)</strong>
                    <span class="small-muted">Weights total: <strong id="weight-total">0</strong>%</span>
                </div>
                <div class="card-body">
                    <div id="sections-list" class="d-flex flex-column gap-3"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-3" id="add-section"><i class="bi bi-plus"></i> Add grading section</button>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card mb-4 position-sticky top-0">
                <div class="card-header"><strong>Add a field</strong></div>
                <div class="card-body">
                    <label class="form-label small fw-semibold" for="new-stage">Filled by</label>
                    <select class="form-select form-select-sm mb-3" id="new-stage">
                        @foreach($stages as $s)<option value="{{ $s['value'] }}">{{ $s['label'] }}</option>@endforeach
                    </select>
                    <div class="d-grid gap-2" id="palette">
                        @foreach($types as $t)
                            <button type="button" class="btn btn-sm btn-outline-secondary text-start" data-add-type="{{ $t['value'] }}"><i class="bi bi-plus-circle"></i> {{ $t['label'] }}</button>
                        @endforeach
                    </div>
                    <hr>
                    <p class="small-muted mb-0">Every rule you set here (required, options, lengths, number ranges) is checked again on the server when the form is filled. Built-in fields not shown here: RO/RVO selection, pen picture, integrity, fitness for promotion and RVO remarks.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mb-5">
        <button class="btn btn-primary btn-lg" type="submit">Save form</button>
        <a class="btn btn-outline-secondary btn-lg" href="{{ route('admin.forms.index') }}">Cancel</a>
    </div>
</form>

@php($boot = ['definition' => (is_string(old('definition')) && is_array(json_decode(old('definition'), true))) ? json_decode(old('definition'), true) : $definition, 'types' => $types, 'stages' => $stages])
<script type="application/json" id="builder-data">{!! json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
@push('scripts')
<script src="{{ asset('vendor/sortable/Sortable.min.js') }}"></script>
<script src="{{ asset('js/form-builder.js') }}"></script>
@endpush
