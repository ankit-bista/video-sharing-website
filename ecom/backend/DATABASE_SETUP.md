# Database Setup Guide

This guide will help you set up the database for your VideoShare application.

## Prerequisites

1. **XAMPP must be installed and running**
   - Make sure Apache and MySQL services are started in XAMPP Control Panel

## Step 1: Start MySQL Service

1. Open XAMPP Control Panel
2. Click "Start" next to MySQL
3. Wait until the status shows "Running" (green)

## Step 2: Create the Database

You have two options:

### Option A: Using phpMyAdmin (Recommended)

1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click on "SQL" tab at the top
3. Copy and paste the contents of `setup_database.sql`
4. Click "Go" to execute
5. You should see a success message

### Option B: Using MySQL Command Line

1. Open Terminal/Command Prompt
2. Navigate to XAMPP MySQL directory:
   ```bash
   cd /Applications/XAMPP/xamppfiles/bin
   ```
3. Run MySQL:
   ```bash
   ./mysql -u root
   ```
4. Copy and paste the contents of `setup_database.sql`
5. Type `exit` to quit MySQL

## Step 3: Test the Connection

1. Open your browser and go to: `http://localhost/ecom/backend/test_connection.php`
2. You should see all tests passing with green checkmarks
3. If any test fails, follow the suggested solutions

## Database Configuration

The database configuration is in `backend/db.php`:

- **Host**: 127.0.0.1 (localhost)
- **Username**: root
- **Password**: (empty - default for XAMPP)
- **Database**: videoshare

If you need to change these settings, edit `backend/db.php`.

## Database Structure

The application uses one main table:

### `users` table
- `id` - Primary key (auto-increment)
- `name` - User's full name
- `email` - User's email (unique)
- `password` - Hashed password
- `plan` - Subscription plan (free/pro/business)
- `created_at` - Account creation timestamp

## Troubleshooting

### "Database connection failed"
- Make sure MySQL is running in XAMPP Control Panel
- Check if the database name is correct in `db.php`
- Verify MySQL port (default is 3306)

### "Database does not exist"
- Run the `setup_database.sql` file in phpMyAdmin

### "Table 'users' does not exist"
- Make sure you ran the complete SQL script
- Check if you selected the correct database

### "Access denied for user"
- Default XAMPP MySQL user is `root` with no password
- If you changed MySQL password, update `db.php`

## Next Steps

Once the database is set up:
1. Test registration: Go to your site and try creating an account
2. Test login: Log in with the account you created
3. Check phpMyAdmin to see the data being stored

