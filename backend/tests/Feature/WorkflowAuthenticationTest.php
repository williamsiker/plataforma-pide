<?php

namespace Tests\Feature;

use App\Models\EnhancedService;
use App\Models\ServiceRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_publisher_service_request_routes_require_authentication(): void
    {
        $serviceRequest = ServiceRequest::factory()->pending()->create();

        $this->getJson('/api/service-requests')
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->postJson('/api/service-requests', [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->getJson("/api/service-requests/{$serviceRequest->id}")
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->putJson("/api/service-requests/{$serviceRequest->id}", [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->deleteJson("/api/service-requests/{$serviceRequest->id}")
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);
    }

    public function test_admin_service_approval_routes_require_authentication(): void
    {
        $serviceRequest = ServiceRequest::factory()->pending()->create();

        $this->getJson('/api/admin/service-approvals')
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for admin actions',
            ]);

        $this->getJson('/api/admin/service-approvals/pending-count')
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for admin actions',
            ]);

        $this->getJson("/api/admin/service-approvals/{$serviceRequest->id}")
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for admin actions',
            ]);

        $this->postJson("/api/admin/service-approvals/{$serviceRequest->id}/approve", [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for admin actions',
            ]);

        $this->postJson("/api/admin/service-approvals/{$serviceRequest->id}/reject", [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for admin actions',
            ]);

        $this->postJson("/api/admin/service-approvals/{$serviceRequest->id}/request-modifications", [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for admin actions',
            ]);
    }

    public function test_publisher_service_management_routes_require_authentication(): void
    {
        $service = EnhancedService::factory()->published()->create();

        $this->getJson('/api/services')
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->getJson("/api/services/{$service->id}")
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->putJson("/api/services/{$service->id}", [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->postJson("/api/services/{$service->id}/publish", [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->postJson("/api/services/{$service->id}/unpublish", [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);

        $this->postJson("/api/services/{$service->id}/versions", [])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Authentication required for publisher actions',
            ]);
    }
}
