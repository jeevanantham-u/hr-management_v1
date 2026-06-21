# HR Management System - Complete Architecture Guide

## 📋 Table of Contents
1. [System Overview](#system-overview)
2. [Architecture Layers](#architecture-layers)
3. [Request Flow](#request-flow)
4. [Core Components](#core-components)
5. [Database Schema](#database-schema)
6. [API Endpoints](#api-endpoints)
7. [Installation & Setup](#installation--setup)
8. [Deployment Guide](#deployment-guide)

---

## System Overview

**HR Management System** is a production-ready PHP application for managing 500+ employees. Built with modern PHP 8.3+ practices, it follows MVC architecture with clear separation of concerns through Service and Repository patterns.

### Key Features
- 🔐 JWT-based Authentication
- 👥 Role-Based Access Control (RBAC)
- 📊 Employee Management
- 📅 Attendance Tracking
- 🏖️ Leave Management
- 💰 Payroll Processing
- 📝 Audit Logging
- 🔍 Exception Handling
- 📈 Scalable Architecture

---

## Architecture Layers

### 1. **Presentation Layer (Controllers)**
Handles HTTP requests and responses. Controllers are slim and delegate business logic to services.

```
Controller Layer
    ↓ (receives request)
Router → AuthMiddleware → Controller → Service
    ↑ (sends response)
```

### 2. **Business Logic Layer (Services)**
Contains all business rules, validations, and workflows. Services are independent of HTTP concerns.

```
EmployeeService
├── Validation Logic
├── Business Rules
├── Service Layer Operations
└── Error Handling
```

### 3. **Data Access Layer (Repositories)**
Abstracts database operations. Repositories provide a clean interface for data operations.

```
EmployeeRepository
├── Database Queries
├── Data Retrieval
├── Create/Update/Delete
└── Query Building
```

### 4. **Database Layer**
MySQL database with normalized schema and proper indexing for performance.

---

## Request Flow

### Typical Request Lifecycle:

```
1. Browser/Client Request
   ↓
2. public/index.php (Entry Point)
   ↓
3. Router
   ├── Match Route Pattern
   ├── Extract Parameters
   └── Load Middleware Stack
   ↓
4. Middleware Pipeline
   ├── AuthMiddleware (Verify JWT Token)
   ├── RoleMiddleware (Check Permissions)
   └── Custom Middleware (if any)
   ↓
5. Controller
   ├── Extract Request Data
   ├── Call Service Method
   └── Format Response
   ↓
6. Service
   ├── Validate Input
   ├── Execute Business Logic
   ├── Call Repository
   └── Handle Errors
   ↓
7. Repository
   ├── Build Query
   ├── Execute Database Query
   └── Return Data
   ↓
8. Database
   └── Execute Query & Return Results
   ↓
9. Response Back Through Stack
   ↓
10. JSON Response to Client
```

### Code Example:

```
Request: POST /api/employees
    ↓
Router matches route
    ↓
AuthMiddleware validates token
    ↓
EmployeeController::store() called
    ↓
EmployeeService::createEmployee() called
    ↓
EmployeeValidator validates data
    ↓
EmployeeRepository::create() called
    ↓
Database::insert() executes SQL
    ↓
Employee object returned through stack
    ↓
JSON response sent to client
```

---

## Core Components

### Router (`app/Core/Router.php`)
- Maps HTTP methods and paths to controller methods
- Handles route parameters (e.g., `/employees/{id}`)
- Manages middleware execution
- Supports RESTful routing patterns

**Example:**
```php
$router->post('/api/employees', [EmployeeController::class, 'store'])
    ->middleware(AuthMiddleware::class);
```

### Request (`app/Core/Request.php`)
- Handles HTTP request parsing
- Extracts query parameters, body data, headers
- Supports JSON and form-data
- JWT token extraction

**Usage:**
```php
$email = $request->body('email');
$token = $request->bearerToken();
$allInput = $request->input();
```

### Database (`app/Core/Database.php`)
- PDO-based database abstraction
- Connection pooling (singleton pattern)
- Prepared statements (prevent SQL injection)
- Transaction support
- Query logging

**Methods:**
```php
Database::select($sql, $bindings);
Database::selectOne($sql, $bindings);
Database::insert($sql, $bindings);
Database::update($sql, $bindings);
Database::delete($sql, $bindings);
```

### Model (`app/Core/Model.php`)
- Base class for all data models
- Active Record pattern
- ORM-like functionality
- Query builder support
- Attribute manipulation

**Usage:**
```php
$employee = Employee::find(1);
$employees = Employee::where('department_id', 1)->get();
$count = Employee::where('status', 'Active')->count();
```

### Validator (`app/Core/Validator.php`)
- Rule-based validation
- Multiple validation rules
- Custom error messages
- Integration with services

**Rules:**
```php
'email' => 'required|email|unique:users.email',
'password' => 'required|min:8',
'date' => 'required|date'
```

---

## Database Schema

### Key Tables

#### Users Table
```sql
users
├── id (PK)
├── username (UNIQUE)
├── email (UNIQUE)
├── password (hashed)
├── role_id (FK → roles.id)
├── is_active
└── timestamps
```

#### Employees Table
```sql
employees
├── id (PK)
├── employee_code (UNIQUE)
├── first_name
├── last_name
├── email (UNIQUE)
├── phone
├── dob
├── gender
├── joining_date
├── department_id (FK → departments.id)
├── designation
├── manager_id (FK → employees.id - self-referencing)
├── salary
├── address
├── status (Active/Inactive/Suspended)
└── timestamps
```

#### Attendance Table
```sql
attendance
├── id (PK)
├── employee_id (FK → employees.id)
├── check_in (DATETIME)
├── check_out (DATETIME)
├── total_hours
├── attendance_date (with UNIQUE constraint on employee_id, attendance_date)
└── timestamps
```

#### Leave Table
```sql
leaves
├── id (PK)
├── employee_id (FK → employees.id)
├── leave_type_id (FK → leave_types.id)
├── start_date
├── end_date
├── reason
├── status (Pending/Approved/Rejected)
├── approved_by (FK → users.id)
└── timestamps
```

#### Payroll Table
```sql
payroll
├── id (PK)
├── employee_id (FK → employees.id)
├── month
├── basic_salary
├── allowances
├── deductions
├── net_salary
├── status (Draft/Generated/Processed)
└── timestamps
```

### Relationships
```
Users (1) → (M) Leaves (approved_by)
Users (1) → (M) AuditLogs
Employees (1) → (M) Attendance
Employees (1) → (M) Leaves
Employees (1) → (M) Payroll
Employees (M) → (1) Departments
Employees (1) → (M) Employees (manager_id - self-referencing)
Departments (1) → (M) Employees
Leaves (M) → (1) LeaveTypes
```

---

## API Endpoints

### Authentication

**Login**
```
POST /api/auth/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password123"
}

Response: 200 OK
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {...},
    "token": "eyJhbGc..."
  }
}
```

### Employees

**List Employees**
```
GET /api/employees?page=1&per_page=15
Authorization: Bearer TOKEN

Response: 200 OK
{
  "success": true,
  "data": [...],
  "pagination": {
    "total": 150,
    "page": 1,
    "per_page": 15,
    "last_page": 10
  }
}
```

**Create Employee**
```
POST /api/employees
Authorization: Bearer TOKEN
Content-Type: application/json

{
  "first_name": "John",
  "last_name": "Doe",
  "email": "john@example.com",
  "phone": "9876543210",
  "dob": "1990-01-01",
  "gender": "Male",
  "joining_date": "2024-01-15",
  "department_id": 1,
  "designation": "Developer",
  "manager_id": 1,
  "salary": 50000,
  "address": "123 Main St"
}

Response: 201 Created
```

**Update Employee**
```
PUT /api/employees/{id}
Authorization: Bearer TOKEN
Content-Type: application/json

{
  "designation": "Senior Developer",
  "salary": 60000
}

Response: 200 OK
```

**Delete Employee**
```
DELETE /api/employees/{id}
Authorization: Bearer TOKEN

Response: 200 OK
```

### Attendance

**Check In**
```
POST /api/attendance/check-in
Authorization: Bearer TOKEN

{
  "employee_id": 1
}

Response: 201 Created
```

**Check Out**
```
POST /api/attendance/check-out
Authorization: Bearer TOKEN

{
  "employee_id": 1
}

Response: 200 OK
```

### Leaves

**Apply Leave**
```
POST /api/leaves/apply
Authorization: Bearer TOKEN

{
  "employee_id": 1,
  "leave_type_id": 1,
  "start_date": "2024-01-20",
  "end_date": "2024-01-25",
  "reason": "Personal reasons"
}

Response: 201 Created
```

**Approve Leave**
```
POST /api/leaves/{leave_id}/approve
Authorization: Bearer TOKEN

Response: 200 OK
```

### Payroll

**Generate Payroll**
```
POST /api/payroll/generate
Authorization: Bearer TOKEN

{
  "employee_id": 1,
  "month": "2024-01",
  "basic_salary": 50000,
  "allowances": 10000,
  "deductions": 5000
}

Response: 201 Created
```

---

## Installation & Setup

### Prerequisites
- PHP 8.3+
- MySQL 8.0+
- Composer
- Git

### Step 1: Clone Repository
```bash
git clone <repository-url>
cd hr-management
composer install
```

### Step 2: Environment Setup
```bash
cp .env.example .env
```

Edit `.env` with your database credentials:
```env
DB_HOST=localhost
DB_NAME=hr_management
DB_USER=root
DB_PASSWORD=your_password
JWT_SECRET=your-secret-key
```

### Step 3: Database Setup
```bash
# Login to MySQL
mysql -u root -p

# Create database
CREATE DATABASE hr_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Import schema
mysql -u root -p hr_management < database/migrations/001_create_schema.sql

# Create admin user
INSERT INTO users (username, email, password, role_id, is_active) 
VALUES ('admin', 'admin@example.com', password_hash('admin123', PASSWORD_BCRYPT), 1, 1);
```

### Step 4: Start Development Server
```bash
php -S localhost:8000 -t public
```

Visit: `http://localhost:8000/api/health`

---

## Deployment Guide

### Production Checklist

1. **Environment Configuration**
   - Set `APP_ENV=production`
   - Set `APP_DEBUG=false`
   - Use strong `JWT_SECRET`
   - Configure proper error logging

2. **Database**
   - Use managed database service
   - Enable SSL for connections
   - Regular backups
   - Optimize indexes

3. **Security**
   - HTTPS only
   - Enable CORS properly
   - Rate limiting
   - Input validation
   - SQL injection prevention (already handled by PDO)

4. **Performance**
   - Enable caching
   - Database query optimization
   - Load balancing
   - CDN for static assets

5. **Monitoring**
   - Error logging
   - Performance monitoring
   - Database monitoring
   - Security monitoring

### Docker Deployment (Optional)

```dockerfile
FROM php:8.3-fpm

RUN apt-get update && apt-get install -y \
    libpq-dev \
    mysql-client

RUN docker-php-ext-install pdo pdo_mysql

WORKDIR /app

COPY . .

RUN curl -sS https://getcomposer.org/installer | php \
    && php composer.phar install

EXPOSE 9000

CMD ["php-fpm"]
```

---

## Flow Diagrams

### Authentication Flow

```
┌─────────────┐
│   Login     │
│ Request     │
└──────┬──────┘
       │
       ▼
┌─────────────────────────┐
│ AuthController::login   │
└──────┬──────────────────┘
       │
       ▼
┌──────────────────────────┐
│ AuthService::login       │
│ - Verify Email           │
│ - Check Password         │
│ - Generate JWT Token     │
└──────┬───────────────────┘
       │
       ▼
┌──────────────────────────┐
│ Return Token + User Data │
└──────────────────────────┘
```

### Employee Creation Flow

```
┌─────────────────────────┐
│ POST /api/employees     │
│ with JWT Token          │
└──────┬──────────────────┘
       │
       ▼
┌──────────────────────────┐
│ Router                   │
│ Match Route              │
└──────┬───────────────────┘
       │
       ▼
┌──────────────────────────┐
│ AuthMiddleware           │
│ Validate Token           │
└──────┬───────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│ EmployeeController::store        │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│ EmployeeService::createEmployee  │
│ - Validate Employee Data         │
│ - Generate Employee Code         │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│ EmployeeRepository::create       │
│ - Prepare Data                   │
│ - Execute Insert Query           │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│ Database::insert                 │
│ - PDO Prepared Statement         │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│ MySQL Database                   │
│ - Insert Row                     │
│ - Return Last Insert ID          │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│ Return JSON Response             │
│ 201 Created                      │
└──────────────────────────────────┘
```

### Leave Approval Flow

```
┌──────────────────────────────────┐
│ Employee Applies for Leave       │
│ POST /api/leaves/apply           │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│ LeaveService::applyLeave         │
│ - Validate Dates                 │
│ - Store with "Pending" Status    │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│ Manager Views Pending Leaves     │
│ GET /api/leaves/pending          │
└──────┬───────────────────────────┘
       │
       ├─── Approve ────────────────┐
       │                            │
       ▼                            ▼
┌──────────────────┐        ┌──────────────────┐
│ POST /leaves/... │        │ POST /leaves/... │
│     /approve     │        │     /reject      │
└──────┬───────────┘        └──────┬───────────┘
       │                           │
       ▼                           ▼
┌──────────────────┐        ┌──────────────────┐
│ Status: Approved │        │ Status: Rejected │
│ approved_by: ID  │        │                  │
└──────────────────┘        └──────────────────┘
```

---

## Best Practices Implemented

✅ **Security**
- Password hashing with bcrypt
- JWT for stateless authentication
- SQL injection prevention via PDO
- Input validation

✅ **Code Quality**
- PSR-4 autoloading
- MVC architecture
- Service layer for business logic
- Repository pattern for data access
- Exception handling

✅ **Performance**
- Database indexing
- Query optimization
- Connection pooling
- Efficient pagination

✅ **Scalability**
- Modular architecture
- Easy to add new features
- Database-agnostic repositories
- Middleware pipeline for cross-cutting concerns

✅ **Maintainability**
- Clear separation of concerns
- Reusable components
- Comprehensive error messages
- Logging system

---

## Support & Documentation

For more information, refer to:
- API Documentation: `docs/API.md`
- Database Schema: `database/migrations/`
- Configuration Guide: `docs/CONFIG.md`

