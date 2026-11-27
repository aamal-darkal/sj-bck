# Smart Journey

A web platform for planning trips inside Syria: tourism, medical and educational trips. Tourists build their trip plans, explore public places and provider services on an interactive map, and send booking requests to service providers. Providers manage their services and booking integration, and tourism offices publish group trips.

Graduation project, Al-Sham Private University, Faculty of Informatics Engineering, 2026/2027.

## Project structure

| Folder | Description | Stack |
| --- | --- | --- |
| backend/ | REST API, database, booking integration | PHP, Laravel, MySQL |
| frontend/ | Responsive web app, Arabic RTL | React, TypeScript |

## Getting started

### Backend

Requirements: PHP 8.3+, Composer, MySQL.

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# set DB_DATABASE, DB_USERNAME, DB_PASSWORD and FRONTEND_URL in .env
php artisan migrate --seed
php artisan serve
```

The API runs at http://localhost:8000/api. Run the tests with `php artisan test`.

Seeded accounts use the password `password`. The admin account is `admin@smartjourney.test`.

In development, emails (verification and password reset links) are written to `storage/logs/laravel.log`.

## Features

### Authentication

The API uses bearer tokens (Laravel Sanctum). Send `Authorization: Bearer <token>` on protected requests.

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | /api/auth/register | Register a tourist account |
| POST | /api/auth/register/provider | Register a provider account (pending admin review) |
| POST | /api/auth/login | Log in and receive a token |
| POST | /api/auth/logout | Revoke the current token |
| GET | /api/auth/me | Current user, with provider profile and review status |
| POST | /api/auth/email/verification-notification | Resend the email verification link |
| POST | /api/auth/forgot-password | Send a password reset link |
| POST | /api/auth/reset-password | Set a new password with the emailed token |

- Roles: tourist, provider, admin. Blocked accounts cannot log in or use existing tokens.
- Providers can log in while their account is under review, but provider features stay locked until an admin approves the account.
