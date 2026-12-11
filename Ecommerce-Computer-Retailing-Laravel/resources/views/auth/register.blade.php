@extends('layouts.app')

@section('title', 'Create an account')

@section('content')
<section class="container auth-shell">
    <div class="auth-card">
        <span class="eyebrow">Join the community</span>
        <h1 class="mt-2">Create your account</h1>
        <p class="text-secondary mb-4">Save time at checkout and follow your orders.</p>
        <form method="post" action="{{ route('register.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="full_name">Full name</label>
                <input class="form-control" id="full_name" name="full_name" maxlength="120" value="{{ old('full_name') }}" autocomplete="name" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" maxlength="190" value="{{ old('email') }}" autocomplete="email" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirmation">Confirm password</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100 rounded-pill py-2" type="submit">Create account</button>
        </form>
        <p class="text-secondary text-center mt-4 mb-0">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
</section>
@endsection
