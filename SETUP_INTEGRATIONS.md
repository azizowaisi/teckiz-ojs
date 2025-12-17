# Integration Setup Guide

Complete step-by-step guide to set up all OJS integrations in Teckiz OJS.

## Prerequisites

- PHP 8.3+
- Composer
- MySQL 8+
- Node.js 20+ (for frontend)
- Docker & Docker Compose (optional)

---

## Step 1: Install Dependencies

```bash
cd backend
composer require league/oauth2-client guzzlehttp/guzzle symfony/http-client
```

---

## Step 2: Database Migration

### Create Migration

```bash
cd backend
php bin/console make:migration
```

This will create a migration file for:
- `UsageEvent` entity
- `Payment` entity
- `Subscription` entity
- Updated `Article` and `Issue` entities (DOI fields)

### Review Migration

Check the generated migration file in `backend/migrations/` to ensure it includes:
- `usage_events` table
- `payments` table
- `subscriptions` table
- DOI fields in `articles` and `issues` tables

### Run Migration

```bash
php bin/console doctrine:migrations:migrate
```

---

## Step 3: Environment Configuration

### Update `.env` File

Add the following to `backend/.env`:

```env
### DOI Configuration - CrossRef
CROSSREF_API_URL=https://api.crossref.org/v2/deposits
CROSSREF_DEPOSITOR_NAME=Your Organization Name
CROSSREF_DEPOSITOR_EMAIL=depositor@yourdomain.com
CROSSREF_USERNAME=your_crossref_username
CROSSREF_PASSWORD=your_crossref_password

### DOI Configuration - DataCite
DATACITE_API_URL=https://api.datacite.org
DATACITE_USERNAME=your_datacite_username
DATACITE_PASSWORD=your_datacite_password
DATACITE_PREFIX=10.XXXXX

### ORCID Configuration
ORCID_CLIENT_ID=your_orcid_client_id
ORCID_CLIENT_SECRET=your_orcid_client_secret
ORCID_REDIRECT_URI=http://localhost:8000/api/orcid/callback
ORCID_API_URL=https://pub.orcid.org/v3.0

### OAI-PMH Configuration
OAI_REPOSITORY_NAME=Teckiz OJS Repository
OAI_BASE_URL=http://localhost:8000/oai
OAI_ADMIN_EMAIL=admin@yourdomain.com
OAI_REPOSITORY_ID=oai:yourdomain.com

### DOAJ Configuration
DOAJ_API_URL=https://doaj.org/api/v3
DOAJ_API_KEY=your_doaj_api_key

### PayPal Configuration
PAYPAL_CLIENT_ID=your_paypal_client_id
PAYPAL_CLIENT_SECRET=your_paypal_client_secret
PAYPAL_API_URL=https://api.sandbox.paypal.com
PAYPAL_TEST_MODE=true
```

### Environment-Specific Configuration

For production, update:
- `ORCID_REDIRECT_URI` to your production URL
- `OAI_BASE_URL` to your production URL
- `PAYPAL_API_URL` to `https://api.paypal.com`
- `PAYPAL_TEST_MODE=false`

---

## Step 4: Get API Credentials

### CrossRef

1. Visit [CrossRef](https://www.crossref.org/)
2. Create an account
3. Request DOI prefix
4. Get API credentials from dashboard

### DataCite

1. Visit [DataCite](https://datacite.org/)
2. Create an account
3. Register for DOI prefix
4. Get API credentials

### ORCID

1. Visit [ORCID](https://orcid.org/)
2. Register as a developer
3. Create an application
4. Get Client ID and Secret
5. Set redirect URI: `http://yourdomain.com/api/orcid/callback`

### DOAJ

1. Visit [DOAJ](https://doaj.org/)
2. Create an account
3. Request API key from support
4. Wait for approval (can take time)

### PayPal

1. Visit [PayPal Developer](https://developer.paypal.com/)
2. Create an account
3. Create a new app
4. Get Client ID and Secret
5. For production, use live credentials

---

## Step 5: Verify Service Configuration

### Check Service Registration

```bash
cd backend
php bin/console debug:container | grep -i "Service\\"
```

You should see all services registered:
- `App\Service\Doi\CrossRefService`
- `App\Service\Doi\DataCiteService`
- `App\Service\Orcid\OrcidService`
- `App\Service\Oai\OaiService`
- etc.

### Test Configuration

Create a test script `backend/test_integrations.php`:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

echo "Checking integrations...\n\n";

// Check DOI services
echo "CrossRef configured: " . (!empty($_ENV['CROSSREF_USERNAME']) ? 'Yes' : 'No') . "\n";
echo "DataCite configured: " . (!empty($_ENV['DATACITE_USERNAME']) ? 'Yes' : 'No') . "\n";

// Check ORCID
echo "ORCID configured: " . (!empty($_ENV['ORCID_CLIENT_ID']) ? 'Yes' : 'No') . "\n";

// Check DOAJ
echo "DOAJ configured: " . (!empty($_ENV['DOAJ_API_KEY']) ? 'Yes' : 'No') . "\n";

// Check PayPal
echo "PayPal configured: " . (!empty($_ENV['PAYPAL_CLIENT_ID']) ? 'Yes' : 'No') . "\n";

echo "\nDone!\n";
```

Run it:
```bash
php backend/test_integrations.php
```

---

## Step 6: Test API Endpoints

### Test OAI-PMH (No auth required)

```bash
curl "http://localhost:8000/oai?verb=Identify"
```

Should return XML with repository information.

### Test DOI Service (Requires auth)

```bash
# First, get auth token
TOKEN="your_jwt_token"

# Test DOI check
curl -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8000/api/doi/check/10.1234/test"
```

### Test ORCID Authorization

```bash
curl -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8000/api/orcid/authorize"
```

Should return authorization URL.

### Test Citation Service

```bash
curl "http://localhost:8000/api/citation/article/{article-id}?style=apa"
```

### Test RSS Feed

```bash
curl "http://localhost:8000/feed/journal/{journal-id}/rss"
```

---

## Step 7: Frontend Integration

### Add ORCID Linking

In your Vue.js frontend, add ORCID linking component:

```vue
<template>
  <div>
    <button @click="linkOrcid" v-if="!user.orcid">
      Link ORCID Account
    </button>
    <span v-else>ORCID: {{ user.orcid }}</span>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import api from '@/services/api'

const user = ref({ orcid: null })

const linkOrcid = async () => {
  const response = await api.get('/api/orcid/authorize')
  window.location.href = response.data.authorization_url
}
</script>
```

### Add Citation Export

```vue
<template>
  <div class="citation-export">
    <button @click="exportRis">Export RIS</button>
    <button @click="exportBibtex">Export BibTeX</button>
    <select v-model="citationStyle" @change="updateCitation">
      <option value="apa">APA</option>
      <option value="mla">MLA</option>
      <option value="chicago">Chicago</option>
    </select>
  </div>
</template>

<script setup>
import api from '@/services/api'

const exportRis = async () => {
  const response = await api.get(`/api/citation/article/${articleId}/ris`, {
    responseType: 'blob'
  })
  // Download file
}

const exportBibtex = async () => {
  const response = await api.get(`/api/citation/article/${articleId}/bibtex`, {
    responseType: 'blob'
  })
  // Download file
}
</script>
```

### Add Feed Links

In your journal template:

```html
<link rel="alternate" type="application/rss+xml" 
      href="/feed/journal/{{ journalId }}/rss" />
<link rel="alternate" type="application/atom+xml" 
      href="/feed/journal/{{ journalId }}/atom" />
```

### Add Metadata Tags

In your article page template:

```html
<head>
  <!-- Google Scholar -->
  <meta name="citation_title" content="{{ article.title }}">
  <meta name="citation_author" content="{{ article.author }}">
  <meta name="citation_publication_date" content="{{ article.publishedDate }}">
  <!-- ... more tags ... -->
  
  <!-- Dublin Core -->
  <meta name="DC.Title" content="{{ article.title }}">
  <meta name="DC.Creator" content="{{ article.author }}">
  <!-- ... more tags ... -->
</head>
```

Or use the API to generate tags dynamically:

```javascript
// Fetch metadata
const metadata = await api.get(`/api/metadata/article/${articleId}/all`)

// Inject into page
document.head.insertAdjacentHTML('beforeend', metadata.data.google_scholar.html_tags)
document.head.insertAdjacentHTML('beforeend', metadata.data.dublin_core.html_tags)
```

---

## Step 8: Usage Tracking Integration

### Track Article Views

In your article view controller/component:

```php
// Backend - ArticleController.php
use App\Service\Statistics\UsageTrackingService;

public function view(string $id, Request $request, UsageTrackingService $trackingService)
{
    $article = $this->articleRepository->find($id);
    $user = $this->getUser();
    
    // Track view
    if ($user) {
        $trackingService->trackArticleRequest(
            $article->getId(),
            $user->getCompany(),
            $request->getClientIp(),
            $request->headers->get('User-Agent')
        );
    }
    
    return $this->render('article/view.html.twig', [
        'article' => $article
    ]);
}
```

Or via API:

```javascript
// Frontend
await api.post('/api/statistics/track', {
  event_type: 'request',
  entity_type: 'article',
  entity_id: articleId
})
```

---

## Step 9: Payment Integration

### Create Payment Flow

```javascript
// Frontend - Payment flow
const createPayment = async (amount, type) => {
  const response = await api.post('/api/payment/create', {
    payment_type: type,
    amount: amount,
    currency: 'USD'
  })
  
  // Redirect to PayPal
  window.location.href = response.data.approval_url
}

// Handle PayPal callback
const executePayment = async (paymentId, payerId) => {
  await api.post('/api/payment/execute', {
    payment_id: paymentId,
    payer_id: payerId
  })
}
```

---

## Step 10: Testing Checklist

### DOI Integration
- [ ] Test CrossRef DOI registration
- [ ] Test DataCite DOI registration
- [ ] Test DOI status checking
- [ ] Test metadata updates

### ORCID Integration
- [ ] Test OAuth flow
- [ ] Test profile retrieval
- [ ] Test sending works to ORCID
- [ ] Test sending reviews to ORCID

### OAI-PMH
- [ ] Test Identify verb
- [ ] Test ListMetadataFormats
- [ ] Test ListRecords
- [ ] Test GetRecord
- [ ] Validate with OAI validator tool

### DOAJ
- [ ] Test journal registration
- [ ] Test article registration
- [ ] Test status checking

### Statistics
- [ ] Test usage tracking
- [ ] Test COUNTER report generation
- [ ] Test CSV export

### Citations
- [ ] Test all citation styles
- [ ] Test RIS export
- [ ] Test BibTeX export

### Feeds
- [ ] Test RSS feed generation
- [ ] Test Atom feed generation
- [ ] Validate feed format

### Payments
- [ ] Test payment creation
- [ ] Test payment execution
- [ ] Test refunds (in sandbox)

### Metadata
- [ ] Test Google Scholar tags
- [ ] Test Dublin Core tags
- [ ] Verify in page source

---

## Troubleshooting

### Service Not Configured Errors

If you see "service is not configured" errors:
1. Check `.env` file has all required variables
2. Clear Symfony cache: `php bin/console cache:clear`
3. Restart PHP-FPM/web server

### OAuth Redirect Issues

If ORCID/PayPal redirects fail:
1. Verify redirect URI matches exactly
2. Check URL encoding
3. Ensure HTTPS in production

### DOI Registration Fails

1. Verify API credentials
2. Check DOI prefix is correct
3. Ensure metadata is complete
4. Check API rate limits

### OAI-PMH Not Working

1. Check base URL configuration
2. Verify repository ID format
3. Test with OAI validator: http://www.openarchives.org/Register/ValidateSite

---

## Production Checklist

Before going to production:

- [ ] Update all URLs to production domains
- [ ] Switch PayPal to live mode
- [ ] Use production API credentials
- [ ] Enable HTTPS everywhere
- [ ] Set up proper logging
- [ ] Configure rate limiting
- [ ] Set up monitoring
- [ ] Test all integrations in production environment
- [ ] Document API endpoints for users
- [ ] Set up backup procedures

---

## Support

For issues or questions:
- Check documentation files in project root
- Review API documentation at `/api`
- Check service logs in `var/log/`
- Verify environment configuration

---

## Next Steps

1. **Customize**: Adjust services for your specific needs
2. **Extend**: Add more citation styles or metadata formats
3. **Monitor**: Set up monitoring for API usage
4. **Optimize**: Cache frequently accessed data
5. **Document**: Create user-facing documentation

---

**You're all set!** 🎉

All integrations are configured and ready to use. Start testing with your API credentials and integrate the frontend components as needed.

