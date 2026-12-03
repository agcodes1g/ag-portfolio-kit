@extends('layouts.auth')
@section('title', 'Sign in')
@section('heading', 'Admin sign in')
@section('body')
<form method="POST" action="{{ route('admin.login.post') }}">
    @csrf
    <div class="agui-form-group">
        <label class="agui-form-label" for="email">Email</label>
        <input class="agui-form-control" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </div>
    <div class="agui-form-group">
        <label class="agui-form-label" for="password">Password</label>
        <input class="agui-form-control" id="password" type="password" name="password" required autocomplete="current-password">
    </div>
    <x-turnstile />
    <button class="agui-btn agui-btn-primary" style="width:100%" type="submit">Sign in</button>
</form>
{{-- Shown only while the owner has switched password reset on (Admin -> Settings). --}}
@if (\App\Support\AdminAuth::resetEnabled())
    <p style="text-align:center;margin:1rem 0 0;font-size:.9rem;"><a href="{{ route('admin.password.request') }}">Forgot password?</a></p>
@endif
@endsection
