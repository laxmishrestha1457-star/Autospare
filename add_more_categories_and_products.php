<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h2>Adding More Categories and Products</h2>";

// Add more categories
$additional_categories = [
    ['name' => 'Air Conditioning', 'description' => 'AC components including compressors, condensers, and evaporators'],
    ['name' => 'Steering System', 'description' => 'Steering components including power steering pumps, racks, and tie rods'],
    ['name' => 'Lights & Lighting', 'description' => 'Headlights, taillights, fog lights, and LED accessories'],
    ['name' => 'Wipers & Washers', 'description' => 'Windshield wipers, washer pumps, and related components'],
    ['name' => 'Filters', 'description' => 'Air filters, oil filters, fuel filters, and cabin filters'],
    ['name' => 'Belts & Hoses', 'description' => 'Timing belts, serpentine belts, and various hoses'],
    ['name' => 'Sensors', 'description' => 'Oxygen sensors, temperature sensors, pressure sensors, and more'],
    ['name' => 'Tools & Equipment', 'description' => 'Automotive tools, diagnostic equipment, and maintenance tools'],
    ['name' => 'Lubricants & Fluids', 'description' => 'Engine oil, transmission fluid, brake fluid, and other lubricants'],
    ['name' => 'Performance Parts', 'description' => 'Turbochargers, superchargers, and performance upgrades'],
    ['name' => 'Safety Equipment', 'description' => 'Airbags, seat belts, and safety accessories'],
    ['name' => 'Audio & Electronics', 'description' => 'Car stereos, speakers, amplifiers, and electronic accessories']
];

foreach ($additional_categories as $cat) {
    $name = $conn->real_escape_string($cat['name']);
    $desc = $conn->real_escape_string($cat['description']);
    $conn->query("INSERT IGNORE INTO categories (name, description, is_active) VALUES ('$name', '$desc', TRUE)");
    echo "Added category: $name<br>";
}

// Get all categories including new ones
$categories = [];
$cat_result = $conn->query("SELECT * FROM categories ORDER BY id");
if ($cat_result) {
    $categories = $cat_result->fetch_all(MYSQLI_ASSOC);
}

// Get sellers
$sellers = [];
$seller_result = $conn->query("SELECT id FROM users WHERE role = 'seller'");
if ($seller_result) {
    $sellers = $seller_result->fetch_all(MYSQLI_ASSOC);
}

if (empty($sellers)) {
    echo "No sellers found. Creating a test seller...<br>";
    $conn->query("INSERT INTO users (username, email, password, role, first_name, last_name, is_active, email_verified) VALUES ('testseller', 'seller@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller', 'Test', 'Seller', TRUE, TRUE)");
    $seller_id = $conn->insert_id;
} else {
    $seller_id = $sellers[0]['id'];
}

// Product data for each category
$product_data = [
    'Engine Parts' => [
        ['name' => 'Piston Ring Set', 'brand' => 'EnginePro', 'model' => 'PR-001', 'price' => 2500],
        ['name' => 'Crankshaft Bearing', 'brand' => 'BearingMax', 'model' => 'CB-002', 'price' => 3500],
        ['name' => 'Camshaft Assembly', 'brand' => 'CamTech', 'model' => 'CA-003', 'price' => 8500],
        ['name' => 'Valve Spring Set', 'brand' => 'ValvePro', 'model' => 'VS-004', 'price' => 1200],
        ['name' => 'Engine Gasket Kit', 'brand' => 'GasketKing', 'model' => 'EGK-005', 'price' => 4500],
        ['name' => 'Oil Pump Assembly', 'brand' => 'OilMax', 'model' => 'OP-006', 'price' => 3200],
        ['name' => 'Timing Chain Kit', 'brand' => 'TimingPro', 'model' => 'TCK-007', 'price' => 6800],
        ['name' => 'Cylinder Head', 'brand' => 'HeadTech', 'model' => 'CH-008', 'price' => 15000],
        ['name' => 'Connecting Rod', 'brand' => 'RodMax', 'model' => 'CR-009', 'price' => 2800],
        ['name' => 'Engine Mount', 'brand' => 'MountPro', 'model' => 'EM-010', 'price' => 1800]
    ],
    'Transmission' => [
        ['name' => 'Clutch Disc', 'brand' => 'ClutchPro', 'model' => 'CD-001', 'price' => 4200],
        ['name' => 'Pressure Plate', 'brand' => 'PlateMax', 'model' => 'PP-002', 'price' => 3800],
        ['name' => 'Gear Set', 'brand' => 'GearTech', 'model' => 'GS-003', 'price' => 12000],
        ['name' => 'Transmission Filter', 'brand' => 'FilterPro', 'model' => 'TF-004', 'price' => 800],
        ['name' => 'Shift Fork', 'brand' => 'ForkMax', 'model' => 'SF-005', 'price' => 1500],
        ['name' => 'Synchronizer Ring', 'brand' => 'SyncTech', 'model' => 'SR-006', 'price' => 2200],
        ['name' => 'Transmission Mount', 'brand' => 'TMountPro', 'model' => 'TM-007', 'price' => 1600],
        ['name' => 'Drive Shaft', 'brand' => 'ShaftMax', 'model' => 'DS-008', 'price' => 8500],
        ['name' => 'Differential Gear', 'brand' => 'DiffTech', 'model' => 'DG-009', 'price' => 9500],
        ['name' => 'Transmission Pan', 'brand' => 'PanPro', 'model' => 'TP-010', 'price' => 2800]
    ],
    'Brake System' => [
        ['name' => 'Brake Pad Set', 'brand' => 'PadPro', 'model' => 'BPS-001', 'price' => 3200],
        ['name' => 'Brake Rotor', 'brand' => 'RotorMax', 'model' => 'BR-002', 'price' => 4500],
        ['name' => 'Brake Caliper', 'brand' => 'CaliperTech', 'model' => 'BC-003', 'price' => 6800],
        ['name' => 'Brake Master Cylinder', 'brand' => 'MasterPro', 'model' => 'BMC-004', 'price' => 5200],
        ['name' => 'Brake Booster', 'brand' => 'BoosterMax', 'model' => 'BB-005', 'price' => 7800],
        ['name' => 'Brake Line Kit', 'brand' => 'LineTech', 'model' => 'BLK-006', 'price' => 1800],
        ['name' => 'ABS Sensor', 'brand' => 'ABSSensor', 'model' => 'ABS-007', 'price' => 2200],
        ['name' => 'Brake Fluid Reservoir', 'brand' => 'ReservoirPro', 'model' => 'BFR-008', 'price' => 1200],
        ['name' => 'Parking Brake Cable', 'brand' => 'CableMax', 'model' => 'PBC-009', 'price' => 1500],
        ['name' => 'Brake Shoe Set', 'brand' => 'ShoeTech', 'model' => 'BSS-010', 'price' => 2800]
    ],
    'Suspension' => [
        ['name' => 'Shock Absorber', 'brand' => 'ShockPro', 'model' => 'SA-001', 'price' => 4200],
        ['name' => 'Coil Spring', 'brand' => 'SpringMax', 'model' => 'CS-002', 'price' => 2800],
        ['name' => 'Control Arm', 'brand' => 'ArmTech', 'model' => 'CA-003', 'price' => 3800],
        ['name' => 'Ball Joint', 'brand' => 'JointPro', 'model' => 'BJ-004', 'price' => 1800],
        ['name' => 'Sway Bar Link', 'brand' => 'SwayMax', 'model' => 'SBL-005', 'price' => 1200],
        ['name' => 'Strut Assembly', 'brand' => 'StrutTech', 'model' => 'SA-006', 'price' => 8500],
        ['name' => 'Bushings Set', 'brand' => 'BushingPro', 'model' => 'BS-007', 'price' => 800],
        ['name' => 'Tie Rod End', 'brand' => 'TieMax', 'model' => 'TRE-008', 'price' => 2200],
        ['name' => 'Suspension Mount', 'brand' => 'MountTech', 'model' => 'SM-009', 'price' => 1600],
        ['name' => 'Air Suspension Kit', 'brand' => 'AirPro', 'model' => 'ASK-010', 'price' => 25000]
    ],
    'Electrical' => [
        ['name' => 'Car Battery', 'brand' => 'BatteryPro', 'model' => 'CB-001', 'price' => 8500],
        ['name' => 'Alternator', 'brand' => 'AltMax', 'model' => 'ALT-002', 'price' => 12000],
        ['name' => 'Starter Motor', 'brand' => 'StarterTech', 'model' => 'SM-003', 'price' => 9800],
        ['name' => 'Ignition Coil', 'brand' => 'CoilPro', 'model' => 'IC-004', 'price' => 2200],
        ['name' => 'Spark Plug Set', 'brand' => 'PlugMax', 'model' => 'SPS-005', 'price' => 1800],
        ['name' => 'Fuse Box', 'brand' => 'FuseTech', 'model' => 'FB-006', 'price' => 3200],
        ['name' => 'Wiring Harness', 'brand' => 'WirePro', 'model' => 'WH-007', 'price' => 4500],
        ['name' => 'ECU Module', 'brand' => 'ECUMax', 'model' => 'ECU-008', 'price' => 25000],
        ['name' => 'Relay Set', 'brand' => 'RelayTech', 'model' => 'RS-009', 'price' => 800],
        ['name' => 'Voltage Regulator', 'brand' => 'VoltagePro', 'model' => 'VR-010', 'price' => 2800]
    ],
    'Cooling System' => [
        ['name' => 'Radiator', 'brand' => 'RadiatorPro', 'model' => 'RAD-001', 'price' => 8500],
        ['name' => 'Water Pump', 'brand' => 'PumpMax', 'model' => 'WP-002', 'price' => 4200],
        ['name' => 'Thermostat', 'brand' => 'ThermoTech', 'model' => 'TH-003', 'price' => 1200],
        ['name' => 'Cooling Fan', 'brand' => 'FanPro', 'model' => 'CF-004', 'price' => 3800],
        ['name' => 'Radiator Hose', 'brand' => 'HoseMax', 'model' => 'RH-005', 'price' => 800],
        ['name' => 'Coolant Reservoir', 'brand' => 'ReservoirTech', 'model' => 'CR-006', 'price' => 1500],
        ['name' => 'Temperature Sensor', 'brand' => 'TempPro', 'model' => 'TS-007', 'price' => 1800],
        ['name' => 'Radiator Cap', 'brand' => 'CapMax', 'model' => 'RC-008', 'price' => 600],
        ['name' => 'Cooling System Flush Kit', 'brand' => 'FlushTech', 'model' => 'CSFK-009', 'price' => 2200],
        ['name' => 'Heater Core', 'brand' => 'HeaterPro', 'model' => 'HC-010', 'price' => 6800]
    ],
    'Fuel System' => [
        ['name' => 'Fuel Pump', 'brand' => 'PumpPro', 'model' => 'FP-001', 'price' => 8500],
        ['name' => 'Fuel Injector', 'brand' => 'InjectorMax', 'model' => 'FI-002', 'price' => 4200],
        ['name' => 'Fuel Filter', 'brand' => 'FilterTech', 'model' => 'FF-003', 'price' => 1200],
        ['name' => 'Fuel Tank', 'brand' => 'TankPro', 'model' => 'FT-004', 'price' => 15000],
        ['name' => 'Fuel Pressure Regulator', 'brand' => 'PressureMax', 'model' => 'FPR-005', 'price' => 2800],
        ['name' => 'Fuel Line Kit', 'brand' => 'LineTech', 'model' => 'FLK-006', 'price' => 2200],
        ['name' => 'Carburetor', 'brand' => 'CarbPro', 'model' => 'CARB-007', 'price' => 8500],
        ['name' => 'Throttle Body', 'brand' => 'ThrottleMax', 'model' => 'TB-008', 'price' => 6800],
        ['name' => 'Fuel Rail', 'brand' => 'RailTech', 'model' => 'FR-009', 'price' => 3800],
        ['name' => 'Fuel Gauge Sender', 'brand' => 'GaugePro', 'model' => 'FGS-010', 'price' => 2200]
    ],
    'Exhaust System' => [
        ['name' => 'Muffler', 'brand' => 'MufflerPro', 'model' => 'MUF-001', 'price' => 6800],
        ['name' => 'Catalytic Converter', 'brand' => 'CatMax', 'model' => 'CC-002', 'price' => 12000],
        ['name' => 'Exhaust Pipe', 'brand' => 'PipeTech', 'model' => 'EP-003', 'price' => 3800],
        ['name' => 'Oxygen Sensor', 'brand' => 'O2Pro', 'model' => 'O2S-004', 'price' => 4200],
        ['name' => 'Exhaust Manifold', 'brand' => 'ManifoldMax', 'model' => 'EM-005', 'price' => 8500],
        ['name' => 'Exhaust Gasket', 'brand' => 'GasketTech', 'model' => 'EG-006', 'price' => 800],
        ['name' => 'Exhaust Hanger', 'brand' => 'HangerPro', 'model' => 'EH-007', 'price' => 600],
        ['name' => 'Resonator', 'brand' => 'ResonatorMax', 'model' => 'RES-008', 'price' => 3800],
        ['name' => 'Exhaust Tip', 'brand' => 'TipTech', 'model' => 'ET-009', 'price' => 1800],
        ['name' => 'Exhaust Wrap', 'brand' => 'WrapPro', 'model' => 'EW-010', 'price' => 1200]
    ],
    'Body Parts' => [
        ['name' => 'Front Bumper', 'brand' => 'BumperPro', 'model' => 'FB-001', 'price' => 8500],
        ['name' => 'Rear Bumper', 'brand' => 'BumperMax', 'model' => 'RB-002', 'price' => 7800],
        ['name' => 'Front Fender', 'brand' => 'FenderTech', 'model' => 'FF-003', 'price' => 6800],
        ['name' => 'Rear Fender', 'brand' => 'FenderPro', 'model' => 'RF-004', 'price' => 6200],
        ['name' => 'Hood', 'brand' => 'HoodMax', 'model' => 'HOOD-005', 'price' => 12000],
        ['name' => 'Trunk Lid', 'brand' => 'TrunkTech', 'model' => 'TL-006', 'price' => 9800],
        ['name' => 'Side Mirror', 'brand' => 'MirrorPro', 'model' => 'SM-007', 'price' => 3800],
        ['name' => 'Door Panel', 'brand' => 'DoorMax', 'model' => 'DP-008', 'price' => 4500],
        ['name' => 'Grille', 'brand' => 'GrilleTech', 'model' => 'GRILLE-009', 'price' => 3200],
        ['name' => 'Spoiler', 'brand' => 'SpoilerPro', 'model' => 'SPOILER-010', 'price' => 5800]
    ],
    'Interior Parts' => [
        ['name' => 'Driver Seat', 'brand' => 'SeatPro', 'model' => 'DS-001', 'price' => 15000],
        ['name' => 'Passenger Seat', 'brand' => 'SeatMax', 'model' => 'PS-002', 'price' => 12000],
        ['name' => 'Dashboard', 'brand' => 'DashTech', 'model' => 'DASH-003', 'price' => 25000],
        ['name' => 'Steering Wheel', 'brand' => 'WheelPro', 'model' => 'SW-004', 'price' => 8500],
        ['name' => 'Carpet Set', 'brand' => 'CarpetMax', 'model' => 'CS-005', 'price' => 6800],
        ['name' => 'Headliner', 'brand' => 'HeadlinerTech', 'model' => 'HL-006', 'price' => 4500],
        ['name' => 'Door Handle', 'brand' => 'HandlePro', 'model' => 'DH-007', 'price' => 1800],
        ['name' => 'Gear Shift Knob', 'brand' => 'KnobMax', 'model' => 'GSK-008', 'price' => 1200],
        ['name' => 'Center Console', 'brand' => 'ConsoleTech', 'model' => 'CC-009', 'price' => 5800],
        ['name' => 'Sun Visor', 'brand' => 'VisorPro', 'model' => 'SV-010', 'price' => 2200]
    ],
    'Tires & Wheels' => [
        ['name' => 'All Season Tire', 'brand' => 'TirePro', 'model' => 'AST-001', 'price' => 8500],
        ['name' => 'Summer Tire', 'brand' => 'TireMax', 'model' => 'ST-002', 'price' => 7800],
        ['name' => 'Winter Tire', 'brand' => 'TireTech', 'model' => 'WT-003', 'price' => 9200],
        ['name' => 'Alloy Wheel', 'brand' => 'WheelPro', 'model' => 'AW-004', 'price' => 15000],
        ['name' => 'Steel Wheel', 'brand' => 'WheelMax', 'model' => 'SW-005', 'price' => 6800],
        ['name' => 'Tire Pressure Sensor', 'brand' => 'SensorTech', 'model' => 'TPS-006', 'price' => 2200],
        ['name' => 'Wheel Hub', 'brand' => 'HubPro', 'model' => 'WH-007', 'price' => 3800],
        ['name' => 'Wheel Bearing', 'brand' => 'BearingMax', 'model' => 'WB-008', 'price' => 2800],
        ['name' => 'Tire Valve', 'brand' => 'ValveTech', 'model' => 'TV-009', 'price' => 600],
        ['name' => 'Wheel Spacer', 'brand' => 'SpacerPro', 'model' => 'WS-010', 'price' => 1800]
    ],
    'Accessories' => [
        ['name' => 'Car Cover', 'brand' => 'CoverPro', 'model' => 'CC-001', 'price' => 4500],
        ['name' => 'Floor Mats', 'brand' => 'MatsMax', 'model' => 'FM-002', 'price' => 2800],
        ['name' => 'Phone Mount', 'brand' => 'MountTech', 'model' => 'PM-003', 'price' => 1200],
        ['name' => 'Dash Cam', 'brand' => 'CamPro', 'model' => 'DC-004', 'price' => 8500],
        ['name' => 'Car Vacuum', 'brand' => 'VacuumMax', 'model' => 'CV-005', 'price' => 3800],
        ['name' => 'LED Strip Lights', 'brand' => 'LightTech', 'model' => 'LSL-006', 'price' => 2200],
        ['name' => 'Car Organizer', 'brand' => 'OrganizerPro', 'model' => 'CO-007', 'price' => 1800],
        ['name' => 'Steering Wheel Cover', 'brand' => 'CoverMax', 'model' => 'SWC-008', 'price' => 800],
        ['name' => 'Car Air Freshener', 'brand' => 'FreshenerTech', 'model' => 'CAF-009', 'price' => 600],
        ['name' => 'Emergency Kit', 'brand' => 'EmergencyPro', 'model' => 'EK-010', 'price' => 3200]
    ]
];

// Add products for each category
$total_products = 0;
foreach ($categories as $category) {
    $category_name = $category['name'];
    $category_id = $category['id'];
    
    if (isset($product_data[$category_name])) {
        $products = $product_data[$category_name];
        foreach ($products as $product) {
            $name = $conn->real_escape_string($product['name']);
            $brand = $conn->real_escape_string($product['brand']);
            $model = $conn->real_escape_string($product['model']);
            $price = $product['price'];
            $desc = "High-quality {$product['name']} for optimal vehicle performance. Compatible with most vehicles.";
            $desc = $conn->real_escape_string($desc);
            $img = 'assets/images/default-product.jpg';
            
            $sql = "INSERT INTO products (seller_id, category_id, name, description, price, stock_quantity, brand, model, year_from, year_to, is_approved, status, image) VALUES ($seller_id, $category_id, '$name', '$desc', $price, 15, '$brand', '$model', 2018, 2025, 1, 'active', '$img')";
            
            if ($conn->query($sql)) {
                $total_products++;
            }
        }
        echo "Added " . count($products) . " products for category: $category_name<br>";
    }
}

echo "<br><strong>Total products added: $total_products</strong><br>";
echo "<br>Redirecting to products page in 3 seconds...";
echo '<script>setTimeout(function(){ window.location.href = "products.php"; }, 3000);</script>';
?> 