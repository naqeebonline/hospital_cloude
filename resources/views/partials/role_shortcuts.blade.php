@php
    $roleSlug = getUserRoleSlug();
    $shortcuts = [];

    if (userHasRoleSlug(['pharmacy.user'])) {
        $shortcuts[] = [
            'label' => 'Retail Sale',
            'url' => route('pos.retail_pharmacy_sale'),
            'icon' => 'bx-cart',
            'variant' => 'success',
        ];
        $shortcuts[] = [
            'label' => 'In Patient Pharmacy Sale',
            'url' => route('pos.in_patient_pharmacy_sale'),
            'icon' => 'bx-plus-medical',
            'variant' => 'info',
        ];
        $shortcuts[] = [
            'label' => 'Inventory Audit Reports',
            'url' => route('inventory_audit.index'),
            'icon' => 'bx-shield-quarter',
            'variant' => 'dark',
        ];
    }

    if (userHasRoleSlug(['labourtary', 'laboratory'])) {
        $shortcuts[] = [
            'label' => 'Laboratory Result',
            'url' => route('post.investigation_result'),
            'icon' => 'bx-test-tube',
            'variant' => 'warning',
        ];
    }
@endphp

@if(count($shortcuts))
    <div class="role-shortcuts mb-4">
        <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
            <div class="card-body py-3 px-3 px-md-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <div class="text-uppercase small fw-bold text-muted mb-1" style="letter-spacing:.08em;">Quick Access</div>
                        <p class="text-muted mb-0 small">Jump directly to your assigned workspace.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($shortcuts as $shortcut)
                            <a href="{{ $shortcut['url'] }}"
                               class="btn btn-{{ $shortcut['variant'] }} d-inline-flex align-items-center gap-2 px-3">
                                <i class="bx {{ $shortcut['icon'] }}"></i>
                                <span>{{ $shortcut['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
