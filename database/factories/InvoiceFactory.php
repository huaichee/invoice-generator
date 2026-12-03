<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issueDate = fake()->dateTimeBetween('-1 year');

        return [
            'user_id' => User::factory(),
            'number' => 'INV-'.fake()->unique()->numerify('#####'),
            'issue_date' => $issueDate,
            'due_date' => (clone $issueDate)->modify('+30 days'),
            'currency' => 'USD',
            'from_name' => fake()->company(),
            'from_details' => fake()->address(),
            'bill_to_name' => fake()->company(),
            'bill_to_details' => fake()->address(),
            'tax_rate' => '0.00',
            'notes' => null,
        ];
    }

    /**
     * Give the invoice the given number of line items.
     */
    public function withItems(int $count = 2): static
    {
        return $this->has(
            InvoiceItem::factory()
                ->count($count)
                ->sequence(fn ($sequence): array => ['position' => $sequence->index]),
            'items',
        );
    }
}
