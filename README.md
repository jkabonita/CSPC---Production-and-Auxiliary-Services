# PRODAXSYS | CSPC Production and Auxiliary Services Management System

**Client:** CSPC - Production and Auxiliary Services

**Version:** 4.x  
**PHP Version:** 8.1+  
**Framework:** CodeIgniter 4  
**Deployment:** Docker Ready  

PRODAXSYS is a CodeIgniter 4, PHP, JavaScript, and MySQL web application for Camarines Sur Polytechnic Colleges (CSPC) Production and Auxiliary Services. It connects campus product orders, inventory and sales tracking, cashier records, QR vehicle-pass applications, OCR-assisted document review, notifications, and reporting.

[Project case study by Jancee Kenn Escuro Abonita](https://jancee.vercel.app/projects/prodaxsys) · [CSPC Library thesis record](https://library.cspc.edu.ph/cgi-bin/koha/opac-detail.pl?biblionumber=33022)

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4-EF4223?logo=codeigniter&logoColor=white)](https://codeigniter.com/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![jQuery](https://img.shields.io/badge/jQuery-0769AD?logo=jquery&logoColor=white)](https://jquery.com/)
[![Docker](https://img.shields.io/badge/Docker-2496ED?logo=docker&logoColor=white)](https://www.docker.com/)

## Product screenshots

| Student dashboard | Inventory management | Vehicle-pass review |
| --- | --- | --- |
| ![PRODAXSYS student dashboard with shopping, orders, and vehicle-pass shortcuts](docs/screenshots/customer-dashboard.webp) | ![PRODAXSYS product inventory management screen](docs/screenshots/inventory-management.webp) | ![PRODAXSYS vehicle-pass management screen for staff review](docs/screenshots/vehicle-pass-review.webp) |

The screenshots show the student storefront, size-level stock tools, and staff vehicle-pass workflow. The public Wasmer demo is available for the student interface. The original institutional deployment is paused. The Wasmer app was reachable at https://prodaxsys.wasmer.app on December 19, 2026.

## Recruiter Snapshot

PRODAXSYS is a production-minded full-stack project that turns several campus service workflows into one role-aware platform. It demonstrates product thinking, backend business rules, responsive interface work, document verification, and deployment ownership.

| Area | Evidence in the project |
|------|--------------------------|
| **Product problem** | Centralize campus ordering, inventory, cashier processing, vehicle-pass approvals, and reporting. |
| **My contribution** | Full-stack system development across student, admin, GSU admin, and cashier experiences, including responsive UI and deployment. |
| **Engineering depth** | CodeIgniter 4 MVC, PHP 8.1+, MySQL 8, role-based access, order state transitions, stock validation, QR verification, OCR-assisted review, PDF generation, and email notifications. |
| **Delivery** | Docker-ready application deployed to Wasmer with a public live demo and GitHub source. |

### Recruiter-ready highlights

- Built end-to-end shopping, cart, checkout, order pickup, and receipt workflows for students and cashiers.
- Designed approval flows for vehicle-pass applications with document uploads, QR codes, sticker assignment, and renewal handling.
- Connected operational events to in-app and email notifications so users can follow each request.
- Added reporting and export paths for sales, products, finance, and vehicle-pass activity.
- Maintained the deployment path from GitHub to Wasmer and verified the public application after releases.

**Institutional domain (paused):** https://pax.cspc.edu.ph  ·  **Current public demo:** https://prodaxsys.wasmer.app  ·  **Source:** https://github.com/jkabonita/CSPC---Production-and-Auxiliary-Services

---

## Table of Contents

- [Purpose and Operating Model](#purpose-and-operating-model)
- [Overview](#overview)
- [Academic Source and Library Citation](#academic-source-and-library-citation)
- [System Architecture](#system-architecture)
- [Features](#features)
- [User Roles](#user-roles)
- [Technology Stack](#technology-stack)
- [Project Structure](#project-structure)
- [Installation](#installation)
- [Docker Deployment](#docker-deployment)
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

## Purpose and Operating Model

PRODAXSYS exists to give CSPC Production and Auxiliary Services one operational system for two connected campus services:

1. **Campus store operations.** Students browse products such as uniforms and books, choose the correct variant or size, place an order, and receive pickup updates. Staff maintain the catalog, monitor stock, record payment status, issue receipts, and complete pickup using QR codes.
2. **Vehicle-pass operations.** Students submit a vehicle-pass request with supporting documents. General Services Unit staff review the documents, request corrections when needed, approve eligible applications, and assign stickers. Guards verify approved passes with a QR code and can use the most recently cached pass details during a temporary connection outage.

The value of the project is the shared operational record behind both services. Product variants, stock movements, orders, cashier status, receipts, uploaded documents, approvals, notifications, and reports are handled by the same role-aware application. That gives students one place to follow their requests and gives staff a consistent source for daily processing and reporting.

| User | What the system helps them do |
| --- | --- |
| **Student** | Browse products, select sizes or variants, place and track orders, receive receipts, apply for a vehicle pass, upload documents, and receive status notifications. |
| **Administrator** | Manage products and inventory, review orders, manage users, inspect activity, and export operational reports. |
| **Cashier** | Confirm payment status, assign official receipt numbers, look up orders, complete pickup, and review transaction totals. |
| **GSU staff** | Review vehicle-pass documents, compare extracted fields, request corrections, approve applications, assign stickers, and manage renewals. |
| **Guard or verifier** | Scan or enter a QR code to confirm the status of an approved order or vehicle pass. |

The system is designed for workflow visibility and accountability. A request moves through explicit states, staff actions are logged, and notifications keep the requester informed. Stock deduction and order completion are committed together so the recorded inventory cannot silently diverge from the completed transaction.

---

## Academic Source and Library Citation

Abonita, J. K. E., Hugo, K. T. I., & Padua, J. P. M. (2025). *Web-based management system for CSPC's production and auxiliary services with inventory and sales tracking* [Unpublished undergraduate thesis, BS Information Technology, Camarines Sur Polytechnic Colleges].

**Institutional source:** CSPC Learning Resources and Development Unit, CSPC Library catalog. The thesis is held at the Main Library, Undergraduate Thesis Section, under call number **UTH BSIT A154w 2025**. Extent: **237 leaves**. Catalog record: **33022**.

**Thesis author:** Jancee Kenn E. Abonita, listed first and under the CSPC Library catalog's **By** entry. **Additional authors:** Kathleen Tess I. Hugo and Julian Paul M. Padua. Its abstract describes centralized campus ordering, inventory and sales records, vehicle-pass applications, payment processing, and reporting developed using Agile Scrum. Thesis-reported black-box evaluation scores are 0.97 for functionality, 0.88 for performance, and 0.89 for security (classified as low risk in the abstract).

[Thesis Record (CSPC Library)](https://library.cspc.edu.ph/cgi-bin/koha/opac-detail.pl?biblionumber=33022) · [MARC metadata](https://library.cspc.edu.ph/cgi-bin/koha/opac-MARCdetail.pl?biblionumber=33022) · [ISBD citation](https://library.cspc.edu.ph/cgi-bin/koha/opac-ISBDdetail.pl?biblionumber=33022)

[Read the PRODAXSYS portfolio case study and academic reference](https://jancee.vercel.app/projects/prodaxsys#academic-reference). Catalog views reviewed December 10, 2026.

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

### Demo access

Authentication is configured per deployment. Use unique accounts managed through the private deployment environment. Contact the project owner for a demo walkthrough.

---

## Configuration

### App Configuration (`app/Config/App.php`)
```php
public string $baseURL = 'http://localhost:8080/';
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

Vehicle-pass OCR runs locally without an API key. Setup details and isolated
browser checks are documented in [Local vehicle-pass OCR](docs/local-vehicle-pass-ocr.md).

---

## Troubleshooting

### Common Issues

**Spark fails after moving or copying the project**

Keep `app/Config/Optimize.php`'s `$locatorCacheEnabled` set to `false`. The file
locator cache contains absolute paths, so a cache copied from another folder or
machine can prevent both Spark and web requests from booting. Do not commit or
deploy `writable/cache/FileLocatorCache`. If an older copy contains that file,
remove it before starting Spark (PowerShell):

```powershell
Remove-Item -LiteralPath writable/cache/FileLocatorCache -ErrorAction SilentlyContinue
php spark serve
```

`php spark optimize` enables locator caching again; reserve it for a fixed
deployment directory and clear its generated cache before relocating the app.
Run `php tests/regression/startup.php` to check startup with a stale cache and
exception rendering in development and production.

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
- **Institution:** Camarines Sur Polytechnic Colleges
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

---

*Built with CodeIgniter 4 for Camarines Sur Polytechnic Colleges*

## Firebase configuration

Provision the FIREBASE_* values from `.env.example` in the untracked deployment environment. Google sign-in requires these settings. Firebase web configuration remains visible to browsers; restrict its API key to the required APIs and authorized application origins. Keep service-account keys and server API credentials private. Rotate credentials previously committed to Git, including the historical OpenAI key; deleting source text does not revoke a key.
