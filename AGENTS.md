<laravel-boost-guidelines>
# SIPENTAR - Backend REST API

This repository contains a Laravel 13 REST API for hydroponic farming management system.

## Tech Stack

- **Framework**: Laravel 13
- **PHP**: ^8.3
- **Database**: MySQL 8.0+
- **API Auth**: Laravel Sanctum
- **Testing**: Pest PHP
- **API Docs**: l5-swagger (OpenAPI/Swagger)

## Prerequisites

Verify that PHP, Composer, and MySQL are available:

```sh
php -v        # Should be >= 8.3
composer -V   # Composer 2.x
mysql --version  # MySQL 8.0+
```

If PHP/Composer unavailable, install with:

**Windows PowerShell:**
```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

**macOS:**
```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

**Linux:**
```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

For MySQL, download from: https://dev.mysql.com/downloads/mysql/

## Database Setup

### 1. Create Database

```sql
-- MySQL Command Line atau phpMyAdmin
CREATE DATABASE sipentar_core_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Or via command line:
```sh
mysql -u root -p -e "CREATE DATABASE sipentar_core_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 2. Configure Environment

Copy `.env.example` to `.env` and configure:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sipentar_core_web
DB_USERNAME=root
DB_PASSWORD=your_mysql_password
```

**Important Config:**
```env
# Business Constants
HPP_PER_HOLE=1200
CASH_ALLOCATION_MIN=30
CASH_ALLOCATION_MAX=40
CASH_ALLOCATION_DEFAULT=35

# CV Service (for Diagnosis - currently using stub)
CV_SERVICE_URL=http://localhost:5000
```

### 3. Install Dependencies

```sh
composer install
php artisan key:generate
```

### 4. Run Migrations

```sh
php artisan migrate
```

This creates 9 business tables:
- `users` - User management (pemilik, pegawai)
- `meja_tanams` - Planting tables
- `budidayas` - Cultivation cycles
- `stoks` - Inventory/stock
- `penggunaan_operasionals` - Stock usage log
- `diagnoses` - Plant health diagnosis (CV)
- `panens` - Harvest schedule & results
- `transaksi_keuangans` - Financial transactions

Plus system tables (cache, jobs, sessions, personal_access_tokens)

### 5. Seed Database

```sh
php artisan db:seed
```

**Available Seeders:**
1. **SuperAdminSeeder** - Creates default super admin
   - Username: `admin`
   - Password: `admin123`
   - Role: `pemilik`

2. **MejaTanamSeeder** - Creates 6 planting tables
   - Meja 1-6 with capacities: 400, 420, 410, 425, 415, 430 holes
   - Initial status: `kosong`

**Manual Seeding:**
```sh
# Seed specific seeder
php artisan db:seed --class=SuperAdminSeeder
php artisan db:seed --class=MejaTanamSeeder

# Or all seeders
php artisan db:seed
```

### 6. Fresh Install (Reset Everything)

```sh
# Drop all tables, re-migrate, and seed
php artisan migrate:fresh --seed
```

## Quick Start

```sh
# 1. Install dependencies
composer install

# 2. Setup environment
cp .env.example .env
php artisan key:generate

# 3. Create database
mysql -u root -p -e "CREATE DATABASE sipentar_core_web;"

# 4. Configure .env (set DB_PASSWORD)

# 5. Migrate & seed
php artisan migrate --seed

# 6. Generate Swagger docs
php artisan l5-swagger:generate

# 7. Create storage link
php artisan storage:link

# 8. Start server
php artisan serve

# API available at: http://localhost:8000
# Swagger UI at: http://localhost:8000/api/documentation
```

## MySQL Version Requirements

**Minimum**: MySQL 8.0 or MariaDB 10.3+

**Why?**
- JSON field support
- Better Unicode (utf8mb4) handling
- Window functions (for future analytics)
- Better indexing performance

**Check your version:**
```sh
mysql --version
# or
mysql -u root -p -e "SELECT VERSION();"
```

## Database Credentials

**Development (Local):**
```
Host: 127.0.0.1
Port: 3306
Database: sipentar_core_web
Username: root
Password: (your MySQL root password)
```

**Production:**
Update `.env` with secure credentials. Never commit `.env` to git!

## Testing Database

Tests use the same database with `RefreshDatabase` trait (auto-rollback after each test).

```sh
# Run all tests
php artisan test

# Run specific test suite
php artisan test --filter=AuthTest
php artisan test --filter=KaryawanTest

# With coverage
php artisan test --coverage
```

## API Endpoints (23 total)

```
Authentication:
  POST   /api/v1/auth/login
  POST   /api/v1/auth/logout
  PUT    /api/v1/auth/change-password

Profile:
  GET    /api/v1/profil
  PUT    /api/v1/profil

Karyawan (pemilik only):
  GET    /api/v1/karyawan
  POST   /api/v1/karyawan
  GET    /api/v1/karyawan/{id}
  PUT    /api/v1/karyawan/{id}

MejaTanam:
  GET    /api/v1/meja-tanam
  DELETE /api/v1/meja-tanam/{id}

Budidaya:
  GET    /api/v1/budidaya
  POST   /api/v1/budidaya
  GET    /api/v1/budidaya/{id}
  PUT    /api/v1/budidaya/{id}
  DELETE /api/v1/budidaya/{id}

Stok:
  GET    /api/v1/stok
  POST   /api/v1/stok
  GET    /api/v1/stok/{id}
  PUT    /api/v1/stok/{id}
  DELETE /api/v1/stok/{id}

PenggunaanOperasional:
  GET    /api/v1/penggunaan-operasional
  POST   /api/v1/penggunaan-operasional

Notifikasi (computed):
  GET    /api/v1/notifikasi

Panen:
  GET    /api/v1/panen
  POST   /api/v1/panen
  GET    /api/v1/panen/{id}
  PUT    /api/v1/panen/{id}
  DELETE /api/v1/panen/{id}

TransaksiKeuangan (pemilik only):
  GET    /api/v1/transaksi-keuangan
  POST   /api/v1/transaksi-keuangan
  GET    /api/v1/transaksi-keuangan/{id}
  PUT    /api/v1/transaksi-keuangan/{id}

Keuangan (pemilik only):
  GET    /api/v1/keuangan/hpp
  GET    /api/v1/keuangan/alokasi-kas
  GET    /api/v1/keuangan/laporan

Diagnosis:
  GET    /api/v1/diagnosis
  POST   /api/v1/diagnosis
  GET    /api/v1/diagnosis/{id}
```

## Default Login Credentials

After seeding, use these credentials:

```
Username: admin
Password: admin123
Role: pemilik
```

**Login via API:**
```sh
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'
```

**Response:**
```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "user": {
      "id": 1,
      "nama": "Super Admin",
      "username": "admin",
      "role": "pemilik",
      "is_active": true
    },
    "token": "1|AbCdEfGhIjKlMnOpQrStUvWxYz...",
    "token_type": "Bearer"
  }
}
```

## Troubleshooting

### "SQLSTATE[HY000] [1045] Access denied"
- Check DB_USERNAME and DB_PASSWORD in `.env`
- Verify MySQL user exists: `mysql -u root -p`

### "SQLSTATE[HY000] [2002] Connection refused"
- MySQL service not running
- Windows: Start MySQL from Services
- Linux/Mac: `sudo service mysql start`

### "Base table or view not found"
- Run migrations: `php artisan migrate`

### "Class 'User' not found"
- Run: `composer dump-autoload`

### Swagger not showing endpoints
- Regenerate: `php artisan l5-swagger:generate`
- Clear cache: `php artisan config:clear`

## Development Workflow

```sh
# 1. Pull latest changes
git pull origin main

# 2. Install new dependencies
composer install

# 3. Run new migrations
php artisan migrate

# 4. Clear caches
php artisan config:clear
php artisan route:clear
php artisan cache:clear

# 5. Run tests
php artisan test

# 6. Start dev server
php artisan serve
```

## Project Structure

```
sipentar-core-web/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/V1/  # API Controllers
│   │   ├── Requests/Api/V1/      # Form Requests
│   │   └── Resources/Api/V1/     # API Resources
│   ├── Models/                   # Eloquent Models
│   ├── Services/                 # Business Logic
│   ├── Enums/                    # Enum Classes
│   └── Traits/                   # Reusable Traits
├── database/
│   ├── migrations/               # Database Migrations
│   ├── seeders/                  # Database Seeders
│   ├── factories/                # Model Factories
│   └── sipentar-erd.dbml        # ERD Diagram
├── routes/
│   └── api.php                   # API Routes
├── tests/
│   └── Feature/Api/V1/           # API Tests
├── config/
│   └── sipentar.php              # Business Config
└── storage/
    ├── api-docs/                 # Swagger JSON
    └── app/public/diagnosis/     # Uploaded Images
```

## ERD Documentation

Visual database diagram available at:
- **File**: `database/sipentar-erd.dbml`
- **Visualize**: Copy content to https://dbdiagram.io/d
- **Documentation**: `database/ERD-README.md`

## Additional Resources

- **API Documentation**: http://localhost:8000/api/documentation
- **PRD**: `PRD Backend REST API SIPENTAR (1).md`
- **ERD**: `database/sipentar-erd.dbml`
- **Diagnosis Integration**: `docs/DIAGNOSIS_INTEGRATION.md`

## Support

For setup issues, check:
1. PHP version >= 8.3
2. MySQL version >= 8.0
3. Composer installed
4. MySQL service running
5. `.env` configured correctly
6. Migrations executed
7. Seeders ran successfully

</laravel-boost-guidelines>
