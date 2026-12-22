# BuProp

Plataforma web para la **publicación, búsqueda, comparación y gestión de propiedades** en alquiler y venta (Villa Ángela, Chaco).

**Stack:** Laravel 12 · Inertia.js v2 · React 19 · Tailwind CSS v4 · PostgreSQL · Spatie Permission · Fortify.

---

## Requisitos

Para levantarlo en una máquina local necesitás tener instalado:

| Herramienta | Versión | Notas |
|---|---|---|
| **PHP** | 8.2 o superior | Con las extensiones `pdo_pgsql`, `mbstring`, `openssl`, `ctype`, `json`, `bcmath`, `fileinfo` |
| **Composer** | 2.x | Gestor de dependencias de PHP |
| **Node.js** | 20 o superior (LTS 22 recomendado) | Incluye `npm` |
| **Docker** + **Docker Compose** | reciente | Para levantar la base de datos PostgreSQL |
| **Git** | — | Para clonar el repositorio |

> La base de datos es **PostgreSQL** (el proyecto usa `ILIKE`, columnas `uuid` y timestamps con zona horaria). La forma más simple de tenerla es con Docker (ver abajo).
>
> **Opcional:** [Laravel Herd](https://herd.laravel.com) es un entorno todo-en-uno (macOS / Windows) que **ya incluye PHP** y sirve el proyecto en un dominio `.test`. Si lo usás, podés saltear la instalación manual de PHP y `php artisan serve` (ver [paso 6, Opción C](#6-levantar-la-aplicación)).

---

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/pelleranogiovanni/buprop.git
cd buprop
```

### 2. Levantar la base de datos con Docker

El repo incluye `docker-compose.dev.yml` que levanta **PostgreSQL, Redis y Mailpit** (la app corre en tu máquina):

```bash
docker compose -f docker-compose.dev.yml up -d
```

Esto deja PostgreSQL escuchando en `127.0.0.1:5433` con estos datos:

| | |
|---|---|
| Base de datos | `buprop` |
| Usuario | `buprop_user` |
| Contraseña | `buprop_pass` |
| Puerto (host) | `5433` |

> Si preferís levantar **todo** con Docker (app incluida), existe `docker-compose.yml` completo. Para desarrollo local recomendamos solo la BD.

### 3. Instalar dependencias

```bash
composer install
npm install
```

### 4. Configurar el entorno

```bash
cp .env.example .env
php artisan key:generate
```

Editá el `.env` y configurá la **conexión a PostgreSQL** (coincide con el Docker del paso 2):

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=buprop
DB_USERNAME=buprop_user
DB_PASSWORD=buprop_pass
```

Y cargá tu **API key de Ollama** (ver sección [IA / Ollama](#ia--ollama)):

```dotenv
OLLAMA_API_KEY=tu_api_key_de_ollama
```

### 5. Migrar y cargar datos de ejemplo

```bash
php artisan migrate --seed        # esquema + roles, ciudad/barrios, usuarios y propiedades demo
php artisan db:seed --class=DemoSeeder   # (opcional) más datos: solicitudes de contacto/visita
php artisan storage:link          # enlace para las imágenes subidas
```

### 6. Levantar la aplicación

Elegí **una** de estas opciones:

**Opción A — un solo comando** (servidor + colas + Vite):

```bash
composer run dev
```
Abrí **http://localhost:8000**

**Opción B — manual**, en dos terminales:

```bash
php artisan serve     # backend  →  http://localhost:8000
npm run dev           # frontend (Vite)
```
Abrí **http://localhost:8000**

**Opción C — Laravel Herd** (opcional):

[Herd](https://herd.laravel.com) sirve el proyecto automáticamente (incluye PHP, **no** necesitás `php artisan serve`). Asegurate de que la carpeta esté en un directorio *parkeado* o enlazala con:

```bash
herd link buprop      # crea el dominio https://buprop.test
```

Luego levantá solo Vite y abrí el sitio:

```bash
npm run dev           # frontend (Vite)
```
Abrí **https://buprop.test** 🎉

---

## IA / Ollama

El **comparador de propiedades** incluye una *evaluación asistida por IA* para usuarios autenticados con preferencias cargadas. Usa la **API pública de Ollama** (`https://ollama.com/api/generate`, modelo `minimax-m3`).

Configuración en `.env`:

```dotenv
OLLAMA_URL=https://ollama.com/api/generate
OLLAMA_API_KEY=tu_api_key_de_ollama   # obtenela en https://ollama.com
OLLAMA_MODEL=minimax-m3
OLLAMA_TIMEOUT=25
```

> **La API key es opcional.** Si no está configurada, o si Ollama falla/no responde, el comparador **no se rompe**: muestra igualmente un análisis generado por reglas (fallback determinístico) con su aclaración orientativa. La key solo habilita la evaluación generada por el modelo.

---

## Usuarios de prueba

Tras correr los seeders, podés ingresar con cualquiera de estos usuarios (contraseña: **`password`**):

| Rol | Email | Contraseña |
|---|---|---|
| Admin | `admin@buprop.com` | `password` |
| Propietario (owner) | `maria@example.com` | `password` |
| Inmobiliaria (agency) | `carlos@inmobiliaria.com` | `password` |
| Interesado (tenant) | `juan@example.com` | `password` |
| Interesado (tenant) | `ana@example.com` | `password` |
| Interesado (tenant) | `luis@example.com` | `password` |

> Para probar el comparador con IA, ingresá como **interesado** y cargá preferencias de búsqueda.

---

## Comandos útiles

Son para el **entorno local** y se corren en PowerShell, desde la raíz del proyecto. Para el servidor, ver [Comandos en el VPS](#comandos-en-el-vps).

### Docker: base de datos, Redis y Mailpit

```powershell
docker compose -f docker-compose.dev.yml up -d                    # levanta PostgreSQL, Redis y Mailpit
docker compose -f docker-compose.dev.yml up -d buprop-mailpit     # levanta solo Mailpit
docker compose -f docker-compose.dev.yml ps                       # estado de los contenedores de BuProp
docker ps                                                         # todos los contenedores corriendo en la máquina
docker compose -f docker-compose.dev.yml logs -f buprop-db        # logs de un servicio (Ctrl+C para salir)
docker compose -f docker-compose.dev.yml stop                     # detiene todo
docker compose -f docker-compose.dev.yml down                     # elimina los contenedores; los datos de la BD se conservan
```

> `down -v` también borra el volumen de PostgreSQL, es decir, **todos los datos** de la base local.

### Correo local con Mailpit

Mailpit atrapa todos los correos que manda la app (verificación de cuenta, avisos de consultas y visitas, etc.): ninguno llega a un destinatario real. La bandeja se ve en **http://localhost:8025**.

El `.env` tiene que apuntar a Mailpit (ya viene así en `.env.example`):

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Los correos son temporales: se pierden al detener Mailpit.

### Regenerar la base de datos local

> ⚠️ `migrate:fresh` elimina **todas las tablas y sus datos** antes de volver a crearlas. Usarlo solo en local o en el [VPS de demo](#comandos-en-el-vps), nunca en una base con datos reales. Ante la duda, `php artisan db:show` muestra a qué base está conectada la app.

```powershell
php artisan migrate:fresh --seed            # borra todo, recrea las tablas y carga los datos de ejemplo
php artisan db:seed --class=DemoSeeder      # (opcional) suma más usuarios, propiedades, consultas y visitas
```

Al terminar hay que volver a iniciar sesión, con los [usuarios de prueba](#usuarios-de-prueba).

Otros comandos de la base:

```powershell
php artisan migrate                         # corre solo las migraciones pendientes, sin borrar datos
php artisan migrate:status                  # muestra qué migraciones ya se corrieron
docker compose -f docker-compose.dev.yml exec buprop-db psql -U buprop_user -d buprop    # consola SQL (\q para salir)
```

### Limpiar caché y configuración de Laravel

```powershell
php artisan optimize:clear      # limpia todo: caché, configuración, rutas, vistas y eventos
```

O por separado:

```powershell
php artisan config:clear        # si un cambio en el .env no se toma
php artisan route:clear         # si una ruta nueva no aparece
php artisan view:clear          # vistas Blade compiladas
php artisan cache:clear         # datos en caché de la aplicación
```

Con `CACHE_STORE=database`, `cache:clear` y `optimize:clear` necesitan que la base esté levantada.

### Desarrollo y verificación

```powershell
composer run dev                # servidor + colas + Vite
npm run dev                     # solo Vite (si usás Herd)
npm run build                   # compila los assets para producción
composer test                   # limpia la configuración y corre los tests
npm run types                   # chequeo de tipos (tsc --noEmit)
npm run lint                    # ESLint (corrige lo que puede)
composer trace                  # corre los tests y actualiza la matriz de trazabilidad
php artisan route:list          # lista las rutas
php artisan buprop:ollama-check # prueba la conexión con Ollama
Get-Content storage/logs/laravel.log -Tail 50 -Wait    # sigue el log en vivo (Ctrl+C para salir)
```

---

## Despliegue

Guía paso a paso del VPS y GitHub Actions: [docs/despliegue.md](docs/despliegue.md).

### Comandos en el VPS

En el VPS la app corre dentro de un contenedor: a los comandos de Laravel se les antepone `docker compose exec -u www-data app`. Se corren por SSH, siempre desde la carpeta de BuProp, porque el servidor también aloja otros proyectos:

```bash
cd /var/www/html/buprop
```

**Ver los contenedores**

```bash
docker compose ps                     # solo los de BuProp
docker ps                             # todos los que están corriendo en el VPS, incluidos los de otros proyectos
docker compose logs --tail 100 app    # últimos logs de la app
```

**Limpiar caché y configuración**

```bash
# Solo los datos en caché
docker compose exec -u www-data app php artisan cache:clear

# Todo. El reinicio vuelve a generar la caché de configuración, rutas y vistas
docker compose exec -u www-data app php artisan optimize:clear
docker compose restart app
```

Si cambió el `.env`, limpiar la caché no alcanza. Hay que recrear el contenedor:

```bash
docker compose up -d --force-recreate --wait app
```

**Regenerar la base de datos**

> ⚠️ Borra **todos los datos** del sitio, incluidas las cuentas y publicaciones creadas a mano. Se puede usar porque hoy el VPS es un entorno de prueba y demo; si pasa a tener datos reales, no correrlo.

```bash
docker compose exec -u www-data app php artisan migrate:fresh --seed --force
```

Los usuarios son los [de prueba](#usuarios-de-prueba), pero con la contraseña definida en `BUPROP_DEMO_PASSWORD` en el `.env` del VPS. El `DemoSeeder` opcional no funciona ahí: usa Faker, que solo se instala en desarrollo.

Las migraciones pendientes se corren solas en cada despliegue. Mailpit y los tests son solo para el entorno local.

---

## Demo

🔗 **Demo online:** _(próximamente)_

<!-- Reemplazar por el link cuando esté desplegado, por ejemplo: https://buprop.example.com -->
