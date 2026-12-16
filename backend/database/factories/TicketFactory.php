<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Organization;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'number' => fake()->unique()->numberBetween(1, 999999),
            'customer_id' => Customer::factory(),
            'department_id' => null,
            'category_id' => null,
            'assigned_to' => null,
            'subject' => fake()->sentence(6),
            'status' => fake()->randomElement([
                'open', 'in_progress', 'waiting_customer', 'resolved', 'closed',
            ]),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'urgent']),
            'source' => fake()->randomElement(['portal', 'email', 'api']),
        ];
    }
}
