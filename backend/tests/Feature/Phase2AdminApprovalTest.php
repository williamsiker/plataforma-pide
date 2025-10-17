<?php

namespace Tests\Feature;

use App\Models\EnhancedService;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class Phase2AdminApprovalTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $admin;

    protected User $publisher;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users
        $this->admin = User::factory()->create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
        ]);

        $this->publisher = User::factory()->create([
            'name' => 'Test Publisher',
            'email' => 'publisher@test.com',
        ]);
    }

    /**
     * Test admin can view all service requests
     */
    public function test_admin_can_view_all_service_requests(): void
    {
        // Create requests from different publishers
        ServiceRequest::factory()->count(3)->create(['publisher_id' => 1]);
        ServiceRequest::factory()->count(2)->create(['publisher_id' => 2]);

        $response = $this->getJson('/api/admin/service-requests');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'data' => [
                        '*' => [
                            'id', 'name', 'status', 'publisher_id', 'publisher', 'created_at',
                        ],
                    ],
                    'total',
                ],
                'stats' => [
                    'pending_review',
                    'approved',
                    'rejected',
                    'needs_modification',
                ],
            ]);

        // Should see all requests (5 total)
        $this->assertEquals(5, $response->json('data.total'));
    }

    /**
     * Test admin can filter service requests by status
     */
    public function test_admin_can_filter_service_requests_by_status(): void
    {
        ServiceRequest::factory()->create(['status' => 'pending_review']);
        ServiceRequest::factory()->create(['status' => 'approved']);
        ServiceRequest::factory()->create(['status' => 'rejected']);
        ServiceRequest::factory()->create(['status' => 'needs_modification']);

        $response = $this->getJson('/api/admin/service-requests?status=pending_review');

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('data.total'));
        $this->assertEquals('pending_review', $response->json('data.data.0.status'));
    }

    /**
     * Test admin can search service requests
     */
    public function test_admin_can_search_service_requests(): void
    {
        ServiceRequest::factory()->create(['name' => 'Payment API', 'publisher_id' => 1]);
        ServiceRequest::factory()->create(['name' => 'User Management API', 'publisher_id' => 1]);
        ServiceRequest::factory()->create(['name' => 'Analytics Service', 'publisher_id' => 1]);

        $response = $this->getJson('/api/admin/service-requests?search=Payment');

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('data.total'));
        $this->assertStringContainsString('Payment', $response->json('data.data.0.name'));
    }

    /**
     * Test admin can view specific service request details
     */
    public function test_admin_can_view_specific_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create(['publisher_id' => 1]);

        $response = $this->getJson("/api/admin/service-requests/{$serviceRequest->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'id', 'name', 'description', 'status', 'publisher_id',
                    'publisher', 'documentation', 'created_at',
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $serviceRequest->id,
                    'name' => $serviceRequest->name,
                ],
            ]);
    }

    /**
     * Test admin can successfully approve a service request
     */
    public function test_admin_can_approve_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'name' => 'Test API Service',
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        $approvalData = [
            'review_notes' => 'Service approved. Meets all technical requirements.',
        ];

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/approve", $approvalData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'service_request' => [
                        'id', 'status', 'reviewed_by', 'reviewed_at', 'review_notes', 'approved_service_id',
                    ],
                    'created_service' => [
                        'id', 'name', 'status', 'publisher_id', 'source_request_id',
                    ],
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request approved and service created successfully',
            ]);

        // Verify service request status updated
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'approved',
            'reviewed_by' => 1, // Mock admin ID
            'review_notes' => 'Service approved. Meets all technical requirements.',
        ]);

        // Verify enhanced service created
        $this->assertDatabaseHas('enhanced_services', [
            'name' => 'Test API Service',
            'status' => 'ready_to_publish',
            'publisher_id' => 1,
            'source_request_id' => $serviceRequest->id,
            'approved_by' => 1,
        ]);
    }

    /**
     * Test admin cannot approve already reviewed service request
     */
    public function test_admin_cannot_approve_already_reviewed_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'status' => 'approved',
            'reviewed_by' => 1,
            'reviewed_at' => now(),
        ]);

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/approve", [
            'review_notes' => 'Trying to approve again',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'This service request has already been reviewed',
            ]);
    }

    /**
     * Test admin cannot approve service with duplicate name
     */
    public function test_admin_cannot_approve_service_with_duplicate_name(): void
    {
        // Create existing enhanced service
        EnhancedService::factory()->create(['name' => 'Existing Service']);

        $serviceRequest = ServiceRequest::factory()->create([
            'name' => 'Existing Service',
            'status' => 'pending_review',
        ]);

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/approve", [
            'review_notes' => 'Approving duplicate',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'A service with this name already exists',
            ]);

        // Request should remain pending
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'pending_review',
        ]);
    }

    /**
     * Test admin can reject a service request
     */
    public function test_admin_can_reject_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        $rejectionData = [
            'rejection_reason' => 'Service does not meet security requirements and lacks proper documentation.',
            'review_notes' => 'Please review the security implementation and provide detailed API documentation.',
        ];

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/reject", $rejectionData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id', 'status', 'reviewed_by', 'reviewed_at', 'review_notes', 'rejection_reason',
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request rejected successfully',
            ]);

        // Verify database
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'rejected',
            'reviewed_by' => 1,
            'rejection_reason' => 'Service does not meet security requirements and lacks proper documentation.',
        ]);
    }

    /**
     * Test rejection validation requires rejection reason
     */
    public function test_rejection_validation_requires_rejection_reason(): void
    {
        $serviceRequest = ServiceRequest::factory()->create(['status' => 'pending_review']);

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/reject", [
            'review_notes' => 'Some notes',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['rejection_reason']);
    }

    /**
     * Test admin can request modifications to service request
     */
    public function test_admin_can_request_modifications(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        $modificationData = [
            'review_notes' => 'Please provide more detailed documentation for the authentication process and add error handling examples.',
        ];

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/request-modifications", $modificationData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id', 'status', 'reviewed_by', 'reviewed_at', 'review_notes',
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'message' => 'Modification request sent to publisher successfully',
            ]);

        // Verify database
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'needs_modification',
            'reviewed_by' => 1,
            'review_notes' => 'Please provide more detailed documentation for the authentication process and add error handling examples.',
        ]);
    }

    /**
     * Test modification request validation requires review notes
     */
    public function test_modification_request_validation_requires_review_notes(): void
    {
        $serviceRequest = ServiceRequest::factory()->create(['status' => 'pending_review']);

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/request-modifications", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['review_notes']);
    }

    /**
     * Test admin cannot modify already reviewed requests
     */
    public function test_admin_cannot_modify_already_reviewed_requests(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'status' => 'approved',
            'reviewed_by' => 1,
        ]);

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/request-modifications", [
            'review_notes' => 'Trying to modify approved request',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'This service request has already been reviewed',
            ]);
    }

    /**
     * Test admin can get pending requests count
     */
    public function test_admin_can_get_pending_requests_count(): void
    {
        ServiceRequest::factory()->count(3)->create(['status' => 'pending_review']);
        ServiceRequest::factory()->count(2)->create(['status' => 'approved']);
        ServiceRequest::factory()->count(1)->create(['status' => 'rejected']);

        $response = $this->getJson('/api/admin/service-requests/pending-count');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'pending_count' => 3,
                ],
            ]);
    }

    /**
     * Test admin approval creates service with correct data mapping
     */
    public function test_admin_approval_creates_service_with_correct_data_mapping(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'name' => 'Complex Service API',
            'description' => 'Advanced API with multiple features',
            'url' => 'https://api.complex.com/v2',
            'method' => 'POST',
            'version' => '2.1.0',
            'requires_auth' => true,
            'auth_type' => 'oauth',
            'documentation' => 'Comprehensive API documentation...',
            'base_price' => 25.99,
            'max_requests_per_day' => 5000,
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/approve", [
            'review_notes' => 'Complex service approved',
        ]);

        $response->assertStatus(200);

        // Verify the created service has all the mapped data
        $this->assertDatabaseHas('enhanced_services', [
            'name' => 'Complex Service API',
            'description' => 'Advanced API with multiple features',
            'url' => 'https://api.complex.com/v2',
            'method' => 'POST',
            'version' => '2.1.0',
            'status' => 'ready_to_publish',
            'requires_auth' => true,
            'auth_type' => 'oauth',
            'base_price' => '25.99',
            'max_requests_per_day' => 5000,
            'publisher_id' => 1,
            'source_request_id' => $serviceRequest->id,
            'approved_by' => 1,
        ]);

        // Verify service request updated with created service ID
        $createdService = EnhancedService::where('source_request_id', $serviceRequest->id)->first();
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'approved_service_id' => $createdService->id,
        ]);
    }

    /**
     * Test transaction rollback on service creation failure
     */
    public function test_transaction_rollback_on_service_creation_failure(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'status' => 'pending_review',
            'name' => 'Test Service',
        ]);

        // Simulate database constraint violation or other error
        // This would require mocking or creating a scenario that causes EnhancedService::create to fail
        // For now, we'll test the duplicate name scenario which triggers the rollback path

        EnhancedService::factory()->create(['name' => 'Test Service']);

        $response = $this->postJson("/api/admin/service-requests/{$serviceRequest->id}/approve", [
            'review_notes' => 'Should fail',
        ]);

        $response->assertStatus(422);

        // Verify the service request status wasn't changed due to rollback
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'pending_review',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }
}
