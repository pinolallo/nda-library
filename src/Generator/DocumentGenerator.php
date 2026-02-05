<?php

namespace PINO\NDA\Generator;

use PINO\NDA\Core\NDAgreement;

/**
 * Generatore di documenti NDA in formato PDF
 * 
 * @package PINO\NDA\Generator
 */
class DocumentGenerator
{
    private string $templatePath;
    private string $outputPath;

    /**
     * Costruttore
     * 
     * @param string $templatePath Percorso dei template
     * @param string $outputPath Percorso output documenti
     */
    public function __construct(string $templatePath = './templates', string $outputPath = './output')
    {
        $this->templatePath = rtrim($templatePath, '/');
        $this->outputPath = rtrim($outputPath, '/');
        
        if (!is_dir($this->outputPath)) {
            mkdir($this->outputPath, 0755, true);
        }
    }

    /**
     * Genera il documento NDA completo
     * 
     * @param NDAgreement $agreement
     * @return string Percorso del file generato
     */
    public function generateNDADocument(NDAgreement $agreement): string
    {
        $content = $this->buildNDAContent($agreement);
        $filename = $this->generateFilename($agreement);
        
        // In una implementazione reale, useresti una libreria come TCPDF o mPDF
        // Per ora generiamo un file di testo formattato
        file_put_contents($this->outputPath . '/' . $filename, $content);
        
        return $this->outputPath . '/' . $filename;
    }

    /**
     * Genera il contenuto del documento NDA
     * 
     * @param NDAgreement $agreement
     * @return string
     */
    private function buildNDAContent(NDAgreement $agreement): string
    {
        $pino = $agreement->getProprietaryParty();
        $client = $agreement->getReceivingParty();
        $project = $agreement->getProject();
        
        $content = <<<EOT
================================================================================
ACCORDO DI RISERVATEZZA (NDA)
================================================================================

TRA

{$pino->getCompanyName()}
con sede in {$pino->getFullAddress()}
P.IVA {$pino->getVatNumber()}
Numero di iscrizione al Registro delle Imprese di {$pino->getChamberOfCommerce()}: {$pino->getRegistrationNumber()}
in persona del suo legale rappresentante {$pino->getLegalRepresentative()}
(di seguito "PINO" o "Parte Proprietaria")

E

{$client->getCompanyName()}
con sede legale in {$client->getFullAddress()}
P.IVA {$client->getVatNumber()}
iscritta alla CCIAA di {$client->getChamberOfCommerce()} con numero {$client->getRegistrationNumber()}
in persona del suo legale rappresentante {$client->getLegalRepresentative()}
(di seguito, "Parte Destinataria" o "CLIENT")

di seguito denominate, congiuntamente, le "Parti" e, disgiuntamente, la "Parte".

================================================================================
PREMESSO
================================================================================

a) che le Parti intendono stipulare un contratto per lo svolgimento di attività
   di {$project->getName()}: {$project->getDescription()}
   (di seguito, "Progetto");

b) che al fine di cui sopra, è necessario che le Parti mettano a disposizione
   le rispettive informazioni che rivestono carattere di riservatezza e,
   pertanto, risulta essenziale che esse siano trattate con un livello di
   massima confidenzialità da parte di entrambe le Parti;

c) che il medesimo livello di confidenzialità dovrà essere garantito non
   soltanto alle informazioni immediatamente fruibili, ma anche a tutte quelle
   informazioni che le Parti dovessero acquisire nel corso dell'eventuale
   sviluppo del Progetto.

================================================================================
ARTICOLO 1 - DEFINIZIONI
================================================================================

Le Parti riconoscono ai termini specificati nel presente articolo il seguente
significato:

Informazioni Riservate: tutte le informazioni comunicate, gli archivi, i
documenti scambiati, sia prima che dopo la data di stipula del presente
Accordo, dalle Parti o da una delle Persone Correlate alle stesse, sia
oralmente che per iscritto, o raccolte attraverso esame e indipendentemente
dal fatto che siano o meno identificate come confidenziali.

Devono intendersi escluse dalle Informazioni Riservate solo quelle informazioni
che:
a) sono già disponibili alla generalità del pubblico
b) divengano disponibili su base non confidenziale
c) sono elaborate indipendentemente
d) sono espressamente qualificate come non riservate
e) debbano essere comunicate per obbligo di legge

================================================================================
ARTICOLO 2 - DURATA
================================================================================

Il presente Accordo entrerà in vigore alla data della sua sottoscrizione e
regolerà lo scambio di Informazioni Riservate tra le Parti per un periodo di
ventiquattro (24) mesi a decorrere da tale data.

Gli obblighi di confidenzialità e riservatezza scaturenti dal presente Accordo
sopravvivranno per un periodo di ulteriori cinque (5) anni.

================================================================================
INFORMAZIONI ACCORDO
================================================================================

ID Accordo: {$agreement->getId()}
Data Firma: {$this->formatDate($agreement->getSignatureDate())}
Data Scadenza: {$this->formatDate($agreement->getExpirationDate())}
Scadenza Confidenzialità: {$this->formatDate($agreement->getConfidentialityExpirationDate())}
Stato: {$this->translateStatus($agreement->getStatus())}

ID Progetto: {$project->getId()}
Tipo Progetto: {$project->getType()}

================================================================================

Milano, {$this->formatDate($agreement->getSignatureDate())}

Letto, confermato e sottoscritto dalle Parti:

PINO S.r.l.                              {$client->getCompanyName()}

Amministratore Delegato                  Amministratore Delegato
{$pino->getLegalRepresentative()}        {$client->getLegalRepresentative()}

_________________________               _________________________
       (firma)                                  (firma)

================================================================================
Documento generato automaticamente tramite PINO NDA Library
Data generazione: {$this->formatDate(new \DateTime())}
================================================================================

EOT;

        return $content;
    }

    /**
     * Genera nome file per l'accordo
     * 
     * @param NDAgreement $agreement
     * @return string
     */
    private function generateFilename(NDAgreement $agreement): string
    {
        $client = $agreement->getReceivingParty();
        $clientName = preg_replace('/[^a-zA-Z0-9]/', '_', $client->getCompanyName());
        $date = date('Y-m-d');
        
        return "NDA_{$clientName}_{$date}_{$agreement->getId()}.txt";
    }

    /**
     * Formatta una data
     * 
     * @param \DateTime|null $date
     * @return string
     */
    private function formatDate(?\DateTime $date): string
    {
        if (!$date) {
            return 'N/A';
        }
        
        return $date->format('d/m/Y');
    }

    /**
     * Traduce lo stato dell'accordo
     * 
     * @param string $status
     * @return string
     */
    private function translateStatus(string $status): string
    {
        $translations = [
            NDAgreement::STATUS_DRAFT => 'Bozza',
            NDAgreement::STATUS_ACTIVE => 'Attivo',
            NDAgreement::STATUS_EXPIRED => 'Scaduto',
            NDAgreement::STATUS_TERMINATED => 'Terminato'
        ];
        
        return $translations[$status] ?? $status;
    }

    /**
     * Genera report violazioni
     * 
     * @param NDAgreement $agreement
     * @return string
     */
    public function generateViolationReport(NDAgreement $agreement): string
    {
        $violations = $agreement->getViolations();
        
        if (empty($violations)) {
            return "Nessuna violazione registrata per l'accordo {$agreement->getId()}";
        }

        $content = "REPORT VIOLAZIONI - Accordo {$agreement->getId()}\n";
        $content .= str_repeat("=", 80) . "\n\n";
        
        foreach ($violations as $violation) {
            $content .= "ID Violazione: {$violation->getId()}\n";
            $content .= "Tipo: {$violation->getType()}\n";
            $content .= "Gravità: {$violation->getSeverity()}\n";
            $content .= "Data Rilevazione: {$this->formatDate($violation->getDetectionDate())}\n";
            $content .= "Parte Violante: {$violation->getViolatingParty()->getCompanyName()}\n";
            $content .= "Descrizione: {$violation->getDescription()}\n";
            $content .= "Stato: {$violation->getStatus()}\n";
            $content .= "Richiede Azione Legale: " . ($violation->requiresLegalAction() ? 'Sì' : 'No') . "\n";
            
            if ($violation->getEstimatedDamage()) {
                $content .= "Danno Stimato: €" . number_format($violation->getEstimatedDamage(), 2, ',', '.') . "\n";
            }
            
            $content .= str_repeat("-", 80) . "\n\n";
        }
        
        return $content;
    }
}
