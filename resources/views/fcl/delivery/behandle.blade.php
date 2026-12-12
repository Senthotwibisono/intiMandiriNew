@extends('partial.main')
@section('custom_styles')
<style>
    .highlight-yellow {
        background-color: lightyellow !important;
    }
</style>

<style>
    .highlight-blue {
        background-color: lightblue !important;
        color: white;
    }
    .highlight-green {
        background-color: lightgreen !important;
        color: white;
    }

    .select2-container {
        min-width: 150px !important;
    }

    .select2-selection--multiple {
        min-height: 31px !important;
    }
</style>
@endsection
@section('content')
<section>
    <div class="card">
        <!-- <div class="card-header">
            <div class="row">
                <div class="col-auto ms-2">
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addManual"><i class="fas fa-plus"></i></button>
                </div>
                <div class="col-auto ms-2">
                    <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#excelModal"><i class="fas fa-file-excel"></i></button>
                </div>
            </div>
        </div> -->
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="tableBehandle">
                    <thead style="white-space: nowrap;">
                        <tr>
                            <th style="min-width: 150px;" class="text-center">Action</th>
                            <th style="min-width: 150px;" class="text-center">Email</th>
                            <th style="min-width: 150px;" class="text-center">Photo</th>
                            <th style="min-width: 150px;" class="text-center">Action Behandle</th>
                            <th style="min-width: 150px;" class="text-center">Status Behandle</th>
                            <th style="min-width: 150px;" class="text-center">No SPJM</th>
                            <th style="min-width: 250px;" class="text-center">Tgl SPJM</th>
                            <th style="min-width: 150px;" class="text-center">No Job Order</th>
                            <th style="min-width: 150px;" class="text-center">No MBL</th>
                            <th style="min-width: 150px;" class="text-center">Tgl MBL</th>
                            <th style="min-width: 150px;" class="text-center">No Container</th>
                            <th style="min-width: 150px;" class="text-center">Size</th>
                            <th style="min-width: 150px;" class="text-center">Teus</th>
                            <th style="min-width: 150px;" class="text-center">No PLP</th>
                            <th style="min-width: 150px;" class="text-center">Tgl PLP</th>
                            <th style="min-width: 150px;" class="text-center">Tgl Ready Behandle</th>
                            <th style="min-width: 150px;" class="text-center">Tgl Mulai Behandle </th>
                            <th style="min-width: 150px;" class="text-center">Deskripsi Behandle</th>
                            <th style="min-width: 150px;" class="text-center">Tanggal Selesai Behandle</th>
                            <th style="min-width: 150px;" class="text-center">Deskripsi Selesai Behandle</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</section>

<section>
    <div class="card">
        <div class="card-header">
            <h4 class="text-center">Checking From</h4>
        </div>
        <form action="{{route('fcl.delivery.updateBehandle')}}" id="updateForm" method="post" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                <div class="row mt-0">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label for="">No Container</label>
                            <input type="text" name="nocontainer" id="nocontainer_edit" class="form-control" readonly>
                            <input type="hidden" name="id" id="id_edit" class="form-control" readonly>
                        </div>
                        <div class="form-group">
                            <label for="">No Job Order</label>
                            <input type="text" name="nojoborder" id="nojoborder_edit" class="form-control" readonly>
                        </div>
                        <div class="form-group">
                            <label for="">Size</label>
                            <input type="text" name="size" id="size_edit" class="form-control" readonly>
                        </div>
                        <!-- <div class="form-group">
                            <label for="">Yard Block</label>
                            <select name="yard_id" id="yard_id" style="width:100%;" class="js-example-basic-single select2 form-select">
                                <option disabled selected>Pilih Satu!</option>
                                @foreach($yards as $yard)
                                    <option value="{{$yard->id}}">{{$yard->yard_block}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="">Yard Slot</label>
                            <select name="slot" id="yard_slot" style="width:100%;" class="js-example-basic-single select2 form-select">
                                <option disabled selected>Pilih Block Terlebih Dahulu!</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="">Yard Row</label>
                            <select name="row" id="yard_row" style="width:100%;" class="js-example-basic-single select2 form-select">
                                <option disabled selected>Pilih Slot Terlebih Dahulu!</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="">Yard Tier</label>
                            <select name="tier" id="yard_tier" style="width:100%;" class="js-example-basic-single select2 form-select">
                                <option disabled selected>Pilih Row Terlebih Dahulu!</option>
                            </select>
                        </div> -->

                        <div class="row">
                            <div class="col-4">
                                <div class="form-group">
                                    <label for="">Jenis Dokumen</label>
                                    <select name="jenis_spjm" id="jenis_spjm" class="form-select selet2 js-example-basic-single" style="width: 100%;">
                                        <option disabled selected value>Pilih Satu!</option>
                                        <option value="spjm">SPJM</option>
                                        <option value="karantina">Karantina</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="form-group">
                                    <label for="">No SPJM</label>
                                    <input type="text" class="form-control" id="no_spjm" name="no_spjm">
                                </div>
                            </div>

                            <div class="col-4">
                                <div class="form-group">
                                    <label for="">Tgl SPJM</label>
                                    <div class="input-group mb-3">
                                        <input type="date" class="form-control" id="tgl_spjm" name="tgl_spjm">
                                        <button type="button" class="btn btn-primary" id="searchSPJM"><i class="fas fa-search"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                    <div class="col-sm-6">
                        <!-- <div class="row">
                            <div class="col-5">
                                <div class="form-group">
                                    <label for="">No SPJM</label>
                                    <input type="text" name="no_spjm" id="no_spjm_edit" class="form-control">
                                </div>
                            </div>
                            <div class="col-5">
                                <div class="form-group">
                                    <label for="">Tgl SPJM </label>
                                    <input type="date" name="tgl_spjm" id="tgl_spjm_edit" class="form-control">
                                </div>
                            </div>
                            <div class="col-2">
                                <br>
                                <button class="btn btn-outline-info CheckSPJMDok" type="button">Check</button>
                            </div>
                        </div> -->
                        <div class="form-group">
                            <label for="">Tanggal Ready Behandle</label>
                            <input type="datetime-local" name="date_ready_behandle" id="date_ready_behandle_edit" class="form-control" readonly>
                        </div>
                        <div class="form-group">
                            <label for="">Tgl Check Behandle</label>
                            <input type="datetime-local" name="date_ready_behandle" id="date_ready_behandle_edit" class="form-control" readonly>
                        </div>
                        <div class="form-group">
                            <label for="">Deskripsi Behandle</label>
                            <textarea name="desc_check_behandle" class="form-control" id="desc_check_behandle_edit" cols="30"></textarea>
                        </div>
                        @if(Auth::user()->hasRole('bc'))
                        <div class="form-group">
                            <label for="">Deskripsi Selesai Behandle</label>
                            <textarea name="desc_finish_behandle" class="form-control" id="desc_finish_behandle_edit" cols="30"></textarea>
                        </div>
                        @endif
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="photos">Pilih Foto-foto</label>
                                    <input type="file" class="form-control" id="photos" name="photos[]" multiple accept="image/*">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="">Keterangan Photo</label>
                                    <select name="keteranganPhoto" class="js-example-basic-single form-select select2" style="width: 100%;">
                                        <option disabled selected value>Pilih Satu!</option>
                                        @foreach($kets as $ket)
                                            <option value="{{$ket->keterangan}}">{{$ket->keterangan}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="button" class="btn btn-outline-danger" id="cancelButton">Cancel</button>
                <button type="button" class="btn btn-outline-success updateButton" id="updateButton">Submit</button>      
            </div>
        </form>
    </div>
</section>

<div class="modal fade" id="addManual" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-centered modal-dialog-scrollable"role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalCenterTitle">Add Data Driver</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"> <i data-feather="x"></i></button>
            </div>
            <div class="modal-body">
                <div class="from-group">
                    <div class="col-12">
                        <label for="">E-Mail Customer</label>
                        <input type="text" name="email" id="email" class="form-control">
                        <input type="hidden" name="id_mail" id="id_mail" class="form-control">
                    </div>
                    
                    <div class="col-12">
                        <label for="">Message</label>
                        <textarea class="form-control" name="" id="message_mail" cols="30" rows="10">

                        </textarea>
                        
                    </div>
                    
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal"> <i class="bx bx-x d-block d-sm-none"></i> <span class="d-none d-sm-block">Close</span> </button>
                <button type="button" class="btn btn-primary ml-1" data-bs-dismiss="modal" onClick="sendEmail()"> <i class="bx bx-check d-block d-sm-none"></i> <span class="d-none d-sm-block">Submit</span> </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('custom_js')
<script>
    $('#searchSPJM').on('click', function(){
        var jenis_spjm = $('#jenis_spjm').val(); 
        var no_spjm = $('#no_spjm').val(); 
        var tgl_spjm = $('#tgl_spjm').val();
        var id = $('#id_edit').val();
        console.log(id);
        if (!id || id.length == 0) {
            Swal.fire({
                icon: 'error',
                title: 'Pilih Container Terlebih Dahulu',
                confirmButtonText: 'OK',
            });
        }
        console.log('no_spjm & tgl_spjm = ' + no_spjm + ', ' + tgl_spjm + ', ' + jenis_spjm + ', ' + id); 
        Swal.fire({
            icon: 'warning',
            title: 'Apakah dokumen yang anda masukkan sudah sesuai?',
            showCancelButton: true,
        }).then((result) => {
            if (result.isConfirmed) {
                swal.fire({
                    title: 'Processing...',
                    text: 'Please wait',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading();
                        }
                })

                $.ajax({
                    url: '{{ route('fcl.behandle.searchSPJM') }}',
                    type: 'GET',
                    data: {
                        _token: '{{ csrf_token() }}',
                        jenis_spjm : jenis_spjm,
                        no_spjm : no_spjm,
                        tgl_spjm : tgl_spjm,
                        id : id
                    },
                    cache: false,
                    dataType: 'json',
                    success: function(response) {
                        console.log(response);
                        if (response.success) {
                            swal.fire({
                                icon: 'success',
                                text: response.message,
                                title: 'Success',
                            }).then((result) => {
                                location.reload();
                            });
                        } else {
                            swal.fire({
                                icon: 'error',
                                text: 'Something Wrong: ' + response.message,
                                title: 'Error',
                            }).then((result) => {
                                location.reload();
                            });
                        }
                    },
                    error: function(response) {
                        swal.fire({
                            icon: 'error',
                            text: 'Something Wrong: ' + response.responseJSON?.message,
                            title: 'Error',
                        });
                    }
                });
            }
        });
    })
</script>

<script>
    let excel = {
                    extend: 'excelHtml5',
                    autoFilter: true,
                    sheetName: 'Exported data',
                    className: 'btn btn-outline-success',
                };
    let pdf = {
                extend: 'pdfHtml5',
                text: 'Ekspor PDF',
                className: 'btn btn-outline-danger',
                orientation: 'landscape', // Mode lanskap untuk tampilan lebih luas
                pageSize: 'A1', // Pilihan ukuran kertas (bisa A3, A4, A5, dll.)
                download: 'open', // Membuka file langsung tanpa mendownload
                exportOptions: {
                    columns: function (idx, data, node) {
                        return true; // Semua kolom akan diekspor, termasuk yang tersembunyi
                    }
                },
                customize: function (doc) {
                    doc.defaultStyle.fontSize = 8; // Mengatur ukuran font agar semua data muat
                    doc.styles.tableHeader.fontSize = 8; // Mengatur ukuran header tabel
                    doc.styles.title.fontSize = 12; // Ukuran font judul
                    doc.pageMargins = [2, 2, 2, 2]; // Mengatur margin halaman
                    doc.content[1].table.widths = Array(doc.content[1].table.body[0].length + 1).join('*').split(''); 
                }
            };
    $(document).ready(function(){
        $('#tableBehandle').dataTable({
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]], // Pilihan jumlah data
            pageLength: 25, // Default jumlah data per halaman
            dom: 'lBfrtip', // Pastikan ada 'B' untuk menampilkan tombol
            buttons: [
                'copy', 'csv', excel , pdf, 'print'
            ],
            processing: true,
            serverSide: true,
            ajax: "{{ route('fcl.behandle.dataTable') }}",
            scrollX: true,
            scrollY: '50vh',
            columns: [
                {className:'text-center', data:'action', name:'action', searchable:false, orderable:false},
                {className:'text-center', data:'mail', name:'action', searchable:false, orderable:false},
                {className:'text-center', data:'photo', name:'photo', searchable:false, orderable:false},
                {className:'text-center', data:'statusBehandle', name:'statusBehandle'},
                {className:'text-center', data:'status', name:'status'},
                {className:'text-center', data:'no_spjm', name:'no_spjm',  defaultContent: '-'},
                {className:'text-center', data:'tgl_spjm', name:'tgl_spjm',  defaultContent: '-'},
                {className:'text-center', data:'job.nojoborder', name:'job.nojoborder'},
                {className:'text-center', data:'nobl', name:'nobl'},
                {className:'text-center', data:'tgl_bl_awb', name:'tgl_bl_awb'},
                {className:'text-center', data:'nocontainer', name:'nocontainer'},
                {className:'text-center', data:'size', name:'size'},
                {className:'text-center', data:'teus', name:'teus'},
                {className:'text-center', data:'job.noplp', name:'job.noplp'},
                {className:'text-center', data:'job.ttgl_plp', name:'job.ttgl_plp'},
                {className:'text-center', data:'date_ready_behandle', name:'date_ready_behandle'},
                {className:'text-center', data:'date_check_behandle', name:'date_check_behandle'},
                {className:'text-center', data:'desc_check_behandle', name:'desc_check_behandle'},
                {className:'text-center', data:'date_finish_behandle', name:'date_finish_behandle'},
                {className:'text-center', data:'desc_finish_behandle', name:'desc_finish_behandle'},
            ],
            initComplete: function () {
                var api = this.api();
                
                api.columns().every(function (index) {
                    var column = this;
                    var excludedColumns = [0, 1,2]; // Kolom yang tidak ingin difilter (detil, flag_segel_merah, lamaHari)

                    if (excludedColumns.includes(index)) {
                        $('<th></th>').appendTo(column.header()); // Kosongkan header pencarian untuk kolom yang dikecualikan
                        return;
                    }
                    if (index == 4) {
                        var select = $(`
                            <select class="form-control form-control-sm status-filter" multiple>
                                <option value="null">Null</option>
                                <option value="1">Ready</option>
                                <option value="2">On Progress</option>
                                <option value="3">Finish</option>
                            </select>
                        `)
                        .appendTo($('<th></th>').appendTo($(column.header())));                 

                        select.select2({
                            placeholder: 'Pilih Status',
                            width: '100%',
                            closeOnSelect: false
                        });                 

                        select.on('change', function () {
                            var values = $(this).val();                 

                            if (values && values.length > 0) {
                                column.search(values.join('|')).draw();
                            } else {
                                column.search('').draw();
                            }
                        });                 

                        return;
                    }
                    var dateColumns = [8,13,14,15,17];
                    if (dateColumns.includes(index)) {
                        var wrapper = $('<div></div>')
                            .appendTo($('<th></th>').appendTo($(column.header())));

                        $('<input type="date" class="form-control form-control-sm start-date mb-1">')
                            .appendTo(wrapper);

                        $('<input type="date" class="form-control form-control-sm end-date">')
                            .appendTo(wrapper);

                        wrapper.find('input').on('change', function () {
                            var start = wrapper.find('.start-date').val();
                            var end = wrapper.find('.end-date').val();

                            column.search(start + '|' + end).draw();
                        });

                        return;
                    }
                    var $th = $(column.header());
                    var $input = $('<input type="text" class="form-control form-control-sm" placeholder="Search ' + $th.text() + '">')
                        .appendTo($('<th class="text-center"></th>').appendTo($th))
                        .on('keyup change', function () {
                            column.search($(this).val()).draw();
                        });
                });
            }
        })
    })
</script>

<script>
$(document).ready(function() {
    let slotValue, rowValue, tierValue;

    // When Yard Block changes
    $('#yard_id').on('change', function() {
        let yardId = $(this).val();
        $('#yard_slot').empty().append('<option disabled selected>Loading...</option>');
        $('#yard_row').empty().append('<option disabled selected>Pilih Slot Terlebih Dahulu!</option>');
        $('#yard_tier').empty().append('<option disabled selected>Pilih Row Terlebih Dahulu!</option>');

        if (yardId) {
            $.ajax({
                url: '/get/slot',
                type: 'GET',
                data: { yard_id: yardId },
                success: function(response) {
                    $('#yard_slot').empty().append('<option disabled selected>Pilih Satu!</option>');
                    Object.values(response).forEach(function(slot) {
                        $('#yard_slot').append(`<option value="${slot}">${slot}</option>`);
                    });

                    if (slotValue) {
                        $('#yard_slot').val(slotValue).trigger('change');
                    }
                },
                error: function(error) {
                    console.log(error);
                }
            });
        }
    });

    // When Yard Slot changes
    $('#yard_slot').on('change', function() {
        let slotId = $(this).val();
        let yardId = $('#yard_id').val();
        $('#yard_row').empty().append('<option disabled selected>Loading...</option>');
        $('#yard_tier').empty().append('<option disabled selected>Pilih Row Terlebih Dahulu!</option>');

        if (slotId) {
            $.ajax({
                url: '/get/row',
                type: 'GET',
                data: { slot: slotId, yard_id: yardId },
                success: function(response) {
                    $('#yard_row').empty().append('<option disabled selected>Pilih Satu!</option>');
                    Object.values(response).forEach(function(row) {
                        $('#yard_row').append(`<option value="${row}">${row}</option>`);
                    });

                    if (rowValue) {
                        $('#yard_row').val(rowValue).trigger('change');
                    }
                },
                error: function(error) {
                    console.log(error);
                }
            });
        }
    });

    // When Yard Row changes
    $('#yard_row').on('change', function() {
        let rowId = $(this).val();
        let slotId = $('#yard_slot').val();
        let yardId = $('#yard_id').val();
        $('#yard_tier').empty().append('<option disabled selected>Loading...</option>');

        if (rowId) {
            $.ajax({
                url: '/get/tier',
                type: 'GET',
                data: { slot: slotId, yard_id: yardId, row: rowId },
                success: function(response) {
                    $('#yard_tier').empty().append('<option disabled selected>Pilih Satu!</option>');
                    Object.values(response).forEach(function(tier) {
                        $('#yard_tier').append(`<option value="${tier}">${tier}</option>`);
                    });

                    if (tierValue) {
                        $('#yard_tier').val(tierValue).trigger('change');
                    }
                },
                error: function(error) {
                    console.log(error);
                }
            });
        }
    });
    $(document).on('click', '.editButton', function() {
        swal.fire({
            title: 'Processing...',
            text: 'Please wait',
            icon: 'info',
            allowOutsideClick: false,
            showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
        });
        let id = $(this).data('id');
        console.log(id);
        $.ajax({
          type: 'GET',
          url: '/fcl/delivery/dataCont/' + id,
          cache: false,
          data: {
            id: id
          },
          dataType: 'json',

          success: function(response) {
            swal.close();

            console.log(response);
            if (response.success) {

                $("#id_edit").val(response.data.id);
                $("#nocontainer_edit").val(response.data.nocontainer);
                $("#jenis_spjm").val(response.data.jenis_spjm).trigger('change');
                $("#no_spjm").val(response.data.no_spjm);
                $("#tgl_spjm").val(response.data.tgl_spjm);
                $("#nojoborder_edit").val(response.job.nojoborder);
                $("#size_edit").val(response.data.size);
                $("#no_spjm_edit").val(response.data.no_spjm);
                $("#tgl_spjm_edit").val(response.data.tgl_spjm);
                $("#date_ready_behandle_edit").val(response.data.date_ready_behandle);
                $("#date_check_behandle_edit").val(response.data.date_check_behandle);
                $("#desc_check_behandle_edit").val(response.data.desc_check_behandle);
                $("#desc_finish_behandle_edit").val(response.data.desc_finish_behandle);

                    if (response.data.yard_id) {
                        slotValue = response.slot;
                        rowValue = response.row;
                        tierValue = response.tier;
                        $("#yard_id").val(response.data.yard_id).trigger('change');
                    } else {
                        $('#yard_id').val(null).append('<option disabled selected>Pilih Satu</option>');
                        $('#yard_slot').empty().append('<option disabled selected>Pilih Block Terlebih Dahulu!</option>');
                        $('#yard_row').empty().append('<option disabled selected>Pilih Slot Terlebih Dahulu!</option>');
                        $('#yard_tier').empty().append('<option disabled selected>Pilih Row Terlebih Dahulu!</option>');
                    }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: response.message,
                });
            }
          },
          error: function(data) {
            console.log('error:', data)
          }
        });
    });

    $(document).on('click', '.mail-button', function() {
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

        let id = $(this).data('id');    

        console.log('ID:', id); 

        $.ajax({
            type: 'GET',
            url: '/fcl/delivery/dataCont/' + id,
            cache: false,
            data: {
                id: id
            },
            dataType: 'json',   

            success: function(response) {   

                Swal.close();   

                console.log('Response:', response); 

                if (response.success) { 

                    const message = `Container dengan nomor container ${response.data.nocontainer} akan dilakukan pengecekan behandle!`;    
                    $("#id_mail").val(response.data.id);    
                    $("#message_mail").val(message);    
                    $('#addManual').modal('show');  
                } else {    
                    Swal.fire({
                        icon: 'error',
                        title: response.message || 'Data tidak ditemukan'
                    });
                }
            },  
            error: function(xhr, status, error) {   
                Swal.close();   
                console.log('error:', error);
                console.log('response:', xhr.responseText); 
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi kesalahan',
                    text: 'Gagal mengambil data container.'
                });
            }
        });
    });
});
</script>
<script>
$(document).ready(function() {
    // When Cancel button is clicked
    $('#cancelButton').click(function() {
        // Reload the current page
        location.reload();
    });
});
</script>

<script>
   
</script>

<script>
$(document).on('click', '.CheckSPJMDok', function() {
    var data = {
          'id' : $('#id_edit').val(),
          'no_spjm' : $('#no_spjm_edit').val(),
          'tgl_spjm' : $('#tgl_spjm_edit').val(),
        }
    Swal.fire({
        title: 'Konfirmasi',
        text: '',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we update the container',
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                    willOpen: () => {
                        Swal.showLoading();
                    }
                });
            $.ajax({
                type: 'POST',
                url: '/lcl/delivery/behandle/spjmCheck',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                cache: false,
                data: data,
                dataType: 'json',
                success: function(response) {
                    console.log(response);
                    if (response.success) {
                        Swal.fire({
                            title: 'Sukses!',
                            text: response.message,
                            icon: 'success',
                        }).then(() => {
                            // location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message,
                            icon: 'error',
                        }).then(() => {
                            location.reload();
                        });
                    }
                },
                error: function(data) {
                    console.log('error:', data);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat menghapus data.',
                        icon: 'error',
                    }).then(() => {
                            location.reload();
                        });
                }
            });
        }
    });
});
</script>

<script>
$(document).on('click', '.ReadyCheck', function() {
    let id = $(this).data('id');
    Swal.fire({
        title: 'Konfirmasi',
        text: 'Apakah anda yakin, proses behandle akan dilakukan?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we update the container',
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                    willOpen: () => {
                        Swal.showLoading();
                    }
                });
            $.ajax({
                type: 'POST',
                url: '/fcl/delivery/behandleReadyCheck' + id,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                cache: false,
                data: {
                    id: id
                },
                dataType: 'json',
                success: function(response) {
                    console.log(response);
                    if (response.success) {
                        Swal.fire({
                            title: 'Sukses!',
                            text: response.message,
                            icon: 'success',
                        }).then(() => {
                            location.reload(); // Reload halaman setelah sukses
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message,
                            icon: 'error',
                        });
                    }
                },
                error: function(data) {
                    console.log('error:', data);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat menghapus data.',
                        icon: 'error',
                    });
                }
            });
        }
    });
});
</script>

<script>
$(document).on('click', '.checkProses', function() {
    let id = $(this).data('id');
    Swal.fire({
        title: 'Konfirmasi',
        text: 'Apakah anda yakin, proses behandle akan dilakukan?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we update the container',
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                    willOpen: () => {
                        Swal.showLoading();
                    }
                });
            $.ajax({
                type: 'POST',
                url: '/fcl/delivery/prosesCheckBehandle' + id,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                cache: false,
                data: {
                    id: id
                },
                dataType: 'json',
                success: function(response) {
                    console.log(response);
                    if (response.success) {
                        Swal.fire({
                            title: 'Sukses!',
                            text: response.message,
                            icon: 'success',
                        }).then(() => {
                            location.reload(); // Reload halaman setelah sukses
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message,
                            icon: 'error',
                        });
                    }
                },
                error: function(data) {
                    console.log('error:', data);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat menghapus data.',
                        icon: 'error',
                    });
                }
            });
        }
    });
});
</script>

<script>
$(document).on('click', '.FinishBehandle', function() {
    let id = $(this).data('id');
    Swal.fire({
        title: 'Konfirmasi',
        text: 'Apakah anda yakin?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we update the container',
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                    willOpen: () => {
                        Swal.showLoading();
                    }
                });
            $.ajax({
                type: 'POST',
                url: '/fcl/delivery/finishCheckBehandle' + id,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                cache: false,
                data: {
                    id: id
                },
                dataType: 'json',
                success: function(response) {
                    console.log(response);
                    if (response.success) {
                        Swal.fire({
                            title: 'Sukses!',
                            text: response.message,
                            icon: 'success',
                        }).then(() => {
                            location.reload(); // Reload halaman setelah sukses
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message,
                            icon: 'error',
                        });
                    }
                },
                error: function(data) {
                    console.log('error:', data);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat menghapus data.',
                        icon: 'error',
                    });
                }
            });
        }
    });
});
</script>

<script>
$(document).on('click', '.unapproveButton', function() {
    let id = $(this).data('id');
    Swal.fire({
        title: 'Konfirmasi',
        text: 'Apakah Anda yakin ingin membatalkan approve?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                type: 'POST',
                url: '/lcl/manifest/unapprove-' + id,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                cache: false,
                data: {
                    id: id
                },
                dataType: 'json',
                success: function(response) {
                    console.log(response);
                    if (response.success) {
                        Swal.fire({
                            title: 'Sukses!',
                            text: response.message,
                            icon: 'success',
                        }).then(() => {
                            location.reload(); // Reload halaman setelah sukses
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message,
                            icon: 'error',
                        });
                    }
                },
                error: function(data) {
                    console.log('error:', data);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat menghapus data.',
                        icon: 'error',
                    });
                }
            });
        }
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
                text: "Data detail barang akan reset ketika Quantity berubah Value",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, update it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                title: 'Processing...',
                text: 'Please wait while we update the container',
                icon: 'info',
                allowOutsideClick: false,
                showConfirmButton: false,
                    willOpen: () => {
                        Swal.showLoading();
                    }
                });
                    document.getElementById('updateForm').submit();
                }
            });
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Attach event listener to the update button
        document.getElementById('endButton').addEventListener('click', function (e) {
            e.preventDefault(); // Prevent the default form submission

            // Show SweetAlert confirmation dialog
            Swal.fire({
                title: 'Are you sure?',
                text: "Halaman ini tidak bisa di buka kembali ketika anda mengakhiri sesi ini",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, update it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit the form programmatically if confirmed
                    document.getElementById('endForm').submit();
                }
            });
        });
    });
</script>

<script>
    function openWindow(url) {
        window.open(url, '_blank', 'width=600,height=800');
    }
</script>

<script>
    async function sendEmail(button) {
        const result = await confirmation();
        if (result.isConfirmed) {
            showLoading();
            const data = {
                id: document.getElementById('id_mail').value,
                message: document.getElementById('message_mail').value,
                email: document.getElementById('email').value,
            }

            if (!data.email) {
                hideLoading();
                Swal.fire({
                    title: "Gagal!",
                    text: "Email Kosong",
                    icon: "error",
                    confirmButtonText: "Tutup"
                });

                return;
            }

            const url = '{{route('fcl.behandle.email')}}';
            const response = await globalResponse(data, url);
            hideLoading();
             if (response.ok) {
                const hasil = await response.json();
                if (hasil.success) {
                    successHasil(hasil);
                }else{
                    errorHasil(hasil);
                }
            }else{
                errorResponse(response);
                return;
            }
        }else{
            return;
        }
    }
</script>

@endsection