<?php

namespace PINO\NDA\Core;

use DateTime;
use DateInterval;

/**
 * Classe principale per la gestione degli Accordi di Riservatezza (NDA)
 * Basata sul modello PINO NDA API-GATEAPP
 * 
 * @package PINO\NDA\Core
 * @version 1.0.0
 */
class NDAgreement
{
    private string $id;
    private Party $proprietaryParty;
    private Party $receivingParty;
    private Project $project;
    private DateTime $signatureDate;
    private DateTime $expirationDate;
    private DateTime $confidentialityExpirationDate;
    private array $confidentialInformation = [];
    private string $status; // draft, active, expired, terminated
    private array $violations = [];

    /**
     * Durata standard dell'accordo in mesi
     */
    const AGREEMENT_DURATION_MONTHS = 24;

    /**
     * Durata estesa della confidenzialità in anni
     */
    const CONFIDENTIALITY_EXTENSION_YEARS = 5;

    /**
     * Stati possibili dell'accordo
     */
    const STATUS_DRAFT = 'draft';
    const STATUS_ACTIVE = 'active';
    const STATUS_EXPIRED = 'expired';
    const STATUS_TERMINATED = 'terminated';

    /**
     * Costruttore
     * 
     * @param Party $proprietaryParty Parte proprietaria delle informazioni
     * @param Party $receivingParty Parte destinataria delle informazioni
     * @param Project $project Progetto oggetto dell'NDA
     */
    public function __construct(Party $proprietaryParty, Party $receivingParty, Project $project)
    {
        $this->id = $this->generateId();
        $this->proprietaryParty = $proprietaryParty;
        $this->receivingParty = $receivingParty;
        $this->project = $project;
        $this->status = self::STATUS_DRAFT;
    }

    /**
     * Firma l'accordo e lo attiva
     * 
     * @param DateTime|null $signatureDate Data di firma (default: oggi)
     * @return bool
     */
    public function sign(?DateTime $signatureDate = null): bool
    {
        if ($this->status !== self::STATUS_DRAFT) {
            throw new \RuntimeException("L'accordo può essere firmato solo se in stato draft");
        }

        $this->signatureDate = $signatureDate ?? new DateTime();
        
        // Calcola data di scadenza (24 mesi dalla firma)
        $this->expirationDate = (clone $this->signatureDate)
            ->add(new DateInterval('P' . self::AGREEMENT_DURATION_MONTHS . 'M'));
        
        // Calcola scadenza confidenzialità (5 anni dopo la scadenza o terminazione progetto)
        $this->calculateConfidentialityExpiration();
        
        $this->status = self::STATUS_ACTIVE;
        
        return true;
    }

    /**
     * Aggiunge informazione riservata
     * 
     * @param ConfidentialInformation $info
     * @return void
     */
    public function addConfidentialInformation(ConfidentialInformation $info): void
    {
        $this->confidentialInformation[] = $info;
    }

    /**
     * Verifica se l'accordo è ancora valido
     * 
     * @return bool
     */
    public function isValid(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $now = new DateTime();
        return $now <= $this->expirationDate;
    }

    /**
     * Verifica se la confidenzialità è ancora in vigore
     * 
     * @return bool
     */
    public function isConfidentialityActive(): bool
    {
        $now = new DateTime();
        return $now <= $this->confidentialityExpirationDate;
    }

    /**
     * Termina l'accordo
     * 
     * @param string $reason Motivazione della terminazione
     * @return void
     */
    public function terminate(string $reason): void
    {
        $this->status = self::STATUS_TERMINATED;
        $this->calculateConfidentialityExpiration();
    }

    /**
     * Registra una violazione dell'accordo
     * 
     * @param Violation $violation
     * @return void
     */
    public function reportViolation(Violation $violation): void
    {
        $this->violations[] = $violation;
    }

    /**
     * Ottiene tutte le violazioni registrate
     * 
     * @return array
     */
    public function getViolations(): array
    {
        return $this->violations;
    }

    /**
     * Calcola la data di scadenza della confidenzialità
     * 
     * @return void
     */
    private function calculateConfidentialityExpiration(): void
    {
        $baseDate = $this->project->isCompleted() 
            ? $this->project->getCompletionDate() 
            : ($this->expirationDate ?? new DateTime());

        $this->confidentialityExpirationDate = (clone $baseDate)
            ->add(new DateInterval('P' . self::CONFIDENTIALITY_EXTENSION_YEARS . 'Y'));
    }

    /**
     * Genera un ID univoco per l'accordo
     * 
     * @return string
     */
    private function generateId(): string
    {
        return 'NDA-' . date('Y') . '-' . uniqid();
    }

    // Getters
    public function getId(): string { return $this->id; }
    public function getProprietaryParty(): Party { return $this->proprietaryParty; }
    public function getReceivingParty(): Party { return $this->receivingParty; }
    public function getProject(): Project { return $this->project; }
    public function getSignatureDate(): ?DateTime { return $this->signatureDate; }
    public function getExpirationDate(): ?DateTime { return $this->expirationDate; }
    public function getConfidentialityExpirationDate(): ?DateTime { return $this->confidentialityExpirationDate; }
    public function getStatus(): string { return $this->status; }
    public function getConfidentialInformation(): array { return $this->confidentialInformation; }

    /**
     * Serializza l'accordo in array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'proprietary_party' => $this->proprietaryParty->toArray(),
            'receiving_party' => $this->receivingParty->toArray(),
            'project' => $this->project->toArray(),
            'signature_date' => $this->signatureDate?->format('Y-m-d'),
            'expiration_date' => $this->expirationDate?->format('Y-m-d'),
            'confidentiality_expiration_date' => $this->confidentialityExpirationDate?->format('Y-m-d'),
            'status' => $this->status,
            'is_valid' => $this->isValid(),
            'is_confidentiality_active' => $this->isConfidentialityActive(),
            'violations_count' => count($this->violations)
        ];
    }
}
