# Despliegue de BuProp en el VPS

BuProp corre en el mismo VPS que otros proyectos (EPOS), aislado de ellos:

```
Internet ──HTTPS──► nginx del VPS ──► buprop-app (127.0.0.1:8084) ──► buprop-prod-db (sin puerto publicado)
```

| | |
|---|---|
| Sitio | `https://buprop.velto.ar` (el DNS `*.velto.ar` ya apunta al VPS) |
| Carpeta | `/var/www/html/buprop` |
| Datos | volúmenes `buprop_db-data` y `buprop_storage` |
| Red | `10.84.0.0/24`, fuera del rango que tiene permitido llegar al Postgres de EPOS |

> **Nunca correr `docker compose down -v`**: borra la base y las fotos.

## 1. Preparar el VPS (una sola vez, como root)

Comprobar que el puerto y la subred siguen libres. No tiene que mostrar nada:

```bash
ss -ltn | grep ':8084 '; ip route | grep '^10\.84\.'
```

Crear la carpeta y el `.env`, con el contenido de [`deploy/.env.example`](../deploy/.env.example):

```bash
install -d -o deploy -g deploy -m 750 /var/www/html/buprop
nano /var/www/html/buprop/.env
chown deploy:deploy /var/www/html/buprop/.env && chmod 600 /var/www/html/buprop/.env
```

Valores para completar: `APP_KEY` (`echo "base64:$(openssl rand -base64 32)"`), `DB_PASSWORD`
(`openssl rand -hex 24`), `BUPROP_DEMO_PASSWORD`, `BUPROP_SUPPORT_EMAIL` y `OLLAMA_API_KEY`.

Copiar [`deploy/nginx/buprop.conf`](../deploy/nginx/buprop.conf) a `/etc/nginx/sites-available/buprop` y activarlo.
Si `nginx -t` da error, no se recarga y los otros sitios siguen igual:

```bash
ln -s /etc/nginx/sites-available/buprop /etc/nginx/sites-enabled/buprop
nginx -t && systemctl reload nginx
certbot --nginx -d buprop.velto.ar
```

Hasta el primer despliegue el sitio da 502: es lo esperado.

## 2. Preparar GitHub (una sola vez)

Crear una clave SSH sólo para BuProp, en tu PC:

```powershell
ssh-keygen -t ed25519 -C "gh-actions-buprop" -f "$HOME\.ssh\buprop_deploy"
```

Agregar el contenido de `buprop_deploy.pub` como línea nueva en `/home/deploy/.ssh/authorized_keys` del VPS,
sin tocar las que ya están.

En GitHub, **Settings > Environments > New environment > `production`**, cargar estos secrets:

| Secret | Valor |
|---|---|
| `VPS_HOST` | IP del VPS |
| `VPS_USER` | `deploy` |
| `VPS_SSH_KEY` | contenido completo de `buprop_deploy` (la privada) |
| `VPS_KNOWN_HOSTS` | salida de `echo "IP_DEL_VPS $(cut -d' ' -f1,2 /etc/ssh/ssh_host_ed25519_key.pub)"` en el VPS |

Para bajar la imagen no hace falta un token propio: el workflow usa uno temporal y no toca el login de EPOS.

> El usuario `deploy` maneja Docker y por eso puede operar también los contenedores de EPOS: cuidar esa clave igual que la de ellos.

## 3. Primer despliegue

**Actions > Deploy a producción > Run workflow**, con la versión vacía. Después, cargar los datos de prueba
una única vez en el VPS:

```bash
cd /var/www/html/buprop
docker compose exec -u www-data app php artisan db:seed --force
```

Los usuarios son los del README, con la contraseña de `BUPROP_DEMO_PASSWORD`.

Cuando funcione, crear la variable de repositorio `DEPLOY_ENABLED` = `true` (**Settings > Secrets and variables >
Actions > Variables**): desde ahí, cada merge a `main` se despliega solo si pasan los tests.

## 4. Operación

Backup diario (crontab del usuario `deploy`). Guarda 14 días en `backups/`, en el mismo VPS: conviene copiarlos afuera.

```cron
30 3 * * * /bin/bash /var/www/html/buprop/backup.sh >> /var/www/html/buprop/backup.log 2>&1
```

También se hace un backup antes de cada despliegue.

| Tarea | Cómo |
|---|---|
| Ver logs | `docker compose logs --tail 100 app` |
| Volver atrás | Run workflow con la versión anterior, `sha-<commit completo>` |
| Cambiar el `.env` | editarlo y correr `docker compose up -d --force-recreate --wait app` |
| Activar una cuenta sin SMTP | el enlace de activación queda en los logs de `app` |

Volver atrás cambia el código, no la base. Si la versión nueva migró datos, restaurar también el backup:

```bash
cd /var/www/html/buprop
docker compose stop app
gunzip -c backups/FECHA/db.sql.gz | docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 --single-transaction -U "$POSTGRES_USER" "$POSTGRES_DB"'
docker compose up -d --wait app
docker compose exec -T app tar -xzf - -C /var/www/html/storage < backups/FECHA/storage.tar.gz
```
