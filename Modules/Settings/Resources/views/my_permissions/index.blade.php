@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@push('stylesheets')
    <style>
        #sortable-permissions .permission-row {
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }
        #sortable-permissions .permission-row.is-dragging {
            opacity: 0.45;
            background: #e8f0fe;
        }
        #sortable-permissions .permission-row.is-saving {
            pointer-events: none;
        }
        .permission-drag-handle {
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
        .permission-drag-handle.is-disabled {
            opacity: 0.45;
            cursor: not-allowed;
            background: #f1f5f9;
        }
        .permission-drag-handle:active:not(.is-disabled) {
            cursor: grabbing;
        }
        .permission-order-number {
            display: inline-block;
            min-width: 22px;
            font-weight: 600;
        }
    </style>
@endpush

@section('content')

    <div class="row">
        <div class="col-12">

            <div class="card">
                <div class="card-header header-elements-inline">
                    <h6 class="card-title">{{ $title }}</h6>
                </div>

                <div class="card-body">

                    <form method="get" action="{{ route('settings.my-permissions.list') }}" class="row g-2 align-items-end mb-3">
                        <div class="col-md-5">
                            <label for="menu_id" class="form-label mb-1">Filter by Menu</label>
                            <select name="menu_id" id="menu_id" class="form-select" onchange="this.form.submit()">
                                <option value="">Select Menu to Sort Permissions</option>
                                @foreach($menus as $menuOptionId => $menuTitle)
                                    <option value="{{ $menuOptionId }}" {{ (int) ($selected_menu_id ?? 0) === (int) $menuOptionId ? 'selected' : '' }}>
                                        {{ $menuTitle }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if(!empty($selected_menu_id))
                            <div class="col-md-3">
                                <a href="{{ route('settings.my-permissions.list') }}" class="btn btn-outline-secondary">Clear Filter</a>
                            </div>
                        @endif
                    </form>

                    @if(empty($can_sort))
                        <div class="alert alert-warning" role="alert">
                            All permissions are shown. Select a menu to enable drag-and-drop sorting for that menu's permissions.
                        </div>
                    @else
                        <div id="permission-order-message" class="alert alert-info" role="alert">
                            Drag permissions to reorder. Order is saved to <strong>permission_order</strong> for this menu.
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-12">
                            <div class="table-responsive" style="min-height: 200px">
                                <table class="table table-striped">
                                    <thead>
                                    <tr>
                                        <th style="width: 110px">Order</th>
                                        <th>Title</th>
                                        <th>Slug</th>
                                        <th>Model</th>
                                        <th>App</th>
                                        <th>Menu</th>
                                        <th>Menu Status</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>

                                    <tbody id="sortable-permissions"
                                           data-can-sort="{{ !empty($can_sort) ? '1' : '0' }}"
                                           data-menu-id="{{ (int) ($selected_menu_id ?? 0) }}">
                                    @forelse($items as $item)
                                        <tr class="permission-row" data-permission-id="{{ $item->id }}">
                                            <td>
                                                @if(!empty($can_sort))
                                                    <span class="permission-drag-handle"
                                                          draggable="true"
                                                          title="Drag to reorder"
                                                          aria-label="Drag {{ $item->name }} to reorder">
                                                        <i class="bx bx-grid-vertical"></i>
                                                    </span>
                                                @else
                                                    <span class="permission-drag-handle is-disabled"
                                                          title="Select a menu to enable sorting">
                                                        <i class="bx bx-grid-vertical"></i>
                                                    </span>
                                                @endif
                                                <span class="permission-order-number">
                                                    {{ $item->permission_order ?: $loop->iteration }}
                                                </span>
                                            </td>
                                            <td><strong>{{ $item->name }}</strong></td>
                                            <td>{{ $item->slug }}</td>
                                            <td>{{ $item->model }}</td>
                                            <td>{{ $item->myApp->title ?? '' }}</td>
                                            <td>{{ $item->menu->title ?? '' }}</td>
                                            <td>
                                                @if($item->show_in_menu == "yes")
                                                    <span class="badge badge-success">Yes</span>
                                                @else
                                                    <span class="badge badge-warning">No</span>
                                                @endif
                                            </td>
                                            <td style="width: 180px !important; padding: 0px">
                                                <a href="{{ route('settings.my-permissions.edit', ['id' => \Illuminate\Support\Facades\Crypt::encrypt($item->id)]) }}" class="btn btn-warning btn-icon">
                                                    <i class="tf-icons bx bx-pencil"></i>
                                                </a>

                                                {!! Form::open(['method' => 'delete', 'route' => ['settings.my-permissions.delete',\Illuminate\Support\Facades\Crypt::encrypt($item->id)], 'class' => 'dropdown-item delete', 'style' => 'display:inline; padding: 0px']) !!}
                                                {!! Form::button('<i class="bx bx-trash tf-icons"></i>', array('class'=>'btn btn-danger btn-icon ', 'type'=>'submit')) !!}
                                                {!! Form::close() !!}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">
                                                @if(!empty($can_sort))
                                                    No permissions found for the selected menu.
                                                @else
                                                    No permissions found.
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

@endsection

@push('scripts')
    <script>
        (function () {
            var tbody = document.getElementById('sortable-permissions');
            if (!tbody || tbody.getAttribute('data-can-sort') !== '1') {
                return;
            }

            var menuId = Number(tbody.getAttribute('data-menu-id') || 0);
            if (!menuId) {
                return;
            }

            var draggedRow = null;
            var orderBeforeDrag = '';
            var message = document.getElementById('permission-order-message');

            function getPermissionIds() {
                return Array.prototype.map.call(
                    tbody.querySelectorAll('.permission-row'),
                    function (row) {
                        return Number(row.getAttribute('data-permission-id'));
                    }
                );
            }

            function updateOrderNumbers() {
                Array.prototype.forEach.call(
                    tbody.querySelectorAll('.permission-row'),
                    function (row, index) {
                        row.querySelector('.permission-order-number').textContent = index + 1;
                    }
                );
            }

            function showMessage(text, type) {
                if (!message) {
                    return;
                }
                message.textContent = text;
                message.className = 'alert alert-' + type;
            }

            function savePermissionOrder() {
                var rows = tbody.querySelectorAll('.permission-row');
                Array.prototype.forEach.call(rows, function (row) {
                    row.classList.add('is-saving');
                });
                showMessage('Saving permission order...', 'info');

                fetch("{{ route('settings.my-permissions.update-order') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        menu_id: menuId,
                        permission_ids: getPermissionIds()
                    })
                })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            if (!response.ok) {
                                throw new Error(data.message || 'Unable to update permission order.');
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
                var handle = event.target.closest('.permission-drag-handle');
                if (!handle || handle.classList.contains('is-disabled')) {
                    event.preventDefault();
                    return;
                }

                draggedRow = handle.closest('.permission-row');
                orderBeforeDrag = getPermissionIds().join(',');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', draggedRow.getAttribute('data-permission-id'));

                window.setTimeout(function () {
                    draggedRow.classList.add('is-dragging');
                }, 0);
            });

            tbody.addEventListener('dragover', function (event) {
                if (!draggedRow) {
                    return;
                }

                event.preventDefault();
                event.dataTransfer.dropEffect = 'move';

                var targetRow = event.target.closest('.permission-row');
                if (!targetRow || targetRow === draggedRow) {
                    return;
                }

                var rectangle = targetRow.getBoundingClientRect();
                var insertAfter = event.clientY > rectangle.top + (rectangle.height / 2);
                tbody.insertBefore(draggedRow, insertAfter ? targetRow.nextSibling : targetRow);
                updateOrderNumbers();
            });

            tbody.addEventListener('drop', function (event) {
                if (!draggedRow) {
                    return;
                }

                event.preventDefault();
                if (orderBeforeDrag !== getPermissionIds().join(',')) {
                    savePermissionOrder();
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
