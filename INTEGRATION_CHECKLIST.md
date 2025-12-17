# Integration Implementation Checklist

This checklist tracks the implementation of OJS integrations in Teckiz OJS.

## Phase 1: Critical Integrations 🔴

### DOI Services
- [ ] Create DOI entity/service structure
- [ ] Implement CrossRef API integration
- [ ] Implement DataCite API integration
- [ ] Add DOI fields to Article entity
- [ ] Add DOI fields to Issue entity
- [ ] Create DOI registration service interface
- [ ] Implement automatic DOI registration on publication
- [ ] Add DOI configuration to Company/Journal settings
- [ ] Create DOI registration API endpoints
- [ ] Add DOI status tracking
- [ ] Implement batch DOI registration
- [ ] Add DOI validation

### ORCID Integration
- [ ] Add `orcidId` field to User entity
- [ ] Install OAuth2 client library
- [ ] Create ORCID OAuth service
- [ ] Implement ORCID authentication flow
- [ ] Create ORCID API service
- [ ] Implement sending works to ORCID
- [ ] Implement sending reviews to ORCID
- [ ] Create ORCID profile import
- [ ] Add ORCID linking UI in frontend
- [ ] Create ORCID API endpoints
- [ ] Add ORCID configuration

### OAI-PMH Protocol
- [ ] Create OAI controller
- [ ] Implement OAI-PMH 2.0 protocol
- [ ] Create Dublin Core metadata formatter
- [ ] Create MARC metadata formatter
- [ ] Create MARCXML metadata formatter
- [ ] Implement resumption tokens
- [ ] Add date-based filtering
- [ ] Implement set support
- [ ] Create journal-specific OAI endpoint
- [ ] Create site-wide OAI endpoint
- [ ] Add OAI configuration

## Phase 2: Important Integrations 🟡

### DOAJ Integration
- [ ] Create DOAJ service
- [ ] Implement DOAJ API integration
- [ ] Create DOAJ JSON export format
- [ ] Create DOAJ XML export format
- [ ] Implement article registration
- [ ] Implement journal registration
- [ ] Add DOAJ status tracking
- [ ] Create DOAJ registration jobs
- [ ] Add DOAJ configuration

### COUNTER Statistics
- [ ] Create UsageEvent entity
- [ ] Create UsageStats entity
- [ ] Implement usage event tracking
- [ ] Create COUNTER 5 report generator
- [ ] Implement TR (Title Report)
- [ ] Implement PR (Platform Report)
- [ ] Implement IR (Item Report)
- [ ] Implement DR (Database Report)
- [ ] Create statistics compilation jobs
- [ ] Add statistics API endpoints
- [ ] Create statistics dashboard

### Citation Styles (CSL)
- [ ] Install CSL processor library
- [ ] Create CitationService
- [ ] Implement citation style rendering
- [ ] Add citation export (RIS, BibTeX)
- [ ] Create citation style configuration
- [ ] Add citation preview

### RSS/Atom Feeds
- [ ] Create FeedController
- [ ] Implement RSS 2.0 format
- [ ] Implement Atom format
- [ ] Create journal-level feeds
- [ ] Create issue-level feeds
- [ ] Create article feeds
- [ ] Add feed configuration

## Phase 3: Nice to Have 🟢

### Payment Gateways
- [ ] Create Payment entity
- [ ] Create Subscription entity
- [ ] Install PayPal SDK
- [ ] Implement PayPal payment processing
- [ ] Create payment API endpoints
- [ ] Implement payment status tracking
- [ ] Add refund handling
- [ ] Create manual payment option
- [ ] Add payment configuration

### PubMed Export
- [ ] Create PubMedService
- [ ] Implement PubMed XML format
- [ ] Create PubMed export endpoint
- [ ] Add PubMed metadata mapping
- [ ] Implement batch export

### Google Scholar Optimization
- [ ] Add Google Scholar meta tags
- [ ] Optimize citation format
- [ ] Create sitemap generation
- [ ] Add structured data markup

### Dublin Core Metadata
- [ ] Create Dublin Core meta tag generator
- [ ] Add DC11 format support
- [ ] Implement HTML meta tag injection

## Infrastructure & Setup

### Dependencies
- [ ] Add Guzzle HTTP client (if not already)
- [ ] Add OAuth2 client library
- [ ] Add PayPal SDK
- [ ] Add CSL processor library
- [ ] Update composer.json
- [ ] Update package.json (if needed)

### Database
- [ ] Create DOI migration
- [ ] Create ORCID migration
- [ ] Create Payment migration
- [ ] Create Statistics migration
- [ ] Add indexes for performance

### Configuration
- [ ] Add service credentials to .env.example
- [ ] Create service configuration files
- [ ] Add feature flags
- [ ] Document configuration options

### API Endpoints
- [ ] Document all new API endpoints
- [ ] Add OpenAPI annotations
- [ ] Update API documentation
- [ ] Add authentication/authorization

### Background Jobs
- [ ] Set up Symfony Messenger or similar
- [ ] Create DOI registration job
- [ ] Create DOAJ registration job
- [ ] Create statistics compilation job
- [ ] Create ORCID sync job

### Testing
- [ ] Unit tests for services
- [ ] Integration tests for APIs
- [ ] Mock external services
- [ ] Test error handling
- [ ] Test retry mechanisms

### Documentation
- [ ] Document each integration
- [ ] Add setup instructions
- [ ] Create API documentation
- [ ] Add troubleshooting guide

### Frontend
- [ ] ORCID linking UI
- [ ] DOI display components
- [ ] Payment forms
- [ ] Statistics dashboard
- [ ] Feed links

## Progress Tracking

**Last Updated**: [Date]
**Phase 1 Progress**: 0/33 tasks (0%)
**Phase 2 Progress**: 0/24 tasks (0%)
**Phase 3 Progress**: 0/16 tasks (0%)
**Overall Progress**: 0/73 tasks (0%)

## Notes

- Prioritize based on customer needs
- Some integrations may require external service accounts
- Test thoroughly with sandbox/test environments first
- Consider rate limiting for external API calls
- Implement proper error handling and retry logic
- Add monitoring and logging for all external services

