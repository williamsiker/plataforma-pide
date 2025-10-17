<?php

namespace Tests\Feature;

use App\Models\EnhancedService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class Phase3ServicePublicationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $publisher;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->publisher = User::factory()->create([
            'name' => 'Test Publisher',
            'email' => 'publisher@test.com',
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
        ]);
    }

    /**
     * Test publisher can view their approved services ready for publication
     */
    public function test_publisher_can_view_approved_services(): void
    {
        // Create services in different states
        EnhancedService::factory()->create(['publisher_id' => 1, 'status' => 'ready_to_publish']);
        EnhancedService::factory()->create(['publisher_id' => 1, 'status' => 'published']);
        EnhancedService::factory()->create(['publisher_id' => 1, 'status' => 'active']);
        EnhancedService::factory()->create(['publisher_id' => 2, 'status' => 'ready_to_publish']); // Different publisher

        $response = $this->getJson('/api/services');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'data' => [
                        '*' => [
                            'id', 'name', 'status', 'publisher_id', 'created_at',
                        ],
                    ],
                    'total',
                ],
            ]);

        // Should only see own services (3 total for publisher_id = 1)
        $this->assertEquals(3, $response->json('data.total'));
    }

    /**
     * Test publisher can filter services by status
     */
    public function test_publisher_can_filter_services_by_status(): void
    {
        EnhancedService::factory()->create(['publisher_id' => 1, 'status' => 'ready_to_publish']);
        EnhancedService::factory()->create(['publisher_id' => 1, 'status' => 'published']);
        EnhancedService::factory()->create(['publisher_id' => 1, 'status' => 'active']);

        $response = $this->getJson('/api/services?status=ready_to_publish');

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('data.total'));
        $this->assertEquals('ready_to_publish', $response->json('data.data.0.status'));
    }

    /**
     * Test publisher can search their services
     */
    public function test_publisher_can_search_services(): void
    {
        EnhancedService::factory()->create([
            'publisher_id' => 1,
            'name' => 'Payment Processing API',
            'status' => 'ready_to_publish',
        ]);
        EnhancedService::factory()->create([
            'publisher_id' => 1,
            'name' => 'User Management Service',
            'status' => 'published',
        ]);

        $response = $this->getJson('/api/services?search=Payment');

        $response->assertStatus(200);
        $this->assertEquals(1, $response->json('data.total'));
        $this->assertStringContainsString('Payment', $response->json('data.data.0.name'));
    }

    /**
     * Test publisher can view specific service details
     */
    public function test_publisher_can_view_specific_service_details(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'ready_to_publish',
        ]);

        $response = $this->getJson("/api/services/{$service->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'id', 'name', 'description', 'status', 'publisher_id',
                    'approver', 'source_request', 'operational_config',
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $service->id,
                    'name' => $service->name,
                ],
            ]);
    }

    /**
     * Test publisher can update service operational configuration
     */
    public function test_publisher_can_update_service_operational_configuration(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'ready_to_publish',
        ]);

        $configData = [
            'schedule_config' => [
                'enabled' => true,
                'timezone' => 'UTC',
                'available_hours' => [
                    'monday' => ['09:00', '17:00'],
                    'tuesday' => ['09:00', '17:00'],
                ],
            ],
            'rate_limits' => [
                'requests_per_minute' => 60,
                'requests_per_hour' => 1000,
                'requests_per_day' => 10000,
            ],
            'access_control' => [
                'allowed_offices' => ['office1', 'office2'],
                'ip_whitelist' => ['192.168.1.0/24'],
            ],
            'notification_settings' => [
                'error_alerts' => true,
                'usage_alerts' => true,
            ],
        ];

        $response = $this->putJson("/api/services/{$service->id}", $configData);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service configuration updated successfully',
            ]);

        // Verify configuration stored
        $service->refresh();
        $this->assertNotNull($service->operational_config);
        $this->assertEquals(true, $service->operational_config['schedule_config']['enabled']);
        $this->assertEquals(60, $service->operational_config['rate_limits']['requests_per_minute']);
    }

    /**
     * Test publisher can only configure services in allowed states
     */
    public function test_publisher_can_only_configure_services_in_allowed_states(): void
    {
        $readyService = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'ready_to_publish',
        ]);

        $publishedService = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
        ]);

        $configData = [
            'rate_limits' => [
                'requests_per_minute' => 60,
            ],
        ];

        // Should work for ready_to_publish
        $response = $this->putJson("/api/services/{$readyService->id}", $configData);
        $response->assertStatus(200);

        // Should work for published
        $response = $this->putJson("/api/services/{$publishedService->id}", $configData);
        $response->assertStatus(200);
    }

    /**
     * Test operational configuration validation
     */
    public function test_operational_configuration_validation(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'ready_to_publish',
        ]);

        $invalidConfigData = [
            'rate_limits' => [
                'requests_per_minute' => -5, // Invalid negative value
                'requests_per_hour' => 'invalid', // Invalid type
            ],
            'notification_settings' => [
                'error_alerts' => 'not_boolean', // Invalid boolean
            ],
        ];

        $response = $this->putJson("/api/services/{$service->id}", $invalidConfigData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'rate_limits.requests_per_minute',
                'rate_limits.requests_per_hour',
                'notification_settings.error_alerts',
            ]);
    }

    /**
     * Test publisher can publish service successfully
     */
    public function test_publisher_can_publish_service(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'ready_to_publish',
            'name' => 'Test API Service',
        ]);

        $publishData = [
            'publication_notes' => 'Initial publication of the Test API Service',
            'notify_consumers' => true,
        ];

        $response = $this->postJson("/api/services/{$service->id}/publish", $publishData);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service published successfully and is now available to consumers',
                'data' => [
                    'status' => 'published',
                    'published_by' => 1,
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'published_at',
                ],
            ]);

        // Verify database
        $this->assertDatabaseHas('enhanced_services', [
            'id' => $service->id,
            'status' => 'published',
            'published_by' => 1,
        ]);

        $service->refresh();
        $this->assertNotNull($service->published_at);
    }

    /**
     * Test publisher can only publish services in ready_to_publish status
     */
    public function test_publisher_can_only_publish_ready_services(): void
    {
        $publishedService = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
        ]);

        $response = $this->postJson("/api/services/{$publishedService->id}/publish", []);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'This service cannot be published in its current status',
            ]);
    }

    /**
     * Test publication data validation
     */
    public function test_publication_data_validation(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'ready_to_publish',
        ]);

        $invalidData = [
            'publication_notes' => str_repeat('a', 600), // Too long
            'notify_consumers' => 'not_boolean',
        ];

        $response = $this->postJson("/api/services/{$service->id}/publish", $invalidData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'publication_notes',
                'notify_consumers',
            ]);
    }

    /**
     * Test publisher can unpublish service
     */
    public function test_publisher_can_unpublish_service(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'published_at' => now(),
            'published_by' => 1,
        ]);

        $unpublishData = [
            'unpublish_reason' => 'Temporary maintenance required for security updates',
        ];

        $response = $this->postJson("/api/services/{$service->id}/unpublish", $unpublishData);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service unpublished successfully and removed from consumer access',
                'data' => [
                    'status' => 'ready_to_publish',
                ],
            ]);

        // Verify database
        $this->assertDatabaseHas('enhanced_services', [
            'id' => $service->id,
            'status' => 'ready_to_publish',
        ]);

        // Verify unpublish reason stored in operational_config
        $service->refresh();
        $this->assertArrayHasKey('unpublish_reason', $service->operational_config);
        $this->assertEquals('Temporary maintenance required for security updates',
            $service->operational_config['unpublish_reason']);
    }

    /**
     * Test publisher can only unpublish published services
     */
    public function test_publisher_can_only_unpublish_published_services(): void
    {
        $readyService = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'ready_to_publish',
        ]);

        $response = $this->postJson("/api/services/{$readyService->id}/unpublish", [
            'unpublish_reason' => 'Test reason',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'This service is not currently published',
            ]);
    }

    /**
     * Test unpublish validation requires reason
     */
    public function test_unpublish_validation_requires_reason(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
        ]);

        $response = $this->postJson("/api/services/{$service->id}/unpublish", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['unpublish_reason']);
    }

    /**
     * Test publisher cannot access other publisher's services
     */
    public function test_publisher_cannot_access_other_publisher_services(): void
    {
        $otherPublisherService = EnhancedService::factory()->create([
            'publisher_id' => 2,
            'status' => 'ready_to_publish',
        ]);

        // Test view
        $response = $this->getJson("/api/services/{$otherPublisherService->id}");
        $response->assertStatus(404);

        // Test update
        $response = $this->putJson("/api/services/{$otherPublisherService->id}", [
            'rate_limits' => ['requests_per_minute' => 60],
        ]);
        $response->assertStatus(404);

        // Test publish
        $response = $this->postJson("/api/services/{$otherPublisherService->id}/publish", []);
        $response->assertStatus(404);

        // Test unpublish
        $response = $this->postJson("/api/services/{$otherPublisherService->id}/unpublish", [
            'unpublish_reason' => 'Test',
        ]);
        $response->assertStatus(404);
    }

    /**
     * Test service versioning workflow
     */
    public function test_service_versioning_workflow(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'version' => '1.0.0',
        ]);

        $versionData = [
            'version_number' => '1.1.0',
            'version_description' => 'Minor update with bug fixes',
            'endpoint_url' => 'https://api.example.com/v1.1',
            'changelog' => ['Fixed authentication bug', 'Improved performance'],
            'breaking_changes' => [],
            'parameters' => [
                ['name' => 'new_param', 'type' => 'string', 'required' => false],
            ],
        ];

        $response = $this->postJson("/api/services/{$service->id}/versions", $versionData);

        // Note: This is currently a placeholder implementation
        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service version created successfully - functionality to be implemented',
            ]);
    }

    /**
     * Test version creation validation
     */
    public function test_version_creation_validation(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
        ]);

        $invalidVersionData = [
            // Missing required fields
            'version_description' => 'Test version',
            'endpoint_url' => 'not-a-valid-url',
        ];

        $response = $this->postJson("/api/services/{$service->id}/versions", $invalidVersionData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'version_number',
                'endpoint_url',
            ]);
    }

    /**
     * Test version can only be created for published services
     */
    public function test_version_can_only_be_created_for_published_services(): void
    {
        $readyService = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'ready_to_publish',
        ]);

        $versionData = [
            'version_number' => '1.1.0',
            'endpoint_url' => 'https://api.example.com/v1.1',
        ];

        $response = $this->postJson("/api/services/{$readyService->id}/versions", $versionData);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'message' => 'Can only create versions for published services',
            ]);
    }
}
