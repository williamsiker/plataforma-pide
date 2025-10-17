<?php

namespace Tests\Feature;

use App\Models\EnhancedService;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ServiceWorkflowTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users
        $this->publisher = User::factory()->create(['id' => 1, 'name' => 'Test Publisher', 'email' => 'publisher@test.com']);
        $this->admin = User::factory()->create(['id' => 2, 'name' => 'Test Admin', 'email' => 'admin@test.com']);
    }

    /**
     * Test the complete three-phase service workflow
     * Phase 1: Publisher submits request
     * Phase 2: Admin approves and creates service
     * Phase 3: Publisher configures and publishes service
     */
    public function test_complete_service_workflow(): void
    {
        // ============= PHASE 1: SERVICE REQUEST =============

        $requestData = [
            'name' => 'Test API Service',
            'description' => 'A comprehensive test API service for automated testing purposes',
            'url' => 'https://api.example.com/test',
            'method' => 'POST',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'token',
            'auth_config' => ['token_header' => 'Authorization'],
            'documentation' => 'This is a detailed documentation of the test API service. It provides comprehensive information about parameters, responses, and error handling. The service is designed to handle complex data processing with high reliability and performance standards.',
            'parameters' => [
                'user_id' => ['type' => 'integer', 'required' => true],
                'data' => ['type' => 'object', 'required' => true],
            ],
            'responses' => [
                '200' => ['description' => 'Success', 'schema' => ['type' => 'object']],
                '400' => ['description' => 'Bad Request'],
            ],
            'error_codes' => [
                'INVALID_USER' => 'User ID is invalid',
                'MISSING_DATA' => 'Required data is missing',
            ],
            'validations' => [
                'user_id' => 'required|integer|min:1',
                'data' => 'required|array',
            ],
            'metrics_enabled' => true,
            'metrics_config' => ['track_response_time' => true, 'track_errors' => true],
            'has_demo' => true,
            'demo_url' => 'https://demo.example.com/test',
            'base_price' => 10.50,
            'pricing_tiers' => [
                'basic' => ['price' => 10.50, 'requests' => 1000],
                'premium' => ['price' => 25.00, 'requests' => 5000],
            ],
            'max_requests_per_day' => 1000,
            'max_requests_per_month' => 30000,
            'features' => ['real-time processing', 'data validation', 'error handling'],
            'justification' => 'This service is essential for our testing infrastructure and will provide automated validation capabilities for our platform.',
            'terms_accepted' => true,
        ];

        // Test: Publisher submits service request
        $response = $this->postJson('/api/service-requests', $requestData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'name',
                    'status',
                    'publisher_id',
                    'created_at',
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request submitted successfully and is pending admin review',
            ]);

        $serviceRequestId = $response->json('data.id');

        // Verify service request was created in database
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequestId,
            'name' => 'Test API Service',
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        // Test: Publisher can view their request
        $response = $this->getJson('/api/service-requests/'.$serviceRequestId);
        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'name' => 'Test API Service',
                    'status' => 'pending_review',
                ],
            ]);

        // Test: Publisher can update pending request
        $updateData = ['description' => 'Updated description for the test API service'];
        $response = $this->putJson('/api/service-requests/'.$serviceRequestId, array_merge($requestData, $updateData));
        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request updated successfully and is pending admin review',
            ]);

        // ============= PHASE 2: ADMIN APPROVAL =============

        // Test: Admin can view all pending requests
        $response = $this->getJson('/api/admin/service-approvals');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'data' => [],
                ],
                'stats',
            ]);

        // Test: Admin can view specific request details
        $response = $this->getJson('/api/admin/service-approvals/'.$serviceRequestId);
        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $serviceRequestId,
                    'status' => 'pending_review',
                ],
            ]);

        // Test: Admin approves the service request
        $approvalData = ['review_notes' => 'Service request approved. Technical specifications meet our standards.'];
        $response = $this->postJson('/api/admin/service-approvals/'.$serviceRequestId.'/approve', $approvalData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'service_request',
                    'created_service',
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request approved and service created successfully',
            ]);

        $createdServiceId = $response->json('data.created_service.id');

        // Verify service request status was updated
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequestId,
            'status' => 'approved',
            'reviewed_by' => 1, // Mock admin ID
            'approved_service_id' => $createdServiceId,
        ]);

        // Verify enhanced service was created
        $this->assertDatabaseHas('enhanced_services', [
            'id' => $createdServiceId,
            'name' => 'Test API Service',
            'status' => 'ready_to_publish',
            'publisher_id' => 1,
            'source_request_id' => $serviceRequestId,
            'approved_by' => 1,
        ]);

        // ============= PHASE 3: SERVICE PUBLICATION =============

        // Test: Publisher can view their approved services
        $response = $this->getJson('/api/services');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'data' => [],
                ],
            ]);

        // Test: Publisher can view specific service details
        $response = $this->getJson('/api/services/'.$createdServiceId);
        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $createdServiceId,
                    'status' => 'ready_to_publish',
                ],
            ]);

        // Test: Publisher configures operational settings
        $operationalConfig = [
            'schedule_config' => [
                'enabled' => true,
                'timezone' => 'UTC',
                'available_hours' => ['09:00-17:00'],
            ],
            'rate_limits' => [
                'requests_per_minute' => 60,
                'requests_per_hour' => 1000,
                'requests_per_day' => 10000,
            ],
            'access_control' => [
                'allowed_offices' => ['office_1', 'office_2'],
                'ip_whitelist' => ['192.168.1.0/24'],
            ],
            'notification_settings' => [
                'error_alerts' => true,
                'usage_alerts' => true,
            ],
        ];

        $response = $this->putJson('/api/services/'.$createdServiceId, $operationalConfig);
        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service configuration updated successfully',
            ]);

        // Test: Publisher publishes the service
        $publicationData = [
            'publication_notes' => 'Ready for production use',
            'notify_consumers' => true,
        ];

        $response = $this->postJson('/api/services/'.$createdServiceId.'/publish', $publicationData);
        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service published successfully and is now available to consumers',
            ]);

        // Verify service was published
        $this->assertDatabaseHas('enhanced_services', [
            'id' => $createdServiceId,
            'status' => 'published',
            'published_by' => 1,
        ]);

        // Test: Publisher can unpublish the service
        $unpublishData = ['unpublish_reason' => 'Temporary maintenance required'];
        $response = $this->postJson('/api/services/'.$createdServiceId.'/unpublish', $unpublishData);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service unpublished successfully and removed from consumer access',
            ]);

        // Verify service was unpublished
        $this->assertDatabaseHas('enhanced_services', [
            'id' => $createdServiceId,
            'status' => 'ready_to_publish', // Back to ready state
        ]);
    }

    /**
     * Test admin rejection workflow
     */
    public function test_admin_rejection_workflow(): void
    {
        // Create a service request
        $serviceRequest = ServiceRequest::create([
            'name' => 'Rejected Service',
            'description' => 'This service will be rejected',
            'url' => 'https://api.example.com/rejected',
            'method' => 'GET',
            'version' => '1.0.0',
            'requires_auth' => false,
            'auth_type' => 'none',
            'documentation' => 'This is documentation for a service that will be rejected during testing.',
            'justification' => 'This service is for testing rejection workflow.',
            'base_price' => 5.00,
            'max_requests_per_day' => 500,
            'max_requests_per_month' => 15000,
            'terms_accepted' => true,
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        // Admin rejects the service request
        $rejectionData = [
            'rejection_reason' => 'Service does not meet our technical standards. Please improve documentation and security measures.',
            'review_notes' => 'Technical review identified several issues.',
        ];

        $response = $this->postJson('/api/admin/service-approvals/'.$serviceRequest->id.'/reject', $rejectionData);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request rejected successfully',
            ]);

        // Verify service request was rejected
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'rejected',
            'rejection_reason' => 'Service does not meet our technical standards. Please improve documentation and security measures.',
        ]);

        // Verify no enhanced service was created
        $this->assertDatabaseMissing('enhanced_services', [
            'source_request_id' => $serviceRequest->id,
        ]);
    }

    /**
     * Test admin request modifications workflow
     */
    public function test_admin_request_modifications_workflow(): void
    {
        // Create a service request
        $serviceRequest = ServiceRequest::create([
            'name' => 'Service Needs Modifications',
            'description' => 'This service needs modifications',
            'url' => 'https://api.example.com/modify',
            'method' => 'POST',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'token',
            'documentation' => 'This is documentation for a service that needs modifications.',
            'justification' => 'This service is for testing modification request workflow.',
            'base_price' => 15.00,
            'max_requests_per_day' => 2000,
            'max_requests_per_month' => 60000,
            'terms_accepted' => true,
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        // Admin requests modifications
        $modificationData = [
            'review_notes' => 'Please improve the authentication documentation and add more detailed error handling examples. Also, consider reducing the pricing for initial launch.',
        ];

        $response = $this->postJson('/api/admin/service-approvals/'.$serviceRequest->id.'/request-modifications', $modificationData);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Modification request sent to publisher successfully',
            ]);

        // Verify service request status was updated
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'needs_modification',
            'review_notes' => 'Please improve the authentication documentation and add more detailed error handling examples. Also, consider reducing the pricing for initial launch.',
        ]);

        // Publisher can now update the request
        $updatedData = [
            'name' => 'Service Needs Modifications',
            'description' => 'Updated service with improvements',
            'url' => 'https://api.example.com/modify',
            'method' => 'POST',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'token',
            'documentation' => 'Updated documentation with improved authentication details and comprehensive error handling examples.',
            'justification' => 'This service is for testing modification request workflow with improvements.',
            'base_price' => 12.00, // Reduced price as requested
            'max_requests_per_day' => 2000,
            'max_requests_per_month' => 60000,
            'terms_accepted' => true,
        ];

        $response = $this->putJson('/api/service-requests/'.$serviceRequest->id, $updatedData);
        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request updated successfully and is pending admin review',
            ]);

        // Verify status was reset to pending_review
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'pending_review',
            'base_price' => 12.00,
        ]);
    }

    /**
     * Test validation and error handling
     */
    public function test_validation_and_error_handling(): void
    {
        // Test: Invalid service request data
        $invalidData = [
            'name' => '', // Empty name
            'description' => 'Short', // Too short description
            'url' => 'invalid-url', // Invalid URL
            'method' => 'INVALID', // Invalid HTTP method
            'documentation' => 'Short', // Too short documentation
            'justification' => 'Short', // Too short justification
            'base_price' => -10, // Negative price
            'max_requests_per_day' => 0, // Invalid request limit
            'terms_accepted' => false, // Not accepted
        ];

        $response = $this->postJson('/api/service-requests', $invalidData);
        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'Validation failed',
            ])
            ->assertJsonStructure(['errors']);

        // Test: Duplicate service request name
        $validData = [
            'name' => 'Duplicate Service Name',
            'description' => 'This service has a duplicate name for testing purposes.',
            'url' => 'https://api.example.com/duplicate',
            'method' => 'GET',
            'version' => '1.0.0',
            'requires_auth' => false,
            'auth_type' => 'none',
            'documentation' => 'This is comprehensive documentation for a service with a duplicate name to test validation.',
            'justification' => 'This service is for testing duplicate name validation.',
            'base_price' => 8.00,
            'max_requests_per_day' => 1000,
            'max_requests_per_month' => 30000,
            'terms_accepted' => true,
        ];

        // Create first service request
        $response = $this->postJson('/api/service-requests', $validData);
        $response->assertStatus(201);

        // Try to create another with same name
        $response = $this->postJson('/api/service-requests', $validData);
        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'A service request with this name already exists',
            ]);
    }

    /**
     * Test access control and authorization
     */
    public function test_access_control(): void
    {
        // Create a service request by publisher 1
        $serviceRequest = ServiceRequest::create([
            'name' => 'Private Service',
            'description' => 'This service belongs to publisher 1',
            'url' => 'https://api.example.com/private',
            'method' => 'GET',
            'version' => '1.0.0',
            'requires_auth' => false,
            'auth_type' => 'none',
            'documentation' => 'This is documentation for a private service to test access control.',
            'justification' => 'This service is for testing access control mechanisms.',
            'base_price' => 5.00,
            'max_requests_per_day' => 500,
            'max_requests_per_month' => 15000,
            'terms_accepted' => true,
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        // Test: Publisher can access their own request
        $response = $this->getJson('/api/service-requests/'.$serviceRequest->id);
        $response->assertStatus(200);

        // Create an enhanced service from approved request
        $enhancedService = EnhancedService::create([
            'name' => 'Private Service',
            'description' => 'This service belongs to publisher 1',
            'url' => 'https://api.example.com/private',
            'method' => 'GET',
            'version' => '1.0.0',
            'status' => 'ready_to_publish',
            'publisher_id' => 1,
            'source_request_id' => $serviceRequest->id,
            'requires_auth' => false,
            'auth_type' => 'none',
            'documentation' => 'This is documentation for a private service.',
            'base_price' => 5.00,
            'max_requests_per_day' => 500,
            'max_requests_per_month' => 15000,
            'terms_accepted' => true,
            'approved_by' => 2,
            'approved_at' => now(),
        ]);

        // Test: Publisher can access their approved service
        $response = $this->getJson('/api/services/'.$enhancedService->id);
        $response->assertStatus(200);

        // Test: Service appears in publisher's service list
        $response = $this->getJson('/api/services');
        $response->assertStatus(200);

        $serviceIds = collect($response->json('data.data'))->pluck('id');
        $this->assertContains($enhancedService->id, $serviceIds);
    }
}
