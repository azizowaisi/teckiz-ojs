# OJS Integrations & External Services - Implementation Plan

This document lists all external services, libraries, and integrations from OJS that should be implemented in Teckiz OJS.

## Current Status

### ✅ Already Implemented
- **AWS S3** - File storage via `league/flysystem-aws-s3-v3`
- **Email Service** - Basic email functionality via Symfony Mailer
- **REST API** - API Platform integration

### ❌ Missing Integrations

---

## 1. DOI (Digital Object Identifier) Services

### 1.1 CrossRef Integration
**Purpose**: Register DOIs with CrossRef for articles, issues, and galleys

**OJS Implementation**: `plugins/generic/crossref/`

**Required Features**:
- CrossRef API integration
- Automatic DOI registration on publication
- DOI metadata export (XML format)
- Batch DOI registration
- DOI status checking

**Symfony Implementation**:
```php
// Service: App\Service\CrossRefService
// Entity: Add DOI fields to Article, Issue entities
// API Resource: DOI registration endpoints
```

**Dependencies**:
- HTTP client (Guzzle already available)
- XML generation library
- CrossRef API credentials

**Priority**: 🔴 High (Critical for academic publishing)

---

### 1.2 DataCite Integration
**Purpose**: Alternative DOI registration agency

**OJS Implementation**: `plugins/generic/datacite/`

**Required Features**:
- DataCite API integration
- DOI registration and updates
- Metadata deposit (DataCite XML format)
- Handle DataCite-specific metadata requirements

**Symfony Implementation**:
```php
// Service: App\Service\DataCiteService
// Similar structure to CrossRef
```

**Priority**: 🟡 Medium (Alternative to CrossRef)

---

### 1.3 DOI Plugin System
**Purpose**: Abstract DOI registration to support multiple agencies

**OJS Implementation**: `plugins/pubIds/` (URN, DOI base classes)

**Required Features**:
- Plugin interface for DOI registration agencies
- Configurable DOI prefix per journal/company
- Automatic DOI assignment
- DOI format validation

**Symfony Implementation**:
```php
// Interface: App\Service\DoiRegistrationAgencyInterface
// Implementations: CrossRefService, DataCiteService
// Configuration: Company/Journal settings for DOI agency
```

**Priority**: 🔴 High

---

## 2. ORCID Integration

**Purpose**: Link authors and reviewers with ORCID profiles

**OJS Implementation**: `classes/orcid/`, `api/v1/orcid/`

**Required Features**:
- ORCID OAuth authentication
- Link user accounts to ORCID IDs
- Send publication data to ORCID (works)
- Send review data to ORCID
- ORCID profile import
- ORCID API v3 integration

**Symfony Implementation**:
```php
// Service: App\Service\OrcidService
// Entity: Add orcidId field to User entity
// Controller: App\Controller\OrcidController
// OAuth: Symfony OAuth2 client
```

**Dependencies**:
- `symfony/oauth2-client` or `league/oauth2-client`
- ORCID API credentials

**Priority**: 🔴 High (Standard in academic publishing)

---

## 3. OAI-PMH (Open Archives Initiative Protocol for Metadata Harvesting)

**Purpose**: Allow metadata harvesters to collect article metadata

**OJS Implementation**: `classes/oai/`, `pages/oai/`

**Required Features**:
- OAI-PMH 2.0 protocol implementation
- Multiple metadata formats:
  - Dublin Core (DC)
  - MARC
  - MARCXML
  - RFC1807
  - JATS (if needed)
- Set support (journals, issues, articles)
- Resumption tokens for large result sets
- Date-based filtering
- Journal-specific and site-wide OAI endpoints

**Symfony Implementation**:
```php
// Controller: App\Controller\OaiController
// Service: App\Service\OaiService
// Formatters: App\Service\Oai\DublinCoreFormatter, etc.
// Endpoint: /oai (or /api/oai)
```

**Dependencies**:
- XML generation (already available via Symfony)
- OAI-PMH protocol library (or custom implementation)

**Priority**: 🔴 High (Required for indexing in databases like DOAJ, BASE, etc.)

---

## 4. DOAJ (Directory of Open Access Journals) Integration

**Purpose**: Register journals and articles with DOAJ

**OJS Implementation**: `plugins/generic/doaj/`

**Required Features**:
- DOAJ API integration
- Automatic article registration
- Journal registration
- DOAJ JSON/XML export format
- Status tracking (registered, pending, rejected)

**Symfony Implementation**:
```php
// Service: App\Service\DoajService
// Entity: Add DOAJ status fields
// Jobs: Background jobs for DOAJ registration
```

**Dependencies**:
- DOAJ API credentials
- JSON/XML export

**Priority**: 🟡 Medium (Important for open access journals)

---

## 5. PubMed Integration

**Purpose**: Export articles to PubMed/PubMed Central

**OJS Implementation**: `plugins/importexport/pubmed/`

**Required Features**:
- PubMed XML format export
- Article metadata mapping to PubMed format
- Batch export functionality
- FTP upload to PubMed (optional)

**Symfony Implementation**:
```php
// Service: App\Service\PubMedService
// Export: App\Service\Export\PubMedExporter
// Format: PubMed XML schema
```

**Priority**: 🟡 Medium (For biomedical journals)

---

## 6. Payment Gateways

### 6.1 PayPal Integration
**Purpose**: Process subscription and article processing fees

**OJS Implementation**: `plugins/paymethod/paypal/`

**Required Features**:
- PayPal payment processing
- Subscription payments
- One-time payments (article processing fees)
- Payment status tracking
- Refund handling
- Test mode support

**Symfony Implementation**:
```php
// Service: App\Service\Payment\PayPalService
// Entity: Payment, Subscription entities
// Controller: App\Controller\PaymentController
```

**Dependencies**:
- `omnipay/paypal` or PayPal SDK
- PayPal API credentials

**Priority**: 🟡 Medium (If subscriptions/fees are needed)

---

### 6.2 Manual Payment
**Purpose**: Track offline payments (bank transfer, check, etc.)

**OJS Implementation**: `plugins/paymethod/manual/`

**Required Features**:
- Payment record creation
- Manual payment approval workflow
- Payment notifications

**Priority**: 🟢 Low

---

## 7. Statistics & Usage Tracking

### 7.1 COUNTER Statistics
**Purpose**: Standardized usage statistics (COUNTER 5 compliant)

**OJS Implementation**: `classes/statistics/`, `classes/sushi/`

**Required Features**:
- COUNTER 5 report generation:
  - TR (Title Report)
  - PR (Platform Report)
  - IR (Item Report)
  - DR (Database Report)
- Usage event tracking
- Aggregation and compilation
- Report export (CSV, TSV, XML)

**Symfony Implementation**:
```php
// Service: App\Service\Statistics\CounterService
// Entity: UsageEvent, UsageStats entities
// Controller: App\Controller\StatisticsController
// Jobs: Background jobs for stats compilation
```

**Priority**: 🟡 Medium (Required for library subscriptions)

---

### 7.2 SUSHI (Standardized Usage Statistics Harvesting Initiative)
**Purpose**: Automated delivery of COUNTER reports

**OJS Implementation**: `classes/sushi/`

**Required Features**:
- SUSHI API implementation
- Automated report delivery
- SUSHI protocol compliance

**Priority**: 🟢 Low (Advanced feature)

---

### 7.3 Google Analytics
**Purpose**: Web analytics integration

**OJS Implementation**: `plugins/generic/googleAnalytics/`

**Required Features**:
- Google Analytics tracking code injection
- Event tracking
- Custom dimensions

**Priority**: 🟢 Low (Can be handled via frontend)

---

## 8. Search & Discovery

### 8.1 Google Scholar
**Purpose**: Optimize for Google Scholar indexing

**OJS Implementation**: `plugins/generic/googleScholar/`

**Required Features**:
- Metadata tags for Google Scholar
- Citation format optimization
- Sitemap generation

**Priority**: 🟡 Medium

---

### 8.2 Dublin Core Metadata
**Purpose**: Standard metadata for search engines

**OJS Implementation**: `plugins/generic/dublinCoreMeta/`

**Required Features**:
- Dublin Core meta tags in HTML
- DC11 format support

**Priority**: 🟡 Medium

---

## 9. Citation & Reference Management

### 9.1 Citation Style Language (CSL)
**Purpose**: Support for various citation styles

**OJS Implementation**: `plugins/generic/citationStyleLanguage/`

**Required Features**:
- CSL processor
- Multiple citation style support (APA, MLA, Chicago, etc.)
- Citation export (RIS, BibTeX, etc.)

**Symfony Implementation**:
```php
// Service: App\Service\CitationService
// Library: citeproc-php or similar
```

**Dependencies**:
- CSL processor library

**Priority**: 🟡 Medium

---

## 10. RSS/Atom Feeds

**Purpose**: Content syndication

**OJS Implementation**: `plugins/generic/webFeed/`, `plugins/generic/announcementFeed/`

**Required Features**:
- RSS 2.0 feeds
- Atom feeds
- Journal-level feeds
- Issue-level feeds
- Article feeds

**Symfony Implementation**:
```php
// Controller: App\Controller\FeedController
// Service: App\Service\FeedService
// Formats: RSS, Atom
```

**Priority**: 🟡 Medium

---

## 11. File Viewers & Formats

### 11.1 PDF.js Viewer
**Purpose**: In-browser PDF viewing

**OJS Implementation**: `plugins/generic/pdfJsViewer/`

**Required Features**:
- PDF.js integration
- Embedded PDF viewer

**Priority**: 🟢 Low (Can use standard PDF.js)

---

### 11.2 HTML Article Galley
**Purpose**: HTML article rendering

**OJS Implementation**: `plugins/generic/htmlArticleGalley/`

**Required Features**:
- HTML article display
- Rich text formatting

**Priority**: 🟡 Medium

---

### 11.3 JATS Template
**Purpose**: JATS XML format support

**OJS Implementation**: `plugins/generic/jatsTemplate/`

**Required Features**:
- JATS XML export
- JATS XML import

**Priority**: 🟢 Low (For specific use cases)

---

## 12. Additional Features

### 12.1 Static Pages
**Purpose**: Custom static content pages

**OJS Implementation**: `plugins/generic/staticPages/`

**Priority**: 🟡 Medium

---

### 12.2 Custom Block Manager
**Purpose**: Manage custom content blocks

**OJS Implementation**: `plugins/generic/customBlockManager/`

**Priority**: 🟢 Low

---

### 12.3 TinyMCE Editor
**Purpose**: Rich text editing

**OJS Implementation**: `plugins/generic/tinymce/`

**Note**: Already available in OJS frontend dependencies

**Priority**: 🟡 Medium (For content editing)

---

## Implementation Priority Matrix

### Phase 1: Critical (Must Have)
1. ✅ **DOI Integration** (CrossRef/DataCite)
2. ✅ **ORCID Integration**
3. ✅ **OAI-PMH Protocol**

### Phase 2: Important (Should Have)
4. ✅ **DOAJ Integration**
5. ✅ **COUNTER Statistics**
6. ✅ **Citation Styles (CSL)**
7. ✅ **RSS/Atom Feeds**

### Phase 3: Nice to Have
8. ✅ **Payment Gateways** (if needed)
9. ✅ **PubMed Export**
10. ✅ **Google Scholar Optimization**
11. ✅ **Dublin Core Metadata**

### Phase 4: Optional
12. ✅ **SUSHI Protocol**
13. ✅ **File Viewers**
14. ✅ **Static Pages**

---

## Technical Implementation Notes

### Service Architecture
All external service integrations should follow this pattern:

```php
namespace App\Service;

interface ExternalServiceInterface
{
    public function authenticate(): bool;
    public function send(array $data): bool;
    public function getStatus(string $id): array;
}

class CrossRefService implements ExternalServiceInterface
{
    // Implementation
}
```

### Configuration
Store API credentials and settings in:
- Environment variables (`.env`)
- Company/Journal settings (database)
- Symfony configuration files

### Error Handling
- Retry mechanisms for failed API calls
- Queue system for background jobs
- Logging for debugging
- User notifications for failures

### Testing
- Mock external APIs for testing
- Integration tests for critical services
- Unit tests for service classes

---

## Dependencies to Add

### Backend (composer.json)
```json
{
  "require": {
    "guzzlehttp/guzzle": "^7.0",
    "symfony/oauth2-client": "^7.0",
    "league/oauth2-client": "^2.7",
    "omnipay/paypal": "^3.0",
    "php-http/guzzle7-adapter": "^1.0"
  }
}
```

### Frontend (package.json)
```json
{
  "dependencies": {
    "@tinymce/tinymce-vue": "^6.1.0",
    "tinymce": "^7.8.0"
  }
}
```

---

## Next Steps

1. **Create integration services structure**
   - `src/Service/Doi/`
   - `src/Service/Orcid/`
   - `src/Service/Oai/`
   - `src/Service/Statistics/`

2. **Add required entities**
   - DOI fields to Article/Issue
   - ORCID ID to User
   - Payment entities
   - Statistics entities

3. **Implement API endpoints**
   - DOI registration endpoints
   - ORCID OAuth endpoints
   - OAI-PMH endpoint
   - Statistics endpoints

4. **Create background jobs**
   - DOI registration jobs
   - DOAJ registration jobs
   - Statistics compilation jobs

5. **Add configuration**
   - Service credentials
   - Feature flags
   - Company/journal settings

---

## References

- [CrossRef API Documentation](https://www.crossref.org/documentation/retrieve-metadata/rest-api/)
- [DataCite API Documentation](https://support.datacite.org/docs/api)
- [ORCID API Documentation](https://pub.orcid.org/v3.0/)
- [OAI-PMH Specification](https://www.openarchives.org/OAI/openarchivesprotocol.html)
- [DOAJ API Documentation](https://doaj.org/api/v3/docs)
- [COUNTER 5 Specification](https://www.projectcounter.org/code-of-practice-sections/usage-reports/)
- [SUSHI Protocol](https://www.niso.org/standards-committees/sushi)

