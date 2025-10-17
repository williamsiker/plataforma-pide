<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServicePlan;
use App\Models\ServiceUsage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceUsageFactory extends Factory
{
    protected $model = ServiceUsage::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'service_id' => Service::factory(),
            'service_plan_id' => ServicePlan::factory(),
            'requests_count' => $this->faker->numberBetween(1, 1000),
            'cost' => function (array $attributes) {
                // Calculate cost based on requests count
                return round($attributes['requests_count'] * $this->faker->randomFloat(4, 0.001, 0.1), 2);
            },
            'metadata' => function () {
                return [
                    'endpoint' => $this->faker->randomElement([
                        '/api/users', '/api/orders', '/api/products', '/api/analytics',
                        '/api/payments', '/api/notifications', '/api/reports',
                    ]),
                    'method' => $this->faker->randomElement(['GET', 'POST', 'PUT', 'DELETE']),
                    'user_agent' => $this->faker->userAgent,
                    'response_size' => $this->faker->numberBetween(100, 10000),
                    'cache_hit' => $this->faker->boolean(30), // 30% cache hit rate
                ];
            },
            'usage_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'ip_address' => $this->faker->ipv4,
            'user_agent' => $this->faker->userAgent,
            'status' => $this->faker->randomElement(['success', 'error', 'timeout', 'rate_limited']),
            'response_time_ms' => function (array $attributes) {
                if ($attributes['status'] === 'success') {
                    return $this->faker->numberBetween(50, 2000);
                } elseif ($attributes['status'] === 'timeout') {
                    return $this->faker->numberBetween(5000, 30000);
                } else {
                    return $this->faker->numberBetween(100, 1000);
                }
            },
        ];
    }

    public function successful(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'success',
            'response_time_ms' => $this->faker->numberBetween(50, 1500),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'error',
            'response_time_ms' => $this->faker->numberBetween(100, 1000),
            'cost' => 0, // No charge for failed requests
        ]);
    }

    public function timeout(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'timeout',
            'response_time_ms' => $this->faker->numberBetween(5000, 30000),
            'cost' => 0, // No charge for timeouts
        ]);
    }

    public function rateLimited(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rate_limited',
            'response_time_ms' => $this->faker->numberBetween(10, 100),
            'cost' => 0, // No charge for rate limited requests
        ]);
    }

    public function today(): static
    {
        return $this->state(fn (array $attributes) => [
            'usage_date' => today(),
        ]);
    }

    public function thisMonth(): static
    {
        return $this->state(fn (array $attributes) => [
            'usage_date' => $this->faker->dateTimeBetween(now()->startOfMonth(), now()),
        ]);
    }

    public function highVolume(): static
    {
        return $this->state(fn (array $attributes) => [
            'requests_count' => $this->faker->numberBetween(1000, 10000),
            'cost' => function (array $attributes) {
                return round($attributes['requests_count'] * 0.01, 2);
            },
        ]);
    }

    public function lowVolume(): static
    {
        return $this->state(fn (array $attributes) => [
            'requests_count' => $this->faker->numberBetween(1, 50),
            'cost' => function (array $attributes) {
                return round($attributes['requests_count'] * 0.05, 2);
            },
        ]);
    }
}
