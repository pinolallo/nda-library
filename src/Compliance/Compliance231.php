<?php

namespace PINO\NDA\Compliance;

use PINO\NDA\Core\Party;
use PINO\NDA\Core\CorrelatedPerson;
use DateTime;

/**
 * Gestisce la conformità al D.Lgs. 231/2001
 * Come previsto dall'Art. 9 del NDA
 * 
 * @package PINO\NDA\Compliance
 */
class Compliance231
{
    private Party $party;
    private bool $hasModel231 = false;
    private ?DateTime $modelAdoptionDate = null;
    private string $ethicalCodeUrl;
    private string $supervisionBodyEmail;
    private array $apicalSubjects = []; // Soggetti Apicali (Art. 5, comma 1, lett. a)
    private array $subordinateSubjects = []; // Soggetti Sottoposti (Art. 5, comma 1, lett. b)
    private array $criminalProceedings = [];
    private array $reportedViolations = [];

    /**
     * Tipi di soggetti secondo il Decreto 231
     */
    const SUBJECT_TYPE_APICAL = 'apical'; // Amministratori, dirigenti
    const SUBJECT_TYPE_SUBORDINATE = 'subordinate'; // Dipendenti, collaboratori

    /**
     * Costruttore
     * 
     * @param Party $party Parte soggetta a controllo 231
     */
    public function __construct(Party $party)
    {
        $this->party = $party;
        
        // Valori di default per PINO
        if ($party->getCompanyName() === 'PINO srl') {
            $this->hasModel231 = true;
            $this->ethicalCodeUrl = 'https://www.gateapp.onenet';
            $this->supervisionBodyEmail = 'odv@gateapp.onenet'; // Esempio
        }
    }

    /**
     * Registra l'adozione del Modello 231
     * 
     * @param DateTime $adoptionDate
     * @param string $ethicalCodeUrl
     * @param string $supervisionBodyEmail
     * @return void
     */
    public function adoptModel231(
        DateTime $adoptionDate,
        string $ethicalCodeUrl,
        string $supervisionBodyEmail
    ): void {
        $this->hasModel231 = true;
        $this->modelAdoptionDate = $adoptionDate;
        $this->ethicalCodeUrl = $ethicalCodeUrl;
        $this->supervisionBodyEmail = $supervisionBodyEmail;
    }

    /**
     * Aggiunge un soggetto apicale
     * 
     * @param CorrelatedPerson $person
     * @return void
     */
    public function addApicalSubject(CorrelatedPerson $person): void
    {
        $this->apicalSubjects[] = [
            'person' => $person,
            'registration_date' => new DateTime(),
            'training_completed' => false,
            'last_training_date' => null
        ];
    }

    /**
     * Aggiunge un soggetto sottoposto
     * 
     * @param CorrelatedPerson $person
     * @return void
     */
    public function addSubordinateSubject(CorrelatedPerson $person): void
    {
        $this->subordinateSubjects[] = [
            'person' => $person,
            'registration_date' => new DateTime(),
            'training_completed' => false,
            'last_training_date' => null
        ];
    }

    /**
     * Registra il completamento della formazione 231
     * 
     * @param string $personId
     * @param string $subjectType
     * @return bool
     */
    public function recordTrainingCompletion(string $personId, string $subjectType): bool
    {
        $subjects = $subjectType === self::SUBJECT_TYPE_APICAL? $this->apicalSubjects:$this->subordinateSubjects;
        foreach ($subjects as &$subject) {
            if ($subject['person']->getId() === $personId) {
                $subject['training_completed'] = true;
                $subject['last_training_date'] = new DateTime();
                return true;
            }
        }
        
        return false;
    }

    /**
     * Segnala una violazione del Modello 231 all'Organismo di Vigilanza
     * 
     * @param string $description Descrizione della violazione
     * @param CorrelatedPerson|null $reporter Chi segnala
     * @param CorrelatedPerson|null $alleged Presunto responsabile
     * @return string Report ID
     */
    public function reportViolation(
        string $description,
        ?CorrelatedPerson $reporter = null,
        ?CorrelatedPerson $alleged = null
    ): string {
        $reportId = 'REP231-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        
        $this->reportedViolations[] = [
            'id' => $reportId,
            'description' => $description,
            'reporter' => $reporter,
            'alleged_violator' => $alleged,
            'report_date' => new DateTime(),
            'status' => 'pending_investigation',
            'whistleblower_protected' => true // Art. 9 - protezione segnalante
        ];

        // In una implementazione reale, invierebbe email all'OdV
        // $this->sendToSupervisionBody($reportId, $description);

        return $reportId;
    }

    /**
     * Registra un procedimento penale secondo il Decreto 231
     * 
     * @param string $description Descrizione del procedimento
     * @param DateTime $startDate Data inizio
     * @param array $involvedSubjects Soggetti coinvolti
     * @return void
     */
    public function recordCriminalProceeding(
        string $description,
        DateTime $startDate,
        array $involvedSubjects = []
    ): void {
        $this->criminalProceedings[] = [
            'description' => $description,
            'start_date' => $startDate,
            'involved_subjects' => $involvedSubjects,
            'status' => 'ongoing',
            'registration_date' => new DateTime()
        ];
    }

    /**
     * Verifica se ci sono procedimenti penali attivi
     * 
     * @return bool
     */
    public function hasActiveCriminalProceedings(): bool
    {
        foreach ($this->criminalProceedings as $proceeding) {
            if ($proceeding['status'] === 'ongoing') {
                return true;
            }
        }
        return false;
    }

    /**
     * Verifica la conformità al Modello 231
     * 
     * @return array Risultati della verifica
     */
    public function checkCompliance(): array
    {
        $issues = [];

        if (!$this->hasModel231) {
            $issues[] = 'Modello 231 non adottato';
        }

        if ($this->hasActiveCriminalProceedings()) {
            $issues[] = 'Procedimenti penali attivi secondo Decreto 231';
        }

        // Verifica formazione soggetti
        $untrainedApical = 0;
        foreach ($this->apicalSubjects as $subject) {
            if (!$subject['training_completed']) {
                $untrainedApical++;
            }
        }

        $untrainedSubordinate = 0;
        foreach ($this->subordinateSubjects as $subject) {
            if (!$subject['training_completed']) {
                $untrainedSubordinate++;
            }
        }

        if ($untrainedApical > 0) {
            $issues[] = "{$untrainedApical} soggetti apicali senza formazione 231";
        }

        if ($untrainedSubordinate > 0) {
            $issues[] = "{$untrainedSubordinate} soggetti sottoposti senza formazione 231";
        }

        return [
            'is_compliant' => empty($issues),
            'has_model_231' => $this->hasModel231,
            'issues' => $issues,
            'apical_subjects_count' => count($this->apicalSubjects),
            'subordinate_subjects_count' => count($this->subordinateSubjects),
            'active_criminal_proceedings' => $this->hasActiveCriminalProceedings(),
            'reported_violations_count' => count($this->reportedViolations)
        ];
    }

    // Getters
    public function getParty(): Party { return $this->party; }
    public function hasModel231(): bool { return $this->hasModel231; }
    public function getModelAdoptionDate(): ?DateTime { return $this->modelAdoptionDate; }
    public function getEthicalCodeUrl(): string { return $this->ethicalCodeUrl; }
    public function getSupervisionBodyEmail(): string { return $this->supervisionBodyEmail; }
    public function getApicalSubjects(): array { return $this->apicalSubjects; }
    public function getSubordinateSubjects(): array { return $this->subordinateSubjects; }
    public function getCriminalProceedings(): array { return $this->criminalProceedings; }
    public function getReportedViolations(): array { return $this->reportedViolations; }

    /**
     * Serializza i dati di compliance in array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return [
            'party' => $this->party->getCompanyName(),
            'has_model_231' => $this->hasModel231,
            'model_adoption_date' => $this->modelAdoptionDate?->format('Y-m-d'),
            'ethical_code_url' => $this->ethicalCodeUrl,
            'supervision_body_email' => $this->supervisionBodyEmail,
            'apical_subjects_count' => count($this->apicalSubjects),
            'subordinate_subjects_count' => count($this->subordinateSubjects),
            'criminal_proceedings_count' => count($this->criminalProceedings),
            'reported_violations_count' => count($this->reportedViolations),
            'compliance_check' => $this->checkCompliance()
        ];
    }
}
