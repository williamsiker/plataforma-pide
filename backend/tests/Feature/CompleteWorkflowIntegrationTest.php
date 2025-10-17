<?php

namespace Tests\Feature;

use App\Models\EnhancedService;
use App\Models\ServicePlan;
use App\Models\ServiceRequest;
use App\Models\ServiceUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompleteWorkflowIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $publisher;

    protected User $admin;

    protected User $consumer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->publisher = User::factory()->create([
            'name' => 'Test Publisher',
            'email' => 'publisher@example.com',
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
        ]);

        $this->consumer = User::factory()->create([
            'name' => 'Test Consumer',
            'email' => 'consumer@example.com',
        ]);
    }

    public function test_complete_service_lifecycle_workflow(): void
    {
        $this->actingAs($this->publisher);

        $serviceRequestPayload = [
            'name' => 'Payments API',
            'description' => 'Secure payment processing service',
            'url' => 'https://api.example.com/payments',
            'method' => 'POST',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'api_key',
            'auth_config' => ['header' => 'X-API-Key'],
            'documentation' => str_repeat('Comprehensive documentation. ', 10),
            'base_price' => 0.02,
            'max_requests_per_day' => 10000,
            'max_requests_per_month' => 300000,
            'justification' => 'Needed to accept payments from consumers.',
            'terms_accepted' => true,
        ];

        $requestResponse = $this->postJson('/api/service-requests', $serviceRequestPayload);
        $requestResponse->assertCreated();

        $serviceRequestId = $requestResponse->json('data.id');

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequestId,
            'publisher_id' => $this->publisher->id,
            'status' => 'pending_review',
        ]);

        $this->actingAs($this->admin);
        $this->getJson('/api/admin/service-approvals?status=pending_review')->assertOk();

        $approvalResponse = $this->postJson("/api/admin/service-approvals/{$serviceRequestId}/approve", [
            'review_notes' => 'Looks good.',
        ]);
        $approvalResponse->assertOk();

        $serviceId = $approvalResponse->json('data.created_service.id');

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequestId,
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'approved_service_id' => $serviceId,
        ]);

        $this->assertDatabaseHas('enhanced_services', [
            'id' => $serviceId,
            'publisher_id' => $this->publisher->id,
            'source_request_id' => $serviceRequestId,
            'status' => 'ready_to_publish',
        ]);

        $this->actingAs($this->publisher);

        $this->putJson("/api/services/{$serviceId}", [
            'rate_limits' => ['requests_per_minute' => 120],
            'access_control' => ['allowed_offices' => ['hq']],
        ])->assertOk();

        $this->postJson("/api/services/{$serviceId}/publish", [
            'publication_notes' => 'Ready for production.',
            'notify_consumers' => true,
        ])->assertOk();

        $this->assertDatabaseHas('enhanced_services', [
            'id' => $serviceId,
            'status' => 'published',
            'published_by' => $this->publisher->id,
        ]);

        $service = EnhancedService::findOrFail($serviceId);
        $this->assertNotNull($service->published_at);

        $this->actingAs($this->consumer);
        $this->getJson('/api/catalog/services')->assertOk();

        $plan = ServicePlan::create([
            'user_id' => $this->consumer->id,
            'service_id' => $serviceId,
            'plan_name' => 'Standard',
            'monthly_price' => 99.0,
            'is_active' => true,
            'subscribed_at' => now(),
            'expires_at' => now()->addMonth(),
        ]);

        ServiceUsage::create([
            'user_id' => $this->consumer->id,
            'service_id' => $serviceId,
            'service_plan_id' => $plan->id,
            'requests_count' => 250,
            'cost' => 10.0,
            'usage_date' => today(),
            'status' => 'success',
        ]);

        $service->refresh();

        $this->assertEquals($this->publisher->id, $service->publisher_id);
        $this->assertEquals($this->admin->id, $service->approved_by);
        $this->assertEquals($this->publisher->id, $service->published_by);
        $this->assertEquals(250, $service->getTotalUsageToday());
        $this->assertEquals(10.0, $service->getTotalRevenueThisMonth());
    }

    public function test_service_rejection_and_modification_workflow(): void
    {
        $this->actingAs($this->publisher);

        $requestResponse = $this->postJson('/api/service-requests', [
            'name' => 'Analytics API',
            'description' => 'Initial analytics service request',
            'url' => 'https://api.example.com/analytics',
            'method' => 'GET',
            'version' => '1.0.0',
            'requires_auth' => false,
            'auth_type' => 'none',
            'documentation' => str_repeat('Docs. ', 20),
            'base_price' => 15.0,
            'max_requests_per_day' => 1000,
            'max_requests_per_month' => 30000,
            'justification' => 'Needed for BI reports.',
            'terms_accepted' => true,
        ]);
        $requestResponse->assertCreated();

        $requestId = $requestResponse->json('data.id');

        $this->actingAs($this->admin);
        $this->postJson("/api/admin/service-approvals/{$requestId}/reject", [
            'rejection_reason' => 'Please expand documentation and security details.',
            'review_notes' => 'Not enough documentation provided.',
        ])->assertOk();

        $this->assertDatabaseHas('service_requests', [
            'id' => $requestId,
            'status' => 'rejected',
            'reviewed_by' => $this->admin->id,
        ]);

        $this->actingAs($this->publisher);
        $updatedResponse = $this->putJson("/api/service-requests/{$requestId}", [
            'name' => 'Analytics API',
            'description' => 'Expanded analytics service request',
            'url' => 'https://api.example.com/analytics',
            'method' => 'GET',
            'version' => '1.1.0',
            'requires_auth' => true,
            'auth_type' => 'oauth',
            'auth_config' => ['scope' => 'analytics:read'],
            'documentation' => str_repeat('Updated docs. ', 25),
            'base_price' => 25.0,
            'max_requests_per_day' => 5000,
            'max_requests_per_month' => 150000,
            'justification' => 'Updated to include requested details.',
            'terms_accepted' => true,
        ]);
        $updatedResponse->assertOk();

        $this->assertDatabaseHas('service_requests', [
            'id' => $requestId,
            'status' => 'pending_review',
            'reviewed_by' => null,
            'review_notes' => null,
        ]);

        $this->actingAs($this->admin);
        $approvalResponse = $this->postJson("/api/admin/service-approvals/{$requestId}/approve", [
            'review_notes' => 'All requested changes addressed.',
        ]);
        $approvalResponse->assertOk();

        $approvedServiceId = $approvalResponse->json('data.created_service.id');

        $this->assertDatabaseHas('service_requests', [
            'id' => $requestId,
            'status' => 'approved',
            'approved_service_id' => $approvedServiceId,
        ]);

        $this->assertDatabaseHas('enhanced_services', [
            'id' => $approvedServiceId,
            'status' => 'ready_to_publish',
            'publisher_id' => $this->publisher->id,
            'approved_by' => $this->admin->id,
        ]);
    }

    public function test_service_unpublish_and_republish_flow(): void
    {
        $this->actingAs($this->publisher);

        $requestPayload = [
            'name' => 'User Management API',
            'description' => 'Manage user accounts and roles',
            'url' => 'https://api.example.com/users',
            'method' => 'POST',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'token',
            'auth_config' => ['header' => 'Authorization'],
            'documentation' => str_repeat('User API docs. ', 20),
            'base_price' => 0.05,
            'max_requests_per_day' => 2000,
            'max_requests_per_month' => 60000,
            'justification' => 'Required for the administrative portal.',
            'terms_accepted' => true,
        ];

        $serviceRequestId = $this->postJson('/api/service-requests', $requestPayload)
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->admin);
        $serviceId = $this->postJson("/api/admin/service-approvals/{$serviceRequestId}/approve")
            ->assertOk()
            ->json('data.created_service.id');

        $this->actingAs($this->publisher);
        $this->postJson("/api/services/{$serviceId}/publish", [
            'publication_notes' => 'Initial launch.',
        ])->assertOk();

        $this->postJson("/api/services/{$serviceId}/unpublish", [
            'unpublish_reason' => 'Maintenance window.',
        ])->assertOk();

        $this->assertDatabaseHas('enhanced_services', [
            'id' => $serviceId,
            'status' => 'ready_to_publish',
        ]);

        $this->putJson("/api/services/{$serviceId}", [
            'rate_limits' => ['requests_per_minute' => 200],
        ])->assertOk();

        $this->postJson("/api/services/{$serviceId}/publish", [
            'publication_notes' => 'Service restored.',
        ])->assertOk();

        $this->assertDatabaseHas('enhanced_services', [
            'id' => $serviceId,
            'status' => 'published',
            'published_by' => $this->publisher->id,
        ]);
    }
}
