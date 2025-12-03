# Multi-Tenant Authentication System

A secure, enterprise-grade Laravel application implementing JWT-based authentication with multi-tenant architecture and role-based access control.

## Features

-   🔐 **Secure JWT Authentication** - Native PHP JWT implementation with HMAC-SHA256
-   🏢 **Multi-Tenant Architecture** - Complete tenant isolation with dedicated data spaces
-   👥 **Role-Based Access Control** - Three distinct roles: Admin, Manager, Assistant
-   🔄 **Single Session Management** - Automatic token revocation on new login
-   🛡️ **Enterprise Security** - Rate limiting, secure cookie handling, comprehensive logging
-   📊 **Modern Architecture** - Repository pattern, Service layers, DTOs, Middleware
-   ⚡ **Production Ready** - Comprehensive error handling, logging, and validation

## Architecture

### Role Hierarchy

-   **ADMIN**: Super administrator with system-wide access
-   **MANAGER**: Tenant owner with full tenant management capabilities
-   **ASSISTANT**: Tenant user with limited access within their tenant

### Security Features

-   JWT access tokens (configurable lifetime)
-   HTTP-only refresh token cookies
-   Single session per user (automatic token invalidation)
-   Rate limiting on authentication endpoints
-   Comprehensive audit logging
-   Secure password hashing with Laravel's bcrypt

## Installation

### Prerequisites

-   PHP 8.2+
-   Composer
-   PostgreSQL
-   Laravel 12.0

### Setup

1. **Clone the repository**

```bash
git clone <repository-url>
cd backend-server
```

2. **Install dependencies**

```bash
composer install
```

3. **Environment configuration**

```bash
cp .env.example .env
php artisan key:generate
```

4. **Configure database** (update `.env`)

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

5. **JWT Configuration** (update `.env`)

```env
JWT_SECRET=your-secure-256-bit-secret-key
JWT_ACCESS_TOKEN_LIFETIME=3600
JWT_REFRESH_TOKEN_LIFETIME=2592000
JWT_ALGORITHM=HS256
```

6. **Run migrations**

```bash
php artisan migrate
```

7. **Seed database** (optional)

```bash
php artisan db:seed
```

## API Documentation

### Base URL

```
{base_url}/api/auth
```

### Authentication Endpoints

#### Register Manager

```http
POST /register
Content-Type: application/json

{
  "first_name": "John",
  "last_name": "Doe",
  "username": "johndoe",
  "email": "john@company.com",
  "password": "SecurePassword123!",
  "password_confirmation": "SecurePassword123!",
  "company_name": "Tech Solutions Inc",
  "phone": "+1234567890",
  "language": "en",
  "currency": "USD"
}
```

#### Login

```http
POST /login
Content-Type: application/json

{
  "email": "john@company.com",
  "password": "SecurePassword123!"
}
```

#### Refresh Token

```http
POST /refresh
# No body required - uses HTTP-only cookie
```

#### Get User Info

```http
GET /me
Authorization: Bearer {access_token}
```

#### Logout

```http
POST /logout
Authorization: Bearer {access_token}
```

### Response Formats

#### Success Response

```json
{
  "success": true,
  "data": {
    "user": { ... },
    "tenant": { ... },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "expires_in": 3600,
    "message": "Operation successful"
  }
}
```

#### Error Response

```json
{
    "success": false,
    "error": {
        "message": "Validation failed",
        "code": "VALIDATION_ERROR",
        "details": {
            "email": ["The email field is required."]
        }
    }
}
```

## Configuration

### JWT Settings

Configure JWT settings in `config/auth.php`:

```php
'jwt' => [
    'secret' => env('JWT_SECRET'),
    'access_token_lifetime' => env('JWT_ACCESS_TOKEN_LIFETIME', 3600),
    'refresh_token_lifetime' => env('JWT_REFRESH_TOKEN_LIFETIME', 2592000),
    'algorithm' => env('JWT_ALGORITHM', 'HS256'),
],
```

### Rate Limiting

Authentication endpoints are protected with rate limiting:

-   Login: 5 attempts per minute
-   Register: 3 attempts per minute
-   Refresh: 10 attempts per minute

## Database Schema

### Core Tables

**users**

-   Multi-tenant user management
-   Role-based access control
-   Secure password storage

**tenants**

-   Tenant isolation and management
-   Status tracking and metadata

**subscriptions**

-   Tenant subscription management
-   Plan and billing integration

**refresh_tokens**

-   Secure token management
-   Single session enforcement

**user_settings**

-   User preferences and localization
-   Language and currency settings

## Architecture Patterns

### Repository Pattern

Data access abstraction with dedicated repositories:

-   `UserRepository`
-   `TenantRepository`
-   `RefreshTokenRepository`

### Service Layer

Business logic separation:

-   `AuthService` - Authentication orchestration
-   `UserService` - User management operations
-   `JwtService` - Token generation and validation

### DTO Pattern

Request validation and data transformation:

-   `LoginDto` - Login request validation
-   `RegisterManagerDto` - Manager registration with tenant creation

### Middleware Security

-   `JwtMiddleware` - Token validation and user context
-   Rate limiting middleware for API protection

## Security Considerations

### Token Management

-   Access tokens: Short-lived (1 hour default)
-   Refresh tokens: Longer-lived (30 days default)
-   Single session: New login invalidates previous tokens
-   Secure storage: Refresh tokens in HTTP-only cookies

### Data Protection

-   Password hashing with bcrypt
-   SQL injection prevention with Eloquent ORM
-   CSRF protection for web routes
-   Input validation and sanitization

### Audit Logging

Comprehensive logging of authentication events:

-   Login attempts (successful/failed)
-   Token generation and refresh
-   User registration and management
-   Security-relevant operations

## Development

### Running Tests

```bash
# Run all tests
./vendor/bin/pest

# Run specific test suite
./vendor/bin/pest tests/Feature/Auth

# Run with coverage
./vendor/bin/pest --coverage
```

### Code Quality

```bash
# Format code
./vendor/bin/pint

# Static analysis
./vendor/bin/phpstan analyse
```

### Database Operations

```bash
# Create migration
php artisan make:migration create_example_table

# Run migrations
php artisan migrate

# Rollback migrations
php artisan migrate:rollback

# Refresh database with seeding
php artisan migrate:refresh --seed
```

## Deployment

### Environment Variables

Essential production configuration:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

# Strong JWT secret (256-bit)
JWT_SECRET=your-production-jwt-secret

# Database configuration
DB_CONNECTION=pgsql
DB_HOST=your-db-host
DB_DATABASE=your-db-name

# Cache and session
CACHE_STORE=redis
SESSION_DRIVER=redis

# Queue configuration
QUEUE_CONNECTION=database
```

### Production Checklist

-   [ ] Set strong `JWT_SECRET` (256-bit)
-   [ ] Configure proper database credentials
-   [ ] Enable HTTPS and secure cookies
-   [ ] Set up proper logging and monitoring
-   [ ] Configure cache and session storage
-   [ ] Set up queue processing
-   [ ] Enable rate limiting
-   [ ] Configure backup strategy

## Contributing

### Code Standards

-   Follow PSR-12 coding standards
-   Use Laravel naming conventions
-   Write comprehensive tests for new features
-   Document public methods and classes

### Git Workflow

1. Create feature branch from `main`
2. Make changes with descriptive commits
3. Ensure tests pass and code quality checks
4. Submit pull request with detailed description

## License

MIT License - see LICENSE file for details.

## Support

For technical questions and issues:

1. Check existing documentation
2. Search through issues
3. Create detailed issue report with:
    - Environment details
    - Steps to reproduce
    - Expected vs actual behavior
    - Relevant logs or error messages

---

**Built with Laravel 12.0 & PHP 8.2**
