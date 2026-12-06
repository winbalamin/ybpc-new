@extends('layouts.app')

@section('title', 'AGM Registration Login')

@section('body')
<div class="main-wrapper">
    <div class="auth-wrapper d-flex no-block justify-content-center align-items-center">
        <div class="auth-box p-4 bg-white rounded">
            <div class="logo">
                <h3 class="box-title mb-3">Sign In</h3>
            </div>
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="form-group mb-3">
                    <input class="form-control" id="user-name" name="username" type="text" value="{{ old('username') }}" placeholder="Username" required>
                </div>
                <div class="form-group mb-4">
                    <input class="form-control" id="user-password" name="password" type="password" placeholder="Password" required>
                </div>
                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif
                <div class="form-group text-center mt-4">
                    <button class="btn btn-info btn-lg btn-block waves-effect waves-light" type="submit">Log In</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
