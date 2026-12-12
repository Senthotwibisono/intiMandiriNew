@extends('partial.main')

@section('content')
<section>
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-auto">
                    <span data-bs-toggle="tooltip" title="Sudah dilakukan otomatis">
                        <button type="button" class="btn btn-success" id="otomaticButton" disabled>get Data</button>
                    </span>
                </div>
                <div class="col-auto ms-2">
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addManual">PLP On Demand</button>
                </div>
            </div>
            <br>
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="tablePLP">
                    <thead>
                        <tr>
                            <th>No PLP</th>
                            <th>Tgl PLP</th>
                            <th>Kd Kantor</th>
                            <th>Kd TPS</th>
                            <th>Kd TPS Asal</th>
                            <th>Kd TPS Tujuan</th>
                            <th>Nama Angkut</th>
                            <th>No Voy</th>
                            <th>No Surat</th>
                            <th>No BC 11</th>
                            <th>Tgl BC 11</th>
                            <th>UID</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</section>

    
<!-- Modal Excel -->
<!-- <div class="modal fade" id="excelModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-centered modal-dialog-scrollable"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalCenterTitle">Upload Data PPJK</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"> <i data-feather="x"></i></button>
            </div>
            <form action="/master/ppjk-excel" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <p> Upload Your File </p>
                    <input type="file" name="file" class="form-control" id="inputGroupFile01">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal"> <i class="bx bx-x d-block d-sm-none"></i> <span class="d-none d-sm-block">Close</span> </button>
                    <button type="submit" class="btn btn-primary ml-1" data-bs-dismiss="modal"> <i class="bx bx-check d-block d-sm-none"></i> <span class="d-none d-sm-block">Submit</span> </button>
                </div>
            </form>
        </div>
    </div>
</div> -->

<!-- <div class="modal fade" id="addManual" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-centered modal-dialog-scrollable"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalCenterTitle">PLP On Demand</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"> <i data-feather="x"></i></button>
            </div>
            <form action="{{ route('dokumen.plp.onDemand')}}" id="createForm" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row mb-5">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label for="">No PLP</label>
                                <input type="text" class="form-control" name="no_plp" required>
                            </div>
                        </div>
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label for="">Tanggal PLP</label>
                                <input type="date" class="form-control" name="tgl_plp" required>
                            </div>
                        </div>
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label for="">Kode Gudang</label>
                                <input type="text" class="form-control" name="kode_gudang" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal"> <i class="bx bx-x d-block d-sm-none"></i> <span class="d-none d-sm-block">Close</span> </button>
                    <button type="button" id="submitButton" class="btn btn-primary ml-1" data-bs-dismiss="modal"> <i class="bx bx-check d-block d-sm-none"></i> <span class="d-none d-sm-block">Submit</span> </button>
                </div>
            </form>
        </div>
    </div>
</div> -->

<div class="modal fade" id="addManual" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-centered modal-dialog-scrollable"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalCenterTitle">Pabean On Demand CESA 4.0</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"> <i data-feather="x"></i></button>
            </div>
            <div class="modal-body">
                <div class="row mb-5">
                    <div class="col-sm-12">
                        <div class="form-group">
                            <label for="">No PLP</label>
                            <input type="text" class="form-control" id="nomorPlp" required>
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            <label for="">Tanggal PLP</label>
                            <input type="date" class="form-control" id="tanggalPlp" required>
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            <label for="">Nomor Reference</label>
                            <input type="text" class="form-control" id="nomorReference" required>
                        </div>
                    </div>
                    <div class="col-sm-12">
                        <div class="form-group">
                            <label for="">Kode Gudang</label>
                            <input type="text" class="form-control" id="kodeGudang" required>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal"> <i class="bx bx-x d-block d-sm-none"></i> <span class="d-none d-sm-block">Close</span> </button>
                <button type="button" id="searchDok" class="btn btn-primary ml-1"  onClick="submitModal(this)"> <i class="bx bx-check d-block d-sm-none"></i> <span class="d-none d-sm-block">Submit</span> </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editCust" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-centered modal-dialog-scrollable"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalCenterTitle">Edit Data PPJK</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"> <i data-feather="x"></i></button>
            </div>
            <form action="{{ route('master.ppjk.update')}}" method="POST" id="updateForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row mb-5">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label for="">Name</label>
                                <input type="text" class="form-control" name="name" id="name_edit" required>
                            </div>
                        </div>
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label for="">Phone</label>
                                <input type="text" class="form-control" name="phone" id="phone_edit" required>
                                <input type="hidden" class="form-control" name="id" id="id_edit" required>
                            </div>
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
@endsection

@section('custom_js')
<script>
    $(function(){
        $.ajaxSetup({
          headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
          }
        })
        $(function(){
            $('#otomaticButton').on('click', function () {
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
        
                        // Perform the AJAX request
                        $.ajax({
                            url: "{{ route('dokumen.plp.tujuan') }}", // Laravel route helper
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}", // Include CSRF token for security
                                // Additional data can be added here
                            },
                            success: function(response) {
                                console.log(response);
                                if (response.success) {
                                    Swal.fire('Saved!', '', 'success')
                                        .then(() => {
                                            // Memuat ulang halaman setelah berhasil menyimpan data
                                            window.location.reload();
                                        });
                                } else {
                                    Swal.fire('Error', response.message, 'error')
                                        .then(() => {
                                            // Memuat ulang halaman setelah berhasil menyimpan data
                                            window.location.reload();
                                        });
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
                                    console.log('error:', response);
                                }
                            },
                        });
                    }
                });
            });
        })
    })
</script>

<!-- <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Attach event listener to the update button
        document.getElementById('submitButton').addEventListener('click', function (e) {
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
                    document.getElementById('createForm').submit();
                }
            });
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
                fetch(`/master/ppjk-delete${userId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                }).then(response => {
                    if (response.ok) {
                        Swal.fire(
                            'Dihapus!',
                            'Data pengguna telah dihapus.',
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
</script> -->

<script>
   $(document).on('click', '.formEdit', function() {
    let id = $(this).data('id');
    $.ajax({
      type: 'GET',
      url: '/master/ppjk-edit' + id,
      cache: false,
      data: {
        id: id
      },
      dataType: 'json',

      success: function(response) {

        console.log(response);
        $('#editCust').modal('show');
        $("#editCust #name_edit").val(response.data.name);
        $("#editCust #id_edit").val(response.data.id);
        $("#editCust #phone_edit").val(response.data.phone);
      },
      error: function(data) {
        console.log('error:', data)
      }
    });
  });
</script>
<!-- <script>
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
</script> -->

<script>
    $(document).ready(function(){
        $('#tablePLP').DataTable({
            processing: true,
            serverSide: true,
            scrollY: '75vh',
            ajax: '/dokumen/plpData',
            columns: [
                {data:'no_plp', name:'no_plp', className:'text-center'},
                {data:'tgl_plp', name:'tgl_plp', className:'text-center'},
                {data:'kd_kantor', name:'kd_kantor', className:'text-center'},
                {data:'kd_tps', name:'kd_tps', className:'text-center'},
                {data:'kd_tps_asal', name:'kd_tps_asal', className:'text-center'},
                {data:'kd_tps_tujuan', name:'kd_tps_tujuan', className:'text-center'},
                {data:'nm_angkut', name:'nm_angkut', className:'text-center'},
                {data:'no_voy_flight', name:'no_voy_flight', className:'text-center'},
                {data:'no_surat', name:'no_surat', className:'text-center'},
                {data:'no_bc11', name:'no_bc11', className:'text-center'},
                {data:'tgl_bc11', name:'tgl_bc11', className:'text-center'},
                {data:'user.name', name:'user.name', className:'text-center'},
                {
                    data:'id',
                    name:'id',
                    classNmae:'text-center',
                    render: function(data, row){
                        const formId = row.id;
                        return `<a href="/dokumen/plp/detail${data}" class="btn btn-warning"><i class="fa fa-pen"></i></a>`;
                    }
                }
            ],
            createdRow: function(row, data, dataIndex) {
                if (data.joborder_id === null || data.joborder_id === '') {
                    $(row).find('td').each(function() {
                        this.style.setProperty('background-color', '#800000', 'important');
                        this.style.setProperty('color', '#ffffff', 'important');
                    });
                    $(row).find('td, td a, td span, td i').css('color', '#ffffff');
                }
            },
            pageLength: 25,
        })
    })
</script>

<script>
    async function submitModal(button) {
        const result = await confirmation();
        if (result.isConfirmed) {
            showLoading();
            const data = {
                nomorPlp: document.getElementById('nomorPlp').value,
                tanggalPlp: document.getElementById('tanggalPlp').value,
                nomorReference: document.getElementById('nomorReference').value,
                kodeGudang: document.getElementById('kodeGudang').value,
            }

            const url = '{{route('cesa.dokumen.plp')}}';
            const response = await globalResponse(data, url);
            hideLoading();
             if (response.ok) {
                const hasil = await response.json();
                if (hasil.success) {
                    successHasil(hasil);
                    $('#tablePLP').DataTable().ajax.reload();
                }else{
                    errorHasil(hasil);
                }
            }else{
                errorResponse(response);
                return;
            }
        }
    }
</script>
@endsection