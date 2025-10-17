# WARP.md

This file provides guidance to WARP (warp.dev) when working with code in this repository.

## Project Overview

This is a **Service Platform Management System** (Plataforma de Servicios) built as a full-stack application. The system allows entities to publish, manage, and consume API services with role-based access control, documentation, monitoring, and quota management.

### Main User Roles
- **Publicador** (Publisher): Registers and manages API services
- **Consumidor** (Consumer): Discovers and uses published services  
- **Administrador** (Administrator): Approves services and manages the platform

## Development Commands

### Docker Development (Recommended)
```bash
# Start all services
docker-compose up -d

# Access individual services
docker exec -it backend-plataforma-servicios bash
docker exec -it frontend-plataforma-servicios bash
docker exec -it mysql-plataforma-servicios mysql -u root -p
```

### Lando Development (Alternative)
```bash
# Start Lando environment
lando start

# Access backend
lando ssh

# Run database migrations
lando artisan migrate

# Frontend development
lando ssh -s node
cd frontend && npm run dev
```

### Backend (Laravel)
```bash
# In backend directory
composer install
php artisan serve                    # Development server
php artisan migrate                  # Run migrations
php artisan migrate:fresh --seed     # Fresh migration with seeders
php artisan tinker                   # Interactive shell
php artisan test                     # Run tests
php artisan pint                     # Code formatting
php artisan queue:work               # Background jobs

# Laravel Pint (code formatting)
./vendor/bin/pint

# PHPUnit tests
./vendor/bin/phpunit
```

### Frontend (Vue.js + Vite)
```bash
# In frontend directory
npm install
npm run dev          # Development server (port 5173)
npm run build        # Production build
npm run preview      # Preview production build
```

### Database
- **MySQL 8.0** running on port **3307** (Docker) or **3306** (Lando)
- Database: `plataforma`
- User: `db_user` / Password: `db_password`
- Root password: `root`

## Architecture Overview

### Backend Structure (Laravel 12)
```
backend/
├── app/Http/Controllers/Api/     # API controllers for different modules
│   ├── DashboardController       # HU007: Dashboard metrics and KPIs
│   ├── ServiceCatalogController  # Service discovery for consumers
│   └── ServiceRegistrationController # HU001-002: Service CRUD operations
├── app/Models/                   # Eloquent models
├── routes/web.php                # API routes under /api prefix
├── database/migrations/          # Database schema
└── config/                       # Laravel configuration
```

### Frontend Structure (Vue 3 + Ant Design Vue)
```
frontend/src/
├── router/                       # Route definitions by user role
│   ├── index.js                 # Main router combining all routes
│   ├── publicador.js            # Publisher routes (HU001-007)
│   ├── consumidor.js            # Consumer routes (service catalog)
│   └── administrador.js         # Admin routes (approvals, management)
├── Pages/                       # Vue components organized by user stories
├── components/                  # Reusable Vue components
├── services/                    # API service layer (axios)
├── Layouts/                     # Layout components
└── utils/                       # Utility functions
```

### Key Features Implemented
Based on the user stories (mini-epicas.md and HU001.md), the following features are implemented:

- **HU001**: Three-phase service lifecycle (Request → Approval → Publication)
  - **Phase 1**: Publishers submit service requests with technical specifications
  - **Phase 2**: Administrators review, approve/reject, and create approved services
  - **Phase 3**: Publishers configure and publish approved services to consumers
- **HU001_ADMIN**: Administrator panel for service request management
- **HU002-003**: Service documentation and configuration
- **HU004-006**: Audit logs, usage tracking, and dashboard analytics
- **Service Versioning**: Multiple versions can run simultaneously
- **Role-based Workflow**: Clear separation between request, approval, and publication phases

## API Architecture

### REST API Structure
- Base URL: `/api`
- **Dashboard**: `/api/dashboard/*` - KPIs, analytics, performance metrics
- **Service Catalog**: `/api/catalog/*` - Public service discovery
- **Service Management**: `/api/services/*` - CRUD operations with versioning
- **Admin endpoints**: Approval/rejection workflows

### Database Design Considerations
- Services support **multiple versions** running simultaneously
- **Role-based access control** for publishers, consumers, administrators
- **Audit logging** for all service interactions
- **Rate limiting** and quota management per consumer
- **Service approval workflow** before public availability

## Environment Setup

### Required Services
- **PHP 8.2+** with extensions: pdo, pdo_mysql, mbstring, zip
- **Node.js 20** for frontend development
- **MySQL 8.0** for database
- **Nginx** for reverse proxy (configured in docker-compose)

### Environment Variables
Backend uses Laravel's `.env` file. Key variables:
- `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `APP_URL` for API base URL
- `QUEUE_CONNECTION` for background job processing

### Ports
- **Frontend**: 5173 (Vite dev server)
- **Backend**: 8080 (via Nginx proxy)
- **MySQL**: 3307 (external access)

## Testing

### Backend Testing
```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/ServiceRegistrationTest.php

# Generate test coverage
php artisan test --coverage
```

### Frontend Testing
No test framework is currently configured. Consider adding Vitest for Vue component testing.

## Development Notes

### Code Style
- **Backend**: Uses Laravel Pint for PHP code formatting
- **Frontend**: Standard Vue 3 composition API with `<script setup>`
- **Database**: Laravel migrations for schema management

### Key Dependencies
- **Backend**: Laravel 12, MySQL
- **Frontend**: Vue 3, Vue Router, Ant Design Vue, Axios, ECharts (for dashboard)
- **Development**: Vite, Docker, Lando

### Multi-Role Frontend
The frontend is organized by user roles with separate route files. Each role has its own set of pages and functionality, but shares common components and layouts.

### Service Versioning
The platform supports multiple service versions running simultaneously. Each service can have different configurations, documentation, and approval states per version.

## Service Lifecycle Workflow

The platform implements a **three-phase workflow** for service management:

### Phase 1: Service Request (Publisher)
- Publisher submits service request with technical specifications
- Required fields: name, description, URL, HTTP methods, authentication type
- Documentation: parameters, validations, error handling
- Status: "Pending Review"

### Phase 2: Admin Approval (Administrator)  
- Administrator reviews technical and business requirements
- Actions: Approve, Reject, or Request Modifications
- If approved: Service is **created** in system with status "Ready to Publish"
- Automatic notifications sent to publisher

### Phase 3: Service Publication (Publisher)
- Publisher configures operational parameters (schedules, limits, access)
- Publisher **publishes** service to consumers (offices)
- Service becomes available in service catalog
- Status: "Active" and available for consumption

### State Management
- **Requested** → **Approved/Rejected** → **Published** → **Active**
- Full audit trail maintained for compliance
- Role-based permissions enforce workflow boundaries
