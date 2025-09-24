# Academic Counseling System

A comprehensive web-based academic counseling system built with PHP and MySQL that provides real-time counsel and advice to students, enhancing accessibility and convenience for users.

## Features

### 🎯 Core Objectives
1. **Automated Student Academic Counseling**: Provides real-time counsel and advice to students, enhancing accessibility and convenience
2. **Workload Management**: Evaluates the effectiveness of the web-based advising system in easing the workload of academic advisers while improving the overall quality of academic support
3. **Centralized Data Platform**: Creates a centralized electronic platform for storing students' complaints and advising-related information, ensuring easy retrieval and secure access to sensitive data

### 👥 User Roles

#### Student Portal
- **Profile Management**: Update personal information and view academic details
- **Appointment Booking**: Schedule appointments with counselors for various types of counseling
- **Academic Records**: View grades, GPA, course history, and academic progress
- **Complaint System**: Submit and track complaints with categorization
- **Real-time Notifications**: Receive updates on appointments and system messages

#### Counselor Portal
- **Student Management**: View and manage assigned students
- **Appointment Management**: Confirm, reschedule, and manage student appointments
- **Session Notes**: Add detailed session notes, recommendations, and follow-up plans
- **Student Progress Tracking**: Monitor student academic performance and attendance
- **Workload Analytics**: Track counseling activities and student outcomes

#### Administrator Portal
- **User Management**: Create, edit, and manage all system users (students, counselors, administrators)
- **Course Management**: Add and manage course catalog with prerequisites and scheduling
- **Academic Records Management**: Add, edit, and manage student academic records and grades
- **Attendance Tracking**: Monitor and manage student attendance across courses
- **System Analytics**: View comprehensive system statistics and reports
- **Complaint Management**: Review and resolve student complaints

## 🛠 Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Authentication**: Session-based with password hashing
- **Security**: Input sanitization, SQL injection prevention, XSS protection

## 📋 System Requirements

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx web server
- PDO MySQL extension enabled

## 🚀 Installation & Setup

### 1. Clone/Download the Project
```bash
# Download the project files to your web server directory
# e.g., /var/www/html/academic_counseling_system/
```

### 2. Database Configuration
1. Create a MySQL database for the system
2. Update database credentials in `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### 3. Database Setup
Run the database setup script:
```bash
php setup_database.php
```

This will:
- Create all necessary database tables
- Insert sample data
- Create default user accounts

### 4. File Permissions
Ensure proper file permissions:
```bash
chmod 644 config/*.php
chmod 644 includes/*.php
chmod 755 pages/
```

### 5. Web Server Configuration
Configure your web server to point to the project directory and ensure PHP is properly configured.

## 🔐 Default Login Credentials

After running the setup script, you can log in with these default accounts:

| Role | Email | Password | Access |
|------|--------|----------|---------|
| Administrator | admin@counseling.system | admin123 | Full system access |
| Counselor | counselor@test.com | counselor123 | Counselor portal |
| Student | student@test.com | student123 | Student portal |

**⚠️ Important**: Change these default passwords immediately after first login!

## 📁 Project Structure

```
academic_counseling_system/
├── config/
│   ├── database.php          # Database configuration
│   └── config.php           # Main configuration file
├── includes/
│   ├── auth.php            # Authentication functions
│   └── functions.php       # Helper functions
├── pages/
│   ├── admin/
│   │   └── dashboard.php   # Admin dashboard
│   ├── counselor/
│   │   └── dashboard.php   # Counselor dashboard
│   └── student/
│       └── dashboard.php   # Student dashboard
├── index.php               # Main landing page
├── login.php              # Login page
├── logout.php             # Logout functionality
├── setup_database.php     # Database setup script
├── academic_counseling_system.sql  # Database schema
└── README.md              # This file
```

## 🔧 Configuration

### Database Configuration (`config/database.php`)
Update the database connection settings according to your environment.

### Application Configuration (`config/config.php`)
- Session settings
- Application constants
- Security settings

## 🔒 Security Features

- **Password Hashing**: Uses PHP's `password_hash()` for secure password storage
- **SQL Injection Prevention**: All database queries use prepared statements
- **XSS Protection**: Input sanitization and output escaping
- **Session Security**: Secure session management with regeneration
- **Access Control**: Role-based access control for different user types
- **Input Validation**: Server-side validation for all form inputs

## 📊 Database Schema

The system uses the following main tables:
- `users` - Core user information
- `students` - Student-specific data
- `counselors` - Counselor-specific data
- `administrators` - Administrator-specific data
- `appointments` - Counseling appointments
- `counseling_sessions` - Session notes and recommendations
- `academic_records` - Student academic records
- `courses` - Course catalog
- `complaints` - Student complaints system
- `notifications` - System notifications

## 🎨 User Interface

The system features a modern, responsive design with:
- Clean, professional interface
- Mobile-friendly responsive design
- Intuitive navigation with tabbed interfaces
- Modal dialogs for forms
- Real-time feedback and notifications
- Consistent color scheme and typography

## 🔄 Key Functionalities

### Real-time Counseling
- Online appointment booking system
- Session management with notes and recommendations
- Follow-up tracking and scheduling
- Student progress monitoring

### Workload Management
- Automated appointment scheduling
- Counselor workload distribution
- Performance analytics and reporting
- Efficient student-counselor matching

### Centralized Data Storage
- Secure student information management
- Complaint tracking and resolution system
- Academic records management
- Comprehensive reporting capabilities

## 🚨 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists and user has proper permissions

2. **Permission Denied Errors**
   - Check file permissions on PHP files
   - Ensure web server has read access to all files

3. **Session Issues**
   - Verify session directory is writable
   - Check PHP session configuration

4. **Login Problems**
   - Verify user exists in database
   - Check password hash in database
   - Clear browser cookies/cache

## 🔮 Future Enhancements

- Email notification system
- Advanced reporting and analytics
- Mobile application
- Integration with external academic systems
- Video counseling capabilities
- AI-powered academic recommendations
- Multi-language support
- Advanced calendar integration

## 📞 Support

For technical support or questions about the Academic Counseling System:

1. Check the troubleshooting section above
2. Review the database schema and code comments
3. Verify all configuration settings
4. Check server error logs for detailed error information

## 📄 License

This Academic Counseling System is developed for educational and institutional use. Please ensure compliance with your institution's data privacy and security policies when deploying this system.

## 🤝 Contributing

When contributing to this project:
1. Follow existing code style and conventions
2. Test all functionality thoroughly
3. Update documentation as needed
4. Ensure security best practices are maintained

---

**Academic Counseling System** - Enhancing student support through technology

