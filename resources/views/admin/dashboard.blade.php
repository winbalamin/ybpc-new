@extends('layouts.app')

@section('title', 'AGM Registration Dashboard')

@push('styles')
    <link href="{{ asset('assets/libs/datatables/dataTables.bootstrap4.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet">
@endpush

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
                            <h4 class="card-title mb-0">Dashboard <small class="text-muted">စာရင်းသွင်းပြီး {{ $registeredCount }} / {{ $shareholders->count() }}</small></h4>
                            <div class="card-actions ml-auto">
                                <button id="btn-import" class="btn btn-outline-success mr-2" data-toggle="modal" data-target="#modal-shareholder-import" type="button">Batch Import</button>
                                <a id="btn-questions" class="btn btn-outline-primary mr-2" href="{{ route('admin.questions.index') }}">မေးခွန်းများ</a>
                                <span class="mr-2 text-muted">{{ auth()->user()->fullname }}</span>
                                <button id="btn-profile" class="btn btn-outline-info" data-toggle="modal" data-target="#modal-password-change" type="button"><i class="ti-user"></i></button>
                                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                    @csrf
                                    <button id="btn-logout" class="btn btn-outline-danger" type="submit"><i class="ti-power-off"></i></button>
                                </form>
                            </div>
                        </div>
                        <div class="card-body">
                            <table id="individual-table" class="table">
                                <thead>
                                    <tr>
                                        <th>အမည်</th>
                                        <th>မှတ်ပုံတင်နံပါတ်</th>
                                        <th>ဖုန်းနံပါတ်</th>
                                        <th>အီးမေးလ်</th>
                                        <th>နေရပ်လိပ်စာ</th>
                                        <th>မှတ်ပုံတင်ရှေ့</th>
                                        <th>မှတ်ပုံတင်နောက်</th>
                                        @foreach ($questions as $question)
                                            <th title="{{ $question->body }}">မေးခွန်း {{ $loop->iteration }}</th>
                                        @endforeach
                                        <th>စစ်ဆေးပြီး</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($shareholders as $shareholder)
                                        @php $checked = $shareholder->checked === 'Yes'; @endphp
                                        <tr data-id="{{ $shareholder->id }}" data-name="{{ $shareholder->name }}" data-nrc="{{ str_replace("\n", ', ', (string) $shareholder->nrc_number) }}" data-phone="{{ $shareholder->phone }}" data-email="{{ $shareholder->email }}" data-address="{{ $shareholder->address }}" data-checked="{{ $shareholder->checked }}">
                                            <td class="{{ $checked ? 'text-success' : '' }}">{{ $shareholder->name }}</td>
                                            <td class="{{ $checked ? 'text-success' : '' }}" style="white-space: pre-line">{{ $shareholder->nrc_number }}</td>
                                            <td>{{ $shareholder->phone }}</td>
                                            <td>{{ $shareholder->email }}</td>
                                            <td>{{ $shareholder->address }}</td>
                                            <td>@include('admin.photo', ['shareholder' => $shareholder, 'side' => 'front'])</td>
                                            <td>@include('admin.photo', ['shareholder' => $shareholder, 'side' => 'back'])</td>
                                            @foreach ($questions as $question)
                                                <td>{{ $shareholder->responseText($question) }}</td>
                                            @endforeach
                                            <td>{{ $shareholder->checked }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <footer class="footer">© 2024 Developed by <a href="https://aungkyawminn.me" target="_blank">Logika</a></footer>
    </div>
</div>

<div class="modal fade" id="modal-preview-image" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="preview-title">Preview</h4>
                <button type="button" class="close ml-auto" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <img id="img-preview" src="" alt="" style="width:100%;">
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-password-change" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Change Password</h4>
                <button type="button" class="close ml-auto" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input id="current-password" class="form-control" type="password" placeholder="Current Password">
                </div>
                <div class="input-group">
                    <input id="new-password" class="form-control" type="password" placeholder="New Password">
                    <div class="input-group-append">
                        <button class="btn btn-light" id="see-password" type="button"><i class="ti-eye"></i></button>
                    </div>
                </div>
                <div class="form-group text-center mt-4">
                    <button class="btn btn-rounded btn-primary" id="btn-password-save" type="button">Save</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-shareholder-import" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">အစုလိုက် တင်သွင်းမည်</h4>
                <button type="button" class="close ml-auto" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Excel ဖိုင်တွင် <b>အမည်</b> နှင့် <b>မှတ်ပုံတင်နံပါတ်</b> ပါရပါမည်။ နမူနာဖိုင်၏ Import စာမျက်နှာတွင် ဖြည့်ပါ။ Example စာမျက်နှာသည် နမူနာသာဖြစ်သည်။ ပူးတွဲပိုင်ဆိုင်သူများ၏ မှတ်ပုံတင်ကို တစ်ကွက်တည်းတွင် ထည့်ပါ။ တစ်ယောက် စာရင်းသွင်းလျှင် ရပါသည်။</p>
                <p><a id="btn-import-template" href="{{ route('admin.shareholders.template') }}">နမူနာ Excel ဒေါင်းလုဒ်လုပ်မည်</a></p>
                <div class="form-group">
                    <label for="import-file">Excel ဖိုင်</label>
                    <input id="import-file" class="form-control" type="file" accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                </div>
                <div class="form-group text-center mt-4">
                    <button class="btn btn-rounded btn-success" id="btn-import-save" type="button">တင်သွင်းမည်</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-shareholder-edit" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">အစုရှယ်ယာရှင် ပြင်မည်</h4>
                <button type="button" class="close ml-auto" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit-name">အမည်</label>
                    <input id="edit-name" class="form-control" type="text" maxlength="255">
                </div>
                <div class="form-group">
                    <label for="edit-nrc">မှတ်ပုံတင်နံပါတ်</label>
                    <input id="edit-nrc" class="form-control" type="text" maxlength="255">
                </div>
                <div class="form-group">
                    <label for="edit-phone">ဖုန်းနံပါတ်</label>
                    <input id="edit-phone" class="form-control" type="text" maxlength="50">
                </div>
                <div class="form-group">
                    <label for="edit-email">အီးမေးလ်</label>
                    <input id="edit-email" class="form-control" type="email" maxlength="255">
                </div>
                <div class="form-group">
                    <label for="edit-address">နေရပ်လိပ်စာ</label>
                    <input id="edit-address" class="form-control" type="text" maxlength="255">
                </div>
                <div class="form-group text-center mt-4">
                    <button class="btn btn-rounded btn-primary" id="btn-edit-save" type="button">Save</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-checked-change" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">စစ်ဆေးပြီး ပြီလား?</h4>
                <button type="button" class="close ml-auto" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4"><span id="shareholder-name"></span></div>
                <div class="row text-center">
                    <div class="col-3"></div>
                    <div class="col-3">
                        <input name="checked" type="radio" id="checked-yes" value="Yes">
                        <label for="checked-yes">Yes</label>
                    </div>
                    <div class="col-3">
                        <input name="checked" type="radio" id="checked-no" value="No">
                        <label for="checked-no">No</label>
                    </div>
                </div>
                <div class="form-group text-center mt-4">
                    <button class="btn btn-rounded btn-primary" id="btn-checked-save" type="button">Save</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/libs/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables/dataTables.bootstrap4.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/libs/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script>
        window.YBPC = {
            checkedUrl: @json(url('/admin/shareholders')),
            importUrl: @json(route('admin.shareholders.import')),
            passwordUrl: @json(route('admin.password'))
        };
    </script>
    <script src="{{ asset('assets/js/dashboard.js') }}"></script>
@endpush
