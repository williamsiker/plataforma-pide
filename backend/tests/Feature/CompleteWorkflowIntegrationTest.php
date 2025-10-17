<?php

namespace Tests\Feature;

use App\Models\EnhancedService;
use App\Models\ServicePlan;
use App\Models\ServiceUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class CompleteWorkflowIntegrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $publisher;

    protected User $admin;

    protected User $consumer;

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

        $this->consumer = User::factory()->create([
            'name' => 'Test Consumer',
            'email' => 'consumer@test.com',
        ]);
    }

    /**
     * Test complete workflow: Publisher Request → Admin Approval → Publisher Publication → Consumer Access
     */
    public function test_complete_service_lifecycle_workflow(): void
    {
        // PHASE 1: Publisher submits service request
        $serviceRequestData = [
            'name' => 'Payment Processing API',
            'description' => 'Secure payment processing service for e-commerce applications',
            'url' => 'https://api.payment.example.com/v1',
            'method' => 'POST',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'api_key',
            'auth_config' => ['header' => 'X-API-Key'],
            'documentation' => 'This API provides comprehensive payment processing capabilities including credit card transactions, refunds, and subscription management. The service supports multiple payment gateways and provides detailed transaction reporting.',
            'parameters' => [
                ['name' => 'amount', 'type' => 'decimal', 'required' => true],
                ['name' => 'currency', 'type' => 'string', 'required' => true],
                ['name' => 'card_token', 'type' => 'string', 'required' => true],
            ],
            'responses' => [
                ['status' => 200, 'description' => 'Payment processed successfully'],
                ['status' => 400, 'description' => 'Invalid payment data'],
            ],
            'error_codes' => [
                ['code' => 4001, 'message' => 'Invalid card number'],
                ['code' => 4002, 'message' => 'Insufficient funds'],
            ],
            'validations' => [
                'amount' => 'min:0.01',
                'currency' => 'in:USD,EUR,GBP',
            ],
            'metrics_enabled' => true,
            'metrics_config' => ['track_usage' => true, 'track_errors' => true],
            'has_demo' => true,
            'demo_url' => 'https://demo.payment.example.com',
            'base_price' => 0.02, // 2 cents per transaction
            'pricing_tiers' => [
                ['name' => 'Basic', 'price' => 0.02, 'requests' => 1000],
                ['name' => 'Professional', 'price' => 0.015, 'requests' => 10000],
                ['name' => 'Enterprise', 'price' => 0.01, 'requests' => 100000],
            ],
            'max_requests_per_day' => 10000,
            'max_requests_per_month' => 300000,
            'features' => ['PCI Compliance', 'Fraud Detection', '24/7 Support'],
            'justification' => 'This payment processing service is essential for our e-commerce platform to handle secure transactions and provide a seamless checkout experience for customers.',
            'terms_accepted' => true,
        ];

        // Step 1: Publisher submits request
        $requestResponse = $this->postJson('/api/service-requests', $serviceRequestData);
        $requestResponse->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'name' => 'Payment Processing API',
                    'status' => 'pending_review',
                ],
            ]);

        $serviceRequestId = $requestResponse->json('data.id');

        // Verify service request was created correctly
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequestId,
            'name' => 'Payment Processing API',
            'status' => 'pending_review',
            'publisher_id' => 1,
        ]);

        // PHASE 2: Admin reviews and approves the request
        // Step 2: Admin views pending requests
        $adminViewResponse = $this->getJson('/api/admin/service-requests?status=pending_review');
        $adminViewResponse->assertStatus(200);
        $this->assertGreaterThan(0, $adminViewResponse->json('data.total'));

        // Step 3: Admin approves the request
        $approvalResponse = $this->postJson("/api/admin/service-requests/{$serviceRequestId}/approve", [
            'review_notes' => 'Payment API approved. Technical documentation is comprehensive and meets all security requirements.',
        ]);

        $approvalResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request approved and service created successfully',
            ]);

        $createdServiceId = $approvalResponse->json('data.created_service.id');

        // Verify request status updated and service created
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequestId,
            'status' => 'approved',
            'reviewed_by' => 1,
            'approved_service_id' => $createdServiceId,
        ]);

        $this->assertDatabaseHas('enhanced_services', [
            'id' => $createdServiceId,
            'name' => 'Payment Processing API',
            'status' => 'ready_to_publish',
            'publisher_id' => 1,
            'source_request_id' => $serviceRequestId,
        ]);

        // PHASE 3: Publisher configures and publishes the service
        // Step 4: Publisher views approved services
        $publisherServicesResponse = $this->getJson('/api/services');
        $publisherServicesResponse->assertStatus(200);
        $this->assertEquals(1, $publisherServicesResponse->json('data.total'));

        // Step 5: Publisher configures operational settings
        $operationalConfig = [
            'rate_limits' => [
                'requests_per_minute' => 120,
                'requests_per_hour' => 5000,
                'requests_per_day' => 50000,
            ],
            'access_control' => [
                'allowed_offices' => ['headquarters', 'branch_office_1'],
                'ip_whitelist' => ['10.0.0.0/8', '192.168.1.0/24'],
            ],
            'notification_settings' => [
                'error_alerts' => true,
                'usage_alerts' => true,
            ],
            'monitoring_config' => [
                'health_check_interval' => 60,
                'response_time_threshold' => 2000,
            ],
        ];

        $configResponse = $this->putJson("/api/services/{$createdServiceId}", $operationalConfig);
        $configResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service configuration updated successfully',
            ]);

        // Step 6: Publisher publishes the service
        $publishResponse = $this->postJson("/api/services/{$createdServiceId}/publish", [
            'publication_notes' => 'Payment Processing API is now live and ready for production use',
            'notify_consumers' => true,
        ]);

        $publishResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service published successfully and is now available to consumers',
            ]);

        // Verify service is published
        $this->assertDatabaseHas('enhanced_services', [
            'id' => $createdServiceId,
            'status' => 'published',
            'published_by' => 1,
        ]);

        $service = EnhancedService::find($createdServiceId);
        $this->assertNotNull($service->published_at);
        $this->assertNotNull($service->operational_config);

        // CONSUMER PHASE: Consumer discovers and uses the service
        // Step 7: Consumer browses service catalog
        $catalogResponse = $this->getJson('/api/catalog/services');
        $catalogResponse->assertStatus(200);

        // Step 8: Consumer subscribes to the service (simulated)
        $servicePlan = ServicePlan::create([
            'user_id' => $this->consumer->id,
            'service_id' => $createdServiceId,
            'plan_name' => 'Professional',
            'monthly_price' => 150.00,
            'requests_per_day' => 10000,
            'requests_per_month' => 300000,
            'features_included' => ['API Access', 'Rate Limiting', 'Support'],
            'is_active' => true,
            'subscribed_at' => now(),
            'expires_at' => now()->addMonth(),
        ]);

        // Step 9: Consumer uses the service (simulated usage tracking)
        $serviceUsage = ServiceUsage::create([
            'user_id' => $this->consumer->id,
            'service_id' => $createdServiceId,
            'service_plan_id' => $servicePlan->id,
            'requests_count' => 250,
            'cost' => 5.00,
            'usage_date' => today(),
            'ip_address' => '192.168.1.100',
            'user_agent' => 'ConsumerApp/1.0',
            'status' => 'success',
            'response_time_ms' => 450,
        ]);

        // VERIFICATION: Test the complete workflow end state
        // Verify all relationships and data integrity
        $finalService = EnhancedService::with(['sourceRequest', 'publisher', 'approver', 'publishedBy'])
            ->find($createdServiceId);

        $this->assertEquals('Payment Processing API', $finalService->name);
        $this->assertEquals('published', $finalService->status);
        $this->assertEquals($serviceRequestId, $finalService->source_request_id);
        $this->assertEquals(1, $finalService->publisher_id);
        $this->assertEquals(1, $finalService->approved_by);
        $this->assertEquals(1, $finalService->published_by);

        // Verify usage tracking works
        $totalUsage = $finalService->getTotalUsageToday();
        $this->assertEquals(250, $totalUsage);

        $totalRevenue = $finalService->getTotalRevenueThisMonth();
        $this->assertEquals(5.00, $totalRevenue);

        // Verify consumer subscription
        $this->assertFalse($servicePlan->isExpired());
        $this->assertTrue($servicePlan->is_active);
        $this->assertEquals($this->consumer->id, $servicePlan->user_id);
        $this->assertEquals($createdServiceId, $servicePlan->service_id);

        // Verify usage relationships
        $this->assertEquals($this->consumer->id, $serviceUsage->user_id);
        $this->assertEquals($createdServiceId, $serviceUsage->service_id);
        $this->assertEquals($servicePlan->id, $serviceUsage->service_plan_id);
    }

    /**
     * Test rejection workflow: Publisher Request → Admin Rejection → Publisher Modification → Admin Approval
     */
    public function test_service_rejection_and_modification_workflow(): void
    {
        // Step 1: Publisher submits initial request
        $initialRequestData = [
            'name' => 'Data Analytics API',
            'description' => 'Basic data analytics service',
            'url' => 'https://api.analytics.example.com/v1',
            'method' => 'GET',
            'version' => '1.0.0',
            'requires_auth' => false,
            'auth_type' => 'none',
            'documentation' => 'Basic documentation for data analytics API endpoints and usage.',
            'base_price' => 15.00,
            'max_requests_per_day' => 1000,
            'max_requests_per_month' => 30000,
            'justification' => 'Need analytics service for business reporting.',
            'terms_accepted' => true,
        ];

        $requestResponse = $this->postJson('/api/service-requests', $initialRequestData);
        $requestResponse->assertStatus(201);
        $serviceRequestId = $requestResponse->json('data.id');

        // Step 2: Admin rejects the request
        $rejectionResponse = $this->postJson("/api/admin/service-requests/{$serviceRequestId}/reject", [
            'rejection_reason' => 'Documentation is insufficient. Please provide detailed API specifications, authentication requirements, and comprehensive error handling documentation.',
            'review_notes' => 'The current documentation lacks technical details required for approval. Please update and resubmit.',
        ]);

        $rejectionResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request rejected successfully',
            ]);

        // Verify rejection status
        $this->assertDatabaseHas('service_requests', [
            'id' => $serviceRequestId,
            'status' => 'rejected',
            'reviewed_by' => 1,
        ]);

        // Alternative workflow: Admin requests modifications instead of rejection
        // Create another request for modification workflow
        $modificationRequestData = array_merge($initialRequestData, [
            'name' => 'Enhanced Analytics API',
        ]);

        $modReqResponse = $this->postJson('/api/service-requests', $modificationRequestData);
        $modReqResponse->assertStatus(201);
        $modServiceRequestId = $modReqResponse->json('data.id');

        // Step 3: Admin requests modifications
        $modificationResponse = $this->postJson("/api/admin/service-requests/{$modServiceRequestId}/request-modifications", [
            'review_notes' => 'Please add authentication requirements, expand documentation to include rate limiting details, and provide comprehensive error code documentation.',
        ]);

        $modificationResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Modification request sent to publisher successfully',
            ]);

        // Verify modification status
        $this->assertDatabaseHas('service_requests', [
            'id' => $modServiceRequestId,
            'status' => 'needs_modification',
            'reviewed_by' => 1,
        ]);

        // Step 4: Publisher updates the request
        $updatedRequestData = [
            'name' => 'Enhanced Analytics API',
            'description' => 'Comprehensive data analytics service with advanced reporting capabilities',
            'url' => 'https://api.analytics.example.com/v2',
            'method' => 'GET',
            'version' => '2.0.0',
            'requires_auth' => true,
            'auth_type' => 'oauth',
            'auth_config' => ['scope' => 'analytics:read'],
            'documentation' => 'Comprehensive documentation for the Enhanced Analytics API. This service provides detailed analytics data with OAuth 2.0 authentication. Rate limits: 100 requests/minute, 10,000 requests/day. Error codes: 401 (Unauthorized), 403 (Forbidden), 429 (Rate Limited), 500 (Server Error). Response format: JSON with pagination support.',
            'parameters' => [
                ['name' => 'start_date', 'type' => 'date', 'required' => true],
                ['name' => 'end_date', 'type' => 'date', 'required' => true],
                ['name' => 'metrics', 'type' => 'array', 'required' => false],
            ],
            'error_codes' => [
                ['code' => 401, 'message' => 'Unauthorized access'],
                ['code' => 403, 'message' => 'Forbidden - insufficient permissions'],
                ['code' => 429, 'message' => 'Rate limit exceeded'],
            ],
            'base_price' => 25.00,
            'max_requests_per_day' => 10000,
            'max_requests_per_month' => 300000,
            'justification' => 'Enhanced analytics service with comprehensive reporting capabilities, OAuth security, and detailed documentation as requested by the admin review.',
            'terms_accepted' => true,
        ];

        $updateResponse = $this->putJson("/api/service-requests/{$modServiceRequestId}", $updatedRequestData);
        $updateResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request updated successfully and is pending admin review',
            ]);

        // Verify the request is back to pending status
        $this->assertDatabaseHas('service_requests', [
            'id' => $modServiceRequestId,
            'status' => 'pending_review',
            'reviewed_by' => null, // Reset after update
            'review_notes' => null,
        ]);

        // Step 5: Admin approves the updated request
        $finalApprovalResponse = $this->postJson("/api/admin/service-requests/{$modServiceRequestId}/approve", [
            'review_notes' => 'Enhanced Analytics API approved. All requested improvements have been implemented.',
        ]);

        $finalApprovalResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service request approved and service created successfully',
            ]);

        $approvedServiceId = $finalApprovalResponse->json('data.created_service.id');

        // Verify final approval
        $this->assertDatabaseHas('service_requests', [
            'id' => $modServiceRequestId,
            'status' => 'approved',
            'approved_service_id' => $approvedServiceId,
        ]);

        $this->assertDatabaseHas('enhanced_services', [
            'id' => $approvedServiceId,
            'name' => 'Enhanced Analytics API',
            'status' => 'ready_to_publish',
            'requires_auth' => true,
            'auth_type' => 'oauth',
        ]);
    }

    /**
     * Test service unpublishing and republishing workflow
     */
    public function test_service_unpublish_republish_workflow(): void
    {
        // Create and publish a service
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'name' => 'User Management API',
            'published_at' => now(),
            'published_by' => 1,
        ]);

        // Consumer subscribes to the service
        $servicePlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'is_active' => true,
        ]);

        // Service generates usage
        ServiceUsage::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'service_plan_id' => $servicePlan->id,
            'requests_count' => 500,
            'cost' => 10.00,
            'usage_date' => today(),
        ]);

        // Step 1: Publisher unpublishes the service for maintenance
        $unpublishResponse = $this->postJson("/api/services/{$service->id}/unpublish", [
            'unpublish_reason' => 'Temporary maintenance required to implement security updates and performance improvements',
        ]);

        $unpublishResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service unpublished successfully and removed from consumer access',
            ]);

        // Verify unpublish status
        $this->assertDatabaseHas('enhanced_services', [
            'id' => $service->id,
            'status' => 'ready_to_publish', // Returns to ready state
        ]);

        $service->refresh();
        $this->assertArrayHasKey('unpublish_reason', $service->operational_config);
        $this->assertArrayHasKey('unpublished_at', $service->operational_config);

        // Step 2: Publisher updates configuration for maintenance
        $maintenanceConfig = [
            'rate_limits' => [
                'requests_per_minute' => 150, // Increased from previous limits
                'requests_per_hour' => 6000,
                'requests_per_day' => 100000,
            ],
            'access_control' => [
                'allowed_offices' => ['headquarters', 'branch_office_1', 'branch_office_2'],
                'ip_whitelist' => ['10.0.0.0/8'],
            ],
            'monitoring_config' => [
                'health_check_interval' => 30, // More frequent health checks
                'response_time_threshold' => 1500, // Lower threshold
            ],
        ];

        $configUpdateResponse = $this->putJson("/api/services/{$service->id}", $maintenanceConfig);
        $configUpdateResponse->assertStatus(200);

        // Step 3: Publisher republishes the service
        $republishResponse = $this->postJson("/api/services/{$service->id}/publish", [
            'publication_notes' => 'User Management API is back online with enhanced security and improved performance',
            'notify_consumers' => true,
        ]);

        $republishResponse->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Service published successfully and is now available to consumers',
            ]);

        // Verify republish status
        $this->assertDatabaseHas('enhanced_services', [
            'id' => $service->id,
            'status' => 'published',
        ]);

        // Verify consumer subscription is still active
        $servicePlan->refresh();
        $this->assertTrue($servicePlan->is_active);

        // Verify historical usage data is preserved
        $historicalUsage = ServiceUsage::where('service_id', $service->id)->count();
        $this->assertEquals(1, $historicalUsage);
    }

    /**
     * Test multiple services workflow and consumer management
     */
    public function test_multiple_services_and_consumer_management(): void
    {
        // Create multiple published services
        $paymentService = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'name' => 'Payment API',
            'base_price' => 0.05,
        ]);

        $analyticsService = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'name' => 'Analytics API',
            'base_price' => 20.00,
        ]);

        $userService = EnhancedService::factory()->create([
            'publisher_id' => 2, // Different publisher
            'status' => 'published',
            'name' => 'User Management API',
            'base_price' => 15.00,
        ]);

        // Consumer subscribes to multiple services
        $paymentPlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $paymentService->id,
            'plan_name' => 'Basic Payment',
            'monthly_price' => 50.00,
            'is_active' => true,
        ]);

        $analyticsPlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $analyticsService->id,
            'plan_name' => 'Professional Analytics',
            'monthly_price' => 200.00,
            'is_active' => true,
        ]);

        $userPlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $userService->id,
            'plan_name' => 'Standard User Management',
            'monthly_price' => 100.00,
            'is_active' => true,
        ]);

        // Generate usage for different services
        ServiceUsage::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $paymentService->id,
            'service_plan_id' => $paymentPlan->id,
            'requests_count' => 1000,
            'cost' => 50.00,
            'usage_date' => today(),
        ]);

        ServiceUsage::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $analyticsService->id,
            'service_plan_id' => $analyticsPlan->id,
            'requests_count' => 500,
            'cost' => 100.00,
            'usage_date' => today(),
        ]);

        ServiceUsage::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $userService->id,
            'service_plan_id' => $userPlan->id,
            'requests_count' => 200,
            'cost' => 30.00,
            'usage_date' => today(),
        ]);

        // Verify consumer has access to multiple services
        $consumerPlans = ServicePlan::where('user_id', $this->consumer->id)->get();
        $this->assertCount(3, $consumerPlans);

        // Verify usage tracking across services
        $totalConsumerUsage = ServiceUsage::where('user_id', $this->consumer->id)->count();
        $this->assertEquals(3, $totalConsumerUsage);

        $totalConsumerCost = ServiceUsage::where('user_id', $this->consumer->id)
            ->sum('cost');
        $this->assertEquals(180.00, $totalConsumerCost);

        // Verify publisher revenue tracking
        $publisher1Revenue = EnhancedService::where('publisher_id', 1)
            ->get()
            ->sum(function ($service) {
                return $service->getTotalRevenueThisMonth();
            });
        $this->assertEquals(150.00, $publisher1Revenue); // Payment (50) + Analytics (100)

        $publisher2Revenue = EnhancedService::where('publisher_id', 2)
            ->get()
            ->sum(function ($service) {
                return $service->getTotalRevenueThisMonth();
            });
        $this->assertEquals(30.00, $publisher2Revenue); // User Management (30)

        // Test service performance metrics
        $paymentUsageToday = $paymentService->getTotalUsageToday();
        $analyticsUsageToday = $analyticsService->getTotalUsageToday();
        $userUsageToday = $userService->getTotalUsageToday();

        $this->assertEquals(1000, $paymentUsageToday);
        $this->assertEquals(500, $analyticsUsageToday);
        $this->assertEquals(200, $userUsageToday);

        // Verify service isolation - different publishers can't see each other's data
        $publisher1Services = EnhancedService::where('publisher_id', 1)->count();
        $publisher2Services = EnhancedService::where('publisher_id', 2)->count();

        $this->assertEquals(2, $publisher1Services);
        $this->assertEquals(1, $publisher2Services);
    }

    /**
     * Test complex multi-user scenario with overlapping workflows
     */
    public function test_complex_multi_user_scenario(): void
    {
        // Create additional users for complex scenario
        $secondPublisher = User::factory()->create(['name' => 'Second Publisher']);
        $secondConsumer = User::factory()->create(['name' => 'Second Consumer']);

        // Publisher 1 submits request
        $publisher1RequestData = [
            'name' => 'Email Service API',
            'description' => 'Email delivery and tracking service',
            'url' => 'https://api.email.example.com/v1',
            'method' => 'POST',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'api_key',
            'documentation' => 'Comprehensive email service API documentation with delivery tracking, bounce handling, and analytics capabilities.',
            'base_price' => 0.01,
            'max_requests_per_day' => 50000,
            'max_requests_per_month' => 1500000,
            'justification' => 'Essential email service for customer communications and marketing campaigns.',
            'terms_accepted' => true,
        ];

        $pub1Response = $this->postJson('/api/service-requests', $publisher1RequestData);
        $pub1Response->assertStatus(201);
        $pub1RequestId = $pub1Response->json('data.id');

        // Publisher 2 submits competing request (will be processed by same admin)
        $this->actingAs($secondPublisher);
        $publisher2RequestData = [
            'name' => 'SMS Notification API',
            'description' => 'SMS delivery and verification service',
            'url' => 'https://api.sms.example.com/v1',
            'method' => 'POST',
            'version' => '1.0.0',
            'requires_auth' => true,
            'auth_type' => 'oauth',
            'documentation' => 'SMS service API with delivery confirmation, two-factor authentication support, and global coverage.',
            'base_price' => 0.05,
            'max_requests_per_day' => 10000,
            'max_requests_per_month' => 300000,
            'justification' => 'SMS service for user verification and critical notifications.',
            'terms_accepted' => true,
        ];

        $pub2Response = $this->postJson('/api/service-requests', $publisher2RequestData);
        $pub2Response->assertStatus(201);
        $pub2RequestId = $pub2Response->json('data.id');

        // Reset to default acting user
        $this->actingAs($this->publisher);

        // Admin reviews both requests
        $adminViewResponse = $this->getJson('/api/admin/service-requests');
        $adminViewResponse->assertStatus(200);
        $this->assertEquals(2, $adminViewResponse->json('data.total'));

        // Admin approves Publisher 1's request
        $approval1Response = $this->postJson("/api/admin/service-requests/{$pub1RequestId}/approve", [
            'review_notes' => 'Email API approved - excellent documentation and pricing structure.',
        ]);
        $approval1Response->assertStatus(200);
        $service1Id = $approval1Response->json('data.created_service.id');

        // Admin requests modifications for Publisher 2's request
        $modResponse = $this->postJson("/api/admin/service-requests/{$pub2RequestId}/request-modifications", [
            'review_notes' => 'Please provide more details on data retention policies and add international compliance information.',
        ]);
        $modResponse->assertStatus(200);

        // Publisher 1 publishes their approved service
        $configResponse = $this->putJson("/api/services/{$service1Id}", [
            'rate_limits' => ['requests_per_minute' => 500],
            'access_control' => ['allowed_offices' => ['marketing_dept', 'customer_service']],
        ]);
        $configResponse->assertStatus(200);

        $publishResponse = $this->postJson("/api/services/{$service1Id}/publish", [
            'publication_notes' => 'Email API ready for production use',
        ]);
        $publishResponse->assertStatus(200);

        // Publisher 2 updates their request (acting as second publisher)
        $this->actingAs($secondPublisher);
        $updatedPub2Data = array_merge($publisher2RequestData, [
            'documentation' => 'Enhanced SMS service API documentation including GDPR compliance, data retention policies (30 days), and international regulations compliance for EU, US, and APAC regions.',
            'features' => ['GDPR Compliance', 'International Coverage', '2FA Support'],
        ]);

        $updateResponse = $this->putJson("/api/service-requests/{$pub2RequestId}", $updatedPub2Data);
        $updateResponse->assertStatus(200);

        // Reset to admin context for approval
        $this->actingAs($this->admin);
        $approval2Response = $this->postJson("/api/admin/service-requests/{$pub2RequestId}/approve", [
            'review_notes' => 'SMS API approved after improvements - compliance documentation is now comprehensive.',
        ]);
        $approval2Response->assertStatus(200);
        $service2Id = $approval2Response->json('data.created_service.id');

        // Both consumers subscribe to both services
        $consumer1EmailPlan = ServicePlan::create([
            'user_id' => $this->consumer->id,
            'service_id' => $service1Id,
            'plan_name' => 'Business Email',
            'monthly_price' => 100.00,
            'is_active' => true,
            'subscribed_at' => now(),
            'expires_at' => now()->addMonth(),
        ]);

        $consumer1SmsPlan = ServicePlan::create([
            'user_id' => $this->consumer->id,
            'service_id' => $service2Id,
            'plan_name' => 'Basic SMS',
            'monthly_price' => 50.00,
            'is_active' => true,
            'subscribed_at' => now(),
            'expires_at' => now()->addMonth(),
        ]);

        $consumer2EmailPlan = ServicePlan::create([
            'user_id' => $secondConsumer->id,
            'service_id' => $service1Id,
            'plan_name' => 'Enterprise Email',
            'monthly_price' => 500.00,
            'is_active' => true,
            'subscribed_at' => now(),
            'expires_at' => now()->addMonth(),
        ]);

        // Generate cross-usage patterns
        ServiceUsage::create([
            'user_id' => $this->consumer->id,
            'service_id' => $service1Id,
            'service_plan_id' => $consumer1EmailPlan->id,
            'requests_count' => 1000,
            'cost' => 10.00,
            'usage_date' => today(),
        ]);

        ServiceUsage::create([
            'user_id' => $this->consumer->id,
            'service_id' => $service2Id,
            'service_plan_id' => $consumer1SmsPlan->id,
            'requests_count' => 200,
            'cost' => 10.00,
            'usage_date' => today(),
        ]);

        ServiceUsage::create([
            'user_id' => $secondConsumer->id,
            'service_id' => $service1Id,
            'service_plan_id' => $consumer2EmailPlan->id,
            'requests_count' => 5000,
            'cost' => 50.00,
            'usage_date' => today(),
        ]);

        // Verify final state
        // Check that each publisher can only see their own services
        $this->actingAs($this->publisher);
        $pub1ServicesResponse = $this->getJson('/api/services');
        $this->assertEquals(1, $pub1ServicesResponse->json('data.total'));

        $this->actingAs($secondPublisher);
        $pub2ServicesResponse = $this->getJson('/api/services');
        // Publisher 2's service should be ready_to_publish (not yet published)
        $this->assertEquals(1, $pub2ServicesResponse->json('data.total'));

        // Verify consumer isolation
        $consumer1Plans = ServicePlan::where('user_id', $this->consumer->id)->count();
        $consumer2Plans = ServicePlan::where('user_id', $secondConsumer->id)->count();
        $this->assertEquals(2, $consumer1Plans);
        $this->assertEquals(1, $consumer2Plans);

        // Verify service revenue attribution
        $emailService = EnhancedService::find($service1Id);
        $emailRevenue = $emailService->getTotalRevenueThisMonth();
        $this->assertEquals(60.00, $emailRevenue); // 10 + 50 from both consumers

        $smsService = EnhancedService::find($service2Id);
        $smsRevenue = $smsService->getTotalRevenueThisMonth();
        $this->assertEquals(10.00, $smsRevenue); // Only consumer 1 used it

        // Verify total platform metrics
        $totalServices = EnhancedService::count();
        $totalPlans = ServicePlan::count();
        $totalUsage = ServiceUsage::count();

        $this->assertEquals(2, $totalServices);
        $this->assertEquals(3, $totalPlans);
        $this->assertEquals(3, $totalUsage);
    }
}
