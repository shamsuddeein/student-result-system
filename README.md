# 🎓 Student Result Analysis and Visualization System

[![PHP Version](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Chart.js](https://img.shields.io/badge/Chart.js-4.4-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)](https://www.chartjs.org/)
[![License](https://img.shields.io/badge/License-MIT-green.svg?style=for-the-badge)](LICENSE)

A production-ready, secure, web-based academic result management and performance visualization platform built for tertiary and polytechnic institutions. Replaces error-prone manual spreadsheets with automated grade conversions, real-time GPA calculations, interactive visual charts, CSV batch onboarding, and printable academic transcripts.

---

## 🌟 Key Features

### 1. 📊 Interactive Dashboard & Analytics
- **Summary Metrics**: Live KPI metric cards for *Total Students*, *Total Courses*, *Total Results*, and *Pass Rate Percentage*.
- **Top 10 GPA Bar Chart**: Visual rankings of top-performing students.
- **Grade Distribution Pie Chart**: Breakdown of grades across letter standards (**A**, **B**, **C**, **D**, **F**).
- **Recent Results Feed**: Live chronological log of newly entered student scores.

### 2. 👥 Student & Course Management
- **Full CRUD Management**: Register, view, update, and manage student profiles and curriculum courses.
- **Student Academic Transcripts**: Semester-by-semester GPA breakdown, cumulative units, and a performance trend line chart per student.
- **Instant Search & Pagination**: Client-side filtering and sorting powered by Bootstrap 5 DataTables.

### 3. 📝 Live Score Entry & Result Management
- **Instant Live Grade Preview**: Real-time JavaScript grade calculation and point preview as scores are entered.
- **Duplicate Prevention**: Multi-column uniqueness constraint prevents double-entry for the same student, course, semester, and session.
- **Multi-Filter Result Browser**: Filter records by academic semester and session.

### 4. 📈 In-Depth Departmental Analysis
- Multi-parameter filtering by **Department**, **Level** (`ND1`, `ND2`, `HND1`, `HND2`), **Semester**, and **Academic Session**.
- Dynamic calculation of average scores, pass counts, fail counts, and grade distribution.
- Complete student performance ranking table with automatic classification.

### 5. 📥 Batch CSV Import & Export
- **One-Click CSV Export**: Export filtered student lists and result datasets directly to CSV.
- **Transaction-Safe Bulk Import**: Batch upload hundreds of student records at once via CSV with duplicate detection and automatic database rollback on error.
- **Downloadable Sample Template**: Pre-formatted CSV template available directly from the import screen.

### 6. 🖨️ Printable Result Slip
- Formatted statement of academic results tailored for printing and official record-keeping.
- Clean `@media print` layout that strips out navigation bars and buttons during physical printing or PDF export.

### 7. 📱 Mobile-First Responsive App Experience
- **Mobile Bottom App Bar**: Fast navigation dock on small screens.
- **Elevated FAB (`+`) Action Sheet**: Quick shortcuts to enter results, register students, or add courses.
- **Slide-up Menu Drawer**: Slide-up offcanvas menu for settings, analysis, and system navigation.

### 8. 🔒 Security & Role-Based Access Control (RBAC)
- **Role Permissions**: Strict distinction between `Admin` (full system access, user management) and `Lecturer` (result entry, student viewing).
- **Password Security**: Strong password hashing using standard PHP `bcrypt` (`password_hash` & `password_verify`).
- **100% Prepared Statements**: Complete PDO abstraction with zero raw string interpolation (immune to SQL Injection).
- **CSRF Token Protection**: Cryptographic tokens verified on all form submissions.
- **HTTP Method Safety**: Deletions strictly enforced via `POST` requests.
- **Post-Redirect-Get (PRG)**: Clean form submission flow with auto-dismissing flash notifications.

---

## 📐 Grading System & GPA Standard

Implements the standard **Nigerian Polytechnic (NBTE) Grading Scale**:

| Score Range | Letter Grade | Grade Point | Academic Classification |
| :--- | :---: | :---: | :--- |
| **70% – 100%** | **A** | **4.0** | **Distinction** (GPA 3.50 – 4.00) |
| **60% – 69%** | **B** | **3.0** | **Upper Credit** (GPA 3.00 – 3.49) |
| **50% – 59%** | **C** | **2.0** | **Lower Credit** (GPA 2.00 – 2.99) |
| **45% – 49%** | **D** | **1.0** | **Pass** (GPA 1.00 – 1.99) |
| **0% – 44%** | **F** | **0.0** | **Fail** (GPA 0.00 – 0.99) |

$$\text{GPA} = \frac{\sum (\text{Grade Point} \times \text{Credit Units})}{\sum \text{Credit Units}}$$

---

## 🛠️ Technology Stack

- **Backend**: Pure PHP 8.x (No external PHP frameworks required)
- **Database**: MySQL 8.x / MariaDB (InnoDB, Foreign Keys with Cascade Deletes)
- **Frontend Architecture**: HTML5, Vanilla CSS3 (Custom SaaS Design Tokens)
- **CSS Framework**: Bootstrap 5.3 (via CDN)
- **Interactive Charts**: Chart.js 4.4 (via CDN)
- **Data Grids**: DataTables 1.13.x with Bootstrap 5 integration
- **Icons & Typography**: Bootstrap Icons 1.11, Google Fonts Inter

---

## 📁 Directory Structure

```
project_root/
├── assets/
│   ├── css/
│   │   └── style.css            # Ausad modern SaaS stylesheet & design tokens
│   ├── img/
│   │   ├── favicon.svg          # Brand vector favicon
│   │   └── favicon.png          # High-resolution raster favicon
│   └── js/
│       └── app.js               # DataTables init, live grade preview, delete modals
├── auth/
│   ├── login.php                # Authentication gateway
│   └── logout.php               # Session termination handler
├── config/
│   └── db.php                   # PDO database connection configuration
├── courses/
│   ├── index.php                # Courses datatable
│   ├── add.php                  # Add course form
│   ├── edit.php                 # Edit course form
│   └── delete.php               # POST deletion handler
├── dashboard/
│   └── index.php                # KPI metric cards, Chart.js visualizations
├── includes/
│   ├── auth_check.php           # Session guard & authentication validator
│   ├── functions.php            # GPA engine, sanitization, flash alerts, CSRF
│   ├── header.php               # Top navbar, desktop sidebar, meta tags
│   └── footer.php               # Mobile bottom bar, FAB modal, script bundle
├── reports/
│   └── print_result.php         # Printable academic transcript slip
├── results/
│   ├── index.php                # Results listing & multi-filter
│   ├── add.php                  # Live grade calculation result entry
│   ├── edit.php                 # Result edit form
│   ├── delete.php               # Result deletion handler
│   ├── export.php               # Filtered CSV result exporter
│   └── analysis.php             # Performance metrics, charts & GPA rankings
├── students/
│   ├── index.php                # Student roster datatable
│   ├── add.php                  # Student registration form
│   ├── edit.php                 # Student edit form
│   ├── delete.php               # Student deletion with cascade
│   ├── view.php                 # Individual student profile & GPA trend chart
│   ├── import.php               # Transaction-safe bulk CSV import
│   └── export.php               # Student CSV exporter
├── users/
│   ├── index.php                # User administration (Admin only)
│   ├── add.php                  # User registration form
│   ├── delete.php               # User deletion with self-deletion protection
│   └── profile.php              # Personal info and password change settings
├── db_setup.sql                 # Complete database schema & seed data
├── favicon.ico                  # Multi-resolution root favicon
├── favicon.svg                  # Vector root favicon
└── index.php                    # System entry point & router
```

---

## 🚀 Installation & Local Setup

### Prerequisites
- **XAMPP**, **WampServer**, or **LAMP** stack with:
  - **PHP**: `8.0` or higher (PDO MySQL extension enabled)
  - **MySQL / MariaDB**: `5.7` or higher
  - **Apache Web Server**

---

### Step 1: Clone or Copy Project Files
Place the project folder inside your web server root directory:
- **Windows (XAMPP)**: `C:\xampp\htdocs\pro`
- **Linux (Apache)**: `/var/www/html/pro`

```bash
git clone https://github.com/YOUR_USERNAME/student-result-system.git C:/xampp/htdocs/pro
```

---

### Step 2: Database Initialization
1. Start **Apache** and **MySQL** in your XAMPP Control Panel.
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin/`) or your MySQL CLI.
3. Import the included [`db_setup.sql`](file:///c:/Users/Deen/Desktop/pro/db_setup.sql) file. This will:
   - Create the database `student_results`.
   - Build tables: `users`, `students`, `courses`, and `results`.
   - Populate mock test data (students, courses, academic results, and default user accounts).

---

### Step 3: Configure Database Credentials
Edit [`config/db.php`](file:///c:/Users/Deen/Desktop/pro/config/db.php) if your database host, username, or password differ from default XAMPP settings:

```php
$host = 'localhost';
$dbname = 'student_results';
$user = 'root';
$pass = '';
```

---

### Step 4: Access the Application
Open your web browser and navigate to:
```
http://localhost/pro/
```

---

## 🔑 Default Login Credentials

| Role | Email | Password | Access Privileges |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@school.edu` | `Admin@1234` | Full access (Users, Students, Courses, Results, Analysis, Settings) |
| **Lecturer** | `lecturer@school.edu` | `Lecturer@1234` | Academic access (Enter Results, View Students, Courses, Analysis) |

> 🔒 *Security Note: It is strongly recommended to change the default passwords immediately upon deployment via the **Settings & Profile** page.*

---

## 📄 License
This project is open-source software licensed under the [MIT License](LICENSE).
