# CAMPUS 360
Three layers: `public/` (HTML, CSS, JavaScript), `src/app.php` (PHP rules), `src/db.php` + `database/` (MySQL).

## Run it (PHP 8.1+ with pdo_mysql, and MySQL or MariaDB, for example from XAMPP)
1. In MySQL: `CREATE DATABASE campus360; CREATE DATABASE campus360_test;`
2. Set DB_USER / DB_PASS if yours are not `root` with no password, and STAFF_PASSWORD for the staff account.
3. `php database/setup.php`
4. `php -S 127.0.0.1:8000 -t public` and open http://127.0.0.1:8000 (staff log in with the name `staff`)

## Test
`php tests/run.php` (uses campus360_test, which the tests empty).
Each tests/test_*.php file names the member responsible.
