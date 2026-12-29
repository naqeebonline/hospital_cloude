@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@push('stylesheets')
    <style>
        .table > :not(caption) > * > * {padding: 5px;}
        /* Keep Select2 dropdown clickable above Bootstrap modal */
        #add_new_record_model .select2-container {
            z-index: 1060;
            width: 100% !important;
        }
        .select2-container--open {
            z-index: 1065 !important;
        }
        .select2-dropdown {
            z-index: 1066 !important;
        }
        #add_new_record_model .modal-body {
            overflow: visible;
        }
        #add_new_record_model .modal-content {
            overflow: visible;
        }
    </style>

    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
@endpush

@section('content')

    <div class="row">
        <div class="col-12">

            <!-- Traffic sources -->
            <div class="card">




                <div class="card-body">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="btn btn-primary add_new_record">Add New Product</div>
                        </div>

                        <div class="col-md-4">
                            <select class="form-control" name="store_id" id="store_id">
                                <option value="">Please select Store....</option>
                                @foreach($store as $key => $value)
                                    <option  value="{{$value->id}}" {{session('store_id') == $value->id ? "selected" : ''}}>{{$value->store_name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">


                        <div class="col-12">

                            <div class="table-responsive" style="min-height: 200px">

                                <table id="users-list" class="table table-responsive table-striped data_mf_table table-condensed" >

                                    <thead>
                                    <tr>
                                        <th width="15%">Name</th>
                                        <th width="15%">Generic Name</th>
                                        <th >Type</th>
                                        <th >Make</th>
                                        <th >Pack Price</th>
                                        <th >Pack Size</th>
                                        <th >Purchase Price</th>
                                        <th >Sale Price</th>
                                        <th >Quantity Limit</th>
                                        <th >Allow Discount %</th>
                                        <th >Barcode</th>
                                        <th  style="width: 10%">Action</th>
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

    <div class="modal fade" id="add_new_record_model" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <form class="modal-content form-submit-event" id="from_submit">
                <input type="hidden" id="id" name="id" value="0">

                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel1">Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Product Name -->
                        <div class="col-md-6 mb-3">
                            <label for="main_category_id" class="form-label">Main Category<span
                                        class="asterisk">*</span></label>
                            <select name="main_category_id" required id="main_category_id" class="form-select product-select2">
                                <option value="">Select Main Category...</option>
                                @forelse ($main_category as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @empty
                                @endforelse
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="sub_category_id" class="form-label">Sub Category<span
                                        class="asterisk">*</span></label>
                            <select name="sub_category_id" id="sub_category_id" class="form-select product-select2" required>
                                <option value="">Sub Category...</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="item_form_id" class="form-label">Item Form<span
                                        class="asterisk">*</span></label>
                            <select name="item_form_id" required id="item_form_id" class="form-select product-select2">
                                <option value="">Item Form...</option>
                                @forelse ($item_form as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @empty
                                @endforelse
                            </select>
                        </div>



                        <div class="col-md-6 mb-3">
                            <label for="item_make_id" class="form-label">Make<span
                                        class="asterisk">*</span></label>
                            <select name="item_make_id" required id="item_make_id" class="form-select product-select2">
                                <option value="">Select one...</option>
                                @forelse ($make as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @empty
                                @endforelse
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="ProductName" class="form-label">Trade Name <span class="asterisk">*</span></label>
                            <input type="text" required id="ProductName" name="ProductName" class="form-control" placeholder="Enter product name" autocomplete="off">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="generic_name_id" class="form-label">Generic Name<span
                                        class="asterisk">*</span></label>
                            <select name="generic_name_id" required id="generic_name_id" class="form-select product-select2">
                                <option value="">Select Generic Name</option>
                                @forelse ($generic_name as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @empty
                                @endforelse
                            </select>
                        </div>

                        <!-- Purchase Price -->
                        <div class="col-md-6 mb-3">
                            <label for="purchase_price" class="form-label">Pack Price</label>
                            <input type="number" id="pack_price" name="pack_price" class="form-control" placeholder="pack price" autocomplete="off">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="purchase_price" class="form-label">Pack Size</label>
                            <input type="number" id="pack_size" name="pack_size" class="form-control" placeholder="pack size" autocomplete="off">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="purchase_price" class="form-label">Unit Price</label>
                            <input type="number" id="PurchasePrice" name="PurchasePrice" class="form-control" placeholder="Enter purchase price" autocomplete="off">
                        </div>

                        <!-- Sale Price -->
                        <div class="col-md-6 mb-3">
                            <label for="sale_price" class="form-label">Sale Price</label>
                            <input type="number" id="SalePrice" name="SalePrice" class="form-control" placeholder="Enter sale price" autocomplete="off">
                        </div>

                        <!-- Quantity Limit -->
                        <div class="col-md-6 mb-3">
                            <label for="quantity_limit" class="form-label">Quantity Limit</label>
                            <input type="number" id="low_limit" name="low_limit" class="form-control" placeholder="Enter quantity limit" autocomplete="off">
                        </div>

                        <!-- Allow Percentage -->
                        <div class="col-md-6 mb-3">
                            <label for="allow_percentage" class="form-label">Allow Discount %</label>
                            <input type="number" id="allow_percentage" name="allow_percentage" class="form-control" placeholder="Enter allowed discount percentage" autocomplete="off" min="0" max="100" step="0.01">
                        </div>

                        <!-- Barcode Number -->
                        <div class="col-md-6 mb-3">
                            <label for="barcode_number" class="form-label">Barcode Number</label>
                            <input type="text" id="BarCode" name="BarCode" class="form-control" placeholder="Enter barcode number" autocomplete="off">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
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
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.form.min.js') }}"></script>
    <script>
        var modalSelectIds = [
            '#main_category_id',
            '#sub_category_id',
            '#item_form_id',
            '#item_make_id',
            '#generic_name_id'
        ];

        function initProductModalSelect2() {
            var $modal = $('#add_new_record_model');
            modalSelectIds.forEach(function (selector) {
                var $el = $(selector);
                if ($el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
                $el.select2({
                    width: '100%',
                    dropdownParent: $modal,
                    placeholder: $el.find('option:first').text() || 'Select...',
                    allowClear: true
                });
            });
        }

        function setSelect2Value(selector, value, triggerChange) {
            $(selector).val(value || '');
            if (triggerChange === false) {
                if ($(selector).hasClass('select2-hidden-accessible')) {
                    $(selector).trigger('change.select2');
                }
                return;
            }
            $(selector).trigger('change');
        }

        function fillSubCategoryOptions(items, selectedId) {
            var $select = $('#sub_category_id');
            var html = '<option value="">Select sub category...</option>';
            $.each(items || [], function (index, item) {
                html += '<option value="' + item.id + '">' + $('<div>').text(item.name).html() + '</option>';
            });
            $select.html(html);
            setSelect2Value('#sub_category_id', selectedId || '', false);
        }

        function resetProductForm() {
            $('#id').val(0);
            $('#from_submit')[0].reset();
            fillSubCategoryOptions([], '');
            setSelect2Value('#main_category_id', '', false);
            setSelect2Value('#item_form_id', '', false);
            setSelect2Value('#item_make_id', '', false);
            setSelect2Value('#generic_name_id', '', false);
            $('#ProductName, #PurchasePrice, #SalePrice, #low_limit, #BarCode, #allow_percentage, #pack_price, #pack_size').val('');
        }

        $("body").on("change", "#main_category_id", function (e) {
            // Ignore Select2 UI-only sync events when loading edit values
            if (e.namespace === 'select2') {
                return;
            }
            var id = $(this).val();
            if (!id) {
                fillSubCategoryOptions([], '');
                return;
            }
            getSubCategory(id);
        });

        $("body").on("keyup", "#pack_price, #pack_size", function () {
            calculatePrice();
        });

        function calculatePrice() {
            var pack_price = $("#pack_price").val();
            var pack_size = $("#pack_size").val();
            if (pack_price == '') {
                pack_price = 0;
            }
            if (pack_size == '' || pack_size == 0) {
                pack_size = 1;
            }
            var purchase_price = pack_price / pack_size;
            $('#PurchasePrice').val(purchase_price.toFixed(2));
        }

        function getSubCategory(id) {
            $.ajax({
                type: "post",
                dataType: "json",
                data: { id: id, "_token": "{{ csrf_token() }}" },
                url: "{{ route('pos.get_sub_category') }}",
                success: function (response) {
                    if (response.status) {
                        fillSubCategoryOptions(response.data, '');
                    }
                }
            });
        }

        function getEditSubCategory(id, sub_category_id) {
            $.ajax({
                type: "post",
                dataType: "json",
                data: { id: id, "_token": "{{ csrf_token() }}" },
                url: "{{ route('pos.get_sub_category') }}",
                success: function (response) {
                    if (response.status) {
                        fillSubCategoryOptions(response.data, sub_category_id);
                    }
                }
            });
        }

        $("body").on("click", ".add_new_record", function () {
            resetProductForm();
            $("#exampleModalLabel1").text("Add New Product");
            $("#add_new_record_model").modal("show");
        });

        $("body").on("click", ".edit_record", function () {
            var record_id = $(this).attr("data-id");
            var details = JSON.parse($(this).attr("data-details"));
            resetProductForm();
            $("#exampleModalLabel1").text("Edit Product");
            $("#id").val(record_id);
            $("#ProductName").val(details.ProductName);
            $("#PurchasePrice").val(details.PurchasePrice);
            $("#SalePrice").val(details.SalePrice);
            $("#low_limit").val(details.low_limit);
            $("#BarCode").val(details.BarCode);
            $("#allow_percentage").val(details.allow_percentage || 0);
            $("#pack_price").val(details.pack_price);
            $("#pack_size").val(details.pack_size);
            setSelect2Value('#main_category_id', details.main_category_id, false);
            setSelect2Value('#item_form_id', details.item_form_id, false);
            setSelect2Value('#item_make_id', details.item_make_id, false);
            setSelect2Value('#generic_name_id', details.generic_name_id, false);
            getEditSubCategory(details.main_category_id, details.sub_category_id);
            $("#add_new_record_model").modal("show");
        });

        $('#add_new_record_model').on('shown.bs.modal', function () {
            initProductModalSelect2();
            // Re-apply current values after Select2 re-init
            modalSelectIds.forEach(function (selector) {
                var current = $(selector).val();
                setSelect2Value(selector, current, false);
            });
        });

        $("body").on("click", "#submit_btn", function (e) {
            e.preventDefault();
            $("#from_submit").ajaxSubmit({
                url: '{{ route('pos.save_product') }}',
                type: 'post',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function () {
                    $("#add_new_record_model").modal("hide");
                    user_table.ajax.reload();
                },
                error: function (XMLHttpRequest) {
                    alert(JSON.parse(XMLHttpRequest.responseText).message);
                }
            });
        });

        $(document).ready(function () {
            initProductModalSelect2();

            user_table = $('#users-list').DataTable({
                processing: true,
                serverSide: true,
                lengthMenu: [
                    [25, 50, 100, 250, 500, 1000],
                    ['25', '50', '100', '250', '500', '1000']
                ],
                pageLength: 25,
                ajax: {
                    url: '{{ route("pos.list_product") }}',
                    data: function (d) {
                        d.user_id = $('#attendance_user_filter').val();
                        d.attendance_date_from = $('#attendance_date_from').val();
                        d.attendance_date_to = $('#attendance_date_to').val();
                    }
                },
                columns: [
                    { data: 'ProductName', name: 'ProductName', searchable: true },
                    {
                        data: null,
                        name: 'generic_name.name',
                        searchable: true,
                        render: function (data, type, row) {
                            return row.generic_name ? row.generic_name.name : '';
                        }
                    },
                    {
                        data: null,
                        name: 'item_form.name',
                        searchable: true,
                        render: function (data, type, row) {
                            return row.item_form ? row.item_form.name : '';
                        }
                    },
                    {
                        data: null,
                        name: 'item_make.name',
                        searchable: true,
                        render: function (data, type, row) {
                            return row.item_make ? row.item_make.name : '';
                        }
                    },
                    { data: 'pack_price', name: 'pack_price', searchable: true },
                    { data: 'pack_size', name: 'pack_size', searchable: true },
                    { data: 'PurchasePrice', name: 'PurchasePrice', searchable: true },
                    { data: 'SalePrice', name: 'SalePrice', searchable: true },
                    { data: 'low_limit', name: 'low_limit', searchable: true },
                    {
                        data: 'allow_percentage',
                        name: 'allow_percentage',
                        searchable: true,
                        render: function (data) {
                            return (data || 0) + '%';
                        }
                    },
                    { data: 'BarCode', name: 'BarCode', searchable: true },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ],
                responsive: true,
                searching: true,
                paging: true,
                dom: 'Bfrtip',
                buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
            });

            $('#attendance_user_filter, #attendance_date_from, #attendance_date_to').on('change', function (e) {
                e.preventDefault();
                user_table.ajax.reload();
            });

            $("body").on("click", ".delete_record", function () {
                var id = $(this).attr("data-id");
                if (confirm('Are you sure to delete this record ?')) {
                    $.ajax({
                        type: 'post',
                        url: "{{ route('pos.delete_IsActive') }}",
                        data: {
                            id: id,
                            table: "products",
                            _token: '{{ csrf_token() }}'
                        },
                        success: function () {
                            user_table.ajax.reload();
                        }
                    });
                }
            });
        });
    </script>
@endpush