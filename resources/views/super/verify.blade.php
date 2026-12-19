@extends('layouts.app')
@section('title', 'Verify APAR PDF')
@section('content')
<h1 class="h3 mb-1">Verify an APAR PDF</h1>
<p class="small-muted">Upload a PDF to check that it is an unaltered copy of an archived APAR. The file’s SHA-256 fingerprint is compared with the one stored when the APAR was finalised.</p>
@if(session('verify'))
    <div class="alert {{ session('verify')['ok'] ? 'alert-success' : 'alert-danger' }}">{{ session('verify')['text'] }}</div>
@endif
<form method="POST" action="{{ route('super.verify.check') }}" enctype="multipart/form-data" class="card col-lg-6" novalidate>@csrf
    <div class="card-body">
        <label class="form-label" for="file">PDF file (max 10 MB)</label>
        <input class="form-control mb-3" type="file" id="file" name="file" accept="application/pdf" required>
        <button class="btn btn-primary" type="submit">Verify</button>
    </div>
</form>
@endsection
