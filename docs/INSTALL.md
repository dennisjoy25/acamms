# ACAMMS Installation Guide

Version: 1.0.0  
Last Updated: August 2026

---

## Table of Contents

1. [System Requirements](#system-requirements)
2. [Pre-Installation Checklist](#pre-installation-checklist)
3. [Installation Steps](#installation-steps)
4. [Post-Installation Setup](#post-installation-setup)
5. [Troubleshooting](#troubleshooting)
6. [Support](#support)

---

## System Requirements

### Minimum Requirements

- **Operating System:** Linux (Ubuntu 18.04+), CentOS 7+, or Windows Server 2012+
- **PHP:** 7.4 or higher (7.4.x, 8.0.x, or 8.1.x recommended)
- **MySQL/MariaDB:** 5.7+ or MariaDB 10.2+
- **Web Server:** Apache 2.4+ with mod_rewrite enabled
- **RAM:** 512MB minimum (1GB+ recommended)
- **Disk Space:** 2GB+ for application and database
- **Processor:** 2 cores or higher

### Recommended Setup

- **OS:** Ubuntu 20.04 LTS Server
- **PHP:** 8.0 or higher
- **MySQL:** 8.0.x or MariaDB 10.5+
- **RAM:** 2GB or more
- **Disk:** SSD with 10GB+ available

### PHP Extensions Required

- `pdo_mysql` - MySQL database driver
- `gd` - Image processing (for QR codes)
- `json` - JSON functions
- `session` - Session handling
- `filter` - Input filtering
- `hash` - Hashing functions

### Browser Compatibility

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile browsers (iOS Safari 14+, Chrome Mobile 90+)

---

## Pre-Installation Checklist

Before installing ACAMMS, ensure:

- [ ] Server meets minimum requirements
- [ ] PHP version is 7.4 or higher
- [ ] MySQL/MariaDB is installed and running
- [ ] Apache web server is installed
- [ ] mod_rewrite is enabled
- [ ] Required PHP extensions are installed
- [ ] Admin access to server
- [ ] SSH access available
- [ ] Sufficient disk space available
- [ ] Database user with full privileges ready
- [ ] SSL certificate (for HTTPS setup)

---

## Installation Steps

### Step 1: Download and Extract Files

```bash
# Create application directory
sudo mkdir -p /var/www/html/acamms
cd /var/www/html/acamms

# Extract ACAMMS package
sudo unzip /path/to/acamms-1.0.0.zip -d .

# Set proper ownership
sudo chown -R www-data:www-data /var/www/html/acamms
```

### Step 2: Set File Permissions

```bash
# Set directory permissions
sudo chmod 755 /var/www/html/acamms
sudo chmod 755 /var/www/html/acamms/php
sudo chmod 755 /var/www/html/acamms/assets
sudo chmod 755 /var/www/html/acamms/docs

# Set writable directories
sudo chmod 777 /var/www/html/acamms/logs
sudo chmod 777 /var/www/html/acamms/cache
sudo chmod 777 /var/www/html/acamms/uploads

# Set secure permissions for config
sudo chmod 600 /var/www/html/acamms/php/config.php
```

### Step 3: Create Database

```bash
# Login to MySQL
mysql -u root -p

# Create database
CREATE DATABASE acamms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Create database user
CREATE USER 'acamms_user'@'localhost' IDENTIFIED BY 'SecurePassword123!';

# Grant privileges
GRANT ALL PRIVILEGES ON acamms.* TO 'acamms_user'@'localhost';
FLUSH PRIVILEGES;

# Exit MySQL
EXIT;
```

### Step 4: Import Database Schema

```bash
# Import schema
mysql -u acamms_user -p acamms < /var/www/html/acamms/database/schema.sql

# Verify installation
mysql -u acamms_user -p acamms -e "SHOW TABLES;"
```

### Step 5: Configure Application

Edit `/var/www/html/acamms/php/config.php`:

```php
<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'acamms_user');
define('DB_PASS', 'SecurePassword123!');
define('DB_NAME', 'acamms');
define('DB_PORT', 3306);

// Application Settings
define('APP_URL', 'https://acamms.yourdomain.com');
define('APP_NAME', 'ACAMMS');
define('APP_VERSION', '1.0.0');
define('APP_TIMEZONE', 'Asia/Dubai');

// Security Settings
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('PASSWORD_MIN_LENGTH', 8);
define('BCRYPT_COST', 12);

// CSRF Settings
define('CSRF_TOKEN_LENGTH', 32);
define('CSRF_TOKEN_LIFETIME', 3600);

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_FROM_NAME', 'ACAMMS System');
define('SMTP_FROM_EMAIL', 'noreply@acamms.dubaisb.ae');

// Logging
define('LOG_DIR', __DIR__ . '/../logs');
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR

// Pagination
define('ITEMS_PER_PAGE', 20);

// Features
define('ENABLE_QR_CODES', true);
define('ENABLE_EMAIL_NOTIFICATIONS', true);
define('ENABLE_AUDIT_LOGGING', true);
?>
```

### Step 6: Configure Apache

Create `/etc/apache2/sites-available/acamms.conf`:

```apache
<VirtualHost *:80>
    ServerName acamms.yourdomain.com
    DocumentRoot /var/www/html/acamms
    
    <Directory /var/www/html/acamms>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
        
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteBase /
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d
            RewriteRule ^(.*)$ index.php [L,QSA]
        </IfModule>
    </Directory>
    
    <FilesMatch "\.php$">
        SetHandler "proxy:unix:/run/php/php8.0-fpm.sock|fcgi://localhost"
    </FilesMatch>
    
    ErrorLog ${APACHE_LOG_DIR}/acamms-error.log
    CustomLog ${APACHE_LOG_DIR}/acamms-access.log combined
    
    # Security Headers
    <IfModule mod_headers.c>
        Header set X-Content-Type-Options "nosniff"
        Header set X-Frame-Options "SAMEORIGIN"
        Header set X-XSS-Protection "1; mode=block"
    </IfModule>
</VirtualHost>

# HTTPS Redirect (after SSL setup)
<VirtualHost *:443>
    ServerName acamms.yourdomain.com
    DocumentRoot /var/www/html/acamms
    
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/acamms.yourdomain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/acamms.yourdomain.com/privkey.pem
    
    # Include other directives from port 80 config
</VirtualHost>
```

Enable the site:

```bash
sudo a2ensite acamms
sudo a2enmod rewrite
sudo a2enmod ssl
sudo systemctl restart apache2
```

### Step 7: SSL/HTTPS Setup

```bash
# Install Let's Encrypt
sudo apt-get install certbot python3-certbot-apache -y

# Generate certificate
sudo certbot certonly --apache -d acamms.yourdomain.com

# Enable auto-renewal
sudo systemctl enable certbot.timer
```

### Step 8: Verify Installation

```bash
# Check PHP configuration
php -v

# Verify PHP extensions
php -m | grep -E '(pdo_mysql|gd|json|session)'

# Test database connection
php -r "require 'php/db.php'; $db = Database::getInstance(); echo 'Connected!';"

# Check file permissions
ls -la /var/www/html/acamms/
```

---

## Post-Installation Setup

### 1. Access the Application

Navigate to: `https://acamms.yourdomain.com`

### 2. Change Default Admin Password

```
Username: admin
Password: admin123
```

**IMPORTANT:** Change this on first login!

### 3. Create Staff Users

1. Login to dashboard
2. Navigate to: Users
3. Click: Add New User
4. Enter details and assign role

### 4. Configure System Settings

1. Navigate to: Settings
2. Configure:
   - Company information
   - Facility details
   - Session timeout (default: 30 min)
   - Correction window (default: 1 min)
   - Email settings
   - Report templates

### 5. Test Visitor Registration

1. Open: `request-access.html`
2. Complete 3-step form
3. Verify reference number generation
4. Check dashboard updates
5. Mark visitor exit

### 6. Set Up Backups

```bash
# Create backup script
cat > /usr/local/bin/backup-acamms.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="/backup/acamms"
DATE=$(date +%Y%m%d_%H%M%S)
mkdir -p $BACKUP_DIR

# Database backup
mysqldump -u acamms_user -p acamms > $BACKUP_DIR/acamms_db_$DATE.sql

# Files backup
tar -czf $BACKUP_DIR/acamms_files_$DATE.tar.gz /var/www/html/acamms

# Keep only last 30 days
find $BACKUP_DIR -mtime +30 -delete

echo "Backup completed: $DATE"
EOF

chmod +x /usr/local/bin/backup-acamms.sh

# Schedule with cron (daily at 2 AM)
(crontab -l 2>/dev/null; echo "0 2 * * * /usr/local/bin/backup-acamms.sh") | crontab -
```

---

## Troubleshooting

### Issue: Blank Page

**Solution:**
```bash
# Check error logs
tail -f /var/log/apache2/acamms-error.log

# Enable debug mode in config.php
define('APP_DEBUG', true);

# Check PHP error logs
tail -f /var/log/php-errors.log
```

### Issue: Database Connection Error

**Solution:**
```bash
# Verify MySQL is running
systemctl status mysql

# Check credentials
mysql -u acamms_user -p acamms -e "SELECT 1;"

# Check MySQL user permissions
mysql -u root -p -e "SHOW GRANTS FOR 'acamms_user'@'localhost';"
```

### Issue: Permission Denied

**Solution:**
```bash
# Reset permissions
sudo chown -R www-data:www-data /var/www/html/acamms
sudo chmod 755 /var/www/html/acamms
sudo chmod 777 /var/www/html/acamms/logs
```

### Issue: Slow Performance

**Solution:**
```bash
# Check database size
du -sh /var/lib/mysql/acamms/

# Optimize tables
mysql -u acamms_user -p acamms -e "OPTIMIZE TABLE visitors, vehicles, users;"

# Enable query caching
sudo nano /etc/mysql/mysql.conf.d/mysqld.cnf
# Add: query_cache_size = 256M
# Add: query_cache_type = 1

sudo systemctl restart mysql
```

---

## Support

For issues or questions:

- **Email:** support@dubaisb.ae
- **Phone:** +971 4 586 5200
- **Website:** https://www.dubaishipbuilding.ae

---

## Next Steps

1. Read the [README.md](./README.md)
2. Review [Access Policy](../access-policy.html)
3. Complete [First-Time Setup](#post-installation-setup)
4. Create test visitors
5. Set up backup automation

---

**Installation Complete!**

Your ACAMMS system is now ready for use.
