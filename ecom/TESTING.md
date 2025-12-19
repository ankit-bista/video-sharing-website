# Testing Your Database Connection

## Method 1: Using PHP Test Scripts (Recommended)

### Option A: Browser Test
1. Make sure XAMPP Apache and MySQL are running
2. Open your browser and visit:
   - `http://localhost/ecom/backend/check_db.php` (detailed test)
   - `http://localhost/ecom/backend/quick_test.php` (quick test)

### Option B: Command Line Test
Open Terminal and run:
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/ecom/backend
php quick_test.php
```

## Method 2: Using MySQL Command Line

If you want to test MySQL directly from command line:

```bash
# Navigate to MySQL binary
cd /Applications/XAMPP/xamppfiles/bin

# Connect to MySQL
./mysql -u root

# Then run these commands:
SHOW DATABASES;
USE videoshare;
SHOW TABLES;
SELECT * FROM users;
EXIT;
```

## Method 3: Using phpMyAdmin (Easiest)

1. Open your browser: `http://localhost/phpmyadmin`
2. You should see the `videoshare` database in the left sidebar
3. Click on it to see the `users` table
4. If database doesn't exist, click "SQL" tab and run the SQL from `setup_database.sql`

## Method 4: Test from Your Application

1. Visit: `http://localhost/ecom/test.html`
2. Click the test buttons to verify login/register endpoints work

## Common Issues

### "Connection refused" or "Can't connect to MySQL"
- **Solution**: Start MySQL in XAMPP Control Panel

### "Unknown database 'videoshare'"
- **Solution**: Run `setup_database.sql` in phpMyAdmin

### "Table 'users' doesn't exist"
- **Solution**: Run the CREATE TABLE command from `setup_database.sql`

### Port 8000 Error
- **Solution**: Use `http://localhost/ecom/` (port 80) instead of port 8000
- XAMPP runs on port 80 by default, not 8000

## Quick Checklist

- [ ] XAMPP Apache is running (green in Control Panel)
- [ ] XAMPP MySQL is running (green in Control Panel)
- [ ] Database `videoshare` exists
- [ ] Table `users` exists in the database
- [ ] Can access `http://localhost/ecom/backend/check_db.php` without errors

