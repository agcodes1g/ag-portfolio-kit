@extends('layouts.auth')
@section('title', 'Two-step check')
@section('heading', 'Two-step check')
@section('body')
<form method="POST" action="{{ route('admin.two-factor.verify') }}">
    @csrf
    <p class="agui-form-hint" style="margin-top:0">Enter the 6-digit code from your authenticator app, or one of your recovery codes.</p>
    <div class="agui-form-group">
        <label class="agui-form-label" for="code">Code</label>
        <input class="agui-form-control" id="code" name="code" required autofocus autocomplete="one-time-code" inputmode="text" maxlength="32">
    </div>
    <button class="agui-btn agui-btn-primary" style="width:100%" type="submit">Verify</button>
</form>
<p style="text-align:center;margin:1rem 0 0;font-size:.9rem;"><a href="{{ route('admin.login') }}">Start over</a></p>
@endsection
