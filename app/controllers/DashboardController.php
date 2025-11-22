<?php
// FILE: /app/controllers/DashboardController.php

/**
 * DashboardController
 * Handles dashboard views for different user roles
 * Compatible with PHP 7.0+
 */
class DashboardController extends Controller {

    public function index() {
        $this->requireAuth();

        $tenantId = $this->getCurrentTenantId();
        $role = $this->currentUser['role'];

        if ($role === 'platform_admin') {
            $this->platformAdminDashboard();
        } else {
            $this->tenantDashboard($tenantId);
        }
    }

    /**
     * Platform admin dashboard
     */
    private function platformAdminDashboard() {
        $tenantModel = new Tenant();
        $contractModel = new Contract();
        $subscriptionModel = new TenantSubscription();

        // Get statistics
        $totalTenants = $tenantModel->count();
        $tenants = $tenantModel->getAllTenants(10, 0);

        $db = Database::getInstance();
        $stats = $db->query("SELECT
            (SELECT COUNT(*) FROM contracts) as total_contracts,
            (SELECT COUNT(*) FROM users WHERE role != 'platform_admin') as total_users,
            (SELECT COUNT(*) FROM tenant_subscriptions WHERE status = 'active') as active_subscriptions
        ")->fetch();

        $this->view->render('dashboard/platform_admin', array(
            'title' => 'Platform Dashboard',
            'currentUser' => $this->currentUser,
            'totalTenants' => $totalTenants,
            'totalContracts' => $stats['total_contracts'],
            'totalUsers' => $stats['total_users'],
            'activeSubscriptions' => $stats['active_subscriptions'],
            'tenants' => $tenants,
            'flash' => $this->getFlash()
        ));
    }

    /**
     * Tenant dashboard
     */
    private function tenantDashboard($tenantId) {
        $contractModel = new Contract();
        $approvalModel = new ContractApproval();

        $stats = $contractModel->getDashboardStats($tenantId);
        $expiringContracts = $contractModel->getExpiringContracts($tenantId, 30);

        $pendingApprovals = array();
        if ($this->hasRole(array('tenant_admin', 'legal_manager', 'approver'))) {
            $pendingApprovals = $approvalModel->getPendingApprovals($this->currentUser['id'], $tenantId);
        }

        $this->view->render('dashboard/tenant', array(
            'title' => 'Dashboard',
            'currentUser' => $this->currentUser,
            'currentTenant' => $this->currentTenant,
            'stats' => $stats,
            'expiringContracts' => $expiringContracts,
            'pendingApprovals' => $pendingApprovals,
            'flash' => $this->getFlash()
        ));
    }
}
