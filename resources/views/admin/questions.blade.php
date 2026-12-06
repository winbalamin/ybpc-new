@extends('layouts.app')

@section('title', 'AGM Questions')

@section('body')
<div id="main-wrapper" data-layout="horizontal">
    <header class="topbar">
        <nav class="navbar top-navbar">
            <div class="navbar-header">
                <a class="navbar-brand" href="{{ route('admin.dashboard') }}">
                    <span class="logo-text">
                        <img src="{{ asset('assets/images/logo-text.png') }}" alt="YBPC" class="light-logo">
                    </span>
                </a>
            </div>
        </nav>
    </header>
    <div class="page-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex bg-light">
                            <h4 class="card-title mb-0">မေးခွန်းများ</h4>
                            <div class="card-actions ml-auto">
                                <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Dashboard</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">ဒီမေးခွန်းတွေကို အစုရှယ်ယာရှင် မှတ်ပုံတင်တဲ့အခါ မေးပါမည်။ အဖြေက အတည်ပြုပါသည် / အတည်မပြုပါ ဖြစ်ပါတယ်။</p>
                            @if (session('status'))
                                <div class="alert alert-success">{{ session('status') }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger">{{ $errors->first() }}</div>
                            @endif

                            <form method="POST" action="{{ route('admin.sections.store') }}" class="border rounded p-3 mb-4">
                                @csrf
                                <h5>အပိုင်းအသစ်</h5>
                                <div class="form-row">
                                    <div class="col-md-9 mb-2">
                                        <input class="form-control" name="title" placeholder="အပိုင်းခေါင်းစဉ်" required maxlength="500">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <button class="btn btn-info btn-block" type="submit">အပိုင်းထည့်မည်</button>
                                    </div>
                                </div>
                            </form>

                            @foreach ($sections as $section)
                                <div class="border rounded p-3 mb-4">
                                    <div class="form-row align-items-center mb-3">
                                        <div class="col-md-8 mb-2">
                                            <form method="POST" action="{{ route('admin.sections.update', $section) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="input-group">
                                                    <input class="form-control" name="title" value="{{ $section->title }}" required maxlength="500">
                                                    <div class="input-group-append">
                                                        <button class="btn btn-primary" type="submit">ခေါင်းစဉ်သိမ်းမည်</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                        <div class="col-md-4 mb-2 text-right">
                                            <form method="POST" action="{{ route('admin.sections.move', $section) }}" class="d-inline">
                                                @csrf
                                                <button class="btn btn-light" type="submit" name="direction" value="up">အပေါ်</button>
                                                <button class="btn btn-light" type="submit" name="direction" value="down">အောက်</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.sections.destroy', $section) }}" class="d-inline" onsubmit="return confirm('ဤအပိုင်းကို ဖျက်မလား?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-outline-danger" type="submit">အပိုင်းဖျက်မည်</button>
                                            </form>
                                        </div>
                                    </div>

                                    @foreach ($section->questions as $question)
                                        <form method="POST" action="{{ route('admin.questions.update', $question) }}" class="border-top pt-3 mb-3">
                                            @csrf
                                            @method('PUT')
                                            <div class="form-group">
                                                <label>မေးခွန်း</label>
                                                <textarea class="form-control" name="body" rows="3" required maxlength="5000">{{ $question->body }}</textarea>
                                            </div>
                                            <div class="form-row">
                                                <div class="col-md-6 mb-2">
                                                    <select class="form-control" name="question_section_id">
                                                        @foreach ($sections as $option)
                                                            <option value="{{ $option->id }}" @selected($option->id === $section->id)>{{ $option->title }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6 mb-2">
                                                    <div class="form-check mt-2">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active-{{ $question->id }}" @checked($question->is_active)>
                                                        <label class="form-check-label" for="active-{{ $question->id }}">မှတ်ပုံတင်ပုံစံတွင် ပြမည်</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <button class="btn btn-primary" type="submit">သိမ်းမည်</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.questions.move', $question) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-light" type="submit" name="direction" value="up">အပေါ်</button>
                                            <button class="btn btn-light" type="submit" name="direction" value="down">အောက်</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.questions.destroy', $question) }}" class="d-inline" onsubmit="return confirm('ဤမေးခွန်းကို ဖျက်မလား?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger" type="submit">ဖျက်မည်</button>
                                        </form>
                                    @endforeach

                                    <form method="POST" action="{{ route('admin.questions.store') }}" class="border-top pt-3">
                                        @csrf
                                        <input type="hidden" name="question_section_id" value="{{ $section->id }}">
                                        <input type="hidden" name="is_active" value="1">
                                        <div class="form-group">
                                            <label for="new-question-{{ $section->id }}">မေးခွန်းအသစ်</label>
                                            <textarea class="form-control" id="new-question-{{ $section->id }}" name="body" rows="2" placeholder="မေးခွန်းစာသား" required maxlength="5000"></textarea>
                                        </div>
                                        <button class="btn btn-info" type="submit">မေးခွန်းထည့်မည်</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <footer class="footer">© 2024 Developed by <a href="https://aungkyawminn.me" target="_blank">Logika</a></footer>
    </div>
</div>
@endsection
