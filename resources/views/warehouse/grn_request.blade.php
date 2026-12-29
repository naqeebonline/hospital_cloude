@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@push('stylesheets')
    <style>
        .table > :not(caption) > * > * {padding: 5px;}
    </style>

    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}" />
@endpush

@section('content')

    <div class="row">
        <div class="col-12">

            <!-- Traffic sources -->
            <div class="card">
                <div class="card-header header-elements-inline">
                    <a class="btn btn-primary" href="{{route('pos.add_new_add_new_stock')}}">Add New Bill</a>
                    <a class="btn btn-info" href="{{ route('pos.grn_request_status') }}">GRN item status</a>

                </div>

                <div class="card-body">

                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-3">
                            <label for="from_date" class="form-label mb-1">From date</label>
                            <input type="date" id="from_date" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label for="to_date" class="form-label mb-1">To date</label>
                            <input type="date" id="to_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <button type="button" id="filter_dates" class="btn btn-primary">Filter</button>
                            <button type="button" id="clear_dates" class="btn btn-secondary">Clear</button>
                            <a id="print_purchase_report" class="btn btn-success" target="_blank" href="{{ route('pos.print_grn_purchase_report') }}">Print report</a>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="border rounded p-2 bg-light">
                                Bills: <strong id="sum_bills">0</strong>
                                &nbsp;&nbsp; Purchase: <strong id="sum_amount">0.00</strong>
                                &nbsp;&nbsp; Discount: <strong id="sum_discount">0.00</strong>
                                &nbsp;&nbsp; Final amount: <strong id="sum_final">0.00</strong>
                            </div>
                        </div>
                    </div>

                    <div class="row">


                        <div class="col-12">

                            <div class="table-responsive" style="min-height: 200px">



                                <table id="users-list" style="width: 100% !important;" class="table table-responsive table-striped data_mf_table table-condensed table-responsive" >

                                    <thead>
                                    <tr>
                                        <th  style="width: 15%">Store Name</th>
                                        <th  style="width: 15%">Supplier Name</th>
                                        <th  >Invoice</th>

                                        <th >Dated</th>
                                        <th>Amount</th>
                                        <th >Discount</th>
                                        <th >Per Item Discount</th>
                                        <th >Final Amount</th>

                                        <th >Bill Status</th>
                                        <th >Bill Source</th>

                                        <th  style="width: 50%">Action</th>
                                    </tr>
                                    </thead>

                                    <tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /traffic sources -->
        </div>
    </div>

    <div class="modal fade" id="add_new_record_model" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form class="modal-content form-submit-event" id="from_submit">
                <input type="hidden" id="id" name="id" value="0">

                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel1">Add New Ward</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">

                        <div class="col-md-12 mb-3">
                            <label for="nameBasic" class="form-label">Name<span class="asterisk">*</span></label>
                            <input type="text" required id="market_name" name="name" class="form-control" placeholder="" autocomplete="off">
                        </div>
                    </div>




                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Close                </button>
                    <button type="submit" id="submit_btn" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>


@endsection

@push('scripts')
    <script src="{{ asset('assets/vendor/libs/datatables/jquery.dataTables.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-responsive/datatables.responsive.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.form.min.js') }}"></script>
    <script>

        $("body").on("click",".add_new_record",function (e) {
            $("#id").val(0);
            $("#market_name").val('');
            $("#add_new_record_model").modal("show");

        });

        $("body").on("click",".edit_record",function (e) {
            record_id = $(this).attr("data-id");
            var details = JSON.parse($(this).attr("data-details"));

            $("#id").val(record_id);

            $("#market_name").val(details.name);
            $("#add_new_record_model").modal("show");
        });

        $("body").on("click","#submit_btn",function (e) {
            e.preventDefault();

            $("#from_submit").ajaxSubmit({
                url: '{{route('pos.save_ward')}}',
                type: 'post',
                data: {
                    _token: '{{ csrf_token() }}'

                },
                success: function(response){
                    $("#add_new_record_model").modal("hide");
                    user_table.ajax.reload();
                },
                error: function(XMLHttpRequest, textStatus, errorThrown) {
                    //console.log();
                    //alert("Status: " + textStatus); alert("Error: " + errorThrown);
                    alert(JSON.parse(XMLHttpRequest.responseText).message);
                }
            });
        });

        $(document).ready(function (){

            district_id = "";
            police_station_id = [];
            leave_request_id = '';

            user_table = $('#users-list').DataTable({
                processing: true,
                serverSide: true,

                lengthMenu: [
                    [ 100, 250, 500, 1000 ],
                    [ '100', '250', '500', '1000']
                ],
                pageLength: 50,
                ajax: {
                    url: '{{route("pos.list_grn_request")}}',
                    data: function (d) {
                        d.user_id = $('#attendance_user_filter').val();
                        d.from_date = $('#from_date').val();
                        d.to_date = $('#to_date').val();
                    }

                },

                columns: [

                    {data: 'store.store_name', name: 'store.store_name',searchable: true},
                    {data: 'supplier.Name', name: 'supplier.Name',searchable: true},
                    {data: 'InvoiceNo', name: 'InvoiceNo',searchable: true},

                    {data: 'Dated', name: 'Dated',searchable: true},
                    {data: 'TotalPurchase', name: 'TotalPurchase',searchable: true},
                    {data: 'Discount', name: 'Discount',searchable: true},
                    {data: 'per_item_discount', name: 'per_item_discount',searchable: true},
                    {data: 'final_bill', name: 'final_bill',searchable: true},
                    {data: 'bill_c_status', name: 'bill_c_status',searchable: true},
                    {data: 'bill_source', name: 'purchase_request_id', searchable: true},

                    {data: 'action', name: 'action', orderable: false, searchable: false}
                ],

                responsive: true,
                processing: true,
                serverSide: true,
                searching:  true,
                sorting:    true,
                paging:     true,
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ]
            });

            function money(value) {
                var number = parseFloat(value);
                if (isNaN(number)) number = 0;
                return number.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function printReportUrl() {
                var params = $.param({
                    from_date: $('#from_date').val() || '',
                    to_date: $('#to_date').val() || ''
                });
                return '{{ route('pos.print_grn_purchase_report') }}?' + params;
            }

            function loadPurchaseSummary() {
                $('#print_purchase_report').attr('href', printReportUrl());
                $.get('{{ route('pos.grn_request_purchase_summary') }}', {
                    from_date: $('#from_date').val(),
                    to_date: $('#to_date').val()
                }).done(function (res) {
                    $('#sum_bills').text(res.bills || 0);
                    $('#sum_amount').text(money(res.amount));
                    $('#sum_discount').text(money(res.discount));
                    $('#sum_final').text(money(res.final_amount));
                });
            }

            function applyDateFilter(e) {
                if (e) e.preventDefault();
                user_table.ajax.reload();
                loadPurchaseSummary();
            }

            $('#filter_dates').on('click', applyDateFilter);
            $('#from_date, #to_date').on('change', applyDateFilter);
            $('#clear_dates').on('click', function (e) {
                e.preventDefault();
                $('#from_date, #to_date').val('');
                applyDateFilter();
            });
            loadPurchaseSummary();


            $("body").on("click",".approve_bill",function (e) {
                var $btn = $(this);
                if ($btn.data('busy')) {
                    return;
                }
                var id = $btn.attr("bill_id");
                if (!confirm('Do you want to proceed?')) {
                    return;
                }
                $btn.data('busy', 1).addClass('disabled');
                $.ajax({
                    type: 'post',
                    url: "{{ route('pos.approve_grn_bill') }}",
                    data: {
                        id: id,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(res) {
                        alert((res && res.message) ? res.message : 'Done');
                        user_table.ajax.reload();
                    },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Approve failed. Please try again.';
                        alert(msg);
                        user_table.ajax.reload();
                    },
                    complete: function () {
                        $btn.data('busy', 0).removeClass('disabled');
                    }
                });
            });


            $("body").on("click",".delete_record",function (e) {
                var id  = $(this).attr("data-id");
                if (confirm('Are you sure to delete this record ?')) {
                    $.ajax({
                        type: 'post',
                        url: "{{ route('pos.deactivate_record') }}",
                        data: {
                            id: id,
                            table:"grn_request",
                            _token: '{{ csrf_token() }}'

                        },
                        success: function(res) {
                            //user_table.dataTable.reload();
                            window.location.reload();
                        }
                    })
                } else {
                    alert('Why did you press cancel? You should have confirmed');
                }
            });
        });






    </script>
@endpush