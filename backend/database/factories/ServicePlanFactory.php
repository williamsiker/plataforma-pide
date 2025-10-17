<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServicePlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ServicePlanFactory extends Factory
{
    protected $model = ServicePlan::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'service_id' => Service::factory(),
            'plan_name' => $this->faker->randomElement([
                'Starter', 'Basic', 'Professional', 'Business', 'Premium', 'Enterprise',
            ]),
            'monthly_price' => $this->faker->randomFloat(2, 5.00, 500.00),
            'requests_per_day' => $this->faker->numberBetween(100, 100000),
            'requests_per_month' => function (array $attributes) {
                return $attributes['requests_per_day'] * 30;
            },
            'features_included' => $this->faker->randomElements([
                'API Access', 'Email Support', 'Priority Support', '24/7 Support',
                'Advanced Analytics', 'Custom Integrations', 'SLA Guarantee',
                'Dedicated Account Manager', 'Custom Rate Limits', 'White-label Options',
            ], $this->faker->numberBetween(1, 5)),
            'is_active' => $this->faker->boolean(80), // 80% chance of being active
            'subscribed_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'expires_at' => function (array $attributes) {
                return $attributes['subscribed_at']->modify('+1 month');
            },
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'subscribed_at' => now()->subDays($this->faker->numberBetween(1, 30)),
            'expires_at' => now()->addDays($this->faker->numberBetween(1, 30)),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
            'subscribed_at' => now()->subMonths(2),
            'expires_at' => now()->subDays($this->faker->numberBetween(1, 30)),
        ]);
    }

    public function starter(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan_name' => 'Starter',
            'monthly_price' => 9.99,
            'requests_per_day' => 1000,
            'requests_per_month' => 30000,
            'features_included' => ['API Access', 'Email Support'],
        ]);
    }

    public function professional(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan_name' => 'Professional',
            'monthly_price' => 29.99,
            'requests_per_day' => 5000,
            'requests_per_month' => 150000,
            'features_included' => ['API Access', 'Priority Support', 'Advanced Analytics'],
        ]);
    }

    public function enterprise(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan_name' => 'Enterprise',
            'monthly_price' => 199.99,
            'requests_per_day' => 50000,
            'requests_per_month' => 1500000,
            'features_included' => [
                'API Access', '24/7 Support', 'Advanced Analytics',
                'Custom Integrations', 'SLA Guarantee', 'Dedicated Account Manager',
            ],
        ]);
    }
}
