<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "Setting up database...\n";

// First, let's add some sellers
echo "Adding sellers...\n";
$sellers = [
    ['seller1', 'seller1@gmail.com', 'John', 'Smith', '9812345678'],
    ['seller2', 'seller2@gmail.com', 'Jane', 'Doe', '9823456789'],
    ['seller3', 'seller3@gmail.com', 'Mike', 'Johnson', '9834567890'],
    ['seller4', 'seller4@gmail.com', 'Sarah', 'Wilson', '9845678901'],
    ['seller5', 'seller5@gmail.com', 'David', 'Brown', '9856789012']
];

foreach ($sellers as $seller) {
    $username = $seller[0];
    $email = $seller[1];
    $first_name = $seller[2];
    $last_name = $seller[3];
    $phone = $seller[4];
    
    // Check if seller already exists
    $check_sql = "SELECT id FROM users WHERE username = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows == 0) {
        $password_hash = password_hash('password123', PASSWORD_DEFAULT);
        $insert_sql = "INSERT INTO users (username, email, password, role, first_name, last_name, phone, is_active, email_verified) 
                       VALUES (?, ?, ?, 'seller', ?, ?, ?, 1, 1)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("ssssss", $username, $email, $password_hash, $first_name, $last_name, $phone);
        
        if ($insert_stmt->execute()) {
            echo "Added seller: $first_name $last_name\n";
        } else {
            echo "Error adding seller $first_name: " . $insert_stmt->error . "\n";
        }
    } else {
        echo "Seller $username already exists.\n";
    }
}

echo "\n";

// Now let's add products for each category
echo "Adding products...\n";

$products_data = [
    1 => [ // Engine Parts
        ['High Performance Piston Set', 'Forged aluminum pistons for enhanced engine performance and durability', 25000, 'PerformanceMax', 'PST-001'],
        ['Crankshaft Assembly', 'Balanced crankshaft for smooth engine operation', 45000, 'EngineTech', 'CRK-002'],
        ['Camshaft Kit', 'Performance camshaft with lifters and springs', 18000, 'CamPro', 'CAM-003'],
        ['Engine Block', 'Complete engine block assembly', 75000, 'BlockMaster', 'BLK-004'],
        ['Valve Train Kit', 'Complete valve train including valves, springs, and retainers', 12000, 'ValveTech', 'VLV-005']
    ],
    2 => [ // Brake System
        ['Ceramic Brake Pads', 'High-quality ceramic brake pads for better stopping power', 8000, 'StopTech', 'BRK-001'],
        ['Vented Brake Rotors', 'Performance vented brake rotors', 12000, 'RotorPro', 'RTR-002'],
        ['Brake Caliper Assembly', 'Complete brake caliper assembly', 15000, 'CaliperTech', 'CLP-003'],
        ['Brake Master Cylinder', 'High-quality brake master cylinder', 9500, 'MasterTech', 'MST-004'],
        ['Brake Booster', 'Vacuum brake booster for power brakes', 18000, 'BoosterPro', 'BST-005']
    ],
    3 => [ // Suspension
        ['Adjustable Coilovers', 'Performance coilovers with adjustable damping', 45000, 'SuspensionPro', 'SUS-001'],
        ['Shock Absorber Set', 'High-performance shock absorbers', 22000, 'ShockTech', 'SHK-002'],
        ['Control Arm Assembly', 'Performance control arms with bushings', 18000, 'ArmPro', 'ARM-003'],
        ['Sway Bar Kit', 'Performance sway bars for reduced body roll', 12000, 'SwayTech', 'SWY-004'],
        ['Spring Set', 'Lowering springs for improved handling', 9500, 'SpringPro', 'SPG-005']
    ],
    4 => [ // Electrical
        ['High Output Alternator', 'High-capacity alternator for electrical upgrades', 12000, 'ElectroMax', 'ALT-001'],
        ['Performance Starter Motor', 'High-torque starter motor', 8500, 'StarterPro', 'STR-002'],
        ['Battery Cable Set', 'Heavy-duty battery cables', 3500, 'CableTech', 'CBL-003'],
        ['Ignition Coil Set', 'Performance ignition coils', 6500, 'CoilPro', 'COL-004'],
        ['Spark Plug Set', 'Iridium spark plugs for better ignition', 2800, 'PlugTech', 'PLG-005']
    ],
    5 => [ // Body Parts
        ['Front Bumper Assembly', 'Complete front bumper with fog lights', 45000, 'BumperPro', 'BMP-001'],
        ['Rear Bumper Cover', 'Rear bumper cover with parking sensors', 38000, 'CoverTech', 'CVR-002'],
        ['Front Fender Set', 'Pair of front fenders', 28000, 'FenderPro', 'FND-003'],
        ['Hood Assembly', 'Complete hood with insulation', 35000, 'HoodTech', 'HOD-004'],
        ['Trunk Lid', 'Complete trunk lid assembly', 32000, 'TrunkPro', 'TRK-005']
    ],
    6 => [ // Interior
        ['Leather Seat Covers', 'Premium leather seat covers', 45000, 'SeatPro', 'SIT-001'],
        ['Steering Wheel Cover', 'Leather steering wheel cover', 8500, 'WheelTech', 'WHL-002'],
        ['Dashboard Cover', 'Custom dashboard cover', 12000, 'DashPro', 'DSH-003'],
        ['Floor Mat Set', 'Heavy-duty floor mats', 6500, 'MatTech', 'MAT-004'],
        ['Gear Shift Knob', 'Performance gear shift knob', 3500, 'KnobPro', 'KNB-005']
    ],
    7 => [ // Exhaust System
        ['Performance Exhaust Header', 'Stainless steel exhaust headers', 35000, 'HeaderPro', 'HDR-001'],
        ['High-Flow Catalytic Converter', 'Performance catalytic converter', 28000, 'CatTech', 'CAT-002'],
        ['Performance Muffler', 'Stainless steel performance muffler', 18000, 'MufflerPro', 'MFL-003'],
        ['Exhaust Pipe Kit', 'Complete exhaust pipe kit', 22000, 'PipeTech', 'PIP-004'],
        ['O2 Sensor', 'Oxygen sensor for exhaust monitoring', 8500, 'SensorPro', 'SNS-005']
    ],
    8 => [ // Cooling System
        ['Performance Radiator', 'High-capacity aluminum radiator', 25000, 'RadiatorPro', 'RAD-001'],
        ['Water Pump Assembly', 'High-flow water pump', 8500, 'PumpTech', 'PMP-002'],
        ['Thermostat Housing', 'Aluminum thermostat housing', 3500, 'HousingPro', 'HSG-003'],
        ['Cooling Fan Kit', 'Electric cooling fan kit', 12000, 'FanTech', 'FAN-004'],
        ['Radiator Hose Set', 'Silicone radiator hoses', 6500, 'HosePro', 'HSE-005']
    ]
];

// Get seller IDs
$seller_query = "SELECT id FROM users WHERE role = 'seller' LIMIT 5";
$seller_result = $conn->query($seller_query);
$sellers = [];
while ($row = $seller_result->fetch_assoc()) {
    $sellers[] = $row['id'];
}

if (empty($sellers)) {
    echo "No sellers found. Cannot add products.\n";
    exit;
}

$total_products = 0;

foreach ($products_data as $category_id => $products) {
    echo "Adding products for category ID: $category_id\n";
    
    foreach ($products as $product) {
        // Randomly select a seller
        $seller_id = $sellers[array_rand($sellers)];
        
        // Random stock quantity between 5 and 50
        $stock_quantity = rand(5, 50);
        
        // Random year range
        $year_from = rand(2010, 2020);
        $year_to = $year_from + rand(5, 10);
        
        $sql = "INSERT INTO products (seller_id, category_id, name, description, price, stock_quantity, brand, model, year_from, year_to, is_approved, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'active')";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iissdssiii", 
            $seller_id, 
            $category_id, 
            $product[0], 
            $product[1], 
            $product[2], 
            $stock_quantity, 
            $product[3], 
            $product[4], 
            $year_from, 
            $year_to
        );
        
        if ($stmt->execute()) {
            $total_products++;
            echo "  Added: {$product[0]}\n";
        } else {
            echo "  Error adding: {$product[0]} - " . $stmt->error . "\n";
        }
    }
}

echo "\nTotal products added: $total_products\n";
echo "Database setup completed successfully!\n";
?> 