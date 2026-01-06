# Xeluxe Public API - Postman Collection Guide

## 📦 Collection Overview

The `Xeluxe-Public-API.postman_collection.json` contains **50+ API requests** organized into **9 folders**:

1. **Settings** (1 request) - Site configuration
2. **Services** (6 requests) - Service management
3. **Projects** (8 requests) - Portfolio and projects
4. **Blog** (2 requests) - Blog posts and articles
5. **Careers** (7 requests) - Job postings and applications
6. **About Us** (1 request) - Company information
7. **Clients & Recognition** (2 requests) - Clients and awards
8. **SEO & Metadata** (2 requests) - SEO data
9. **Contact & Locations** (2 requests) - Contact forms and addresses

## 🚀 Getting Started

### Step 1: Import Collection into Postman

1. Open **Postman** application
2. Click **Import** button (top left)
3. Select the file: `Xeluxe-Public-API.postman_collection.json`
4. Click **Import**

### Step 2: Configure Base URL Variable

The collection uses a `{{base_url}}` variable. Set it up:

#### Option A: Collection-level Variable (Recommended)

1. Click on the **Xeluxe Public API** collection
2. Go to **Variables** tab
3. Update the `base_url` value:
   - **Development**: `http://localhost` or `http://admin.xeluxe.local`
   - **Production**: `https://admin.xeluxe.com`
4. Click **Save**

#### Option B: Environment Variable

1. Click **Environments** (left sidebar)
2. Create **New Environment** (e.g., "Xeluxe Dev")
3. Add variable:
   - **Variable**: `base_url`
   - **Initial Value**: `http://localhost`
   - **Current Value**: `http://localhost`
4. Click **Save**
5. Select the environment from the dropdown (top right)

### Step 3: Test Your First Request

1. Expand **Settings** folder
2. Click **Get All Settings**
3. Click **Send**
4. You should see a JSON response with site settings

## 📋 API Endpoint Categories

### 1. Settings API

| Request | Method | Endpoint | Description |
|---------|--------|----------|-------------|
| Get All Settings | GET | `/public-api/settings.php` | Fetch all site-wide settings |

**Response Example**:
```json
{
  "success": true,
  "settings": {
    "general": {
      "site_name": "Xeluxe",
      "tagline": "Engineering Excellence"
    },
    "contact": {
      "email": "info@xeluxe.com",
      "phone": "+971 4 1234567"
    }
  }
}
```

### 2. Services API

| Request | Method | Endpoint | Query Params |
|---------|--------|----------|--------------|
| List All Services | GET | `/public-api/services.php` | `action=list` |
| Get Service by Slug (Query) | GET | `/public-api/services.php` | `action=get&slug={slug}` |
| Get Service by Slug (Path) | GET | `/public-api/services.php/{slug}` | - |
| Get Service by ID | GET | `/public-api/service.php` | `id={id}` |
| Get Service Categories | GET | `/public-api/service-categories.php` | - |
| Get Service Categories List | GET | `/public-api/service-categories-list.php` | - |

**Example - Get Service by Slug**:
```
GET {{base_url}}/public-api/services.php?action=get&slug=fire-safety-engineering
```

### 3. Projects API

| Request | Method | Endpoint | Query Params |
|---------|--------|----------|--------------|
| List All Projects | GET | `/public-api/projects.php` | `action=list`, `limit`, `featured` |
| Get Featured Projects | GET | `/public-api/featured-projects.php` | - |
| Get Project by Slug | GET | `/public-api/projects.php` | `action=get&slug={slug}` |
| Get Project by ID | GET | `/public-api/project.php` | `id={id}` |
| Get Project Categories | GET | `/public-api/project-categories.php` | - |
| Get Project Sectors | GET | `/public-api/project-sectors.php` | - |
| Get Featured Sectors | GET | `/public-api/featured-sectors.php` | - |
| Get Sector by Slug | GET | `/public-api/sector.php` | `slug={slug}` |

**Example - Get Featured Projects**:
```
GET {{base_url}}/public-api/featured-projects.php
```

**Example - Filter Projects**:
```
GET {{base_url}}/public-api/projects.php?action=list&featured=1&limit=5
```

### 4. Blog API

| Request | Method | Endpoint | Query Params |
|---------|--------|----------|--------------|
| List All Blog Posts | GET | `/public-api/blogs.php` | `limit`, `page` |
| Get Blog Post by Slug | GET | `/public-api/blog.php` | `slug={slug}` |

**Example - List Blog Posts with Pagination**:
```
GET {{base_url}}/public-api/blogs.php?page=1&limit=10
```

### 5. Careers API

| Request | Method | Endpoint | Query Params |
|---------|--------|----------|--------------|
| List All Job Postings | GET | `/public-api/careers.php` | `department_id`, `location_id`, `experience_level_id`, `employment_type`, `status`, `page`, `limit` |
| Get Job by Slug | GET | `/public-api/career.php` | `slug={slug}` |
| Submit Job Application | POST | `/public-api/apply-job.php` | Form data with resume file |
| Get Departments | GET | `/public-api/departments.php` | - |
| Get Locations | GET | `/public-api/locations.php` | - |
| Get Experience Levels | GET | `/public-api/experience-levels.php` | - |

**Example - Filter Jobs**:
```
GET {{base_url}}/public-api/careers.php?department_id=1&employment_type=Full-time&status=Open
```

**Example - Submit Job Application**:
```
POST {{base_url}}/public-api/apply-job.php
Content-Type: multipart/form-data

job_id: 1
full_name: John Doe
email: john.doe@example.com
phone: +1234567890
cover_letter: I am interested...
resume: [FILE]
```

### 6. About Us API

| Request | Method | Endpoint | Description |
|---------|--------|----------|-------------|
| Get About Us Content | GET | `/public-api/about-us.php` | Complete about us data |

**Response includes**:
- Company information
- Leadership details
- Team members
- Company values

### 7. Clients & Recognition API

| Request | Method | Endpoint | Description |
|---------|--------|----------|-------------|
| Get Clients | GET | `/public-api/clients.php` | All active client logos |
| Get Recognitions | GET | `/public-api/recognitions.php` | Awards and certifications |

### 8. SEO & Metadata API

| Request | Method | Endpoint | Query Params |
|---------|--------|----------|--------------|
| Get SEO Data by Page | GET | `/public-api/seo.php` | `page={identifier}` |
| Get SEO Data (Alternative) | GET | `/public-api/seo-data.php` | `page_identifier={identifier}` |

**Example - Get Home Page SEO**:
```
GET {{base_url}}/public-api/seo.php?page=home
```

**Page Identifiers**:
- `home`
- `about`
- `services`
- `projects`
- `blog`
- `careers`
- `contact`
- `service/{slug}` (for individual services)
- `project/{slug}` (for individual projects)

### 9. Contact & Locations API

| Request | Method | Endpoint | Body Type |
|---------|--------|----------|-----------|
| Get Office Addresses | GET | `/public-api/addresses.php` | - |
| Submit Contact Form | POST | `/public-api/contact-form.php` | JSON |

**Example - Submit Contact Form**:
```
POST {{base_url}}/public-api/contact-form.php
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john.doe@example.com",
  "phone": "+1234567890",
  "company": "Acme Corp",
  "service": "Fire Safety",
  "message": "I need information..."
}
```

## 🔧 Common Query Parameters

### Pagination
- `page` - Page number (default: 1)
- `limit` - Items per page (default varies, max: 100)

### Filtering
- `featured` - Filter by featured status (0 or 1)
- `department_id` - Filter by department
- `location_id` - Filter by location
- `status` - Filter by status (Open, Closed, Draft)

### Actions
- `action=list` - List all items
- `action=get` - Get single item
- `action=categories` - Get categories

## 📝 Response Format

All endpoints return JSON with a consistent structure:

**Success Response**:
```json
{
  "success": true,
  "data": { ... },
  "count": 10
}
```

**Error Response**:
```json
{
  "success": false,
  "message": "Error description",
  "error": "Error type"
}
```

## 🎯 Common Use Cases

### 1. Homepage Data
```javascript
// Get settings
GET /public-api/settings.php

// Get featured services
GET /public-api/services.php?action=list

// Get featured projects
GET /public-api/featured-projects.php

// Get clients
GET /public-api/clients.php

// Get recognitions
GET /public-api/recognitions.php
```

### 2. Services Page
```javascript
// Get all service categories
GET /public-api/service-categories.php

// Get all services
GET /public-api/services.php?action=list

// Get specific service
GET /public-api/services.php?action=get&slug=fire-safety-engineering

// Get SEO data
GET /public-api/seo.php?page=services
```

### 3. Projects/Portfolio Page
```javascript
// Get featured sectors
GET /public-api/featured-sectors.php

// Get all projects
GET /public-api/projects.php?action=list

// Filter by featured
GET /public-api/projects.php?action=list&featured=1&limit=6

// Get specific project
GET /public-api/project.php?id=1
```

### 4. Blog Page
```javascript
// Get blog posts (paginated)
GET /public-api/blogs.php?page=1&limit=10

// Get single blog post
GET /public-api/blog.php?slug=sample-blog-post
```

### 5. Careers Page
```javascript
// Get all departments
GET /public-api/departments.php

// Get all locations
GET /public-api/locations.php

// Get job postings
GET /public-api/careers.php?status=Open

// Get specific job
GET /public-api/career.php?slug=software-engineer

// Submit application
POST /public-api/apply-job.php
```

## 🔍 Testing Tips

### 1. Check Response Status
- **200** - Success
- **400** - Bad Request (missing parameters)
- **404** - Not Found
- **405** - Method Not Allowed
- **500** - Server Error

### 2. Verify Headers
All responses include:
```
Content-Type: application/json
Cache-Control: public, max-age=300
Access-Control-Allow-Origin: *
```

### 3. Test Error Handling
Try these scenarios:
- Missing required parameters
- Invalid slug/ID
- Wrong HTTP method (POST vs GET)

### 4. Test Slug-based Access
Some endpoints support both:
```
// Query parameter
GET /public-api/services.php?action=get&slug=fire-safety

// Path-based (clean URL)
GET /public-api/services.php/fire-safety
```

## 🚨 Troubleshooting

### Issue: "base_url is not defined"
**Solution**: Set the `base_url` variable in Collection or Environment

### Issue: 404 Not Found
**Solution**: 
- Check your base URL is correct
- Verify the endpoint path
- Ensure mod_rewrite is enabled (for path-based slugs)

### Issue: CORS Error
**Solution**: The API includes CORS headers, but check:
- Browser console for specific error
- Server configuration allows origin

### Issue: Empty Response
**Solution**:
- Verify database has data
- Check `is_active` status in database
- Review server error logs

### Issue: File Upload Failed (Job Application)
**Solution**:
- Check file size (max 5MB)
- Verify file type (PDF, DOC, DOCX only)
- Ensure `uploads/` directory has write permissions

## 📊 Environment Setup Examples

### Development Environment
```
base_url: http://localhost
```

### Staging Environment
```
base_url: https://staging.xeluxe.com
```

### Production Environment
```
base_url: https://admin.xeluxe.com
```

## 🔗 Related Documentation

- **API Implementation**: See `/public-api/README.md`
- **Installation Guide**: See main `README.md`
- **Database Schema**: See `database-schema.sql`

## 📞 Support

For issues or questions:
- Check the main `README.md` for troubleshooting
- Review server logs in `/logs/` directory
- Contact: admin@xeluxe.com

---

**Version**: 1.0.0  
**Last Updated**: November 2025  
**Collection Format**: Postman Collection v2.1.0
