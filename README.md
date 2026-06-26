# Company Expense Tracker

A lightweight PHP expense tracker built for **Hostinger Premium Web Hosting**. No frameworks, no Node.js, no Composer — just PHP 8, MySQL, TailwindCSS, and Chart.js.

## Features

- Session-based login for founders
- Dashboard with running balance, income/expense summary, and charts
- Full CRUD for transactions (add, edit, delete)
- Payment method tracking (UPI, Cash, Bank Transfer, Card)
- Paid-by tracking (Teja, Partner, Company)
- Monthly reports with category pie chart and payment breakdowns
- Transaction search and filters
- User attribution (who added each transaction)
- Dark mode toggle
- Mobile-first responsive design

## Folder Structure

```
expense-tracker/
├── api/
│   └── chart-data.php          # JSON API for chart data
├── config/
│   └── database.php            # MySQL credentials
├── includes/
│   ├── auth.php                # Session authentication
│   ├── functions.php           # Business logic & queries
│   ├── header.php              # Layout header + sidebar
│   ├── footer.php              # Layout footer + scripts
│   └── transaction-form.php    # Reusable form partial
├── .htaccess                   # Apache security rules
├── add-transaction.php
├── delete-transaction.php
├── edit-transaction.php
├── index.php                   # Dashboard
├── install.php                 # One-time installer (delete after use)
├── login.php
├── logout.php
├── reports.php
├── schema.sql                  # Database schema
├── setup-password.php          # CLI password hash generator (delete after use)
├── transactions.php
└── README.md
```

## Database Schema

### `users`
| Column     | Type         |
|------------|--------------|
| id         | INT UNSIGNED |
| name       | VARCHAR(100) |
| email      | VARCHAR(150) |
| password   | VARCHAR(255) |
| created_at | TIMESTAMP    |

### `transactions`
| Column           | Type                                              |
|------------------|---------------------------------------------------|
| id               | INT UNSIGNED                                      |
| type             | ENUM('income', 'expense')                         |
| amount           | DECIMAL(12,2)                                     |
| category         | VARCHAR(50)                                       |
| description      | TEXT                                              |
| transaction_date | DATE                                              |
| payment_method   | ENUM('UPI','Cash','Bank Transfer','Card')         |
| paid_by          | ENUM('Teja','Partner','Company')                  |
| created_by       | INT UNSIGNED (FK → users.id)                      |
| created_at       | TIMESTAMP                                         |

### Categories
- Client Payment (income)
- Intern Payment, Software, Marketing, Travel, Equipment, Office, Miscellaneous (expense)

---

## Hostinger Premium Deployment

### Step 1: Create MySQL Database

1. Log in to **Hostinger hPanel**
2. Go to **Websites → Manage → Databases → MySQL Databases**
3. Create a new database (e.g. `u123456789_expense`)
4. Create a database user with a strong password
5. Assign the user to the database with **All Privileges**
6. Note down: **Database name**, **Username**, **Password**, **Host** (usually `localhost`)

### Step 2: Upload Files

1. Go to **Files → File Manager** (or use FTP/SFTP)
2. Navigate to `public_html/` (or your subdomain folder)
3. Upload the entire `expense-tracker` folder contents into `public_html/`

   ```
   public_html/
   ├── index.php
   ├── login.php
   ├── config/
   ├── includes/
   └── ...
   ```

### Step 3: Configure Database

Edit `config/database.php` with your Hostinger credentials:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'u123456789_expense');      // your database name
define('DB_USER', 'u123456789_dbuser');      // your database user
define('DB_PASS', 'your_strong_password');   // your database password
```

### Step 4: Run Installer

1. Visit `https://yourdomain.com/install.php`
2. The installer creates tables and seeds default users
3. **Delete `install.php` and `setup-password.php` immediately after**

### Step 5: Login

| Email               | Password     |
|---------------------|--------------|
| teja@company.com    | password123  |
| partner@company.com | password123  |

**Change these passwords immediately** after first login.

---

## Manual Database Setup (Alternative)

If you prefer phpMyAdmin instead of `install.php`:

1. Open **phpMyAdmin** in hPanel
2. Select your database
3. Go to **Import** → upload `schema.sql`
4. Run this SQL to set proper passwords:

```sql
-- Generate hash via setup-password.php on server, then:
UPDATE users SET password = 'YOUR_BCRYPT_HASH' WHERE email = 'teja@company.com';
UPDATE users SET password = 'YOUR_BCRYPT_HASH' WHERE email = 'partner@company.com';
```

Or run from SSH/terminal on Hostinger:
```bash
php setup-password.php "your-new-password"
```

---

## Security Checklist

- [ ] Delete `install.php` after setup
- [ ] Delete `setup-password.php` after setup
- [ ] Change default user passwords
- [ ] Use strong MySQL passwords
- [ ] Enable HTTPS (free SSL in Hostinger hPanel → SSL)
- [ ] Keep `config/` and `includes/` protected (`.htaccess` handles this)

---

## Tech Stack

| Layer      | Technology                          |
|------------|-------------------------------------|
| Backend    | PHP 8 (no framework)                |
| Database   | MySQL via PDO                       |
| CSS        | TailwindCSS 3 (CDN)                 |
| Charts     | Chart.js 4 (CDN)                    |
| Icons      | Lucide Icons (CDN)                  |
| Auth       | PHP Sessions                        |

---

## Local Development

Requires PHP 8+ and MySQL locally:

```bash
# Start PHP built-in server
cd expense-tracker
php -S localhost:8000

# Configure config/database.php for local MySQL
# Visit http://localhost:8000/install.php
```

---

## License

Private use — built for a two-founder company.
