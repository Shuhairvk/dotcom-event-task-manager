@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="card auth-card">
    <h2>Login</h2>

    <form action="{{ route('login') }}" method="POST" novalidate>
        @csrf

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" class="{{ $errors->has('email') ? 'invalid' : '' }}">
        @error('email') <div class="error">{{ $message }}</div> @enderror

        <label for="password">Password</label>
        <input type="password" id="password" name="password">
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label style="font-weight: normal;">
            <input type="checkbox" name="remember" value="1" style="width:auto"> Remember me
        </label>

        <button type="submit" class="btn">Login</button>
    </form>

    <p>No account? <a href="{{ route('register') }}">Register</a></p>
</div>
@endsection