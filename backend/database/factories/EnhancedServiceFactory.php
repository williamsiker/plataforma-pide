<?php

namespace Database\Factories;

use App\Models\EnhancedService;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EnhancedServiceFactory extends Factory
{
    protected $model = EnhancedService::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company.' Service',
            'description' => $this->faker->sentence(8),
            'url' => $this->faker->url,
            'method' => $this->faker->randomElement(['GET', 'POST', 'PUT', 'DELETE', 'PATCH']),
            'status' => $this->faker->randomElement(['ready_to_publish', 'published', 'active']),
            'version' => $this->faker->randomElement(['1.0.0', '1.1.0', '2.0.0', '2.1.0']),
            'publisher_id' => User::factory(),
            'source_request_id' => ServiceRequest::factory(),
            'requires_auth' => $this->faker->boolean,
            'auth_type' => $this->faker->randomElement(['none', 'token', 'api_key', 'oauth']),
            'auth_config' => function (array $attributes) {
                if ($attributes['requires_auth']) {
                    return ['header' => 'Authorization', 'type' => 'Bearer'];
                }

                return null;
            },
            'documentation' => $this->faker->paragraphs(3, true).' This service provides comprehensive functionality with detailed API documentation, examples, and integration guides.',
            'parameters' => [
                ['name' => 'id', 'type' => 'integer', 'required' => true, 'description' => 'Unique identifier'],
                ['name' => 'limit', 'type' => 'integer', 'required' => false, 'description' => 'Maximum results per page'],
                ['name' => 'page', 'type' => 'integer', 'required' => false, 'description' => 'Page number for pagination'],
            ],
            'responses' => [
                ['status' => 200, 'description' => 'Success response'],
                ['status' => 404, 'description' => 'Resource not found'],
                ['status' => 422, 'description' => 'Validation error'],
                ['status' => 500, 'description' => 'Server error'],
            ],
            'error_codes' => [
                ['code' => 1001, 'message' => 'Resource not found'],
                ['code' => 1002, 'message' => 'Invalid input data'],
                ['code' => 1003, 'message' => 'Permission denied'],
                ['code' => 1004, 'message' => 'Service temporarily unavailable'],
            ],
            'validations' => [
                'id' => 'required|integer|min:1',
                'limit' => 'integer|max:100',
                'page' => 'integer|min:1',
            ],
            'metrics_enabled' => $this->faker->boolean,
            'metrics_config' => function (array $attributes) {
                if ($attributes['metrics_enabled']) {
                    return [
                        'track_usage' => true,
                        'track_performance' => true,
                        'track_errors' => true,
                        'alerts_enabled' => true,
                    ];
                }

                return null;
            },
            'has_demo' => $this->faker->boolean,
            'demo_url' => function (array $attributes) {
                return $attributes['has_demo'] ? $this->faker->url : null;
            },
            'base_price' => $this->faker->randomFloat(2, 0.01, 50.00),
            'pricing_tiers' => [
                ['name' => 'Starter', 'price' => 5.00, 'requests' => 500, 'features' => ['Basic API access']],
                ['name' => 'Business', 'price' => 20.00, 'requests' => 2500, 'features' => ['API access', 'Email support']],
                ['name' => 'Enterprise', 'price' => 75.00, 'requests' => 25000, 'features' => ['Full API access', 'Priority support', 'Custom features']],
            ],
            'max_requests_per_day' => $this->faker->numberBetween(500, 50000),
            'max_requests_per_month' => function (array $attributes) {
                return $attributes['max_requests_per_day'] * 30;
            },
            'features' => $this->faker->randomElements([
                'REST API', 'GraphQL', 'Webhooks', 'Real-time events',
                'Data export', 'Custom fields', 'Third-party integrations',
                'Advanced analytics', 'Multi-language support', 'Mobile SDKs',
            ], $this->faker->numberBetween(2, 5)),
            'approved_by' => User::factory(),
            'approved_at' => now(),
            'approval_notes' => 'Service approved after meeting all technical and business requirements.',
            'terms_accepted' => true,
            'terms_accepted_at' => now(),
            'published_at' => null,
            'published_by' => null,
            'operational_config' => null,
        ];
    }

    public function readyToPublish(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'ready_to_publish',
            'published_at' => null,
            'published_by' => null,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
            'published_at' => now(),
            'published_by' => $attributes['publisher_id'] ?? User::factory(),
            'operational_config' => [
                'rate_limits' => [
                    'requests_per_minute' => 100,
                    'requests_per_hour' => 2000,
                    'requests_per_day' => 10000,
                ],
                'access_control' => [
                    'allowed_offices' => ['main_office', 'branch_office'],
                    'ip_whitelist' => ['192.168.1.0/24'],
                ],
                'notification_settings' => [
                    'error_alerts' => true,
                    'usage_alerts' => true,
                ],
                'configured_at' => now()->toISOString(),
                'configured_by' => $attributes['publisher_id'] ?? 1,
            ],
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'published_at' => now()->subDays(10),
            'published_by' => $attributes['publisher_id'] ?? User::factory(),
            'operational_config' => [
                'rate_limits' => [
                    'requests_per_minute' => 150,
                    'requests_per_hour' => 3000,
                    'requests_per_day' => 20000,
                ],
                'access_control' => [
                    'allowed_offices' => ['main_office', 'branch_office', 'remote_office'],
                    'ip_whitelist' => ['0.0.0.0/0'], // Allow all IPs for active services
                ],
                'notification_settings' => [
                    'error_alerts' => true,
                    'usage_alerts' => true,
                    'performance_alerts' => true,
                ],
                'monitoring_config' => [
                    'health_check_interval' => 30,
                    'response_time_threshold' => 1000,
                ],
                'configured_at' => now()->subDays(10)->toISOString(),
                'configured_by' => $attributes['publisher_id'] ?? 1,
            ],
        ]);
    }

    public function withOperationalConfig(): static
    {
        return $this->state(fn (array $attributes) => [
            'operational_config' => [
                'schedule_config' => [
                    'enabled' => true,
                    'timezone' => 'UTC',
                    'available_hours' => [
                        'monday' => ['09:00', '17:00'],
                        'tuesday' => ['09:00', '17:00'],
                        'wednesday' => ['09:00', '17:00'],
                        'thursday' => ['09:00', '17:00'],
                        'friday' => ['09:00', '17:00'],
                    ],
                ],
                'rate_limits' => [
                    'requests_per_minute' => $this->faker->numberBetween(50, 500),
                    'requests_per_hour' => $this->faker->numberBetween(1000, 10000),
                    'requests_per_day' => $this->faker->numberBetween(5000, 100000),
                ],
                'access_control' => [
                    'allowed_offices' => $this->faker->randomElements([
                        'headquarters', 'branch_office_1', 'branch_office_2',
                        'remote_office', 'partner_office', 'development_office',
                    ], $this->faker->numberBetween(1, 4)),
                    'blocked_offices' => [],
                    'ip_whitelist' => [
                        '192.168.1.0/24',
                        '10.0.0.0/8',
                    ],
                ],
                'notification_settings' => [
                    'error_alerts' => $this->faker->boolean,
                    'usage_alerts' => $this->faker->boolean,
                    'performance_alerts' => $this->faker->boolean,
                    'maintenance_alerts' => true,
                ],
                'monitoring_config' => [
                    'health_check_enabled' => true,
                    'health_check_interval' => $this->faker->randomElement([30, 60, 300]),
                    'response_time_threshold' => $this->faker->randomElement([500, 1000, 2000, 5000]),
                    'error_rate_threshold' => 5.0,
                ],
                'configured_at' => now()->toISOString(),
                'configured_by' => $attributes['publisher_id'] ?? 1,
            ],
        ]);
    }
}
