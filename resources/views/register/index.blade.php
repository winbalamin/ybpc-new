@extends('layouts.app')

@section('title', 'Share Holder AGM Registration')

@push('styles')
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet">
@endpush

@section('body')
<div id="main-wrapper" data-layout="horizontal">
    <header class="topbar">
        <nav class="navbar top-navbar">
            <div class="navbar-header">
                <a class="navbar-brand" href="{{ route('register.create') }}">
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
                    <div class="card border-info">
                        <div class="card-header bg-info">
                            <h4 class="card-title font-weight-bold text-white">YBPC ၏ အထူးအထွေထွေအစည်းအဝေး နှင့် နဝမအကြိမ်မြောက် နှစ်ပတ်လည်အထွေထွေအစည်းအဝေး</h4>
                        </div>
                        <div id="main-body" class="card-body">
                            <section id="first-page">
                                <h5 class="card-subtitle">နိုင်ငံသားစီစစ်ရေး မှတ်ပုံတင်နံပါတ် ထည့်ပါ</h5>
                                <div class="row mt-1 mb-4 pb-2 border-bottom">
                                    <div class="col-6 col-md-2">
                                        <select id="nrc-prefix-number" class="form-control" autocomplete="off">
                                            @foreach (range(1, 14) as $state)
                                                <option value="{{ $state }}">{{ $state }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3" id="nrc-township-wrap">
                                        <select id="nrc-middle-letter" class="form-control"></select>
                                    </div>
                                    <div class="col-6 col-md-2" id="nrc-citizen-wrap">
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
                                    <div class="col-12 col-md-3">
                                        <input type="text" id="nrc-last-number" class="form-control" placeholder="Number" autocomplete="off">
                                    </div>
                                </div>
                            </section>

                            <section id="person-page" class="border-bottom mb-4 d-none">
                                <h4 class="card-title mb-4 text-dark"><i class="ti-user"></i>&nbsp;&nbsp;တစ်ဦးချင်း - အစုရှယ်ယာရှင်</h4>
                                <input type="hidden" id="shareholder-id">
                                <div class="form-group mt-4 row">
                                    <label class="col-md-2 col-form-label" for="person-name">အမည်</label>
                                    <div class="col-md-10">
                                        <input class="form-control" type="text" id="person-name" disabled>
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-md-2 col-form-label" for="person-nrc-number">မှတ်ပုံတင်</label>
                                    <div class="col-md-10">
                                        <input class="form-control" type="text" id="person-nrc-number" disabled>
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-md-2 col-form-label" for="person-phone-number">ဖုန်းနံပါတ် <span class="text-dark">*</span></label>
                                    <div class="col-md-10">
                                        <input class="form-control" type="text" id="person-phone-number" autocomplete="off" inputmode="numeric">
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-md-2 col-form-label" for="person-email">အီးမေးလ်</label>
                                    <div class="col-md-10">
                                        <input class="form-control" type="text" id="person-email" autocomplete="off">
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-md-2 col-form-label" for="person-address">နေရပ်လိပ်စာ <span class="text-dark">*</span></label>
                                    <div class="col-md-10">
                                        <input class="form-control" type="text" id="person-address" autocomplete="off">
                                    </div>
                                </div>
                                <div class="form-group mt-4 row">
                                    <label class="col-md-2 col-form-label" for="nrc-photo-front">မှတ်ပုံတင် ဓါတ်ပုံ အရှေ့ဘက် (*.jpg file) <span class="text-danger">*</span></label>
                                    <div class="col-md-10">
                                        <input type="file" class="form-control" id="nrc-photo-front" accept=".jpg,.jpeg,image/jpeg">
                                        <img id="img-nrc-photo-front" class="thumb-img mt-2" alt="">
                                    </div>
                                </div>
                                <div class="form-group mt-4 row border-bottom">
                                    <label class="col-md-2 col-form-label" for="nrc-photo-back">မှတ်ပုံတင် ဓါတ်ပုံ ကျောဘက် (*.jpg file) <span class="text-danger">*</span></label>
                                    <div class="col-md-10">
                                        <input type="file" class="form-control" id="nrc-photo-back" accept=".jpg,.jpeg,image/jpeg">
                                        <img id="img-nrc-photo-back" class="thumb-img mt-2" alt="">
                                    </div>
                                </div>

                                @foreach ($sections as $section)
                                    <div class="form-group mt-4 row border-bottom">
                                        <h4 class="col-12 card-title mb-4 text-dark">{{ $section->title }}</h4>
                                        @foreach ($section->questions as $question)
                                            <div class="col-12 agm-question" data-question="{{ $question->id }}">
                                                <p class="text-dark font-weight-bold">{{ $question->body }}</p>
                                                <div class="mb-3">
                                                    <input name="answers[{{ $question->id }}]" type="radio" class="with-gap material-inputs" id="answer{{ $question->id }}-yes" value="အတည်ပြုပါသည်">
                                                    <label for="answer{{ $question->id }}-yes">အတည်ပြုပါသည်</label>
                                                    &nbsp;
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
        <footer class="footer">
            © 2024 Developed by <a href="https://aungkyawminn.me" target="_blank"><img src="{{ asset('assets/images/logo-text1.png') }}" alt="" class="light-logo" style="height:32px;"></a>
        </footer>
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
