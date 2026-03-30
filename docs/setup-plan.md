# Setup-Plan: Entwicklungsumgebung & Deployment

## Übersicht

Dieser Plan beschreibt das Setup der lokalen Entwicklungsumgebung (macOS), des Servers (Hetzner VPS) und des Deployments via Deployer + GitHub Actions.

**Kernentscheidungen:**
- Kein Docker (lokal und auf dem Server)
- Alle Services nativ auf dem System (PHP, Nginx, MySQL)
- PHP-Versionskonsistenz via `mise` lokal und in CI
- App-Deployment via Deployer (lokal und automatisiert via GitHub Actions)
- Server-Infrastruktur separat via Ansible-Playbook verwaltet

---

## 1. Lokale Entwicklungsumgebung (Mac)

### Voraussetzungen
```bash
brew install php@8.3
brew install nginx
brew install mysql
brew install mise
brew install mkcert
```

### PHP-Version via mise
- `.mise.toml` im Repo definiert PHP 8.3
- Nach Checkout: `mise install`
- `php -v` zeigt dann immer die korrekte Version

### MySQL starten
```bash
brew services start mysql
```

### Nginx lokal konfigurieren
1. Bearbeite `/opt/homebrew/etc/nginx/servers/geldfluss.conf`
2. Kopiere `config/nginx/local.conf` als Basis
3. Ersetze Pfade (`REPLACE_USERNAME`)
4. Starten: `brew services start nginx`

### HTTPS lokal mit mkcert
```bash
mkcert -install                    # installiert CA im Keychain (einmalig)
mkcert budget.ch.localhost         # erzeugt Zertifikate
```

Nginx zeigt auf diese Zertifikate (siehe `config/nginx/local.conf`).

### Symfony-Projekt anlegen
```bash
composer create-project symfony/skeleton .
```

### Arbeitsflow lokal
```bash
mise install                       # PHP korrekte Version
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console server:run        # für schnelle Tests, oder Nginx verwenden
```

---

## 2. Server-Setup (Hetzner VPS)

### Empfehlte Größe
- **Staging:** Hetzner CX22 (2 vCPU, 4 GB RAM) — reicht für Entwicklung
- **Prod:** Hetzner CX32 (4 vCPU, 8 GB RAM) — für echten Betrieb

### OS & Basis-Tools
Ubuntu 24.04 LTS + Ansible-Playbook für automatisiertes Setup:
- PHP 8.3 via `ondrej/php` PPA
- Nginx
- MySQL 8.0
- Let's Encrypt (Certbot)
- UFW Firewall
- Deploy-User mit SSH-Zugang

Das Ansible-Playbook sollte separat verwaltet werden (eigenes Repo oder Verzeichnis `infrastructure/`).

### Verzeichnisstruktur nach Deploy
```
/var/www/geldfluss/
├── current/              → Symlink auf aktives Release (Nginx zeigt hierher)
├── releases/
│   ├── 20260329T120000/
│   ├── 20260328T100000/
│   └── ...
└── shared/
    ├── .env              → einmalig auf Server hinterlegt, nie im Repo
    ├── var/log/
    └── var/sessions/
```

---

## 3. Deployer-Konfiguration

### `deploy.php` im Repo
Definiert zwei Hosts: `prod` und `staging`. Vor erster Nutzung:
1. `REPLACE_WITH_PROD_HOST` mit echtem Hostnamen ersetzen
2. `REPLACE_WITH_STAGING_HOST` mit echtem Hostnamen ersetzen (oder identisch mit Prod)

### Lokales Deployment
```bash
dep deploy prod                    # Deploy auf Production
dep deploy staging                 # Deploy auf Staging
dep rollback prod                  # Rollback auf vorheriges Release
dep rollback staging
```

### Deploy-User auf Server
```bash
sudo useradd -m -s /bin/bash deploy
sudo usermod -aG www-data deploy   # Optional, für File-Permissions
sudo mkdir -p ~/.ssh && chmod 700 ~/.ssh
# Public-Key des Deployers in ~deploy/.ssh/authorized_keys eintragen
```

---

## 4. GitHub Actions CI/CD

### `.github/workflows/deploy.yml`
Zwei Jobs:
1. **test:** Linting, Unit-Tests via PHPUnit
2. **deploy:** Nur nach erfolgreichen Tests, Deployer aufrufen

### Secrets in GitHub einrichten
```
SSH_PRIVATE_KEY    → Private SSH-Key des Deploy-Users
SERVER_HOST        → Hostname/IP des Servers (z.B. budget-prod.hetzner.de)
```

### Trigger
- Push auf `main` → Tests → `dep deploy prod`
- Push auf `develop` → Tests → `dep deploy staging`

---

## 5. Umsetzungsschritte

### Phase 1: Lokal vorbereiten
- [ ] `composer create-project symfony/skeleton .`
- [ ] `mise install` → PHP 8.3 einrichten
- [ ] MySQL lokal starten
- [ ] Nginx-Config anpassen + mkcert-Zertifikat
- [ ] `https://budget.ch.localhost` erreichbar?

### Phase 2: Server aufsetzen
- [ ] Hetzner CX22/CX32 buchen
- [ ] Ubuntu 24.04 installieren
- [ ] Ansible-Playbook für Infrastruktur ausführen (PHP, Nginx, MySQL, Certbot)
- [ ] Deploy-User erstellen + SSH-Key eintragen

### Phase 3: Deployer konfigurieren
- [ ] `deploy.php`: Hostnamen/Pfade eintragen
- [ ] `composer require deployer/deployer deployer/recipes --dev`
- [ ] Lokales Test-Deployment: `dep deploy staging` (sollte erfolgreich sein)

### Phase 4: GitHub Actions einrichten
- [ ] SSH-Key generieren (`ssh-keygen -t ed25519 -f deploy_key`)
- [ ] Public-Key auf Server in `~deploy/.ssh/authorized_keys`
- [ ] Secrets in GitHub hinzufügen (`SSH_PRIVATE_KEY`, `SERVER_HOST`)
- [ ] `.github/workflows/deploy.yml` einchecken
- [ ] Test: Push auf `develop` → GitHub Actions sollte deployen

---

## Verifizierung

✓ `https://budget.ch.localhost` lokal ohne SSL-Fehler erreichbar
✓ `mise install` → `php -v` zeigt 8.3.x
✓ `dep deploy staging` erfolgreich, Release auf Server sichtbar
✓ `dep rollback staging` → vorheriges Release aktiv
✓ GitHub Actions grün bei Push, Deployment automatisch ausgelöst

---

## Weitere Ressourcen

- [Deployer Docs](https://deployer.org)
- [Deployer Symfony Recipe](https://deployer.org/docs/getting-started/symfony)
- [mise Dokumentation](https://mise.jdx.dev)
- [Hetzner Cloud Dokumentation](https://docs.hetzner.cloud)
