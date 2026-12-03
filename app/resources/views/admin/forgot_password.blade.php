@extends('layouts.auth')
@section('title', 'Forgot password')
@section('heading', 'Forgot password')
@section('body')
<form method="POST" action="{{ route('admin.password.email') }}">
    @csrf
    <p class="agui-form-hint" style="margin-top:0">Enter your admin email. If it matches an account we will send a reset link.</p>
    <div class="agui-form-group">
        <label class="agui-form-label" for="email">Email</label>
        <input class="agui-form-control" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </div>
    <x-turnstile />
    <button class="agui-btn agui-btn-primary" style="width:100%" type="submit">Send reset link</button>
</form>
<p style="text-align:center;margin:1rem 0 0;font-size:.9rem;"><a href="{{ route('admin.login') }}">Back to sign in</a></p>
@endsection
