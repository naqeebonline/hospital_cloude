@php
    if (isset($app_id)) {
        $current_app = cache()->remember('hmis_myapp_' . $app_id, now()->addHours(6), function () use ($app_id) {
            return \Modules\Settings\Entities\MyApp::find($app_id);
        });
    } else {
        $current_app = null;
    }

    if (!isset($user)) {
        $user = \Illuminate\Support\Facades\Auth::user();
    }
@endphp
<!DOCTYPE html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed" dir="ltr" data-theme="theme-default"
    data-hmis-theme="blue"
    data-assets-path="{{ asset('assets/') }}" data-template="vertical-menu-template-no-customizer">

<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>HMIS</title>

    <meta name="description" content="" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ vasset('assets/js/hmis-theme-switcher.js') }}"></script>
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/site-images/logo.png') }}" />

    <!-- Fonts (local / LAN — no Google Fonts) -->
    <link rel="stylesheet" href="{{ vasset('assets/css/offline-fonts.css') }}" />

    <!-- Icons -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/fontawesome.css') }}" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/rtl/core.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/rtl/theme-default.css') }}" />
    <link rel="stylesheet" href="{{ vasset('assets/css/demo.css') }}" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />

    <!-- Page CSS -->
    <link rel="stylesheet" href="{{ vasset('assets/css/my_custom.css') }}" />
    <link rel="stylesheet" href="{{ vasset('assets/css/hmis-theme.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/toastr/toastr.css') }}" />

    @stack('stylesheets')

    @if(request('desk'))
        <style>
            html.reception-desk-embed {
                overflow-x: hidden !important;
                overflow-y: hidden !important;
                height: 100% !important;
                max-width: 100% !important;
            }
            html.reception-desk-embed,
            html.reception-desk-embed body {
                background: #f5f5f9 !important;
            }
            html.reception-desk-embed body {
                overflow-x: hidden !important;
                overflow-y: auto !important;
                height: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
            }
            html.reception-desk-embed .layout-menu,
            html.reception-desk-embed #layout-menu,
            html.reception-desk-embed #layout-navbar,
            html.reception-desk-embed .layout-overlay,
            html.reception-desk-embed .layout-navbar,
            html.reception-desk-embed .content-footer,
            html.reception-desk-embed .footer,
            html.reception-desk-embed .drag-target {
                display: none !important;
            }
            html.reception-desk-embed.layout-menu-fixed .layout-page,
            html.reception-desk-embed.layout-navbar-fixed .layout-page,
            html.reception-desk-embed .layout-page,
            html.reception-desk-embed .content-wrapper,
            html.reception-desk-embed .container-xxl {
                padding: 0 !important;
                padding-left: 0 !important;
                padding-top: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
            }
            html.reception-desk-embed .container-p-y {
                padding: 0.45rem !important;
            }
            html.reception-desk-embed body {
                padding-top: 0 !important;
            }
            html.reception-desk-embed .layout-navbar-fixed .layout-wrapper:not(.layout-horizontal) .layout-page,
            html.reception-desk-embed.layout-navbar-fixed .layout-wrapper .layout-page {
                padding-top: 0 !important;
            }
            html.reception-desk-embed .content-wrapper::after {
                display: none !important;
            }
            html.reception-desk-embed .layout-wrapper,
            html.reception-desk-embed .layout-container {
                display: block !important;
                min-height: auto !important;
                width: 100% !important;
                overflow-x: hidden !important;
            }
            html.reception-desk-embed .layout-menu-fixed .layout-navbar-full .layout-page,
            html.reception-desk-embed .layout-menu-fixed .layout-navbar-full .content-wrapper {
                padding-top: 0 !important;
                padding-left: 0 !important;
            }
            html.reception-desk-embed .table-responsive {
                overflow-x: auto !important;
                max-width: 100% !important;
            }
            html.reception-desk-embed .card,
            html.reception-desk-embed .row {
                max-width: 100% !important;
            }
        </style>
        <script>
            document.documentElement.classList.add('reception-desk-embed');
        </script>
    @endif

    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>

    <!-- Helpers -->
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>

    <!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->
    <!--? Config:  Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file.  -->
    <script src="{{ asset('assets/js/config.js') }}"></script>
    <style>
        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 0 !important;
            width: 100vw;
            height: 100vh;
            background-color: var(--hmis-ink-soft, #0a3a4d);
        }
    </style>

    <script>

            function limitKeypress(event, value, maxLength) {
                if (value != undefined && value.toString().length >= maxLength) {
                    event.preventDefault();
                }
            }


        $(document).ready(function() {
            $(".select2").select2();

            /**
             * To use this function you need to assign class select2-customer to the <select> elemet
             * and also define the data-placeholder attribute
             */
            if ($('.select2-custom').html() != undefined && $('.select2-custom').length > 0) {
                $('.select2-custom').each(function(index, value) {
                    renderSelect2(value);
                })
            }


            /**
             * On multiple selection remove the ALL value
             **/
            $('.select2-custom').on('select2:select', function(e) {
                var data = e.params.data;
                var id = e.target.id
                $(this).select2('destroy');
                if (data.id == 'ALL') {
                    $('#' + id).val(null).trigger('change');
                    $('#' + id).val(data.id).trigger('change');
                } else {
                    arr = $('#' + id).val()
                    arr = $.grep(arr, function(n) {
                        return n != 'ALL';
                    });
                    $('#' + id).val(arr).trigger('change');
                }
                $(this).select2();
            });

            $(document).find('.radio-custom :checked').each(function(i, v) {
                $(v).parents('.radio-custom').addClass('active');
            })

            $(document).on('change', '[type="radio"]', function() {
                console.log($(this).parents('.radio-container').html())
                $(this).parents('.radio-container').find('.radio-custom').each(function(i, v) {
                    $(v).removeClass('active');
                })
                $(this).parents('.radio-custom').addClass('active');
            })


        })

        /**
         * Show Select option in Ajax Success;
         * param will require data in this format: <select></select>
         */
        function renderSelect2(selector) {
            placeholder = $(selector).data('placeholder');
            if (placeholder == undefined) {
                placeholder = "Select an option"
            }
            if ($(selector).attr('multiple') != undefined) {
                $(selector).select2({
                    placeholder,
                    allowHtml: true,
                    allowClear: true,
                })
            } else {
                $(selector).select2({
                    placeholder,
                    allowClear: true
                })
            }
        }

        /**
         * Reset select2 before AjaxRequest
         * in params pass identifier name like id => cc_user_id
         */
        function resetSelect2(id) {
            $("select#" + id).select2("destroy");
            $("select#" + id).css("max-height", "2.3rem");
            $("#" + id).html("<option>Loading...</option>");
        }

        $(document).ready(function() {
            $(".delete").click(function(e) {
                return confirm('Are you sure you want to delete?')
            })
        })

        $(document).ready(function() {
            $.each($(".req"), function(i, j) {
                var label = $(this).html();
                $(this).html(label + " <span class='starik' style='color:red;font-size:11px;'>*</span>");
            })

        });
    </script>

    <style>
        #loading-icon {
            background-color: rgba(255, 255, 255, 0.7);
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }

        #screen-blocker {
            cursor: wait;
        }
    </style>
</head>

<body>
<div id="show_notifications">

</div>
<div id="screen-blocker" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 9998;"></div>
<div id="loading-icon" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 9999;">
    <img src="{{ asset('assets/img/loader.gif') }}" alt="Loading...">
</div>

    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->


            <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
                <div class="app-brand demo">
                    <a href="{{ userHasRoleSlug(['pharmacy.user']) ? route('reports.short_expiry') : route('home') }}" class="app-brand-link">
                        <span class="app-brand-text demo menu-text fw-bold ms-2" style="color:white; text-decoration: underline; font-size: 16px;">
                            <!-- <img src="{{ asset('assets/site-images/logo.png') }}" width="150"> -->
                             AMC
                        </span>
                    </a>

                    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-none">
                        <i class="bx menu-toggle-icon d-none d-xl-block fs-4 align-middle"></i>
                        <i class="bx bx-x d-block d-xl-none bx-sm align-middle"></i>
                    </a>

                    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
              <i class="bx menu-toggle-icon d-none d-xl-block fs-4 align-middle"></i>
              <i class="bx bx-x d-block d-xl-none bx-sm align-middle"></i>
            </a>
                </div>

                <div class="menu-divider mt-0"></div>

                <div class="hmis-menu-search">
                    <i class="bx bx-search hmis-menu-search__icon" aria-hidden="true"></i>
                    <input
                        type="search"
                        id="hmis-menu-search-input"
                        class="hmis-menu-search__input"
                        placeholder="Search menu…"
                        autocomplete="off"
                        spellcheck="false"
                        aria-label="Search assigned menus"
                    />
                    <button type="button" class="hmis-menu-search__clear" id="hmis-menu-search-clear" title="Clear" aria-label="Clear search" hidden>
                        <i class="bx bx-x"></i>
                    </button>
                </div>
                <div class="hmis-menu-search-results" id="hmis-menu-search-results" hidden></div>

                <div class="menu-inner-shadow"></div>

                <ul class="menu-inner py-1" id="hmis-sidebar-menu">



                    @php
                        $assignedMenus = [];
                        $menu_r = ($current_app && $user)
                            ? getCachedAppMenus($user, $current_app->id)
                            : collect();
                    @endphp


                    <li class="menu-item" data-menu-searchable="1" data-menu-title="Dashboard">
                        <a href="{{ userHasRoleSlug(['pharmacy.user']) ? route('reports.short_expiry') : url($current_app->route ?? '/') }}" class="menu-link active">
                        <i class="menu-icon tf-icons bx bx-home-circle"></i>
                            <span data-i18n="Dashboards" style="color: #FFFFFF">Dashboard</span>
                        </a>
                    </li>





                    @foreach ($menu_r as $menu)
                        <li class="menu-item" id="men_item_{{ $menu->id }}" data-menu-group="1" data-menu-title="{{ $menu->title }}">
                            <a href="javascript:void(0);" class="menu-link menu-toggle">
                                <i class="menu-icon tf-icons {{ $menu->icon }}"></i>
                                <span style="">{{ $menu->title }}</span>
                            </a>
                            <ul class="menu-sub" data-submenu-title="{{ $menu->title }}">
                                @foreach ($menu->myPermissions as $mp)
                                    @foreach ($mp->routes as $mpr)
                                        @continue($mp->show_in_menu == 'no')

                                        @php
                                            $menuUrl = '';
                                            try {
                                                $menuUrl = route($mpr->route);
                                            } catch (\Throwable $e) {
                                                $menuUrl = '#';
                                            }
                                            $assignedMenus[] = [
                                                'title' => $mpr->title,
                                                'group' => $menu->title,
                                                'url' => $menuUrl,
                                                'route' => $mpr->route,
                                            ];
                                        @endphp
                                        <li class="menu-item @if (\Illuminate\Support\Facades\Route::currentRouteName() == $mpr->route) active @endif"
                                            data-menu-searchable="1"
                                            data-menu-title="{{ $mpr->title }}"
                                            data-menu-group-title="{{ $menu->title }}"
                                            data-menu-url="{{ $menuUrl }}">
                                            <a href="{{ $menuUrl }}" style="font-size: 15px !important; font-weight: bold" class="menu-link">
                                                {{ $mpr->title }}
                                            </a>
                                            @if (\Illuminate\Support\Facades\Route::currentRouteName() == $mpr->route)
                                                <script>
                                                    $(document).ready(function() {
                                                        $("#men_item_{{ $menu->id }}").addClass('open');

                                                    })
                                                </script>
                                            @endif
                                        </li>
                                    @endforeach
                                @endforeach
                            </ul>
                        </li>
                    @endforeach

                    <!-- Dashboards -->
                    {{-- <li class="menu-item">
                    <a href="javascript:void(0);" class="menu-link menu-toggle">
                        <i class="menu-icon tf-icons bx bx-home-circle"></i>
                        <div data-i18n="Dashboards">Dashboards</div>
                    </a>
                    <ul class="menu-sub">
                        <li class="menu-item">
                            <a href="index.html" class="menu-link">
                                <div data-i18n="Analytics">Analytics</div>
                            </a>
                        </li>
                        <li class="menu-item">
                            <a href="dashboards-ecommerce.html" class="menu-link">
                                <div data-i18n="eCommerce">eCommerce</div>
                            </a>
                        </li>
                    </ul>
                </li> --}}

                    <!-- Components -->
                    {{-- <li class="menu-header small text-uppercase"><span class="menu-header-text">Components</span></li> --}}

                </ul>
                <script type="application/json" id="hmis-assigned-menus-json">{!! json_encode($assignedMenus, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
            </aside>
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->

                <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme"
                        id="layout-navbar">
                    <div class="container-fluid">
                        <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
                            <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                                <i class="bx bx-menu bx-sm"></i>
                            </a>
                        </div>

                        <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
                            <!-- Search -->
                            {{--<div class="navbar-nav align-items-center">
                                <div class="nav-item navbar-search-wrapper mb-0">
                                    <a class="nav-item nav-link search-toggler px-0" href="javascript:void(0);">
                                        <i class="bx bx-search-alt bx-sm"></i>
                                        <span class="d-none d-md-inline-block ">Search (Ctrl+/)</span>
                                    </a>
                                </div>
                            </div>--}}


                            <!-- /Search -->

                            <ul class="navbar-nav flex-row align-items-center ms-auto">
                                <li class="nav-item d-flex align-items-center">
                                    <button type="button" class="hmis-settings-btn" data-bs-toggle="modal" data-bs-target="#hmisSettingsModal" title="Settings">
                                        <i class="bx bx-cog"></i>
                                        <span>Settings</span>
                                    </button>
                                </li>
                                <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-3 me-xl-2">
                                   {{-- <a class="nav-link dropdown-toggle hide-arrow" href="{{route('listEmergencyAlerts')}}">
                                        <i class="bx bx-bell bx-sm"></i>
                                        <span class="badge bg-danger rounded-pill badge-notifications" id="notification_count"></span>
                                    </a>--}}
                                    <select class="form-control form-control-sm" id="my_store_id">
                                        <option value="">Select Store...</option>
                                        @foreach(app('stores') as $key => $value)
                                            <option value="{{$value->id}}" {{(session('store_id') == $value->id) ? "selected" : ""}}>{{$value->store_name}}</option>
                                        @endforeach
                                    </select>
                                </li>


                                <!-- User -->


                                <li class="nav-item navbar-dropdown dropdown-user dropdown">
                                    <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);"
                                        data-bs-toggle="dropdown">
                                        <div class="avatar avatar-online">
                                            <i class="fa fa-user fa-2x"> </i>
                                        </div>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="javascript:;">
                                                <div class="d-flex">
                                                    <div class="flex-shrink-0 me-3">
                                                        <div class="avatar avatar-online">
                                                            <div class="avatar avatar-online">
                                                                <i class="fa fa-user fa-2x" style="color:#fff !important;"></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <span class="fw-semibold d-block lh-1">{{ auth()->user()->name }}</span>
                                                        <p style="font-size: 12px;margin-bottom: 0px;">Email: {{auth()->user()->email ?? ""}}</p>
                                                        <p style="font-size: 12px;margin-bottom: 0px;">District: {{auth()->user()->district->title ?? ""}}</p>
                                                        {{--                                                    <small>Admin</small> --}}
                                                    </div>
                                                </div>
                                            </a>
                                        </li>

                                        <li>
                                            <div class="dropdown-divider"></div>
                                        </li>
                                        {{--<li>
                                            <a class="dropdown-item"
                                                href="{{ route('settings.users-mgt.my-profile') }}">
                                                <i class="bx bx-user me-2"></i>
                                                <span class="align-middle">My Profile</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ route('settings.users-mgt.change-password') }}">
                                                <i class="bx bx-cog me-2"></i>
                                                <span class="align-middle">Change Password</span>
                                            </a>
                                        </li>--}}




                                        <li>



                                            <a class="dropdown-item" href="{{ route('logout') }}"
                                                onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                                <i class="bx bx-power-off me-2"></i>
                                                <span class="align-middle">{{ __('Logout') }}</span>
                                            </a>

                                            <form id="logout-form" action="{{ route('logout') }}" method="POST"
                                                class="d-none">
                                                @csrf
                                            </form>
                                        </li>
                                    </ul>
                                </li>
                                <!--/ User -->
                            </ul>

                        </div>

                        <!-- Search Small Screens -->
                        <div class="navbar-search-wrapper search-input-wrapper d-none">
                            <input type="text" class="form-control search-input container-fluid border-0"
                                placeholder="Search..." aria-label="Search..."  />
                            <i class="bx bx-x bx-sm search-toggler cursor-pointer" style="color:#fff;"></i>
                        </div>
                    </div>
                </nav>

                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Content -->

                    <div class="container-xxl flex-grow-1 container-p-y">

                        {{--<h5 class="py-3 breadcrumb-wrapper mb-4">
                            <span class="fw-light">
                                <a href="{{ route('app.landing-screen') }}" style="color:#fff !important;"><i class="bx bx-home mr2"></i> Home</a> /
                            </span>

                            @if (isset($current_app))
                                <span class=" fw-light">
                                    <a href="{{ url($current_app->route) }}"  style="color:#fff !important;">
                                        @if (!is_null($current_app->icon))
                                            <i class="bx {{ $current_app->icon }}"></i>
                                        @endif
                                        {{ $current_app->title ?? '' }}
                                    </a> /
                                </span>
                            @endif

                            @if (isset($back_route))
                                @if (isset($back_route[2]))
                                    <span class=" fw-light"  style="color:#fff !important;">
                                        <a href="{{ $back_route[0] }}">
                                            {{ $back_route[1] }}
                                        </a> /
                                    </span>
                                @else
                                    <span class="fw-light"  style="color:#fff !important;">
                                        <a href="{{ route($back_route[0]) }}">
                                            {{ $back_route[1] }}
                                        </a> /
                                    </span>
                                @endif

                            @endif

                            <span  style="color:#fff !important;">

                            {{ $title ?? '' }}
                            </span>

                        </h5>--}}



                        <div class="row">
                            <div class="col-12">
                                @if (\Illuminate\Support\Facades\Session::has('error'))
                                    <div class="alert alert-solid-danger alert-dismissible" role="alert">
                                        <h6 class="alert-heading mb-1"><i
                                                class="bx bx-xs bx-desktop align-top me-2"></i>Error!</h6>
                                        <span>{{ \Illuminate\Support\Facades\Session::get('error') }}</span>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                                            aria-label="Close"></button>
                                    </div>
                                @endif

                                @if (\Illuminate\Support\Facades\Session::has('success'))
                                    <div class="alert alert-solid-success alert-dismissible" role="alert">
                                        <h6 class="alert-heading mb-1"><i
                                                class="bx bx-xs bx-desktop align-top me-2"></i>Success!</h6>
                                        <span>{{ \Illuminate\Support\Facades\Session::get('success') }}</span>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"
                                            aria-label="Close"></button>
                                    </div>
                                @endif
                            </div>
                        </div>


                        @yield('content')
                        <?php
                        if( $app_id==15
                            && !(\Str::contains(request()->route()->getName(), '.create'))
                            && !(\Str::contains(request()->route()->getName(), '.edit'))
                            && !(\Str::contains(request()->route()->getName(), '.form'))
                            && !(\Str::contains(request()->route()->getName(), 'display'))
                            && !(\Str::contains(request()->route()->getName(), 'track'))
                        ) { ?>
                        <div class="footer-widget" style="z-index: 100; width:100%;padding-left:95%;">

                            <div class="demo-inline-spacing page-shortcut">
                                <div class="btn-group">
                                    <button type="button"
                                        class="btn btn-danger btn-icon rounded-pill btn-lg dropdown-toggle hide-arrow"
                                        data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bx bx-plus bx-vertical-rounded" style="font-size:100%"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" style="">
                                        @if(isset($assignedMenus, $assignedMenus['eo.rni.create']))
                                            <li><a class="dropdown-item" href="{{ route('eo.rni.create') }}">RNI</a></li>
                                        @endif
                                        @if(isset($assignedMenus, $assignedMenus['eo.e_letters.form']))
                                            <li><a class="dropdown-item" href="{{ route('eo.e_letters.form') }}">e-Letter</a></li>
                                        @endif
                                        @if(isset($assignedMenus, $assignedMenus['eo.noting.create']))
                                            <li><a class="dropdown-item" href="{{ route('eo.noting.create') }}">e-Noting</a></li>
                                        @endif
                                    </ul>
                                </div>
                            </div>


                        </div>
                        <?php } ?>

                    </div>

                    <!-- / Content -->

                    <!-- Footer -->
                    <footer class="content-footer footer bg-footer-theme bottom-border-line">

                    </footer>
                    <!-- / Footer -->

                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>

        <!-- Drag Target Area To SlideIn Menu On Small Screens -->
        <div class="drag-target"></div>
    </div>
    <!-- / Layout wrapper -->

    @php
        $canSyncLocal = in_array(getUserRole(), ['Super Admin', 'Finance', 'Receiption User'], true);
        $canRunBackup = in_array(getUserRole(), ['Super Admin', 'Finance'], true);
    @endphp

    <div class="modal fade hmis-settings-modal" id="hmisSettingsModal" tabindex="-1" aria-labelledby="hmisSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="hmisSettingsModalLabel">
                        <i class="bx bx-cog me-1"></i> Settings
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="hmis-settings-section">
                        <h6>Theme colors</h6>
                        <p>Pick a preset or choose any custom color. Saved on this device.</p>
                        <div class="hmis-theme-picker" role="group" aria-label="Color theme">
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="blue" title="Blue" aria-label="Blue theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="teal" title="Teal" aria-label="Teal theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="emerald" title="Emerald" aria-label="Emerald theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="indigo" title="Indigo" aria-label="Indigo theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="cyan" title="Cyan" aria-label="Cyan theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="olive" title="Olive" aria-label="Olive theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="orange" title="Orange" aria-label="Orange theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="rose" title="Rose" aria-label="Rose theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="crimson" title="Crimson" aria-label="Crimson theme"></button>
                            <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="slate" title="Slate" aria-label="Slate theme"></button>
                        </div>
                        <div class="hmis-custom-color-row">
                            <label for="hmisCustomColorPicker">Custom</label>
                            <input type="color" id="hmisCustomColorPicker" data-hmis-color-picker value="#1f5daa" title="Pick custom color" />
                            <input type="text" data-hmis-color-hex value="#1f5daa" maxlength="7" placeholder="#1f5daa" aria-label="Custom hex color" />
                        </div>
                    </div>

                    <div class="hmis-settings-section">
                        <h6>Data tools</h6>
                        <p>Sync local data with live server, or run a database backup.</p>
                        <div class="hmis-settings-actions">
                            @if($canSyncLocal)
                                <a class="btn btn-success" target="_blank" href="{{ route('pos.syncData') }}">
                                    <i class="bx bx-sync me-1"></i> Sync Local Data
                                </a>
                            @endif
                            @if($canRunBackup)
                                <button type="button" class="btn btn-primary" id="hmisRunBackupBtn">
                                    <i class="bx bx-data me-1"></i> Backup Database
                                </button>
                            @endif
                            @if(!$canSyncLocal && !$canRunBackup)
                                <span class="text-muted">No data tools available for your role.</span>
                            @endif
                        </div>
                        <div class="hmis-settings-status" id="hmisSettingsStatus" aria-live="polite"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS (lean — map/vue/i18n loaded only when needed) -->
    <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>

    <!-- Vendors JS -->
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>

    <!-- Main JS -->
    <script src="{{ vasset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/laravel-file-uploader.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/toastr/toastr.js') }}"></script>

    <script>
        (function () {
            var input = document.getElementById('hmis-menu-search-input');
            var clearBtn = document.getElementById('hmis-menu-search-clear');
            var results = document.getElementById('hmis-menu-search-results');
            var menuRoot = document.getElementById('hmis-sidebar-menu');
            if (!input || !menuRoot) return;

            var assigned = [];
            try {
                var jsonNode = document.getElementById('hmis-assigned-menus-json');
                if (jsonNode) {
                    assigned = JSON.parse(jsonNode.textContent || '[]') || [];
                }
            } catch (e) {
                assigned = [];
            }

            // Only menus already rendered for this role (DOM) — never invent others
            var leafItems = Array.prototype.slice.call(
                menuRoot.querySelectorAll('li.menu-item[data-menu-searchable="1"][data-menu-url]')
            );
            var groups = Array.prototype.slice.call(
                menuRoot.querySelectorAll('li.menu-item[data-menu-group="1"]')
            );
            var dashboard = menuRoot.querySelector('li.menu-item[data-menu-title="Dashboard"]');

            function normalize(text) {
                return String(text || '').toLowerCase().replace(/\s+/g, ' ').trim();
            }

            function resetMenu() {
                leafItems.forEach(function (li) {
                    li.classList.remove('is-menu-search-hidden', 'is-menu-search-match');
                });
                groups.forEach(function (g) {
                    g.classList.remove('is-menu-search-hidden', 'is-menu-search-match');
                });
                if (dashboard) {
                    dashboard.classList.remove('is-menu-search-hidden', 'is-menu-search-match');
                }
                if (results) {
                    results.hidden = true;
                    results.innerHTML = '';
                }
                if (clearBtn) clearBtn.hidden = true;
            }

            function renderResults(matches) {
                if (!results) return;
                if (!matches.length) {
                    results.hidden = false;
                    results.innerHTML = '<div class="hmis-menu-search-empty">No menu found</div>';
                    return;
                }
                results.hidden = false;
                results.innerHTML = matches.slice(0, 12).map(function (m) {
                    var title = String(m.title || '').replace(/</g, '&lt;');
                    var group = String(m.group || '').replace(/</g, '&lt;');
                    var url = String(m.url || '#').replace(/"/g, '&quot;');
                    return '<a class="hmis-menu-search-result" href="' + url + '">' +
                        '<span class="hmis-menu-search-result__title">' + title + '</span>' +
                        (group ? '<span class="hmis-menu-search-result__group">' + group + '</span>' : '') +
                        '</a>';
                }).join('');
            }

            function filterMenu(query) {
                var q = normalize(query);
                if (!q) {
                    resetMenu();
                    return;
                }

                if (clearBtn) clearBtn.hidden = false;

                var matches = [];
                var matchedGroupIds = {};

                if (dashboard) {
                    var dashTitle = normalize(dashboard.getAttribute('data-menu-title'));
                    var dashMatch = dashTitle.indexOf(q) !== -1;
                    dashboard.classList.toggle('is-menu-search-hidden', !dashMatch);
                    dashboard.classList.toggle('is-menu-search-match', dashMatch);
                    if (dashMatch) {
                        var dashLink = dashboard.querySelector('a.menu-link');
                        matches.push({
                            title: 'Dashboard',
                            group: '',
                            url: dashLink ? dashLink.getAttribute('href') : '#'
                        });
                    }
                }

                leafItems.forEach(function (li) {
                    var title = normalize(li.getAttribute('data-menu-title'));
                    var groupTitle = normalize(li.getAttribute('data-menu-group-title'));
                    var hit = title.indexOf(q) !== -1 || groupTitle.indexOf(q) !== -1;
                    li.classList.toggle('is-menu-search-hidden', !hit);
                    li.classList.toggle('is-menu-search-match', hit);
                    if (hit) {
                        var parent = li.closest('li.menu-item[data-menu-group="1"]');
                        if (parent) {
                            matchedGroupIds[parent.id || parent.getAttribute('data-menu-title')] = parent;
                            parent.classList.add('open');
                        }
                        matches.push({
                            title: li.getAttribute('data-menu-title') || '',
                            group: li.getAttribute('data-menu-group-title') || '',
                            url: li.getAttribute('data-menu-url') || '#'
                        });
                    }
                });

                groups.forEach(function (g) {
                    var groupHit = normalize(g.getAttribute('data-menu-title')).indexOf(q) !== -1;
                    var hasVisibleChild = g.querySelector('li.menu-item[data-menu-searchable="1"]:not(.is-menu-search-hidden)');
                    var show = !!(groupHit || hasVisibleChild);
                    g.classList.toggle('is-menu-search-hidden', !show);
                    g.classList.toggle('is-menu-search-match', groupHit);
                    if (show) {
                        g.classList.add('open');
                    }
                });

                // Prefer assigned JSON order when available, but only URLs already in DOM
                if (assigned.length) {
                    var allowed = {};
                    leafItems.forEach(function (li) {
                        allowed[li.getAttribute('data-menu-url')] = true;
                    });
                    matches = assigned.filter(function (item) {
                        if (!item || !item.url || !allowed[item.url]) return false;
                        var t = normalize(item.title);
                        var g = normalize(item.group);
                        return t.indexOf(q) !== -1 || g.indexOf(q) !== -1;
                    }).map(function (item) {
                        return { title: item.title, group: item.group, url: item.url };
                    });
                    if (dashboard && !dashboard.classList.contains('is-menu-search-hidden')) {
                        var dLink = dashboard.querySelector('a.menu-link');
                        matches.unshift({
                            title: 'Dashboard',
                            group: '',
                            url: dLink ? dLink.getAttribute('href') : '#'
                        });
                    }
                }

                renderResults(matches);
            }

            var timer = null;
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    filterMenu(input.value);
                }, 120);
            });

            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    input.value = '';
                    resetMenu();
                    input.blur();
                }
                if (e.key === 'Enter') {
                    var first = results && results.querySelector('.hmis-menu-search-result');
                    if (first) {
                        e.preventDefault();
                        window.location.href = first.getAttribute('href');
                    }
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    input.value = '';
                    resetMenu();
                    input.focus();
                });
            }
        })();
    </script>

    <script>
        (function () {
            var btn = document.getElementById('hmisRunBackupBtn');
            var statusEl = document.getElementById('hmisSettingsStatus');
            if (!btn) return;

            btn.addEventListener('click', function () {
                if (!window.confirm('Run a database backup now?')) {
                    return;
                }
                btn.disabled = true;
                if (statusEl) {
                    statusEl.style.color = '#5b6f86';
                    statusEl.textContent = 'Running backup…';
                }

                fetch(@json(route('settings.run-backup')), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    credentials: 'same-origin',
                    body: '{}'
                })
                    .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
                    .then(function (result) {
                        var msg = (result.data && result.data.message) ? result.data.message : (result.ok ? 'Backup done.' : 'Backup failed.');
                        if (statusEl) {
                            statusEl.style.color = result.ok ? '#0f7a5c' : '#b42318';
                            statusEl.textContent = msg;
                        }
                        if (window.toastr) {
                            result.ok ? toastr.success(msg) : toastr.error(msg);
                        }
                    })
                    .catch(function () {
                        var msg = 'Backup request failed. Check network/server.';
                        if (statusEl) {
                            statusEl.style.color = '#b42318';
                            statusEl.textContent = msg;
                        }
                        if (window.toastr) toastr.error(msg);
                    })
                    .finally(function () {
                        btn.disabled = false;
                    });
            });
        })();
    </script>

    <script>
        base_url = "<?php echo asset(''); ?>";

        /*var firebaseConfig = {
            apiKey: "AIzaSyDdbJCRRLnBqQMvddmuR-A9h_pW7mn0X_E",
            authDomain: "metal-bus-301614.firebaseapp.com",
            projectId: "metal-bus-301614",
            storageBucket: "metal-bus-301614.appspot.com",
            messagingSenderId: "359801234829",
            appId: "1:359801234829:web:264dca09704623a19349c4",
            measurementId: "G-BTYERB0HWL"
        };
        firebase.initializeApp(firebaseConfig);
        const messaging = firebase.messaging();
        messaging.onMessage((payload) => {
            console.log(payload);
            var audio = new Audio(base_url+'notification.mp3');
            audio.play();
              $("#show_notifications").html(`
              <div class="bs-toast toast toast-ex animate__animated my-2 animate__tada fade show" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="2000">
                <div class="toast-header bg-primary">
                  <img src="../../assets/img/avatars/1.png" class="d-block w-px-20 h-auto rounded me-2" alt="">
                  <div class="me-auto fw-semibold">${payload.notification.title}</div>
                  <small>11 mins ago</small>
                  <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
                ${payload.notification.body}


                </div>

              </div>
        `);

        });*/

        $(document).ajaxStart(function() {
            $('#screen-blocker').show();
           $('#loading-icon').show();
        });


        $(document).ajaxStop(function() {
            $('#screen-blocker').hide();
            $('#loading-icon').hide();
        });

        $.ajaxSetup({
            beforeSend: function(xhr, settings) {
                var method = (settings.type || 'GET').toUpperCase();
                if (method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS') {
                    xhr.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));
                }
            }
        });

        //notification_count
        function update(){
            /*$.ajax({

                method: 'GET',
                success: function (response) {
                    $("#notification_count").text(response.total);

                }
            });*/
        }
        setInterval(update, 30000);
        update();

        $("body").on("change","#store_id",function () {
            var store_id = $(this).val();
            var url =  "{{route('pos.set_user_store_id')}}/"+store_id;
            window.location = url;
        });
        $("body").on("change","#my_store_id",function () {
            var store_id = $(this).val();
            var url =  "{{route('pos.set_user_store_id')}}/"+store_id;
            window.location = url;
        });


    </script>

    @if(request('desk'))
    <script>
        (function () {
            function withDeskParam(url) {
                if (!url || url.indexOf('javascript:') === 0 || url.charAt(0) === '#') {
                    return url;
                }
                try {
                    var parsed = new URL(url, window.location.origin);
                    if (parsed.origin !== window.location.origin) {
                        return url;
                    }
                    if (!parsed.searchParams.has('desk')) {
                        parsed.searchParams.set('desk', '1');
                    }
                    return parsed.pathname + parsed.search + parsed.hash;
                } catch (e) {
                    return url;
                }
            }

            function withoutDeskParam(url) {
                try {
                    var parsed = new URL(url, window.location.origin);
                    parsed.searchParams.delete('desk');
                    return parsed.pathname + parsed.search + parsed.hash;
                } catch (e) {
                    return url;
                }
            }

            function isPrintUrl(url) {
                if (!url) return false;
                var value = String(url).toLowerCase();
                return value.indexOf('print_') !== -1
                    || value.indexOf('/print') !== -1
                    || value.indexOf('print-') !== -1
                    || value.indexOf('printpatient') !== -1
                    || value.indexOf('birth_certificate') !== -1;
            }

            function isPrintTrigger(el) {
                if (!el) return false;
                if (el.classList && (
                    el.classList.contains('print_summary')
                    || el.classList.contains('print_medicine_report')
                    || el.classList.contains('print_all_details')
                    || el.classList.contains('print_inv_record')
                    || el.classList.contains('bx-printer')
                )) {
                    return true;
                }
                if (el.querySelector && el.querySelector('.bx-printer, .tf-icons.bx-printer, i.bx.bx-printer')) {
                    return true;
                }
                var href = el.getAttribute && el.getAttribute('href');
                return isPrintUrl(href);
            }

            function windowFeatures() {
                var left = Math.max(0, ((window.screen && window.screen.availWidth ? window.screen.availWidth : 1200) - 1100) / 2);
                var top = Math.max(0, ((window.screen && window.screen.availHeight ? window.screen.availHeight : 900) - 820) / 2);
                return [
                    'width=1100',
                    'height=820',
                    'left=' + left,
                    'top=' + top,
                    'menubar=no',
                    'toolbar=no',
                    'location=no',
                    'status=no',
                    'scrollbars=yes',
                    'resizable=yes'
                ].join(',');
            }

            var nativeOpen = window.open.bind(window);
            var lastOpen = { url: '', at: 0 };

            function shouldDedupe(url) {
                var now = Date.now();
                if (lastOpen.url === url && (now - lastOpen.at) < 600) {
                    return true;
                }
                lastOpen.url = url;
                lastOpen.at = now;
                return false;
            }

            function closePopupWindow(popup) {
                try {
                    if (popup && !popup.closed) {
                        popup.close();
                    }
                } catch (e) {}
            }

            function watchPrintPopup(popup) {
                if (!popup) return;

                var finished = false;
                function finishPrint() {
                    if (finished) return;
                    finished = true;
                    setTimeout(function () {
                        closePopupWindow(popup);
                    }, 250);
                }

                var tries = 0;
                var timer = setInterval(function () {
                    tries++;
                    try {
                        if (!popup || popup.closed) {
                            clearInterval(timer);
                            return;
                        }
                        if (popup.document && popup.document.readyState === 'complete') {
                            clearInterval(timer);
                            popup.focus();

                            try {
                                popup.addEventListener('afterprint', finishPrint);
                                popup.onafterprint = finishPrint;
                            } catch (e) {}

                            window.addEventListener('focus', function onFocusBack() {
                                setTimeout(finishPrint, 400);
                                window.removeEventListener('focus', onFocusBack);
                            });

                            setTimeout(finishPrint, 120000);
                        }
                    } catch (e) {
                        if (tries > 50) {
                            clearInterval(timer);
                        }
                    }
                    if (tries > 50) {
                        clearInterval(timer);
                    }
                }, 200);
            }

            function openPrintPopup(url) {
                if (!url || shouldDedupe(url)) return null;

                url = withoutDeskParam(url);
                var popup = nativeOpen(url, 'receptionPrintPopup', windowFeatures());
                if (!popup) {
                    alert('Please allow popups to print.');
                    return null;
                }

                watchPrintPopup(popup);
                return popup;
            }

            function openViewPopup(url) {
                if (!url || shouldDedupe(url)) return null;

                try {
                    var parsed = new URL(url, window.location.origin);
                    if (parsed.origin === window.location.origin) {
                        parsed.searchParams.set('desk', '1');
                        url = parsed.pathname + parsed.search + parsed.hash;
                    }
                } catch (e) {}

                var popup = nativeOpen(url, 'receptionDeskViewPopup', windowFeatures());
                if (!popup) {
                    alert('Please allow popups to continue.');
                }
                return popup;
            }

            window.open = function (url, name, specs) {
                if (!url) {
                    return nativeOpen(url, name, specs);
                }
                if (isPrintUrl(url)) {
                    return openPrintPopup(url);
                }
                if (specs || (name && name !== '_blank')) {
                    return nativeOpen(url, name, specs);
                }
                return openViewPopup(url) || nativeOpen(url, name, specs);
            };

            document.addEventListener('click', function (e) {
                var link = e.target.closest('a[href], .print_summary, .print_medicine_report, .print_all_details, button, .btn');
                if (!link) return;

                if (isPrintTrigger(link) || (link.closest && link.closest('a') && isPrintTrigger(link.closest('a')))) {
                    var printLink = link.tagName === 'A' ? link : (link.closest('a') || link);
                    var href = printLink.getAttribute && printLink.getAttribute('href');
                    if (href && href.indexOf('javascript:') !== 0 && href.charAt(0) !== '#') {
                        e.preventDefault();
                        e.stopPropagation();
                        openPrintPopup(href);
                        return;
                    }
                }

                if (link.tagName !== 'A') return;
                var hrefNav = link.getAttribute('href');
                if (!hrefNav || hrefNav.indexOf('javascript:') === 0 || hrefNav.charAt(0) === '#') return;

                if (isPrintUrl(hrefNav)) {
                    e.preventDefault();
                    e.stopPropagation();
                    openPrintPopup(hrefNav);
                    return;
                }

                if (link.target === '_blank') {
                    try {
                        var parsed = new URL(hrefNav, window.location.origin);
                        if (parsed.origin === window.location.origin) {
                            e.preventDefault();
                            e.stopPropagation();
                            openViewPopup(hrefNav);
                            return;
                        }
                    } catch (err) {}
                }

                var next = withDeskParam(hrefNav);
                if (next !== hrefNav) {
                    e.preventDefault();
                    window.location.href = next;
                }
            }, true);

            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form || !form.action) return;
                if (isPrintUrl(form.action)) return;
                form.action = withDeskParam(form.action);
                if (!form.querySelector('input[name="desk"]')) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'desk';
                    input.value = '1';
                    form.appendChild(input);
                }
            }, true);
        })();
    </script>
    @endif

    @stack('scripts')

    <!-- Page JS -->
</body>

</html>
