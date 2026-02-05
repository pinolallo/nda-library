<?php

/**
 * API REST per la gestione NDA
 * 
 * Questo file fornisce un'interfaccia RESTful per la libreria PINO NDA
 * Può essere utilizzato come base per creare un'applicazione web completa
 */

require_once __DIR__ . '/vendor/autoload.php';

use PINO\NDA\Manager\NDAManager;
use PINO\NDA\Core\Party;
use PINO\NDA\Core\Project;
use PINO\NDA\Core\ConfidentialInformation;
use PINO\NDA\Core\CorrelatedPerson;
use PINO\NDA\Core\Violation;

// Configurazione
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Gestione preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Inizializza manager (in produzione, usa persistenza database)
session_start();
if (!isset($_SESSION['nda_manager'])) {
    $_SESSION['nda_manager'] = new NDAManager();
}
$manager = $_SESSION['nda_manager'];

// Router semplice
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

// Input JSON
$input = json_decode(file_get_contents('php://input'), true);

/**
 * Helper per risposta JSON
 */
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Helper per errore
 */
function errorResponse($message, $code = 400) {
    jsonResponse(['error' => $message], $code);
}

// ============================================================================
// ROUTES
// ============================================================================

try {
    // GET /api/agreements - Lista tutti gli accordi
    if ($method === 'GET' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && count($pathParts) === 2) {
        $agreements = array_map(function($agreement) {
            return $agreement->toArray();
        }, $manager->getAllAgreements());
        
        jsonResponse([
            'success' => true,
            'data' => array_values($agreements),
            'count' => count($agreements)
        ]);
    }
    
    // GET /api/agreements/active - Lista accordi attivi
    if ($method === 'GET' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && $pathParts[2] === 'active') {
        $agreements = array_map(function($agreement) {
            return $agreement->toArray();
        }, $manager->getActiveAgreements());
        
        jsonResponse([
            'success' => true,
            'data' => array_values($agreements)
        ]);
    }
    
    // GET /api/agreements/{id} - Dettaglio accordo
    if ($method === 'GET' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && isset($pathParts[2])) {
        $agreementId = $pathParts[2];
        $agreement = $manager->getAgreement($agreementId);
        
        if (!$agreement) {
            errorResponse('Accordo non trovato', 404);
        }
        
        jsonResponse([
            'success' => true,
            'data' => $agreement->toArray()
        ]);
    }
    
    // POST /api/agreements - Crea nuovo accordo
    if ($method === 'POST' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && count($pathParts) === 2) {
        if (!isset($input['client']) || !isset($input['project'])) {
            errorResponse('Parametri mancanti: client e project richiesti');
        }
        
        $clientData = $input['client'];
        $client = new Party(
            $clientData['company_name'],
            $clientData['legal_address'],
            $clientData['city'],
            $clientData['province'],
            $clientData['vat_number'],
            $clientData['registration_number'],
            $clientData['chamber_of_commerce'],
            $clientData['legal_representative']
        );
        
        $projectData = $input['project'] ?? [];
        $project = new Project(
            $projectData['name'] ?? "Interfacciamento API Web Service",
            $projectData['description'] ?? "Progetto di integrazione API"
        );
        
        $agreement = $manager->createAgreement($client, $project);
        
        // Firma automatica se richiesto
        if (isset($input['auto_sign']) && $input['auto_sign'] === true) {
            $manager->signAgreement($agreement->getId());
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Accordo creato con successo',
            'data' => $agreement->toArray()
        ], 201);
    }
    
    // POST /api/agreements/{id}/sign - Firma accordo
    if ($method === 'POST' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && 
        isset($pathParts[2]) && $pathParts[3] === 'sign') {
        
        $agreementId = $pathParts[2];
        $agreement = $manager->getAgreement($agreementId);
        
        if (!$agreement) {
            errorResponse('Accordo non trovato', 404);
        }
        
        $manager->signAgreement($agreementId);
        
        jsonResponse([
            'success' => true,
            'message' => 'Accordo firmato con successo',
            'data' => $agreement->toArray()
        ]);
    }
    
    // POST /api/agreements/{id}/confidential-info - Aggiungi informazione riservata
    if ($method === 'POST' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && 
        isset($pathParts[2]) && $pathParts[3] === 'confidential-info') {
        
        $agreementId = $pathParts[2];
        $agreement = $manager->getAgreement($agreementId);
        
        if (!$agreement) {
            errorResponse('Accordo non trovato', 404);
        }
        
        if (!isset($input['title']) || !isset($input['description']) || !isset($input['category'])) {
            errorResponse('Parametri mancanti: title, description, category richiesti');
        }
        
        $info = new ConfidentialInformation(
            $input['title'],
            $input['description'],
            $input['category'],
            $input['format'] ?? ConfidentialInformation::FORMAT_ELECTRONIC,
            Party::createPINO()
        );
        
        $manager->addConfidentialInfo($agreementId, $info);
        
        jsonResponse([
            'success' => true,
            'message' => 'Informazione riservata aggiunta',
            'data' => $info->toArray()
        ], 201);
    }
    
    // POST /api/agreements/{id}/violations - Segnala violazione
    if ($method === 'POST' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && 
        isset($pathParts[2]) && $pathParts[3] === 'violations') {
        
        $agreementId = $pathParts[2];
        $agreement = $manager->getAgreement($agreementId);
        
        if (!$agreement) {
            errorResponse('Accordo non trovato', 404);
        }
        
        if (!isset($input['type']) || !isset($input['description']) || !isset($input['severity'])) {
            errorResponse('Parametri mancanti: type, description, severity richiesti');
        }
        
        $violation = new Violation(
            $agreement,
            $input['type'],
            $input['description'],
            $input['severity'],
            $agreement->getReceivingParty()
        );
        
        if (isset($input['estimated_damage'])) {
            $violation->confirm($input['estimated_damage']);
        }
        
        $manager->reportViolation($agreementId, $violation);
        
        jsonResponse([
            'success' => true,
            'message' => 'Violazione segnalata',
            'data' => $violation->toArray()
        ], 201);
    }
    
    // GET /api/agreements/{id}/violations - Lista violazioni
    if ($method === 'GET' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && 
        isset($pathParts[2]) && $pathParts[3] === 'violations') {
        
        $agreementId = $pathParts[2];
        $agreement = $manager->getAgreement($agreementId);
        
        if (!$agreement) {
            errorResponse('Accordo non trovato', 404);
        }
        
        $violations = array_map(function($violation) {
            return $violation->toArray();
        }, $agreement->getViolations());
        
        jsonResponse([
            'success' => true,
            'data' => array_values($violations),
            'count' => count($violations)
        ]);
    }
    
    // GET /api/statistics - Statistiche sistema
    if ($method === 'GET' && $pathParts[0] === 'api' && $pathParts[1] === 'statistics') {
        $stats = $manager->generateStatistics();
        
        jsonResponse([
            'success' => true,
            'data' => $stats
        ]);
    }
    
    // GET /api/search?client=nome - Cerca accordi per cliente
    if ($method === 'GET' && $pathParts[0] === 'api' && $pathParts[1] === 'search') {
        if (!isset($_GET['client'])) {
            errorResponse('Parametro client mancante');
        }
        
        $clientName = $_GET['client'];
        $agreements = array_map(function($agreement) {
            return $agreement->toArray();
        }, $manager->findAgreementsByClient($clientName));
        
        jsonResponse([
            'success' => true,
            'data' => array_values($agreements),
            'count' => count($agreements)
        ]);
    }
    
    // DELETE /api/agreements/{id} - Termina accordo
    if ($method === 'DELETE' && $pathParts[0] === 'api' && $pathParts[1] === 'agreements' && isset($pathParts[2])) {
        $agreementId = $pathParts[2];
        $agreement = $manager->getAgreement($agreementId);
        
        if (!$agreement) {
            errorResponse('Accordo non trovato', 404);
        }
        
        $reason = $input['reason'] ?? 'Terminazione accordo';
        $agreement->terminate($reason);
        
        jsonResponse([
            'success' => true,
            'message' => 'Accordo terminato',
            'data' => $agreement->toArray()
        ]);
    }
    
    // GET /api/health - Health check
    if ($method === 'GET' && $pathParts[0] === 'api' && $pathParts[1] === 'health') {
        jsonResponse([
            'success' => true,
            'status' => 'healthy',
            'version' => '1.0.0',
            'timestamp' => date('c')
        ]);
    }
    
    // Route non trovata
    errorResponse('Endpoint non trovato', 404);
    
} catch (Exception $e) {
    errorResponse($e->getMessage(), 500);
}
