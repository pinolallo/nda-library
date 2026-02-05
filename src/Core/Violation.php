<?php

namespace PINO\NDA\Core;

use DateTime;

/**
 * Rappresenta una violazione dell'accordo NDA
 * Come previsto dall'Art. 7 (Risarcimento)
 * 
 * @package PINO\NDA\Core
 */
class Violation
{
    private string $id;
    private NDAgreement $agreement;
    private string $type;
    private string $description;
    private string $severity; // low, medium, high, critical
    private DateTime $detectionDate;
    private ?CorrelatedPerson $violator = null;
    private Party $violatingParty;
    private ?ConfidentialInformation $affectedInformation = null;
    private string $status; // reported, under_investigation, confirmed, resolved, dismissed
    private array $evidences = [];
    private ?float $estimatedDamage = null;
    private ?DateTime $resolutionDate = null;
    private ?string $resolutionNotes = null;

    /**
     * Tipi di violazione
     */
    const TYPE_UNAUTHORIZED_DISCLOSURE = 'unauthorized_disclosure';
    const TYPE_UNAUTHORIZED_USE = 'unauthorized_use';
    const TYPE_UNAUTHORIZED_COPY = 'unauthorized_copy';
    const TYPE_UNAUTHORIZED_DISTRIBUTION = 'unauthorized_distribution';
    const TYPE_FAILURE_TO_RETURN = 'failure_to_return';
    const TYPE_FAILURE_TO_DESTROY = 'failure_to_destroy';
    const TYPE_BREACH_OF_231 = 'breach_of_231'; // Violazione Modello 231

    /**
     * Livelli di gravità
     */
    const SEVERITY_LOW = 'low';
    const SEVERITY_MEDIUM = 'medium';
    const SEVERITY_HIGH = 'high';
    const SEVERITY_CRITICAL = 'critical';

    /**
     * Stati della violazione
     */
    const STATUS_REPORTED = 'reported';
    const STATUS_UNDER_INVESTIGATION = 'under_investigation';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_DISMISSED = 'dismissed';

    /**
     * Costruttore
     * 
     * @param NDAgreement $agreement Accordo violato
     * @param string $type Tipo di violazione
     * @param string $description Descrizione dettagliata
     * @param string $severity Gravità
     * @param Party $violatingParty Parte che ha violato
     */
    public function __construct(
        NDAgreement $agreement,
        string $type,
        string $description,
        string $severity,
        Party $violatingParty
    ) {
        $this->id = $this->generateId();
        $this->agreement = $agreement;
        $this->type = $type;
        $this->description = $description;
        $this->severity = $severity;
        $this->violatingParty = $violatingParty;
        $this->detectionDate = new DateTime();
        $this->status = self::STATUS_REPORTED;
    }

    /**
     * Imposta il violatore specifico (persona correlata)
     * 
     * @param CorrelatedPerson $person
     * @return void
     */
    public function setViolator(CorrelatedPerson $person): void
    {
        $this->violator = $person;
    }

    /**
     * Imposta l'informazione riservata coinvolta
     * 
     * @param ConfidentialInformation $info
     * @return void
     */
    public function setAffectedInformation(ConfidentialInformation $info): void
    {
        $this->affectedInformation = $info;
    }

    /**
     * Aggiunge un'evidenza della violazione
     * 
     * @param string $type Tipo di evidenza (document, screenshot, testimony, etc.)
     * @param string $description Descrizione
     * @param string|null $filePath Percorso file se disponibile
     * @return void
     */
    public function addEvidence(string $type, string $description, ?string $filePath = null): void
    {
        $this->evidences[] = [
            'type' => $type,
            'description' => $description,
            'file_path' => $filePath,
            'added_date' => new DateTime()
        ];
    }

    /**
     * Avvia l'investigazione
     * 
     * @return void
     */
    public function startInvestigation(): void
    {
        if ($this->status !== self::STATUS_REPORTED) {
            throw new \RuntimeException("L'investigazione può essere avviata solo da stato reported");
        }
        $this->status = self::STATUS_UNDER_INVESTIGATION;
    }

    /**
     * Conferma la violazione
     * 
     * @param float|null $estimatedDamage Danno stimato in euro
     * @return void
     */
    public function confirm(?float $estimatedDamage = null): void
    {
        if ($this->status !== self::STATUS_UNDER_INVESTIGATION) {
            throw new \RuntimeException("La violazione può essere confermata solo se sotto investigazione");
        }
        $this->status = self::STATUS_CONFIRMED;
        $this->estimatedDamage = $estimatedDamage;
    }

    /**
     * Risolve la violazione
     * 
     * @param string $resolutionNotes Note sulla risoluzione
     * @return void
     */
    public function resolve(string $resolutionNotes): void
    {
        if ($this->status !== self::STATUS_CONFIRMED) {
            throw new \RuntimeException("Solo violazioni confermate possono essere risolte");
        }
        $this->status = self::STATUS_RESOLVED;
        $this->resolutionDate = new DateTime();
        $this->resolutionNotes = $resolutionNotes;
    }

    /**
     * Archivia la violazione (non confermata)
     * 
     * @param string $reason Motivazione dell'archiviazione
     * @return void
     */
    public function dismiss(string $reason): void
    {
        $this->status = self::STATUS_DISMISSED;
        $this->resolutionDate = new DateTime();
        $this->resolutionNotes = $reason;
    }

    /**
     * Verifica se richiede azione legale
     * 
     * @return bool
     */
    public function requiresLegalAction(): bool
    {
        return $this->severity === self::SEVERITY_CRITICAL || 
               $this->severity === self::SEVERITY_HIGH ||
               ($this->estimatedDamage !== null && $this->estimatedDamage > 10000);
    }

    /**
     * Genera ID univoco per la violazione
     * 
     * @return string
     */
    private function generateId(): string
    {
        return 'VIO-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8));
    }

    // Getters
    public function getId(): string { return $this->id; }
    public function getAgreement(): NDAgreement { return $this->agreement; }
    public function getType(): string { return $this->type; }
    public function getDescription(): string { return $this->description; }
    public function getSeverity(): string { return $this->severity; }
    public function getDetectionDate(): DateTime { return $this->detectionDate; }
    public function getViolator(): ?CorrelatedPerson { return $this->violator; }
    public function getViolatingParty(): Party { return $this->violatingParty; }
    public function getAffectedInformation(): ?ConfidentialInformation { return $this->affectedInformation; }
    public function getStatus(): string { return $this->status; }
    public function getEvidences(): array { return $this->evidences; }
    public function getEstimatedDamage(): ?float { return $this->estimatedDamage; }
    public function getResolutionDate(): ?DateTime { return $this->resolutionDate; }
    public function getResolutionNotes(): ?string { return $this->resolutionNotes; }

    /**
     * Serializza la violazione in array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'agreement_id' => $this->agreement->getId(),
            'type' => $this->type,
            'description' => $this->description,
            'severity' => $this->severity,
            'detection_date' => $this->detectionDate->format('Y-m-d H:i:s'),
            'violator' => $this->violator?->getFullName(),
            'violating_party' => $this->violatingParty->getCompanyName(),
            'affected_information_id' => $this->affectedInformation?->getId(),
            'status' => $this->status,
            'evidences_count' => count($this->evidences),
            'estimated_damage' => $this->estimatedDamage,
            'requires_legal_action' => $this->requiresLegalAction(),
            'resolution_date' => $this->resolutionDate?->format('Y-m-d'),
            'resolution_notes' => $this->resolutionNotes
        ];
    }
}
