<?php
require_once 'config/database.php';

echo "<h2>Resetting Products with Realistic Auto Spare Parts</h2>";

// Clear existing products
$conn->query("DELETE FROM products");

// Realistic auto spare parts data
$products = [
    // Engine Parts
    [
        'name' => 'Honda City Engine Oil Filter',
        'description' => 'High-quality engine oil filter compatible with Honda City models 2014-2023. Ensures clean oil circulation and engine protection.',
        'price' => 450,
        'stock_quantity' => 50,
        'category_id' => 1,
        'brand' => 'Honda',
        'model' => 'City',
        'year_from' => 2014,
        'year_to' => 2023,
        'image' => 'assets/images/honda-oil-filter.jpg'
    ],
    [
        'name' => 'Maruti Swift Air Filter Element',
        'description' => 'Premium air filter element for Maruti Swift. Improves engine performance and fuel efficiency by filtering air intake.',
        'price' => 280,
        'stock_quantity' => 75,
        'category_id' => 1,
        'brand' => 'Maruti',
        'model' => 'Swift',
        'year_from' => 2010,
        'year_to' => 2023,
        'image' => 'assets/images/swift-air-filter.jpg'
    ],
    [
        'name' => 'Hyundai i20 Fuel Filter',
        'description' => 'Genuine fuel filter for Hyundai i20. Protects fuel injectors and ensures clean fuel delivery to the engine.',
        'price' => 650,
        'stock_quantity' => 30,
        'category_id' => 1,
        'brand' => 'Hyundai',
        'model' => 'i20',
        'year_from' => 2012,
        'year_to' => 2023,
        'image' => 'assets/images/i20-fuel-filter.jpg'
    ],
    
    // Brake System
    [
        'name' => 'Toyota Innova Brake Pads Front',
        'description' => 'Ceramic brake pads for Toyota Innova front wheels. Provides excellent stopping power and reduced brake dust.',
        'price' => 1200,
        'stock_quantity' => 40,
        'category_id' => 2,
        'brand' => 'Toyota',
        'model' => 'Innova',
        'year_from' => 2015,
        'year_to' => 2023,
        'image' => 'assets/images/innova-brake-pads.jpg'
    ],
    [
        'name' => 'Mahindra XUV500 Brake Disc Rotors',
        'description' => 'Vented brake disc rotors for Mahindra XUV500. High-quality steel construction for optimal heat dissipation.',
        'price' => 1800,
        'stock_quantity' => 25,
        'category_id' => 2,
        'brand' => 'Mahindra',
        'model' => 'XUV500',
        'year_from' => 2011,
        'year_to' => 2023,
        'image' => 'assets/images/xuv500-brake-discs.jpg'
    ],
    [
        'name' => 'Ford EcoSport Brake Fluid DOT 4',
        'description' => 'High-performance DOT 4 brake fluid for Ford EcoSport. Maintains brake system efficiency and safety.',
        'price' => 350,
        'stock_quantity' => 60,
        'category_id' => 2,
        'brand' => 'Ford',
        'model' => 'EcoSport',
        'year_from' => 2013,
        'year_to' => 2023,
        'image' => 'assets/images/ecosport-brake-fluid.jpg'
    ],
    
    // Suspension & Steering
    [
        'name' => 'Nissan Micra Shock Absorbers',
        'description' => 'Gas-charged shock absorbers for Nissan Micra. Provides smooth ride and better handling on all road conditions.',
        'price' => 2200,
        'stock_quantity' => 20,
        'category_id' => 3,
        'brand' => 'Nissan',
        'model' => 'Micra',
        'year_from' => 2010,
        'year_to' => 2023,
        'image' => 'assets/images/micra-shocks.jpg'
    ],
    [
        'name' => 'Tata Nexon Steering Rack',
        'description' => 'Electric power steering rack for Tata Nexon. Provides precise steering control and reduced effort.',
        'price' => 8500,
        'stock_quantity' => 8,
        'category_id' => 3,
        'brand' => 'Tata',
        'model' => 'Nexon',
        'year_from' => 2017,
        'year_to' => 2023,
        'image' => 'assets/images/nexon-steering-rack.jpg'
    ],
    [
        'name' => 'Kia Seltos Control Arms',
        'description' => 'Front control arms for Kia Seltos. Maintains wheel alignment and suspension geometry.',
        'price' => 3200,
        'stock_quantity' => 15,
        'category_id' => 3,
        'brand' => 'Kia',
        'model' => 'Seltos',
        'year_from' => 2019,
        'year_to' => 2023,
        'image' => 'assets/images/seltos-control-arms.jpg'
    ],
    
    // Electrical System
    [
        'name' => 'Volkswagen Polo Battery 60Ah',
        'description' => 'Maintenance-free 60Ah battery for Volkswagen Polo. Long-lasting performance with excellent cold cranking power.',
        'price' => 4800,
        'stock_quantity' => 12,
        'category_id' => 4,
        'brand' => 'Volkswagen',
        'model' => 'Polo',
        'year_from' => 2010,
        'year_to' => 2023,
        'image' => 'assets/images/polo-battery.jpg'
    ],
    [
        'name' => 'MG Hector LED Headlamps',
        'description' => 'LED headlamp assembly for MG Hector. Provides bright illumination and modern appearance.',
        'price' => 15000,
        'stock_quantity' => 5,
        'category_id' => 4,
        'brand' => 'MG',
        'model' => 'Hector',
        'year_from' => 2019,
        'year_to' => 2023,
        'image' => 'assets/images/hector-headlamps.jpg'
    ],
    [
        'name' => 'Skoda Rapid Alternator',
        'description' => 'High-output alternator for Skoda Rapid. Charges battery efficiently and powers electrical systems.',
        'price' => 12000,
        'stock_quantity' => 6,
        'category_id' => 4,
        'brand' => 'Skoda',
        'model' => 'Rapid',
        'year_from' => 2011,
        'year_to' => 2023,
        'image' => 'assets/images/rapid-alternator.jpg'
    ],
    
    // Transmission
    [
        'name' => 'Renault Duster Clutch Kit',
        'description' => 'Complete clutch kit for Renault Duster. Includes pressure plate, clutch disc, and release bearing.',
        'price' => 8500,
        'stock_quantity' => 10,
        'category_id' => 5,
        'brand' => 'Renault',
        'model' => 'Duster',
        'year_from' => 2012,
        'year_to' => 2023,
        'image' => 'assets/images/duster-clutch-kit.jpg'
    ],
    [
        'name' => 'Jeep Compass CVT Transmission Oil',
        'description' => 'Synthetic CVT transmission oil for Jeep Compass. Ensures smooth gear operation and transmission longevity.',
        'price' => 1200,
        'stock_quantity' => 25,
        'category_id' => 5,
        'brand' => 'Jeep',
        'model' => 'Compass',
        'year_from' => 2017,
        'year_to' => 2023,
        'image' => 'assets/images/compass-cvt-oil.jpg'
    ],
    [
        'name' => 'BMW X1 Gearbox Mount',
        'description' => 'Rubber gearbox mount for BMW X1. Reduces vibration and noise transmission to cabin.',
        'price' => 2800,
        'stock_quantity' => 8,
        'category_id' => 5,
        'brand' => 'BMW',
        'model' => 'X1',
        'year_from' => 2015,
        'year_to' => 2023,
        'image' => 'assets/images/x1-gearbox-mount.jpg'
    ],
    
    // Cooling System
    [
        'name' => 'Audi A4 Radiator Fan',
        'description' => 'Electric radiator fan for Audi A4. Maintains optimal engine temperature in all driving conditions.',
        'price' => 6500,
        'stock_quantity' => 7,
        'category_id' => 6,
        'brand' => 'Audi',
        'model' => 'A4',
        'year_from' => 2016,
        'year_to' => 2023,
        'image' => 'assets/images/a4-radiator-fan.jpg'
    ],
    [
        'name' => 'Mercedes C-Class Thermostat',
        'description' => 'Engine thermostat for Mercedes C-Class. Regulates coolant flow and maintains engine temperature.',
        'price' => 1800,
        'stock_quantity' => 15,
        'category_id' => 6,
        'brand' => 'Mercedes',
        'model' => 'C-Class',
        'year_from' => 2014,
        'year_to' => 2023,
        'image' => 'assets/images/c-class-thermostat.jpg'
    ],
    [
        'name' => 'Land Rover Discovery Water Pump',
        'description' => 'High-performance water pump for Land Rover Discovery. Ensures proper coolant circulation.',
        'price' => 9500,
        'stock_quantity' => 4,
        'category_id' => 6,
        'brand' => 'Land Rover',
        'model' => 'Discovery',
        'year_from' => 2017,
        'year_to' => 2023,
        'image' => 'assets/images/discovery-water-pump.jpg'
    ],
    
    // Exhaust System
    [
        'name' => 'Porsche 911 Catalytic Converter',
        'description' => 'High-flow catalytic converter for Porsche 911. Reduces emissions while maintaining performance.',
        'price' => 25000,
        'stock_quantity' => 3,
        'category_id' => 7,
        'brand' => 'Porsche',
        'model' => '911',
        'year_from' => 2015,
        'year_to' => 2023,
        'image' => 'assets/images/911-catalytic-converter.jpg'
    ],
    [
        'name' => 'Ferrari F8 Exhaust Muffler',
        'description' => 'Performance exhaust muffler for Ferrari F8. Enhances engine sound and improves exhaust flow.',
        'price' => 45000,
        'stock_quantity' => 2,
        'category_id' => 7,
        'brand' => 'Ferrari',
        'model' => 'F8',
        'year_from' => 2019,
        'year_to' => 2023,
        'image' => 'assets/images/f8-exhaust-muffler.jpg'
    ],
    [
        'name' => 'Lamborghini Huracan Oxygen Sensor',
        'description' => 'Wide-band oxygen sensor for Lamborghini Huracan. Monitors air-fuel ratio for optimal performance.',
        'price' => 8500,
        'stock_quantity' => 5,
        'category_id' => 7,
        'brand' => 'Lamborghini',
        'model' => 'Huracan',
        'year_from' => 2014,
        'year_to' => 2023,
        'image' => 'assets/images/huracan-oxygen-sensor.jpg'
    ],
    
    // Interior & Exterior
    [
        'name' => 'Rolls-Royce Phantom Leather Seat Covers',
        'description' => 'Premium leather seat covers for Rolls-Royce Phantom. Handcrafted with finest quality leather.',
        'price' => 75000,
        'stock_quantity' => 1,
        'category_id' => 8,
        'brand' => 'Rolls-Royce',
        'model' => 'Phantom',
        'year_from' => 2017,
        'year_to' => 2023,
        'image' => 'assets/images/phantom-leather-seats.jpg'
    ],
    [
        'name' => 'Bentley Continental GT Dashboard Panel',
        'description' => 'Carbon fiber dashboard panel for Bentley Continental GT. Adds luxury and sporty appearance.',
        'price' => 35000,
        'stock_quantity' => 2,
        'category_id' => 8,
        'brand' => 'Bentley',
        'model' => 'Continental GT',
        'year_from' => 2018,
        'year_to' => 2023,
        'image' => 'assets/images/continental-dashboard.jpg'
    ],
    [
        'name' => 'Aston Martin DB11 Side Mirrors',
        'description' => 'Power-folding side mirrors for Aston Martin DB11. Includes LED indicators and heating elements.',
        'price' => 28000,
        'stock_quantity' => 3,
        'category_id' => 8,
        'brand' => 'Aston Martin',
        'model' => 'DB11',
        'year_from' => 2016,
        'year_to' => 2023,
        'image' => 'assets/images/db11-side-mirrors.jpg'
    ]
];

// Insert products
$seller_ids = [2, 3, 4]; // Assuming these are seller user IDs
$inserted_count = 0;

foreach ($products as $product) {
    $seller_id = $seller_ids[array_rand($seller_ids)];
    
    $sql = "INSERT INTO products (name, description, price, stock_quantity, category_id, seller_id, brand, model, year_from, year_to, image, is_approved, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'active', NOW())";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdiiisssss", 
        $product['name'],
        $product['description'],
        $product['price'],
        $product['stock_quantity'],
        $product['category_id'],
        $seller_id,
        $product['brand'],
        $product['model'],
        $product['year_from'],
        $product['year_to'],
        $product['image']
    );
    
    if ($stmt->execute()) {
        $inserted_count++;
        echo "✓ Added: {$product['name']}<br>";
    } else {
        echo "✗ Failed to add: {$product['name']} - " . $stmt->error . "<br>";
    }
    
    $stmt->close();
}

echo "<br><strong>Successfully added $inserted_count realistic auto spare parts!</strong>";
echo "<br><a href='index.php'>Return to Homepage</a>";
?>