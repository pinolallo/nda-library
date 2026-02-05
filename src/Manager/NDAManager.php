<?php

namespace PINO\NDA\Manager;

use PINO\NDA\Core\NDAgreement;
use PINO\NDA\Core\Party;
use PINO\NDA\Core\Project;
use PINO\NDA\Core\ConfidentialInformation;
use PINO\NDA\Core\Violation;
use DateTime;

/**
 * Manager centralizzato per la gestione degli accordi NDA
 * 
 * @package PINO\NDA\Manager
 */
class NDAManager
{
    private array $agreements = [];
    private array $parties = [];
    private array $projects = [];
    private Party $pinoParty;

    /**
     * Costruttore
     */
    public function __construct()
    {
        // Inizializza PINO come parte proprietaria predefinita
        $this->pinoParty = Party::createPINO();
        $this->addParty($this->pinoParty);
    }

    /**
     * Crea un nuovo accordo NDA
     * 
     * @param Party $client Parte cliente
     * @param Project|null $project Progetto (opzionale, usa default se null)
     * @return NDAgreement
     */
    public function createAgreement(Party $client, ?Project $project = null): NDAgreement
    {
        if ($project === null) {
            $project = new Project();
        }

        $agreement = new NDAgreement($this->pinoParty, $client, $project);
        
        $this->agreements[$agreement->getId()] = $agreement;
        $this->addParty($client);
        $this->addProject($project);

        return $agreement;
    }

    /**
     * Firma un accordo
     * 
     * @param string $agreementId
     * @param DateTime|null $signatureDate
     * @return bool
     */
    public function signAgreement(string $agreementId, ?DateTime $signatureDate = null): bool
    {
        $agreement = $this->getAgreement($agreementId);
        if (!$agreement) {
            throw new \RuntimeException("Accordo non trovato: {$agreementId}");
        }

        return $agreement->sign($signatureDate);
    }

    /**
     * Aggiunge informazione riservata a un accordo
     * 
     * @param string $agreementId
     * @param ConfidentialInformation $info
     * @return void
     */
    public function addConfidentialInfo(string $agreementId, ConfidentialInformation $info): void
    {
        $agreement = $this->getAgreement($agreementId);
        if (!$agreement) {
            throw new \RuntimeException("Accordo non trovato: {$agreementId}");
        }

        $agreement->addConfidentialInformation($info);
    }

    /**
     * Segnala una violazione
     * 
     * @param string $agreementId
     * @param Violation $violation
     * @return void
     */
    public function reportViolation(string $agreementId, Violation $violation): void
    {
        $agreement = $this->getAgreement($agreementId);
        if (!$agreement) {
            throw new \RuntimeException("Accordo non trovato: {$agreementId}");
        }

        $agreement->reportViolation($violation);
    }

    /**
     * Ottiene un accordo per ID
     * 
     * @param string $agreementId
     * @return NDAgreement|null
     */
    public function getAgreement(string $agreementId): ?NDAgreement
    {
        return $this->agreements[$agreementId] ?? null;
    }

    /**
     * Ottiene tutti gli accordi
     * 
     * @return array
     */
    public function getAllAgreements(): array
    {
        return $this->agreements;
    }

    /**
     * Ottiene accordi attivi
     * 
     * @return array
     */
    public function getActiveAgreements(): array
    {
        return array_filter($this->agreements, function($agreement) {
            return $agreement->isValid();
        });
    }

    /**
     * Ottiene accordi scaduti
     * 
     * @return array
     */
    public function getExpiredAgreements(): array
    {
        return array_filter($this->agreements, function($agreement) {
            return !$agreement->isValid() && $agreement->getStatus() === NDAgreement::STATUS_ACTIVE;
        });
    }

    /**
     * Ottiene accordi con violazioni
     * 
     * @return array
     */
    public function getAgreementsWithViolations(): array
    {
        return array_filter($this->agreements, function($agreement) {
            return count($agreement->getViolations()) > 0;
        });
    }

    /**
     * Cerca accordi per cliente
     * 
     * @param string $clientName
     * @return array
     */
    public function findAgreementsByClient(string $clientName): array
    {
        return array_filter($this->agreements, function($agreement) use ($clientName) {
            return stripos($agreement->getReceivingParty()->getCompanyName(), $clientName) !== false;
        });
    }

    /**
     * Aggiunge una parte
     * 
     * @param Party $party
     * @return void
     */
    private function addParty(Party $party): void
    {
        $key = $party->getVatNumber();
        if (!isset($this->parties[$key])) {
            $this->parties[$key] = $party;
        }
    }

    /**
     * Aggiunge un progetto
     * 
     * @param Project $project
     * @return void
     */
    private function addProject(Project $project): void
    {
        $this->projects[$project->getId()] = $project;
    }

    /**
     * Ottiene tutte le parti
     * 
     * @return array
     */
    public function getAllParties(): array
    {
        return $this->parties;
    }

    /**
     * Ottiene tutti i progetti
     * 
     * @return array
     */
    public function getAllProjects(): array
    {
        return $this->projects;
    }

    /**
     * Genera report statistiche
     * 
     * @return array
     */
    public function generateStatistics(): array
    {
        $totalAgreements = count($this->agreements);
        $activeAgreements = count($this->getActiveAgreements());
        $expiredAgreements = count($this->getExpiredAgreements());
        
        $totalViolations = 0;
        $criticalViolations = 0;
        
        foreach ($this->agreements as $agreement) {
            $violations = $agreement->getViolations();
            $totalViolations += count($violations);
            
            foreach ($violations as $violation) {
                if ($violation->getSeverity() === Violation::SEVERITY_CRITICAL) {
                    $criticalViolations++;
                }
            }
        }

        return [
            'total_agreements' => $totalAgreements,
            'active_agreements' => $activeAgreements,
            'expired_agreements' => $expiredAgreements,
            'draft_agreements' => $totalAgreements - $activeAgreements - $expiredAgreements,
            'total_parties' => count($this->parties),
            'total_projects' => count($this->projects),
            'total_violations' => $totalViolations,
            'critical_violations' => $criticalViolations,
            'agreements_with_violations' => count($this->getAgreementsWithViolations())
        ];
    }

    /**
     * Esporta tutti i dati in formato array
     * 
     * @return array
     */
    public function exportData(): array
    {
        return [
            'agreements' => array_map(function($agreement) {
                return $agreement->toArray();
            }, $this->agreements),
            'statistics' => $this->generateStatistics(),
            'export_date' => (new DateTime())->format('Y-m-d H:i:s')
        ];
    }
}
