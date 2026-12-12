<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#94101d">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

@if (isset($title))
<title>{{ $title }}</title>
@endif
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<link rel="stylesheet" href="{{asset('dist/assets/css/main/app.css')}}">
<link rel="stylesheet" href="{{asset('dist/assets/css/main/app-dark.css')}}">
<link rel="shortcut icon" href="{{asset('logo/IntiMandiri.png')}}" type="image/x-icon">
<link rel="shortcut icon" href="{{asset('logo/IntiMandiri.png')}}" type="image/png">
<link rel="stylesheet" href="{{asset('dist/assets/css/shared/iconly.css')}}">
<link rel="stylesheet" href="{{ asset('fontawesome/css/all.min.css') }}">
<link rel="stylesheet" href="{{asset('dist/assets/css/pages/datatables.css')}}">
<link rel="stylesheet" href="{{asset('dist/assets/extensions/simple-datatables/style.css')}}">
<link rel="stylesheet" href="{{asset('dist/assets/css/pages/simple-datatables.css')}}">
<link rel="stylesheet" href="{{asset('dist/assets/extensions/sweetalert2/sweetalert2.min.css')}}">
<link rel="stylesheet" href="{{ asset('select2/dist/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('query-ui/jquery-ui.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('query-ui/jquery-ui.min.css') }}">
<link rel="stylesheet" href="{{asset('dist/assets/extensions/choices.js/public/assets/styles/choices.css')}}">

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/1.7.1/css/buttons.dataTables.min.css">

<!-- Select 2 js -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<!-- flatpickr js  -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<!-- Dropify css -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/css/dropify.min.css" integrity="sha512-EZSUkJWTjzDlspOoPSpUFR0o0Xy7jdzW//6qhUkoZ9c4StFkVsp9fbbd0O06p9ELS3H486m4wmrCELjza4JEog==" crossorigin="anonymous" />

<!-- daterange picker -->
<link rel="stylesheet" type="text/css" href="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.css" />

<!-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/css/dropify.min.css" integrity="sha512-EZSUkJWTjzDlspOoPSpUFR0o0Xy7jdzW//6qhUkoZ9c4StFkVsp9fbbd0O06p9ELS3H486m4wmrCELjza4JEog==" crossorigin="anonymous" /> -->

<link href="https://unpkg.com/filepond/dist/filepond.css" rel="stylesheet">

<!-- <link href="https://unpkg.com/filepond/dist/filepond.css" rel="stylesheet" />
<script src="https://unpkg.com/filepond/dist/filepond.js"></script> -->


<!-- <link rel="stylesheet" href="{{asset('dist/assets/extensions/filepond/filepond.css')}}">
<link rel="stylesheet" href="{{asset('dist/assets/extensions/filepond-plugin-image-preview/filepond-plugin-image-preview.css')}}">
<link rel="stylesheet" href="{{asset('dist/assets/extensions/toastify-js/src/toastify.css')}}">
<link rel="stylesheet" href="{{asset('dist/assets/css/pages/filepond.css')}}"> -->


<style>
  .logoicon {
    transform: scale(4);
  }

  .logoicon2 {
    transform: scale(2);
  }

  .round-image-3 {
    width: 40px;
    /* Sesuaikan dengan lebar yang diinginkan */
    height: 40px;
    /* Sesuaikan dengan tinggi yang diinginkan */
    border-radius: 50%;
    overflow: hidden;
  }
</style>
<style>
.fixed-height {
    height: 600px; /* Set the fixed height for the card */
    overflow-y: auto; /* Enable vertical scrolling */
}

.fixed-height-card {
    height: 500px; /* Set the fixed height for the card */
    overflow-y: auto; /* Enable vertical scrolling */
}
.fixed-height-cardBody {
    height: 300px; /* Set the fixed height for the card */
    overflow-y: auto; /* Enable vertical scrolling */
}

.fixed-height-samll-card {
    height: 200px; /* Set the fixed height for the card */
    overflow-y: auto; /* Enable vertical scrolling */
}
.button-container {
    display: flex;
    align-items: center;
    gap: 10px; /* Adjust the gap between buttons as needed */
}

</style>

<!-- Cmaera Qr -->
<style>
    #qr-reader-container {
        position: relative;
        width: 100%; /* Sesuai dengan lebar card */
        padding-top: 56.25%; /* Aspect ratio 16:9 */
    }

    #video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover; /* Agar video tetap proporsional */
    }

    #canvas {
        display: none; /* Sembunyikan canvas dari tampilan */
    }
</style>
<link rel="stylesheet" href="{{ asset('css/itm-theme.css') }}?v=1.0">
@if(View::hasSection('custom_styles'))
@yield('custom_styles')
@endif
<link rel="stylesheet" href="{{ asset('query-ui/jquery-ui.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('query-ui/jquery-ui.min.css') }}">