<?php

namespace PINO\NDA\Core;

/**
 * Rappresenta una parte dell'accordo NDA (PINO o CLIENT)
 * 
 * @package PINO\NDA\Core
 */
class Party
{
    private string $companyName;
    private string $legalAddress;
    private string $city;
    private string $province;
    private string $vatNumber;
    private string $registrationNumber;
    private string $chamberOfCommerce;
    private string $legalRepresentative;
    private string $role; // 'proprietary' o 'receiving'
    private array $correlatedPersons = [];

    /**
     * Tipo di parte: proprietaria
     */
    const ROLE_PROPRIETARY = 'proprietary';

    /**
     * Tipo di parte: destinataria
     */
    const ROLE_RECEIVING = 'receiving';

    /**
     * Costruttore
     * 
     * @param string $companyName Nome della società
     * @param string $legalAddress Indirizzo sede legale
     * @param string $city Città
     * @param string $province Provincia
     * @param string $vatNumber Partita IVA
     * @param string $registrationNumber Numero iscrizione registro imprese
     * @param string $chamberOfCommerce Camera di Commercio
     * @param string $legalRepresentative Nome legale rappresentante
     * @param string $role Ruolo (proprietary/receiving)
     */
    public function __construct(
        string $companyName,
        string $legalAddress,
        string $city,
        string $province,
        string $vatNumber,
        string $registrationNumber,
        string $chamberOfCommerce,
        string $legalRepresentative,
        string $role = self::ROLE_RECEIVING
    ) {
        $this->companyName = $companyName;
        $this->legalAddress = $legalAddress;
        $this->city = $city;
        $this->province = $province;
        $this->vatNumber = $this->validateVatNumber($vatNumber);
        $this->registrationNumber = $registrationNumber;
        $this->chamberOfCommerce = $chamberOfCommerce;
        $this->legalRepresentative = $legalRepresentative;
        
        if (!in_array($role, [self::ROLE_PROPRIETARY, self::ROLE_RECEIVING])) {
            throw new \InvalidArgumentException("Ruolo non valido: {$role}");
        }
        $this->role = $role;
    }

    /**
     * Factory method per creare PINO come parte proprietaria
     * 
     * @return self
     */
    public static function createPINO(): self
    {
        return new self(
            'PINOSoft S.r.l.',
            'Via Matteotti, 4',
            'Rodano',
            'MI',
            '00000000000000',
            '1234567',
            'Milano',
            'Silvestro Di Pietro',
            self::ROLE_PROPRIETARY
        );
    }

    /**
     * Aggiunge una persona correlata (dipendente, consulente, ecc.)
     * 
     * @param CorrelatedPerson $person
     * @return void
     */
    public function addCorrelatedPerson(CorrelatedPerson $person): void
    {
        $this->correlatedPersons[] = $person;
    }

    /**
     * Rimuove una persona correlata
     * 
     * @param string $personId
     * @return bool
     */
    public function removeCorrelatedPerson(string $personId): bool
    {
        foreach ($this->correlatedPersons as $key => $person) {
            if ($person->getId() === $personId) {
                unset($this->correlatedPersons[$key]);
                $this->correlatedPersons = array_values($this->correlatedPersons);
                return true;
            }
        }
        return false;
    }

    /**
     * Ottiene tutte le persone correlate
     * 
     * @return array
     */
    public function getCorrelatedPersons(): array
    {
        return $this->correlatedPersons;
    }

    /**
     * Valida la Partita IVA italiana
     * 
     * @param string $vatNumber
     * @return string
     * @throws \InvalidArgumentException
     */
    private function validateVatNumber(string $vatNumber): string
    {
        $vatNumber = preg_replace('/[^0-9]/', '', $vatNumber);
        
        if (strlen($vatNumber) !== 11) {
            throw new \InvalidArgumentException("Partita IVA non valida: deve essere di 11 cifre");
        }
        
        return $vatNumber;
    }

    /**
     * Verifica se la parte è proprietaria
     * 
     * @return bool
     */
    public function isProprietary(): bool
    {
        return $this->role === self::ROLE_PROPRIETARY;
    }

    /**
     * Verifica se la parte è destinataria
     * 
     * @return bool
     */
    public function isReceiving(): bool
    {
        return $this->role === self::ROLE_RECEIVING;
    }

    // Getters
    public function getCompanyName(): string { return $this->companyName; }
    public function getLegalAddress(): string { return $this->legalAddress; }
    public function getCity(): string { return $this->city; }
    public function getProvince(): string { return $this->province; }
    public function getVatNumber(): string { return $this->vatNumber; }
    public function getRegistrationNumber(): string { return $this->registrationNumber; }
    public function getChamberOfCommerce(): string { return $this->chamberOfCommerce; }
    public function getLegalRepresentative(): string { return $this->legalRepresentative; }
    public function getRole(): string { return $this->role; }

    /**
     * Ottiene l'indirizzo completo formattato
     * 
     * @return string
     */
    public function getFullAddress(): string
    {
        return sprintf(
            "%s, %s (%s)",
            $this->legalAddress,
            $this->city,
            $this->province
        );
    }

    /**
     * Serializza la parte in array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'company_name' => $this->companyName,
            'legal_address' => $this->legalAddress,
            'city' => $this->city,
            'province' => $this->province,
            'vat_number' => $this->vatNumber,
            'registration_number' => $this->registrationNumber,
            'chamber_of_commerce' => $this->chamberOfCommerce,
            'legal_representative' => $this->legalRepresentative,
            'role' => $this->role,
            'full_address' => $this->getFullAddress(),
            'correlated_persons_count' => count($this->correlatedPersons)
        ];
    }
}
