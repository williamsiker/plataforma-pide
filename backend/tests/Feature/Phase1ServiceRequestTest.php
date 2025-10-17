<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class Phase1ServiceRequestTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $publisher;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test publisher
        $this->publisher = User::factory()->create([
            'name' => 'Test Publisher',
            'email' => 'publisher@test.com',
        ]);
    }

    /**
     * Test successful service request submission
     */
    public function test_publisher_can_submit_service_request(): void
    {
        $requestData = $this->getValidServiceRequestData();

        $response = $this->postJson('/api/service-requests', $requestData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'name',
                    'description',
                    'status',
                    'publisher_id',
                    'created_at',
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'name' => $requestData['name'],
                    'status' => 'pending_review',
                    'publisher_id' => 1, // Mock ID from controller
                ],
            ]);

        // Verify database
        $this->assertDatabaseHas('service_requests', [
            'name' => $requestData['name'],
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);
    }

    /**
     * Test validation errors for required fields
     */
    public function test_service_request_validation_fails_with_missing_required_fields(): void
    {
        $response = $this->postJson('/api/service-requests', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'name', 'description', 'url', 'method', 'version',
                'documentation', 'base_price', 'max_requests_per_day',
                'max_requests_per_month', 'justification', 'terms_accepted',
            ]);
    }

    /**
     * Test duplicate service name validation
     */
    public function test_service_request_fails_with_duplicate_name(): void
    {
        $existingRequest = ServiceRequest::factory()->create([
            'name' => 'Existing Service',
            'publisher_id' => 1,
        ]);

        $requestData = $this->getValidServiceRequestData();
        $requestData['name'] = 'Existing Service';

        $response = $this->postJson('/api/service-requests', $requestData);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'A service request with this name already exists',
            ]);
    }

    /**
     * Test authentication requirements validation
     */
    public function test_service_request_validates_auth_requirements(): void
    {
        $requestData = $this->getValidServiceRequestData();
        $requestData['requires_auth'] = true;
        // Missing auth_type should fail validation
        unset($requestData['auth_type']);

        $response = $this->postJson('/api/service-requests', $requestData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['auth_type']);
    }

    /**
     * Test demo URL validation when has_demo is true
     */
    public function test_service_request_validates_demo_url_when_required(): void
    {
        $requestData = $this->getValidServiceRequestData();
        $requestData['has_demo'] = true;
        // Missing demo_url should fail validation
        unset($requestData['demo_url']);

        $response = $this->postJson('/api/service-requests', $requestData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['demo_url']);
    }

    /**
     * Test publisher can view their service requests
     */
    public function test_publisher_can_view_their_service_requests(): void
    {
        ServiceRequest::factory()->count(3)->create(['publisher_id' => 1]);
        ServiceRequest::factory()->count(2)->create(['publisher_id' => 2]);

        $response = $this->getJson('/api/service-requests');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'data' => [
                        '*' => [
                            'id', 'name', 'status', 'publisher_id', 'created_at',
                        ],
                    ],
                    'current_page',
                    'total',
                ],
            ]);

        // Should only see own requests (publisher_id = 1)
        $this->assertEquals(3, $response->json('data.total'));
    }

    /**
     * Test filtering service requests by status
     */
    public function test_publisher_can_filter_service_requests_by_status(): void
    {
        ServiceRequest::factory()->create(['publisher_id' => 1, 'status' => 'pending_review']);
        ServiceRequest::factory()->create(['publisher_id' => 1, 'status' => 'approved']);
        ServiceRequest::factory()->create(['publisher_id' => 1, 'status' => 'rejected']);

        $response = $this->getJson('/api/service-requests?status=approved');

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('data.total'));
        $this->assertEquals('approved', $response->json('data.data.0.status'));
    }

    /**
     * Test publisher can view specific service request details
     */
    public function test_publisher_can_view_specific_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create(['publisher_id' => 1]);

        $response = $this->getJson("/api/service-requests/{$serviceRequest->id}");

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $serviceRequest->id,
                    'name' => $serviceRequest->name,
                    'publisher_id' => 1,
                ],
            ]);
    }

    /**
     * Test publisher can update service request in pending status
     */
    public function test_publisher_can_update_pending_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'publisher_id' => 1,
            'status' => 'pending_review',
            'name' => 'Original Name',
        ]);

        $updateData = $this->getValidServiceRequestData();
        $updateData['name'] = 'Updated Service Name';

        $response = $this->putJson("/api/service-requests/{$serviceRequest->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'name' => 'Updated Service Name',
                    'status' => 'pending_review',
                ],
            ]);

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'name' => 'Updated Service Name',
            'status' => 'pending_review',
        ]);
    }

    /**
     * Test publisher can update service request in needs_modification status
     */
    public function test_publisher_can_update_needs_modification_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'publisher_id' => 1,
            'status' => 'needs_modification',
            'reviewed_by' => 1,
            'review_notes' => 'Please update documentation',
        ]);

        $updateData = $this->getValidServiceRequestData();
        $updateData['documentation'] = 'Updated comprehensive documentation';

        $response = $this->putJson("/api/service-requests/{$serviceRequest->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request updated successfully and is pending admin review',
            ]);

        // Check that review fields are reset
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'pending_review',
            'reviewed_by' => null,
            'review_notes' => null,
        ]);
    }

    /**
     * Test publisher cannot update approved service request
     */
    public function test_publisher_cannot_update_approved_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'publisher_id' => 1,
            'status' => 'approved',
        ]);

        $updateData = $this->getValidServiceRequestData();

        $response = $this->putJson("/api/service-requests/{$serviceRequest->id}", $updateData);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'This service request cannot be modified in its current status',
            ]);
    }

    /**
     * Test publisher can delete service request in allowed states
     */
    public function test_publisher_can_delete_service_request_in_allowed_states(): void
    {
        $pendingRequest = ServiceRequest::factory()->create([
            'publisher_id' => 1,
            'status' => 'pending_review',
        ]);

        $rejectedRequest = ServiceRequest::factory()->create([
            'publisher_id' => 1,
            'status' => 'rejected',
        ]);

        // Delete pending request
        $response = $this->deleteJson("/api/service-requests/{$pendingRequest->id}");
        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        // Delete rejected request
        $response = $this->deleteJson("/api/service-requests/{$rejectedRequest->id}");
        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseMissing('service_requests', ['id' => $pendingRequest->id]);
        $this->assertDatabaseMissing('service_requests', ['id' => $rejectedRequest->id]);
    }

    /**
     * Test publisher cannot delete approved service request
     */
    public function test_publisher_cannot_delete_approved_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'publisher_id' => 1,
            'status' => 'approved',
            'approved_service_id' => 1, // Has associated service
        ]);

        $response = $this->deleteJson("/api/service-requests/{$serviceRequest->id}");

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'Cannot delete an approved service request that has been created as a service',
            ]);

        $this->assertDatabaseHas('service_requests', ['id' => $serviceRequest->id]);
    }

    /**
     * Helper method to get valid service request data
     */
    private function getValidServiceRequestData(): array
    {
        return [
            'name' => $this->faker->company.' API',
            'description' => $this->faker->sentence(10),
            'url' => 'https://api.example.com/v1/data',
            'method' => 'GET',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'api_key',
            'auth_config' => ['header' => 'X-API-Key'],
            'documentation' => $this->faker->paragraph(5).' This documentation provides comprehensive details about the API endpoints, parameters, and expected responses.',
            'parameters' => [
                ['name' => 'limit', 'type' => 'integer', 'required' => false],
                ['name' => 'offset', 'type' => 'integer', 'required' => false],
            ],
            'responses' => [
                ['status' => 200, 'description' => 'Success response'],
            ],
            'error_codes' => [
                ['code' => 400, 'message' => 'Bad Request'],
                ['code' => 401, 'message' => 'Unauthorized'],
            ],
            'validations' => [
                'limit' => 'max:100',
            ],
            'metrics_enabled' => true,
            'metrics_config' => ['track_usage' => true],
            'has_demo' => true,
            'demo_url' => 'https://demo.example.com',
            'base_price' => 10.50,
            'pricing_tiers' => [
                ['name' => 'Basic', 'price' => 10.50, 'requests' => 1000],
                ['name' => 'Premium', 'price' => 25.00, 'requests' => 5000],
            ],
            'max_requests_per_day' => 1000,
            'max_requests_per_month' => 30000,
            'features' => ['Rate limiting', 'Authentication', 'Monitoring'],
            'justification' => 'This service provides essential data processing capabilities for our business applications and will help streamline operations.',
            'terms_accepted' => true,
        ];
    }
}
