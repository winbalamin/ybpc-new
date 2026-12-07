@extends('layouts.app')

@section('title', $branding->main_title)

@push('styles')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet">
    <style>
        .register-page .thumb-img {
            width: auto;
            max-width: 100%;
            height: auto;
        }
        .register-page .agm-question p,
        .register-page .card-title,
        .register-page .footer {
            overflow-wrap: break-word;
        }
        .register-page .agm-documents {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .register-page .agm-document {
            display: flex;
            align-items: center;
            min-height: 44px;
            padding: 10px 14px;
            border: 1px solid #d5dee8;
            border-radius: 8px;
            background: #f7fafc;
            line-height: 1.5;
        }
        .register-page .agm-help {
            margin: 0;
            line-height: 1.7;
            overflow-wrap: break-word;
        }
        .register-page .agm-question {
            padding-bottom: 0.85rem;
            margin-bottom: 1.15rem;
            border-bottom: 1px solid #d5dee8;
        }
        .register-page .form-group .agm-question:last-child {
            margin-bottom: 0.25rem;
            padding-bottom: 0.35rem;
        }
        @media (max-width: 767.98px) {
            .register-page .container-fluid {
                padding-left: 8px;
                padding-right: 8px;
            }
            .register-page .card-body {
                padding: 1rem 0.75rem;
            }
            .register-page .card-header {
                padding: 0.85rem 0.75rem;
            }
            .register-page .card-header .card-title,
            .register-page .agm-question .card-title {
                font-size: 1.05rem;
                line-height: 1.7;
                white-space: normal;
            }
            .register-page .navbar-header {
                width: 100%;
                justify-content: center;
            }
            .register-page .navbar-brand .light-logo {
                max-width: min(240px, 72vw);
            }
            .register-page .form-control {
                min-height: 44px;
                font-size: 16px;
            }
            .register-page input[type="file"].form-control {
                height: auto;
                padding: 0.45rem 0.5rem;
            }
            .register-page .nrc-row {
                margin-left: -4px;
                margin-right: -4px;
            }
            .register-page .nrc-row > [class*="col-"] {
                padding-left: 4px;
                padding-right: 4px;
            }
            .register-page .answer-choices {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            .register-page .answer-choices label {
                display: flex;
                align-items: center;
                width: 100%;
                height: auto;
                min-height: 44px;
                margin: 0;
                padding: 8px 12px 8px 40px;
                border: 1px solid #d5dee8;
                border-radius: 8px;
                line-height: 1.4;
            }
            .register-page #btn-next,
            .register-page #btn-save {
                width: 100%;
                min-height: 48px;
            }
            .register-page .footer {
                text-align: center;
                padding: 1rem 0.75rem 1.5rem;
                line-height: 1.6;
            }
        }
    </style>
@endpush

@section('body')
<div id="main-wrapper" class="register-page" data-layout="horizontal">
    <header class="topbar">
        <nav class="navbar top-navbar">
            <div class="navbar-header">
                @include('partials.brand-logo', ['href' => route('register.create')])
            </div>
        </nav>
    </header>
    <div class="page-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card border-info">
                        <div class="card-header bg-info">
                            <h4 class="card-title font-weight-bold text-white">{{ $branding->main_title }}</h4>
                        </div>
                        <div id="main-body" class="card-body">
                            <div class="agm-documents mb-4 pb-3 border-bottom">
                                <a class="agm-document" href="{{ asset('documents/invitation-letter.pdf') }}" target="_blank" rel="noopener">ဖိတ်ကြားလွှာနှင့် အွန်လိုင်းစာရင်းသွင်းနည်း</a>
                                <a class="agm-document" href="{{ asset('documents/annual-report.pdf') }}" target="_blank" rel="noopener">နှစ်ပတ်လည်အစီရင်ခံစာ</a>
                                <a class="agm-document" href="{{ asset('documents/invitation-card.pdf') }}" target="_blank" rel="noopener">AGM ဖိတ်စာကဒ်</a>
                                <p class="agm-help text-muted">အခက်အခဲ တစ်စုံတစ်ရာ ရှိပါက <a href="viber://chat?number=%2B959421057750">09421057750</a> ၏ ဖုန်းသို့ Viber ကို ဆက်သွယ်ပေးပါ။</p>
                            </div>
                            <section id="first-page">
                                <h5 class="card-subtitle">နိုင်ငံသားစီစစ်ရေး မှတ်ပုံတင်နံပါတ် ထည့်ပါ</h5>
                                <div class="row nrc-row mt-1 mb-4 pb-2 border-bottom">
                                    <div class="col-4 col-md-2 mb-2 mb-md-0">
                                        <select id="nrc-prefix-number" class="form-control" autocomplete="off">
                                            @foreach (range(1, 14) as $state)
                                                <option value="{{ $state }}">{{ $state }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-8 col-md-4 mb-2 mb-md-0" id="nrc-township-wrap">
                                        <select id="nrc-middle-letter" class="form-control"></select>
                                    </div>
                                    <div class="col-4 col-md-2" id="nrc-citizen-wrap">
                                        <select id="nrc-citizen-letter" class="form-control" autocomplete="off">
                                            <option value="-">-</option>
                                            <option value="(N)">(N)</option>
                                            <option value="(E)">(E)</option>
                                            <option value="(Ei)">(Ei)</option>
                                            <option value="(P)">(P)</option>
                                            <option value="(T)">(T)</option>
                                            <option value="(F)">(F)</option>
                                        </select>
                                    </div>
                                    <div class="col-8 col-md-4">
                                        <input type="text" id="nrc-last-number" class="form-control" placeholder="Number" autocomplete="off" inputmode="numeric">
                                    </div>
                                </div>
                            </section>

                            <section id="person-page" class="border-bottom mb-4 d-none">
                                <h4 class="card-title mb-4 text-dark"><i class="ti-user"></i>&nbsp;&nbsp;တစ်ဦးချင်း - အစုရှယ်ယာရှင်</h4>
                                <input type="hidden" id="shareholder-id">
                                <div class="form-group mt-4 row">
                                    <label class="col-12 col-md-2 col-form-label" for="person-name">အမည်</label>
                                    <div class="col-12 col-md-10">
                                        <input class="form-control" type="text" id="person-name" disabled>
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-12 col-md-2 col-form-label" for="person-nrc-number">မှတ်ပုံတင်</label>
                                    <div class="col-12 col-md-10">
                                        <input class="form-control" type="text" id="person-nrc-number" disabled>
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-12 col-md-2 col-form-label" for="person-phone-number">ဖုန်းနံပါတ် <span class="text-dark">*</span></label>
                                    <div class="col-12 col-md-10">
                                        <input class="form-control" type="text" id="person-phone-number" autocomplete="off" inputmode="numeric">
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-12 col-md-2 col-form-label" for="person-email">အီးမေးလ်</label>
                                    <div class="col-12 col-md-10">
                                        <input class="form-control" type="text" id="person-email" autocomplete="off">
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-12 col-md-2 col-form-label" for="person-address">နေရပ်လိပ်စာ <span class="text-dark">*</span></label>
                                    <div class="col-12 col-md-10">
                                        <input class="form-control" type="text" id="person-address" autocomplete="off">
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-12 col-md-2 col-form-label" for="nrc-photo-front">မှတ်ပုံတင် ဓါတ်ပုံ အရှေ့ဘက် (*.jpg file) <span class="text-danger">*</span></label>
                                    <div class="col-12 col-md-10">
                                        <input type="file" class="form-control" id="nrc-photo-front" accept=".jpg,.jpeg,image/jpeg">
                                        <img id="img-nrc-photo-front" class="thumb-img mt-2" alt="">
                                    </div>
                                </div>
                                <div class="form-group mt-4 row border-bottom">
                                    <label class="col-12 col-md-2 col-form-label" for="nrc-photo-back">မှတ်ပုံတင် ဓါတ်ပုံ ကျောဘက် (*.jpg file) <span class="text-danger">*</span></label>
                                    <div class="col-12 col-md-10">
                                        <input type="file" class="form-control" id="nrc-photo-back" accept=".jpg,.jpeg,image/jpeg">
                                        <img id="img-nrc-photo-back" class="thumb-img mt-2" alt="">
                                    </div>
                                </div>

                                @php($questionNumber = 0)
                                @foreach ($sections as $section)
                                    <div class="form-group mt-4 row border-bottom">
                                        <h4 class="col-12 card-title mb-4 text-dark">{{ $section->title }}</h4>
                                        @foreach ($section->questions as $question)
                                            @php($questionNumber++)
                                            <div class="col-12 agm-question" data-question="{{ $question->id }}">
                                                <p class="text-dark font-weight-bold">{{ \App\Models\Question::serial($questionNumber) }} {{ $question->textWithoutSerial() }}</p>
                                                <div class="answer-choices mb-3">
                                                    <input name="answers[{{ $question->id }}]" type="radio" class="with-gap material-inputs" id="answer{{ $question->id }}-yes" value="အတည်ပြုပါသည်">
                                                    <label for="answer{{ $question->id }}-yes">အတည်ပြုပါသည်</label>
                                                    <input name="answers[{{ $question->id }}]" type="radio" class="with-gap material-inputs" id="answer{{ $question->id }}-no" value="အတည်မပြုပါ">
                                                    <label for="answer{{ $question->id }}-no">အတည်မပြုပါ</label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </section>

                            <button type="button" id="btn-next" class="btn btn-info disabled">
                                <span class="spinner-grow spinner-grow-sm d-none" id="load-next"></span>
                                <span id="lbl-next">ရှေ့ဆက်ရန် နှိပ်ပါ</span>
                            </button>
                            <button type="button" id="btn-save" class="btn btn-success d-none disabled">
                                <span class="spinner-grow spinner-grow-sm d-none" id="load-save"></span>
                                <span id="lbl-save">စာရင်းသွင်းမည်</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <footer class="footer">© 2026 Developed by <a href="https://winthinassociates.com" target="_blank">Win Thin & Associates</a></footer>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/libs/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.charReplacer.js') }}"></script>
    <script>
        window.YBPC = {
            lookupUrl: @json(route('register.lookup')),
            storeUrl: @json(route('register.store')),
            nrcUrl: @json(asset('assets/nrcdb.json'))
        };
    </script>
    <script src="{{ asset('assets/js/register.js') }}"></script>
@endpush
