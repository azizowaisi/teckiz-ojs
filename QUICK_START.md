# Quick Start Guide - OJS Integrations

Get your integrations up and running quickly!

## 🚀 Quick Setup (5 minutes)

### 1. Install Dependencies

```bash
cd backend
composer require league/oauth2-client guzzlehttp/guzzle symfony/http-client
```

### 2. Create Database Migration

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### 3. Add Environment Variables

Add to `backend/.env` (minimum required):

```env
# At minimum, add these for testing
CROSSREF_USERNAME=
CROSSREF_PASSWORD=
ORCID_CLIENT_ID=
ORCID_CLIENT_SECRET=
ORCID_REDIRECT_URI=http://localhost:8000/api/orcid/callback
DOAJ_API_KEY=
PAYPAL_CLIENT_ID=
PAYPAL_CLIENT_SECRET=
PAYPAL_API_URL=https://api.sandbox.paypal.com
PAYPAL_TEST_MODE=true
```

**Note**: Services will work without credentials (they'll just return "not configured" errors). You can test the endpoints without full configuration.

### 4. Test Basic Endpoints

```bash
# Test OAI-PMH (no auth needed)
curl "http://localhost:8000/oai?verb=Identify"

# Test RSS Feed (no auth needed)
curl "http://localhost:8000/feed/journal/{journal-id}/rss"

# Test Citation (no auth needed)
curl "http://localhost:8000/api/citation/article/{article-id}?style=apa"
```

---

## 📋 Integration Status

### ✅ Ready to Use (No Configuration Needed)
- **OAI-PMH** - Works with defaults
- **RSS/Atom Feeds** - Works immediately
- **Citation Styles** - Works immediately
- **Google Scholar Metadata** - Works immediately
- **Dublin Core Metadata** - Works immediately
- **PubMed Export** - Works immediately

### ⚙️ Requires API Credentials
- **DOI Services** (CrossRef/DataCite) - Need API credentials
- **ORCID** - Need OAuth app credentials
- **DOAJ** - Need API key
- **PayPal** - Need app credentials
- **COUNTER Statistics** - Works, but needs usage tracking setup

---

## 🧪 Test Without Full Setup

### Test OAI-PMH

```bash
# Identify repository
curl "http://localhost:8000/oai?verb=Identify"

# List metadata formats
curl "http://localhost:8000/oai?verb=ListMetadataFormats"

# List records (if you have articles)
curl "http://localhost:8000/oai?verb=ListRecords&metadataPrefix=oai_dc"
```

### Test Citations

```bash
# Get APA citation
curl "http://localhost:8000/api/citation/article/{article-id}?style=apa"

# Export RIS
curl "http://localhost:8000/api/citation/article/{article-id}/ris" -o article.ris

# Export BibTeX
curl "http://localhost:8000/api/citation/article/{article-id}/bibtex" -o article.bib
```

### Test Metadata

```bash
# Get Google Scholar metadata
curl "http://localhost:8000/api/metadata/article/{article-id}/google-scholar"

# Get Dublin Core metadata
curl "http://localhost:8000/api/metadata/article/{article-id}/dublin-core"

# Get all metadata
curl "http://localhost:8000/api/metadata/article/{article-id}/all"
```

### Test Feeds

```bash
# Journal RSS feed
curl "http://localhost:8000/feed/journal/{journal-id}/rss"

# Journal Atom feed
curl "http://localhost:8000/feed/journal/{journal-id}/atom"

# Issue RSS feed
curl "http://localhost:8000/feed/issue/{issue-id}/rss"
```

---

## 🔧 Configure Services (When Ready)

### DOI Services

1. **CrossRef**: Get credentials from https://www.crossref.org/
2. **DataCite**: Get credentials from https://datacite.org/
3. Add to `.env`:
   ```env
   CROSSREF_USERNAME=your_username
   CROSSREF_PASSWORD=your_password
   DATACITE_USERNAME=your_username
   DATACITE_PASSWORD=your_password
   DATACITE_PREFIX=10.XXXXX
   ```

### ORCID

1. Register at https://orcid.org/developers
2. Create application
3. Add to `.env`:
   ```env
   ORCID_CLIENT_ID=your_client_id
   ORCID_CLIENT_SECRET=your_secret
   ORCID_REDIRECT_URI=http://yourdomain.com/api/orcid/callback
   ```

### DOAJ

1. Request API key from DOAJ support
2. Add to `.env`:
   ```env
   DOAJ_API_KEY=your_api_key
   ```

### PayPal

1. Create app at https://developer.paypal.com/
2. Add to `.env`:
   ```env
   PAYPAL_CLIENT_ID=your_client_id
   PAYPAL_CLIENT_SECRET=your_secret
   PAYPAL_TEST_MODE=true  # false for production
   ```

---

## 📊 Usage Statistics Setup

### Track Article Views

Add to your article view controller:

```php
use App\Service\Statistics\UsageTrackingService;

// In your view action
$trackingService->trackArticleRequest(
    $article->getId(),
    $user->getCompany(),
    $request->getClientIp(),
    $request->headers->get('User-Agent')
);
```

### Generate Reports

```bash
# Title Report
curl -H "Authorization: Bearer {token}" \
  "http://localhost:8000/api/statistics/counter/tr?from=2024-01-01&until=2024-12-31"

# Platform Report
curl -H "Authorization: Bearer {token}" \
  "http://localhost:8000/api/statistics/counter/pr"
```

---

## 🎯 Next Steps

1. **Test Basic Features** - Try OAI-PMH, citations, feeds
2. **Get API Credentials** - Set up accounts with external services
3. **Configure Services** - Add credentials to `.env`
4. **Integrate Frontend** - Add UI components for ORCID, citations, etc.
5. **Set Up Tracking** - Add usage tracking to article views
6. **Go Live** - Deploy and test in production

---

## 📚 Documentation

- **Full Setup Guide**: See `SETUP_INTEGRATIONS.md`
- **Integration Details**: See `INTEGRATIONS.md`
- **API Reference**: Visit `/api` endpoint for OpenAPI docs
- **Phase Summaries**: 
  - `IMPLEMENTATION_SUMMARY.md` (Phase 1)
  - `PHASE2_IMPLEMENTATION.md` (Phase 2)
  - `PHASE3_IMPLEMENTATION.md` (Phase 3)

---

## 🆘 Troubleshooting

### Services Not Working?

1. Check `.env` file has variables (even if empty)
2. Clear cache: `php bin/console cache:clear`
3. Check logs: `var/log/dev.log`

### Migration Issues?

```bash
# Check migration status
php bin/console doctrine:migrations:status

# Rollback if needed
php bin/console doctrine:migrations:migrate prev
```

### API Errors?

- Check service logs
- Verify API credentials
- Test with curl/Postman first
- Check rate limits

---

**You're ready to go!** Start with the endpoints that don't need credentials, then add API keys as you get them.

