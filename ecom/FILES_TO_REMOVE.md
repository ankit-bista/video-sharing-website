# Files to Remove (Test/Debug Files)

These files are for testing and debugging purposes and can be safely removed from production:

## Root Directory Files to Remove:
1. **test.html** - Test page for API endpoints
2. **debug.html** - Debug tool for testing API calls
3. **TESTING.md** - Testing documentation

## Backend Files to Remove:
1. **backend/check_db.php** - Database connection test script
2. **backend/quick_test.php** - Quick database test script
3. **backend/test_connection.php** - Database connection test
4. **backend/DATABASE_SETUP.md** - Database setup documentation
5. **backend/setup_database_clean.sql** - Duplicate SQL file (keep setup_database.sql)

## Optional Files (Check if used):
- **backend/config.php** - Configuration file (check if referenced anywhere)
- **backend/subscribe.php** - Old subscription handler (replaced by subscribe-payment.php)

## Files to KEEP (Production):
- index.html
- dashboard.html
- watch.php
- script.js
- styles.css
- payment-request.php
- payment-response.php
- All backend/*.php files except the test files listed above
- images/ directory
- uploads/ directory (keep directory, uploaded files are user data)

