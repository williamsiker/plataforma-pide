<?php

namespace Database\Factories;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceRequestFactory extends Factory
{
    protected $model = ServiceRequest::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company.' API',
            'description' => $this->faker->sentence(10),
            'url' => $this->faker->url,
            'method' => $this->faker->randomElement(['GET', 'POST', 'PUT', 'DELETE', 'PATCH']),
            'version' => $this->faker->randomElement(['1.0.0', '1.1.0', '2.0.0', '2.1.0']),
            'requires_auth' => $this->faker->boolean,
            'auth_type' => $this->faker->randomElement(['none', 'token', 'api_key', 'oauth']),
            'auth_config' => function (array $attributes) {
                if ($attributes['requires_auth']) {
                    return ['header' => 'Authorization', 'type' => 'Bearer'];
                }

                return null;
            },
            'documentation' => $this->faker->paragraphs(3, true).' This comprehensive documentation covers all API endpoints, authentication methods, rate limiting, error handling, and response formats. It includes examples and best practices for integration.',
            'parameters' => [
                ['name' => 'limit', 'type' => 'integer', 'required' => false, 'description' => 'Maximum number of results to return'],
                ['name' => 'offset', 'type' => 'integer', 'required' => false, 'description' => 'Number of results to skip'],
                ['name' => 'sort', 'type' => 'string', 'required' => false, 'description' => 'Field to sort by'],
            ],
            'responses' => [
                ['status' => 200, 'description' => 'Success response with data'],
                ['status' => 400, 'description' => 'Bad request - invalid parameters'],
                ['status' => 401, 'description' => 'Unauthorized - authentication required'],
                ['status' => 429, 'description' => 'Too many requests - rate limit exceeded'],
                ['status' => 500, 'description' => 'Internal server error'],
            ],
            'error_codes' => [
                ['code' => 4001, 'message' => 'Invalid parameter value'],
                ['code' => 4002, 'message' => 'Missing required parameter'],
                ['code' => 4003, 'message' => 'Authentication token expired'],
                ['code' => 4004, 'message' => 'Rate limit exceeded for current plan'],
            ],
            'validations' => [
                'limit' => 'max:100',
                'offset' => 'min:0',
                'sort' => 'in:name,date,price',
            ],
            'metrics_enabled' => $this->faker->boolean,
            'metrics_config' => function (array $attributes) {
                if ($attributes['metrics_enabled']) {
                    return [
                        'track_usage' => true,
                        'track_performance' => true,
                        'track_errors' => true,
                        'retention_days' => 30,
                    ];
                }

                return null;
            },
            'has_demo' => $this->faker->boolean,
            'demo_url' => function (array $attributes) {
                return $attributes['has_demo'] ? $this->faker->url : null;
            },
            'base_price' => $this->faker->randomFloat(2, 0.01, 100.00),
            'pricing_tiers' => [
                ['name' => 'Basic', 'price' => 10.00, 'requests' => 1000, 'features' => ['Standard support']],
                ['name' => 'Professional', 'price' => 25.00, 'requests' => 5000, 'features' => ['Priority support', 'Advanced analytics']],
                ['name' => 'Enterprise', 'price' => 100.00, 'requests' => 50000, 'features' => ['24/7 support', 'Custom integrations', 'SLA guarantee']],
            ],
            'max_requests_per_day' => $this->faker->numberBetween(100, 100000),
            'max_requests_per_month' => function (array $attributes) {
                return $attributes['max_requests_per_day'] * 30;
            },
            'features' => $this->faker->randomElements([
                'Rate limiting', 'Authentication', 'Caching', 'Monitoring',
                'Analytics', 'Webhooks', 'Real-time updates', 'Data export',
                'API versioning', 'SDK support', 'Documentation', 'Support',
            ], $this->faker->numberBetween(2, 6)),
            'justification' => $this->faker->paragraphs(2, true).' This service is essential for our business operations and will provide significant value to our development workflow and customer experience.',
            'terms_accepted' => true,
            'terms_accepted_at' => now(),
            'status' => $this->faker->randomElement(['pending_review', 'approved', 'rejected', 'needs_modification']),
            'publisher_id' => User::factory(),
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_notes' => null,
            'rejection_reason' => null,
            'approved_service_id' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending_review',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_notes' => null,
            'rejection_reason' => null,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'reviewed_by' => User::factory(),
            'reviewed_at' => now(),
            'review_notes' => 'Service request approved after thorough review.',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
            'reviewed_by' => User::factory(),
            'reviewed_at' => now(),
            'review_notes' => 'Service request rejected due to technical concerns.',
            'rejection_reason' => 'The service does not meet our technical standards for security and documentation.',
        ]);
    }

    public function needsModification(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'needs_modification',
            'reviewed_by' => User::factory(),
            'reviewed_at' => now(),
            'review_notes' => 'Please provide additional documentation and improve error handling before resubmission.',
        ]);
    }
}
