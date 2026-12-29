<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GrnAudit;
use App\Models\InventoryAuditAlert;
use App\Models\Store;
use App\Services\InventoryAuditService;
use Illuminate\Http\Request;

/**
 * Separate controller for auditable inventory reports.
 * Does not change live stock / GRN RemainingQuantity logic.
 */
class InventoryAuditController extends Controller
{
    protected InventoryAuditService $service;

    public function __construct(InventoryAuditService $service)
    {
        $this->service = $service;
    }

    protected function assertAccess()
    {
        if (!auth()->check()) {
            abort(403);
        }

        $allowedSlugs = ['pharmacy.user', 'super.admin', 'district.super.admin'];
        $allowedNames = ['Pharmacy User', 'Super Admin', 'District Super Admin'];

        $slugOk = function_exists('userHasRoleSlug') && userHasRoleSlug($allowedSlugs);
        $name = auth()->user()->roles->pluck('name')->first();
        $nameOk = in_array($name, $allowedNames, true);

        if (!$slugOk && !$nameOk) {
            abort(403, 'Inventory audit reports are restricted to Pharmacy / Admin roles.');
        }
    }

    public function index()
    {
        $this->assertAccess();

        $data['tables_ready'] = $this->service->tablesReady();
        $data['audits'] = GrnAudit::where('status', 1)->orderByDesc('id')->limit(50)->get();
        $data['all_audits'] = GrnAudit::orderByDesc('id')->limit(50)->get();
        $data['open_alerts'] = $this->service->tablesReady()
            ? InventoryAuditAlert::where('is_acknowledged', 0)->count()
            : 0;
        $data['critical_alerts'] = $this->service->tablesReady()
            ? InventoryAuditAlert::where('is_acknowledged', 0)->where('severity', 'critical')->count()
            : 0;
        $data['stores'] = Store::orderBy('id')->get();

        return view('warehouse.inventory_audit.index', $data);
    }

    /**
     * Called after approve_close_audit (non-blocking for stock transaction).
     */
    public function captureApprovedAudit(int $auditId): array
    {
        return $this->service->captureApprovedAudit($auditId, auth()->id());
    }

    public function clearAuditCapture(int $auditId): void
    {
        $this->service->clearAuditCapture($auditId);
    }

    public function backfill(Request $request)
    {
        $this->assertAccess();
        $auditId = (int) $request->get('audit_id');
        if ($auditId <= 0) {
            return redirect()->back()->with('error', 'Select an approved audit.');
        }

        $result = $this->service->captureApprovedAudit($auditId, auth()->id());
        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function auditValuation(Request $request)
    {
        $this->assertAccess();
        $auditId = (int) $request->get('audit_id');
        // Always load all rows; deficiency filter is applied in the browser (no reload)
        $result = $this->service->buildAuditValuation($auditId, 'all');
        if (empty($result['ok'])) {
            return redirect()->route('inventory_audit.index')->with('error', $result['message'] ?? 'Failed');
        }

        $result['print'] = false;
        return view('warehouse.inventory_audit.audit_valuation', $result);
    }

    public function printAuditValuation(Request $request)
    {
        $this->assertAccess();
        $auditId = (int) $request->get('audit_id');
        $filter = (string) $request->get('deficiency', 'all');
        $result = $this->service->buildAuditValuation($auditId, $filter);
        if (empty($result['ok'])) {
            return redirect()->route('inventory_audit.index')->with('error', $result['message'] ?? 'Failed');
        }
        $result['print'] = true;
        return view('warehouse.inventory_audit.audit_valuation', $result);
    }

    public function auditToAudit(Request $request)
    {
        $this->assertAccess();
        $from = (int) $request->get('from_audit_id');
        $to = (int) $request->get('to_audit_id');
        $result = $this->service->buildAuditToAuditReport($from, $to);
        if (empty($result['ok'])) {
            return redirect()->route('inventory_audit.index')->with('error', $result['message'] ?? 'Failed');
        }
        $result['print'] = false;
        $result['only_gaps'] = (int) $request->get('only_gaps', 0) === 1;
        return view('warehouse.inventory_audit.audit_to_audit', $result);
    }

    public function printAuditToAudit(Request $request)
    {
        $this->assertAccess();
        $from = (int) $request->get('from_audit_id');
        $to = (int) $request->get('to_audit_id');
        $result = $this->service->buildAuditToAuditReport($from, $to);
        if (empty($result['ok'])) {
            return redirect()->route('inventory_audit.index')->with('error', $result['message'] ?? 'Failed');
        }
        $result['print'] = true;
        $result['only_gaps'] = (int) $request->get('only_gaps', 0) === 1;
        return view('warehouse.inventory_audit.audit_to_audit', $result);
    }

    public function liveValuation(Request $request)
    {
        $this->assertAccess();
        $storeId = $request->get('store_id');
        if ($storeId === '' || $storeId === null) {
            $storeId = session('store_id') ?: null;
        }
        $result = $this->service->buildCurrentLiveValuation($storeId);
        $result['print'] = false;
        $result['stores'] = Store::orderBy('id')->get();
        $result['selected_store_id'] = $storeId;
        return view('warehouse.inventory_audit.live_valuation', $result);
    }

    public function printLiveValuation(Request $request)
    {
        $this->assertAccess();
        $storeId = $request->get('store_id');
        if ($storeId === '' || $storeId === null) {
            $storeId = session('store_id') ?: null;
        }
        $result = $this->service->buildCurrentLiveValuation($storeId);
        $result['print'] = true;
        $result['selected_store_id'] = $storeId;
        return view('warehouse.inventory_audit.live_valuation', $result);
    }

    public function alerts(Request $request)
    {
        $this->assertAccess();
        if (!$this->service->tablesReady()) {
            return redirect()->route('inventory_audit.index')->with('error', 'Run inventory_audit_module.sql first.');
        }

        $q = InventoryAuditAlert::with(['product', 'audit'])
            ->orderByDesc('id');

        if ($request->get('open_only', 1) == 1) {
            $q->where('is_acknowledged', 0);
        }

        $data['alerts'] = $q->limit(500)->get();
        $data['open_only'] = (int) $request->get('open_only', 1);
        return view('warehouse.inventory_audit.alerts', $data);
    }

    public function acknowledgeAlert(Request $request, $id)
    {
        $this->assertAccess();
        $alert = InventoryAuditAlert::find($id);
        if (!$alert) {
            return redirect()->back()->with('error', 'Alert not found.');
        }
        $alert->update([
            'is_acknowledged' => 1,
            'acknowledged_by' => auth()->id(),
            'acknowledged_at' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->back()->with('success', 'Alert acknowledged.');
    }

    /**
     * Products not included in the selected audit.
     * Qty > 0 is the default view; zero-stock rows stay available in the filter.
     */
    public function missingProducts(Request $request)
    {
        $this->assertAccess();
        $auditId = (int) $request->get('audit_id');
        // Load every missing product; the page opens on qty > 0.
        $result = $this->service->buildMissingAuditProducts($auditId, 'all');
        if (empty($result['ok'])) {
            return redirect()->route('inventory_audit.index')->with('error', $result['message'] ?? 'Failed');
        }
        $result['print'] = false;
        return view('warehouse.inventory_audit.missing_products', $result);
    }

    public function printMissingProducts(Request $request)
    {
        $this->assertAccess();
        $auditId = (int) $request->get('audit_id');
        $qtyFilter = (string) $request->get('qty', 'all');
        $result = $this->service->buildMissingAuditProducts($auditId, $qtyFilter);
        if (empty($result['ok'])) {
            return redirect()->route('inventory_audit.index')->with('error', $result['message'] ?? 'Failed');
        }
        $result['print'] = true;
        return view('warehouse.inventory_audit.missing_products', $result);
    }
}
