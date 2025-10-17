<?php

namespace Tests\Feature;

use App\Models\EnhancedService;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2AdminApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $publisher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Reviewer',
            'email' => 'admin@example.com',
        ]);

        $this->publisher = User::factory()->create([
            'name' => 'Primary Publisher',
            'email' => 'publisher@example.com',
        ]);
    }

    public function test_admin_can_view_requests_with_stats(): void
    {
        $otherPublisher = User::factory()->create();

        ServiceRequest::factory()->count(2)->create([
            'publisher_id' => $this->publisher->id,
            'status' => 'pending_review',
        ]);

        ServiceRequest::factory()->create([
            'publisher_id' => $this->publisher->id,
            'status' => 'approved',
        ]);

        ServiceRequest::factory()->create([
            'publisher_id' => $otherPublisher->id,
            'status' => 'needs_modification',
        ]);

        $this->actingAs($this->admin);

        $response = $this->getJson('/api/admin/service-approvals');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => ['data', 'total'],
                'stats' => ['pending_review', 'approved', 'rejected', 'needs_modification'],
            ]);

        $this->assertEquals(4, $response->json('data.total'));
        $this->assertEquals(2, $response->json('stats.pending_review'));
        $this->assertEquals(1, $response->json('stats.approved'));
        $this->assertEquals(0, $response->json('stats.rejected'));
        $this->assertEquals(1, $response->json('stats.needs_modification'));
    }

    public function test_admin_can_filter_requests_by_status(): void
    {
        ServiceRequest::factory()->create([
            'publisher_id' => $this->publisher->id,
            'status' => 'pending_review',
        ]);

        ServiceRequest::factory()->create([
            'publisher_id' => $this->publisher->id,
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin);

        $response = $this->getJson('/api/admin/service-approvals?status=pending_review');

        $response->assertOk();
        $this->assertEquals(1, $response->json('data.total'));
        $this->assertEquals('pending_review', $response->json('data.data.0.status'));
    }

    public function test_admin_can_approve_request_and_create_service(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'publisher_id' => $this->publisher->id,
            'status' => 'pending_review',
            'name' => 'Secure API',
        ]);

        $this->actingAs($this->admin);

        $response = $this->postJson("/api/admin/service-approvals/{$serviceRequest->id}/approve", [
            'review_notes' => 'Meets all requirements.',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'review_notes' => 'Meets all requirements.',
        ]);

        $this->assertDatabaseHas('enhanced_services', [
            'name' => 'Secure API',
            'publisher_id' => $this->publisher->id,
            'approved_by' => $this->admin->id,
            'status' => 'ready_to_publish',
        ]);
    }

    public function test_admin_cannot_approve_duplicate_service_names(): void
    {
        EnhancedService::factory()->create([
            'name' => 'Duplicate Service',
            'publisher_id' => $this->publisher->id,
        ]);

        $serviceRequest = ServiceRequest::factory()->create([
            'name' => 'Duplicate Service',
            'publisher_id' => $this->publisher->id,
            'status' => 'pending_review',
        ]);

        $this->actingAs($this->admin);

        $this->postJson("/api/admin/service-approvals/{$serviceRequest->id}/approve")
            ->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'A service with this name already exists',
            ]);

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'pending_review',
        ]);
    }

    public function test_admin_can_reject_service_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'publisher_id' => $this->publisher->id,
            'status' => 'pending_review',
        ]);

        $this->actingAs($this->admin);

        $response = $this->postJson("/api/admin/service-approvals/{$serviceRequest->id}/reject", [
            'rejection_reason' => 'Security concerns.',
            'review_notes' => 'Please add threat model.',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'rejected',
            'reviewed_by' => $this->admin->id,
            'rejection_reason' => 'Security concerns.',
        ]);
    }

    public function test_admin_can_request_modifications(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'publisher_id' => $this->publisher->id,
            'status' => 'pending_review',
        ]);

        $this->actingAs($this->admin);

        $response = $this->postJson("/api/admin/service-approvals/{$serviceRequest->id}/request-modifications", [
            'review_notes' => 'Please add authentication details.',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequest->id,
            'status' => 'needs_modification',
            'reviewed_by' => $this->admin->id,
            'review_notes' => 'Please add authentication details.',
        ]);
    }

    public function test_admin_cannot_reapprove_reviewed_request(): void
    {
        $serviceRequest = ServiceRequest::factory()->create([
            'publisher_id' => $this->publisher->id,
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin);

        $this->postJson("/api/admin/service-approvals/{$serviceRequest->id}/approve", [
            'review_notes' => 'Retry approval',
        ])
            ->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'This service request has already been reviewed',
            ]);
    }
}
