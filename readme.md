# PowerGym - Gym Management Web Application

A clean, lightweight, full-stack web application built with **Procedural PHP**, **MySQLi**, **HTML5**, **CSS3**, and **Vanilla JavaScript** for managing a fitness center's memberships, class schedules, trainers, and administrative operations.

## Student & Academic Information

* **Student Name:** Mohammed Mahdi (محمد مهدي)
* **University:** University of Baghdad (جامعة بغداد)
* **Department:** Department of Computer Science (قسم علوم الحاسوب)
* **Stage:** Third Year / Stage 3 (المرحلة الثالثة)
* **Academic Year:** 2026 – 2027

---

## Core Features

### Member & Visitor Experience

* **Unified Landing Page (`index.php`):** Displays gym statistics, services, dynamic membership plans, a filterable weekly class schedule, and a searchable trainers directory.
* **Client-Side Instant Filtering (`js/main.js`):** Real-time category filtering for classes and instant name/specialty search for trainers without page reloads.
* **Authentication System (`register.php`, `login.php`, `logout.php`):** Secure user registration and login using `password_hash()` (Bcrypt) and `password_verify()`, with session-based access control.
* **Membership & Subscription Management (`membership.php`):**
  * Allows logged-in users to subscribe to plans with fitness goals and multiple payment methods (`Cash`, `Card`, `ZainCash`).
  * Dynamically calculates subscription expiration dates using SQL `DATE_ADD`.
  * Enables members to view their subscription history and cancel active plans.

### Admin Dashboard (`admin.php`)

* **Live Statistics:** Displays total registered users, active plans, scheduled classes, and total active revenue.
* **Plans Management (CRUD):** Create, edit, and delete membership plans (protected against deleting plans with active/existing subscriptions).
* **Classes Management (CRUD):** Add, update, and remove weekly fitness classes with duplicate time-slot prevention.
* **Subscriptions Control:** View all member subscriptions and toggle statuses between `Active` and `Cancelled`.
* **User & Role Management:** Promote members to `Admin`, demote admins to `User`, or delete accounts (with self-deletion/self-demotion protection).

---

## Security Practices Implemented

1. **SQL Injection Prevention:** All database queries handling user inputs use **Prepared Statements** (`mysqli_prepare` & `mysqli_stmt_bind_param`).
2. **XSS Protection:** All dynamic outputs rendered in HTML pass through a centralized `clean()` helper utilizing `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
3. **Password Hashing:** User credentials are never stored in plain text; hashed via PHP's `PASSWORD_DEFAULT`.
4. **Server-Side Validation & Price Integrity:** Plan prices are fetched directly from the database upon checkout rather than trusting form inputs, preventing price tampering.
5. **PRG Pattern (Post/Redirect/Get):** Prevents duplicate form submissions on page refresh across all `POST` actions.

---

## Project Structure

```
powergym/
├── css/
│   └── style.css        # Complete responsive stylesheet (including Admin UI & Sticky Footer)
├── js/
│   └── main.js          # Class filter, trainer search, and delete confirmation dialogs
├── .htaccess            # Development directory indexing configuration
├── admin.php            # Complete single-page Admin CRUD dashboard
├── db.php               # MySQLi database connection and UTF-8 charset setup
├── functions.php        # Session helpers, security guards, default admin seeder, & UI templates
├── index.php            # Main landing page (Services, Plans, Schedule, Trainers)
├── login.php            # User & Admin login handler
├── logout.php           # Session termination script
├── membership.php       # Subscription checkout form and member subscription history
├── powergym.sql         # Database schema and initial seed data
└── register.php         # New member registration page
```

---

## Database Schema (`powergym.sql`)

The `powergym` database consists of **4 relational tables**:

| Table | Key Columns | Description | 
| ----- | ----- | ----- | 
| **`users`** | `id`, `full_name`, `email` (Unique), `password`, `role` | Stores members and administrators (`user` / `admin`). | 
| **`plans`** | `id`, `name` (Unique), `price`, `duration_days`, `description` | Stores membership tiers (Basic, Pro, Elite). | 
| **`classes`** | `id`, `title`, `category`, `schedule_time`, `trainer_name` | Stores weekly workout classes with unique title/time constraints. | 
| **`subscriptions`** | `id`, `user_id` (FK), `plan_id` (FK), `fitness_goal`, `payment_method`, `amount`, `start_date`, `status` | Links users to plans and records payment details (`ON DELETE CASCADE` for users, `ON DELETE RESTRICT` for plans). | 

---

## Installation & Setup

1. **Prerequisites:** Install **XAMPP**, **WAMP**, or **Laragon** (Apache + MySQL + PHP 8.x).
2. **Place Files:** Copy the project folder into your web server root (e.g., `C:\xampp\htdocs\powergym`).
3. **Import Database:**
   * Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
   * Import the `powergym.sql` file to create the `powergym` database, tables, and default seed data.
4. **Configure Connection:** Verify database credentials in `db.php` (default: host `localhost`, user `root`, empty password `""`).
5. **Run Application:** Open `http://localhost/powergym/index.php` in your browser.

---

## Default Admin Credentials

On the first visit to `login.php`, the system automatically creates a default administrator account if none exists:

* **Email:** `admin@powergym.iq`
* **Password:** `admin123`

---

## Author

* **Mohammed Mahdi** — *Department of Computer Science, University of Baghdad (Stage 3, 2026–2027)*