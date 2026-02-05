<?php

/**
 * Esempio completo di utilizzo della libreria PINO NDA
 * 
 * Questo file mostra come utilizzare tutte le funzionalità principali
 * della libreria per gestire accordi di riservatezza
 */

require_once __DIR__ . '/vendor/autoload.php';

use PINO\NDA\Manager\NDAManager;
use PINO\NDA\Core\Party;
use PINO\NDA\Core\Project;
use PINO\NDA\Core\ConfidentialInformation;
use PINO\NDA\Core\CorrelatedPerson;
use PINO\NDA\Core\Violation;
use PINO\NDA\Compliance\Compliance231;
use PINO\NDA\Generator\DocumentGenerator;

// ============================================================================
// 1. INIZIALIZZAZIONE
// ============================================================================

echo "=== ESEMPIO UTILIZZO PINO NDA LIBRARY ===\n\n";

// Crea il manager principale
$ndaManager = new NDAManager();

// ============================================================================
// 2. CREAZIONE CLIENTE
// ============================================================================

echo "1. Creazione nuovo cliente...\n";

$client = new Party(
    'Acme Corporation S.r.l.',
    'Via Roma, 123',
    'Milano',
    'MI',
    '12345678901',
    '987654',
    'Milano',
    'Mario Rossi',
    Party::ROLE_RECEIVING
);

echo "   Cliente creato: {$client->getCompanyName()}\n\n";

// ============================================================================
// 3. CREAZIONE PROGETTO
// ============================================================================

echo "2. Creazione progetto API Web Service...\n";

$project = new Project(
    "Integrazione API GateApp",
    "Interfacciamento con API Web Service per creazione anagrafiche e titoli di accesso sui sistemi interni PINO"
);

$project->addTechnicalDetail('api_version', '2.0');
$project->addTechnicalDetail('authentication', 'OAuth 2.0');
$project->addTechnicalDetail('endpoints', ['users', 'access_tokens', 'registries']);

echo "   Progetto creato: {$project->getName()}\n";
echo "   ID Progetto: {$project->getId()}\n\n";

// ============================================================================
// 4. CREAZIONE E FIRMA ACCORDO NDA
// ============================================================================

echo "3. Creazione accordo NDA...\n";

$agreement = $ndaManager->createAgreement($client, $project);

echo "   Accordo creato: {$agreement->getId()}\n";
echo "   Stato: {$agreement->getStatus()}\n";

// Firma l'accordo
$ndaManager->signAgreement($agreement->getId());

echo "   Accordo firmato in data: {$agreement->getSignatureDate()->format('d/m/Y')}\n";
echo "   Data scadenza: {$agreement->getExpirationDate()->format('d/m/Y')}\n";
echo "   Scadenza confidenzialità: {$agreement->getConfidentialityExpirationDate()->format('d/m/Y')}\n\n";

// ============================================================================
// 5. AGGIUNTA PERSONE CORRELATE
// ============================================================================

echo "4. Aggiunta persone correlate...\n";

// Persone PINO
$developerPINO = new CorrelatedPerson(
    'Giuseppe',
    'Verdi',
    'g.verdi@pino.it',
    CorrelatedPerson::ROLE_EMPLOYEE,
    Party::createPINO()
);
$developerPINO->grantNeedToKnow();
$developerPINO->acknowledgeNDA();
$developerPINO->signNDA();

// Persone Cliente
$developerClient = new CorrelatedPerson(
    'Luigi',
    'Bianchi',
    'l.bianchi@acme.it',
    CorrelatedPerson::ROLE_EMPLOYEE,
    $client
);
$developerClient->grantNeedToKnow();
$developerClient->acknowledgeNDA();

echo "   Persone correlate aggiunte e autorizzate\n\n";

// ============================================================================
// 6. GESTIONE INFORMAZIONI RISERVATE
// ============================================================================

echo "5. Registrazione informazioni riservate...\n";

$infoTecnica = new ConfidentialInformation(
    'Architettura API PINO',
    'Documentazione completa dell\'architettura delle API interne di PINO per la gestione anagrafiche',
    ConfidentialInformation::CATEGORY_TECHNICAL,
    ConfidentialInformation::FORMAT_ELECTRONIC,
    Party::createPINO()
);

$infoTecnica->addRecipient($developerClient);

$ndaManager->addConfidentialInfo($agreement->getId(), $infoTecnica);

echo "   Informazione riservata registrata: {$infoTecnica->getTitle()}\n";
echo "   ID: {$infoTecnica->getId()}\n\n";

// Informazione commerciale
$infoCommerciale = new ConfidentialInformation(
    'Lista Clienti PINO',
    'Elenco dei clienti attivi di PINO con relativi contratti',
    ConfidentialInformation::CATEGORY_CLIENT_DATA,
    ConfidentialInformation::FORMAT_WRITTEN,
    Party::createPINO()
);

$ndaManager->addConfidentialInfo($agreement->getId(), $infoCommerciale);

echo "   Seconda informazione registrata: {$infoCommerciale->getTitle()}\n\n";

// ============================================================================
// 7. COMPLIANCE D.LGS. 231/2001
// ============================================================================

echo "6. Gestione Compliance 231...\n";

$compliance231 = new Compliance231($client);

// Adotta modello 231
$compliance231->adoptModel231(
    new DateTime('2024-01-01'),
    'https://www.acme.it/modello-231',
    'odv@acme.it'
);

// Registra soggetti
$compliance231->addApicalSubject($developerClient);
$compliance231->recordTrainingCompletion($developerClient->getId(), Compliance231::SUBJECT_TYPE_APICAL);

$complianceCheck = $compliance231->checkCompliance();

echo "   Modello 231 adottato: " . ($compliance231->hasModel231() ? 'Sì' : 'No') . "\n";
echo "   Compliance: " . ($complianceCheck['is_compliant'] ? 'Conforme' : 'Non Conforme') . "\n";

if (!empty($complianceCheck['issues'])) {
    echo "   Issues: " . implode(', ', $complianceCheck['issues']) . "\n";
}
echo "\n";

// ============================================================================
// 8. SIMULAZIONE VIOLAZIONE (ESEMPIO)
// ============================================================================

echo "7. Esempio gestione violazione...\n";

// Simula una violazione
$violation = new Violation(
    $agreement,
    Violation::TYPE_UNAUTHORIZED_DISCLOSURE,
    'Divulgazione non autorizzata di informazioni tecniche su forum pubblico',
    Violation::SEVERITY_HIGH,
    $client
);

$violation->setViolator($developerClient);
$violation->setAffectedInformation($infoTecnica);
$violation->addEvidence('screenshot', 'Screenshot del post sul forum', '/path/to/screenshot.png');

$ndaManager->reportViolation($agreement->getId(), $violation);

$violation->startInvestigation();
$violation->confirm(5000.00); // Stima danno €5.000

echo "   Violazione registrata: {$violation->getId()}\n";
echo "   Tipo: {$violation->getType()}\n";
echo "   Gravità: {$violation->getSeverity()}\n";
echo "   Richiede azione legale: " . ($violation->requiresLegalAction() ? 'Sì' : 'No') . "\n";
echo "   Danno stimato: €" . number_format($violation->getEstimatedDamage(), 2, ',', '.') . "\n\n";

// ============================================================================
// 9. STATISTICHE
// ============================================================================

echo "8. Statistiche sistema...\n";

$stats = $ndaManager->generateStatistics();

echo "   Accordi totali: {$stats['total_agreements']}\n";
echo "   Accordi attivi: {$stats['active_agreements']}\n";
echo "   Violazioni totali: {$stats['total_violations']}\n";
echo "   Violazioni critiche: {$stats['critical_violations']}\n\n";

// ============================================================================
// 10. GENERAZIONE DOCUMENTI
// ============================================================================

echo "9. Generazione documenti...\n";

$generator = new DocumentGenerator('./templates', './output');

// Genera documento NDA
$ndaFile = $generator->generateNDADocument($agreement);
echo "   Documento NDA generato: {$ndaFile}\n";

// Genera report violazioni
$violationReport = $generator->generateViolationReport($agreement);
file_put_contents('./output/violation_report.txt', $violationReport);
echo "   Report violazioni generato: ./output/violation_report.txt\n\n";

// ============================================================================
// 11. ESPORTAZIONE DATI
// ============================================================================

echo "10. Esportazione dati completi...\n";

$exportData = $ndaManager->exportData();
file_put_contents('./output/nda_export.json', json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "    Dati esportati in: ./output/nda_export.json\n\n";

// ============================================================================
// 12. RIEPILOGO
// ============================================================================

echo "=== RIEPILOGO ESEMPIO ===\n\n";

echo "Accordo: {$agreement->getId()}\n";
echo "Cliente: {$client->getCompanyName()}\n";
echo "Progetto: {$project->getName()}\n";
echo "Informazioni riservate: " . count($agreement->getConfidentialInformation()) . "\n";
echo "Violazioni: " . count($agreement->getViolations()) . "\n";
echo "Stato accordo: " . ($agreement->isValid() ? 'VALIDO' : 'NON VALIDO') . "\n";
echo "Confidenzialità attiva: " . ($agreement->isConfidentialityActive() ? 'SÌ' : 'NO') . "\n\n";

echo "=== FINE ESEMPIO ===\n";
