{{-- Local replacements for common CDN libs (LAN / offline). Include only what a page needs. --}}
@php
    $hmisAssets = [
        'jquery' => asset('assets/vendor/libs/jquery/jquery.js'),
        'jquery_alt' => asset('assets/js/jquery-3.5.1.min.js'),
        'bootstrap_css' => asset('assets/css/bootstrap.min.css'),
        'fontawesome' => asset('assets/vendor/fonts/fontawesome.css'),
        'datatables_css' => asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css'),
        'datatables_js' => asset('assets/vendor/libs/datatables/jquery.dataTables.js'),
        'datatables_bs5' => asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js'),
        'datatables_responsive_css' => asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css'),
        'datatables_responsive_js' => asset('assets/vendor/libs/datatables-responsive/datatables.responsive.js'),
        'datatables_buttons_js' => asset('assets/vendor/libs/datatables-buttons/datatables-buttons.js'),
        'buttons_html5' => asset('assets/vendor/libs/datatables-buttons/buttons.html5.js'),
        'buttons_print' => asset('assets/vendor/libs/datatables-buttons/buttons.print.js'),
        'jszip' => asset('assets/vendor/libs/jszip/jszip.js'),
        'pdfmake' => asset('assets/vendor/libs/pdfmake/pdfmake.js'),
        'vfs_fonts' => asset('assets/vendors/js/tables/datatable/vfs_fonts.js'),
        'apexcharts' => asset('assets/vendor/libs/apex-charts/apexcharts.js'),
        'chartjs' => asset('assets/vendor/libs/chartjs/chart.umd.min.js'),
        'offline_fonts' => asset('assets/css/offline-fonts.css'),
    ];
@endphp
