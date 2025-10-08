# 🏢 Employee Management System

A modern, comprehensive PHP-based employee management system with beautiful UI, role-based access control, and advanced features. **Now with automatic database setup and table creation!**

## � **NEW: Automatic Database Setup!**

**No more manual database setup!** The system now automatically:
- ✅ Creates the database if it doesn't exist
- ✅ Creates all required tables with proper relationships  
- ✅ Sets up indexes and foreign keys
- ✅ Inserts sample data for testing
- ✅ Provides health checks and diagnostics

**Just start your web server and visit any page - the database will be ready!**

### Quick Start (3 Steps!)
1. **Place files** in your web directory
2. **Start MySQL** (via XAMPP or other)
3. **Visit** `http://localhost/employee-management/` - **Done!**

**Default Login**: Username: `admin`, Password: `admin123`

---

## �📋 Table of Contents

- [🚀 NEW: Automatic Database Setup!](#-new-automatic-database-setup)
- [✨ Enhanced Features](#-enhanced-features) 
- [🔧 Smart Database Management](#-smart-database-management)
- [Requirements](#-requirements)
- [Installation Guide](#-installation-guide)
  - [Windows Setup (XAMPP)](#windows-setup-xampp)
  - [Linux Setup (XAMPP)](#linux-setup-xampp)
  - [Alternative: Native LAMP Stack (Linux)](#alternative-native-lamp-stack-linux)
- [Project Setup](#-project-setup)
- [Project Structure](#-project-structure)
- [Usage Guide](#-usage-guide)
- [Code Explanation](#-code-explanation)
- [Security Features](#-security-features)
- [Troubleshooting](#-troubleshooting)
- [Learning Objectives](#-learning-objectives)

## ✨ Enhanced Features

### 🎨 **Modern UI & Experience** 
- **Beautiful Interface**: Custom CSS framework with dark/light themes
- **Responsive Design**: Works on desktop, tablet, and mobile
- **Interactive Components**: Smooth animations and hover effects
- **Professional Look**: Modern gradients, typography, and layouts

### 🏢 **Advanced Employee Management**
- **Comprehensive Profiles**: Full employee info with photos, emergency contacts
- **Advanced Search**: Filter by department, position, status, salary range
- **Bulk Operations**: Select and manage multiple employees at once
- **Audit Trail**: Complete history tracking of all employee changes

### 🔒 **Enterprise Security**
- **Role-Based Access**: Admin, HR, Manager, Employee roles with specific permissions
- **Enhanced Authentication**: Secure password hashing, session management
- **Input Protection**: SQL injection and XSS prevention
- **Route Protection**: Page-level access control

### 📊 **Modern Dashboard**
- **Real-Time Statistics**: Employee counts, department breakdowns
- **Interactive Charts**: Visual data representation with Chart.js
- **Recent Activity**: Latest employee additions and updates  
- **Quick Actions**: Fast access to common management tasks

### 📈 **Data Management & Export**
- **Multiple Export Formats**: CSV, JSON, PDF export options
- **Advanced Filtering**: Export only selected employee data
- **Professional Reports**: Formatted output for business use
- **Data Integrity**: Comprehensive validation and error handling

### 📧 **Notification System**
- **Welcome Emails**: Automatic onboarding notifications
- **HR Alerts**: New registration and system notifications
- **Birthday Reminders**: Automated employee birthday alerts
- **Email Queue**: Reliable delivery system with retry logic

### 🔧 **Smart Database Management**
- **Auto-Initialization**: Creates database and tables automatically
- **Migration System**: Handles schema updates safely
- **Health Monitoring**: Built-in diagnostics and status checks
- **Data Validation**: Ensures database integrity and relationships

## 🔧 Smart Database Management

The system now includes intelligent database management:

### **Automatic Setup**
- **Zero Configuration**: No manual database setup required
- **Smart Detection**: Automatically detects missing tables/database
- **Safe Creation**: Creates structure without affecting existing data
- **Error Recovery**: Handles database connection issues gracefully

### **Health Monitoring** 
- **Real-Time Checks**: Monitors database connectivity and table integrity
- **Diagnostic Tools**: Built-in health check page with detailed status
- **Error Reporting**: Clear error messages with suggested solutions
- **Performance Monitoring**: Tracks query performance and optimization

### **Migration System**
- **Version Control**: Tracks database schema changes
- **Safe Updates**: Applies changes without data loss
- **Rollback Support**: Can revert problematic changes
- **Automated Indexes**: Creates performance-optimizing indexes

## ✨ Original Features

- **User Authentication System**
  - Secure registration and login
  - Password hashing with `password_hash()`
  - Session-based authentication
  - Protected routes

- **Employee Management (CRUD)**
  - Create new employees
  - Read/Display employee list
  - Update employee information
  - Delete employees

- **Modern PHP Practices**
  - PDO for database operations
  - Prepared statements (SQL injection protection)
  - Input validation and sanitization
  - Flash message system
  - Responsive design

## 🔧 Requirements

- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher (or MariaDB 10.2+)
- **Web Server**: Apache or Nginx
- **Browser**: Modern web browser

## 🚀 Installation Guide

### Windows Setup (XAMPP)

#### Step 1: Download and Install XAMPP

1. **Download XAMPP**
   - Visit [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Download XAMPP for Windows (PHP 8.0+ recommended)

2. **Install XAMPP**
   - Run the installer as Administrator
   - Choose installation directory (default: `C:\xampp`)
   - Select components: Apache, MySQL, PHP, phpMyAdmin
   - Complete the installation

3. **Start Services**
   - Open XAMPP Control Panel
   - Start **Apache** and **MySQL** services
   - Verify green status indicators

#### Step 2: Verify Installation

1. **Test Apache**
   - Open browser and go to `http://localhost`
   - You should see the XAMPP welcome page

2. **Test MySQL**
   - Go to `http://localhost/phpmyadmin`
   - You should see the phpMyAdmin interface

### Linux Setup (XAMPP)

#### Step 1: Download and Install XAMPP

1. **Download XAMPP**
   ```bash
   cd ~/Downloads
   wget https://www.apachefriends.org/xampp-files/8.2.4/xampp-linux-x64-8.2.4-0-installer.run
   ```

2. **Make Executable and Install**
   ```bash
   chmod +x xampp-linux-x64-8.2.4-0-installer.run
   sudo ./xampp-linux-x64-8.2.4-0-installer.run
   ```

3. **Start XAMPP**
   ```bash
   sudo /opt/lampp/lampp start
   ```

4. **Verify Installation**
   - Open browser: `http://localhost`
   - phpMyAdmin: `http://localhost/phpmyadmin`

#### Step 2: Useful XAMPP Commands (Linux)

```bash
# Start all services
sudo /opt/lampp/lampp start

# Stop all services
sudo /opt/lampp/lampp stop

# Restart services
sudo /opt/lampp/lampp restart

# Start only Apache
sudo /opt/lampp/lampp startapache

# Start only MySQL
sudo /opt/lampp/lampp startmysql
```

### Alternative: Native LAMP Stack (Linux)

#### Ubuntu/Debian

```bash
# Update package list
sudo apt update

# Install Apache
sudo apt install apache2

# Install MySQL
sudo apt install mysql-server

# Install PHP and extensions
sudo apt install php libapache2-mod-php php-mysql php-cli php-curl php-json

# Start services
sudo systemctl start apache2
sudo systemctl start mysql
sudo systemctl enable apache2
sudo systemctl enable mysql

# Secure MySQL installation
sudo mysql_secure_installation
```

#### CentOS/RHEL/Fedora

```bash
# Install Apache
sudo dnf install httpd

# Install MySQL (or MariaDB)
sudo dnf install mysql-server
# OR for MariaDB
sudo dnf install mariadb-server

# Install PHP
sudo dnf install php php-mysqlnd php-cli php-json

# Start services
sudo systemctl start httpd
sudo systemctl start mysqld  # or mariadb
sudo systemctl enable httpd
sudo systemctl enable mysqld  # or mariadb
```

## 📁 Project Setup

### Step 1: Clone/Download Project

**Option A: Download as ZIP**
1. Download the project files
2. Extract to web directory:
   - **Windows XAMPP**: `C:\xampp\htdocs\employee-management`
   - **Linux XAMPP**: `/opt/lampp/htdocs/employee-management`
   - **Native Linux**: `/var/www/html/employee-management`

**Option B: Git Clone**
```bash
# Windows XAMPP
cd C:\xampp\htdocs
git clone [repository-url] employee-management

# Linux XAMPP
cd /opt/lampp/htdocs
sudo git clone [repository-url] employee-management

# Native Linux
cd /var/www/html
sudo git clone [repository-url] employee-management
```

### Step 2: Set Permissions (Linux Only)

```bash
# For XAMPP
sudo chown -R daemon:daemon /opt/lampp/htdocs/employee-management
sudo chmod -R 755 /opt/lampp/htdocs/employee-management

# For Native LAMP
sudo chown -R www-data:www-data /var/www/html/employee-management
sudo chmod -R 755 /var/www/html/employee-management
```

### Step 3: Initialize Database

1. **Access the project**
   - Open browser and go to: `http://localhost/employee-management`

2. **Run database initialization**
   - Navigate to: `http://localhost/employee-management/init_db.php`
   - You should see success messages confirming database and tables creation

3. **Verify in phpMyAdmin**
   - Go to `http://localhost/phpmyadmin`
   - Check that `company` database exists with `employees` and `users` tables

### Step 4: Create First User

1. **Register an account**
   - Go to: `http://localhost/employee-management/register.php`
   - Create your admin account

2. **Login**
   - Go to: `http://localhost/employee-management/login.php`
   - Use your credentials to access the system

## 📂 Project Structure

```
employee-management/
├── README.md              # This documentation
├── init_db.php           # Database initialization script
├── db.php                # Database connection configuration
├── auth.php              # Authentication middleware
├── flash.php             # Flash message system
├── login.php             # User login page
├── register.php          # User registration page
├── logout.php            # User logout handler
├── index.php             # Main dashboard (employee list)
├── create.php            # Add new employee form
├── edit.php              # Edit employee form
└── delete.php            # Delete employee handler
```

## 📖 Usage Guide

### 1. User Management

**Registration**
- New users can register at `/register.php`
- Passwords are automatically hashed for security
- Usernames must be unique

**Login/Logout**
- Access system at `/login.php`
- Sessions maintain login state
- Logout clears session data

### 2. Employee Management

**View Employees**
- Main dashboard shows all employees in a table
- Displays ID, Name, Salary, and action buttons

**Add Employee**
- Click "Add Employee" button
- Fill in name and salary
- Form validates required fields and numeric salary

**Edit Employee**
- Click "Edit" link next to any employee
- Modify name and/or salary
- Changes are saved to database

**Delete Employee**
- Click "Delete" link next to any employee
- Employee is permanently removed
- Flash message confirms deletion

### 3. Flash Messages

- Success messages appear after successful operations
- Error messages show when operations fail
- Messages automatically disappear after being shown once

## 🔍 Code Explanation

### Database Connection (`db.php`)

```php
<?php 
// PDO connection with error handling
$pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
?>
```

**Key Points:**
- Uses PDO (PHP Data Objects) for database abstraction
- UTF-8 charset for proper character encoding
- Exception mode for better error handling
- Associative array fetch mode for cleaner code

### Authentication System (`auth.php`)

```php
<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
?>
```

**Key Points:**
- Session-based authentication
- Protects pages from unauthorized access
- Automatic redirect to login page
- Includes in protected pages

### Prepared Statements (Security)

```php
// Safe way to prevent SQL injection
$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = :id");
$stmt->execute([":id" => $id]);
```

**Key Points:**
- Separates SQL logic from data
- Prevents SQL injection attacks
- Named parameters for clarity
- Automatic data type handling

### Password Security

```php
// Hashing password (registration)
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Verifying password (login)
if (password_verify($password, $user['password'])) {
    // Login successful
}
```

**Key Points:**
- Uses PHP's built-in password functions
- Automatic salt generation
- Future-proof algorithm selection
- Secure password verification

## 🔒 Security Features

### 1. **SQL Injection Prevention**
- All database queries use prepared statements
- User input is never directly concatenated to SQL

### 2. **Cross-Site Scripting (XSS) Prevention**
- All output is escaped with `htmlspecialchars()`
- User data is sanitized before display

### 3. **Password Security**
- Passwords are hashed using `password_hash()`
- No plain text password storage
- Secure password verification

### 4. **Session Security**
- Session-based authentication
- Automatic session cleanup on logout
- Protected routes require authentication

### 5. **Input Validation**
- Server-side validation for all forms
- Data type checking (numeric salary)
- Required field validation

## 🐛 Troubleshooting

### Common Issues

**1. "Connection failed" Error**
```
Solution: 
- Verify MySQL is running
- Check database credentials in db.php
- Ensure database exists (run init_db.php)
```

**2. "Headers already sent" Error**
```
Solution:
- No output before header() calls
- Check for spaces before <?php tags
- Ensure no echo statements before redirects
```

**3. "Call to undefined function" Error**
```
Solution:
- Check PHP extensions are installed
- Verify mysqli/PDO extension is enabled
- Restart web server after changes
```

**4. 404 Page Not Found**
```
Solution:
- Verify files are in correct web directory
- Check file permissions (Linux)
- Ensure web server is running
```

**5. Database Connection Issues**
```
# Test MySQL connection manually:
mysql -u root -p
# OR
sudo /opt/lampp/bin/mysql -u root -p
```

### Debug Mode

Enable PHP error reporting by adding to any PHP file:

```php
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
```

## 🎯 Learning Objectives

After completing this tutorial, you will understand:

### 1. **PHP Fundamentals**
- Variables, arrays, and control structures
- Form handling and HTTP methods
- Session management
- File inclusion and organization

### 2. **Database Operations**
- Database design and relationships
- PDO vs mysqli comparison
- CRUD operations implementation
- Prepared statements usage

### 3. **Security Best Practices**
- Input validation and sanitization
- SQL injection prevention
- Password hashing and verification
- Session security

### 4. **Web Development Concepts**
- MVC-like organization
- Separation of concerns
- User authentication flow
- Flash message systems

### 5. **Development Environment**
- XAMPP setup and configuration
- Local development workflow
- Database management with phpMyAdmin
- Debugging PHP applications

## 🚀 Next Steps

### Enhancements You Can Add:

1. **User Roles & Permissions**
   - Admin vs regular user roles
   - Permission-based access control

2. **Advanced Features**
   - Employee search and filtering
   - Pagination for large datasets
   - Export to CSV/PDF functionality

3. **UI/UX Improvements**
   - Bootstrap or CSS framework
   - AJAX for dynamic updates
   - Client-side validation

4. **Database Enhancements**
   - Employee departments/positions
   - Audit trail for changes
   - Data relationships

5. **Security Hardening**
   - CSRF protection
   - Rate limiting for login attempts
   - Email verification for registration

---

## 📞 Support

If you encounter any issues:

1. Check the [Troubleshooting](#-troubleshooting) section
2. Verify your [Requirements](#-requirements)
3. Review error messages carefully
4. Check PHP error logs

---

**Happy Coding! 🎉**

This project serves as an excellent foundation for learning PHP web development with real-world security practices and modern coding standards.