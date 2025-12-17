# Setup Instructions

## Initial Setup

1. **Start Docker containers:**
```bash
docker-compose up -d
```

2. **Backend Setup:**
```bash
cd backend
composer install
cp .env.example .env
# Edit .env with your configuration
php bin/console doctrine:migrations:migrate
php bin/console app:init-s3
```

3. **Frontend Setup:**
```bash
cd frontend
npm install
```

4. **Create initial company and admin user:**
```bash
cd backend
php bin/console doctrine:query:sql "INSERT INTO companies (id, name, slug, is_active, plan, settings, created_at, updated_at) VALUES (UUID(), 'Demo Company', 'demo', 1, 'pro', '{}', NOW(), NOW())"
```

## Development

### Backend
- API available at: http://localhost:8000/api
- API docs at: http://localhost:8000/api/docs

### Frontend
- Dev server: http://localhost:5173

### Database
- Host: localhost:3306
- Database: teckiz_ojs
- User: teckiz_ojs
- Password: teckiz_ojs

### S3 (LocalStack)
- Endpoint: http://localhost:4566
- Access Key: test
- Secret Key: test
- Region: us-east-1

## Creating Migrations

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

## Testing Multi-Tenancy

1. Create multiple companies with different slugs
2. Access via subdomain: `http://company-slug.localhost:8000`
3. Each company's data is isolated

