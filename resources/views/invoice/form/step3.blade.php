@extends('partial.main')

@section('custom_styles')
<style>
    .draggable-item {
        cursor: pointer;
        margin: 5px 0;
        padding: 10px;
        border: 1px solid #ccc;
    }

    .draggable-item.selected {
        background-color: #d9edf7;
    }

    .dropzone {
        min-height: 200px;
        border: 2px dashed #ccc;
        padding: 10px;
    }
    tr.selected {
        background-color: #d9edf7;
    }

    /* ===== Tab pranota ===== */
    .pi-tabs { display: inline-flex; gap: .35rem; background: var(--itm-surface-2); border: 1px solid var(--itm-border); padding: .3rem; border-radius: 12px; margin-bottom: 1rem; }
    .pi-tabs button { border: 0; background: transparent; padding: .5rem 1.2rem; border-radius: 9px; font-weight: 700; font-size: .88rem; color: var(--itm-ink-soft); transition: all .15s; }
    .pi-tabs button:hover { color: var(--itm-brand); }
    .pi-tabs button.active { background: var(--itm-brand); color: #fff; box-shadow: 0 4px 12px rgba(var(--itm-brand-rgb), .25); }
    .pi-pane { display: none; }
    .pi-pane.active { display: block; animation: piFade .25s ease; }
    @keyframes piFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

    /* ===== Lebarkan dokumen pranota (timpa width 10cm dari partial) ===== */
    .pi-pane .container { width: 100% !important; max-width: 920px; margin: 0 auto; padding: 1.5rem 1.75rem !important; background: var(--itm-surface) !important; border: 1px solid var(--itm-border); border-radius: 16px; box-shadow: var(--itm-shadow); font-size: .9rem; }
    .pi-pane .grid { box-shadow: none; padding: 0; margin: 0; }
    .pi-pane .img { max-width: none; justify-content: flex-start; }
    .pi-pane .img img { max-width: 170px; }
    .pi-pane .invoice-title h2 { font-size: 1.1rem; }

    /* info Billed To / Container / Manifest: 3 kotak sejajar, teks tidak terpotong */
    .pi-pane .row.mt-0 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; margin: 0; }
    .pi-pane .row.mt-0 > [class*="col-"] { width: auto; max-width: none; padding: 0; display: block !important; }
    .pi-pane address { margin: 0; height: 100%; font-size: .85rem; line-height: 1.65; background: var(--itm-surface-2); border: 1px solid var(--itm-border); border-radius: 10px; padding: .75rem .9rem; overflow-wrap: anywhere; }
    .pi-pane address strong { display: block; margin-bottom: .25rem; color: var(--itm-brand); }
    .pi-pane address .row { margin: 0; }
    .pi-pane address .row > .col-6 { padding: 0 .25rem 0 0; }

    /* tabel summary full width */
    .pi-pane table { width: 100% !important; }
    .pi-pane table td:first-child { text-align: left !important; font-weight: 600; white-space: normal; }
    .pi-pane table td { white-space: nowrap; }

    /* blok total */
    .pi-pane .row.text-white { background: var(--itm-surface-2); border: 1px solid var(--itm-border); border-radius: 12px; margin: 1rem 0 0; padding: 1rem 1.25rem !important; }
    .pi-pane .row.text-white h4.lead { font-size: 1rem; color: var(--itm-ink) !important; margin: .2rem 0; }
    .pi-pane .row.text-white .col-6 h4.lead:last-child { font-weight: 800; color: var(--itm-brand) !important; font-size: 1.1rem; }
    .pi-pane .row.text-white > hr, .pi-pane .row.text-white > h4 { width: 100%; }
    .pi-pane .row.text-white > h4 { font-size: .88rem; font-style: italic; color: var(--itm-ink-soft) !important; margin: 0; }

    @media (max-width: 991.98px) { .pi-pane .row.mt-0 { grid-template-columns: 1fr; } }
</style>
@endsection
@section('content')

<form action="/invoice/form/submitStep3" method="post" enctype="multipart/form-data">
    @csrf
        @if($form->mekanik_y_n == 'Y')
        <div class="pi-tabs" role="tablist">
            <button type="button" class="active" data-pane="pane-nonmekanik"><i class="bi bi-receipt"></i> Non Mekanik</button>
            <button type="button" data-pane="pane-mekanik"><i class="bi bi-gear"></i> Mekanik</button>
        </div>
        @endif

        <div class="pi-pane active" id="pane-nonmekanik">
            <section id="preinvoice-content">
                @include('invoice.form.preinvoice')
            </section>
        </div>

        @if($form->mekanik_y_n == 'Y')
        <div class="pi-pane" id="pane-mekanik">
            <section id="preinvoice-content-mekanik">
                @include('invoice.form.preinvoiceMekanik')
            </section>
        </div>
        @endif

        <canvas id="invoice-canvas"></canvas>
    <footer>
        <div class="card">
            <div class="button-container">
                <button class="btn btn-success" type="submit">Submit</button>
                <a href="#" class="btn btn-warning" id="back-button" type="button">Back</a>
                <a href="#" class="btn btn-primary" id="home-button" type="button"><i class="fa fa-home"></i></a>
                <a class="btn btn-danger Delete" data-id="{{$form->id}}" type="button"><i class="fa fa-close"></i> Batal</a>
            </div>
        </div>
    </footer>
</form>

@endsection
@section('custom_js')
<script>
    // pindah tab pranota Non Mekanik / Mekanik
    $(document).on('click', '.pi-tabs button', function () {
        $('.pi-tabs button').removeClass('active');
        $(this).addClass('active');
        $('.pi-pane').removeClass('active');
        $('#' + $(this).data('pane')).addClass('active');
    });
</script>

<script>
    // SweetAlert for back button confirmation
    document.getElementById('back-button').addEventListener('click', function(event) {
        event.preventDefault(); // Prevent the default action

        var formId = document.getElementById('id').value;
        Swal.fire({
            title: 'Are you sure?',
            text: "Any unsaved changes will be lost!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, go back!',
            cancelButtonText: 'No, stay here'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to the back URL if confirmed
                window.location.href = '/invoice/form/formStep2/' + formId;
            }
        });
    });
</script>
<script>
    // SweetAlert for back button confirmation
    document.getElementById('home-button').addEventListener('click', function(event) {
        event.preventDefault(); // Prevent the default action

        var formId = document.getElementById('id').value;
        Swal.fire({
            title: 'Are you sure?',
            text: "",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, go back!',
            cancelButtonText: 'No, stay here'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to the back URL if confirmed
                window.location.href = '/invoice/form/index';
            }
        });
    });
</script>
<script>
    $(document).ready(function() {
        $('#manifest_id').on('change', function() {
            var manifestId = $(this).val();

            if (manifestId) {
                $.ajax({
                    url: '/get-manifest-data/' + manifestId,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        // Populate the form fields with the returned data
                        $('#quantity').val(data.quantity);
                        $('#weight').val(data.weight);
                        $('#meas').val(data.meas);
                        $('#cbm').val(data.cbm);
                    }
                });
            } else {
                // Clear the fields if no manifest is selected
                $('#quantity').val('');
                $('#weight').val('');
                $('#meas').val('');
                $('#cbm').val('');
            }
        });
    });
</script>

<script>
    $(document).ready(function() {
        $('#customer_id').on('change', function() {
            var customerId = $(this).val();

            if (customerId) {
                $.ajax({
                    url: '/get-customer-data/' + customerId,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        // Populate the form fields with the returned data
                        $('#npwp').val(data.npwp);
                        $('#phone').val(data.phone);
                    }
                });
            } else {
                // Clear the fields if no manifest is selected
                $('#npwp').val('');
                $('#phone').val('');
            }
        });
    });
</script>

<script>
$(document).ready(function() {
    $('.Delete').on('click', function() {
        var formId = $(this).data('id'); // Ambil ID dari data-id atribut

        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Anda tidak akan bisa mengembalikan ini!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/invoice/form/delete-' + formId, // Ganti dengan endpoint penghapusan Anda
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}' // Sertakan token CSRF untuk keamanan
                    },
                    success: function(response) {
                        Swal.fire(
                            'Dihapus!',
                            'Data berhasil dihapus.',
                            'success'
                        ).then(() => {
                            window.location.href = '/invoice/form/index'; // Arahkan ke halaman beranda setelah penghapusan sukses
                        });
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        Swal.fire(
                            'Gagal!',
                            'Terjadi kesalahan saat menghapus data.',
                            'error'
                        );
                    }
                });
            }
        });
    });
});
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var content = document.getElementById('preinvoice-content');
        var canvas = document.getElementById('invoice-canvas');
        var ctx = canvas.getContext('2d');

        // Use html2canvas to render the content to the canvas
        html2canvas(content).then(function(snapshot) {
            // Draw the image to the canvas
            var img = new Image();
            img.src = snapshot.toDataURL();
            img.onload = function() {
                canvas.width = img.width;
                canvas.height = img.height;
                ctx.drawImage(img, 0, 0);
            };
        });
    });
</script>
@endsection