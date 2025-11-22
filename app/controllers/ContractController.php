<?php
// FILE: /app/controllers/ContractController.php

/**
 * ContractController
 * Manages contract CRUD operations
 * Compatible with PHP 7.0+
 */
class ContractController extends Controller {

    /**
     * List contracts
     */
    public function index() {
        $this->requireAuth();
        $tenantId = $this->getCurrentTenantId();

        $page = max(1, intval($this->get('page', 1)));
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $filters = array(
            'search' => $this->get('search', ''),
            'status' => $this->get('status', ''),
            'contract_type' => $this->get('contract_type', ''),
            'owner_user_id' => $this->get('owner_user_id', '')
        );

        $contractModel = new Contract();
        $contracts = $contractModel->getContractsByTenant($tenantId, $limit, $offset, $filters);
        $totalContracts = $contractModel->countByTenant($tenantId, $filters);
        $totalPages = ceil($totalContracts / $limit);

        $this->view->render('contracts/index', array(
            'title' => 'Contracts',
            'currentUser' => $this->currentUser,
            'currentTenant' => $this->currentTenant,
            'contracts' => $contracts,
            'filters' => $filters,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalContracts' => $totalContracts,
            'flash' => $this->getFlash()
        ));
    }

    /**
     * View contract details
     */
    public function view($id) {
        $this->requireAuth();
        $tenantId = $this->getCurrentTenantId();

        $contractModel = new Contract();
        $contract = $contractModel->getContractWithDetails($id, $tenantId);

        if (!$contract) {
            $this->setFlash('error', 'Contract not found');
            $this->redirect('/contracts');
            return;
        }

        $documentModel = new ContractDocument();
        $documents = $documentModel->getDocumentsByContract($id);

        $approvalModel = new ContractApproval();
        $approvals = $approvalModel->getApprovalsByContract($id);

        $signatureModel = new ContractSignature();
        $signatures = $signatureModel->getSignaturesByContract($id);

        // Get contract parties
        $db = Database::getInstance();
        $parties = $db->prepare("SELECT cp.*, p.name, p.type
                                  FROM contract_parties cp
                                  JOIN parties p ON cp.party_id = p.id
                                  WHERE cp.contract_id = ?");
        $parties->execute(array($id));
        $contractParties = $parties->fetchAll();

        // Log view activity
        AuditLog::logContractActivity($id, 'contract_viewed', 'Contract viewed', $this->currentUser['id'], $tenantId);

        $this->view->render('contracts/view', array(
            'title' => 'View Contract: ' . $contract['contract_number'],
            'currentUser' => $this->currentUser,
            'currentTenant' => $this->currentTenant,
            'contract' => $contract,
            'documents' => $documents,
            'approvals' => $approvals,
            'signatures' => $signatures,
            'contractParties' => $contractParties,
            'flash' => $this->getFlash()
        ));
    }

    /**
     * Show create form
     */
    public function create() {
        $this->requireRole(array('tenant_admin', 'legal_manager', 'contract_owner'));
        $tenantId = $this->getCurrentTenantId();

        // Check contract limit
        $subscriptionModel = new TenantSubscription();
        $contractModel = new Contract();
        $currentCount = $contractModel->count($tenantId);
        $limitCheck = $subscriptionModel->checkLimit($tenantId, 'contracts', $currentCount);

        if (!$limitCheck['allowed']) {
            $this->setFlash('error', $limitCheck['message']);
            $this->redirect('/contracts');
            return;
        }

        $partyModel = new Party();
        $parties = $partyModel->getActiveParties($tenantId);

        $templateModel = new ContractTemplate();
        $templates = $templateModel->getTemplatesByTenant($tenantId, true);

        $userModel = new User();
        $owners = $userModel->getContractOwners($tenantId);

        $this->view->render('contracts/create', array(
            'title' => 'Create Contract',
            'currentUser' => $this->currentUser,
            'currentTenant' => $this->currentTenant,
            'parties' => $parties,
            'templates' => $templates,
            'owners' => $owners,
            'csrf_token' => $this->generateCsrfToken(),
            'flash' => $this->getFlash()
        ));
    }

    /**
     * Store new contract
     */
    public function store() {
        $this->requireRole(array('tenant_admin', 'legal_manager', 'contract_owner'));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/contracts/create');
            return;
        }

        if (!$this->validateCsrfToken()) {
            $this->setFlash('error', 'Invalid request');
            $this->redirect('/contracts/create');
            return;
        }

        $tenantId = $this->getCurrentTenantId();

        $validator = new Validator($_POST);
        $validator->required('title')
                  ->required('contract_type')
                  ->required('start_date')->date('start_date')
                  ->required('end_date')->date('end_date');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->getFirstError());
            $this->redirect('/contracts/create');
            return;
        }

        $contractModel = new Contract();

        $data = array(
            'tenant_id' => $tenantId,
            'contract_number' => $contractModel->generateContractNumber($tenantId),
            'title' => $this->post('title'),
            'contract_type' => $this->post('contract_type'),
            'primary_party_id' => $this->post('primary_party_id') ?: null,
            'owner_user_id' => $this->post('owner_user_id') ?: $this->currentUser['id'],
            'start_date' => $this->post('start_date'),
            'end_date' => $this->post('end_date'),
            'contract_value' => $this->post('contract_value') ?: null,
            'currency' => $this->post('currency', 'USD'),
            'status' => 'draft',
            'created_by' => $this->currentUser['id'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );

        $contractId = $contractModel->create($data);

        if ($contractId) {
            AuditLog::logContractActivity($contractId, 'contract_created', 'Contract created', $this->currentUser['id'], $tenantId);
            $this->setFlash('success', 'Contract created successfully');
            $this->redirect('/contracts/' . $contractId);
        } else {
            $this->setFlash('error', 'Failed to create contract');
            $this->redirect('/contracts/create');
        }
    }

    /**
     * Update contract status
     */
    public function updateStatus($id) {
        $this->requireRole(array('tenant_admin', 'legal_manager', 'contract_owner'));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/contracts/' . $id);
            return;
        }

        if (!$this->validateCsrfToken()) {
            $this->json(array('success' => false, 'message' => 'Invalid request'), 400);
            return;
        }

        $tenantId = $this->getCurrentTenantId();
        $contractModel = new Contract();
        $contract = $contractModel->findById($id, $tenantId);

        if (!$contract) {
            $this->json(array('success' => false, 'message' => 'Contract not found'), 404);
            return;
        }

        $newStatus = $this->post('status');
        $validStatuses = array('draft', 'under_review', 'pending_signature', 'active', 'expired', 'terminated', 'archived');

        if (!in_array($newStatus, $validStatuses)) {
            $this->json(array('success' => false, 'message' => 'Invalid status'), 400);
            return;
        }

        if ($contractModel->update($id, array('status' => $newStatus, 'updated_by' => $this->currentUser['id']), $tenantId)) {
            AuditLog::logContractActivity($id, 'status_changed', "Status changed to {$newStatus}", $this->currentUser['id'], $tenantId);
            $this->json(array('success' => true, 'message' => 'Status updated successfully'));
        } else {
            $this->json(array('success' => false, 'message' => 'Failed to update status'), 500);
        }
    }

    /**
     * Download contract document
     */
    public function download($documentId) {
        $this->requireAuth();
        $tenantId = $this->getCurrentTenantId();

        $documentModel = new ContractDocument();
        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT cd.*, c.tenant_id
                               FROM contract_documents cd
                               JOIN contracts c ON cd.contract_id = c.id
                               WHERE cd.id = ?");
        $stmt->execute(array($documentId));
        $document = $stmt->fetch();

        if (!$document || $document['tenant_id'] != $tenantId) {
            http_response_code(404);
            echo 'Document not found';
            exit;
        }

        $filePath = ROOT_PATH . $document['file_path'];

        if (!file_exists($filePath)) {
            http_response_code(404);
            echo 'File not found';
            exit;
        }

        // Log download
        AuditLog::logContractActivity($document['contract_id'], 'file_downloaded',
            'Document downloaded: ' . $document['original_filename'],
            $this->currentUser['id'], $tenantId);

        header('Content-Type: ' . $document['mime_type']);
        header('Content-Disposition: attachment; filename="' . $document['original_filename'] . '"');
        header('Content-Length: ' . $document['file_size']);
        readfile($filePath);
        exit;
    }
}
