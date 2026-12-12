-- Demo data. Accounts (rotate the admin password after deploying):
--   admin@siliconvault.com / admin123   (role: admin)
--   user@siliconvault.com  / user123    (role: customer, owns products 1-5)

INSERT INTO users (full_name, email, password_hash, role) VALUES
('SiliconVault Admin', 'admin@siliconvault.com', '$2y$12$rTDqKE5.xy9Sbj0jXx75AuqY7aP.l3ZBHXhDdnItIrQnYdwW1Yq66', 'admin'),
('Sample Customer', 'user@siliconvault.com', '$2y$12$1FxJlYLRSY8Xgd8molrksO1411CytwDqv8qW6gyVMUI/nQi/ygq7e', 'customer');

INSERT INTO categories (name, slug, description) VALUES
('CPU', 'cpu', 'Processors for gaming, workstations, and everyday builds.'),
('GPU', 'gpu', 'Graphics cards for high frame rates and creative workloads.'),
('RAM', 'ram', 'Fast memory kits for modern desktop systems.'),
('Storage', 'storage', 'Solid-state storage for quick boots and file access.'),
('Motherboard', 'motherboard', 'Reliable foundations for your next PC build.'),
('PSU', 'psu', 'Power supplies built for stable, efficient systems.');

INSERT INTO products (user_id, category_id, name, brand, description, specifications, price, stock, status, image_path) VALUES
(2, 1, 'Ryzen 5 7600 6-Core Processor', 'AMD', 'A balanced AM5 processor for responsive gaming and everyday creation.', 'Socket: AM5\nCores / Threads: 6 / 12\nBase / Boost: 3.8 / 5.1 GHz\nTDP: 65 W\nIncluded cooler: Wraith Stealth', 11995.00, 12, 'Available', 'img/products/ryzen-5-7600.jpg'),
(2, 1, 'Core i5-14400F Processor', 'Intel', 'A capable hybrid desktop CPU for gaming and multitasking builds.', 'Socket: LGA1700\nCores / Threads: 10 / 16\nMax turbo: 4.7 GHz\nProcessor base power: 65 W\nIntegrated graphics: None', 13450.00, 8, 'Available', 'img/products/core-i5-14400f.jpg'),
(2, 2, 'GeForce RTX 4060 8GB Dual', 'ASUS', 'A compact graphics card suited to efficient 1080p gaming systems.', 'Memory: 8 GB GDDR6\nMemory bus: 128-bit\nInterface: PCIe 4.0 x8\nPower connector: 1 x 8-pin\nRecommended PSU: 550 W', 18995.00, 7, 'Available', 'img/products/rtx-4060-dual.jpg'),
(2, 2, 'Radeon RX 7600 8GB Pulse', 'Sapphire', 'A value-focused graphics card with modern display and encoding support.', 'Memory: 8 GB GDDR6\nMemory bus: 128-bit\nInterface: PCIe 4.0 x8\nOutputs: 2 x HDMI, 2 x DisplayPort\nBoard power: 165 W', 16450.00, 4, 'Available', 'img/products/rx-7600.jpg'),
(2, 3, 'Vengeance 16GB DDR5 5600 Kit', 'Corsair', 'A two-module DDR5 kit for entry and mid-range desktop builds.', 'Capacity: 16 GB (2 x 8 GB)\nMemory type: DDR5\nRated speed: 5600 MT/s\nLatency: CL36\nVoltage: 1.25 V', 2795.00, 24, 'Available', 'img/products/vengeance-ddr5.jpg'),
(1, 3, 'Fury Beast 32GB DDR5 6000 Kit', 'Kingston', 'A roomy high-speed kit for gaming, editing, and heavy multitasking.', 'Capacity: 32 GB (2 x 16 GB)\nMemory type: DDR5\nRated speed: 6000 MT/s\nLatency: CL36\nVoltage: 1.35 V', 5795.00, 3, 'Available', 'img/products/fury-beast-ddr5.jpg'),
(1, 4, '980 PRO 1TB NVMe SSD', 'Samsung', 'A fast PCIe 4.0 solid-state drive for game and application storage.', 'Capacity: 1 TB\nForm factor: M.2 2280\nInterface: PCIe 4.0 x4, NVMe\nSequential read: up to 7,000 MB/s\nWarranty: 5 years', 5495.00, 11, 'Available', 'img/products/samsung-980-pro.jpg'),
(1, 4, 'SN770 2TB NVMe SSD', 'WD_BLACK', 'A spacious NVMe drive for a large library of games and project files.', 'Capacity: 2 TB\nForm factor: M.2 2280\nInterface: PCIe 4.0 x4, NVMe\nSequential read: up to 5,150 MB/s\nWarranty: 5 years', 6995.00, 6, 'Available', 'img/products/sn770.jpg'),
(1, 5, 'B650M DS3H AX Motherboard', 'Gigabyte', 'A feature-rich micro-ATX AM5 board with built-in wireless networking.', 'Socket: AM5\nChipset: AMD B650\nMemory: 4 x DDR5 DIMM\nExpansion: PCIe 4.0 x16\nNetworking: 2.5 GbE, Wi-Fi 6E', 8995.00, 5, 'Available', 'img/products/b650m-ds3h-ax.jpg'),
(1, 6, 'RM750e 750W 80+ Gold PSU', 'Corsair', 'A quiet fully modular supply for modern mid-range and high-end PCs.', 'Continuous power: 750 W\nEfficiency: 80 PLUS Gold\nModularity: Fully modular\nStandard: ATX 3.0 / PCIe 5.0 ready\nWarranty: 7 years', 6295.00, 9, 'Available', 'img/products/rm750e.jpg');
