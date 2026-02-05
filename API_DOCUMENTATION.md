# API REST - PINO NDA Library

Documentazione completa delle API REST per la gestione degli accordi NDA.

## Base URL

```
http://your-domain.com/api.php
```

## Autenticazione

Attualmente non implementata. In produzione, usa JWT o OAuth 2.0.

## Endpoints

### 1. Health Check

Verifica stato del servizio.

**Endpoint:** `GET /api/health`

**Risposta:**
```json
{
  "success": true,
  "status": "healthy",
  "version": "1.0.0",
  "timestamp": "2025-02-05T10:30:00+00:00"
}
```

---

### 2. Lista Accordi

Recupera tutti gli accordi NDA.

**Endpoint:** `GET /api/agreements`

**Risposta:**
```json
{
  "success": true,
  "data": [
    {
      "id": "NDA-2025-abc123",
      "proprietary_party": { ... },
      "receiving_party": { ... },
      "project": { ... },
      "signature_date": "2025-02-05",
      "expiration_date": "2027-02-05",
      "status": "active",
      "is_valid": true
    }
  ],
  "count": 1
}
```

---

### 3. Accordi Attivi

Recupera solo accordi attualmente validi.

**Endpoint:** `GET /api/agreements/active`

**Risposta:**
```json
{
  "success": true,
  "data": [ ... ]
}
```

---

### 4. Dettaglio Accordo

Recupera informazioni dettagliate di un accordo specifico.

**Endpoint:** `GET /api/agreements/{id}`

**Parametri URL:**
- `id` (string): ID dell'accordo

**Risposta:**
```json
{
  "success": true,
  "data": {
    "id": "NDA-2025-abc123",
    "proprietary_party": {
      "company_name": "PINO srl",
      "vat_number": "05950330968",
      "legal_representative": "Matteo Zanoni"
    },
    "receiving_party": {
      "company_name": "Acme Corporation S.r.l.",
      "vat_number": "12345678901"
    },
    "project": {
      "id": "PRJ-20250205-ABC123",
      "name": "Integrazione API Web Service",
      "status": "planned"
    },
    "signature_date": "2025-02-05",
    "expiration_date": "2027-02-05",
    "confidentiality_expiration_date": "2032-02-05",
    "status": "active",
    "is_valid": true,
    "violations_count": 0
  }
}
```

**Errori:**
- `404`: Accordo non trovato

---

### 5. Crea Accordo

Crea un nuovo accordo NDA.

**Endpoint:** `POST /api/agreements`

**Body:**
```json
{
  "client": {
    "company_name": "Acme Corporation S.r.l.",
    "legal_address": "Via Roma, 123",
    "city": "Milano",
    "province": "MI",
    "vat_number": "12345678901",
    "registration_number": "987654",
    "chamber_of_commerce": "Milano",
    "legal_representative": "Mario Rossi"
  },
  "project": {
    "name": "Integrazione API Web Service",
    "description": "Interfacciamento API per anagrafiche"
  },
  "auto_sign": false
}
```

**Risposta:**
```json
{
  "success": true,
  "message": "Accordo creato con successo",
  "data": { ... }
}
```

**HTTP Status:** `201 Created`

---

### 6. Firma Accordo

Firma un accordo esistente.

**Endpoint:** `POST /api/agreements/{id}/sign`

**Parametri URL:**
- `id` (string): ID dell'accordo

**Risposta:**
```json
{
  "success": true,
  "message": "Accordo firmato con successo",
  "data": { ... }
}
```

**Errori:**
- `404`: Accordo non trovato
- `400`: Accordo già firmato o stato non valido

---

### 7. Aggiungi Informazione Riservata

Aggiunge un'informazione riservata a un accordo.

**Endpoint:** `POST /api/agreements/{id}/confidential-info`

**Parametri URL:**
- `id` (string): ID dell'accordo

**Body:**
```json
{
  "title": "Architettura API PINO",
  "description": "Documentazione completa dell'architettura",
  "category": "technical",
  "format": "electronic"
}
```

**Categorie disponibili:**
- `financial`
- `technical`
- `commercial`
- `client_data`
- `business_model`
- `knowhow`
- `other`

**Formati disponibili:**
- `written`
- `oral`
- `graphic`
- `visual`
- `magnetic`
- `electronic`

**Risposta:**
```json
{
  "success": true,
  "message": "Informazione riservata aggiunta",
  "data": {
    "id": "CI-20250205-ABCD1234",
    "title": "Architettura API PINO",
    "category": "technical",
    "is_confidential": true
  }
}
```

**HTTP Status:** `201 Created`

---

### 8. Segnala Violazione

Segnala una violazione dell'accordo NDA.

**Endpoint:** `POST /api/agreements/{id}/violations`

**Parametri URL:**
- `id` (string): ID dell'accordo

**Body:**
```json
{
  "type": "unauthorized_disclosure",
  "description": "Divulgazione non autorizzata su forum pubblico",
  "severity": "high",
  "estimated_damage": 5000.00
}
```

**Tipi violazione:**
- `unauthorized_disclosure`
- `unauthorized_use`
- `unauthorized_copy`
- `unauthorized_distribution`
- `failure_to_return`
- `failure_to_destroy`
- `breach_of_231`

**Livelli gravità:**
- `low`
- `medium`
- `high`
- `critical`

**Risposta:**
```json
{
  "success": true,
  "message": "Violazione segnalata",
  "data": {
    "id": "VIO-20250205-ABC12345",
    "type": "unauthorized_disclosure",
    "severity": "high",
    "status": "reported",
    "requires_legal_action": true
  }
}
```

**HTTP Status:** `201 Created`

---

### 9. Lista Violazioni

Recupera tutte le violazioni di un accordo.

**Endpoint:** `GET /api/agreements/{id}/violations`

**Parametri URL:**
- `id` (string): ID dell'accordo

**Risposta:**
```json
{
  "success": true,
  "data": [
    {
      "id": "VIO-20250205-ABC12345",
      "type": "unauthorized_disclosure",
      "severity": "high",
      "detection_date": "2025-02-05 14:30:00",
      "status": "confirmed",
      "estimated_damage": 5000.00
    }
  ],
  "count": 1
}
```

---

### 10. Statistiche

Recupera statistiche complessive del sistema.

**Endpoint:** `GET /api/statistics`

**Risposta:**
```json
{
  "success": true,
  "data": {
    "total_agreements": 10,
    "active_agreements": 7,
    "expired_agreements": 2,
    "draft_agreements": 1,
    "total_parties": 11,
    "total_projects": 10,
    "total_violations": 3,
    "critical_violations": 1,
    "agreements_with_violations": 2
  }
}
```

---

### 11. Cerca Accordi

Cerca accordi per nome cliente.

**Endpoint:** `GET /api/search?client={nome}`

**Query Parameters:**
- `client` (string): Nome o parte del nome del cliente

**Esempio:**
```
GET /api/search?client=Acme
```

**Risposta:**
```json
{
  "success": true,
  "data": [ ... ],
  "count": 2
}
```

---

### 12. Termina Accordo

Termina un accordo prima della scadenza naturale.

**Endpoint:** `DELETE /api/agreements/{id}`

**Parametri URL:**
- `id` (string): ID dell'accordo

**Body (opzionale):**
```json
{
  "reason": "Progetto concluso anticipatamente"
}
```

**Risposta:**
```json
{
  "success": true,
  "message": "Accordo terminato",
  "data": {
    "id": "NDA-2025-abc123",
    "status": "terminated"
  }
}
```

---

## Codici di Stato HTTP

- `200 OK`: Richiesta completata con successo
- `201 Created`: Risorsa creata con successo
- `400 Bad Request`: Parametri mancanti o non validi
- `404 Not Found`: Risorsa non trovata
- `500 Internal Server Error`: Errore del server

## Formato Errori

Tutti gli errori seguono questo formato:

```json
{
  "error": "Descrizione dell'errore"
}
```

## Esempi di Utilizzo

### cURL

**Creare un accordo:**
```bash
curl -X POST http://localhost/api.php/api/agreements \
  -H "Content-Type: application/json" \
  -d '{
    "client": {
      "company_name": "Acme S.r.l.",
      "legal_address": "Via Roma, 1",
      "city": "Milano",
      "province": "MI",
      "vat_number": "12345678901",
      "registration_number": "123456",
      "chamber_of_commerce": "Milano",
      "legal_representative": "Mario Rossi"
    },
    "auto_sign": true
  }'
```

**Recuperare statistiche:**
```bash
curl http://localhost/api.php/api/statistics
```

### JavaScript (Fetch)

```javascript
// Crea accordo
const response = await fetch('/api.php/api/agreements', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    client: {
      company_name: 'Acme S.r.l.',
      legal_address: 'Via Roma, 1',
      city: 'Milano',
      province: 'MI',
      vat_number: '12345678901',
      registration_number: '123456',
      chamber_of_commerce: 'Milano',
      legal_representative: 'Mario Rossi'
    },
    auto_sign: true
  })
});

const data = await response.json();
console.log(data);

// Recupera accordi attivi
const activeAgreements = await fetch('/api.php/api/agreements/active')
  .then(r => r.json());
```

### PHP

```php
// Usa la libreria direttamente (senza API REST)
require_once 'vendor/autoload.php';

use PINO\NDA\Manager\NDAManager;
use PINO\NDA\Core\Party;

$manager = new NDAManager();
$client = new Party(/* ... */);
$agreement = $manager->createAgreement($client);
```

## Note

- Tutte le date sono in formato ISO 8601: `YYYY-MM-DD`
- Le risposte JSON sono formattate con `JSON_PRETTY_PRINT`
- CORS abilitato per sviluppo (da configurare in produzione)
- Session-based storage (usa database in produzione)

## TODO / Roadmap

- [ ] Autenticazione JWT
- [ ] Rate limiting
- [ ] Pagination per liste
- [ ] Filtri avanzati
- [ ] WebSocket per notifiche real-time
- [ ] Export PDF tramite API
- [ ] Versioning API (/v1/, /v2/)
- [ ] Swagger/OpenAPI documentation
- [ ] Webhooks per eventi
