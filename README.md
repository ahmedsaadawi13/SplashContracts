# SplashContracts

A complete multi-tenant SaaS Contract & Document Management platform built with pure PHP and MySQL. Designed for beginners but built with enterprise-grade scalability and security in mind.

## Features

### Core Functionality
- ✅ **Multi-Tenant Architecture** - Complete tenant isolation with subscription management
- ✅ **Contract Lifecycle Management** - Track contracts from draft to archive
- ✅ **Document Management** - Secure file upload with versioning
- ✅ **E-Signature Workflow** - Built-in electronic signature capability
- ✅ **Approval Workflows** - Configurable approval chains
- ✅ **Party Management** - Centralized directory of companies and individuals
- ✅ **Contract Templates** - Reusable templates with placeholders
- ✅ **Reminders & Renewals** - Automated expiry notifications
- ✅ **Role-Based Access Control** - 6 distinct user roles
- ✅ **Audit Trail** - Complete activity logging
- ✅ **Dashboard & Reports** - KPIs and analytics
- ✅ **REST API** - External system integration

### User Roles
1. **Platform Admin** - Global SaaS owner, manages all tenants
2. **Tenant Admin** - Company admin, full access to tenant data
3. **Legal Manager** - Manages contracts, workflows, and approvals
4. **Contract Owner** - Creates and manages assigned contracts
5. **Approver** - Approves/rejects contracts
6. **Viewer** - Read-only access

### Subscription Management
- Multiple subscription plans (Free, Starter, Professional, Enterprise)
- Quota enforcement (contracts, users, storage, signatures)
- Billing and invoicing
- Usage tracking

## Technology Stack

- **PHP**: 7.0+ (compatible up to 8.x)
- **Database**: MySQL 5.7+ / MariaDB 10.2+
- **Web Server**: Apache or Nginx
- **Frontend**: Vanilla JavaScript, HTML5, CSS3
- **Architecture**: Custom lightweight MVC framework

## Requirements

- PHP 7.0 or higher
- MySQL 5.7+ or MariaDB 10.2+
- Apache with mod_rewrite OR Nginx
- PHP Extensions:
  - pdo_mysql
  - mbstring
  - openssl
  - json
  - fileinfo

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/ahmedsaadawi13/SplashContracts.git
cd SplashContracts
```

### 2. Create Database

```bash
mysql -u root -p
```

```sql
CREATE DATABASE splashcontracts CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'splash_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON splashcontracts.* TO 'splash_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Import Database Schema

```bash
mysql -u splash_user -p splashcontracts < database/database.sql
```

### 4. Configure Environment

```bash
cp .env.example .env
```

Edit `.env` file:

```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=splashcontracts
DB_USERNAME=splash_user
DB_PASSWORD=your_secure_password

APP_NAME=SplashContracts
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
APP_TIMEZONE=UTC
```

### 5. Set File Permissions

```bash
chmod 755 -R storage/
chmod 755 -R storage/uploads/
chmod 755 -R storage/logs/
```

### 6. Configure Web Server

#### Apache

Ensure `.htaccess` is enabled and `mod_rewrite` is active.

DocumentRoot should point to the `public/` directory.

Example virtual host:

```apache
<VirtualHost *:80>
    ServerName splashcontracts.local
    DocumentRoot /path/to/SplashContracts/public

    <Directory /path/to/SplashContracts/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/splash_error.log
    CustomLog ${APACHE_LOG_DIR}/splash_access.log combined
</VirtualHost>
```

#### Nginx

```nginx
server {
    listen 80;
    server_name splashcontracts.local;
    root /path/to/SplashContracts/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 7. Set Up Cron Jobs

Add to crontab (`crontab -e`):

```bash
# Contract expiry reminders - runs daily at 9 AM
0 9 * * * php /path/to/SplashContracts/cli/reminders.php >> /path/to/SplashContracts/storage/logs/reminders.log 2>&1

# Check and update expired contracts - runs daily at midnight
0 0 * * * php /path/to/SplashContracts/cli/check-expired.php >> /path/to/SplashContracts/storage/logs/expired.log 2>&1
```

## Default Credentials

After installation, you can log in with these demo accounts:

### Platform Admin
- **Email**: admin@splashcontracts.com
- **Password**: password

### Demo Tenant Accounts
- **Tenant Admin**: admin@demo.com / password
- **Legal Manager**: manager@demo.com / password
- **Contract Owner**: owner@demo.com / password
- **Viewer**: viewer@demo.com / password

**⚠️ IMPORTANT: Change these passwords immediately in production!**

## Usage Guide

### Creating a Contract

1. Navigate to **Contracts** → **Create Contract**
2. Fill in contract details:
   - Title
   - Contract type
   - Select primary party
   - Set start and end dates
   - Enter contract value
3. Click **Create Contract**
4. Upload contract documents
5. Add additional parties if needed
6. Initiate approval workflow (if required)
7. Send for signatures

### Managing Parties

1. Go to **Parties** → **Create Party**
2. Enter party information:
   - Name
   - Type (Company/Person)
   - Category (Customer, Vendor, Partner)
   - Contact details
3. Save the party
4. Use in contracts as needed

### Setting Up Templates

1. Navigate to **Templates** → **Create Template**
2. Define template structure with placeholders:
   - `{{party_name}}`
   - `{{start_date}}`
   - `{{end_date}}`
   - `{{amount}}`
   - `{{currency}}`
3. Set default values
4. Use templates when creating contracts

### E-Signature Workflow

1. Open a contract
2. Click **Send for Signature**
3. Add signers:
   - Name
   - Email
   - Signing order
4. Signers receive email with unique signing link
5. Signers complete signing process
6. Contract automatically activates when all sign

## API Documentation

### Authentication

All API requests require an API key in the header:

```
X-API-KEY: your_api_key_here
```

Generate API keys in **Settings** → **API Keys**.

### Endpoints

#### Create Contract

**POST** `/api/contracts/create`

Request body:
```json
{
  "title": "Service Agreement with Acme Corp",
  "contract_type": "Service Agreement",
  "primary_party_name": "Acme Corporation",
  "start_date": "2025-01-01",
  "end_date": "2025-12-31",
  "contract_value": 50000.00,
  "currency": "USD",
  "external_reference": "CRM-12345"
}
```

Response:
```json
{
  "status": "success",
  "contract_id": 42,
  "contract_number": "CON-DEMO-2025-0042"
}
```

#### Get Contract

**GET** `/api/contracts/get?contract_number=CON-DEMO-2025-0042`

or

**GET** `/api/contracts/get?external_reference=CRM-12345`

Response:
```json
{
  "status": "success",
  "contract": {
    "id": 42,
    "contract_number": "CON-DEMO-2025-0042",
    "title": "Service Agreement with Acme Corp",
    "contract_type": "Service Agreement",
    "status": "draft",
    "start_date": "2025-01-01",
    "end_date": "2025-12-31",
    "contract_value": "50000.00",
    "currency": "USD",
    "created_at": "2025-01-15 10:30:00"
  }
}
```

### Error Responses

All errors return appropriate HTTP status codes:

```json
{
  "status": "error",
  "message": "Error description"
}
```

Common status codes:
- `400` - Bad Request
- `401` - Unauthorized (invalid API key)
- `404` - Not Found
- `500` - Internal Server Error

## Database Schema

Key tables:

- `tenants` - Multi-tenant companies
- `users` - User accounts with roles
- `plans` - Subscription plans
- `tenant_subscriptions` - Active subscriptions
- `contracts` - Main contracts table
- `contract_documents` - Uploaded files
- `contract_approvals` - Approval workflow
- `contract_signatures` - E-signature data
- `parties` - Contract parties directory
- `contract_templates` - Reusable templates
- `audit_logs` - Global audit trail
- `contract_activity_log` - Contract-specific events
- `notifications` - Email queue
- `invoices` & `payments` - Billing

## Security Considerations

### Implemented Security Features

1. **Password Hashing** - Using PHP `password_hash()` with bcrypt
2. **CSRF Protection** - Token validation on all POST requests
3. **Input Validation** - Comprehensive validation and sanitization
4. **SQL Injection Prevention** - PDO prepared statements only
5. **XSS Prevention** - Output escaping in views
6. **File Upload Security** - MIME type and extension validation
7. **Tenant Isolation** - Database-level separation
8. **Audit Logging** - All critical actions logged
9. **Session Security** - HTTP-only cookies, session regeneration

### Recommended Additional Security

1. **Enable HTTPS** - Use SSL/TLS certificates (Let's Encrypt)
2. **Database Encryption** - Encrypt sensitive fields at rest
3. **Rate Limiting** - Implement API rate limiting
4. **Two-Factor Authentication** - Add 2FA for admin accounts
5. **Regular Backups** - Automated database and file backups
6. **Security Headers** - Add additional security headers
7. **Firewall** - Configure web application firewall

### Production Hardening

```php
// In .env for production:
APP_ENV=production
APP_DEBUG=false
```

```apache
# In .htaccess add:
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set X-XSS-Protection "1; mode=block"
Header set Strict-Transport-Security "max-age=31536000"
```

## Testing

Run functional tests:

```bash
php tests/functional/AuthTest.php
```

## Deployment Checklist

- [ ] Change all default passwords
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`
- [ ] Configure proper database credentials
- [ ] Set correct file permissions
- [ ] Enable HTTPS
- [ ] Configure firewall rules
- [ ] Set up automated backups
- [ ] Configure email SMTP settings
- [ ] Set up monitoring and logging
- [ ] Test all core functionality
- [ ] Configure cron jobs
- [ ] Review and update security headers

## Troubleshooting

### Database Connection Issues

Check `.env` credentials and ensure MySQL is running:

```bash
mysql -u splash_user -p splashcontracts
```

### File Upload Errors

Verify permissions:

```bash
ls -la storage/uploads/
```

Ensure PHP upload limits:

```ini
upload_max_filesize = 10M
post_max_size = 10M
```

### 404 Errors

Ensure mod_rewrite is enabled (Apache):

```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### Blank Pages

Check error logs:

```bash
tail -f storage/logs/error.log
tail -f /var/log/apache2/error.log
```

Enable debug mode temporarily:

```env
APP_DEBUG=true
```

## Performance Optimization

1. **Enable OpCache** - PHP opcode caching
2. **Database Indexing** - Already included in schema
3. **Query Optimization** - Use EXPLAIN on slow queries
4. **CDN** - Serve static assets via CDN
5. **Caching** - Implement Redis/Memcached for sessions
6. **File Compression** - Enable gzip compression

## Contributing

This is a demonstration project. For contributions:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Write/update tests
5. Submit a pull request

## License

This project is provided as-is for educational and commercial use.

## Support

For issues and questions:

- Create an issue on GitHub
- Email: ahmed.sha3ban13@gmail.com

## Roadmap

Future enhancements:

- [ ] OCR for contract document parsing
- [ ] AI-powered contract analysis
- [ ] Advanced workflow builder
- [ ] Mobile app
- [ ] Integration marketplace
- [ ] Advanced reporting and analytics
- [ ] Multi-language support
- [ ] Blockchain-based signatures
- [ ] Contract comparison tool
- [ ] Automated contract generation

## Credits

Built with ❤️ for the contract management community.

**Version**: 1.0.0
**Last Updated**: November 2025

---

## Quick Start Summary

```bash
# 1. Clone repository
git clone https://github.com/ahmedsaadawi13/SplashContracts.git
cd SplashContracts

# 2. Create and import database
mysql -u root -p
CREATE DATABASE splashcontracts;
EXIT;
mysql -u root -p splashcontracts < database/database.sql

# 3. Configure environment
cp .env.example .env
nano .env  # Update database credentials

# 4. Set permissions
chmod 755 -R storage/

# 5. Configure web server to point to public/ directory

# 6. Access application
# Visit: http://localhost (or your domain)
# Login: admin@demo.com / password
```

**You're all set!** 🚀
