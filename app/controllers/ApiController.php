<?php
// FILE: /app/controllers/ApiController.php

/**
 * ApiController
 * Handles REST API endpoints for external integrations
 */
class ApiController extends Controller {

    private $apiKey = null;
    private $apiTenant = null;

    public function __construct() {
        parent::__construct();
        $this->authenticateApi();
    }

    /**
     * Authenticate API request
     */
    private function authenticateApi() {
        $apiKey = isset($_SERVER['HTTP_X_API_KEY']) ? $_SERVER['HTTP_X_API_KEY'] : '';

        if (!$apiKey) {
            $this->jsonError('API key required', 401);
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT ak.*, t.id as tenant_id, t.name as tenant_name, t.status as tenant_status
                               FROM tenant_api_keys ak
                               JOIN tenants t ON ak.tenant_id = t.id
                               WHERE ak.api_key = ? AND ak.is_active = 1");
        $stmt->execute(array($apiKey));
        $keyData = $stmt->fetch();

        if (!$keyData || $keyData['tenant_status'] !== 'active') {
            $this->jsonError('Invalid API key', 401);
        }

        $this->apiKey = $keyData;
        $this->apiTenant = $keyData['tenant_id'];

        // Update last used
        $db->prepare("UPDATE tenant_api_keys SET last_used_at = NOW() WHERE id = ?")
           ->execute(array($keyData['id']));
    }

    /**
     * Create contract via API
     */
    public function createContract() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            $this->jsonError('Invalid JSON', 400);
        }

        // Validate required fields
        $required = array('title', 'contract_type', 'start_date', 'end_date');
        foreach ($required as $field) {
            if (!isset($input[$field]) || trim($input[$field]) === '') {
                $this->jsonError("Field '{$field}' is required", 400);
            }
        }

        $contractModel = new Contract();

        // Find or create party
        $partyId = null;
        if (isset($input['primary_party_name'])) {
            $partyModel = new Party();
            $party = $partyModel->findByName($input['primary_party_name'], $this->apiTenant);

            if (!$party) {
                $partyId = $partyModel->create(array(
                    'tenant_id' => $this->apiTenant,
                    'name' => $input['primary_party_name'],
                    'type' => 'company',
                    'category' => 'api_created'
                ));
            } else {
                $partyId = $party['id'];
            }
        }

        $data = array(
            'tenant_id' => $this->apiTenant,
            'contract_number' => $contractModel->generateContractNumber($this->apiTenant),
            'title' => $input['title'],
            'contract_type' => $input['contract_type'],
            'primary_party_id' => $partyId,
            'start_date' => $input['start_date'],
            'end_date' => $input['end_date'],
            'contract_value' => isset($input['contract_value']) ? $input['contract_value'] : null,
            'currency' => isset($input['currency']) ? $input['currency'] : 'USD',
            'external_reference' => isset($input['external_reference']) ? $input['external_reference'] : null,
            'status' => 'draft',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );

        $contractId = $contractModel->create($data);

        if ($contractId) {
            $contract = $contractModel->findById($contractId);
            AuditLog::log('api_contract_created', 'Contract created via API', null, $this->apiTenant, $contractId);

            $this->json(array(
                'status' => 'success',
                'contract_id' => $contractId,
                'contract_number' => $contract['contract_number']
            ), 201);
        } else {
            $this->jsonError('Failed to create contract', 500);
        }
    }

    /**
     * Get contract info via API
     */
    public function getContract() {
        $contractNumber = $this->get('contract_number');
        $externalRef = $this->get('external_reference');

        if (!$contractNumber && !$externalRef) {
            $this->jsonError('contract_number or external_reference required', 400);
        }

        $contractModel = new Contract();

        if ($contractNumber) {
            $contract = $contractModel->findByNumber($contractNumber, $this->apiTenant);
        } else {
            $contract = $contractModel->findByExternalReference($externalRef, $this->apiTenant);
        }

        if (!$contract) {
            $this->jsonError('Contract not found', 404);
        }

        $this->json(array(
            'status' => 'success',
            'contract' => array(
                'id' => $contract['id'],
                'contract_number' => $contract['contract_number'],
                'title' => $contract['title'],
                'contract_type' => $contract['contract_type'],
                'status' => $contract['status'],
                'start_date' => $contract['start_date'],
                'end_date' => $contract['end_date'],
                'contract_value' => $contract['contract_value'],
                'currency' => $contract['currency'],
                'created_at' => $contract['created_at']
            )
        ));
    }

    private function jsonError($message, $code = 400) {
        $this->json(array('status' => 'error', 'message' => $message), $code);
    }
}
