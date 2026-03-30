# Server-Nginx-Konfiguration

## Vorlage für Production/Staging

Diese Nginx-Konfiguration wird auf dem Server unter `/etc/nginx/sites-available/geldfluss` angelegt.

### Für Production
```nginx
server {
    listen 80;
    server_name budget.ch;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name budget.ch;

    ssl_certificate     /etc/letsencrypt/live/budget.ch/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/budget.ch/privkey.pem;

    # Security Headers
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header X-Frame-Options "DENY" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    root /var/www/geldfluss/current/public;
    index index.php;

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_param APP_ENV prod;
        internal;
    }

    location ~ \.php$ {
        return 404;
    }

    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### Für Staging
Identisch mit Production, aber:
- `server_name budget-staging.ch;` oder `staging.budget.ch;`
- `root /var/www/geldfluss-staging/current/public;`
- `fastcgi_param APP_ENV staging;`

## Setup auf dem Server

```bash
# Nginx-Config anlegen
sudo tee /etc/nginx/sites-available/geldfluss > /dev/null << 'EOF'
[... config above ...]
EOF

# Symlink erstellen (enable site)
sudo ln -s /etc/nginx/sites-available/geldfluss /etc/nginx/sites-enabled/geldfluss

# Config testen
sudo nginx -t

# Nginx neustarten
sudo systemctl restart nginx
```

## PHP-FPM Socket auf dem Server

Die Socket-Adresse muss zur installierten PHP-Version passen:
- PHP 8.3: `/run/php/php8.3-fpm.sock`
- PHP 8.2: `/run/php/php8.2-fpm.sock`

Überprüfen:
```bash
ls -la /run/php/
```

## Let's Encrypt Zertifikat

```bash
sudo certbot certonly --nginx -d budget.ch
# oder für Staging:
sudo certbot certonly --nginx -d budget-staging.ch

# Auto-Renewal aktivieren
sudo systemctl enable certbot.timer
```

## Debugging

```bash
# Nginx-Syntax prüfen
sudo nginx -t

# Logs anschauen
sudo tail -f /var/log/nginx/access.log
sudo tail -f /var/log/nginx/error.log

# PHP-FPM Socket prüfen
sudo systemctl status php8.3-fpm
```
