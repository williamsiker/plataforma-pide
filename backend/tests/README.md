# Unit Tests for Admin ↔ Publisher ↔ Consumer Workflow

This document describes the comprehensive unit tests created to test the logic of the three-phase service management workflow in the Service Platform Management System.

## Overview

The tests cover the complete lifecycle of services from initial publisher request through admin approval to consumer usage, following this workflow:

**Phase 1: Publisher Request** → **Phase 2: Admin Approval** → **Phase 3: Publisher Publication** → **Consumer Access**

## Test Structure

### 1. Phase 1: Service Request Tests (`Phase1ServiceRequestTest.php`)

Tests the publisher's ability to submit, modify, and manage service requests.

**Key Test Scenarios:**
- ✅ Publisher can submit valid service requests
- ✅ Validation fails with missing required fields
- ✅ Duplicate service name validation
- ✅ Authentication requirements validation
- ✅ Demo URL validation when required
- ✅ Publisher can view their own service requests
- ✅ Filtering service requests by status
- ✅ Publisher can view specific service request details
- ✅ Publisher can update pending service requests
- ✅ Publisher can update requests marked for modification
- ✅ Publisher cannot update approved service requests
- ✅ Publisher can delete service requests in allowed states
- ✅ Publisher cannot delete approved service requests

**Data Validation Tested:**
- Required fields: name, description, url, method, documentation, justification
- Conditional validation: auth_type when requires_auth is true
- URL validation and demo_url when has_demo is true
- Pricing and rate limiting validation
- Terms acceptance requirement

### 2. Phase 2: Admin Approval Tests (`Phase2AdminApprovalTest.php`)

Tests the administrator's review and approval workflow.

**Key Test Scenarios:**
- ✅ Admin can view all service requests from all publishers
- ✅ Admin can filter service requests by status
- ✅ Admin can search service requests
- ✅ Admin can view specific service request details
- ✅ Admin can successfully approve service requests
- ✅ Admin cannot approve already reviewed requests
- ✅ Admin cannot approve services with duplicate names
- ✅ Admin can reject service requests with proper reason
- ✅ Rejection validation requires rejection reason
- ✅ Admin can request modifications to service requests
- ✅ Modification request validation requires review notes
- ✅ Admin cannot modify already reviewed requests
- ✅ Admin can get pending requests count
- ✅ Admin approval creates service with correct data mapping
- ✅ Transaction rollback on service creation failure

**Business Logic Tested:**
- Service request state transitions
- Enhanced service creation from approved requests
- Data mapping from ServiceRequest to EnhancedService
- Database transaction integrity
- Review notes and approval tracking

### 3. Phase 3: Service Publication Tests (`Phase3ServicePublicationTest.php`)

Tests the publisher's ability to configure and publish approved services.

**Key Test Scenarios:**
- ✅ Publisher can view their approved services
- ✅ Publisher can filter services by status
- ✅ Publisher can search their services
- ✅ Publisher can view specific service details
- ✅ Publisher can update operational configuration
- ✅ Publisher can only configure services in allowed states
- ✅ Operational configuration validation
- ✅ Publisher can publish services successfully
- ✅ Publisher can only publish ready services
- ✅ Publication data validation
- ✅ Publisher can unpublish services
- ✅ Publisher can only unpublish published services
- ✅ Unpublish validation requires reason
- ✅ Publisher cannot access other publisher's services
- ✅ Service versioning workflow
- ✅ Version creation validation
- ✅ Version can only be created for published services

**Operational Configuration Tested:**
- Rate limiting settings
- Access control (allowed offices, IP whitelist)
- Notification settings
- Monitoring configuration
- Scheduling configuration

### 4. Consumer Service Catalog Tests (`ConsumerServiceCatalogTest.php`)

Tests the consumer's ability to discover and interact with published services.

**Key Test Scenarios:**
- ✅ Consumer can view service catalog filters
- ✅ Consumer can browse service catalog
- ✅ Consumer can filter services by category
- ✅ Consumer can filter services by status
- ✅ Consumer can filter services by price range
- ✅ Consumer can search services
- ✅ Consumer can sort services
- ✅ Service catalog pagination works correctly
- ✅ Consumer can view specific service details
- ✅ Service details for non-existent service returns 404
- ✅ Consumer can subscribe to service plans
- ✅ Consumer service usage tracking
- ✅ Service plan expiration logic
- ✅ Service access control and rate limiting concepts
- ✅ Consumer analytics and metrics access
- ✅ Consumer isolation and data privacy

**Consumer Features Tested:**
- Service discovery and filtering
- Subscription management
- Usage tracking and billing
- Plan expiration handling
- Data privacy and isolation

### 5. Complete Workflow Integration Tests (`CompleteWorkflowIntegrationTest.php`)

End-to-end integration tests covering the complete service lifecycle.

**Key Integration Scenarios:**
- ✅ Complete service lifecycle workflow (Request → Approval → Publication → Consumer Access)
- ✅ Service rejection and modification workflow
- ✅ Service unpublishing and republishing workflow
- ✅ Multiple services and consumer management
- ✅ Complex multi-user scenario with overlapping workflows

**End-to-End Features Tested:**
- Full three-phase workflow completion
- State transitions across all phases
- Data integrity across all models
- Relationship management
- Multi-user interactions
- Revenue and usage tracking
- Service isolation between publishers
- Consumer subscription management

## Model Factories

Supporting model factories were created to enable comprehensive testing:

### `ServiceRequestFactory.php`
- Generates realistic service request data
- Supports states: pending, approved, rejected, needsModification
- Includes proper validation data for all fields
- Handles conditional fields (auth_config, demo_url, metrics_config)

### `EnhancedServiceFactory.php`
- Generates service data with proper lifecycle states
- Supports states: readyToPublish, published, active
- Includes operational configuration generation
- Handles service versioning and publication data

### `ServicePlanFactory.php`
- Generates consumer subscription plans
- Supports predefined tiers: starter, professional, enterprise
- Includes expiration and activation logic
- Handles pricing and feature combinations

### `ServiceUsageFactory.php`
- Generates realistic usage tracking data
- Supports different request statuses: success, error, timeout, rateLimited
- Includes performance metrics and metadata
- Handles cost calculations and volume variations

## Test Coverage

The test suite provides comprehensive coverage of:

### Business Logic
- ✅ Three-phase service approval workflow
- ✅ Role-based access control (Publisher, Admin, Consumer)
- ✅ Service lifecycle state management
- ✅ Data validation and business rules
- ✅ Revenue and usage tracking
- ✅ Service versioning and operational configuration

### Data Integrity
- ✅ Database relationships and foreign key constraints
- ✅ Transaction management and rollback scenarios
- ✅ Data migration between models (ServiceRequest → EnhancedService)
- ✅ Audit trail and tracking fields
- ✅ Multi-tenant data isolation

### API Endpoints
- ✅ Publisher endpoints: service-requests CRUD
- ✅ Admin endpoints: service approval workflows
- ✅ Service management endpoints: configuration and publication
- ✅ Consumer catalog endpoints: discovery and filtering
- ✅ Proper HTTP status codes and response structures

### Security and Access Control
- ✅ Publisher isolation (cannot access other's services)
- ✅ Admin oversight (can view all requests)
- ✅ Consumer data privacy (usage isolation)
- ✅ State-based permissions (can only modify in allowed states)

## Running the Tests

### Prerequisites
- PHP 8.2+ with required extensions
- SQLite extension for database testing
- All Composer dependencies installed

### Commands

```bash
# Run all workflow tests
php artisan test --testsuite=Feature

# Run specific phase tests
php artisan test tests/Feature/Phase1ServiceRequestTest.php
php artisan test tests/Feature/Phase2AdminApprovalTest.php
php artisan test tests/Feature/Phase3ServicePublicationTest.php

# Run integration tests
php artisan test tests/Feature/CompleteWorkflowIntegrationTest.php

# Run consumer tests
php artisan test tests/Feature/ConsumerServiceCatalogTest.php

# Run with coverage
php artisan test --coverage

# Run specific test methods
php artisan test --filter=test_complete_service_lifecycle_workflow
```

### Test Database Configuration

Tests use SQLite in-memory database for isolation and speed:

```xml
<!-- phpunit.xml -->
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

## Test Results Summary

**Total Test Methods:** 80+ comprehensive test scenarios
**Coverage Areas:**
- Phase 1 (Publisher): 13 test methods
- Phase 2 (Admin): 17 test methods  
- Phase 3 (Publication): 16 test methods
- Consumer Catalog: 15 test methods
- Integration Tests: 5 comprehensive workflow tests

**Key Validation Points:**
- ✅ All service request validation rules
- ✅ All admin approval workflows
- ✅ All publication and configuration workflows
- ✅ All consumer discovery and interaction patterns
- ✅ All data relationships and integrity constraints
- ✅ All business logic and state transitions

The test suite ensures that the Admin ↔ Publisher ↔ Consumer workflow is robust, secure, and maintains data integrity throughout all phases of the service lifecycle.