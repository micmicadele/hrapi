# 🏢 People Hub Backend (Laravel)

This is the backend service for the HR system named:

- PeopleHub (HR)

The system is built using **Laravel** and connects to a **SQL Server** database. It provides APIs, business logic, reporting, and print generation.

---

## 📌 Tech Stack

- Laravel (API / Backend)
- SQL Server (Database)
- Blade (Print Templates / PDF Rendering)
- PIS (Schema)

---

## ⚙️ Setup Guide

### 1. Clone Repository

```bash
git https://github.com/Eternal-Gardens-MIS/hr-api.git
cd hr-api
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Environment Setup

```bash
cp .env.example .env
```

Update the .env file

```bash
APP_NAME=PeopleHub
APP_ENV=local
APP_KEY=
APP_DEBUG=true //set to true if for development
APP_URL=http://localhost:9000

DB_CONNECTION=sqlsrv
DB_HOST="SQL HOST"
DB_PORT=1433
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 4. Generate App Key

```bash
php artisan key:generate --ansi
```

### 5. Running the API

```bash
php artisan serve
```

### 6. Running Scheduled Jobs

Register Laravel's scheduler on the server so jobs such as employee evaluation
posting can run:

```cron
* * * * * cd /path/to/hr-api && php artisan schedule:run >> /dev/null 2>&1
```

See [`documentation/scheduler.md`](documentation/scheduler.md) for verification
commands and the Windows Task Scheduler equivalent.
