# Xeluxe Admin CMS

A comprehensive Content Management System built for Xeluxe Fire Safety & Engineering Consultancy. This admin panel manages all aspects of the company website including services, projects, blog posts, careers, clients, and more.

## 📋 Table of Contents

- [Features](#features)
- [Technology Stack](#technology-stack)
- [System Requirements](#system-requirements)
- [Installation Guide](#installation-guide)
- [Configuration](#configuration)
- [Database Schema](#database-schema)
- [API Documentation](#api-documentation)
- [Module Overview](#module-overview)
- [Security Features](#security-features)
- [Development](#development)
- [Troubleshooting](#troubleshooting)

## ✨ Features

### Content Management
- **Services Management** - Hierarchical service categories and subcategories with rich content editor
- **Projects/Portfolio** - Project categories (sectors) and individual projects with galleries
- **Blog System** - Full-featured blog with categories, tags, and SEO optimization
- **Careers Module** - Job postings with application tracking and management
- **About Us** - Company information, team members, values, and leadership
- **Clients & Recognition** - Client logos and company recognitions/awards
- **Contact Management** - Form submissions and enquiry tracking

### Advanced Features
- **SEO Manager** - Centralized SEO management for all pages with meta tags, Open Graph, Twitter Cards, and Schema.org
- **Media Library** - Image upload, management, and optimization with thumbnail generation
- **Activity Logging** - Complete audit trail of all user actions
- **Multi-language Support** - Hreflang tags and i18n ready
- **WYSIWYG Editor** - CKEditor 4 integration for rich text content
- **Public API** - RESTful API endpoints for frontend consumption

### Security
- Session-based authentication with automatic timeout
- Password hashing with PHP password_hash()
- CSRF protection
- SQL injection prevention with prepared statements
- Environment-based configuration (.env)
- Activity logging for audit trails

## 🛠 Technology Stack

### Backend
- **PHP** 8.1+
- **MySQL/MariaDB** 10.4+
- **PDO** for database abstraction

### Frontend
- **Bootstrap 5** - UI framework
- **JavaScript ES6+** - Modern JavaScript
- **CKEditor 4** - Rich text editor
- **Font Awesome** - Icons

### Additional Libraries
- **TinyMCE** - Alternative rich text editor (optional)
- **jQuery** - DOM manipulation (legacy support)

## 💻 System Requirements

### Minimum Requirements
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **PHP**: 8.1 or higher
- **Database**: MySQL 5.7+ or MariaDB 10.4+
- **Memory**: 256MB PHP memory limit (512MB recommended)
- **Disk Space**: 500MB minimum (more for media uploads)

### PHP Extensions Required
```
- pdo_mysql
- mbstring
- json
- session
- fileinfo
- gd or imagick (for image processing)
```

### Apache Modules Required
```
- mod_rewrite
- mod_headers
```

## 📦 Installation Guide

### Step 1: Clone or Download

```bash
# Clone the repository
git clone https://github.com/yourusername/xeluxe-admin-cms.git

# Or download and extract the ZIP file
cd xeluxe-admin-cms
```

### Step 2: Configure Web Server

#### Apache Configuration

Create a virtual host configuration:

```apache
<VirtualHost *:80>
    ServerName admin.xeluxe.local
    DocumentRoot "C:/path/to/xeluxe-admin-cms"
    
    <Directory "C:/path/to/xeluxe-admin-cms">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog "logs/xeluxe-admin-error.log"
    CustomLog "logs/xeluxe-admin-access.log" common
</VirtualHost>
```

Update your `hosts` file:
```
127.0.0.1    admin.xeluxe.local
```

#### Nginx Configuration

```nginx
server {
    listen 80;
    server_name admin.xeluxe.local;
    root /path/to/xeluxe-admin-cms;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\. {
        deny all;
    }
}
```

### Step 3: Database Setup

1. **Create Database**

```sql
CREATE DATABASE xeluxe_admin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. **Create Database User**

```sql
CREATE USER 'xeluxe_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON xeluxe_admin.* TO 'xeluxe_user'@'localhost';
FLUSH PRIVILEGES;
```

3. **Import Database Schema**

```bash
mysql -u xeluxe_user -p xeluxe_admin < database-schema.sql
```

Or using phpMyAdmin:
- Open phpMyAdmin
- Select the `xeluxe_admin` database
- Go to Import tab
- Choose `database-schema.sql`
- Click "Go"

### Step 4: Environment Configuration

1. **Copy Environment File**

```bash
cp .env.example .env
```

2. **Edit .env File**

```dotenv
# Application Settings
APP_NAME=Xeluxe Website Admin CMS
APP_VERSION=1.0.0
APP_ENV=production
BASE_URL=http://admin.xeluxe.local

# Database Configuration
DB_HOST=localhost
DB_NAME=xeluxe_admin
DB_USER=xeluxe_user
DB_PASS=your_secure_password

# Security Configuration
SECRET_KEY=your_64_character_random_hex_string_here

# File Upload Settings
MAX_FILE_SIZE=10485760
UPLOAD_PATH=uploads/

# Session Settings
SESSION_LIFETIME=3600
SESSION_NAME=xeluxe_cms_session
```

3. **Generate Secret Key**

Use one of these methods:

```bash
# Method 1: OpenSSL
openssl rand -hex 32

# Method 2: PHP
php -r "echo bin2hex(random_bytes(32));"

# Method 3: PowerShell (Windows)
[System.Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Minimum 0 -Maximum 256 }))
```

### Step 5: Set Directory Permissions

#### Linux/Mac
```bash
# Make uploads directory writable
chmod -R 755 uploads/
chmod -R 755 logs/

# Set ownership (if needed)
chown -R www-data:www-data uploads/
chown -R www-data:www-data logs/
```

#### Windows
- Right-click on `uploads/` and `logs/` folders
- Properties → Security → Edit
- Add write permissions for IIS_IUSRS or IUSR

### Step 6: Create Default Admin User

Run this SQL to create a default admin account:

```sql
INSERT INTO cms_users (username, password, email, is_active, created_at) 
VALUES (
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',  -- password: "password"
    'admin@xeluxe.com',
    1,
    NOW()
);
```

⚠️ **IMPORTANT**: Change this password immediately after first login!

### Step 7: Verify Installation

1. Open your browser and navigate to: `http://admin.xeluxe.local`
2. You should see the login page
3. Login with:
   - **Username**: admin
   - **Password**: password
4. Go to Settings → Change Password to set a secure password

## ⚙️ Configuration

### Environment Variables

| Variable | Description | Default | Required |
|----------|-------------|---------|----------|
| `APP_NAME` | Application name | Xeluxe Website Admin CMS | ✅ |
| `APP_VERSION` | Application version | 1.0.0 | ❌ |
| `APP_ENV` | Environment (development/production) | production | ✅ |
| `BASE_URL` | Base URL of the application | - | ✅ |
| `DB_HOST` | Database host | localhost | ✅ |
| `DB_NAME` | Database name | - | ✅ |
| `DB_USER` | Database username | - | ✅ |
| `DB_PASS` | Database password | - | ✅ |
| `SECRET_KEY` | Secret key for encryption | - | ✅ |
| `MAX_FILE_SIZE` | Max upload size in bytes | 10485760 (10MB) | ❌ |
| `UPLOAD_PATH` | Upload directory path | uploads/ | ❌ |
| `SESSION_LIFETIME` | Session timeout in seconds | 3600 (1 hour) | ❌ |
| `SESSION_NAME` | Session cookie name | xeluxe_cms_session | ❌ |

### PHP Configuration

Update your `php.ini`:

```ini
upload_max_filesize = 20M
post_max_size = 25M
memory_limit = 512M
max_execution_time = 300
session.gc_maxlifetime = 3600
```

### Apache .htaccess

The included `.htaccess` file provides:
- URL rewriting
- Security headers
- MIME type configuration
- Caching rules

## 🗄️ Database Schema

### Core Tables

#### Content Management
- `cms_services` - Services and subcategories
- `cms_service_categories` - Service category groupings
- `cms_projects` - Portfolio projects
- `cms_project_categories` - Project sectors/categories
- `cms_blog_posts` - Blog articles
- `cms_about_us` - About us content
- `cms_leadership` - Leadership information
- `cms_team_members` - Team member profiles
- `cms_values` - Company values

#### Business Functions
- `cms_careers` - Job postings
- `cms_job_applications` - Job application submissions
- `cms_clients` - Client logos
- `cms_recognizations` - Awards and certifications
- `cms_contact_submissions` - Contact form entries

#### Configuration & Settings
- `cms_settings` - Site-wide settings (key-value pairs)
- `cms_blog_settings` - Blog configuration
- `cms_clients_settings` - Client section settings
- `cms_recognization_settings` - Recognition section settings
- `cms_seo_pages` - SEO metadata for all pages
- `cms_addresses` - Office locations
- `cms_locations` - Location master data
- `cms_departments` - Department listings
- `cms_experience_levels` - Experience level options
- `cms_salary_ranges` - Salary range options

#### System Tables
- `cms_users` - Admin users
- `cms_activity_log` - Audit trail of all actions

### Key Features in Schema
- **Foreign Keys**: Referential integrity with cascading deletes
- **Indexes**: Optimized queries on frequently searched columns
- **Timestamps**: Automatic `created_at` and `updated_at` tracking
- **Soft Deletes**: `is_active` flags instead of hard deletes
- **SEO Fields**: Built-in meta tags, Open Graph, Twitter Cards
- **JSON Storage**: Flexible data structures (gallery images, schema data)

## 📡 API Documentation

### Admin API Endpoints (`/api/`)

Protected endpoints requiring authentication:

| Endpoint | Purpose | Methods |
|----------|---------|---------|
| `/api/services.php` | Manage services | GET, POST, PUT, DELETE |
| `/api/service-categories.php` | Manage service categories | GET, POST, PUT, DELETE |
| `/api/projects.php` | Manage projects | GET, POST, PUT, DELETE |
| `/api/project-categories.php` | Manage project categories | GET, POST, PUT, DELETE |
| `/api/blog.php` | Manage blog posts | GET, POST, PUT, DELETE |
| `/api/careers.php` | Manage job postings | GET, POST, PUT, DELETE |
| `/api/clients.php` | Manage clients | GET, POST, PUT, DELETE |
| `/api/recognizations.php` | Manage recognitions | GET, POST, PUT, DELETE |
| `/api/about-us.php` | Manage about content | GET, POST |
| `/api/team-members.php` | Manage team members | GET, POST, PUT, DELETE |
| `/api/values.php` | Manage company values | GET, POST, PUT, DELETE |
| `/api/settings.php` | Manage site settings | GET, POST |
| `/api/seo-pages.php` | Manage SEO metadata | GET, POST |
| `/api/contact-enquiries.php` | View contact submissions | GET, PUT, DELETE |
| `/api/job-applications.php` | View job applications | GET, PUT, DELETE |
| `/api/upload-files.php` | Upload media files | POST |
| `/api/list-files.php` | List uploaded files | GET |
| `/api/delete-files.php` | Delete files | DELETE |

### Public API Endpoints (`/public-api/`)

Open endpoints for frontend consumption (no authentication):

| Endpoint | Purpose | Cache |
|----------|---------|-------|
| `/public-api/settings.php` | Site settings | 5 min |
| `/public-api/services.php` | Services list/details | 5 min |
| `/public-api/service-categories.php` | Service categories | 5 min |
| `/public-api/projects.php` | Projects list/details | 5 min |
| `/public-api/featured-projects.php` | Featured projects | 5 min |
| `/public-api/project-sectors.php` | Project sectors | 5 min |
| `/public-api/featured-sectors.php` | Featured sectors | 5 min |
| `/public-api/blog.php` | Blog posts list | 5 min |
| `/public-api/blogs.php` | Blog post details | 5 min |
| `/public-api/careers.php` | Active job listings | 5 min |
| `/public-api/career.php` | Job details | 5 min |
| `/public-api/about-us.php` | About us data | 5 min |
| `/public-api/clients.php` | Client logos | 5 min |
| `/public-api/recognitions.php` | Awards/certs | 5 min |
| `/public-api/seo.php` | SEO metadata | 5 min |
| `/public-api/addresses.php` | Office locations | 5 min |
| `/public-api/contact-form.php` | Submit contact form | - |
| `/public-api/apply-job.php` | Submit job application | - |

**Features**:
- CORS enabled (`Access-Control-Allow-Origin: *`)
- HTTP caching headers (5 minutes)
- Slug-based fetching
- JSON response format
- Automatic field parsing (JSON arrays, timestamps)

## 📚 Module Overview

### 1. Authentication System (`includes/auth.php`)
- Session management with timeout
- Password verification with bcrypt
- Activity logging
- User role management

### 2. Database Layer (`config/database.php`)
- Singleton pattern connection
- PDO with prepared statements
- Transaction support
- Error handling

### 3. SEO Manager (`includes/SEOManager.php`)
- Centralized SEO metadata management
- Support for:
  - Meta tags (title, description, keywords, robots)
  - Open Graph protocol
  - Twitter Cards
  - Schema.org JSON-LD
  - Canonical URLs
  - Hreflang tags
  - Redirects (301, 302, 410)

### 4. Media Library
- Image upload with validation
- Automatic thumbnail generation
- AVIF format support
- File type restrictions
- Size limitations
- Gallery management

### 5. Content Modules

#### Services Module (`pages/services.php`)
- Hierarchical structure (categories → services → subcategories)
- Rich text editor for content
- Gallery images
- Featured services
- SEO optimization per service
- URL slug management

#### Projects Module (`pages/projects.php`)
- Dual-tab interface (Sectors/Projects)
- Category-based organization
- Featured toggle functionality
- Project galleries
- Location tracking
- SEO metadata

#### Blog Module (`pages/blog.php`)
- Post management with rich editor
- Category and tag support
- Featured posts
- Publish scheduling
- Author attribution
- SEO optimization

#### Careers Module (`pages/careers.php`)
- Job posting management
- Department categorization
- Experience level and salary range
- Application tracking
- Deadline management
- SEO for job pages

### 6. Settings System
- Key-value configuration storage
- Grouped settings (general, contact, social media)
- File upload for logos
- JSON configuration support

## 🔒 Security Features

### Authentication & Authorization
- Session-based authentication
- Password hashing with `password_hash()` (bcrypt)
- Session timeout (configurable)
- Session regeneration on login
- Activity logging for audit trails

### Input Validation & Sanitization
- Prepared statements for all database queries
- Input validation on all forms
- File upload restrictions (type, size)
- XSS prevention through output escaping

### Access Control
- Direct access prevention checks
- `XELUXE_CMS_ACCESS` constant requirement
- Authentication required for admin pages
- Public API separation

### Environment Security
- `.env` file for sensitive configuration
- No hardcoded credentials
- Environment-based error reporting
- Secure secret key generation

### HTTP Security Headers
```
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
X-XSS-Protection: 1; mode=block
```

## 🔧 Development

### File Structure

```
xeluxe-admin-cms/
├── api/                          # Protected admin API endpoints
│   ├── about-us.php
│   ├── blog.php
│   ├── careers.php
│   ├── clients.php
│   ├── project-categories.php
│   ├── projects.php
│   ├── services.php
│   ├── settings.php
│   └── ...
├── assets/                       # Frontend assets
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   ├── main.js
│   │   ├── projects.js
│   │   ├── services.js
│   │   └── media-library.js
│   ├── images/
│   └── ckeditor/
├── config/                       # Configuration files
│   ├── config.php               # Main configuration
│   ├── database.php             # Database connection
│   └── cors.php                 # CORS configuration
├── includes/                     # Core PHP classes
│   ├── auth.php                 # Authentication
│   ├── header.php               # Page header
│   ├── footer.php               # Page footer
│   ├── sidebar.php              # Navigation sidebar
│   └── SEOManager.php           # SEO management
├── pages/                        # Admin pages
│   ├── about-us.php
│   ├── blog.php
│   ├── careers.php
│   ├── projects.php
│   ├── services.php
│   ├── settings.php
│   └── ...
├── public-api/                   # Public REST API
│   ├── services.php
│   ├── projects.php
│   ├── blog.php
│   ├── careers.php
│   └── README.md
├── uploads/                      # User uploads
│   ├── images/
│   ├── thumbnails/
│   └── documents/
├── logs/                         # Application logs
├── .env                          # Environment configuration (create from .env.example)
├── .env.example                  # Environment template
├── .htaccess                     # Apache configuration
├── index.php                     # Login page
├── dashboard.php                 # Admin dashboard
├── logout.php                    # Logout handler
├── ajax_login.php                # AJAX login handler
├── database-schema.sql           # Database structure
└── README.md                     # This file
```

### Coding Standards

- **PHP**: PSR-12 coding style
- **JavaScript**: ES6+ features
- **Database**: UTF-8 encoding, prepared statements
- **Comments**: PHPDoc blocks for all functions
- **Naming**: camelCase for JS, snake_case for database

### Adding New Modules

1. **Create Database Table**
```sql
CREATE TABLE cms_your_module (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

2. **Create API Endpoint** (`api/your-module.php`)
```php
<?php
define('XELUXE_CMS_ACCESS', true);
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

$auth->startSession();
$auth->requireAuth();

$action = $_REQUEST['action'] ?? '';
$db = Database::getInstance();

switch ($action) {
    case 'list':
        // Implementation
        break;
    case 'create':
        // Implementation
        break;
    // ... more actions
}
```

3. **Create Admin Page** (`pages/your-module.php`)
4. **Add Sidebar Menu Item** (`includes/sidebar.php`)
5. **Create JavaScript Module** (`assets/js/your-module.js`)
6. **Update Documentation**

## 🐛 Troubleshooting

### Common Issues

#### 1. "Database connection failed"
**Solution**: Check `.env` file database credentials and ensure MySQL is running.

```bash
# Test database connection
mysql -u your_username -p your_database
```

#### 2. "Configuration Error: DB_HOST not set"
**Solution**: Ensure `.env` file exists and is properly formatted.

```bash
# Copy example file
cp .env.example .env
```

#### 3. "Session timeout too soon"
**Solution**: Increase `SESSION_LIFETIME` in `.env`:

```dotenv
SESSION_LIFETIME=7200  # 2 hours
```

#### 4. "Upload failed" or "File too large"
**Solution**: Check PHP upload limits:

```ini
# In php.ini
upload_max_filesize = 20M
post_max_size = 25M
```

#### 5. "Permission denied" on uploads
**Solution**: Set correct directory permissions:

```bash
chmod -R 755 uploads/
chown -R www-data:www-data uploads/
```

#### 6. "CKEditor not loading"
**Solution**: Ensure `assets/ckeditor/` directory exists and is accessible.

#### 7. "Public API returns empty"
**Solution**: Check CORS configuration and database connection in public API files.

#### 8. "Featured toggle not working"
**Solution**: Clear browser cache and check JavaScript console for errors.

### Debug Mode

Enable debug mode in `.env`:

```dotenv
APP_ENV=development
```

This will:
- Display detailed error messages
- Log database queries
- Show stack traces

### Logs

Check application logs:
- **Error Log**: `logs/error.log`
- **Access Log**: `logs/access.log`
- **PHP Error Log**: Check your PHP error log location

## 📝 License

Copyright © 2025 Xeluxe Fire Safety & Engineering Consultancy. All rights reserved.

## 📞 Support

For technical support or questions:
- **Email**: admin@xeluxe.com
- **Documentation**: See `/public-api/README.md` for API documentation

## 🚀 Deployment

### Production Checklist

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Generate secure `SECRET_KEY`
- [ ] Use strong database password
- [ ] Change default admin password
- [ ] Set appropriate file permissions (755 for directories, 644 for files)
- [ ] Enable HTTPS with SSL certificate
- [ ] Configure proper error logging
- [ ] Set up database backups
- [ ] Enable firewall rules
- [ ] Test all functionality
- [ ] Review security headers
- [ ] Optimize database indexes
- [ ] Configure caching (OpCache, Redis)

### Backup Strategy

**Database Backup**:
```bash
# Daily backup
mysqldump -u username -p xeluxe_admin > backup_$(date +%Y%m%d).sql
```

**File Backup**:
```bash
# Backup uploads directory
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz uploads/
```

### Performance Optimization

1. **Enable OpCache** in `php.ini`:
```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.max_accelerated_files=10000
```

2. **Use CDN** for static assets (CSS, JS, images)

3. **Enable Gzip** compression in `.htaccess`

4. **Optimize Images** before upload (compress, resize)

5. **Database Indexing**: Ensure proper indexes on frequently queried columns

---

**Version**: 1.0.0  
**Last Updated**: November 2025  
**Maintained By**: Xeluxe Development Team