<div align="center">

<img src="https://s6.imgcdn.dev/Ymud4a.png" alt="ProdAxSys Logo" height="120">

# ProdAxSys

### Production and Auxiliary Services Management System

A comprehensive web-based management system for the
**Production and Auxiliary Services** of
**Camarines Sur Polytechnic Colleges (CSPC)**, Nabua, Camarines Sur, Philippines.

It manages product sales, vehicle pass applications, multi-role authentication,
real-time notifications, QR-code verification, and reporting.

<br>

<img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/95/Camarines_Sur_Polytechnic_Colleges_Logo.png/960px-Camarines_Sur_Polytechnic_Colleges_Logo.png" alt="CSPC Logo" height="70">
&nbsp;&nbsp;&nbsp;&nbsp;
<img src="https://s6.imgcdn.dev/Ymu30w.png" alt="CCS Logo" height="70">

<br><br>

![Status](https://img.shields.io/badge/status-in%20production-success)
![Live](https://img.shields.io/badge/live-pax.cspc.edu.ph-2563EB)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4.x-EF4223?logo=codeigniter&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

**🌐 Live Deployment: [pax.cspc.edu.ph](https://pax.cspc.edu.ph)**

</div>

---

> **Production Notice**
> ProdAxSys is **actively in production** at **Camarines Sur Polytechnic Colleges (CSPC), Nabua, Camarines Sur**,
> serving the institution's Production and Auxiliary Services. It is deployed at
> **[pax.cspc.edu.ph](https://pax.cspc.edu.ph)** running on **Docker** containers hosted on the
> college's **institutional server and cloud infrastructure**.

---

## Table of Contents

- [Overview](#overview)
- [Deployment Environment](#deployment-environment)
- [System Architecture](#system-architecture)
- [Features](#features)
- [User Roles](#user-roles)
- [Technology Stack](#technology-stack)
- [Project Structure](#project-structure)
- [Installation](#installation)
- [Docker Deployment](#docker-deployment)
- [Production Deployment (pax.cspc.edu.ph)](#production-deployment-paxcspceduph)
- [Configuration](#configuration)
- [Database Schema](#database-schema)
- [API Endpoints](#api-endpoints)
- [Authentication System](#authentication-system)
- [Email Notifications](#email-notifications)
- [QR Code System](#qr-code-system)
- [Development](#development)
- [Testing](#testing)
- [Troubleshooting](#troubleshooting)
- [Contributing](#contributing)
- [License](#license)

---

## Overview

ProdAxSys (Production and Auxiliary Services System) is a full-stack web application designed to streamline the operations of CSPC's production and auxiliary services department. It provides:

- **Product Sales Management** - Order processing, inventory tracking, and sales reporting
- **Vehicle Pass Management** - Application processing, approval workflow, sticker assignment
- **Multi-Role Dashboard** - Separate interfaces for Students, Admins, GSU Admins, and Cashiers
- **Real-time Notifications** - In-app and email notifications for all system events
- **QR Code Integration** - Secure QR codes for order pickup and vehicle pass verification

---

## Deployment Environment

ProdAxSys is in live production for Camarines Sur Polytechnic Colleges.

| Property | Value |
|----------|-------|
| **Live URL** | [https://pax.cspc.edu.ph](https://pax.cspc.edu.ph) |
| **Institution** | Camarines Sur Polytechnic Colleges (CSPC) |
| **Department** | Production and Auxiliary Services |
| **Location** | Nabua, Camarines Sur, Philippines |
| **Runtime** | Docker containers (PHP/Apache, MySQL 8.0) |
| **Hosting** | CSPC institutional server & cloud infrastructure |
| **Environment** | `CI_ENVIRONMENT=production` |

---

### Default Credentials

After deployment, use these credentials to access the system:

| Role | Username | Password |
|------|----------|----------|
| **Admin** | prodaxsys | prodaxsys |
| **GSU Admin** | gsuadmin | gsuadmin |
| **Cashier** | cashierpaxs | cashierpaxs |

> **Note:** For security, change these default credentials after your first login in a production environment.

---

## System Architecture

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         ProdAxSys Architecture                          │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│   ┌─────────┐   ┌─────────┐   ┌─────────┐   ┌─────────┐               │
│   │ Student │   │  Admin  │   │   GSU   │   │ Cashier │               │
│   │  Portal │   │Dashboard│   │ Admin   │   │Dashboard│               │
│   └────┬────┘   └────┬────┘   └────┬────┘   └────┬────┘               │
│        │             │             │             │                      │
│        └─────────────┼─────────────┼─────────────┘                      │
│                      │                                                  │
│                      ▼                                                  │
│        ┌─────────────────────────────────────┐                         │
│        │        CodeIgniter 4 MVC            │                         │
│        │    ┌──────────────────────────┐     │                         │
│        │    │       Controllers        │     │                         │
│        │    │  (Admin, Cashier, GSU,   │     │                         │
│        │    │   Student, API)          │     │                         │
│        │    └──────────────────────────┘     │                         │
│        │    ┌──────────────────────────┐     │                         │
│        │    │        Services          │     │                         │
│        │    │  (Email, QR, OCR, PDF,   │     │                         │
│        │    │   Notifications)         │     │                         │
│        │    └──────────────────────────┘     │                         │
│        │    ┌──────────────────────────┐     │                         │
│        │    │         Models           │     │                         │
│        │    │  (Order, Product, User,  │     │                         │
│        │    │   VehiclePass, etc.)     │     │                         │
│        │    └──────────────────────────┘     │                         │
│        └─────────────────────────────────────┘                         │
│                           │                                             │
│                           ▼                                             │
│        ┌─────────────────────────────────────┐                         │
│        │            MySQL 8.0               │                         │
│        │   (prodaxsys database)              │                         │
│        └─────────────────────────────────────┘                         │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Features

### Product Management
- Product catalog with categories
- Product variations support (size, color, etc.)
- Stock management and low-stock alerts
- Cost price and selling price tracking
- Product images upload and management
- Pre-order/wishlist functionality

### Order Management
- Order creation with shopping cart
- Real-time stock validation
- Order status workflow (Pending → Confirmed → Ready → Completed)
- QR code generation for order pickup
- Order history and receipts
- Bulk order processing

### Vehicle Pass System
- Student vehicle pass application
- Document upload (OR, CR, ID)
- Multi-stage approval workflow
- GSU Admin review and approval
- Sticker number assignment
- Sticker placement verification
- QR code generation for vehicle passes
- Sticker renewal management

### User Management
- Multi-role authentication (Student, Admin, GSU Admin, Cashier)
- Google OAuth integration
- Email verification
- Password reset with verification codes
- Session management
- Profile management

### Notifications
- Real-time in-app notifications
- Email notifications (PHPMailer/SMTP)
- Toast notifications
- Notification preferences
- Universal notification system across all user types

### Reporting & Analytics
- Sales reports
- Financial summaries
- Product profit analysis
- Vehicle pass statistics
- Export to PDF and CSV

### Additional Features
- OCR document processing (Tesseract)
- PDF generation (DOMPDF, mPDF)
- Print preview system
- Student-Admin messaging
- Activity logging

---

## User Roles

### 1. Student
- Browse and purchase products
- Manage shopping cart
- View order history
- Apply for vehicle passes
- Upload verification documents
- Receive notifications
- Chat with administrators

### 2. Admin (System Administrator)
- Full system access
- Product and inventory management
- Order processing
- Student management
- User management (create GSU/Cashier accounts)
- Reports and analytics
- QR scanner for order verification
- Vehicle pass sticker assignment

### 3. GSU Admin (General Services Unit)
- Vehicle pass application review
- Approve/reject applications
- Document verification
- Sticker placement verification
- Vehicle pass statistics

### 4. Cashier
- View pending payments
- Enter Official Receipt (OR) numbers
- Complete order transactions
- View transaction history
- Export transaction reports

---

## Technology Stack

### Backend
| Technology | Version | Purpose |
|------------|---------|---------|
| PHP | 8.1+ | Server-side language |
| CodeIgniter 4 | 4.x | MVC Framework |
| MySQL | 8.0 | Database |
| Composer | 2.x | Dependency management |

### Frontend
| Technology | Purpose |
|------------|---------|
| HTML5/CSS3 | Structure and styling |
| JavaScript | Client-side interactions |
| Bootstrap | UI Framework |
| jQuery | DOM manipulation |
| ApexCharts | Charts and graphs |
| DataTables | Table management |

### Dependencies
| Package | Purpose |
|---------|---------|
| PHPMailer | Email sending |
| Endroid QR Code | QR code generation |
| khanamiryan/qrcode-detector-decoder | QR code scanning |
| DOMPDF | PDF generation |
| mPDF | PDF generation (alternative) |
| Tesseract OCR | Document text recognition |

### DevOps
| Technology | Purpose |
|------------|---------|
| Docker | Containerization |
| Docker Compose | Multi-container orchestration |
| Apache | Web server |

---

## Project Structure

```
prodaxsys/
├── app/
│   ├── Commands/                    # CLI commands
│   │   ├── CacheGooglePhotos.php
│   │   ├── ProcessEmailQueue.php
│   │   └── ProcessExpiredOrders.php
│   │
│   ├── Config/                      # Configuration files
│   │   ├── App.php                  # Application settings
│   │   ├── Database.php             # Database configuration
│   │   ├── Email.php                # Email/SMTP settings
│   │   ├── Routes.php               # Route definitions
│   │   ├── Filters.php              # Request filters
│   │   └── ...
│   │
│   ├── Controllers/                 # Request handlers
│   │   ├── Admin/                   # Admin controllers
│   │   │   ├── Dashboard.php
│   │   │   ├── Orders.php
│   │   │   ├── Products.php
│   │   │   ├── Inventory.php
│   │   │   ├── Students.php
│   │   │   ├── VehiclePassController.php
│   │   │   └── ...
│   │   │
│   │   ├── Api/                     # API controllers
│   │   │   ├── CartController.php
│   │   │   ├── NotificationController.php
│   │   │   ├── ProductController.php
│   │   │   └── ...
│   │   │
│   │   ├── Cashier/                 # Cashier controllers
│   │   │   ├── Auth.php
│   │   │   └── Dashboard.php
│   │   │
│   │   ├── GSUAdmin/                # GSU Admin controllers
│   │   │   ├── Auth.php
│   │   │   ├── Dashboard.php
│   │   │   └── VehiclePassController.php
│   │   │
│   │   ├── Student/                 # Student controllers
│   │   │   ├── Dashboard.php
│   │   │   ├── OrdersController.php
│   │   │   ├── ProfileController.php
│   │   │   ├── VehiclePassController.php
│   │   │   └── ...
│   │   │
│   │   ├── Auth.php                 # Main authentication
│   │   ├── UnifiedAuth.php          # Unified staff login
│   │   └── Home.php                 # Homepage controller
│   │
│   ├── Database/
│   │   └── Migrations/              # Database migrations
│   │
│   ├── Filters/                     # Request filters
│   │   ├── AdminAuthFilter.php
│   │   ├── CashierAuthFilter.php
│   │   ├── GSUAdminAuthFilter.php
│   │   └── StudentAuthFilter.php
│   │
│   ├── Models/                      # Database models
│   │   ├── AdminModel.php
│   │   ├── CashierModel.php
│   │   ├── CategoryModel.php
│   │   ├── GSUModel.php
│   │   ├── NotificationModel.php
│   │   ├── OrderModel.php
│   │   ├── OrderItemModel.php
│   │   ├── ProductModel.php
│   │   ├── ProductVariationModel.php
│   │   ├── StudentModel.php
│   │   ├── VehiclePassModel.php
│   │   └── ...
│   │
│   ├── Services/                    # Business logic services
│   │   ├── EmailService.php
│   │   ├── OrderEmailService.php
│   │   ├── VehiclePassEmailService.php
│   │   ├── NotificationService.php
│   │   ├── QRCodeService.php
│   │   ├── QREncryptionService.php
│   │   ├── PDFService.php
│   │   ├── OCRService.php
│   │   ├── ImageService.php
│   │   └── ...
│   │
│   ├── Views/                       # View templates
│   │   ├── admin/                   # Admin views
│   │   ├── cashier/                 # Cashier views
│   │   ├── gsu_admin/               # GSU Admin views
│   │   ├── student/                 # Student views
│   │   ├── auth/                    # Authentication views
│   │   ├── layouts/                 # Layout templates
│   │   └── components/              # Reusable components
│   │
│   └── Helpers/                     # Helper functions
│
├── public/                          # Public web root
│   ├── index.php                    # Application entry point
│   ├── assets/                      # CSS, JS, images
│   ├── uploads/                     # Uploaded files
│   └── js/                          # JavaScript files
│
├── writable/                        # Writable directory
│   ├── cache/                       # Cache files
│   ├── logs/                        # Application logs
│   ├── session/                     # Session files
│   └── uploads/                     # Secure uploads
│       ├── products/
│       ├── qr_codes/
│       ├── vehicle_pass_documents/
│       └── profile_photos/
│
├── vendor/                          # Composer dependencies
├── docker-compose.yml               # Docker orchestration
├── Dockerfile                       # Docker image build
├── composer.json                    # PHP dependencies
├── prodaxsys.sql                    # Database schema
└── README.md                        # This file
```

---

## Installation

### Prerequisites
- PHP 8.1 or higher
- MySQL 8.0
- Composer
- Apache with mod_rewrite
- GD extension (for QR codes)
- Tesseract OCR (for document processing)

### Manual Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url> prodaxsys
   cd prodaxsys
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Configure environment**
   ```bash
   cp env .env
   ```
   
   Edit `.env` and set:
   ```ini
   CI_ENVIRONMENT = development
   
   database.default.hostname = localhost
   database.default.database = prodaxsys
   database.default.username = root
   database.default.password = your_password
   database.default.DBDriver = MySQLi
   
   # Email Configuration
   email.fromEmail = your-email@example.com
   email.SMTPHost = smtp.gmail.com
   email.SMTPUser = your-email@example.com
   email.SMTPPass = your-app-password
   email.SMTPPort = 587
   ```

4. **Import database**
   ```bash
   mysql -u root -p prodaxsys < prodaxsys.sql
   ```

5. **Set permissions**
   ```bash
   chmod -R 777 writable/
   chmod -R 755 public/uploads/
   ```

6. **Start development server**
   ```bash
   php spark serve
   ```

   Access at: http://localhost:8080

---

## Docker Deployment

### Quick Start

1. **Build and start containers**
   ```bash
   docker-compose up -d --build
   ```

2. **Check container status**
   ```bash
   docker-compose ps
   ```

3. **Access the application**
   - Application: http://localhost:8080
   - phpMyAdmin: http://localhost:8081

### Docker Services

| Service | Container Name | Port | Purpose |
|---------|---------------|------|---------|
| app | prodaxsys_app | 8080 | PHP/Apache application |
| db | prodaxsys_db | 3306 | MySQL database |
| phpmyadmin | prodaxsys_phpmyadmin | 8081 | Database management |

### Docker Commands

```bash
# View logs
docker-compose logs -f app

# Access app container shell
docker-compose exec app bash

# Run database backup
docker-compose exec db mysqldump -u root -proot prodaxsys > backup.sql

# Restart services
docker-compose restart

# Stop and remove containers
docker-compose down
```

For detailed Docker deployment instructions, see [README.Docker.md](README.Docker.md).

---

## Production Deployment (pax.cspc.edu.ph)

The live instance runs on **CSPC institutional server & cloud infrastructure** using the same
Docker stack defined in `docker-compose.yml`, fronted by the college's reverse proxy/HTTPS
termination for the `pax.cspc.edu.ph` domain.

### Production Topology

```
                    Internet
                       │
                       ▼
        ┌───────────────────────────────┐
        │  CSPC Edge / Reverse Proxy     │
        │  (HTTPS · pax.cspc.edu.ph)     │
        └───────────────┬───────────────┘
                        │
                        ▼
        ┌───────────────────────────────┐
        │  Docker Host (Institutional    │
        │  Server / Cloud)               │
        │                                │
        │  ┌──────────────┐  ┌─────────┐ │
        │  │ prodaxsys_app│  │prodaxsys│ │
        │  │ PHP / Apache │◄─┤  _db    │ │
        │  │ (CI4)        │  │MySQL 8.0│ │
        │  └──────────────┘  └─────────┘ │
        │       prodaxsys-network        │
        └───────────────────────────────┘
```

### Production Checklist

1. **Environment** — set `CI_ENVIRONMENT=production` (already the default in `docker-compose.yml`).
2. **Base URL** — set `app.baseURL = https://pax.cspc.edu.ph/` in `.env`.
3. **Secrets** — provide real values via `.env` (never commit it; it is git-ignored):
   - Database credentials (override the default `root`/`root`).
   - SMTP credentials for email notifications.
   - Google OAuth client ID/secret.
   - `encryption.key` for secure QR payloads.
4. **HTTPS** — terminate TLS at the institutional reverse proxy and forward to the `app` container.
5. **Persistence** — the `mysql-data` Docker volume and `public/uploads` bind mount retain data and uploads across restarts.
6. **phpMyAdmin** — restrict or disable the `phpmyadmin` service (port 8081) in production.
7. **Backups** — schedule regular `mysqldump` backups of the `prodaxsys` database.

### Deploy / Update

```bash
# On the institutional Docker host
git pull
docker-compose up -d --build
docker-compose exec app php spark migrate
docker-compose exec app php spark cache:clear
```

> **Security:** Change the default credentials below immediately after the first production login.

---

## Configuration

### App Configuration (`app/Config/App.php`)
```php
// Local development
public string $baseURL = 'http://localhost:8080/';
// Production (set via .env): app.baseURL = 'https://pax.cspc.edu.ph/'
public string $defaultLocale = 'en';
public string $timezone = 'Asia/Manila';
```

### Database Configuration (`app/Config/Database.php`)
```php
public array $default = [
    'DSN'      => '',
    'hostname' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'prodaxsys',
    'DBDriver' => 'MySQLi',
    'DBPrefix' => '',
    'charset'  => 'utf8mb4',
];
```

### Email Configuration (`app/Config/Email.php`)
```php
public string $fromEmail = 'noreply@prodaxsys.com';
public string $fromName = 'ProdAxSys';
public string $protocol = 'smtp';
public string $SMTPHost = 'smtp.gmail.com';
public int $SMTPPort = 587;
public string $SMTPCrypto = 'tls';
```

---

## Database Schema

### Core Tables

| Table | Description |
|-------|-------------|
| `admins` | Administrator accounts |
| `cashiers` | Cashier accounts |
| `students_auth` | Student authentication data |
| `student_profiles` | Student profile information |
| `categories` | Product categories |
| `products` | Product catalog |
| `product_variations` | Product variation types (size, color) |
| `product_variation_options` | Specific variation options |
| `orders` | Customer orders |
| `order_items` | Items in each order |
| `shopping_cart` | Shopping cart items |
| `pre_orders` | Pre-order/wishlist items |
| `notifications` | User notifications |
| `vehicle_passes` | Vehicle pass applications |
| `pre_assigned_stickers` | Pre-assigned sticker numbers |
| `student_messages` | Student-Admin chat messages |
| `student_activities` | Activity logging |
| `password_resets` | Password reset requests |
| `user_verification_codes` | Email verification codes |

### Entity Relationship Overview
```
students_auth ─────────┬───────────── student_profiles
        │              │
        │              │
        ▼              ▼
      orders ◄──────── shopping_cart
        │
        │
        ▼
   order_items ───────► products ◄──── product_variations
                           │                    │
                           │                    ▼
                           │      product_variation_options
                           │
                           ▼
                       categories

students_auth ──────► vehicle_passes ◄──── pre_assigned_stickers
        │
        ▼
  notifications
```

---

## API Endpoints

### Product API (`/api/products`)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/products` | Get all products |
| GET | `/api/products/{id}` | Get product details |
| GET | `/api/products/{id}/variations` | Get product variations |
| POST | `/api/products/validate-stock` | Validate stock for order |

### Cart API (`/api/cart`)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/cart` | Get cart items |
| POST | `/api/cart/add` | Add item to cart |
| PUT | `/api/cart` | Update cart item |
| DELETE | `/api/cart/{id}` | Remove item from cart |
| GET | `/api/cart/count` | Get cart count |

### Notification API (`/api/notifications`)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/notifications` | Get notifications |
| GET | `/api/notifications/unread-count` | Get unread count |
| POST | `/api/notifications/mark-read/{id}` | Mark as read |
| POST | `/api/notifications/mark-all-read` | Mark all as read |

### Pre-Order API (`/api/pre-orders`)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/pre-orders` | Get pre-order items |
| POST | `/api/pre-orders/add` | Add to pre-orders |
| POST | `/api/pre-orders/remove` | Remove from pre-orders |
| POST | `/api/pre-orders/toggle` | Toggle pre-order status |

### Universal Notification API (`/api/universal-notifications`)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/` | Get notifications for any user type |
| GET | `/unread-count` | Get unread count |
| GET | `/check-recent` | Check for recent notifications |
| POST | `/mark-read/{id}` | Mark notification as read |
| POST | `/mark-all-read` | Mark all as read |

---

## Authentication System

### Student Authentication
- **Email/Password Login** - Traditional login with email verification
- **Google OAuth** - Sign in with Google account
- **Password Setup** - Google users can set local password
- **Student ID Verification** - OCR-based student ID validation

### Staff Authentication (Unified Login)
- **Unified Staff Portal** - Single login for Admin, GSU Admin, and Cashier
- **Auto User Type Detection** - System detects user type from credentials
- **Password Reset** - Email-based verification code reset

### Routes
```
# Student
POST /login              # Student login
POST /register           # Student registration
GET  /verify-email       # Email verification
POST /forgot-password    # Password reset request

# Staff
GET  /staff/login        # Unified staff login
POST /staff/login        # Staff authentication
GET  /staff/logout       # Staff logout
```

---

## Email Notifications

### Order Emails
| Event | Trigger | Recipient |
|-------|---------|-----------|
| Order Placed | Student places order | Student |
| Order Confirmed | Admin confirms order | Student |
| Order Ready | Admin marks ready for pickup | Student |
| Order Completed | Admin completes order | Student |
| Order Cancelled | Admin cancels order | Student |
| Sent to Cashier | Admin submits for OR entry | Student |

### Vehicle Pass Emails
| Event | Trigger | Recipient |
|-------|---------|-----------|
| Application Under Review | GSU marks under review | Student |
| Application Approved | GSU approves application | Student |
| Application Rejected | GSU rejects application | Student |
| Sticker Assigned | Admin assigns sticker | Student |
| Fully Approved | GSU verifies sticker placement | Student |
| Resubmission Required | Documents need reupload | Student |
| Edit Consent Request | Admin requests edit permission | Student |
| Sticker Updated | Sticker number changed | Student |

---

## QR Code System

### Features
- **Encrypted QR Codes** - Secure data encryption in QR payloads
- **PNG/SVG Generation** - Automatic format selection based on GD availability
- **Expiration Support** - QR codes can have expiration dates
- **Scanning Capability** - Built-in QR code reader for admin verification

### Usage
```php
// Generate encrypted QR for order
$qrService = new QRCodeService();
$result = $qrService->generateEncryptedOrderQR([
    'id' => $orderId,
    'order_number' => 'ORD-2026-001',
    'type' => 'order'
], ['expires_hours' => 168]);

// Scan and verify QR
$scanResult = $qrService->scanQRCode($imagePath);
```

---

## Development

### Running Development Server
```bash
php spark serve
```

### Running Migrations
```bash
php spark migrate
```

### Clearing Cache
```bash
php spark cache:clear
```

### Code Style
The project follows PSR-4 autoloading and PSR-12 coding standards.

---

## Testing

### Running Tests
```bash
composer test
# or
vendor/bin/phpunit
```

### Test Configuration
Tests are configured in `phpunit.xml` and use the PHPUnit framework.

---

## Troubleshooting

### Common Issues

**Database Connection Failed**
```bash
# Check MySQL is running
docker-compose ps db

# Test connection
docker-compose exec app php spark db:table
```

**Permission Errors**
```bash
# Fix writable permissions
chmod -R 777 writable/
chown -R www-data:www-data writable/
```

**QR Code Generation Issues**
- Ensure GD extension is enabled
- Check that `writable/uploads/qr_codes/` is writable

**Email Not Sending**
- Verify SMTP credentials in `app/Config/Email.php`
- Check if port 587/465 is not blocked
- For Gmail, use App Passwords (not regular password)

### Logs
Application logs are stored in `writable/logs/`:
```bash
tail -f writable/logs/log-$(date +%Y-%m-%d).log
```

---

## Development Team

ProdAxSys was developed by a dedicated team from the **College of Computer Studies, CSPC** as part of a capstone project for the Production and Auxiliary Services department.

<div align="center">

<table>
  <tr>
    <td align="center" width="33%">
      <img src="https://s6.imgcdn.dev/YmutqL.jpg" width="140" height="187" style="border-radius:12px; object-fit:cover; object-position:top;" alt="Julian Paul M. Padua"><br><br>
      <strong>Julian Paul M. Padua</strong><br>
      🏆 Project Head Leader<br>
      <sub>BSIT - 4B &nbsp;·&nbsp; Camarines Sur Polytechnic Colleges</sub><br><br>
      <a href="https://www.facebook.com/julianpaul.padua"><img src="https://img.shields.io/badge/Facebook-1877F2?logo=facebook&logoColor=white&style=flat-square" alt="Facebook"></a>
      <a href="https://www.instagram.com/juwlsssss/"><img src="https://img.shields.io/badge/Instagram-E4405F?logo=instagram&logoColor=white&style=flat-square" alt="Instagram"></a>
    </td>
    <td align="center" width="33%">
      <img src="https://s6.imgcdn.dev/Ymu98q.jpg" width="140" height="187" style="border-radius:12px; object-fit:cover; object-position:top;" alt="Jancee Kenn E. Abonita"><br><br>
      <strong>Jancee Kenn E. Abonita</strong><br>
      💻 System Developer<br>
      <sub>BSIT - 4B &nbsp;·&nbsp; Camarines Sur Polytechnic Colleges</sub><br><br>
      <a href="https://www.facebook.com/theonlyjancee"><img src="https://img.shields.io/badge/Facebook-1877F2?logo=facebook&logoColor=white&style=flat-square" alt="Facebook"></a>
      <a href="http://instagram.com/heyitsjancee"><img src="https://img.shields.io/badge/Instagram-E4405F?logo=instagram&logoColor=white&style=flat-square" alt="Instagram"></a>
      <a href="mailto:abonita.jancee@gmail.com"><img src="https://img.shields.io/badge/Email-EA4335?logo=gmail&logoColor=white&style=flat-square" alt="Email"></a>
    </td>
    <td align="center" width="33%">
      <img src="https://s6.imgcdn.dev/Ymufvu.jpg" width="140" height="187" style="border-radius:12px; object-fit:cover; object-position:top;" alt="Kathleen Tess Hugo"><br><br>
      <strong>Kathleen Tess Hugo</strong><br>
      🤝 Project Head Assistant<br>
      <sub>BSIT - 4A &nbsp;·&nbsp; Camarines Sur Polytechnic Colleges</sub><br><br>
      <a href="https://www.facebook.com/kathleen.hugo13"><img src="https://img.shields.io/badge/Facebook-1877F2?logo=facebook&logoColor=white&style=flat-square" alt="Facebook"></a>
    </td>
  </tr>
</table>

</div>

> **Full-stack system built with CodeIgniter 4** · Web-Based Management System for CSPC's Production and Auxiliary Services with Inventory and Sales Tracking

---

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

---

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

---

## Support

For support and queries:
- **Live System:** [https://pax.cspc.edu.ph](https://pax.cspc.edu.ph)
- **Institution:** Camarines Sur Polytechnic Colleges (CSPC)
- **Department:** Production and Auxiliary Services
- **Location:** Nabua, Camarines Sur, Philippines

---

## Changelog

### Version 4.x (Current)
- Unified staff login system
- Enhanced vehicle pass workflow
- QR code encryption
- Universal notification system
- Docker deployment support
- OCR document processing
- Print preview system
- Student-Admin messaging
- Public (guest) product browsing
- Production deployment at pax.cspc.edu.ph

---

<div align="center">

<img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/95/Camarines_Sur_Polytechnic_Colleges_Logo.png/960px-Camarines_Sur_Polytechnic_Colleges_Logo.png" alt="CSPC Logo" height="60">

**Built with CodeIgniter 4 for Camarines Sur Polytechnic Colleges**
Production and Auxiliary Services · Nabua, Camarines Sur, Philippines

[pax.cspc.edu.ph](https://pax.cspc.edu.ph)

</div>
