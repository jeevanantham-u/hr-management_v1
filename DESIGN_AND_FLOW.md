# HR Management System - Design & Flow Guide

## 📌 Overview

This document explains how the HR Management System is designed and how data flows through the application.

---

## System Design Principles

### 1. Separation of Concerns
Each layer has a specific responsibility:

```
Presentation Layer (Controllers)
        ↓
    (HTTP)
        ↓
Business Logic Layer (Services)
        ↓
    (Domain)
        ↓
Data Access Layer (Repositories)
        ↓
    (SQL)
        ↓
Database Layer
```

**Benefits:**
- Easy to test each layer independently
- Changes to one layer don't affect others
- Clear responsibility chain
- Easier debugging

### 2. Service-Oriented Architecture

Services encapsulate business logic away from HTTP concerns.

**Example: Employee Service**
```php
class EmployeeService {
    public function createEmployee(array $data): Employee {
        // Validate data
        // Generate employee code
        // Call repository
        // Return employee
    }
}
```

This service can be used by:
- REST API controllers
- CLI commands
- Scheduled jobs
- WebSocket handlers

### 3. Repository Pattern

Repositories abstract database operations.

```php
// In Service:
$employee = $this->repository->find($id);

// In Repository:
public function find(int $id): ?Employee {
    return Employee::find($id);
}

// This allows:
// - Easy switching between databases
// - Testing with mock repositories
// - Reusable query logic
```

---

## Request Flow - Detailed Walkthrough

### Example: Create an Employee

#### 1. **HTTP Request Arrives**
```
POST /api/employees HTTP/1.1
Authorization: Bearer eyJhbGc...
Content-Type: application/json

{
  "first_name": "John",
  "last_name": "Doe",
  "email": "john@example.com"
}
```

#### 2. **Entry Point (public/index.php)**
```php
// Step 1: Load environment
$_ENV = load_env_file();

// Step 2: Establish database connection
Database::connect($dbConfig);

// Step 3: Create request object
$request = new Request();

// Step 4: Create router
$router = new Router($request);

// Step 5: Load routes
require 'routes/api.php';

// Step 6: Dispatch
$router->dispatch();
```

#### 3. **Router Matching**
```php
// Router receives: POST /api/employees

// Routes:
$router->post('/api/employees', [EmployeeController::class, 'store'])
    ->middleware(AuthMiddleware::class);

// Router finds matching route
// Extracts parameters (if any)
// Loads middleware stack
```

#### 4. **Middleware Pipeline - AuthMiddleware**
```php
class AuthMiddleware {
    public function handle(Request $request) {
        // 1. Extract token from Authorization header
        $token = $request->bearerToken(); // "eyJhbGc..."
        
        // 2. Validate token (decode JWT)
        $payload = $this->validateToken($token);
        // Returns: ['id' => 1, 'email' => 'admin@example.com', 'role' => 1]
        
        // 3. Store user in global scope
        $_SERVER['AUTH_USER'] = $payload;
        
        // 4. Return null to pass to next middleware
        return null;
    }
}
```

#### 5. **Controller Receives Request**
```php
class EmployeeController {
    public function store(Request $request) {
        // 1. Extract data from request
        $data = [
            'first_name' => $request->body('first_name'),
            'last_name' => $request->body('last_name'),
            'email' => $request->body('email'),
            // ... more fields
        ];
        
        // 2. Call service
        $employee = $this->employeeService->createEmployee($data);
        
        // 3. Return response
        $this->success($employee->toArray(), 'Employee created', 201);
    }
}
```

#### 6. **Service Processes Business Logic**
```php
class EmployeeService {
    public function createEmployee(array $data): Employee {
        // Step 1: Validate data
        $this->validateEmployeeData($data);
        // Throws ValidationException if invalid
        
        // Step 2: Generate employee code
        if (empty($data['employee_code'])) {
            $data['employee_code'] = $this->generateEmployeeCode();
            // Result: "EMP-2024-0001"
        }
        
        // Step 3: Call repository
        return $this->repository->create($data);
    }
    
    private function generateEmployeeCode(): string {
        $year = date('Y');
        $randomNumber = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        return "EMP-$year-$randomNumber";
    }
}
```

#### 7. **Repository Accesses Data**
```php
class EmployeeRepository {
    public function create(array $data): Employee {
        // Step 1: Create model instance
        $employee = new Employee($data);
        
        // Step 2: Save to database
        $employee->save();
        // Internally calls: Database::insert(...)
        
        // Step 3: Return saved employee
        return $employee;
    }
}
```

#### 8. **Model Persists to Database**
```php
class Employee extends Model {
    public function save(): bool {
        if (isset($this->attributes['id'])) {
            return $this->update();
        }
        return $this->insert();
    }
    
    public function insert(): bool {
        $fillable = array_intersect_key(
            $this->attributes,
            array_flip($this->fillable)
        );
        
        $fillable['created_at'] = date('Y-m-d H:i:s');
        
        $columns = implode(', ', array_keys($fillable));
        $placeholders = implode(', ', array_fill(0, count($fillable), '?'));
        
        $sql = "INSERT INTO employees ($columns) VALUES ($placeholders)";
        
        $id = Database::insert($sql, array_values($fillable));
        
        $this->attributes['id'] = $id;
        return true;
    }
}
```

#### 9. **Database Executes Query**
```php
class Database {
    public static function insert(string $sql, array $bindings = []): int {
        // $sql: "INSERT INTO employees (first_name, last_name, ...) VALUES (?, ?, ...)"
        // $bindings: ['John', 'Doe', ...]
        
        $connection = self::getInstance(); // PDO instance
        $statement = $connection->prepare($sql); // Prepare statement
        $statement->execute($bindings);         // Bind & execute
        
        return (int) $connection->lastInsertId(); // Return new ID
    }
}
```

#### 10. **Response Flows Back Up**
```
Database returns: 1 (new employee ID)
        ↓
Employee object returned from Repository
        ↓
Employee passed to Controller
        ↓
Controller converts to array: $employee->toArray()
        ↓
JSON response sent:
{
  "success": true,
  "message": "Employee created",
  "data": {
    "id": 1,
    "employee_code": "EMP-2024-0001",
    "first_name": "John",
    "last_name": "Doe",
    "email": "john@example.com",
    ...
  }
}
```

---

## Data Flow Diagrams

### Complete Employee Creation Flow

```
┌─────────────────────────┐
│  HTTP Request           │
│  POST /api/employees    │
│  with JSON body         │
└────────────┬────────────┘
             │
             ▼
    ┌─────────────────┐
    │ public/index.php│
    │ - Load env      │
    │ - Connect DB    │
    │ - Create Router │
    └────────┬────────┘
             │
             ▼
    ┌─────────────────┐
    │ Router          │
    │ - Match route   │
    │ - Get parameters│
    └────────┬────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ AuthMiddleware                  │
    │ - Extract JWT token             │
    │ - Validate signature            │
    │ - Check expiration              │
    │ - Store user in $_SERVER        │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ EmployeeController::store       │
    │ - Extract request data          │
    │ - Call EmployeeService          │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ EmployeeService::createEmployee │
    │ - Validate data                 │
    │ - Generate employee code        │
    │ - Call Repository::create       │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ EmployeeRepository::create      │
    │ - Create Employee model         │
    │ - Call model->save()            │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ Employee::insert                │
    │ - Build INSERT SQL              │
    │ - Call Database::insert         │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ Database::insert                │
    │ - Prepare statement             │
    │ - Execute with bindings         │
    │ - Return last insert ID         │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ MySQL Database                  │
    │ INSERT INTO employees ...       │
    │ Returns: id = 1                 │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ ID flows back through stack     │
    │ Employee object populated with  │
    │ all attributes including ID     │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ Controller returns success      │
    │ response with employee data     │
    └────────┬────────────────────────┘
             │
             ▼
    ┌─────────────────────────────────┐
    │ HTTP Response (201 Created)     │
    │ {                               │
    │   "success": true,              │
    │   "message": "...",             │
    │   "data": {...employee...}      │
    │ }                               │
    └─────────────────────────────────┘
```

### Authentication Flow

```
┌──────────────────────────┐
│ User Login Request       │
│ POST /api/auth/login     │
│ {email, password}        │
└────────────┬─────────────┘
             │
             ▼
    ┌────────────────────────┐
    │ AuthController::login  │
    └────────────┬───────────┘
             │
             ▼
    ┌──────────────────────────────┐
    │ AuthService::login           │
    │ 1. Find user by email        │
    │    (UserRepository)          │
    │ 2. Verify password           │
    │    password_verify()         │
    │ 3. Generate JWT token        │
    │    HS256 signed              │
    └────────────┬─────────────────┘
             │
             ▼
    ┌──────────────────────────────┐
    │ JWT Token Created            │
    │ Header: {alg: HS256}         │
    │ Payload:                     │
    │   - id: 1                    │
    │   - email: user@example.com  │
    │   - role: 1                  │
    │   - iat: timestamp           │
    │   - exp: timestamp + 7 days  │
    │ Signature: HMAC-SHA256       │
    └────────────┬─────────────────┘
             │
             ▼
    ┌──────────────────────────────┐
    │ Return Response:             │
    │ {                            │
    │   "token": "eyJhbGc...",     │
    │   "user": {...}              │
    │ }                            │
    └──────────────────────────────┘
             │
             ▼
    ┌──────────────────────────────┐
    │ Client stores token          │
    │ Uses in subsequent requests: │
    │ Authorization: Bearer token  │
    └──────────────────────────────┘
```

---

## Database Flow

### Insert Operation

```
Service calls: $repo->create($data)
        ↓
Repository creates Model: $model = new Employee($data)
        ↓
Model fills attributes: $model->attributes = $data
        ↓
Repository calls: $model->save()
        ↓
Model calls: $this->insert()
        ↓
Build SQL:
  INSERT INTO employees 
  (first_name, last_name, email, ...) 
  VALUES (?, ?, ?, ...)
        ↓
Call: Database::insert($sql, $values)
        ↓
PDO prepares statement
        ↓
PDO executes with bindings (prevents SQL injection)
        ↓
MySQL executes INSERT
        ↓
MySQL returns last_insert_id
        ↓
PDO returns ID to PHP
        ↓
Repository gets ID
        ↓
Model attributes updated with ID
        ↓
Return Employee object to Service
        ↓
Service returns to Controller
        ↓
Controller converts to JSON and responds
```

### Update Operation

```
Service calls: $repo->update($id, $data)
        ↓
Repository finds existing model
        ↓
Repository updates attributes: foreach ($data as $k => $v)
        ↓
Repository calls: $model->save()
        ↓
Model checks: isset($this->attributes['id'])
        ↓
Model calls: $this->update() (not insert)
        ↓
Build SQL:
  UPDATE employees 
  SET first_name=?, last_name=?, ...
  WHERE id = ?
        ↓
Call: Database::update($sql, $values)
        ↓
PDO executes
        ↓
MySQL updates rows
        ↓
MySQL returns affected_rows
        ↓
Repository returns affected_rows > 0
        ↓
Service returns boolean to Controller
```

---

## Error Handling Flow

### Validation Error

```
Controller receives request data
        ↓
Service validates: validateEmployeeData($data)
        ↓
Validator checks each field
        ↓
Validator finds: email already exists
        ↓
Validator throws: ValidationException with errors
        ↓
Controller catches ValidationException
        ↓
Controller calls: $this->error('Validation failed', $errors, 422)
        ↓
Response (422 Unprocessable Entity):
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": "Email already exists"
  }
}
```

### Database Error

```
Database query fails
        ↓
PDO throws PDOException
        ↓
Exception bubbles up through Service
        ↓
Exception bubbles up through Controller
        ↓
Global exception handler catches it
        ↓
Logs error: logger($message, 'error')
        ↓
Returns response (500):
{
  "success": false,
  "message": "An error occurred" // or actual message if debug=true
}
```

### Authentication Error

```
Request arrives without token
        ↓
AuthMiddleware checks: $token = $request->bearerToken()
        ↓
Token is null
        ↓
Middleware returns 401 response:
{
  "success": false,
  "message": "No token provided"
}
        ↓
Request never reaches Controller
```

---

## Key Design Decisions

### 1. Why Service Layer?
**Before (Tight Coupling):**
```php
class EmployeeController {
    public function store() {
        // Business logic mixed with HTTP concerns
        $email = $request->body('email');
        if (User::where('email', $email)->count() > 0) {
            // error
        }
        // validate, process, save...
    }
}
```

**After (Clean Separation):**
```php
class EmployeeController {
    public function store() {
        $employee = $this->service->createEmployee($data);
        return response($employee);
    }
}
```

**Benefits:**
- Service can be reused everywhere
- Easy to test Service independently
- Business logic stays clean
- HTTP concerns in Controller only

### 2. Why Repository Pattern?
**Problem:** Business logic depends on database implementation

**Solution:** Repository abstracts data access
```php
// Service doesn't care if it's MySQL, PostgreSQL, or Redis
$employee = $this->repository->find($id);
```

### 3. Why Middleware?
**Problem:** Cross-cutting concerns (auth, logging, rate limiting)

**Solution:** Middleware handles before/after request
```php
Request → Auth Middleware → Logging Middleware → Controller
    ↓                  ↓                ↓
Check token      Log request    Handle request
```

### 4. Why Models?
**Active Record Pattern:**
```php
$emp = Employee::find(1);      // Auto-loads from DB
$emp->salary = 60000;          // Modify attribute
$emp->save();                  // Auto-saves to DB
$emp->delete();                // Auto-deletes from DB
```

---

## Performance Considerations

### Database Indexes
```sql
CREATE INDEX idx_employees_email ON employees(email);
CREATE INDEX idx_attendance_date ON attendance(attendance_date);
CREATE INDEX idx_leaves_status ON leaves(status);
```

These speed up queries like:
- Finding employee by email
- Getting attendance for a date
- Fetching pending leaves

### Query Optimization
```php
// ❌ N+1 Problem
$employees = Employee::all();
foreach ($employees as $emp) {
    echo $emp->department()->name; // Query for each employee!
}

// ✅ Better (with eager loading if implemented)
$employees = Employee::with('department')->all();
foreach ($employees as $emp) {
    echo $emp->department->name; // Already loaded
}
```

### Pagination
```php
GET /api/employees?page=1&per_page=15

// Only loads 15 records instead of all
$employees = Employee::limit(15)->offset(0)->get();
```

---

## Security Implementation

### SQL Injection Prevention
```php
// ❌ Vulnerable
$sql = "SELECT * FROM users WHERE email = '$email'";
// If $email = "' OR '1'='1"

// ✅ Safe (Prepared Statements)
$sql = "SELECT * FROM users WHERE email = ?";
Database::select($sql, [$email]); // PDO binds safely
```

### Password Security
```php
// Hashing
$hashed = password_hash($password, PASSWORD_BCRYPT);

// Verification
password_verify($userInput, $hashed);
```

### JWT Token Verification
```php
// Decode and verify signature
$expectedSig = hash_hmac('sha256', "$header.$payload", SECRET, true);
if ($signature !== $expectedSig) {
    throw new UnauthorizedException('Invalid token');
}

// Check expiration
if ($payload['exp'] < time()) {
    throw new UnauthorizedException('Token expired');
}
```

---

## Summary

The HR Management System is designed with:

✅ **Clear Architecture:** Controllers → Services → Repositories → Models → Database

✅ **Separation of Concerns:** Each layer has one responsibility

✅ **Security:** SQL injection prevention, password hashing, JWT auth

✅ **Scalability:** Can handle 500+ employees

✅ **Maintainability:** Well-organized, easy to extend

✅ **Performance:** Database indexing, query optimization

✅ **Reliability:** Exception handling, transaction support

✅ **Testability:** Each layer can be tested independently

