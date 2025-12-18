# Installation Guide

## Quick Start Guide

Follow these steps to set up the Ayodhya Kashi Yatra system on your local machine.

### Step 1: Install XAMPP (Windows) or LAMP (Linux)

**For Windows:**
1. Download XAMPP from https://www.apachefriends.org/
2. Install XAMPP to `C:\xampp` (or your preferred location)
3. Start Apache and MySQL from XAMPP Control Panel

**For Linux:**
```bash
sudo apt-get update
sudo apt-get install apache2 mysql-server php php-mysql
```

### Step 2: Place Project Files

1. Copy the entire `ayodharefferal` folder to:
   - **Windows**: `C:\xampp\htdocs\ayodharefferal`
   - **Linux**: `/var/www/html/ayodharefferal`

### Step 3: Create Database

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click on "New" to create a database
3. Name it: `ayodharefferal_db`
4. Click "Import" tab
5. Select `database/schema.sql` file
6. Click "Go" to import

**OR use MySQL command line:**
```bash
mysql -u root -p < database/schema.sql
```

### Step 4: Configure Database Connection

Edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Change if different
define('DB_PASS', '');            // Set your MySQL password
define('DB_NAME', 'ayodharefferal_db');
```

### Step 5: Configure Base URL

Edit `config/config.php`:

```php
// For localhost
define('BASE_URL', 'http://localhost/ayodharefferal/');

// For production (example)
// define('BASE_URL', 'https://yourdomain.com/');
```

### Step 6: Set File Permissions (Linux only)

```bash
cd /var/www/html/ayodharefferal
sudo chown -R www-data:www-data .
sudo chmod -R 755 .
```

### Step 7: Access the System

1. Open your browser
2. Navigate to: `http://localhost/ayodharefferal/`
3. You should see the login page

### Step 8: Login

**Default Admin Account:**
- Username: `admin`
- Password: `admin123`

**⚠️ Important:** Change the admin password after first login!

## Verification Checklist

- [ ] Apache is running
- [ ] MySQL is running
- [ ] Database `ayodharefferal_db` exists
- [ ] All tables are created (users, drivers, trips, commissions, referrals)
- [ ] Can access login page
- [ ] Can login with admin credentials
- [ ] Can see dashboard

## Troubleshooting

### Issue: "Database connection failed"
**Solution:**
- Check MySQL is running
- Verify database credentials in `config/database.php`
- Ensure database `ayodharefferal_db` exists

### Issue: "404 Not Found"
**Solution:**
- Check Apache is running
- Verify project is in correct directory (`htdocs` or `www`)
- Check `.htaccess` file exists

### Issue: "Session errors"
**Solution:**
- Check `session_start()` is called
- Verify PHP session directory is writable
- Check PHP error logs

### Issue: "Permission denied" (Linux)
**Solution:**
```bash
sudo chown -R www-data:www-data /var/www/html/ayodharefferal
sudo chmod -R 755 /var/www/html/ayodharefferal
```

## Production Deployment

### Security Checklist

1. **Change default admin password**
2. **Update database credentials**
3. **Set proper file permissions**
4. **Disable error display** in `config/config.php`:
   ```php
   error_reporting(0);
   ini_set('display_errors', 0);
   ```
5. **Use HTTPS** (SSL certificate)
6. **Regular backups** of database
7. **Update PHP version** to latest stable

### Database Backup

```bash
# Backup
mysqldump -u root -p ayodharefferal_db > backup.sql

# Restore
mysql -u root -p ayodharefferal_db < backup.sql
```

## Support

If you encounter any issues during installation, please check:
1. PHP version (requires 7.4+)
2. MySQL version (requires 5.7+)
3. Apache error logs
4. PHP error logs

---

**Happy Coding! 🚀**


