# Guida all'Installazione - PINO NDA Library

## Requisiti di Sistema

- **PHP**: >= 8.0
- **Composer**: >= 2.0
- **Estensioni PHP richieste**:
  - json
  - mbstring
  - date
- **Web Server**: Apache 2.4+ o Nginx
- **Database** (opzionale): MySQL 5.7+ / PostgreSQL 9.6+ per persistenza dati

## Installazione

### 1. Installazione via Composer (Consigliata)

```bash
composer require pino/nda-library
```

### 2. Installazione Manuale

```bash
# Clona il repository
git clone https://github.com/pino/nda-library.git
cd nda-library

# Installa dipendenze
composer install
```

### 3. Installazione da ZIP

```bash
# Estrai lo ZIP
unzip nda-library.zip
cd NDALibrary

# Installa dipendenze
composer install
```

## Configurazione Web Server

### Apache

Il file `.htaccess` è già incluso. Verifica che `mod_rewrite` sia abilitato:

```bash
# Ubuntu/Debian
sudo a2enmod rewrite
sudo service apache2 restart

# CentOS/RHEL
# mod_rewrite è generalmente già abilitato
```

Configurazione VirtualHost consigliata:

```apache
<VirtualHost *:80>
    ServerName nda.tuodominio.it
    DocumentRoot /var/www/nda-library
    
    <Directory /var/www/nda-library>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/nda-error.log
    CustomLog ${APACHE_LOG_DIR}/nda-access.log combined
</VirtualHost>
```

### Nginx

Configurazione consigliata:

```nginx
server {
    listen 80;
    server_name nda.tuodominio.it;
    root /var/www/nda-library;
    index example.php;

    location / {
        try_files $uri $uri/ /example.php?$query_string;
    }

    location ~ ^/api/(.*)$ {
        try_files $uri /api.php/$1?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(ht|git|svn) {
        deny all;
    }
}
```

## Verifica Installazione

### Test Base

```bash
# Naviga nella directory
cd NDALibrary

# Esegui l'esempio
php example.php
```

Output atteso:
```
=== ESEMPIO UTILIZZO PINO NDA LIBRARY ===

1. Creazione nuovo cliente...
   Cliente creato: Acme Corporation S.r.l.

2. Creazione progetto API Web Service...
   ...
```

### Test API REST

Avvia il server PHP integrato per test:

```bash
php -S localhost:8000
```

Testa l'endpoint health:

```bash
curl http://localhost:8000/api.php/api/health
```

Risposta attesa:
```json
{
  "success": true,
  "status": "healthy",
  "version": "1.0.0"
}
```

### Test Unitari

```bash
# Installa dipendenze dev (se non già fatto)
composer install --dev

# Esegui i test
composer test

# Oppure direttamente PHPUnit
./vendor/bin/phpunit tests/
```

## Configurazione Applicazione

### 1. Configurazione Base

Crea un file `config.php`:

```php
<?php

return [
    'app_name' => 'PINO NDA Manager',
    'version' => '1.0.0',
    
    // Paths
    'templates_path' => __DIR__ . '/templates',
    'output_path' => __DIR__ . '/output',
    
    // Database (opzionale)
    'database' => [
        'driver' => 'mysql',
        'host' => 'localhost',
        'database' => 'nda_db',
        'username' => 'nda_user',
        'password' => 'password',
        'charset' => 'utf8mb4',
    ],
    
    // Email (per notifiche)
    'email' => [
        'from' => 'noreply@pino.it',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
    ],
    
    // Sicurezza
    'jwt_secret' => 'your-secret-key-here',
    'session_lifetime' => 7200, // 2 ore
];
```

### 2. Creazione Directory

```bash
# Crea le directory necessarie
mkdir -p output templates logs

# Imposta permessi
chmod 755 output templates
chmod 644 logs
```

### 3. Autoload Personalizzato

Se non usi Composer, crea un autoloader manuale:

```php
<?php
// autoload.php

spl_autoload_register(function ($class) {
    $prefix = 'PINO\\NDA\\';
    $base_dir = __DIR__ . '/src/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});
```

## Integrazione Database (Opzionale)

### MySQL

```sql
CREATE DATABASE nda_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE agreements (
    id VARCHAR(50) PRIMARY KEY,
    proprietary_party_id VARCHAR(50),
    receiving_party_id VARCHAR(50),
    project_id VARCHAR(50),
    signature_date DATE,
    expiration_date DATE,
    confidentiality_expiration_date DATE,
    status VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE parties (
    id VARCHAR(50) PRIMARY KEY,
    company_name VARCHAR(255),
    vat_number VARCHAR(11),
    legal_address VARCHAR(255),
    city VARCHAR(100),
    province VARCHAR(2),
    legal_representative VARCHAR(255),
    role VARCHAR(20)
);

CREATE TABLE confidential_information (
    id VARCHAR(50) PRIMARY KEY,
    agreement_id VARCHAR(50),
    title VARCHAR(255),
    description TEXT,
    category VARCHAR(50),
    format VARCHAR(50),
    disclosure_date DATETIME,
    is_excluded BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (agreement_id) REFERENCES agreements(id)
);

CREATE TABLE violations (
    id VARCHAR(50) PRIMARY KEY,
    agreement_id VARCHAR(50),
    type VARCHAR(50),
    severity VARCHAR(20),
    description TEXT,
    detection_date DATETIME,
    status VARCHAR(50),
    estimated_damage DECIMAL(10, 2),
    FOREIGN KEY (agreement_id) REFERENCES agreements(id)
);
```

### Repository Pattern

Crea repository per persistenza:

```php
<?php
// src/Repository/AgreementRepository.php

namespace PINO\NDA\Repository;

class AgreementRepository
{
    private \PDO $pdo;
    
    public function __construct(\PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    
    public function save(NDAgreement $agreement): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO agreements (id, signature_date, status, ...)
            VALUES (:id, :signature_date, :status, ...)
            ON DUPLICATE KEY UPDATE ...
        ");
        
        $stmt->execute([
            'id' => $agreement->getId(),
            'signature_date' => $agreement->getSignatureDate()->format('Y-m-d'),
            'status' => $agreement->getStatus(),
            // ...
        ]);
    }
    
    public function findById(string $id): ?NDAgreement
    {
        // Implementazione recupero
    }
}
```

## Deployment Produzione

### Checklist

- [ ] Disabilita display_errors in PHP
- [ ] Configura log errors
- [ ] Abilita HTTPS
- [ ] Configura firewall
- [ ] Implementa autenticazione JWT
- [ ] Configura backup database
- [ ] Imposta rate limiting
- [ ] Monitora performance

### Variabili Ambiente

```bash
# .env (usa vlucas/phpdotenv)
APP_ENV=production
APP_DEBUG=false
APP_URL=https://nda.tuodominio.it

DB_HOST=localhost
DB_DATABASE=nda_production
DB_USERNAME=nda_user
DB_PASSWORD=secure_password

JWT_SECRET=your-production-secret-key
SESSION_DRIVER=database
```

### Ottimizzazione

```bash
# Ottimizza autoloader Composer
composer dump-autoload --optimize --no-dev

# Cache configurazione (se applicabile)
php artisan config:cache

# Abilita OPcache in php.ini
opcache.enable=1
opcache.memory_consumption=256
opcache.max_accelerated_files=20000
```

## Troubleshooting

### Errore: "Class not found"

```bash
# Rigenera autoload
composer dump-autoload
```

### Errore: "Permission denied"

```bash
# Imposta permessi corretti
chmod -R 755 NDALibrary
chmod -R 775 output logs
```

### Errore API: "404 Not Found"

Verifica che mod_rewrite sia abilitato (Apache) o configurazione Nginx corretta.

### Errore: "Invalid VAT number"

La P.IVA deve essere esattamente 11 cifre numeriche.

## Supporto

- **Email**: info@pino.it
- **Documentazione**: [README.md](README.md)
- **API Docs**: [API_DOCUMENTATION.md](API_DOCUMENTATION.md)

## Aggiornamenti

```bash
# Via Composer
composer update pino/nda-library

# Manualmente
git pull origin main
composer install
```

## Licenza

MIT License - Vedi file LICENSE per dettagli
