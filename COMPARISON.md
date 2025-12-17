# Comparison: Teckiz OJS vs Original OJS

This document provides a comprehensive comparison between the **Teckiz OJS** (SaaS multi-tenant version) and the **Original OJS** (Open Journal Systems) projects.

## Executive Summary

**Teckiz OJS** is a modern, SaaS-focused rewrite of OJS built with Symfony and Vue.js, designed for multi-tenant hosting. **Original OJS** is the traditional monolithic PHP application from the Public Knowledge Project.

---

## Architecture Comparison

### Teckiz OJS
- **Architecture**: Modern microservices-ready architecture with separated frontend/backend
- **Backend**: Symfony 7.4 (PHP 8.3) with API Platform
- **Frontend**: Vue.js 3 with TypeScript, Vue Router, Pinia
- **API**: RESTful API via API Platform (auto-generated from entities)
- **Database**: MySQL 8 with Doctrine ORM
- **File Storage**: AWS S3 (with LocalStack for local dev)
- **Containerization**: Full Docker & Docker Compose setup

### Original OJS
- **Architecture**: Traditional monolithic PHP application
- **Backend**: Custom PHP framework (PKP framework) with MVC pattern
- **Frontend**: Vue.js 3 components embedded in PHP templates, jQuery for legacy parts
- **API**: REST API available but not the primary interface
- **Database**: MySQL/PostgreSQL with custom DAO pattern
- **File Storage**: Local filesystem or custom storage adapters
- **Containerization**: Not included (manual setup required)

---

## Multi-Tenancy

### Teckiz OJS
✅ **Built-in Multi-Tenancy**
- Company-based tenant isolation
- Automatic tenant detection via:
  - Subdomain routing (`company1.example.com`)
  - Custom domain mapping
  - Authenticated user's company
  - API token headers
- All entities scoped to `Company` entity
- Tenant-specific settings and configurations
- SaaS-ready architecture

### Original OJS
❌ **No Built-in Multi-Tenancy**
- Single journal per installation (or multiple journals in one instance)
- Uses "Context" concept (Journal = Context)
- Each journal is independent but shares the same database
- Not designed for SaaS multi-tenancy
- Would require significant modifications for true tenant isolation

---

## Technology Stack

### Teckiz OJS

**Backend:**
- Symfony 7.4
- PHP 8.3+
- Doctrine ORM 3.5
- API Platform 4.2
- AWS SDK for S3
- Symfony Security Bundle

**Frontend:**
- Vue.js 3.5
- TypeScript
- Vue Router 4.6
- Pinia 3.0
- Axios 1.13
- Vite 7.2

**Infrastructure:**
- Docker & Docker Compose
- MySQL 8
- LocalStack (S3 emulation)
- Nginx/Apache (via Docker)

### Original OJS

**Backend:**
- Custom PKP Framework
- PHP 8.2+
- Custom DAO pattern (no ORM)
- Smarty templates (legacy)
- Twig templates (modern)
- Custom routing system

**Frontend:**
- Vue.js 3.5 (modern components)
- jQuery 3.7 (legacy)
- PrimeVue 4.3
- TinyMCE 7.8
- Vite (build tool)
- Less/CSS

**Infrastructure:**
- Manual setup required
- MySQL 5.7+/PostgreSQL 9.5+
- Local filesystem storage
- Apache/Nginx (manual config)

---

## Data Model

### Teckiz OJS

**Core Entities:**
- `Company` (multi-tenancy root)
- `User` (scoped to Company)
- `Journal` (scoped to Company)
- `Issue` (belongs to Journal)
- `Submission` (belongs to Journal, has Company)
- `Review` (belongs to Submission)
- `Article` (published from Submission)
- `File` (S3 storage, scoped to Submission)

**Key Features:**
- UUID primary keys
- Doctrine ORM with migrations
- API Platform annotations for auto API generation
- Lifecycle callbacks for timestamps
- Company isolation at database level

### Original OJS

**Core Entities:**
- `Context` (Journal abstraction)
- `User` (global, can access multiple journals)
- `Journal` (extends Context)
- `Issue` (belongs to Journal)
- `Submission` (belongs to Journal)
- `ReviewAssignment` (belongs to Submission)
- `Publication` (published from Submission)
- `SubmissionFile` (local storage)

**Key Features:**
- Integer primary keys
- Custom DAO pattern (no ORM)
- Manual SQL migrations
- Complex permission system
- Shared user base across journals

---

## API & Integration

### Teckiz OJS
✅ **API-First Design**
- Full REST API via API Platform
- Auto-generated API documentation at `/api`
- OpenAPI/Swagger documentation
- JSON-LD and Hydra support
- CORS configured
- JWT/Token authentication ready
- All entities exposed as API resources

### Original OJS
⚠️ **API Available but Secondary**
- REST API exists (`/api/v1/`)
- Not the primary interface
- Many features still require web UI
- API coverage may be incomplete
- Custom API implementation

---

## File Storage

### Teckiz OJS
✅ **Cloud-First Storage**
- AWS S3 integration
- LocalStack for local development
- Structured paths: `/company/{id}/journal/{id}/submission/{id}/files/`
- Flysystem abstraction
- Ready for production cloud deployment

### Original OJS
⚠️ **Local Storage Default**
- Local filesystem by default
- Custom storage adapters available
- File paths in database
- Requires configuration for cloud storage
- More complex migration to cloud

---

## User Roles & Permissions

### Teckiz OJS

**Roles:**
- `ROLE_ADMIN` - Super admin
- `ROLE_COMPANY_OWNER` - Company owner
- `ROLE_JOURNAL_MANAGER` - Journal manager
- `ROLE_EDITOR` - Editor
- `ROLE_REVIEWER` - Reviewer
- `ROLE_AUTHOR` - Author
- `ROLE_READER` - Reader

**Features:**
- Symfony Security Bundle
- Role-based access control
- API Platform security expressions
- Company-scoped permissions

### Original OJS

**Roles:**
- Site Administrator
- Journal Manager
- Editor
- Section Editor
- Reviewer
- Author
- Reader
- Subscription Manager
- Layout Editor
- Copyeditor
- Proofreader

**Features:**
- Complex permission system
- Context-specific roles
- Fine-grained permissions
- More granular role system

---

## Development Experience

### Teckiz OJS
✅ **Modern Development Workflow**
- Docker-based development
- Hot reload for frontend (Vite)
- Doctrine migrations
- API Platform code generation
- TypeScript for type safety
- Clear separation of concerns
- Modern tooling (Composer, npm)

### Original OJS
⚠️ **Traditional Workflow**
- Manual environment setup
- Custom build process
- Less type safety (PHP without strict types everywhere)
- Mixed legacy and modern code
- More complex setup
- Requires understanding of PKP framework

---

## Deployment

### Teckiz OJS
✅ **Container-Ready**
- Docker Compose for full stack
- Separate frontend/backend containers
- Environment-based configuration
- Easy scaling (stateless API)
- Cloud-ready architecture

### Original OJS
⚠️ **Traditional Deployment**
- Manual server setup
- PHP application deployment
- Database migration scripts
- More complex deployment process
- Requires server administration knowledge

---

## Features Comparison

| Feature | Teckiz OJS | Original OJS |
|---------|-----------|--------------|
| Multi-Tenancy | ✅ Built-in | ❌ Not supported |
| REST API | ✅ Full API Platform | ⚠️ Partial |
| Cloud Storage | ✅ S3 Ready | ⚠️ Configurable |
| Docker Support | ✅ Full | ❌ Not included |
| TypeScript | ✅ Yes | ⚠️ Partial |
| Modern Framework | ✅ Symfony 7 | ⚠️ Custom PKP |
| ORM | ✅ Doctrine | ❌ Custom DAO |
| API Documentation | ✅ Auto-generated | ⚠️ Manual |
| Email Templates | ✅ Per-company | ✅ Per-journal |
| Plugin System | ❌ Not implemented | ✅ Extensive |
| OAI-PMH | ❌ Not implemented | ✅ Built-in |
| DOI Support | ❌ Not implemented | ✅ Built-in |
| Payment System | ❌ Not implemented | ✅ Built-in |
| Statistics | ❌ Not implemented | ✅ Built-in |
| Multi-language | ⚠️ Basic | ✅ Extensive (50+ languages) |
| Theming | ⚠️ Basic | ✅ Plugin-based |

---

## Code Quality & Maintainability

### Teckiz OJS
- **Modern PHP**: PHP 8.3, strict types, attributes
- **Type Safety**: TypeScript on frontend
- **ORM**: Doctrine provides type safety and migrations
- **API Platform**: Reduces boilerplate
- **Clean Architecture**: Separation of concerns
- **Smaller Codebase**: Focused on core features

### Original OJS
- **Legacy Code**: Mix of old and new patterns
- **Large Codebase**: 20+ years of development
- **Custom Framework**: Requires learning PKP patterns
- **Proven Stability**: Battle-tested in production
- **Extensive Features**: Mature feature set
- **Community Support**: Large community and documentation

---

## Use Cases

### Choose Teckiz OJS if:
- ✅ You need multi-tenant SaaS hosting
- ✅ You want a modern API-first architecture
- ✅ You prefer Symfony/Vue.js stack
- ✅ You need cloud storage (S3)
- ✅ You want Docker-based deployment
- ✅ You're building a new journal platform
- ✅ You need rapid development with modern tools

### Choose Original OJS if:
- ✅ You need a single journal installation
- ✅ You need extensive plugin ecosystem
- ✅ You need OAI-PMH, DOI, payment features
- ✅ You need multi-language support (50+ languages)
- ✅ You want proven, stable software
- ✅ You need community support and documentation
- ✅ You're comfortable with traditional PHP deployment

---

## Migration Path

### From Original OJS to Teckiz OJS
- **Data Migration**: Would require custom scripts
- **Feature Gaps**: Many OJS features not yet implemented
- **User Migration**: Different user model (company-scoped)
- **File Migration**: Need to migrate from local to S3

### From Teckiz OJS to Original OJS
- **Not Recommended**: Different architectures
- **Data Loss**: Multi-tenancy structure incompatible
- **Feature Loss**: Would lose SaaS capabilities

---

## Summary

**Teckiz OJS** is a **modern, SaaS-focused rewrite** that prioritizes:
- Multi-tenancy for hosting multiple journals
- Modern development experience
- API-first architecture
- Cloud-native deployment

**Original OJS** is a **mature, feature-rich platform** that provides:
- Extensive feature set (OAI-PMH, DOI, payments, etc.)
- Large plugin ecosystem
- Proven stability
- Community support

Both serve different purposes: Teckiz OJS for SaaS providers, Original OJS for individual journal installations.

---

## External Integrations & Libraries

**Note**: See [INTEGRATIONS.md](./INTEGRATIONS.md) for a comprehensive list of all OJS external service integrations that should be implemented in Teckiz OJS.

Key integrations from OJS that need to be added:
- DOI services (CrossRef, DataCite)
- ORCID integration
- OAI-PMH protocol
- DOAJ integration
- Payment gateways (PayPal)
- Statistics (COUNTER, SUSHI)
- Citation styles (CSL)
- RSS/Atom feeds
- And more...

See [INTEGRATION_CHECKLIST.md](./INTEGRATION_CHECKLIST.md) for implementation tracking.

