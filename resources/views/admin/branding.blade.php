@extends('layouts.app')

@section('title', 'ခေါင်းစဉ်နှင့် လိုဂို')

@section('body')
<div id="main-wrapper" data-layout="horizontal">
    <header class="topbar">
        <nav class="navbar top-navbar">
            <div class="navbar-header">
                @include('partials.brand-logo', ['href' => route('admin.dashboard')])
            </div>
        </nav>
    </header>
    <div class="page-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex bg-light">
                            <h4 class="card-title mb-0">ခေါင်းစဉ်နှင့် လိုဂို</h4>
                            <div class="card-actions ml-auto">
                                <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Dashboard</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">စာရင်းသွင်းစာမျက်နှာ၏ ခေါင်းစဉ်နှင့် အပေါ်ရှိ လိုဂိုကို ပြောင်းနိုင်ပါသည်။</p>
                            @if (session('status'))
                                <div class="alert alert-success">{{ session('status') }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger">{{ $errors->first() }}</div>
                            @endif

                            <form method="POST" action="{{ route('admin.branding.update') }}" enctype="multipart/form-data" class="border rounded p-3">
                                @csrf
                                <div class="form-group">
                                    <label for="main-title">Main Title</label>
                                    <textarea id="main-title" name="main_title" class="form-control" rows="3" maxlength="500" required>{{ old('main_title', $branding->main_title) }}</textarea>
                                </div>
                                <div class="form-group">
                                    <label>လက်ရှိလိုဂို</label>
                                    <div class="mb-2">
                                        <img src="{{ $branding->logoUrl() }}" alt="{{ $branding->main_title }}" style="max-height:64px;width:auto;">
                                    </div>
                                    <label for="logo">လိုဂိုအသစ် (JPG, PNG, WEBP, 2MB အထိ)</label>
                                    <input id="logo" name="logo" class="form-control-file" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                </div>
                                @if ($branding->hasCustomLogo())
                                    <div class="form-group form-check">
                                        <input id="remove-logo" name="remove_logo" class="form-check-input" type="checkbox" value="1">
                                        <label class="form-check-label" for="remove-logo">မူလလိုဂိုသို့ ပြန်ထားမည်</label>
                                    </div>
                                @endif
                                <button class="btn btn-info" type="submit">သိမ်းမည်</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <footer class="footer">© 2026 Developed by <a href="https://winthinassociates.com" target="_blank">Win Thin & Associates</a></footer>
    </div>
</div>
@endsection
