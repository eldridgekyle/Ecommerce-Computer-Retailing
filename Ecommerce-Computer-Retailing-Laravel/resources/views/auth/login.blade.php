@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<section class="container auth-shell">
    <div class="auth-card">
        <span class="eyebrow">Welcome back</span>
        <h1 class="mt-2">Sign in to SiliconVault</h1>
        <p class="text-secondary mb-4">Manage your account and keep your build moving.</p>
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" maxlength="190" value="{{ old('email') }}" autocomplete="email" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-100 rounded-pill py-2" type="submit">Sign in</button>
        </form>
        <p class="text-secondary text-center mt-4 mb-0">New to the shop? <a href="{{ route('register') }}">Create an account</a></p>
    </div>
</section>
@endsection
