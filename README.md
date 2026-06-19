# Web Interface for User Database Administration - Test Task for Sibers

### Project Overview
A native PHP web application designed for administrating registered user records in the database.
The interface provides full credentials management (CRUD operations) with unique username validation and secure password handling. 
Features include authentication, role-based access control, server-side pagination, and dynamic column sorting.

### Tech Stack
- PHP 8.x (Native)
- MySQL / MariaDB
- Apache Web Server
- Bootstrap 5 (UI Styling)

### Installation Guide
1. Copy the `sibers-test` folder into your local server directory (e.g., `xampp/htdocs/`).
2. Open phpMyAdmin and create a new database named `sibers_db`.
3. Import the `sibers_db.sql` file into your newly created database.
4. Database connection configurations are located in `db.php` (uses standard XAMPP defaults: user 'root', no password).
5. Open your browser and navigate to: `http://localhost/sibers-test/`

### Security Standards Applied
- **SQL Injection Protection**: Enforced via PDO prepared statements.
- **XSS Protection**: All output strings are escaped using `htmlspecialchars()`.
- **Password Security**: Managed securely using `password_hash()` with PASSWORD_DEFAULT.