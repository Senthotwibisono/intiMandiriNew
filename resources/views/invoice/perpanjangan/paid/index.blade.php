@extends('partial.main')
@section('custom_styles')
<style>
    .table-responsive td,
    .table-responsive th {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>
@endsection

@section('content')

<section>
    <div class="card">
        <div class="card-body d-flex align-items-center">
            <div class="table-responsive">
                <table class="table table-hover align-middle tabelCustom">
                    <thead>
                        <tr>
                            <th class="text-center">Order No</th>
                            <th class="text-center">Invoice Number</th>
                            <th class="text-center">No HBL</th>
                            <th class="text-center">Tgl. HBL</th>
                            <th class="text-center">Quantity</th>
                            <th class="text-center">Customer</th>
                            <th class="text-center">Kasir</th>
                            <th class="text-center">Status Pembayaran</th>
                            <th class="text-center">Order At</th>
                            <th class="text-center">Photo KTP</th>
                            <th class="text-center">Gate Pass</th>
                            <th class="text-center">Container Location</th>
                            <th class="text-center">Pranota</th>
                            <th class="text-center">Invoice</th>
                            <th class="text-center">Invoice Barimetrik</th>
                            <th class="text-center">Action</th>
                            <th class="text-center">Revisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($headers as $form)
                            <tr>
                                <td class="text-center">{{$form->order_no}}</td>
                                <td class="text-center">{{$form->invoice_no}}</td>
                                <td class="text-center">{{$form->manifest->nohbl ?? ''}}</td>
                                <td class="text-center">{{$form->manifest->tgl_hbl ?? ''}}</td>
                                <td class="text-center">{{$form->manifest->quantity ?? ''}}</td>
                                <td class="text-center">{{$form->customer->name ?? ''}}</td>
                                <td class="text-center">{{$form->kasir->name ?? ''}}</td>
                                <td class="text-center">
                                    @if($form->status == 'P')
                                    <span class="badge bg-warning text-white">Piutang</span>
                                    @else
                                    <span class="badge bg-info text-white">Lunas</span>
                                    @endif
                                </td>
                                <td class="text-center">{{$form->order_at}}</td>
                                <td class="text-center">
                                    <a href="javascript:void(0)" onclick="openWindow('/invoice/photoKTP-{{$form->id}}')" class="btn btn-sm btn-info"><i class="fa fa-eye"></i></a>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-danger printBarcode" data-id="{{$form->manifest_id}}"><i class="fa fa-print"></i></button>
                                </td>
                                <td class="text-center">
                                    <a href="javascript:void(0)" onclick="openWindow('/invoice/barcodeBarang-{{$form->manifest_id}}')" class="btn btn-sm btn-danger"><i class="fa fa-print"></i></a>
                                </td>
                                <td class="text-center">
                                    <a type="button" href="/invoice/perpanjangan/pranota-{{$form->id}}" target="_blank" class="btn btn-sm btn-warning text-white"><i class="fa fa-file"></i></a>
                                </td>
                                <td class="text-center">
                                    <a type="button" href="/invoice/perpanjangan/invoicePrint-{{$form->id}}" target="_blank" class="btn btn-sm btn-info text-white"><i class="fa fa-file"></i></a>
                                </td>
                                <td class="text-center">
                                    <a type="button" href="/invoice/perpanjangan/invoicePrintBarimetrik-{{$form->id}}" target="_blank" class="btn btn-sm btn-info text-white"><i class="fa fa-file"></i>| Barimetrik</a>
                                </td>
                                <td class="text-center">
                                    <div class="button-container">
                                        <button type="button" id="pay" data-id="{{$form->id}}" class="btn btn-sm btn-success pay"><i class="fa fa-cogs"></i></button>
                                        <button type="button" id="dok" data-id="{{$form->manifest_id}}" class="btn btn-sm btn-primary dok"><i class="fa fa-plus"></i></button>
                                    </div>
                                </td>
                                <td>
                                    <button class="btn btn-primary revisiInvoice" data-id="{{$form->form_id}}">Revisi</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>


<div class="modal fade" id="editCust" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-centered modal-dialog-scrollable modal-sm"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalCenterTitle">Payment Form</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"> <i data-feather="x"></i></button>
            </div>
            <form action="/invoice/paid" method="POST" id="updateForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="col-12">
                        <div class="form-group">
                            <label for="">Order No</label>
                            <input type="text" name="order_no" id="order_no_edit" class="form-control" readonly>
                            <input type="hidden" name="id" id="id_edit" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="">Grand Total</label>
                            <input type="text" name="grand_total" id="grand_total_edit" class="form-control" readonly>
                        </div>
                        <div class="form-group">
                            <label for="">Full/Piutang</label>
                            <select name="status" id="status_edit" class="form-select">
                                <option value="Y">Lunas</option>
                                <option value="P">Piutang</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal"> <i class="bx bx-x d-block d-sm-none"></i> <span class="d-none d-sm-block">Close</span> </button>
                    <button type="button" id="updateButton" class="btn btn-primary ml-1" data-bs-dismiss="modal"> <i class="bx bx-check d-block d-sm-none"></i> <span class="d-none d-sm-block">Submit</span> </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="dokManifest" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-centered modal-dialog-scrollable modal-sm"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalCenterTitle">Dokumen Keluar</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"> <i data-feather="x"></i></button>
            </div>
            <form action="/invoice/updateDokumen" method="POST" id="updateForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="col-12">
                        <div class="form-group">
                            <label for="">Kode Dokumen</label>
                            <select name="kd_dok" id="kd_dok_edit" style="width: 100%; " class="dokSelect form-select select2">
                                <option value disabled selected>Pilih Satu</option>
                                @foreach($doks as $dok)
                                    <option value="{{$dok->kode}}">{{$dok->name}}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="id" id="id_edit" class="form-control">
                        </div>
                        <div class="form-group">
                            <div class="form-group">
                                <label for="">No Dok</label>
                                <input type="text" name="no_dok" id="no_dok_edit" class="form-control">
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-group">
                                <label for="">Tgl Dok </label>
                                <input type="date" name="tgl_dok" id="tgl_dok_edit" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal"> <i class="bx bx-x d-block d-sm-none"></i> <span class="d-none d-sm-block">Close</span> </button>
                    <button type="submit" class="btn btn-primary ml-1" data-bs-dismiss="modal"> <i class="bx bx-check d-block d-sm-none"></i> <span class="d-none d-sm-block">Submit</span> </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('custom_js')
<script>
    $(document).ready(function() {
        $(".dokSelect").select2({
        dropdownParent: $('#dokManifest .modal-content')
        });
    });
</script>

<script>
    $(document).ready(function() {
        // Attach click event to dynamically created buttons
        $(document).on('click', '.revisiInvoice', function() {
            let id = $(this).data('id'); // Get the form ID from data attribute
            console.log("logId: " + id);
            
            Swal.fire({
                title: 'Are you sure?',
                text: "Apakah anda yakin untuk melakukan revisi pada invoice ini?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, update it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Please wait',
                        icon: 'info',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    // Redirect to the specified URL with form ID
                    window.location.href = '/invoice/form/perpanjangan/formStep1/' + id;
                }
            });
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Attach event listener to the update button
        document.getElementById('updateButton').addEventListener('click', function (e) {
            e.preventDefault(); // Prevent the default form submission

            // Show SweetAlert confirmation dialog
            Swal.fire({
                title: 'Are you sure?',
                text: "Do you want to update this record?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, update it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit the form programmatically if confirmed
                    document.getElementById('updateForm').submit();
                }
            });
        });
    });
</script>

<script>
    document.getElementById('createForm').addEventListener('click', function() {
        fetch('/invoice/form/create', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({})
        }).then(response => response.json())
        .then(data => {
            if (data.id) {
                // Redirect to invoice step1 with the form ID
                window.location.href = `/invoice/form/formStep1/${data.id}`;
            }
        });
    });
</script>

<script>
    document.querySelectorAll('[id^="deleteUser-"]').forEach(button => {
    button.addEventListener('click', function() {
        var userId = this.getAttribute('data-id');

        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Anda tidak akan dapat mengembalikan ini!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/invoice/deleteHeader-${userId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                }).then(response => {
                    if (response.ok) {
                        Swal.fire(
                            'Dihapus!',
                            'Data invoice telah dihapus.',
                            'success'
                        ).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire(
                            'Gagal!',
                            'Data pengguna tidak dapat dihapus.',
                            'error'
                        );
                    }
                }).catch(error => {
                    Swal.fire(
                        'Gagal!',
                        'Terjadi kesalahan saat menghapus data pengguna.',
                        'error'
                    );
                });
            }
        });
    });
});
</script>

<script>
   $(document).on('click', '.pay', function() {
    let id = $(this).data('id');
    $.ajax({
      type: 'GET',
      url: '/invoice/actionButton-' + id,
      cache: false,
      data: {
        id: id
      },
      dataType: 'json',

      success: function(response) {

        console.log(response);
        $('#editCust').modal('show');
        $("#editCust #id_edit").val(response.data.id);
        $("#editCust #order_no_edit").val(response.data.order_no);
        $("#editCust #grand_total_edit").val(response.data.grand_total);
        
      },
      error: function(data) {
        console.log('error:', data)
      }
    });
  });
</script>

<script>
   $(document).on('click', '.dok', function() {
    let id = $(this).data('id');
    $.ajax({
      type: 'GET',
      url: '/invoice/dokButton-' + id,
      cache: false,
      data: {
        id: id
      },
      dataType: 'json',

      success: function(response) {

        console.log(response);
        $('#dokManifest').modal('show');
        $("#dokManifest #kd_dok_edit").val(response.data.kd_dok_inout).trigger('change');
        $("#dokManifest #id_edit").val(response.data.id);
        $("#dokManifest #no_dok_edit").val(response.data.no_dok);
        $("#dokManifest #tgl_dok_edit").val(response.data.tgl_dok);
        
      },
      error: function(data) {
        console.log('error:', data)
      }
    });
  });
</script>

<script>
    function openWindow(url) {
        window.open(url, '_blank', 'width=600,height=800');
    }
</script>

<script>
    $(document).on('click', '.printBarcode', function(e) {
        e.preventDefault();
        var containerId = $(this).data('id');

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        Swal.fire({
            icon: 'question',
            title: 'Do you want to generate the barcode?',
            showCancelButton: true,
            confirmButtonText: 'Generate',
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: 'POST',
                    url: '/lcl/delivery/gateOut-barcodeGate',
                    data: { id: containerId },
                    cache: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Generated!', '', 'success')
                                .then(() => {
                                    var barcodeId = response.data.id;
                                    window.open('/barcode/autoGate-indexManifest' + barcodeId, '_blank', 'width=600,height=800');
                                });
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(response) {
                        var errors = response.responseJSON.errors;
                        if (errors) {
                            var errorMessage = '';
                            $.each(errors, function(key, value) {
                                errorMessage += value[0] + '<br>';
                            });
                            Swal.fire({
                                icon: 'error',
                                title: 'Validation Error',
                                html: errorMessage,
                            });
                        } else {
                            Swal.fire('Error', 'An error occurred while processing your request', 'error');
                        }
                    },
                });
            }
        });
    });
</script>
@endsection