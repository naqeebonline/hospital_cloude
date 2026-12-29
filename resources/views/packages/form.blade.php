@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@push('stylesheets')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <style>
        .product-item, .investigation-item {
            border: 1px solid #ddd;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            background: #f9f9f9;
        }
        .remove-btn {
            cursor: pointer;
            color: red;
            font-weight: bold;
        }
        .section-header {
            background: #f0f0f0;
            padding: 10px;
            margin: 15px 0 10px 0;
            border-radius: 5px;
            font-weight: bold;
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ $package ? 'Edit Package' : 'Create Package' }}</h4>
                </div>
                <div class="card-body">
                    <form id="package-form">
                        @csrf
                        <input type="hidden" id="package_id" name="package_id" value="{{ $package->id ?? '' }}">

                        <div class="row">
                            <!-- Package Name -->
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Package Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" value="{{ $package->name ?? '' }}" required>
                            </div>

                            <!-- Package Price -->
                            <div class="col-md-6 mb-3">
                                <label for="price" class="form-label">Package Price <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control" id="price" name="price" value="{{ $package->price ?? 0 }}" required>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Description -->
                            <div class="col-md-12 mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3">{{ $package->description ?? '' }}</textarea>
                            </div>
                        </div>

                        <!-- Products Section -->
                        <div class="section-header">
                            <i class="bx bx-package"></i> Products
                        </div>
                        <div class="row">
                            <div class="col-md-10 mb-3">
                                <label for="product_select" class="form-label">Select Products</label>
                                <select class="form-select select2" id="product_select">
                                    <option value="">Select Product...</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->ProductID }}" data-name="{{ $product->ProductName }}">
                                            {{ $product->ProductName }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="button" class="btn btn-primary w-100" id="add-product">Add Product</button>
                            </div>
                        </div>

                        <div id="selected-products" class="mb-3">
                            @if($package && $package->products)
                                @foreach($package->products as $product)
                                    <div class="product-item" data-product-id="{{ $product->ProductID }}">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <strong>{{ $product->ProductName }}</strong>
                                                <input type="hidden" name="products[]" value="{{ $product->ProductID }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label mb-0">Quantity:</label>
                                                <input type="number" class="form-control form-control-sm" 
                                                       name="product_quantities[{{ $product->ProductID }}]" 
                                                       value="{{ $product->pivot->quantity ?? 1 }}" 
                                                       min="1" required>
                                            </div>
                                            <div class="col-md-2 text-end">
                                                <span class="remove-btn remove-product">&times; Remove</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>

                        <!-- Investigations Section -->
                        <div class="section-header">
                            <i class="bx bx-test-tube"></i> Investigations
                        </div>
                        <div class="row">
                            <div class="col-md-10 mb-3">
                                <label for="investigation_select" class="form-label">Select Investigations</label>
                                <select class="form-select select2" id="investigation_select">
                                    <option value="">Select Investigation...</option>
                                    @foreach($investigations as $investigation)
                                        <option value="{{ $investigation->id }}" data-name="{{ $investigation->name }}">
                                            {{ $investigation->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="button" class="btn btn-primary w-100" id="add-investigation">Add Investigation</button>
                            </div>
                        </div>

                        <div id="selected-investigations" class="mb-3">
                            @if($package && $package->investigations)
                                @foreach($package->investigations as $investigation)
                                    <div class="investigation-item" data-investigation-id="{{ $investigation->id }}">
                                        <div class="row align-items-center">
                                            <div class="col-md-10">
                                                <strong>{{ $investigation->name }}</strong>
                                                <input type="hidden" name="investigations[]" value="{{ $investigation->id }}">
                                            </div>
                                            <div class="col-md-2 text-end">
                                                <span class="remove-btn remove-investigation">&times; Remove</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <button type="submit" class="btn btn-success" id="save-package">
                                    <i class="bx bx-save"></i> {{ $package ? 'Update Package' : 'Create Package' }}
                                </button>
                                <a href="{{ route('pos.packages') }}" class="btn btn-secondary">
                                    <i class="bx bx-x"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                placeholder: 'Select...',
                allowClear: true
            });

            // Add Product
            $('#add-product').on('click', function() {
                var productId = $('#product_select').val();
                var productName = $('#product_select option:selected').data('name');

                if (!productId) {
                    alert('Please select a product');
                    return;
                }

                // Check if already added
                if ($('.product-item[data-product-id="' + productId + '"]').length > 0) {
                    alert('Product already added');
                    return;
                }

                var html = `
                    <div class="product-item" data-product-id="${productId}">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <strong>${productName}</strong>
                                <input type="hidden" name="products[]" value="${productId}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label mb-0">Quantity:</label>
                                <input type="number" class="form-control form-control-sm" 
                                       name="product_quantities[${productId}]" 
                                       value="1" 
                                       min="1" required>
                            </div>
                            <div class="col-md-2 text-end">
                                <span class="remove-btn remove-product">&times; Remove</span>
                            </div>
                        </div>
                    </div>
                `;

                $('#selected-products').append(html);
                $('#product_select').val('').trigger('change');
            });

            // Add Investigation
            $('#add-investigation').on('click', function() {
                var investigationId = $('#investigation_select').val();
                var investigationName = $('#investigation_select option:selected').data('name');

                if (!investigationId) {
                    alert('Please select an investigation');
                    return;
                }

                // Check if already added
                if ($('.investigation-item[data-investigation-id="' + investigationId + '"]').length > 0) {
                    alert('Investigation already added');
                    return;
                }

                var html = `
                    <div class="investigation-item" data-investigation-id="${investigationId}">
                        <div class="row align-items-center">
                            <div class="col-md-10">
                                <strong>${investigationName}</strong>
                                <input type="hidden" name="investigations[]" value="${investigationId}">
                            </div>
                            <div class="col-md-2 text-end">
                                <span class="remove-btn remove-investigation">&times; Remove</span>
                            </div>
                        </div>
                    </div>
                `;

                $('#selected-investigations').append(html);
                $('#investigation_select').val('').trigger('change');
            });

            // Remove Product
            $(document).on('click', '.remove-product', function() {
                $(this).closest('.product-item').remove();
            });

            // Remove Investigation
            $(document).on('click', '.remove-investigation', function() {
                $(this).closest('.investigation-item').remove();
            });

            // Submit Form
            $('#package-form').on('submit', function(e) {
                e.preventDefault();

                var packageId = $('#package_id').val();
                var url = packageId ? "{{ url('update_package') }}/" + packageId : "{{ route('pos.store_package') }}";

                $.ajax({
                    type: 'POST',
                    url: url,
                    data: $(this).serialize(),
                    beforeSend: function() {
                        $('#save-package').prop('disabled', true).html('<i class="bx bx-loader bx-spin"></i> Saving...');
                    },
                    success: function(res) {
                        $('#save-package').prop('disabled', false).html('<i class="bx bx-save"></i> ' + (packageId ? 'Update Package' : 'Create Package'));
                        
                        if (res.status) {
                            alert(res.message);
                            window.location.href = "{{ route('pos.packages') }}";
                        } else {
                            alert(res.message);
                        }
                    },
                    error: function(xhr) {
                        $('#save-package').prop('disabled', false).html('<i class="bx bx-save"></i> ' + (packageId ? 'Update Package' : 'Create Package'));
                        
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            alert('Error: ' + xhr.responseJSON.message);
                        } else {
                            alert('Error saving package');
                        }
                    }
                });
            });
        });
    </script>
@endpush
