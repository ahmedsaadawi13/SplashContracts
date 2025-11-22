<?php
// FILE: /app/controllers/PartyController.php

/**
 * PartyController
 * Manages party (companies/individuals) CRUD operations
 */
class PartyController extends Controller {

    public function index() {
        $this->requireAuth();
        $tenantId = $this->getCurrentTenantId();

        $page = max(1, intval($this->get('page', 1)));
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $search = $this->get('search', '');
        $type = $this->get('type', '');
        $category = $this->get('category', '');

        $partyModel = new Party();
        $parties = $partyModel->getPartiesByTenant($tenantId, $limit, $offset, $search, $type, $category);
        $totalParties = $partyModel->countByTenant($tenantId, $search, $type, $category);
        $totalPages = ceil($totalParties / $limit);

        $this->view->render('parties/index', array(
            'title' => 'Parties',
            'currentUser' => $this->currentUser,
            'currentTenant' => $this->currentTenant,
            'parties' => $parties,
            'search' => $search,
            'type' => $type,
            'category' => $category,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'flash' => $this->getFlash()
        ));
    }

    public function create() {
        $this->requireRole(array('tenant_admin', 'legal_manager', 'contract_owner'));

        $this->view->render('parties/create', array(
            'title' => 'Create Party',
            'currentUser' => $this->currentUser,
            'currentTenant' => $this->currentTenant,
            'csrf_token' => $this->generateCsrfToken(),
            'flash' => $this->getFlash()
        ));
    }

    public function store() {
        $this->requireRole(array('tenant_admin', 'legal_manager', 'contract_owner'));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->validateCsrfToken()) {
            $this->setFlash('error', 'Invalid request');
            $this->redirect('/parties/create');
            return;
        }

        $validator = new Validator($_POST);
        $validator->required('name')->required('type');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->getFirstError());
            $this->redirect('/parties/create');
            return;
        }

        $partyModel = new Party();
        $data = array(
            'tenant_id' => $this->getCurrentTenantId(),
            'name' => $this->post('name'),
            'type' => $this->post('type'),
            'category' => $this->post('category'),
            'contact_person' => $this->post('contact_person'),
            'email' => $this->post('email'),
            'phone' => $this->post('phone'),
            'address' => $this->post('address'),
            'notes' => $this->post('notes'),
            'created_by' => $this->currentUser['id']
        );

        if ($partyModel->create($data)) {
            $this->setFlash('success', 'Party created successfully');
            $this->redirect('/parties');
        } else {
            $this->setFlash('error', 'Failed to create party');
            $this->redirect('/parties/create');
        }
    }
}
