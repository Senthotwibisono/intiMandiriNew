<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#94101d">

<title>{{ isset($title) ? $title . ' · ' : '' }}Inti Mandiri</title>
<link rel="shortcut icon" href="{{ asset('logo/IntiMandiri.png') }}" type="image/png">

{{-- Font --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

{{-- Bootstrap 4 dipertahankan untuk class lama (ml-1, float-right, form-group, dst.) --}}
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

{{-- Template Mazer --}}
<link rel="stylesheet" href="{{ asset('dist/assets/css/main/app.css') }}">
<link rel="stylesheet" href="{{ asset('dist/assets/css/main/app-dark.css') }}">
<link rel="stylesheet" href="{{ asset('dist/assets/css/shared/iconly.css') }}">
<link rel="stylesheet" href="{{ asset('fontawesome/css/all.min.css') }}">
<link rel="stylesheet" href="{{ asset('dist/assets/extensions/sweetalert2/sweetalert2.min.css') }}">
<link rel="stylesheet" href="{{ asset('dist/assets/extensions/choices.js/public/assets/styles/choices.css') }}">
<link rel="stylesheet" href="{{ asset('query-ui/jquery-ui.min.css') }}">

{{-- Bootstrap 5 + DataTables 2 (satu set, tanpa CSS DataTables 1.x yang bentrok) --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/2.2.2/css/dataTables.bootstrap5.css">
<link rel="stylesheet" href="https://cdn.datatables.net/select/3.0.0/css/select.bootstrap5.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.2.2/css/buttons.bootstrap5.css">

{{-- Plugin form --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/css/dropify.min.css" integrity="sha512-EZSUkJWTjzDlspOoPSpUFR0o0Xy7jdzW//6qhUkoZ9c4StFkVsp9fbbd0O06p9ELS3H486m4wmrCELjza4JEog==" crossorigin="anonymous" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.css" />

@stack('head_css')

{{-- Tema Inti Mandiri (soft, warna logo) — harus paling akhir sebelum style halaman --}}
<link rel="stylesheet" href="{{ asset('css/itm-theme.css') }}?v=1.0">

<style>
  .round-image-3 { width: 40px; height: 40px; border-radius: 50%; overflow: hidden; }
  .fixed-height { max-height: 600px; overflow-y: auto; }
  .fixed-height-card { max-height: 500px; overflow-y: auto; }
  .fixed-height-cardBody { max-height: 300px; overflow-y: auto; }
  .fixed-height-samll-card { max-height: 200px; overflow-y: auto; }
  .button-container { display: flex; align-items: center; gap: 10px; }
  .table-textarea { width: 100%; resize: none; overflow: hidden; }
  .custom-textarea { width: 100%; min-height: 100px; height: auto; resize: vertical; }
</style>

@if(View::hasSection('custom_styles'))
@yield('custom_styles')
@endif
