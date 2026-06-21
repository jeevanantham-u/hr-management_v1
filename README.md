# HR Management System

A production-ready, scalable PHP application for managing 500+ employees with modern architecture, security, and performance optimization.

## 🎯 Features

### Core Features
- ✅ **Authentication & Authorization** - JWT-based authentication with role-based access control
- 👥 **Employee Management** - Full CRUD operations for employee records
- 📅 **Attendance Tracking** - Check-in/check-out functionality with hourly calculation
- 🏖️ **Leave Management** - Apply, approve, and track employee leaves
- 💰 **Payroll Processing** - Generate and manage employee salaries
- 📊 **Department Management** - Organize employees by departments
- 📝 **Audit Logging** - Track all system actions for compliance
- 🔍 **Advanced Search** - Search employees by various criteria
- 📱 **RESTful API** - Fully documented JSON API

### Technical Features
- 🏗️ **MVC Architecture** - Clean separation of concerns
- 🔐 **Secure by Default** - SQL injection protection, password hashing
- ⚡ **High Performance** - Database indexing, query optimization
- 🛡️ **Exception Handling** - Comprehensive error handling
- 📚 **Well-Documented** - Code comments and documentation
- 🔄 **Transaction Support** - Database transactions for data integrity
- 📦 **Modular Design** - Easy to extend and customize

## 🚀 Quick Start

### Prerequisites
```bash
- PHP 8.3 or higher
- MySQL 8.0 or higher
- Composer
- Git
```

### Installation

1. **Clone the repository**
```bash
git clone https://github.com/yourusername/hr-management.git
cd hr-management
composer install
```

2. **Configure environment**
```bash
cp .env.example .env
```

Edit `.env` with your database credentials:
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=hr_management
DB_USER=root
DB_PASSWORD=your_password
JWT_SECRET=your-secret-key-change-this
```

3. **Setup database**
```bash
# Create database
mysql -u root -p -e "CREATE DATABASE hr_management_1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Import schema
mysql -u root -p hr_management < database/migrations/001_create_schema.sql

# Create admin user
mysql -u root -p -e "
USE hr_management;
INSERT INTO users (username, email, password, role_id, is_active) 
VALUES ('admin', 'admin@example.com', '\$2y\$10\$qLVR5z1WEKJ1VZb6qPYFquGw8LjC7m9h3S9VQ0q0XqTk9TKu6KPGK', 1, 1);
"
```

4. **Start development server**
```bash
php -S localhost:8000 -t public
```

5. **Test the application**
```bash
curl http://localhost:8000/api/health
```

Expected response:
```json
{
  "success": true,
  "message": "Application is running",
  "data": {
    "status": "ok",
    "timestamp": "2024-01-15 10:30:00"
  }
}
```

## 📖 API Documentation

### Authentication

**Login**
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "admin123"
  }'
```

Response:
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "username": "admin",
      "email": "admin@example.com",
      "role_id": 1
    },
    "token": "eyJhbGc..."
  }
}
```

### Employees

**Get all employees**
```bash
curl http://localhost:8000/api/employees?page=1&per_page=15 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Create employee**
```bash
curl -X POST http://localhost:8000/api/employees \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "first_name": "John",
    "last_name": "Doe",
    "email": "john@example.com",
    "phone": "9876543210",
    "dob": "1990-01-01",
    "gender": "Male",
    "joining_date": "2024-01-15",
    "department_id": 1,
    "designation": "Software Developer",
    "salary": 50000
  }'
```

**Get employee**
```bash
curl http://localhost:8000/api/employees/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Update employee**
```bash
curl -X PUT http://localhost:8000/api/employees/1 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "salary": 60000,
    "designation": "Senior Developer"
  }'
```

**Delete employee**
```bash
curl -X DELETE http://localhost:8000/api/employees/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Attendance

**Check-in**
```bash
curl -X POST http://localhost:8000/api/attendance/check-in \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"employee_id": 1}'
```

**Check-out**
```bash
curl -X POST http://localhost:8000/api/attendance/check-out \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"employee_id": 1}'
```

**Get employee attendance**
```bash
curl http://localhost:8000/api/attendance/employees/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Leaves

**Apply leave**
```bash
curl -X POST http://localhost:8000/api/leaves/apply \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "employee_id": 1,
    "leave_type_id": 1,
    "start_date": "2024-01-20",
    "end_date": "2024-01-25",
    "reason": "Personal reasons"
  }'
```

**Get pending leaves**
```bash
curl http://localhost:8000/api/leaves/pending \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Approve leave**
```bash
curl -X POST http://localhost:8000/api/leaves/1/approve \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Payroll

**Generate payroll**
```bash
curl -X POST http://localhost:8000/api/payroll/generate \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "employee_id": 1,
    "month": "2024-01",
    "basic_salary": 50000,
    "allowances": 10000,
    "deductions": 5000
  }'
```

## 🏗️ Project Structure

```
hr-management/
├── app/
│   ├── Controllers/      # HTTP request handlers
│   ├── Models/          # Data models
│   ├── Services/        # Business logic
│   ├── Repositories/    # Data access layer
│   ├── Middleware/      # HTTP middleware
│   ├── Exceptions/      # Custom exceptions
│   ├── Helpers/         # Helper functions
│   └── Core/           # Core framework classes
├── config/             # Configuration files
├── routes/            # Route definitions
├── database/          # Migrations and seeds
├── storage/           # Logs, uploads, exports
├── public/            # Web server root
├── composer.json      # PHP dependencies
├── .env.example       # Environment template
└── ARCHITECTURE.md    # Architecture documentation
```

## 🔒 Security Features

1. **Authentication**
   - JWT-based token authentication
   - Token expiration (7 days default)
   - Secure password hashing (bcrypt)

2. **Authorization**
   - Role-based access control (RBAC)
   - Permission middleware
   - User action logging

3. **Data Protection**
   - SQL injection prevention (PDO prepared statements)
   - Input validation and sanitization
   - Secure error handling (no sensitive info leakage)

4. **API Security**
   - Bearer token validation
   - CORS support
   - Rate limiting ready

## ⚙️ Configuration

### Database Configuration (`config/database.php`)
```php
'mysql' => [
    'host' => getenv('DB_HOST'),
    'port' => getenv('DB_PORT'),
    'database' => getenv('DB_NAME'),
    'username' => getenv('DB_USER'),
    'password' => getenv('DB_PASSWORD'),
]
```

### Application Configuration (`config/app.php`)
```php
[
    'timezone' => 'Asia/Kolkata',
    'jwt' => [
        'expiration' => 7 * 24 * 60 * 60,
    ],
]
```

## 📊 Database Diagram

```
users (1) ──────→ (M) audit_logs
    ↓
    └── (1) roles

employees (1) ──→ (M) attendance
    ↓
    └── (M) leaves ──→ (1) leave_types
    ↓
    └── (M) payroll

departments (1) ──→ (M) employees
```

## 🧪 Testing

### Test Login
```bash
php -r "
require 'vendor/autoload.php';
\$password = 'admin123';
\$hashed = password_hash(\$password, PASSWORD_BCRYPT);
echo \"Password Hash: \$hashed\n\";
echo \"Verification: \" . (password_verify(\$password, \$hashed) ? 'OK' : 'FAILED') . \"\n\";
"
```

## 🚀 Deployment

### Production Checklist

- [ ] Set `APP_ENV=production`
- [ ] Set `APP_DEBUG=false`
- [ ] Configure strong `JWT_SECRET`
- [ ] Setup HTTPS
- [ ] Configure database backups
- [ ] Setup error logging
- [ ] Enable CORS if needed
- [ ] Configure rate limiting
- [ ] Setup monitoring
- [ ] Database optimization

### Deploy to Heroku

```bash
# Create Heroku app
heroku create your-app-name

# Set environment variables
heroku config:set DB_HOST=your-db.com
heroku config:set DB_USER=user
heroku config:set DB_PASSWORD=password
heroku config:set JWT_SECRET=your-secret

# Deploy
git push heroku main
```

## 📝 Development Guidelines

### Creating New Features

1. **Create Service** (`app/Services/`)
   - Add business logic
   - Add validation

2. **Create Repository** (`app/Repositories/`)
   - Add data access methods
   - Add query builders

3. **Create Controller** (`app/Controllers/`)
   - Add HTTP handlers
   - Call services

4. **Add Routes** (`routes/api.php`)
   - Define endpoints
   - Add middleware

### Code Style

- Use PSR-12 code style
- Type hint all function parameters
- Add docblocks to classes and methods
- Keep methods small and focused

## 🐛 Troubleshooting

### Database Connection Error
```
Check .env file credentials
Ensure MySQL service is running
Verify database exists
```

### JWT Token Invalid
```
Ensure JWT_SECRET is set correctly
Check token expiration time
Verify token format (Bearer <token>)
```

### Permission Denied
```
Check user role
Verify middleware stack
Check permission settings
```

## 📞 Support

For issues, questions, or contributions:
1. Check documentation in `ARCHITECTURE.md`
2. Review API documentation
3. Check error logs in `storage/logs/`
4. Open an issue on GitHub

## 📄 License

This project is licensed under the MIT License.

## 👨‍💻 Author

Created with ❤️ for modern PHP development

---

**Last Updated:** January 2024
**Version:** 1.0.0
