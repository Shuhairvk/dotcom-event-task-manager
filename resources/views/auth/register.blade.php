@extends('layouts.app')

@section('title', 'Register')

@section('content')
<div class="card auth-card">
    <h2>Create account</h2>

    <form action="{{ route('register') }}" method="POST" novalidate>
        @csrf

        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" class="{{ $errors->has('name') ? 'invalid' : '' }}">
        @error('name') <div class="error">{{ $message }}</div> @enderror

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" class="{{ $errors->has('email') ? 'invalid' : '' }}">
        @error('email') <div class="error">{{ $message }}</div> @enderror

        <label for="phone">Phone (optional)</label>
        <input type="text" id="phone" name="phone" placeholder="05XXXXXXXX" value="{{ old('phone') }}" class="{{ $errors->has('phone') ? 'invalid' : '' }}">
        @error('phone') <div class="error">{{ $message }}</div> @enderror

        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="{{ $errors->has('password') ? 'invalid' : '' }}">
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label for="password_confirmation">Confirm password</label>
        <input type="password" id="password_confirmation" name="password_confirmation">

        <button type="submit" class="btn">Register</button>
    </form>

    <p>Already have an account? <a href="{{ route('login') }}">Login</a></p>
</div>
@endsection