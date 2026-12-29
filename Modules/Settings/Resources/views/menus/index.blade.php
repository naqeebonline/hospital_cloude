@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@push('stylesheets')
    <style>
        #sortable-menus .menu-row {
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }
        #sortable-menus .menu-row.is-dragging {
            opacity: 0.45;
            background: #e8f0fe;
        }
        #sortable-menus .menu-row.is-saving {
            pointer-events: none;
        }
        .menu-drag-handle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            margin-right: 8px;
            border-radius: 5px;
            color: #64748b;
            background: #eef2f7;
            cursor: grab;
            user-select: none;
        }
        .menu-drag-handle:active {
            cursor: grabbing;
        }
        .menu-order-number {
            display: inline-block;
            min-width: 22px;
            font-weight: 600;
        }
    </style>
@endpush

@section('content')

    <div class="row">
        <div class="col-12">

            <!-- Traffic sources -->
            <div class="card">
                <div class="card-header header-elements-inline">
                    <h6 class="card-title">{{ $title }}</h6>
                    <div class="header-elements">
                        <div class="form-check form-check-right form-check-switchery form-check-switchery-sm">

                            {{--<label class="form-check-label">
                                Live update:
                                <input type="checkbox" class="form-input-switchery" checked data-fouc>
                            </label>--}}
                        </div>
                    </div>
                </div>

                <div class="card-body">

                    <div class="row">


                        <div class="col-12">
                            <div id="menu-order-message" class="alert d-none" role="alert"></div>

                            <div class="table-responsive" style="min-height: 200px">

                                <table class="table table-striped" >

                                    <thead>
                                    <tr>
                                        <th style="width: 100px">Order</th>
                                        <th>Title</th>
                                        <th>Parent</th>
                                        <th>App</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>

                                    <tbody id="sortable-menus">
                                    @foreach($menus as $item)
                                        <tr class="menu-row" data-menu-id="{{ $item->id }}">
                                            <td>
                                                <span class="menu-drag-handle"
                                                      draggable="true"
                                                      title="Drag to reorder"
                                                      aria-label="Drag {{ $item->title }} to reorder">
                                                    <i class="bx bx-grid-vertical"></i>
                                                </span>
                                                <span class="menu-order-number">{{ $loop->iteration }}</span>
                                            </td>
                                            <td><i class="{{ $item->icon }}"></i> <strong>{{ $item->title }}</strong></td>
                                            <td>{{ $item->parent->title ?? '' }}</td>
                                            <td>{{ $item->myApp->title }}</td>
                                            <td style="width: 180px">




                                                <a href="{{ route('settings.menus.edit', ['id' => \Illuminate\Support\Facades\Crypt::encrypt($item->id)]) }}" class="btn btn-warning btn-icon">
                                                    <i class="tf-icons bx bx-pencil"></i>
                                                </a>

                                                {!! Form::open(['method' => 'delete', 'route' => ['settings.menus.delete',\Illuminate\Support\Facades\Crypt::encrypt($item->id)], 'class' => 'dropdown-item delete', 'style' => 'display:inline; padding: 0px']) !!}
                                                {!! Form::button('<i class="bx bx-trash tf-icons"></i>', array('class'=>'btn btn-danger btn-icon ', 'type'=>'submit')) !!}
                                                {!! Form::close() !!}



                                            </td>
                                        </tr>
                                    @endforeach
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

@endsection

@push('scripts')
    <script>
        (function () {
            var tbody = document.getElementById('sortable-menus');
            if (!tbody) return;

            var draggedRow = null;
            var orderBeforeDrag = '';
            var message = document.getElementById('menu-order-message');

            function getMenuIds() {
                return Array.prototype.map.call(
                    tbody.querySelectorAll('.menu-row'),
                    function (row) {
                        return Number(row.getAttribute('data-menu-id'));
                    }
                );
            }

            function updateOrderNumbers() {
                Array.prototype.forEach.call(
                    tbody.querySelectorAll('.menu-row'),
                    function (row, index) {
                        row.querySelector('.menu-order-number').textContent = index + 1;
                    }
                );
            }

            function showMessage(text, type) {
                if (!message) return;
                message.textContent = text;
                message.className = 'alert alert-' + type;
                message.classList.remove('d-none');
            }

            function saveMenuOrder() {
                var rows = tbody.querySelectorAll('.menu-row');
                Array.prototype.forEach.call(rows, function (row) {
                    row.classList.add('is-saving');
                });
                showMessage('Saving menu order...', 'info');

                fetch("{{ route('settings.menus.update-order') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content')
                    },
                    body: JSON.stringify({menu_ids: getMenuIds()})
                })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            if (!response.ok) {
                                throw new Error(data.message || 'Unable to update menu order.');
                            }
                            return data;
                        });
                    })
                    .then(function (data) {
                        showMessage(data.message, 'success');
                    })
                    .catch(function (error) {
                        showMessage(error.message + ' Reloading the current order...', 'danger');
                        window.setTimeout(function () {
                            window.location.reload();
                        }, 1200);
                    })
                    .finally(function () {
                        Array.prototype.forEach.call(rows, function (row) {
                            row.classList.remove('is-saving');
                        });
                    });
            }

            tbody.addEventListener('dragstart', function (event) {
                var handle = event.target.closest('.menu-drag-handle');
                if (!handle) return;

                draggedRow = handle.closest('.menu-row');
                orderBeforeDrag = getMenuIds().join(',');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', draggedRow.getAttribute('data-menu-id'));

                window.setTimeout(function () {
                    draggedRow.classList.add('is-dragging');
                }, 0);
            });

            tbody.addEventListener('dragover', function (event) {
                if (!draggedRow) return;

                event.preventDefault();
                event.dataTransfer.dropEffect = 'move';

                var targetRow = event.target.closest('.menu-row');
                if (!targetRow || targetRow === draggedRow) return;

                var rectangle = targetRow.getBoundingClientRect();
                var insertAfter = event.clientY > rectangle.top + (rectangle.height / 2);
                tbody.insertBefore(draggedRow, insertAfter ? targetRow.nextSibling : targetRow);
                updateOrderNumbers();
            });

            tbody.addEventListener('drop', function (event) {
                if (!draggedRow) return;

                event.preventDefault();
                if (orderBeforeDrag !== getMenuIds().join(',')) {
                    saveMenuOrder();
                }
            });

            tbody.addEventListener('dragend', function () {
                if (draggedRow) {
                    draggedRow.classList.remove('is-dragging');
                }
                draggedRow = null;
                orderBeforeDrag = '';
            });
        })();
    </script>
@endpush
