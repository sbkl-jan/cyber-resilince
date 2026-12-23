# AI-Driven Cyber Resilience Platform

## Development

```powershell
docker compose up --build
```

Services:

- Frontend: `http://localhost:8088`
- Laravel API: `http://localhost:8008`
- ML service: `http://localhost:8001`
- MySQL: `localhost:3306`

The Laravel container runs migrations automatically at startup. Configure secrets in
the repository root `.env`; never commit real credentials.

The analyst interface includes dedicated Events, Alerts, and Incidents views backed
by the corresponding Sanctum-protected Laravel APIs.

## Local testing

```powershell
Set-Location laravel-api
php artisan test

Set-Location ../ml-service
.\\.venv\\Scripts\\python.exe -m pytest -q

Set-Location ../frontend
npm run lint
npm run build
```

## Documentation

- [Architecture](docs/architecture.md)
- [API guide](docs/api.md)
- [ML engine](docs/ml.md)
- [Portfolio case study](docs/case-study.md)
- [Portfolio screenshots and demo](docs/case-study.md#portfolio-media)
