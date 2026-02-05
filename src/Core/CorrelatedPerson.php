<?php

namespace PINO\NDA\Core;

use DateTime;

/**
 * Rappresenta una Persona Correlata alle Parti (dipendente, consulente, agente, ecc.)
 * Come definito nell'Art. 1 del NDA
 * 
 * @package PINO\NDA\Core
 */
class CorrelatedPerson
{
    private string $id;
    private string $firstName;
    private string $lastName;
    private string $email;
    private string $role; // employee, consultant, agent, legal_advisor, tax_advisor, etc.
    private Party $party;
    private bool $hasNeedToKnow = false;
    private bool $hasAcknowledgedNDA = false;
    private ?DateTime $ndaAcknowledgmentDate = null;
    private ?DateTime $ndaSignatureDate = null;
    private bool $isActive = true;

    /**
     * Ruoli delle persone correlate
     */
    const ROLE_EMPLOYEE = 'employee';
    const ROLE_CONSULTANT = 'consultant';
    const ROLE_AGENT = 'agent';
    const ROLE_LEGAL_ADVISOR = 'legal_advisor';
    const ROLE_TAX_ADVISOR = 'tax_advisor';
    const ROLE_ACCOUNTANT = 'accountant';
    const ROLE_OTHER_ADVISOR = 'other_advisor';

    /**
     * Costruttore
     * 
     * @param string $firstName Nome
     * @param string $lastName Cognome
     * @param string $email Email
     * @param string $role Ruolo
     * @param Party $party Parte di appartenenza
     */
    public function __construct(
        string $firstName,
        string $lastName,
        string $email,
        string $role,
        Party $party
    ) {
        $this->id = $this->generateId();
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->email = $this->validateEmail($email);
        $this->role = $role;
        $this->party = $party;
    }

    /**
     * Attribuisce il need-to-know alla persona
     * Necessario per accedere alle informazioni riservate
     * 
     * @return void
     */
    public function grantNeedToKnow(): void
    {
        $this->hasNeedToKnow = true;
    }

    /**
     * Revoca il need-to-know
     * 
     * @return void
     */
    public function revokeNeedToKnow(): void
    {
        $this->hasNeedToKnow = false;
    }

    /**
     * Registra l'acknowledgment dell'NDA da parte della persona
     * Come richiesto dall'Art. 4 del NDA
     * 
     * @param DateTime|null $date
     * @return void
     */
    public function acknowledgeNDA(?DateTime $date = null): void
    {
        $this->hasAcknowledgedNDA = true;
        $this->ndaAcknowledgmentDate = $date ?? new DateTime();
    }

    /**
     * Registra la firma dell'NDA
     * 
     * @param DateTime|null $date
     * @return void
     */
    public function signNDA(?DateTime $date = null): void
    {
        $this->ndaSignatureDate = $date ?? new DateTime();
        // La firma implica anche l'acknowledgment
        if (!$this->hasAcknowledgedNDA) {
            $this->acknowledgeNDA($date);
        }
    }

    /**
     * Disattiva la persona (es. cessazione rapporto)
     * 
     * @return void
     */
    public function deactivate(): void
    {
        $this->isActive = false;
        $this->revokeNeedToKnow();
    }

    /**
     * Riattiva la persona
     * 
     * @return void
     */
    public function reactivate(): void
    {
        $this->isActive = true;
    }

    /**
     * Valida l'indirizzo email
     * 
     * @param string $email
     * @return string
     * @throws \InvalidArgumentException
     */
    private function validateEmail(string $email): string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("Email non valida: {$email}");
        }
        return strtolower($email);
    }

    /**
     * Genera ID univoco per la persona
     * 
     * @return string
     */
    private function generateId(): string
    {
        return 'CP-' . strtoupper(substr(uniqid(), -10));
    }

    /**
     * Ottiene il nome completo
     * 
     * @return string
     */
    public function getFullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    // Getters
    public function getId(): string { return $this->id; }
    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string { return $this->lastName; }
    public function getEmail(): string { return $this->email; }
    public function getRole(): string { return $this->role; }
    public function getParty(): Party { return $this->party; }
    public function hasNeedToKnow(): bool { return $this->hasNeedToKnow; }
    public function hasAcknowledgedNDA(): bool { return $this->hasAcknowledgedNDA; }
    public function getNdaAcknowledgmentDate(): ?DateTime { return $this->ndaAcknowledgmentDate; }
    public function getNdaSignatureDate(): ?DateTime { return $this->ndaSignatureDate; }
    public function isActive(): bool { return $this->isActive; }

    /**
     * Serializza la persona in array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->getFullName(),
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email,
            'role' => $this->role,
            'party' => $this->party->getCompanyName(),
            'has_need_to_know' => $this->hasNeedToKnow,
            'has_acknowledged_nda' => $this->hasAcknowledgedNDA,
            'nda_acknowledgment_date' => $this->ndaAcknowledgmentDate?->format('Y-m-d'),
            'nda_signature_date' => $this->ndaSignatureDate?->format('Y-m-d'),
            'is_active' => $this->isActive
        ];
    }
}
