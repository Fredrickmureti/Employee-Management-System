# 🏢 Modern Employee Management System

A comprehensive, feature-rich web application for managing employees, departments, and organizational data with a beautiful modern interface.

![License](https://img.shields.io/badge/license-MIT-blue.svg)
![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4.svg)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1.svg)
![Status](https://img.shields.io/badge/status-Production%20Ready-brightgreen.svg)

## ✨ Features

### 🔐 **Authentication & Security**
- **Role-based Access Control** (Admin, HR, Manager, Employee)
- **Secure Login System** with session management
- **Beautiful Modern Login** with glassmorphism design
- **Demo Credentials** for easy testing
- **User Management** with role assignments

### 👥 **Employee Management**
- **Complete CRUD Operations** (Create, Read, Update, Delete)
- **Advanced Employee Profiles** with comprehensive information
- **Department Assignment** and position tracking
- **Salary Management** with history tracking
- **Employment Status** monitoring (Active/Inactive/Terminated)
- **Hire Date Tracking** and employment duration

### 🏢 **Department Management**
- **Department CRUD** with employee statistics
- **Departmental Analytics** showing employee counts and payroll
- **Manager Assignment** and organizational structure
- **Department-wise Reports** and insights

### 📊 **Advanced Reporting & Analytics**
- **Interactive Dashboard** with real-time statistics
- **Custom Report Builder** with advanced filtering
- **Multiple Export Formats** (CSV, Excel, PDF)
- **Analytics Dashboard** with charts and visualizations
- **Payroll Reports** with tax calculations
- **Hiring Trends Analysis** and growth metrics

### 💼 **Data Management**
- **Bulk Import System** with CSV validation and preview
- **Advanced Search & Filtering** across all data
- **Data Export** capabilities for all modules
- **Pagination** for large datasets
- **Data Validation** and error handling

### 🎨 **Modern User Interface**
- **Responsive Design** works on all devices
- **Dark/Light Theme Support** with system preference detection
- **Modern CSS Framework** with variables and animations
- **Glassmorphism Effects** and smooth transitions
- **Interactive Charts** and data visualizations
- **Mobile-First Approach** for optimal mobile experience

## 🛠️ Technical Stack

- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3 (Custom Framework), Vanilla JavaScript
- **Architecture:** MVC Pattern with organized folder structure
- **Security:** Session-based authentication, SQL injection protection
- **Performance:** Optimized queries, lazy loading, caching strategies

## 📁 Project Structure

```
Employee-Management-System/
├── 📁 src/
│   ├── 📁 config/          # Configuration files
│   │   ├── db.php          # Database connection
│   │   ├── auth.php        # Authentication helpers
│   │   └── flash.php       # Flash message system
│   ├── 📁 includes/        # Reusable components
│   │   ├── database_check.php
│   │   ├── database_migration.php
│   │   └── notifications.php
│   └── 📁 pages/           # Application pages
│       ├── dashboard.php   # Main dashboard
│       ├── employees.php   # Employee management
│       ├── departments.php # Department management
│       ├── reports.php     # Reporting system
│       ├── users.php       # User management
│       ├── login.php       # Authentication
│       └── ...
├── 📁 public/
│   └── 📁 assets/          # Static assets
│       ├── 📁 css/         # Stylesheets
│       └── 📁 js/          # JavaScript files
├── 📁 database/            # Database scripts
│   ├── init_db.php         # Database initialization
│   ├── migrate_columns.php # Schema migrations
│   └── insert_sample_data.php
├── 📁 scripts/             # Utility scripts
├── 📁 docs/                # Documentation
├── index.php               # Main entry point
├── README.md              # This file
├── .gitignore             # Git ignore rules
└── LICENSE                # MIT License
```

## 🚀 Quick Start

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx/XAMPP/WAMP)
- Modern web browser

### Installation

1. **Clone the Repository**
   ```bash
   git clone https://github.com/Fredrickmureti/Employee-management-system.git
   cd Employee-management-system
   ```

2. **Database Setup**
   ```sql
   -- Create database
   CREATE DATABASE employee_management;
   
   -- Import or let the system auto-create tables
   ```

3. **Configure Database Connection**
   ```php
   // Edit src/config/db.php
   $host = 'localhost';
   $dbname = 'employee_management';
   $username = 'your_username';
   $password = 'your_password';
   ```

4. **Set Permissions** (if needed)
   ```bash
   chmod 755 -R .
   chmod 644 -R src/
   ```

5. **Access Application**
   - Open browser and navigate to your domain/localhost
   - System will auto-initialize database on first run
   - Use demo credentials or register new account

## 🔑 Demo Credentials

**Administrator Account:**
- Username: `admin@company.com`
- Password: `admin123`
- Role: Admin (Full Access)

**HR Manager Account:**
- Username: `hr@company.com`
- Password: `hr123`
- Role: HR (Employee & Department Management)

**Manager Account:**
- Username: `manager@company.com`
- Password: `manager123`
- Role: Manager (Limited Access)

## 🖥️ System Requirements

### Minimum Requirements
- **PHP:** 7.4+
- **MySQL:** 5.7+
- **Memory:** 128MB
- **Disk Space:** 50MB
- **Browser:** Modern browser with JavaScript enabled

### Recommended Requirements
- **PHP:** 8.0+
- **MySQL:** 8.0+
- **Memory:** 256MB
- **Disk Space:** 100MB
- **SSL:** HTTPS enabled for production

## 📚 Usage Guide

### 1. **Getting Started**
   - Login with demo credentials or register
   - Explore the dashboard for system overview
   - Navigate using the sidebar menu

### 2. **Managing Employees**
   - Add new employees with complete profiles
   - Edit existing employee information
   - View detailed employee profiles
   - Track employment history and changes

### 3. **Department Operations**
   - Create and manage departments
   - Assign employees to departments
   - View departmental statistics and reports

### 4. **Reporting Features**
   - Use the custom report builder for specific data needs
   - Export data in multiple formats (CSV, Excel, PDF)
   - Access analytics dashboard for insights
   - Generate payroll and hiring reports

### 5. **Bulk Operations**
   - Import employees via CSV upload
   - Preview and validate data before import
   - Export filtered employee lists

## 🛡️ Security Features

- **SQL Injection Protection** using prepared statements
- **Session Security** with proper session management
- **Role-based Access Control** limiting feature access
- **Input Validation** and sanitization
- **CSRF Protection** on forms
- **Password Security** with proper hashing
- **Error Handling** without information disclosure

## 🌐 Browser Compatibility

- ✅ Chrome 70+
- ✅ Firefox 65+
- ✅ Safari 12+
- ✅ Edge 79+
- ✅ Mobile browsers (iOS Safari, Chrome Mobile)

## 🔧 Configuration Options

### Theme Configuration
```css
/* Customize themes in public/assets/css/modern-framework.css */
:root {
  --primary-color: #3b82f6;      /* Primary brand color */
  --secondary-color: #64748b;    /* Secondary color */
  --success-color: #10b981;      /* Success messages */
  --danger-color: #ef4444;       /* Error messages */
  /* ... more variables */
}
```

### Database Configuration
```php
// src/config/db.php
$config = [
    'host' => 'localhost',
    'dbname' => 'employee_management',
    'username' => 'your_username',
    'password' => 'your_password',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
];
```

## 🚀 Deployment

### Production Deployment
1. **Upload files** to web server
2. **Configure database** connection
3. **Set proper file permissions**
4. **Enable HTTPS** for security
5. **Configure web server** (Apache/Nginx)
6. **Set up backups** for database

### Docker Deployment (Optional)
```dockerfile
# Example Dockerfile
FROM php:7.4-apache
COPY . /var/www/html/
RUN docker-php-ext-install pdo pdo_mysql
EXPOSE 80
```

## 🤝 Contributing

We welcome contributions! Please follow these steps:

1. **Fork the repository**
2. **Create feature branch** (`git checkout -b feature/amazing-feature`)
3. **Commit changes** (`git commit -m 'Add amazing feature'`)
4. **Push to branch** (`git push origin feature/amazing-feature`)
5. **Open Pull Request**

### Development Guidelines
- Follow PSR-4 coding standards
- Write meaningful commit messages
- Add comments for complex logic
- Test thoroughly before submitting

## 📄 License

This project is licensed under the **MIT License** - see the [LICENSE](LICENSE) file for details.

## 👨‍💻 Author

**Fredrick Mureti**
- GitHub: [@Fredrickmureti](https://github.com/Fredrickmureti)
- Email: fredrickmureti@example.com

## 🙏 Acknowledgments

- Modern UI inspired by contemporary design systems
- Icons provided by Font Awesome
- Charts powered by Chart.js integration
- Community feedback and contributions

## 📞 Support

Having issues? We're here to help!

- 🐛 **Bug Reports:** [Create an issue](https://github.com/Fredrickmureti/Employee-management-system/issues)
- 💡 **Feature Requests:** [Suggest a feature](https://github.com/Fredrickmureti/Employee-management-system/issues)
- 📖 **Documentation:** Check our [Wiki](https://github.com/Fredrickmureti/Employee-management-system/wiki)
- 💬 **Questions:** [Start a discussion](https://github.com/Fredrickmureti/Employee-management-system/discussions)

---

<div align="center">

**⭐ Star this repository if you find it helpful!**

Made with ❤️ by [Fredrick Mureti](https://github.com/Fredrickmureti)

</div>