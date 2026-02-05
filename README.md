# PINO NDA Library

Libreria PHP completa per la gestione di Accordi di Riservatezza (NDA) secondo il modello PINO API-GATEAPP.

## 📋 Caratteristiche

- ✅ Gestione completa del ciclo di vita degli accordi NDA
- ✅ Tracciamento informazioni riservate con classificazione per categoria
- ✅ Gestione persone correlate con need-to-know
- ✅ Sistema di violazioni e compliance
- ✅ Supporto D.Lgs. 231/2001 (Responsabilità Amministrativa)
- ✅ Generazione automatica documenti
- ✅ Statistiche e reporting
- ✅ API RESTful ready
- ✅ PSR-4 autoloading
- ✅ Validazione Partita IVA italiana

## 🚀 Installazione

```bash
composer require pino/nda-library
```

Oppure clona il repository:

```bash
git clone https://github.com/pino/nda-library.git
cd nda-library
composer install
```

## 📖 Utilizzo Base

### 1. Inizializzazione

```php
use PINO\NDA\Manager\NDAManager;
use PINO\NDA\Core\Party;
use PINO\NDA\Core\Project;

// Crea il manager
$manager = new NDAManager();
```

### 2. Creazione Cliente

```php
$client = new Party(
    'Acme Corporation S.r.l.',
    'Via Roma, 123',
    'Milano',
    'MI',
    '12345678901',  // P.IVA
    '987654',        // Numero registro imprese
    'Milano',        // CCIAA
    'Mario Rossi',   // Legale rappresentante
    Party::ROLE_RECEIVING
);
```

### 3. Creazione Progetto

```php
$project = new Project(
    "Integrazione API Web Service",
    "Interfacciamento con API per creazione anagrafiche e titoli di accesso"
);

// Aggiungi dettagli tecnici
$project->addTechnicalDetail('api_version', '2.0');
$project->addTechnicalDetail('authentication', 'OAuth 2.0');
```

### 4. Creazione e Firma Accordo

```php
// Crea accordo
$agreement = $manager->createAgreement($client, $project);

// Firma accordo
$manager->signAgreement($agreement->getId());

echo "Accordo firmato: {$agreement->getId()}\n";
echo "Scadenza: {$agreement->getExpirationDate()->format('d/m/Y')}\n";
```

### 5. Gestione Informazioni Riservate

```php
use PINO\NDA\Core\ConfidentialInformation;

$info = new ConfidentialInformation(
    'Architettura API',
    'Documentazione tecnica completa delle API',
    ConfidentialInformation::CATEGORY_TECHNICAL,
    ConfidentialInformation::FORMAT_ELECTRONIC,
    Party::createPINO()
);

// Aggiungi all'accordo
$manager->addConfidentialInfo($agreement->getId(), $info);
```

### 6. Persone Correlate

```php
use PINO\NDA\Core\CorrelatedPerson;

$developer = new CorrelatedPerson(
    'Luigi',
    'Bianchi',
    'l.bianchi@acme.it',
    CorrelatedPerson::ROLE_EMPLOYEE,
    $client
);

// Autorizza accesso
$developer->grantNeedToKnow();
$developer->acknowledgeNDA();

// Aggiungi come destinatario
$info->addRecipient($developer);
```

### 7. Gestione Violazioni

```php
use PINO\NDA\Core\Violation;

$violation = new Violation(
    $agreement,
    Violation::TYPE_UNAUTHORIZED_DISCLOSURE,
    'Divulgazione non autorizzata su forum pubblico',
    Violation::SEVERITY_HIGH,
    $client
);

// Registra violazione
$manager->reportViolation($agreement->getId(), $violation);

// Gestisci ciclo di vita
$violation->startInvestigation();
$violation->confirm(5000.00); // Danno stimato
$violation->resolve('Risolto tramite azione legale');
```

### 8. Compliance D.Lgs. 231/2001

```php
use PINO\NDA\Compliance\Compliance231;

$compliance = new Compliance231($client);

// Adotta modello 231
$compliance->adoptModel231(
    new DateTime('2024-01-01'),
    'https://www.acme.it/modello-231',
    'odv@acme.it'
);

// Registra soggetti
$compliance->addApicalSubject($developer);
$compliance->recordTrainingCompletion(
    $developer->getId(), 
    Compliance231::SUBJECT_TYPE_APICAL
);

// Verifica compliance
$check = $compliance->checkCompliance();
if (!$check['is_compliant']) {
    print_r($check['issues']);
}
```

### 9. Generazione Documenti

```php
use PINO\NDA\Generator\DocumentGenerator;

$generator = new DocumentGenerator('./templates', './output');

// Genera NDA
$file = $generator->generateNDADocument($agreement);
echo "Documento: {$file}\n";

// Genera report violazioni
$report = $generator->generateViolationReport($agreement);
```

### 10. Statistiche

```php
$stats = $manager->generateStatistics();

echo "Accordi attivi: {$stats['active_agreements']}\n";
echo "Violazioni totali: {$stats['total_violations']}\n";
echo "Violazioni critiche: {$stats['critical_violations']}\n";
```

## 📁 Struttura del Progetto

```
NDALibrary/
├── src/
│   ├── Core/
│   │   ├── NDAgreement.php          # Classe principale accordo
│   │   ├── Party.php                # Gestione parti
│   │   ├── Project.php              # Gestione progetti
│   │   ├── ConfidentialInformation.php
│   │   ├── CorrelatedPerson.php
│   │   └── Violation.php
│   ├── Compliance/
│   │   └── Compliance231.php        # D.Lgs. 231/2001
│   ├── Manager/
│   │   └── NDAManager.php           # Manager centralizzato
│   └── Generator/
│       └── DocumentGenerator.php    # Generazione documenti
├── example.php                       # Esempio completo
├── composer.json
└── README.md
```

## 🔧 Configurazione

### Autoloading

La libreria usa PSR-4 autoloading. Dopo `composer install`, includi semplicemente:

```php
require_once __DIR__ . '/vendor/autoload.php';
```

## 📊 Classi Principali

### NDAgreement
Gestisce l'intero ciclo di vita dell'accordo NDA:
- Creazione e firma
- Durata (24 mesi) e confidenzialità estesa (5 anni)
- Stati: draft, active, expired, terminated
- Tracciamento informazioni riservate
- Registro violazioni

### Party
Rappresenta le parti dell'accordo:
- Validazione P.IVA italiana
- Factory method per PINO
- Gestione persone correlate
- Ruoli: proprietaria/destinataria

### ConfidentialInformation
Gestisce informazioni riservate:
- Categorie: financial, technical, commercial, client_data, knowhow
- Formati: written, oral, electronic, magnetic, etc.
- Esclusioni previste da Art.1 NDA
- Tracciamento destinatari autorizzati

### Violation
Sistema completo di gestione violazioni:
- Tipi: disclosure, unauthorized_use, failure_to_return, etc.
- Gravità: low, medium, high, critical
- Stati: reported, under_investigation, confirmed, resolved
- Evidenze e stima danni

### Compliance231
Conformità D.Lgs. 231/2001:
- Modello organizzativo
- Soggetti apicali/sottoposti
- Formazione
- Segnalazioni OdV
- Procedimenti penali

## 🎯 Casi d'Uso

### Scenario 1: Nuovo Progetto API
```php
$manager = new NDAManager();
$client = new Party(/* ... */);
$project = new Project("API Integration");
$agreement = $manager->createAgreement($client, $project);
$manager->signAgreement($agreement->getId());
```

### Scenario 2: Condivisione Documenti Riservati
```php
$doc = new ConfidentialInformation(
    'Specifiche API',
    'Documentazione tecnica completa',
    ConfidentialInformation::CATEGORY_TECHNICAL,
    ConfidentialInformation::FORMAT_ELECTRONIC,
    Party::createPINO()
);

$developer->grantNeedToKnow();
$doc->addRecipient($developer);
$manager->addConfidentialInfo($agreementId, $doc);
```

### Scenario 3: Gestione Violazione
```php
$violation = new Violation($agreement, /* ... */);
$violation->setViolator($person);
$violation->addEvidence('email', 'Email con allegato riservato');
$manager->reportViolation($agreementId, $violation);
$violation->startInvestigation();
```

## 🔒 Sicurezza

- Validazione rigorosa P.IVA
- Tracciamento need-to-know per accesso informazioni
- Acknowledgment obbligatorio NDA
- Protezione whistleblower (Art. 9)
- Evidenze timestampate

## 📋 Requisiti

- PHP >= 8.0
- Composer
- Estensioni: json, mbstring

## 🧪 Testing

```bash
composer test
```

## 📄 Licenza

MIT License

## 🤝 Supporto

Per supporto: info@pino.it

## 📝 Note Legali

Questa libreria implementa il modello NDA PINO API-GATEAPP. 
Il documento è disciplinato dalla legge italiana con competenza esclusiva del Foro di Milano.

## 🔄 Changelog

### v1.0.0 (2025-02-05)
- Release iniziale
- Supporto completo NDA PINO
- Compliance D.Lgs. 231/2001
- Generazione documenti
- Sistema violazioni

## 👥 Autori

**PINO S.r.l.**
- Via Mario Idiomi n.10/o, Milano
- P.IVA: 05950330968
