<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Listing>
 */
class ListingFactory extends Factory
{
    public function definition(): array
    {
        $operationType = fake()->randomElement(['rent', 'sale']);
        $propertyType = fake()->randomElement(['apartment', 'house', 'commercial']);
        
        return [
            'property_id' => Property::factory(),
            'publisher_id' => User::whereHas('roles', function($q) {
                $q->whereIn('name', ['owner', 'agency']);
            })->inRandomOrder()->first()?->id ?? User::factory()->create(),
            'operation_type' => $operationType,
            'price' => $this->generatePrice($operationType, $propertyType),
            'currency' => 'ARS',
            'availability_status' => fake()->randomElement(['available', 'available', 'reserved', 'unavailable']),
            'moderation_status' => fake()->randomElement(['in_review', 'published', 'rejected']),
            'requirements' => $this->generateRequirements($operationType),
            'conditions' => $this->generateConditions($operationType),
            'allows_pets' => fake()->boolean(40),
            'allows_children' => fake()->boolean(80),
            'available_from' => fake()->dateTimeBetween('now', '+2 months'),
            'allow_messages' => true,
            'published_at' => fake()->optional(0.8)->dateTimeBetween('-1 month', 'now'),
            'rejected_at' => null,
        ];
    }

    private function generatePrice(string $operationType, string $propertyType): float
    {
        if ($operationType === 'rent') {
            $ranges = [
                'apartment' => [50000, 120000],
                'house' => [70000, 150000], 
                'commercial' => [80000, 250000],
            ];
        } else {
            $ranges = [
                'apartment' => [8000000, 18000000],
                'house' => [12000000, 35000000],
                'commercial' => [15000000, 50000000],
            ];
        }

        return fake()->numberBetween($ranges[$propertyType][0], $ranges[$propertyType][1]);
    }

    /**
     * Requisitos estructurados (se guardan como JSON en listings.requirements).
     */
    private function generateRequirements(string $operationType): array
    {
        $documents = $operationType === 'rent'
            ? fake()->randomElements(['payslip', 'guarantor', 'advance', 'deposit', 'id_documents'], fake()->numberBetween(1, 4))
            : fake()->randomElements(['id_documents', 'deposit'], fake()->numberBetween(1, 2));

        return [
            'documents' => array_values($documents),
            'other'     => fake()->optional(0.3)->randomElement([
                'Referencias comerciales',
                'Apto crédito hipotecario',
                'Seguro de caución',
            ]),
        ];
    }

    /**
     * Condiciones estructuradas (se guardan como JSON en listings.conditions).
     */
    private function generateConditions(string $operationType): array
    {
        return [
            'payment_method'     => fake()->randomElement(['transfer', 'cash', 'negotiable']),
            'services_included'  => fake()->randomElement(['included', 'not_included', 'partial']),
            'allowed_use'        => fake()->randomElement(['residential', 'commercial', 'negotiable']),
            'availability_notes' => null,
            'notes'              => fake()->optional(0.4)->randomElement([
                'No fumadores.',
                'Inmueble en excelente estado.',
                'Solo personas responsables.',
            ]),
        ];
    }

    public function forProperty(Property $property): static
    {
        return $this->state(fn (array $attributes) => [
            'property_id' => $property->property_id,
        ]);
    }

    public function rent(): static
    {
        return $this->state(fn (array $attributes) => [
            'operation_type' => 'rent',
            'price' => fake()->numberBetween(50000, 150000),
        ]);
    }

    public function sale(): static
    {
        return $this->state(fn (array $attributes) => [
            'operation_type' => 'sale', 
            'price' => fake()->numberBetween(8000000, 35000000),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'moderation_status' => 'published',
            'published_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    public function inReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'moderation_status' => 'in_review',
            'published_at' => null,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'moderation_status' => 'rejected',
            'published_at' => null,
            'rejected_at' => now(),
        ]);
    }

    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            'availability_status' => 'available',
            'moderation_status' => 'published',
            'published_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }
}