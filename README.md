# AI-Driven Cyber Resilience Platform

This project contains:

- React and Vite analyst dashboard
- Laravel REST API with Sanctum authentication
- FastAPI Isolation Forest ML service
- MySQL 8 database
- Docker and Docker Compose configuration

## 1. Prerequisites

Use Windows PowerShell and install the following:

| Software | Minimum version | Check command |
|---|---:|---|
| Docker Desktop | Current | `docker --version` |
| Docker Compose | Included with Docker Desktop | `docker compose version` |
| Git | Optional for installation | `git --version` |

Docker Desktop must be running before using any `docker compose` command.

For the manual (non-Docker) setup, also install:

- PHP 8.2 or newer
- PHP extensions: `pdo_mysql`, `mbstring`, `intl`, and `zip`
- Composer 2
- Node.js 22 or newer and npm
- Python 3.11 or newer
- MySQL 8

Check the local tools:

```powershell
php --version
composer --version
node --version
npm --version
python --version
docker --version
docker compose version
```

## 2. Get the project

Open PowerShell in the parent folder and run:

```powershell
git clone https://github.com/sbkl-jan/cyber-resilince.git
Set-Location ".\cyber-resilince"
```

If the project is already downloaded, open PowerShell in the project root:

```powershell
Set-Location "C:\Users\babaj\Desktop\react\AI-Driven Cyber Resilience"
```

The project root must contain `docker-compose.yml`, `frontend`, `laravel-api`,
`ml-service`, and `.env.example`.

## 3. Configure Docker environment variables

Create the root environment file:

```powershell
Copy-Item .env.example .env
```

Edit `.env` and replace the example passwords before use:

```dotenv
MYSQL_DATABASE=cyber_resilience
MYSQL_USER=cyber_app
MYSQL_PASSWORD=use-a-strong-password
MYSQL_ROOT_PASSWORD=use-another-strong-password
MYSQL_PORT=3306
APP_KEY=
LARAVEL_PORT=8008
FRONTEND_PORT=8088
```

`APP_KEY` may remain empty. Laravel generates a temporary application key when
the Laravel container starts. For a stable deployment, generate it once and place
the returned value in `APP_KEY`.

Generate a Laravel key if required:

```powershell
docker compose run --rm laravel php artisan key:generate --show --no-ansi
```

Copy the `base64:...` output into `APP_KEY`, for example:

```dotenv
APP_KEY=base64:replace-with-the-generated-key
```

Never commit `.env` or real passwords.

## 4. Run the complete application with Docker

Build and start every service:

```powershell
docker compose up --build -d
```

Wait for the containers to become healthy, then check status:

```powershell
docker compose ps
```

Open:

- Dashboard: `http://localhost:8088`
- Laravel API: `http://localhost:8008`
- ML health check: `http://localhost:8001/health`
- ML model status: `http://localhost:8001/model/status`
- MySQL: `localhost:3306`

The Laravel container clears cached configuration, generates an application key
when needed, and runs database migrations automatically.

### View logs

```powershell
docker compose logs -f
```

View one service only:

```powershell
docker compose logs -f laravel
docker compose logs -f ml-service
docker compose logs -f frontend
docker compose logs -f mysql
```

### Stop and restart

Stop containers without deleting data:

```powershell
docker compose down
```

Start them again:

```powershell
docker compose up -d
```

Stop containers and delete the Docker database volume data:

```powershell
docker compose down -v
```

This project also stores MySQL files in `docker-data\mysql`. Do not delete that
folder unless you intentionally want to reset the database.

## 5. Package the application

Docker creates the deployable packages in this sequence:

1. Frontend: Node 22 builds static files and copies them into Nginx.
2. Laravel: Composer installs production dependencies and PHP serves the API.
3. ML: Python 3.11 installs requirements and runs FastAPI/Uvicorn.
4. Docker Compose combines all services with MySQL.

Build all images without starting containers:

```powershell
docker compose build
```

Create a named package archive for backup or transfer:

```powershell
$packageName = "cyber-resilience-$(Get-Date -Format 'yyyyMMdd-HHmmss')"
$stage = "$env:TEMP\$packageName"
New-Item -ItemType Directory -Path $stage | Out-Null
Copy-Item -Path .env.example, docker-compose.yml, docs, docker -Destination $stage -Recurse
Copy-Item -Path frontend, laravel-api, ml-service -Destination $stage -Recurse

Remove-Item -Recurse -Force "$stage\frontend\node_modules", "$stage\frontend\dist" -ErrorAction SilentlyContinue
Remove-Item -Recurse -Force "$stage\laravel-api\vendor", "$stage\laravel-api\node_modules" -ErrorAction SilentlyContinue
Remove-Item -Recurse -Force "$stage\ml-service\.venv", "$stage\ml-service\.pytest_cache" -ErrorAction SilentlyContinue

Compress-Archive -Path "$stage\*" -DestinationPath "$packageName.zip"
Remove-Item -Recurse -Force $stage
```

Do not include `.env`, `node_modules`, `.venv`, `vendor`, `frontend\dist`,
`docker-data`, or secrets in a source package. These items are excluded by
`.gitignore`, but check the archive contents before sharing it.

To export Docker images for transfer to another machine:

```powershell
docker compose build
$images = docker compose config --images
docker save -o cyber-resilience-images.tar $images
```

Image names can differ depending on the project directory name. Find them with:

```powershell
docker compose images
```

Load exported images on the destination machine:

```powershell
docker load -i cyber-resilience-images.tar
```

## 6. Run each service manually

Use separate PowerShell terminals.

### Laravel API

```powershell
Set-Location "C:\Users\babaj\Desktop\react\AI-Driven Cyber Resilience\laravel-api"
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8008
```

Update `laravel-api\.env` for your local MySQL instance:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cyber_resilience
DB_USERNAME=cyber_app
DB_PASSWORD=use-your-password
ML_SERVICE_URL=http://127.0.0.1:8001
```

Create the database before running migrations:

```sql
CREATE DATABASE cyber_resilience CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cyber_app'@'localhost' IDENTIFIED BY 'use-your-password';
GRANT ALL PRIVILEGES ON cyber_resilience.* TO 'cyber_app'@'localhost';
FLUSH PRIVILEGES;
```

### ML service

```powershell
Set-Location "C:\Users\babaj\Desktop\react\AI-Driven Cyber Resilience\ml-service"
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install --upgrade pip
python -m pip install -r requirements.txt
python -m uvicorn app.main:app --host 127.0.0.1 --port 8001 --reload
```

### React frontend

```powershell
Set-Location "C:\Users\babaj\Desktop\react\AI-Driven Cyber Resilience\frontend"
npm install
npm run dev
```

Vite prints the local URL, usually `http://localhost:5173`. The frontend
defaults to `http://localhost:8008/api`, but it can be overridden by creating
`frontend\.env.local`:

```dotenv
VITE_API_URL=http://localhost:8008/api
```

## 7. Testing

Run the Laravel tests:

```powershell
Set-Location "C:\Users\babaj\Desktop\react\AI-Driven Cyber Resilience\laravel-api"
php artisan test
```

Run the ML tests:

```powershell
Set-Location "C:\Users\babaj\Desktop\react\AI-Driven Cyber Resilience\ml-service"
.\.venv\Scripts\python.exe -m pytest -q
```

Run frontend checks and build:

```powershell
Set-Location "C:\Users\babaj\Desktop\react\AI-Driven Cyber Resilience\frontend"
npm run lint
npm run build
npm run preview
```

The frontend production package is written to `frontend\dist`.

Test all Docker services:

```powershell
Invoke-RestMethod http://localhost:8001/health
Invoke-RestMethod http://localhost:8001/model/status
Invoke-RestMethod http://localhost:8088/health
```

## 8. Error resolution

### `docker: 'compose' is not a docker command`

Update Docker Desktop, start Docker Desktop, and verify:

```powershell
docker compose version
```

If Docker Desktop is running but Compose is not found, enable Docker Compose
under Docker Desktop **Settings > General** or reinstall Docker Desktop.

### `failed to connect to the docker API`

Start Docker Desktop and wait until the Docker icon reports that it is running.
Then run:

```powershell
docker info
```

### `port 8088, 8008, 8001, or 3306 is already allocated`

Find which program is using a port:

```powershell
netstat -ano | findstr ":8088"
netstat -ano | findstr ":8008"
netstat -ano | findstr ":8001"
netstat -ano | findstr ":3306"
```

Stop the conflicting process or change the root `.env` ports:

```dotenv
FRONTEND_PORT=9088
LARAVEL_PORT=9008
MYSQL_PORT=3307
```

Update `VITE_API_URL` if you change `LARAVEL_PORT`.

### `.env: no such file or directory`

From the project root:

```powershell
Copy-Item .env.example .env
```

### `No application encryption key has been specified`

For Docker:

```powershell
docker compose run --rm laravel php artisan key:generate --show --no-ansi
docker compose up -d --build
```

Put the returned key in the root `.env` `APP_KEY` value.

For manual Laravel setup:

```powershell
Set-Location laravel-api
php artisan key:generate
php artisan config:clear
```

### Database connection or migration error

For Docker, reset only if database contents are disposable:

```powershell
docker compose down
docker compose up --build -d
docker compose logs -f mysql laravel
```

For a full database reset:

```powershell
docker compose down -v
Remove-Item -Recurse -Force .\docker-data\mysql
docker compose up --build -d
```

For manual setup, verify:

```powershell
Test-NetConnection 127.0.0.1 -Port 3306
Set-Location laravel-api
php artisan migrate:status
php artisan config:clear
```

Do not use `-v` or delete `docker-data\mysql` if the database contains important
data.

### `composer is not recognized`

Install Composer globally or close and reopen PowerShell after installation.
Verify:

```powershell
where.exe composer
composer --version
```

### `npm` or `node` is not recognized

Install Node.js 22 LTS and reopen PowerShell. Verify:

```powershell
where.exe node
where.exe npm
node --version
npm --version
```

If dependencies are missing or corrupted:

```powershell
Set-Location frontend
Remove-Item -Recurse -Force node_modules
Remove-Item package-lock.json -ErrorAction SilentlyContinue
npm install
npm run build
```

Only remove `package-lock.json` for a reproducibility reset. Restore it for normal
project changes, since Docker uses `npm ci`.

### PowerShell execution policy blocks `.venv\Scripts\Activate.ps1`

Activate the virtual environment for the current PowerShell session:

```powershell
Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
.\.venv\Scripts\Activate.ps1
```

Or run Python directly without activation:

```powershell
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m pytest -q
```

### Python package install fails

Use Python 3.11 and recreate the environment:

```powershell
Set-Location ml-service
Remove-Item -Recurse -Force .venv -ErrorAction SilentlyContinue
py -3.11 -m venv .venv
.\.venv\Scripts\python.exe -m pip install --upgrade pip
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
```

### Frontend shows `Network Error` or `Failed to fetch`

Confirm the API and ML services are running:

```powershell
Invoke-RestMethod http://localhost:8008
Invoke-RestMethod http://localhost:8001/health
```

If the API is healthy but the browser cannot reach it, set
`frontend\.env.local`, restart Vite, and verify `VITE_API_URL`:

```dotenv
VITE_API_URL=http://localhost:8008/api
```

### Docker container stays unhealthy

Inspect container logs and status:

```powershell
docker compose ps
docker compose logs laravel
docker compose logs ml-service
docker compose logs mysql
```

Rebuild after source or dependency changes:

```powershell
docker compose down
docker compose up --build -d
```

### Clear Laravel caches

```powershell
Set-Location laravel-api
php artisan optimize:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

### Clear Docker build cache

Use this only when image dependency or build content appears stale:

```powershell
docker builder prune
docker compose build --no-cache
docker compose up -d --force-recreate
```

## Documentation

- [Architecture](docs/architecture.md)
- [API guide](docs/api.md)
- [ML engine](docs/ml.md)
- [Portfolio case study](docs/case-study.md)
- [Portfolio screenshots and demo](docs/case-study.md#portfolio-media)
