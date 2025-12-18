# Login Troubleshooting Guide

## Common Login Issues and Solutions

### Issue 1: "Database connection failed"

**Symptoms:**
- Error message about database connection
- Blank page or fatal error

**Solutions:**
1. **Check MySQL is running:**
   - Open XAMPP Control Panel
   - Ensure MySQL service is started (green)

2. **Verify database exists:**
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Check if `ayodharefferal_db` database exists
   - If not, import `database/schema.sql`

3. **Check database credentials:**
   - Edit `config/database.php`
   - Verify:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');
     define('DB_PASS', '');  // Your MySQL password
     define('DB_NAME', 'ayodharefferal_db');
     ```

4. **Test connection:**
   - Run `test_login.php` in browser
   - Check for specific error messages

---

### Issue 2: "Invalid username or password"

**Symptoms:**
- Login form shows error
- Cannot authenticate

**Solutions:**

1. **Run the test script:**
   - Open: `http://localhost/ayodharefferal/test_login.php`
   - This will check:
     - Database connection
     - Admin user exists
     - Password hash is correct

2. **Fix admin password:**
   - Open: `http://localhost/ayodharefferal/fix_admin_password.php`
   - This will update the admin password hash

3. **Manually update password (phpMyAdmin):**
   ```sql
   UPDATE users 
   SET password = '$2y$10$TdOuD5FYAOF8JTOrzw4/qeFoIY9thP2oIMyTq0/pfFo7RA1hXwT4W' 
   WHERE username = 'admin';
   ```

4. **Re-import database:**
   - Drop existing database
   - Import `database/schema.sql` again (updated with correct hash)

---

### Issue 3: Login redirects but not logged in

**Symptoms:**
- Login seems successful
- Redirects to dashboard
- But shows as not logged in

**Solutions:**

1. **Check session:**
   - Ensure `session_start()` is called (in `config/config.php`)
   - Check PHP session directory is writable

2. **Check BASE_URL:**
   - Edit `config/config.php`
   - Verify BASE_URL matches your setup:
     ```php
     define('BASE_URL', 'http://localhost/ayodharefferal/');
     ```

3. **Clear browser cookies:**
   - Clear all cookies for localhost
   - Try again

---

### Issue 4: Admin user doesn't exist

**Symptoms:**
- "Invalid username or password" error
- Test script shows admin not found

**Solutions:**

1. **Run fix script:**
   - `http://localhost/ayodharefferal/fix_admin_password.php`
   - This will create admin if missing

2. **Manual creation (phpMyAdmin):**
   ```sql
   INSERT INTO users (username, email, password, full_name, role, is_active) 
   VALUES (
       'admin', 
       'admin@ayodharefferal.com', 
       '$2y$10$TdOuD5FYAOF8JTOrzw4/qeFoIY9thP2oIMyTq0/pfFo7RA1hXwT4W', 
       'System Administrator', 
       'admin', 
       1
   );
   ```

---

## Step-by-Step Debugging

### Step 1: Test Database Connection
```php
// Create test_db.php
<?php
require_once 'config/database.php';
try {
    $db = getDB();
    echo "✅ Database connected!";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
```

### Step 2: Check Admin User
```sql
-- Run in phpMyAdmin
SELECT * FROM users WHERE username = 'admin';
```

### Step 3: Test Password Hash
```php
// Create test_password.php
<?php
$hash = '$2y$10$TdOuD5FYAOF8JTOrzw4/qeFoIY9thP2oIMyTq0/pfFo7RA1hXwT4W';
$password = 'admin123';
if (password_verify($password, $hash)) {
    echo "✅ Password correct!";
} else {
    echo "❌ Password incorrect!";
}
?>
```

### Step 4: Check Session
```php
// Add to login.php temporarily
session_start();
var_dump($_SESSION);
var_dump(session_status());
```

---

## Quick Fix Commands

### Reset Admin Password (SQL)
```sql
UPDATE users 
SET password = '$2y$10$TdOuD5FYAOF8JTOrzw4/qeFoIY9thP2oIMyTq0/pfFo7RA1hXwT4W' 
WHERE username = 'admin';
```

### Create Admin User (SQL)
```sql
INSERT INTO users (username, email, password, full_name, role, is_active) 
VALUES (
    'admin', 
    'admin@ayodharefferal.com', 
    '$2y$10$TdOuD5FYAOF8JTOrzw4/qeFoIY9thP2oIMyTq0/pfFo7RA1hXwT4W', 
    'System Administrator', 
    'admin', 
    1
);
```

---

## Still Having Issues?

1. Check PHP error logs:
   - XAMPP: `C:\xampp\php\logs\php_error_log`
   - Or enable display_errors in `config/config.php`

2. Check Apache error logs:
   - XAMPP: `C:\xampp\apache\logs\error.log`

3. Verify PHP version:
   - Requires PHP 7.4+
   - Check: `php -v`

4. Verify MySQL version:
   - Requires MySQL 5.7+
   - Check in phpMyAdmin

---

## Default Login Credentials

- Username: `admin`
- Password: `admin123`

⚠️ **Important:** Change password after first login!


