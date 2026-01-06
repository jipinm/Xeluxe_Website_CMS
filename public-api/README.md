# Xeluxe Public API

Public-facing REST APIs for the Xeluxe CMS website frontend.

## 📁 Files

| File | Purpose | Authentication |
|------|---------|----------------|
| `settings.php` | Site-wide settings | None |
| `services.php` | Services & categories | None |
| `projects.php` | Projects/portfolio | None |
| `blog.php` | Blog posts/insights | None |
| `careers.php` | Job listings | None |
| `about-us.php` | Company information | None |
| `clients.php` | Client logos | None |
| `recognitions.php` | Awards/certifications | None |
| `seo.php` | SEO metadata | None |
| `addresses.php` | Office locations | None |

## 🚀 Quick Start

### Test an Endpoint
```bash
curl http://xeluxe-admin.local/public-api/settings.php
```

### Fetch Service by Slug
```bash
# Method 1: Query parameter
curl "http://xeluxe-admin.local/public-api/services.php?action=get&slug=fire-safety-engineering"

# Method 2: Path-based (clean URL)
curl http://xeluxe-admin.local/public-api/services.php/fire-safety-engineering
```

## 📚 Documentation

- **Complete API Reference:** `../PUBLIC-API-DOCUMENTATION.md`
- **Testing Guide:** `../PUBLIC-API-TESTING-GUIDE.md`
- **Postman Collection:** `../Xeluxe-Public-API.postman_collection.json`

## ✨ Features

- ✅ **No Authentication Required** - All endpoints are public
- ✅ **CORS Enabled** - Works from any origin (`Access-Control-Allow-Origin: *`)
- ✅ **HTTP Caching** - 5-minute cache headers for performance
- ✅ **Slug-Based Fetching** - Clean URLs for all content types
- ✅ **JSON Field Parsing** - Automatic parsing of complex fields
- ✅ **Status Filtering** - Only returns active/published content

## 🔧 Usage Examples

### JavaScript/Fetch
```javascript
// Get all services
fetch('http://xeluxe-admin.local/public-api/services.php?action=list')
  .then(res => res.json())
  .then(data => console.log(data.services));

// Get featured projects
fetch('http://xeluxe-admin.local/public-api/projects.php?action=list&featured=1&limit=6')
  .then(res => res.json())
  .then(data => console.log(data.projects));

// Get blog post by slug
fetch('http://xeluxe-admin.local/public-api/blog.php/future-of-fire-safety')
  .then(res => res.json())
  .then(data => console.log(data.post));
```

### React
```javascript
import { useEffect, useState } from 'react';

function HomePage() {
  const [settings, setSettings] = useState(null);
  
  useEffect(() => {
    fetch('http://xeluxe-admin.local/public-api/settings.php')
      .then(res => res.json())
      .then(data => setSettings(data.settings));
  }, []);
  
  return <h1>{settings?.home.hero_title}</h1>;
}
```

### Vue 3
```vue
<script setup>
import { ref, onMounted } from 'vue';

const projects = ref([]);

onMounted(async () => {
  const response = await fetch(
    'http://xeluxe-admin.local/public-api/projects.php?action=list&featured=1&limit=6'
  );
  const data = await response.json();
  projects.value = data.projects;
});
</script>

<template>
  <div v-for="project in projects" :key="project.id">
    {{ project.title }}
  </div>
</template>
```

## 🎯 Common Endpoints

### Get All Settings
```
GET /settings.php
```

### List Services
```
GET /services.php?action=list
```

### Get Service by Slug
```
GET /services.php?action=get&slug={slug}
GET /services.php/{slug}
```

### List Projects (Featured, Limited)
```
GET /projects.php?action=list&featured=1&limit=6
```

### Get Project by Slug
```
GET /projects.php?action=get&slug={slug}
GET /projects.php/{slug}
```

### List Blog Posts
```
GET /blog.php?action=list&limit=10
```

### Get Blog Post by Slug
```
GET /blog.php?action=get&slug={slug}
GET /blog.php/{slug}
```

### List Jobs
```
GET /careers.php?action=list
```

### Get Job by Slug
```
GET /careers.php?action=get&slug={slug}
GET /careers.php/{slug}
```

### Get SEO Data
```
GET /seo.php?page=home
GET /seo.php?page=services
GET /seo.php?page=projects
```

## 📊 Response Format

### Success Response
```json
{
  "success": true,
  "data_key": { ... }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error description"
}
```

## 🔒 Security

- All endpoints use read-only database operations
- Only published/active content is returned
- SQL injection protection via prepared statements
- XSS protection via proper JSON encoding

## 🌐 CORS Configuration

All public API endpoints allow requests from any origin:

```
Access-Control-Allow-Origin: *
Access-Control-Allow-Methods: GET, OPTIONS
Access-Control-Allow-Headers: Content-Type, Accept
```

**Note:** Admin APIs (`/api/`) have restricted CORS with whitelisted origins.

## 📦 Dependencies

- PHP 7.4+
- PDO MySQL extension
- `config/config.php` - Database configuration
- `config/cors.php` - CORS headers
- `config/database.php` - Database connection class

## 🐛 Troubleshooting

### CORS Errors
Make sure `config/cors.php` is included at the top of each endpoint file.

### 404 Errors (Slug Not Found)
- Verify the slug exists in the database
- Check if the item is active/published
- Ensure the slug is URL-encoded properly

### Empty Results
- Check database tables have data
- Verify items are marked as active/published
- Check SQL WHERE clauses for status filters

### JSON Parsing Issues
- Ensure database columns contain valid JSON
- Check that `json_decode()` is called for JSON fields

## 📞 Support

For detailed documentation and troubleshooting:
1. Read `PUBLIC-API-DOCUMENTATION.md`
2. Review `PUBLIC-API-TESTING-GUIDE.md`
3. Import `Xeluxe-Public-API.postman_collection.json` to test endpoints
4. Check PHP error logs in `/logs/`

## 🔄 Updates

When adding new endpoints:
1. Create PHP file in this directory
2. Include `config/cors.php` for CORS support
3. Add to documentation
4. Update Postman collection
5. Test thoroughly using testing guide

---

**Base URL:** `http://xeluxe-admin.local/public-api/`

**Version:** 1.0  
**Last Updated:** November 2025
