@extends('partial.auth.main')

@section('content')
<form method="POST" action="{{ route('login') }}">
    @csrf

    <label for="email" class="form-label">Email</label>
    <div class="itm-field">
        <i class="bi bi-envelope"></i>
        <input id="email" type="text" class="form-control @error('email') is-invalid @enderror"
               name="email" value="{{ old('email') }}" autofocus placeholder="nama@perusahaan.co.id">
        @error('email')
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>

    <label for="password" class="form-label">Kata sandi</label>
    <div class="itm-field">
        <i class="bi bi-shield-lock"></i>
        <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
               name="password" required autocomplete="current-password" placeholder="••••••••">
        @error('password')
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>

    <div class="form-check d-flex align-items-center gap-2 mb-4 ps-0">
        <input class="form-check-input m-0" type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
        <label class="form-check-label mb-0" for="remember">Tetap masuk</label>
    </div>

    <button type="submit" class="btn btn-primary btn-lg">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
</form>
@endsection
