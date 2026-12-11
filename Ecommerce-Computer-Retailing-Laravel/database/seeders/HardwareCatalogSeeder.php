<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class HardwareCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'CPU', 'slug' => 'cpu', 'description' => 'Processors for gaming, workstations, and everyday builds.'],
            ['name' => 'GPU', 'slug' => 'gpu', 'description' => 'Graphics cards for high frame rates and creative workloads.'],
            ['name' => 'RAM', 'slug' => 'ram', 'description' => 'Fast memory kits for modern desktop systems.'],
            ['name' => 'Storage', 'slug' => 'storage', 'description' => 'Solid-state storage for quick boots and file access.'],
            ['name' => 'Motherboard', 'slug' => 'motherboard', 'description' => 'Reliable foundations for your next PC build.'],
            ['name' => 'PSU', 'slug' => 'psu', 'description' => 'Power supplies built for stable, efficient systems.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }

        $products = [
            ['category' => 'cpu', 'name' => 'Ryzen 5 7600 6-Core Processor', 'brand' => 'AMD', 'description' => 'A balanced AM5 processor for responsive gaming and everyday creation.', 'specifications' => "Socket: AM5\nCores / Threads: 6 / 12\nBase / Boost: 3.8 / 5.1 GHz\nTDP: 65 W\nIncluded cooler: Wraith Stealth", 'price' => 11995.00, 'stock' => 12],
            ['category' => 'cpu', 'name' => 'Core i5-14400F Processor', 'brand' => 'Intel', 'description' => 'A capable hybrid desktop CPU for gaming and multitasking builds.', 'specifications' => "Socket: LGA1700\nCores / Threads: 10 / 16\nMax turbo: 4.7 GHz\nProcessor base power: 65 W\nIntegrated graphics: None", 'price' => 13450.00, 'stock' => 8],
            ['category' => 'gpu', 'name' => 'GeForce RTX 4060 8GB Dual', 'brand' => 'ASUS', 'description' => 'A compact graphics card suited to efficient 1080p gaming systems.', 'specifications' => "Memory: 8 GB GDDR6\nMemory bus: 128-bit\nInterface: PCIe 4.0 x8\nPower connector: 1 x 8-pin\nRecommended PSU: 550 W", 'price' => 18995.00, 'stock' => 7],
            ['category' => 'gpu', 'name' => 'Radeon RX 7600 8GB Pulse', 'brand' => 'Sapphire', 'description' => 'A value-focused graphics card with modern display and encoding support.', 'specifications' => "Memory: 8 GB GDDR6\nMemory bus: 128-bit\nInterface: PCIe 4.0 x8\nOutputs: 2 x HDMI, 2 x DisplayPort\nBoard power: 165 W", 'price' => 16450.00, 'stock' => 4],
            ['category' => 'ram', 'name' => 'Vengeance 16GB DDR5 5600 Kit', 'brand' => 'Corsair', 'description' => 'A two-module DDR5 kit for entry and mid-range desktop builds.', 'specifications' => "Capacity: 16 GB (2 x 8 GB)\nMemory type: DDR5\nRated speed: 5600 MT/s\nLatency: CL36\nVoltage: 1.25 V", 'price' => 2795.00, 'stock' => 24],
            ['category' => 'ram', 'name' => 'Fury Beast 32GB DDR5 6000 Kit', 'brand' => 'Kingston', 'description' => 'A roomy high-speed kit for gaming, editing, and heavy multitasking.', 'specifications' => "Capacity: 32 GB (2 x 16 GB)\nMemory type: DDR5\nRated speed: 6000 MT/s\nLatency: CL36\nVoltage: 1.35 V", 'price' => 5795.00, 'stock' => 3],
            ['category' => 'storage', 'name' => '980 PRO 1TB NVMe SSD', 'brand' => 'Samsung', 'description' => 'A fast PCIe 4.0 solid-state drive for game and application storage.', 'specifications' => "Capacity: 1 TB\nForm factor: M.2 2280\nInterface: PCIe 4.0 x4, NVMe\nSequential read: up to 7,000 MB/s\nWarranty: 5 years", 'price' => 5495.00, 'stock' => 11],
            ['category' => 'storage', 'name' => 'SN770 2TB NVMe SSD', 'brand' => 'WD_BLACK', 'description' => 'A spacious NVMe drive for a large library of games and project files.', 'specifications' => "Capacity: 2 TB\nForm factor: M.2 2280\nInterface: PCIe 4.0 x4, NVMe\nSequential read: up to 5,150 MB/s\nWarranty: 5 years", 'price' => 6995.00, 'stock' => 6],
            ['category' => 'motherboard', 'name' => 'B650M DS3H AX Motherboard', 'brand' => 'Gigabyte', 'description' => 'A feature-rich micro-ATX AM5 board with built-in wireless networking.', 'specifications' => "Socket: AM5\nChipset: AMD B650\nMemory: 4 x DDR5 DIMM\nExpansion: PCIe 4.0 x16\nNetworking: 2.5 GbE, Wi-Fi 6E", 'price' => 8995.00, 'stock' => 5],
            ['category' => 'psu', 'name' => 'RM750e 750W 80+ Gold PSU', 'brand' => 'Corsair', 'description' => 'A quiet fully modular supply for modern mid-range and high-end PCs.', 'specifications' => "Continuous power: 750 W\nEfficiency: 80 PLUS Gold\nModularity: Fully modular\nStandard: ATX 3.0 / PCIe 5.0 ready\nWarranty: 7 years", 'price' => 6295.00, 'stock' => 9],
        ];

        foreach ($products as $product) {
            $category = Category::where('slug', $product['category'])->firstOrFail();
            unset($product['category']);

            Product::updateOrCreate(
                ['name' => $product['name']],
                [...$product, 'category_id' => $category->id, 'image_path' => null],
            );
        }
    }
}
