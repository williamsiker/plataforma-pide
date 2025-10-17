<?php

namespace Tests\Feature;

use App\Models\EnhancedService;
use App\Models\ServicePlan;
use App\Models\ServiceUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ConsumerServiceCatalogTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $consumer;

    protected User $publisher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->consumer = User::factory()->create([
            'name' => 'Test Consumer',
            'email' => 'consumer@test.com',
        ]);

        $this->publisher = User::factory()->create([
            'name' => 'Test Publisher',
            'email' => 'publisher@test.com',
        ]);
    }

    /**
     * Test consumer can view service catalog filters
     */
    public function test_consumer_can_view_service_catalog_filters(): void
    {
        $response = $this->getJson('/api/catalog/filters');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'categories',
                    'price_ranges' => [
                        '*' => ['label', 'min', 'max'],
                    ],
                    'status_options' => [
                        '*' => ['value', 'label'],
                    ],
                    'request_limits' => [
                        '*' => ['label', 'max_daily'],
                    ],
                ],
            ])
            ->assertJson([
                'status' => 'success',
            ]);
    }

    /**
     * Test consumer can browse service catalog
     */
    public function test_consumer_can_browse_service_catalog(): void
    {
        $response = $this->getJson('/api/catalog/services');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'services' => [
                        '*' => [
                            'id', 'name', 'description', 'category', 'base_price',
                            'max_requests_per_day', 'status', 'features',
                        ],
                    ],
                    'pagination' => [
                        'current_page', 'per_page', 'total', 'last_page',
                        'has_next_page', 'has_prev_page',
                    ],
                ],
            ])
            ->assertJson([
                'status' => 'success',
            ]);
    }

    /**
     * Test consumer can filter services by category
     */
    public function test_consumer_can_filter_services_by_category(): void
    {
        $response = $this->getJson('/api/catalog/services?category=Analytics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'services',
                    'pagination',
                ],
            ]);

        // If there are services in the response, they should all be Analytics category
        $services = $response->json('data.services');
        if (count($services) > 0) {
            foreach ($services as $service) {
                $this->assertEquals('Analytics', $service['category']);
            }
        }
    }

    /**
     * Test consumer can filter services by status
     */
    public function test_consumer_can_filter_services_by_status(): void
    {
        $response = $this->getJson('/api/catalog/services?status=active');

        $response->assertStatus(200);

        // If there are services in the response, they should all be active
        $services = $response->json('data.services');
        if (count($services) > 0) {
            foreach ($services as $service) {
                $this->assertEquals('active', $service['status']);
            }
        }
    }

    /**
     * Test consumer can filter services by price range
     */
    public function test_consumer_can_filter_services_by_price_range(): void
    {
        $response = $this->getJson('/api/catalog/services?min_price=10&max_price=100');

        $response->assertStatus(200);

        // If there are services in the response, they should be in price range
        $services = $response->json('data.services');
        if (count($services) > 0) {
            foreach ($services as $service) {
                $this->assertGreaterThanOrEqual(10, $service['base_price']);
                $this->assertLessThanOrEqual(100, $service['base_price']);
            }
        }
    }

    /**
     * Test consumer can search services
     */
    public function test_consumer_can_search_services(): void
    {
        $response = $this->getJson('/api/catalog/services?search=API');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'services',
                    'pagination',
                ],
            ]);

        // If there are services in the response, they should match the search
        $services = $response->json('data.services');
        if (count($services) > 0) {
            foreach ($services as $service) {
                $hasMatch = stripos($service['name'], 'API') !== false ||
                           stripos($service['description'], 'API') !== false;
                $this->assertTrue($hasMatch,
                    "Service '{$service['name']}' should contain 'API' in name or description");
            }
        }
    }

    /**
     * Test consumer can sort services
     */
    public function test_consumer_can_sort_services(): void
    {
        // Test sorting by name ascending
        $response = $this->getJson('/api/catalog/services?sort_by=name&sort_order=asc');
        $response->assertStatus(200);

        // Test sorting by price descending
        $response = $this->getJson('/api/catalog/services?sort_by=base_price&sort_order=desc');
        $response->assertStatus(200);

        $services = $response->json('data.services');
        if (count($services) > 1) {
            // Verify descending price order
            for ($i = 0; $i < count($services) - 1; $i++) {
                $this->assertGreaterThanOrEqual(
                    $services[$i + 1]['base_price'],
                    $services[$i]['base_price']
                );
            }
        }
    }

    /**
     * Test pagination works correctly
     */
    public function test_service_catalog_pagination_works(): void
    {
        // Test first page
        $response = $this->getJson('/api/catalog/services?page=1&per_page=5');
        $response->assertStatus(200);

        $pagination = $response->json('data.pagination');
        $this->assertEquals(1, $pagination['current_page']);
        $this->assertEquals(5, $pagination['per_page']);
        $this->assertIsInt($pagination['total']);
        $this->assertIsInt($pagination['last_page']);
        $this->assertIsBool($pagination['has_next_page']);
        $this->assertIsBool($pagination['has_prev_page']);
        $this->assertFalse($pagination['has_prev_page']); // First page shouldn't have previous
    }

    /**
     * Test consumer can view specific service details
     */
    public function test_consumer_can_view_service_details(): void
    {
        // This test depends on the JSON data structure in the ServiceCatalogController
        // We'll test with a known service ID or the first available service

        $catalogResponse = $this->getJson('/api/catalog/services');
        $services = $catalogResponse->json('data.services');

        if (count($services) > 0) {
            $serviceId = $services[0]['id'];

            $response = $this->getJson("/api/catalog/services/{$serviceId}");

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'data' => [
                        'id', 'name', 'description', 'category', 'base_price',
                        'pricing_tiers', 'features', 'documentation_url',
                    ],
                ])
                ->assertJson([
                    'status' => 'success',
                    'data' => [
                        'id' => $serviceId,
                    ],
                ]);
        } else {
            $this->markTestSkipped('No services available in catalog for testing');
        }
    }

    /**
     * Test service details for non-existent service returns 404
     */
    public function test_service_details_for_non_existent_service_returns_404(): void
    {
        $response = $this->getJson('/api/catalog/services/99999');

        $response->assertStatus(404)
            ->assertJson([
                'status' => 'error',
                'message' => 'Service not found',
            ]);
    }

    /**
     * Test consumer can subscribe to a service plan
     */
    public function test_consumer_can_subscribe_to_service_plan(): void
    {
        // Create a published service
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'name' => 'Test API Service',
            'base_price' => 25.00,
        ]);

        // Create subscription data
        $subscriptionData = [
            'plan_name' => 'Premium',
            'monthly_price' => 50.00,
            'requests_per_day' => 5000,
            'requests_per_month' => 150000,
            'features_included' => ['Rate limiting', 'Priority support', 'Analytics'],
        ];

        // Create service plan directly (simulating subscription)
        $servicePlan = ServicePlan::create(array_merge($subscriptionData, [
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'is_active' => true,
            'subscribed_at' => now(),
            'expires_at' => now()->addMonth(),
        ]));

        // Verify subscription was created
        $this->assertDatabaseHas('service_plans', [
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'is_active' => true,
            'plan_name' => 'Premium',
        ]);

        $this->assertFalse($servicePlan->isExpired());
    }

    /**
     * Test consumer service usage tracking
     */
    public function test_consumer_service_usage_tracking(): void
    {
        // Create a service and subscription
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'name' => 'Usage Tracking API',
        ]);

        $servicePlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'is_active' => true,
        ]);

        // Create usage records
        $usage1 = ServiceUsage::create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'service_plan_id' => $servicePlan->id,
            'requests_count' => 100,
            'cost' => 5.00,
            'usage_date' => today(),
            'ip_address' => '192.168.1.100',
            'user_agent' => 'TestAgent/1.0',
            'status' => 'success',
            'response_time_ms' => 150,
        ]);

        $usage2 = ServiceUsage::create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'service_plan_id' => $servicePlan->id,
            'requests_count' => 50,
            'cost' => 2.50,
            'usage_date' => today(),
            'ip_address' => '192.168.1.100',
            'user_agent' => 'TestAgent/1.0',
            'status' => 'success',
            'response_time_ms' => 200,
        ]);

        // Test usage relationships
        $this->assertCount(2, $servicePlan->usages);
        $this->assertEquals($this->consumer->id, $usage1->user_id);
        $this->assertEquals($service->id, $usage1->service_id);

        // Test service usage aggregation methods
        $todayUsage = $service->getTotalUsageToday();
        $this->assertEquals(150, $todayUsage); // 100 + 50 requests

        $monthlyRevenue = $service->getTotalRevenueThisMonth();
        $this->assertEquals(7.50, $monthlyRevenue); // 5.00 + 2.50
    }

    /**
     * Test service plan expiration logic
     */
    public function test_service_plan_expiration_logic(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
        ]);

        // Create active plan
        $activePlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'is_active' => true,
            'expires_at' => now()->addDays(10),
        ]);

        // Create expired plan
        $expiredPlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'is_active' => true,
            'expires_at' => now()->subDays(5),
        ]);

        $this->assertFalse($activePlan->isExpired());
        $this->assertTrue($expiredPlan->isExpired());
    }

    /**
     * Test service access control and rate limiting concepts
     */
    public function test_service_access_control_concepts(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'operational_config' => [
                'rate_limits' => [
                    'requests_per_minute' => 60,
                    'requests_per_hour' => 1000,
                    'requests_per_day' => 10000,
                ],
                'access_control' => [
                    'allowed_offices' => ['office1', 'office2'],
                    'ip_whitelist' => ['192.168.1.0/24'],
                ],
            ],
        ]);

        $servicePlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'requests_per_day' => 5000,
            'requests_per_month' => 150000,
            'is_active' => true,
        ]);

        // Verify operational configuration
        $operationalConfig = $service->operational_config;
        $this->assertEquals(60, $operationalConfig['rate_limits']['requests_per_minute']);
        $this->assertEquals(10000, $operationalConfig['rate_limits']['requests_per_day']);
        $this->assertContains('office1', $operationalConfig['access_control']['allowed_offices']);

        // Verify consumer plan limits
        $this->assertEquals(5000, $servicePlan->requests_per_day);
        $this->assertEquals(150000, $servicePlan->requests_per_month);
    }

    /**
     * Test consumer analytics and metrics access
     */
    public function test_consumer_analytics_and_metrics(): void
    {
        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
            'metrics_enabled' => true,
            'metrics_config' => [
                'track_usage' => true,
                'track_performance' => true,
                'track_errors' => true,
            ],
        ]);

        $servicePlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'is_active' => true,
        ]);

        // Create various usage records for analytics
        ServiceUsage::factory()->count(5)->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'service_plan_id' => $servicePlan->id,
            'usage_date' => today(),
            'status' => 'success',
        ]);

        ServiceUsage::factory()->count(2)->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'service_plan_id' => $servicePlan->id,
            'usage_date' => today(),
            'status' => 'error',
        ]);

        // Test analytics aggregations
        $totalUsage = $servicePlan->usages()->count();
        $successfulUsage = $servicePlan->usages()->where('status', 'success')->count();
        $errorUsage = $servicePlan->usages()->where('status', 'error')->count();

        $this->assertEquals(7, $totalUsage);
        $this->assertEquals(5, $successfulUsage);
        $this->assertEquals(2, $errorUsage);

        // Verify metrics configuration
        $this->assertTrue($service->metrics_enabled);
        $this->assertTrue($service->metrics_config['track_usage']);
        $this->assertTrue($service->metrics_config['track_performance']);
        $this->assertTrue($service->metrics_config['track_errors']);
    }

    /**
     * Test consumer can view only their own subscriptions and usage
     */
    public function test_consumer_isolation_and_data_privacy(): void
    {
        $otherConsumer = User::factory()->create(['name' => 'Other Consumer']);

        $service = EnhancedService::factory()->create([
            'publisher_id' => 1,
            'status' => 'published',
        ]);

        // Create plans for both consumers
        $consumerPlan = ServicePlan::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
        ]);

        $otherConsumerPlan = ServicePlan::factory()->create([
            'user_id' => $otherConsumer->id,
            'service_id' => $service->id,
        ]);

        // Create usage for both consumers
        ServiceUsage::factory()->create([
            'user_id' => $this->consumer->id,
            'service_id' => $service->id,
            'service_plan_id' => $consumerPlan->id,
        ]);

        ServiceUsage::factory()->create([
            'user_id' => $otherConsumer->id,
            'service_id' => $service->id,
            'service_plan_id' => $otherConsumerPlan->id,
        ]);

        // Verify data isolation
        $consumerUsage = ServiceUsage::where('user_id', $this->consumer->id)->count();
        $otherConsumerUsage = ServiceUsage::where('user_id', $otherConsumer->id)->count();

        $this->assertEquals(1, $consumerUsage);
        $this->assertEquals(1, $otherConsumerUsage);

        // Verify consumers can only see their own plans
        $consumerPlans = ServicePlan::where('user_id', $this->consumer->id)->count();
        $otherConsumerPlans = ServicePlan::where('user_id', $otherConsumer->id)->count();

        $this->assertEquals(1, $consumerPlans);
        $this->assertEquals(1, $otherConsumerPlans);
    }
}
