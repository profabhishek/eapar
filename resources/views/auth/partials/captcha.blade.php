<div class="mb-3">
    <label class="form-label" for="captcha">Security code</label>
    <div class="d-flex align-items-center gap-2 mb-2">
        <img src="{{ route('captcha') }}?t={{ now()->timestamp }}{{ random_int(100, 999) }}" data-captcha-image="{{ route('captcha') }}"
             width="200" height="64" class="border rounded" alt="Security code image: type the 5 characters shown">
        <button type="button" class="btn btn-outline-secondary" data-captcha-refresh aria-label="Show a new security code">
            <i class="bi bi-arrow-clockwise"></i> New code
        </button>
    </div>
    <input class="form-control @error('captcha') is-invalid @enderror" id="captcha" name="captcha" maxlength="10" required
           autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="captchaHelp">
    <div id="captchaHelp" class="form-text">Type the 5 characters in the image. Capital or small letters both work.</div>
</div>
