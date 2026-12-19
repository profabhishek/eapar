@extends('layouts.app')
@section('title', $office->exists ? 'Edit office' : 'New office')
@section('content')
<h1 class="h3 mb-3">{{ $office->exists ? 'Edit office' : 'New office' }}</h1>
<form method="POST" action="{{ $office->exists ? route('super.offices.update', $office) : route('super.offices.store') }}" class="card col-lg-8" novalidate>
    @csrf @if($office->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <div class="col-md-8"><label class="form-label fw-semibold" for="name">Name</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $office->name) }}" maxlength="150" required></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="type">Type</label>
            <select class="form-select" id="type" name="type" required>
                @foreach(\App\Enums\OfficeType::cases() as $t)<option value="{{ $t->value }}" @selected(old('type', $office->type?->value) === $t->value)>{{ $t->label() }}</option>@endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="city">City</label>
            <input class="form-control @error('city') is-invalid @enderror" id="city" name="city" value="{{ old('city', $office->city) }}" maxlength="100"></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="country">Country</label>
            <input class="form-control @error('country') is-invalid @enderror" id="country" name="country" value="{{ old('country', $office->country) }}" maxlength="100" required></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="is_active">Status</label>
            <select class="form-select" id="is_active" name="is_active">
                <option value="1" @selected((string) old('is_active', (int) $office->is_active) === '1')>Active</option>
                <option value="0" @selected((string) old('is_active', (int) $office->is_active) === '0')>Inactive</option>
            </select></div>
    </div>
    <div class="card-footer d-flex gap-2"><button class="btn btn-primary" type="submit">Save</button><a class="btn btn-outline-secondary" href="{{ route('super.offices.index') }}">Cancel</a></div>
</form>
@endsection
