<?php

namespace PINO\NDA\Core;

use DateTime;

/**
 * Rappresenta il progetto oggetto dell'accordo NDA
 * In questo caso: Interfacciamento con API Web Service per creazione anagrafiche e titoli di accesso
 * 
 * @package PINO\NDA\Core
 */
class Project
{
    private string $id;
    private string $name;
    private string $description;
    private string $type;
    private DateTime $startDate;
    private ?DateTime $completionDate = null;
    private string $status; // planned, in_progress, completed, cancelled
    private array $technicalDetails = [];

    /**
     * Stati del progetto
     */
    const STATUS_PLANNED = 'planned';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Tipo di progetto standard per questo NDA
     */
    const TYPE_API_WEBSERVICE = 'api_webservice_integration';

    /**
     * Costruttore
     * 
     * @param string $name Nome del progetto
     * @param string $description Descrizione dettagliata
     * @param string $type Tipologia di progetto
     */
    public function __construct(
        string $name = "Interfacciamento API Web Service",
        string $description = "Interfacciamento con API Web Service per creazione anagrafiche e titoli di accesso sui sistemi interni PINO",
        string $type = self::TYPE_API_WEBSERVICE
    ) {
        $this->id = $this->generateId();
        $this->name = $name;
        $this->description = $description;
        $this->type = $type;
        $this->startDate = new DateTime();
        $this->status = self::STATUS_PLANNED;
    }

    /**
     * Avvia il progetto
     * 
     * @param DateTime|null $startDate
     * @return void
     */
    public function start(?DateTime $startDate = null): void
    {
        if ($this->status !== self::STATUS_PLANNED) {
            throw new \RuntimeException("Il progetto può essere avviato solo se in stato planned");
        }

        $this->startDate = $startDate ?? new DateTime();
        $this->status = self::STATUS_IN_PROGRESS;
    }

    /**
     * Completa il progetto
     * 
     * @param DateTime|null $completionDate
     * @return void
     */
    public function complete(?DateTime $completionDate = null): void
    {
        if ($this->status !== self::STATUS_IN_PROGRESS) {
            throw new \RuntimeException("Il progetto può essere completato solo se in corso");
        }

        $this->completionDate = $completionDate ?? new DateTime();
        $this->status = self::STATUS_COMPLETED;
    }

    /**
     * Cancella il progetto
     * 
     * @return void
     */
    public function cancel(): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->completionDate = new DateTime();
    }

    /**
     * Aggiunge dettagli tecnici al progetto
     * 
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function addTechnicalDetail(string $key, $value): void
    {
        $this->technicalDetails[$key] = $value;
    }

    /**
     * Verifica se il progetto è completato
     * 
     * @return bool
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Verifica se il progetto è in corso
     * 
     * @return bool
     */
    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    /**
     * Genera ID univoco per il progetto
     * 
     * @return string
     */
    private function generateId(): string
    {
        return 'PRJ-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }

    // Getters
    public function getId(): string { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getType(): string { return $this->type; }
    public function getStartDate(): DateTime { return $this->startDate; }
    public function getCompletionDate(): ?DateTime { return $this->completionDate; }
    public function getStatus(): string { return $this->status; }
    public function getTechnicalDetails(): array { return $this->technicalDetails; }

    /**
     * Serializza il progetto in array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'start_date' => $this->startDate->format('Y-m-d'),
            'completion_date' => $this->completionDate?->format('Y-m-d'),
            'status' => $this->status,
            'is_completed' => $this->isCompleted(),
            'is_in_progress' => $this->isInProgress(),
            'technical_details' => $this->technicalDetails
        ];
    }
}
