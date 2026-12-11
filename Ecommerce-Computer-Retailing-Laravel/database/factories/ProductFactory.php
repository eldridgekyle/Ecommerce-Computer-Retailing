<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->unique()->words(3, true),
            'brand' => fake()->company(),
            'description' => fake()->sentence(),
            'specifications' => "Capacity: 1 TB\nInterface: PCIe 4.0",
            'price' => fake()->randomFloat(2, 100, 30000),
            'stock' => fake()->numberBetween(0, 30),
            'image_path' => null,
        ];
    }
}
