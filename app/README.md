# TaskMaster — Setup Guide (WampServer Edition)

## Your Environment
- WampServer 3.4 · Apache 2.4 · PHP 8.3 · MySQL 8.4
- Database: `task_management_db` (already created ✓)
- Tables: `users`, `tasks` (already created ✓)

---

## File Structure
```
taskmaster/
├── index.php            ← Dashboard (requires login)
├── login.php            ← Login page
├── register.php         ← Registration page
├── database_patch.sql   ← Run once to add missing columns/FK
│
├── includes/
│   ├── config.php       ← ✏️ Edit DB credentials here
│   ├── db.php           ← PDO connection singleton
│   └── auth.php         ← Session helpers
│
├── php/
│   ├── auth.php         ← Register / Login / Logout AJAX API
│   └── tasks.php        ← Task CRUD AJAX API
│
├── css/
│   └── style.css        ← Full design system
│
└── js/
    └── app.js           ← All frontend logic
```

---

## Setup Steps

### Step 1 — Copy to WampServer
Copy the `taskmaster` folder to:
```
C:\wamp64\www\taskmaster\
```

### Step 2 — Run the SQL patch
Open **phpMyAdmin** → select `task_management_db` → click **SQL** tab
→ paste & run the contents of `database_patch.sql`

This safely adds any missing columns and sets the foreign key.

### Step 3 — Check config.php
Open `includes/config.php`. WampServer defaults are already set:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'task_management_db');
define('DB_USER', 'root');
define('DB_PASS', '');   // WampServer default = empty
define('APP_URL',  'http://localhost/taskmaster');
```
Only change if you've set a MySQL root password.

### Step 4 — Open in browser
```
http://localhost/taskmaster/register.php   ← Create your account
http://localhost/taskmaster/login.php      ← Sign in
http://localhost/taskmaster/               ← Dashboard
```

---

## Database Column Mapping

| Your Column | Used As |
|-------------|---------|
| `users.id`            | Primary key, stored in session |
| `users.username`      | Display name + login |
| `users.email`         | Login, display |
| `users.password_hash` | bcrypt hash (cost 12) |
| `tasks.id`            | Task primary key |
| `tasks.user_id`       | FK → users.id |
| `tasks.title`         | Required field |
| `tasks.description`   | Optional textarea |
| `tasks.status`        | todo / in_progress / done |
| `tasks.priority`      | low / medium / high / urgent |
| `tasks.category`      | Free-form text |
| `tasks.due_date`      | DATE, optional |
| `tasks.created_at`    | Auto timestamp |
| `tasks.updated_at`    | Auto update timestamp |

---

## Security
- Passwords hashed with `PASSWORD_BCRYPT` (cost 12)
- PDO prepared statements — SQL injection proof
- Task ownership verified on every API call
- Session regenerated on login
- HttpOnly session cookies

---

## GitHub
```bash
git init
git add .
git commit -m "TaskMaster initial commit"
git remote add origin https://github.com/YOUR_USERNAME/taskmaster.git
git push -u origin main
```

**Add `.gitignore`:**
```
includes/config.php
*.log
.DS_Store
Thumbs.db
```
> Keep `config.php` out of version control. Copy it as `config.example.php` with blank credentials.
