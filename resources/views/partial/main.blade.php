<!DOCTYPE html>
<html lang="id" class="itm">

<head>

    @include('partial.head')
</head>

<body class="theme-light">
    <script>
        /* terapkan tema tersimpan sebelum render supaya tidak berkedip */
        (function () {
            try {
                var t = localStorage.getItem('theme');
                if (!t && window.matchMedia) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'theme-dark' : 'theme-light';
                document.body.className = t || 'theme-light';
            } catch (e) {}
        })();
    </script>
    <div id="app">
        <div id="sidebar" class="active">
            <div class="sidebar-wrapper active">
                @include('partial._sidebar-brand', [
                    'homeUrl' => (Auth::user() && Auth::user()->hasRole('BeaCukai')) ? '/bc/dashboard' : '/'
                ])
                <div class="sidebar-menu">
                    @include('partial.sidebar')
                </div>
            </div>
        </div>
        <div id="main" class="layout-navbar">
            <header>
                @include('partial.authheader')
            </header>
            <div id="main-content">
                @include('partial._page-heading')
                @yield('content')
                <footer>
                    @include('partial.footer')
                </footer>
            </div>
        </div>
    </div>
    <!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->
    <script src="{{asset('dist/assets/js/bootstrap.js')}}"></script>
    <script src="{{asset('dist/assets/js/app.js')}}"></script>
    <script src="{{asset('dist/assets/js/pages/horizontal-layout.js')}}"></script>
    <script src="{{asset('dist/assets/extensions/apexcharts/apexcharts.min.js')}}"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0/dist/chartjs-plugin-datalabels.min.js"></script>
    <script src="{{asset('dist/assets/js/pages/dashboard.js')}}"></script>
    <script src="{{asset('fontawesome/js/all.js')}}"></script>
    <script src="{{asset('fontawesome/js/all.min.js')}}"></script>
    <script src="{{asset('dist/assets/extensions/simple-datatables/umd/simple-datatables.js')}}"></script>
    <script src="{{ asset('vendor/components/jquery/jquery.min.js') }}"></script>
    <script src="{{asset('dist/assets/extensions/sweetalert2/sweetalert2.min.js')}}"></script>
    <script src="{{asset('dist/assets/js/pages/sweetalert2.js')}}"></script>
    <script src="{{asset('dist/assets/extensions/choices.js/public/assets/scripts/choices.js')}}"></script>
    <script src="{{asset('dist/assets/js/pages/form-element-select.js')}}"></script>
    <!-- <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.2.2/js/buttons.colVis.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.bootstrap5.js"></script>
    <script src="https://cdn.datatables.net/select/3.0.0/js/dataTables.select.js"></script>
    <script src="https://cdn.datatables.net/select/3.0.0/js/select.bootstrap5.js"></script> -->
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script> -->
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.bootstrap5.js"></script>
    
    <!-- DataTables Buttons -->
    <script src="https://cdn.datatables.net/buttons/3.0.0/js/dataTables.buttons.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.0/js/buttons.html5.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.0/js/buttons.print.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    
    <!-- DataTables Select -->
    <script src="https://cdn.datatables.net/select/3.0.0/js/dataTables.select.js"></script>
    <script src="https://cdn.datatables.net/select/3.0.0/js/select.bootstrap5.js"></script>

    <!-- Tema Inti Mandiri: default DataTables + penyeragaman tabel -->
    <script src="{{ asset('js/itm-theme.js') }}?v=1.0"></script>

    <!-- QR Generator -->
  <script src="{{ asset('html5/html5.min.js') }}"></script>
  
    <script>
        $(document).ready(function() {
        // Initialize all tables with class 'dataTable-wrapper'
            $('.tabelCustom').each(function() {
                $(this).DataTable({});
                
            });
        });
    </script>

  <!-- select 2 js  -->
  <script src="{{ asset('select2/dist/js/select2.min.js') }}"></script>
  <!-- <link rel="stylesheet" href="{{ asset('select2/dist/css/select2.min.js') }}"> -->


  <!-- flatpickr js -->
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

  <!-- Dropify Inject -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Dropify/0.2.2/js/dropify.min.js" integrity="sha512-8QFTrG0oeOiyWo/VM9Y8kgxdlCryqhIxVeRpWSezdRRAvarxVtwLnGroJgnVW9/XBRduxO/z1GblzPrMQoeuew==" crossorigin="anonymous"></script>

  <!-- date-range-picker  -->
  <script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>

  <!-- moment.js  -->
  <script type="text/javascript" src="//cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <!-- <script>
        $(document).ready(function() {
        // Initialize all tables with class 'dataTable-wrapper'
            $('.tabelCustom').each(function() {
                $(this).DataTable();
            });
        });
    </script> -->
    @if ($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let errorMessages = '';
            @foreach ($errors->all() as $error)
                errorMessages += '{{ $error }}\n';
            @endforeach
            Swal.fire({
                icon: 'error',
                title: 'Validation Errors',
                text: errorMessages,
            });
        });
    </script>
    @endif

    @if (session('status'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const status = @json(session('status'));
            Swal.fire({
                icon: status.type,
                title: status.type === 'success' ? 'Success!' : 'Error!',
                text: status.message
            });
        });
    </script>
    @endif
    <script src="{{ asset('select2/dist/js/select2.min.js') }}"></script>
    <script>
      $(document).ready(function() {
        $('.js-example-basic-single').select2();
        $('.js-example-basic-multiple').select2();
        flatpickr('#expired', {
          "minDate": null
        });
        flatpickr('#doexpired', {
          "minDate": new Date()
        });
        flatpickr('#hour', {
            enableTime: true,
            dateFormat: 'd-m-Y H:i',
            minDate: "today"  // Set minimum date to today
        });
        flatpickr('#reportTime', {
            enableTime: false,
            dateFormat: 'Y-m-d',
            // minDate: "today"  // Set minimum date to today
        });
      });
    </script>

    <script>
    $(document).ready(function() {
        $(".customSelect").select2({
        dropdownParent: $('#addManual .modal-content')
        });

        $(".editSelect").select2({
        dropdownParent: $('#editCust .modal-content')
        });
        $(".customSelectWMS").select2({
        dropdownParent: $('#addTarifWMS .modal-content')
        });

        $(".editSelectWMS").select2({
        dropdownParent: $('#editCustWMS .modal-content')
        });
    });
    </script>

    <script>
        function createLoading() {
            let loadingOverlay = document.createElement("div");
            loadingOverlay.id = "loadingOverlay";
            loadingOverlay.style.position = "fixed";
            loadingOverlay.style.top = "0";
            loadingOverlay.style.left = "0";
            loadingOverlay.style.width = "100%";
            loadingOverlay.style.height = "100%";
            loadingOverlay.style.background = "rgba(0, 0, 0, 0.5)";
            loadingOverlay.style.display = "flex";
            loadingOverlay.style.justifyContent = "center";
            loadingOverlay.style.alignItems = "center";
            loadingOverlay.style.zIndex = "9999";
            let spinner = document.createElement("div");
            spinner.style.width = "50px";
            spinner.style.height = "50px";
            spinner.style.border = "5px solid #f3f3f3";
            spinner.style.borderTop = "5px solid #3498db";
            spinner.style.borderRadius = "50%";
            spinner.style.animation = "spin 1s linear infinite";
            // Tambahkan animasi CSS ke dalam JavaScript
            let style = document.createElement("style");
            style.innerHTML = `
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            `;
            document.head.appendChild(style);
            loadingOverlay.appendChild(spinner);
            document.body.appendChild(loadingOverlay);
        }
        function showLoading() {
            if (!document.getElementById("loadingOverlay")) {
                createLoading();
            }
        }
        function hideLoading() {
            let loadingOverlay = document.getElementById("loadingOverlay");
            if (loadingOverlay) {
                loadingOverlay.remove();
            }
        }
    </script>

    <script>
        async function errorResponse(response) {
            Swal.fire({
                icon: 'error',
                title: response.status,
                text: response.statusText,
            }).then(() => {
                showLoading();
                location.reload();
            });
        }
        async function errorHasil(hasil) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: hasil.message,
            }).then(() => {
                showLoading();
                location.reload();
            });
        }
        async function successHasil(hasil) {
            Swal.fire({
                icon: 'success',
                title: 'Sukses',
                text: hasil.message,
            }).then(() => {
                showLoading();
                location.reload();
            });
        }

        async function confirmation() {
            return Swal.fire({
                icon: 'warning',
                title: 'Are you sure?',
                text: 'Apakah anda yakin melakukan aksi berikut?',
                showCancelButton: true,
            });
        }

        // async function globalResponse(data, url) {
        //     console.log(data, url);
        //     return response = await fetch(url, {
        //         method: "POST",
        //         headers: {
        //           "X-CSRF-TOKEN": "{{ csrf_token() }}",
        //           "Content-Type": "application/json",
        //         },
        //         body: JSON.stringify(data),
        //     });
        // }

        async function globalResponse(data, url) {

            const options = {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                }
            };
        
            if (data instanceof FormData) {
                // Jangan set Content-Type
                // Browser akan otomatis menambahkan multipart/form-data beserta boundary
                options.body = data;
            } else {
                options.headers["Content-Type"] = "application/json";
                options.body = JSON.stringify(data);
            }
        
            return await fetch(url, options);
        }

        
    </script>

    <script>
        $(function() {
            $('[data-bs-toggle="tooltip"]').tooltip();
        });
    </script>

    <!-- <script src="{{ asset('query-ui/jquery-ui.js') }}"></script>
    <script src="{{ asset('query-ui/jquery-ui.min.js') }}" type="text/javascript"></script>
    <script src="{{asset('jquery-3.6.4.min.js')}}" type="text/javascript"></script> -->
    @yield('custom_js')
</body>



</html>