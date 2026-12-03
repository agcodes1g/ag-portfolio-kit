@extends('layouts.auth')
@section('title', 'Reset password')
@section('heading', 'Choose a new password')
@section('body')
<form method="POST" action="{{ route('admin.password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="agui-form-group">
        <label class="agui-form-label" for="email">Email</label>
        <input class="agui-form-control" id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">
    </div>
    <div class="agui-form-group">
        <label class="agui-form-label" for="password">New password</label>
        <input class="agui-form-control" id="password" type="password" name="password" required autocomplete="new-password">
        <p class="agui-form-hint">At least 12 characters with upper and lower case letters and a number.</p>
    </div>
    <div class="agui-form-group">
        <label class="agui-form-label" for="pc">Repeat new password</label>
        <input class="agui-form-control" id="pc" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>
    <button class="agui-btn agui-btn-primary" style="width:100%" type="submit">Change password</button>
</form>
@endsection
