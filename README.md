# Teckiz OJS - SaaS Journal Management System

A multi-tenant SaaS version of an OJS-inspired journal management system built with Symfony 7.4 and Vue.js.

## Features

- **Multi-Tenancy**: Complete tenant isolation with Company-based architecture
- **Author Submission Workflow**: Multi-step submission process with file uploads
- **Editorial Workflow**: Editor and reviewer assignment, blind/double-blind reviews
- **Reviewer Workflow**: Review tasks, file attachments, recommendations
- **Journal Structure**: Journals → Issues → Articles with publishing and scheduling
- **File Storage**: All files stored in AWS S3 (or LocalStack for local development)
- **Email Notifications**: Per-company email templates
- **REST API**: Full API Platform integration

## Tech Stack

- **Backend**: Symfony 7.4 (PHP 8.3)
- **Frontend**: Vue.js 3 with TypeScript, Vue Router, Pinia
- **Database**: MySQL 8
- **File Storage**: AWS S3 (LocalStack for local)
- **Containerization**: Docker & Docker Compose

## Getting Started

### Prerequisites

- Docker and Docker Compose
- PHP 8.3+ (for local development)
- Node.js 20+ (for local development)

### Installation

1. Clone the repository:
```bash
cd teckiz-ojs
```

2. Start Docker containers:
```bash
docker-compose up -d
```

3. Install backend dependencies:
```bash
cd backend
composer install
```

4. Create `.env` file:
```bash
cp .env.example .env
```

5. Run database migrations:
```bash
php bin/console doctrine:migrations:migrate
```

6. Install frontend dependencies:
```bash
cd ../frontend
npm install
```

### Running the Application

**Backend** (Symfony):
```bash
cd backend
php -S localhost:8000 -t public
```

Or via Docker:
```bash
docker-compose up backend
```

**Frontend** (Vue.js):
```bash
cd frontend
npm run dev
```

Or via Docker:
```bash
docker-compose up frontend
```

### Access Points

- Backend API: http://localhost:8000
- Frontend: http://localhost:5173
- API Documentation: http://localhost:8000/api
- MySQL: localhost:3306
- LocalStack S3: http://localhost:4566

## Architecture

### Multi-Tenancy

Every entity in the system is associated with a `Company`. The system automatically detects the active company from:
- Subdomain (e.g., `company1.example.com`)
- Custom domain
- Authenticated user's company
- API token header

### File Storage Structure

Files are stored in S3 with the following structure:
```
/company/{id}/journal/{id}/submission/{id}/files/{filename}
```

### User Roles

- **ROLE_ADMIN**: Super admin
- **ROLE_COMPANY_OWNER**: Company owner
- **ROLE_JOURNAL_MANAGER**: Journal manager
- **ROLE_EDITOR**: Editor
- **ROLE_REVIEWER**: Reviewer
- **ROLE_AUTHOR**: Author
- **ROLE_READER**: Reader

## Development

### Creating Migrations

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Creating Entities

```bash
php bin/console make:entity EntityName
```

### API Endpoints

All entities are exposed via API Platform. Access the API documentation at `/api`.

## License

Proprietary

