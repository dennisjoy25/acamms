# ACAMMS - Access Control & Asset Movement Management System

Dubai Shipbuilding & Engineering LLC

## Overview

ACAMMS is an enterprise-grade, web-based visitor management and access control system designed for marine shipyard operations. It provides real-time tracking of visitors, vehicles, and assets across multiple facilities.

**Version:** 1.0.0  
**Created:** August 2026  
**Environment:** PHP 7.4+, MySQL 5.7+, Apache 2.4+

---

## Features

✅ **Visitor Registration** - Quick registration with unique collision-proof reference numbers  
✅ **Real-time Dashboard** - Live occupancy tracking and visitor monitoring  
✅ **QR Code Generation** - Digital passes with QR codes  
✅ **Vehicle Tracking** - Complete vehicle and equipment tracking  
✅ **Analytics & Reports** - Comprehensive data analysis and reporting (PDF/Excel/CSV)  
✅ **User Management** - Role-based access control (RBAC)  
✅ **Audit Logging** - Complete audit trail for compliance  
✅ **Security** - CSRF/XSS protection, bcrypt hashing, SQL injection prevention  
✅ **Responsive Design** - Mobile-first, works on all devices  
✅ **Multi-language Ready** - Built with internationalization support  

---

## System Requirements

### Server
- **PHP:** 7.4 or higher
- **MySQL:** 5.7+ or MariaDB 10.2+
- **Web Server:** Apache 2.4+ (with mod_rewrite)
- **Memory:** Minimum 512MB RAM
- **Storage:** 1GB+ for database and logs

### Client
- **Modern Browser:** Chrome 90+, Firefox 88+, Safari 14+, Edge 90+
- **JavaScript:** Enabled
- **Screen Size:** 375px and above (mobile-responsive)

### Optional
- **SSL/TLS:** HTTPS certificate for production
- **SMTP:** Email server for notifications
- **Backup:** External backup storage

---

## Installation

### 1. Download & Extract

```bash
# Extract files to your web root
unzip acamms-1.0.0.zip -d /var/www/html/acamms
cd /var/www/html/acamms
```

### 2. Database Setup

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE acamms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Import schema
mysql -u root -p acamms < database/schema.sql

# Verify installation
mysql -u root -p acamms -e "SELECT COUNT(*) as tables FROM information_schema.tables WHERE table_schema='acamms';"
```

### 3. File Permissions

```bash
# Set proper permissions
chmod 755 /var/www/html/acamms
chmod 755 /var/www/html/acamms/php
chmod 755 /var/www/html/acamms/uploads
chmod 755 /var/www/html/acamms/logs
chmod 755 /var/www/html/acamms/cache

# Set writable directories
chmod 777 /var/www/html/acamms/uploads
chmod 777 /var/www/html/acamms/logs
chmod 777 /var/www/html/acamms/cache
```

### 4. Configuration

Edit `php/config.php`:

```php
// Database credentials
define('DB_USER', 'root');
define('DB_PASS', 'your_password');

// Application URL
define('APP_URL', 'https://acamms.yourdomain.com');

// SMTP Configuration
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');

// Change admin password on first login!
// Default: admin / admin123
```

### 5. Apache Configuration

Create `/etc/apache2/sites-available/acamms.conf`:

```apache
<VirtualHost *:80>
    ServerName acamms.yourdomain.com
    DocumentRoot /var/www/html/acamms

    <Directory /var/www/html/acamms>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted

        # Enable mod_rewrite
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteBase /
            RewriteRule ^index\.php$ - [L]
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d
            RewriteRule . /index.php [L]
        </IfModule>
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/acamms-error.log
    CustomLog ${APACHE_LOG_DIR}/acamms-access.log combined
</VirtualHost>
```

Enable the site:

```bash
a2ensite acamms
a2enmod rewrite
systemctl restart apache2
```

### 6. SSL Setup (Recommended)

```bash
# Using Let's Encrypt
certbot certonly --apache -d acamms.yourdomain.com

# Update Apache config to use SSL
# Redirect HTTP to HTTPS
```

### 7. Verify Installation

Navigate to `https://acamms.yourdomain.com` and:
- [ ] Homepage loads
- [ ] Can register as visitor
- [ ] Can access login page
- [ ] Can login with admin/admin123

---

## First-Time Setup

### 1. Change Default Admin Password

```
Username: admin
Old Password: admin123
New Password: YourSecurePassword123!
```

### 2. Create Staff Users

**Path:** Dashboard → Users → Add User

Create users for:
- Security Officers
- Supervisors
- Operations Managers
- Additional Administrators

### 3. Configure System Settings

**Path:** Dashboard → Settings

- [ ] Company name and contact info
- [ ] Facility locations and departments
- [ ] SMTP settings for email notifications
- [ ] Report templates
- [ ] Session timeout duration
- [ ] Correction window duration

### 4. Test Visitor Registration

- [ ] Visit `request-access.html`
- [ ] Complete registration
- [ ] Verify QR code generation
- [ ] Check dashboard updates
- [ ] Mark visitor exit

### 5. Review Audit Logs

**Path:** Dashboard → Audit Logs

Verify all system activities are being logged.

---

## Usage

### For Visitors

1. **Register:** Visit `request-access.html`
2. **Complete Form:** 3-step registration process
3. **Get Reference:** Receive unique reference number
4. **Save QR Code:** Display QR or reference at gates
5. **Correction Window:** 1 minute to correct information
6. **Review:** Optional feedback form available

### For Security Officers

1. **Monitor Dashboard:** Real-time occupancy and stats
2. **Search Visitors:** Find by reference, name, company, phone
3. **Mark Exit:** Record departure and duration
4. **View Activities:** Track all system actions
5. **Generate Reports:** Export data to PDF/Excel/CSV

### For Supervisors

- All Security Officer features
- Generate daily/weekly/monthly reports
- View basic analytics
- Manage certain settings

### For Operations Managers

- All Supervisor features
- Advanced analytics and trends
- Contractor performance tracking
- Custom reporting

### For Administrators

- User management and role assignment
- System configuration
- Security audit logs
- Advanced settings
- Backup and maintenance

---

## Security Best Practices

✅ **Change Default Password** - First login priority  
✅ **Use HTTPS** - SSL/TLS encryption  
✅ **Keep Updated** - Apply security patches  
✅ **Regular Backups** - Daily automated backups  
✅ **Monitor Logs** - Review audit trails regularly  
✅ **Strong Passwords** - Minimum 12 characters  
✅ **IP Whitelisting** - Restrict admin access  
✅ **Rate Limiting** - Already configured  
✅ **Session Timeout** - 30 minutes default  

---

## Backup & Recovery

### Automated Backup

```bash
# Create backup script
cat > /usr/local/bin/backup-acamms.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="/backup/acamms"
DATE=$(date +%Y%m%d_%H%M%S)

mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u root -p acamms > $BACKUP_DIR/acamms_$DATE.sql

# Backup files
tar -czf $BACKUP_DIR/acamms_files_$DATE.tar.gz /var/www/html/acamms

# Keep only last 30 days
find $BACKUP_DIR -mtime +30 -delete

echo "Backup completed: $DATE"
EOF

chmod +x /usr/local/bin/backup-acamms.sh

# Schedule with cron (daily at 2 AM)
echo "0 2 * * * /usr/local/bin/backup-acamms.sh" | crontab -
```

### Manual Restore

```bash
# Restore database
mysql -u root -p acamms < backup_file.sql

# Restore files
tar -xzf backup_files.tar.gz -C /
```

---

## Troubleshooting

### Problem: Database Connection Error

**Solution:**
- Verify MySQL is running: `systemctl status mysql`
- Check credentials in `config.php`
- Test connection: `mysql -u root -p acamms`

### Problem: Blank Page

**Solution:**
- Check `error_log` in Apache logs
- Enable `APP_DEBUG` in `config.php`
- Verify file permissions
- Check PHP version compatibility

### Problem: Slow Performance

**Solution:**
- Check database indexes are created
- Enable query caching
- Increase PHP memory limit
- Optimize images and assets
- Enable gzip compression

### Problem: Email Not Sending

**Solution:**
- Verify SMTP settings in `config.php`
- Check firewall allows outbound SMTP
- Verify credentials are correct
- Test with: `php -r "echo mail('test@example.com', 'Test', 'Test');"`

### Problem: High Server Load

**Solution:**
- Check dashboard auto-refresh interval
- Limit concurrent API requests
- Enable Redis caching (optional)
- Review long-running reports
- Check for malicious activity in audit logs

---

## API Documentation

### Authentication

```bash
# Login
curl -X POST https://acamms.yourdomain.com/authenticate.php \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"password"}'

# Returns CSRF token for session
```

### Submit Visitor

```bash
curl -X POST https://acamms.yourdomain.com/submit-visitor.php \
  -H "Content-Type: application/json" \
  -d '{
    "full_name": "John Doe",
    "phone": "+971501234567",
    "company": "ABC Corp",
    "purpose": "meeting",
    "visit_date": "2026-08-08"
  }'
```

### Get Dashboard

```bash
curl -X GET https://acamms.yourdomain.com/get-dashboard.php \
  -H "Authorization: Bearer SESSION_TOKEN"
```

See `docs/API.md` for complete API reference.

---

## Support & Maintenance

### Regular Tasks

- **Daily:** Monitor audit logs and alerts
- **Weekly:** Review visitor statistics and trends
- **Monthly:** Generate performance reports, update staff training
- **Quarterly:** Security audit, backup verification, performance optimization
- **Annually:** License renewal, major version updates

### Update Procedure

```bash
# Backup current installation
cp -r /var/www/html/acamms /var/www/html/acamms-backup

# Download and extract new version
unzip acamms-1.1.0.zip -d /tmp/acamms-update

# Copy new files (preserving config)
cp -r /tmp/acamms-update/* /var/www/html/acamms

# Run database migrations if any
mysql -u root -p acamms < database/migrations/v1.0_to_v1.1.sql

# Test thoroughly
# If issues: restore from backup
```

---

## Contact & Support

**Company:** Dubai Shipbuilding & Engineering LLC  
**Location:** Al Jadaf, Dubai, UAE  
**Phone:** +971 4 586 5200  
**Email:** pro@dubaisb.ae  
**Website:** https://www.dubaishipbuilding.ae  

---

## License

ACAMMS is proprietary software for Dubai Shipbuilding & Engineering LLC.  
Unauthorized copying or distribution is prohibited.

---

## Changelog

**v1.0.0 (August 2026)**
- Initial release
- Core visitor management
- Real-time dashboard
- Role-based access control
- Comprehensive reporting
- Mobile-responsive design

---

**Last Updated:** August 2026  
**Maintained By:** DSB Security & IT Team
