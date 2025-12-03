# Contributing to Multi-Tenant Authentication System

Thank you for your interest in contributing to this project! This document provides guidelines and information for contributors.

## Getting Started

### Prerequisites

-   PHP 8.2 or higher
-   Composer
-   PostgreSQL 12+
-   Node.js 18+ (for frontend assets)

### Development Setup

1. **Fork and Clone**

```bash
git clone https://github.com/your-username/multitenant-auth-system.git
cd multitenant-auth-system
```

2. **Install Dependencies**

```bash
composer install
npm install
```

3. **Environment Setup**

```bash
cp .env.example .env
php artisan key:generate
```

4. **Database Setup**

```bash
# Create database
createdb multitenant_auth

# Update .env with your database credentials
DB_DATABASE=multitenant_auth
DB_USERNAME=your_username
DB_PASSWORD=your_password

# Run migrations
php artisan migrate
php artisan db:seed
```

5. **JWT Configuration**

```bash
# Generate a secure 256-bit secret
php -r "echo base64_encode(random_bytes(32));"
```

Add to `.env`:

```env
JWT_SECRET=your-generated-secret
```

## Code Standards

### PHP Standards

-   **PSR-12** coding standard
-   **Type hints** for all parameters and return types
-   **DocBlocks** for all public methods and classes
-   **Strict typing** declaration in all PHP files

### Architecture Patterns

-   **Repository Pattern** for data access
-   **Service Layer** for business logic
-   **DTO Pattern** for request validation
-   **Middleware** for cross-cutting concerns

### Naming Conventions

-   **Classes**: PascalCase (e.g., `UserService`)
-   **Methods**: camelCase (e.g., `createUser`)
-   **Variables**: camelCase (e.g., `$accessToken`)
-   **Constants**: SNAKE_CASE (e.g., `JWT_SECRET`)
-   **Database Tables**: snake_case (e.g., `user_settings`)

## Development Workflow

### Branch Strategy

```bash
# Feature branch
git checkout -b feature/add-two-factor-auth

# Bug fix branch
git checkout -b fix/token-expiration-issue

# Hotfix branch
git checkout -b hotfix/security-vulnerability
```

### Commit Messages

Use conventional commits format:

```
type(scope): description

feat(auth): add two-factor authentication support
fix(jwt): resolve token expiration edge case
docs(readme): update API documentation
test(user): add integration tests for user service
```

### Pull Request Process

1. **Branch** from `main` branch
2. **Implement** feature with tests
3. **Ensure** all tests pass
4. **Update** documentation if needed
5. **Submit** PR with detailed description

## Testing

### Running Tests

```bash
# All tests
./vendor/bin/pest

# Specific test file
./vendor/bin/pest tests/Feature/AuthTest.php

# With coverage
./vendor/bin/pest --coverage --min=80
```

### Test Structure

```php
<?php

use App\Models\User;
use App\Services\UserService;

describe('UserService', function () {
    it('creates a user with valid data', function () {
        $userData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'SecurePassword123!',
        ];

        $user = app(UserService::class)->createUser($userData);

        expect($user)
            ->toBeInstanceOf(User::class)
            ->and($user->email)->toBe('john@example.com');
    });
});
```

### Test Categories

-   **Unit Tests**: Individual class/method testing
-   **Feature Tests**: API endpoint testing
-   **Integration Tests**: Service interaction testing

## Code Quality Tools

### Static Analysis

```bash
# PHPStan analysis
./vendor/bin/phpstan analyse

# Rector automated fixes
./vendor/bin/rector process
```

### Code Formatting

```bash
# Laravel Pint formatting
./vendor/bin/pint

# Check formatting without changes
./vendor/bin/pint --test
```

### Security Scanning

```bash
# Composer audit
composer audit

# PHPStan security rules
./vendor/bin/phpstan analyse --level=8
```

## Documentation

### Code Documentation

-   **PHPDoc** blocks for all public methods
-   **Parameter types** and descriptions
-   **Return type** documentation
-   **Exception** documentation

```php
/**
 * Create a new user with tenant association.
 *
 * @param array<string, mixed> $userData User creation data
 * @param array<string, mixed> $tenantData Tenant creation data
 * @return array{user: User, tenant: Tenant} Created user and tenant
 * @throws ValidationException When validation fails
 * @throws DatabaseException When database operation fails
 */
public function createManagerWithTenant(array $userData, array $tenantData): array
{
    // Implementation
}
```

### API Documentation

-   Update README.md for new endpoints
-   Include request/response examples
-   Document error codes and messages

## Security Guidelines

### Authentication & Authorization

-   Always validate JWT tokens
-   Implement proper role-based access control
-   Use secure password hashing (bcrypt)

### Input Validation

-   Validate all input using DTOs
-   Sanitize output data
-   Use parameterized queries (Eloquent ORM)

### Security Headers

-   Implement CSRF protection
-   Use HTTPS in production
-   Set secure cookie flags

### Sensitive Data

-   Never commit `.env` files
-   Use environment variables for secrets
-   Rotate JWT secrets regularly

## Issue Reporting

### Bug Reports

Include the following information:

-   **Environment** (PHP version, OS, database)
-   **Steps to reproduce** the issue
-   **Expected behavior** vs actual behavior
-   **Error messages** or logs
-   **Code samples** if applicable

### Feature Requests

-   **Use case** description
-   **Proposed solution** or approach
-   **Alternative solutions** considered
-   **Breaking changes** assessment

## Review Process

### Code Review Checklist

-   [ ] **Functionality**: Does the code work as intended?
-   [ ] **Tests**: Are there adequate test cases?
-   [ ] **Security**: Are there any security implications?
-   [ ] **Performance**: Are there any performance concerns?
-   [ ] **Documentation**: Is the code properly documented?
-   [ ] **Standards**: Does it follow project conventions?

### Review Guidelines

-   **Be constructive** in feedback
-   **Suggest improvements** rather than just pointing out issues
-   **Ask questions** to understand the approach
-   **Appreciate good work** and clever solutions

## Release Process

### Version Management

-   Follow **semantic versioning** (semver)
-   Tag releases with `git tag v1.2.3`
-   Maintain **CHANGELOG.md** with release notes

### Deployment Checklist

-   [ ] All tests passing
-   [ ] Security audit complete
-   [ ] Documentation updated
-   [ ] Environment variables configured
-   [ ] Database migrations tested
-   [ ] Performance benchmarks validated

## Resources

### Documentation

-   [Laravel Documentation](https://laravel.com/docs)
-   [PHP-FIG PSR Standards](https://www.php-fig.org/psr/)
-   [JWT.io](https://jwt.io/) - JWT debugging

### Tools

-   [PHPStan](https://phpstan.org/) - Static analysis
-   [Pest](https://pestphp.com/) - Testing framework
-   [Laravel Pint](https://github.com/laravel/pint) - Code formatting

## Questions?

-   **General Questions**: Create a discussion in GitHub Discussions
-   **Bug Reports**: Create an issue with the bug template
-   **Security Issues**: Email security@your-domain.com

Thank you for contributing to making this project better! 🚀
