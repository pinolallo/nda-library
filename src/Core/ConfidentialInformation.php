<?php

namespace PINO\NDA\Core;

use DateTime;

/**
 * Rappresenta un'informazione riservata soggetta all'accordo NDA
 * 
 * @package PINO\NDA\Core
 */
class ConfidentialInformation
{
    private string $id;
    private string $title;
    private string $description;
    private string $category;
    private string $format; // oral, written, graphic, visual, magnetic, etc.
    private DateTime $disclosureDate;
    private Party $owner;
    private array $recipients = [];
    private bool $isExcluded = false;
    private ?string $exclusionReason = null;

    /**
     * Categorie di informazioni riservate
     */
    const CATEGORY_FINANCIAL = 'financial';
    const CATEGORY_TECHNICAL = 'technical';
    const CATEGORY_COMMERCIAL = 'commercial';
    const CATEGORY_CLIENT_DATA = 'client_data';
    const CATEGORY_BUSINESS_MODEL = 'business_model';
    const CATEGORY_KNOWHOW = 'knowhow';
    const CATEGORY_OTHER = 'other';

    /**
     * Formati di comunicazione
     */
    const FORMAT_WRITTEN = 'written';
    const FORMAT_ORAL = 'oral';
    const FORMAT_GRAPHIC = 'graphic';
    const FORMAT_VISUAL = 'visual';
    const FORMAT_MAGNETIC = 'magnetic';
    const FORMAT_ELECTRONIC = 'electronic';

    /**
     * Motivi di esclusione dalla riservatezza (Art. 1 NDA)
     */
    const EXCLUSION_PUBLIC_DOMAIN = 'public_domain'; // a) già pubblico
    const EXCLUSION_INDEPENDENT_DEVELOPMENT = 'independent_development'; // c) elaborato indipendentemente
    const EXCLUSION_NON_CONFIDENTIAL = 'non_confidential'; // d) espressamente non riservato
    const EXCLUSION_LEGAL_REQUIREMENT = 'legal_requirement'; // e) obbligo di legge

    /**
     * Costruttore
     * 
     * @param string $title Titolo/identificativo dell'informazione
     * @param string $description Descrizione dettagliata
     * @param string $category Categoria
     * @param string $format Formato di comunicazione
     * @param Party $owner Parte proprietaria
     */
    public function __construct(
        string $title,
        string $description,
        string $category,
        string $format,
        Party $owner
    ) {
        $this->id = $this->generateId();
        $this->title = $title;
        $this->description = $description;
        $this->category = $category;
        $this->format = $format;
        $this->owner = $owner;
        $this->disclosureDate = new DateTime();
    }

    /**
     * Aggiunge un destinatario autorizzato
     * 
     * @param CorrelatedPerson $person
     * @return void
     */
    public function addRecipient(CorrelatedPerson $person): void
    {
        if (!$person->hasNeedToKnow()) {
            throw new \RuntimeException(
                "La persona correlata deve avere need-to-know per ricevere informazioni riservate"
            );
        }

        $this->recipients[] = [
            'person' => $person,
            'disclosure_date' => new DateTime(),
            'acknowledged' => false
        ];
    }

    /**
     * Registra l'acknowledgment di un destinatario
     * 
     * @param string $personId
     * @return bool
     */
    public function acknowledgeReceipt(string $personId): bool
    {
        foreach ($this->recipients as &$recipient) {
            if ($recipient['person']->getId() === $personId) {
                $recipient['acknowledged'] = true;
                $recipient['acknowledgment_date'] = new DateTime();
                return true;
            }
        }
        return false;
    }

    /**
     * Esclude l'informazione dalla riservatezza per uno dei motivi previsti
     * 
     * @param string $reason Motivo di esclusione (una delle costanti EXCLUSION_*)
     * @param string $details Dettagli aggiuntivi
     * @return void
     */
    public function exclude(string $reason, string $details = ''): void
    {
        $validReasons = [
            self::EXCLUSION_PUBLIC_DOMAIN,
            self::EXCLUSION_INDEPENDENT_DEVELOPMENT,
            self::EXCLUSION_NON_CONFIDENTIAL,
            self::EXCLUSION_LEGAL_REQUIREMENT
        ];

        if (!in_array($reason, $validReasons)) {
            throw new \InvalidArgumentException("Motivo di esclusione non valido");
        }

        $this->isExcluded = true;
        $this->exclusionReason = $reason . ($details ? ': ' . $details : '');
    }

    /**
     * Verifica se l'informazione è ancora riservata
     * 
     * @return bool
     */
    public function isConfidential(): bool
    {
        return !$this->isExcluded;
    }

    /**
     * Genera ID univoco per l'informazione
     * 
     * @return string
     */
    private function generateId(): string
    {
        return 'CI-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8));
    }

    // Getters
    public function getId(): string { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getCategory(): string { return $this->category; }
    public function getFormat(): string { return $this->format; }
    public function getDisclosureDate(): DateTime { return $this->disclosureDate; }
    public function getOwner(): Party { return $this->owner; }
    public function getRecipients(): array { return $this->recipients; }
    public function getIsExcluded(): bool { return $this->isExcluded; }
    public function getExclusionReason(): ?string { return $this->exclusionReason; }

    /**
     * Serializza l'informazione in array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'format' => $this->format,
            'disclosure_date' => $this->disclosureDate->format('Y-m-d H:i:s'),
            'owner' => $this->owner->getCompanyName(),
            'recipients_count' => count($this->recipients),
            'is_confidential' => $this->isConfidential(),
            'exclusion_reason' => $this->exclusionReason
        ];
    }
}
