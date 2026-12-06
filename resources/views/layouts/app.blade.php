<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'YBPC AGM')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/themify-icons/0.1.2/css/themify-icons.min.css" rel="stylesheet">
    @stack('styles')
    <style>
        @font-face {
            font-family: "Pyidaungsu";
            src: url("{{ asset('fonts/Pyidaungsu-Regular.ttf') }}") format("truetype");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "Pyidaungsu";
            src: url("{{ asset('fonts/Pyidaungsu-Bold.ttf') }}") format("truetype");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        html, body, input, select, textarea, button, table, label,
        h1, h2, h3, h4, h5, h6, p, a, td, th, .form-control, .btn, .card,
        .swal2-popup, .swal2-title, .swal2-content, .swal2-html-container {
            font-family: "Pyidaungsu", "Myanmar Text", sans-serif !important;
        }
        body {
            font-weight: 400;
        }
        table.dataTable tbody tr.selected {
            background-color: #d9ecff !important;
        }
        .navbar-brand .light-logo {
            max-height: 48px;
            width: auto;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <div class="preloader">
        <div class="lds-ripple">
            <div class="lds-pos"></div>
            <div class="lds-pos"></div>
        </div>
    </div>
    @yield('body')
    <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/custom.js') }}"></script>
    @stack('scripts')
</body>
</html>
