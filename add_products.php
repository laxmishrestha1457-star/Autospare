<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Sample products data for each category
$products_data = [
$products_data = [
    'Engine Parts' => [
        ['name' => 'High Performance Piston Set', 'description' => 'Forged aluminum pistons for enhanced engine performance and durability', 'price' => 25000, 'brand' => 'PerformanceMax', 'model' => 'PST-001', 'img' => 'img/1.jpg'],
        ['name' => 'Crankshaft Assembly', 'description' => 'Balanced crankshaft for smooth engine operation', 'price' => 45000, 'brand' => 'EngineTech', 'model' => 'CRK-002', 'img' => 'img/Crankshaft Assembly.jpg'],
        ['name' => 'Camshaft Kit', 'description' => 'Performance camshaft with lifters and springs', 'price' => 18000, 'brand' => 'CamPro', 'model' => 'CAM-003', 'image' => 'images/products/cam-003.jpg'],
        ['name' => 'Engine Block', 'description' => 'Complete engine block assembly', 'price' => 75000, 'brand' => 'BlockMaster', 'model' => 'BLK-004', 'image' => 'images/products/blk-004.jpg'],
        ['name' => 'Valve Train Kit', 'description' => 'Complete valve train including valves, springs, and retainers', 'price' => 12000, 'brand' => 'ValveTech', 'model' => 'VLV-005', 'image' => 'images/products/vlv-005.jpg'],
        ['name' => 'Oil Pump Assembly', 'description' => 'High-pressure oil pump for optimal lubrication', 'price' => 8500, 'brand' => 'OilFlow', 'model' => 'OIL-006', 'image' => 'images/products/oil-006.jpg'],
        ['name' => 'Timing Belt Kit', 'description' => 'Complete timing belt kit with tensioner and pulleys', 'price' => 9500, 'brand' => 'TimingPro', 'model' => 'TMB-007', 'image' => 'images/products/tmb-007.jpg'],
        ['name' => 'Engine Mount Set', 'description' => 'Performance engine mounts for reduced vibration', 'price' => 6500, 'brand' => 'MountTech', 'model' => 'MNT-008', 'image' => 'images/products/mnt-008.jpg'],
        ['name' => 'Cylinder Head Gasket', 'description' => 'Multi-layer steel head gasket for high compression', 'price' => 3500, 'brand' => 'GasketPro', 'model' => 'GSK-009', 'image' => 'images/products/gsk-009.jpg'],
        ['name' => 'Connecting Rod Set', 'description' => 'Forged connecting rods for high-performance engines', 'price' => 22000, 'brand' => 'RodTech', 'model' => 'ROD-010', 'image' => 'images/products/rod-010.jpg']
    ],
    'Transmission' => [
        ['name' => 'Heavy Duty Clutch Kit', 'description' => 'Complete clutch kit for heavy vehicles', 'price' => 15000, 'brand' => 'DuraClutch', 'model' => 'CLT-001', 'image' => 'images/products/clt-001.jpg'],
        ['name' => 'Manual Transmission Gear Set', 'description' => 'Performance gear set for manual transmissions', 'price' => 28000, 'brand' => 'GearPro', 'model' => 'GRS-002', 'image' => 'images/products/grs-002.jpg'],
        ['name' => 'Automatic Transmission Filter', 'description' => 'High-quality transmission filter', 'price' => 2500, 'brand' => 'FilterTech', 'model' => 'FLT-003', 'image' => 'images/products/flt-003.jpg'],
        ['name' => 'Driveshaft Assembly', 'description' => 'Balanced driveshaft for smooth power transfer', 'price' => 18000, 'brand' => 'ShaftPro', 'model' => 'SFT-004', 'image' => 'images/products/sft-004.jpg'],
        ['name' => 'Differential Gear Set', 'description' => 'Performance differential gears', 'price' => 32000, 'brand' => 'DiffTech', 'model' => 'DFF-005', 'image' => 'images/products/dff-005.jpg'],
        ['name' => 'Transmission Mount', 'description' => 'Performance transmission mount', 'price' => 4500, 'brand' => 'MountPro', 'model' => 'TMM-006', 'image' => 'images/products/tmm-006.jpg'],
        ['name' => 'Shift Cable Assembly', 'description' => 'Precision shift cable for manual transmissions', 'price' => 3500, 'brand' => 'CableTech', 'model' => 'CBL-007', 'image' => 'images/products/cbl-007.jpg'],
        ['name' => 'Transmission Pan Gasket', 'description' => 'High-quality transmission pan gasket', 'price' => 1200, 'brand' => 'GasketPro', 'model' => 'TPG-008', 'image' => 'images/products/tpg-008.jpg'],
        ['name' => 'Speed Sensor', 'description' => 'Vehicle speed sensor for transmission control', 'price' => 2800, 'brand' => 'SensorTech', 'model' => 'SNS-009', 'image' => 'images/products/sns-009.jpg'],
        ['name' => 'Transmission Fluid Pump', 'description' => 'High-pressure transmission fluid pump', 'price' => 8500, 'brand' => 'PumpPro', 'model' => 'PMP-010', 'image' => 'images/products/pmp-010.jpg']
    ],
    'Brake System' => [
        ['name' => 'Ceramic Brake Pads', 'description' => 'High-quality ceramic brake pads for better stopping power', 'price' => 8000, 'brand' => 'StopTech', 'model' => 'BRK-001', 'image' => 'images/products/brk-001.jpg'],
        ['name' => 'Vented Brake Rotors', 'description' => 'Performance vented brake rotors', 'price' => 12000, 'brand' => 'RotorPro', 'model' => 'RTR-002', 'image' => 'images/products/rtr-002.jpg'],
        ['name' => 'Brake Caliper Assembly', 'description' => 'Complete brake caliper assembly', 'price' => 15000, 'brand' => 'CaliperTech', 'model' => 'CLP-003', 'image' => 'images/products/clp-003.jpg'],
        ['name' => 'Brake Master Cylinder', 'description' => 'High-quality brake master cylinder', 'price' => 9500, 'brand' => 'MasterTech', 'model' => 'MST-004', 'image' => 'images/products/mst-004.jpg'],
        ['name' => 'Brake Booster', 'description' => 'Vacuum brake booster for power brakes', 'price' => 18000, 'brand' => 'BoosterPro', 'model' => 'BST-005', 'image' => 'images/products/bst-005.jpg'],
        ['name' => 'Brake Line Kit', 'description' => 'Stainless steel brake lines', 'price' => 6500, 'brand' => 'LineTech', 'model' => 'LNE-006', 'image' => 'images/products/lne-006.jpg'],
        ['name' => 'ABS Sensor', 'description' => 'Anti-lock brake system sensor', 'price' => 4200, 'brand' => 'SensorPro', 'model' => 'ABS-007', 'image' => 'images/products/abs-007.jpg'],
        ['name' => 'Brake Fluid Reservoir', 'description' => 'Brake fluid reservoir with cap', 'price' => 2800, 'brand' => 'ReservoirTech', 'model' => 'RSV-008', 'image' => 'images/products/rsv-008.jpg'],
        ['name' => 'Brake Shoe Set', 'description' => 'Drum brake shoes for rear brakes', 'price' => 5500, 'brand' => 'ShoePro', 'model' => 'SHE-009', 'image' => 'images/products/she-009.jpg'],
        ['name' => 'Brake Proportioning Valve', 'description' => 'Brake proportioning valve for optimal brake balance', 'price' => 3800, 'brand' => 'ValveTech', 'model' => 'VLV-010', 'image' => 'images/products/vlv-010.jpg']
    ],
    'Suspension' => [
        ['name' => 'Adjustable Coilovers', 'description' => 'Performance coilovers with adjustable damping', 'price' => 45000, 'brand' => 'SuspensionPro', 'model' => 'SUS-001', 'image' => 'images/products/sus-001.jpg'],
        ['name' => 'Shock Absorber Set', 'description' => 'High-performance shock absorbers', 'price' => 22000, 'brand' => 'ShockTech', 'model' => 'SHK-002', 'image' => 'images/products/shk-002.jpg'],
        ['name' => 'Control Arm Assembly', 'description' => 'Performance control arms with bushings', 'price' => 18000, 'brand' => 'ArmPro', 'model' => 'ARM-003', 'image' => 'images/products/arm-003.jpg'],
        ['name' => 'Sway Bar Kit', 'description' => 'Performance sway bars for reduced body roll', 'price' => 12000, 'brand' => 'SwayTech', 'model' => 'SWY-004', 'image' => 'images/products/swy-004.jpg'],
        ['name' => 'Spring Set', 'description' => 'Lowering springs for improved handling', 'price' => 9500, 'brand' => 'SpringPro', 'model' => 'SPG-005', 'image' => 'images/products/spg-005.jpg'],
        ['name' => 'Strut Mount', 'description' => 'Performance strut mounts', 'price' => 6500, 'brand' => 'MountTech', 'model' => 'MNT-006', 'image' => 'images/products/mnt-006.jpg'],
        ['name' => 'Ball Joint Set', 'description' => 'High-quality ball joints', 'price' => 4800, 'brand' => 'JointPro', 'model' => 'JNT-007', 'image' => 'images/products/jnt-007.jpg'],
        ['name' => 'Tie Rod End', 'description' => 'Precision tie rod ends', 'price' => 3200, 'brand' => 'RodTech', 'model' => 'ROD-008', 'image' => 'images/products/rod-008.jpg'],
        ['name' => 'Bushing Kit', 'description' => 'Polyurethane bushings for improved handling', 'price' => 8500, 'brand' => 'BushingPro', 'model' => 'BSH-009', 'image' => 'images/products/bsh-009.jpg'],
        ['name' => 'Air Suspension Kit', 'description' => 'Complete air suspension system', 'price' => 75000, 'brand' => 'AirTech', 'model' => 'AIR-010', 'image' => 'images/products/air-010.jpg']
    ],
    'Electrical' => [
        ['name' => 'High Output Alternator', 'description' => 'High-capacity alternator for electrical upgrades', 'price' => 12000, 'brand' => 'ElectroMax', 'model' => 'ALT-001', 'image' => 'images/products/alt-001.jpg'],
        ['name' => 'Performance Starter Motor', 'description' => 'High-torque starter motor', 'price' => 8500, 'brand' => 'StarterPro', 'model' => 'STR-002', 'image' => 'images/products/str-002.jpg'],
        ['name' => 'Battery Cable Set', 'description' => 'Heavy-duty battery cables', 'price' => 3500, 'brand' => 'CableTech', 'model' => 'CBL-003', 'image' => 'images/products/cbl-003.jpg'],
        ['name' => 'Ignition Coil Set', 'description' => 'Performance ignition coils', 'price' => 6500, 'brand' => 'CoilPro', 'model' => 'COL-004', 'image' => 'images/products/col-004.jpg'],
        ['name' => 'Spark Plug Set', 'description' => 'Iridium spark plugs for better ignition', 'price' => 2800, 'brand' => 'PlugTech', 'model' => 'PLG-005', 'image' => 'images/products/plg-005.jpg'],
        ['name' => 'Fuse Box Assembly', 'description' => 'Complete fuse box with relays', 'price' => 9500, 'brand' => 'FusePro', 'model' => 'FUS-006', 'image' => 'images/products/fus-006.jpg'],
        ['name' => 'Wiring Harness', 'description' => 'Custom wiring harness', 'price' => 15000, 'brand' => 'WireTech', 'model' => 'WIR-007', 'image' => 'images/products/wir-007.jpg'],
        ['name' => 'LED Light Kit', 'description' => 'Complete LED lighting upgrade kit', 'price' => 8500, 'brand' => 'LightPro', 'model' => 'LGT-008', 'image' => 'images/products/lgt-008.jpg'],
        ['name' => 'Voltage Regulator', 'description' => 'High-quality voltage regulator', 'price' => 4200, 'brand' => 'RegulatorTech', 'model' => 'REG-009', 'image' => 'images/products/reg-009.jpg'],
        ['name' => 'Ground Wire Kit', 'description' => 'Performance grounding kit', 'price' => 3800, 'brand' => 'GroundPro', 'model' => 'GRD-010', 'image' => 'images/products/grd-010.jpg']
    ],
    'Cooling System' => [
        ['name' => 'Performance Radiator', 'description' => 'High-capacity aluminum radiator', 'price' => 25000, 'brand' => 'RadiatorPro', 'model' => 'RAD-001', 'image' => 'images/products/rad-001.jpg'],
        ['name' => 'Water Pump Assembly', 'description' => 'High-flow water pump', 'price' => 8500, 'brand' => 'PumpTech', 'model' => 'PMP-002', 'image' => 'images/products/pmp-002.jpg'],
        ['name' => 'Thermostat Housing', 'description' => 'Aluminum thermostat housing', 'price' => 3500, 'brand' => 'HousingPro', 'model' => 'HSG-003', 'image' => 'images/products/hsg-003.jpg'],
        ['name' => 'Cooling Fan Kit', 'description' => 'Electric cooling fan kit', 'price' => 12000, 'brand' => 'FanTech', 'model' => 'FAN-004', 'image' => 'images/products/fan-004.jpg'],
        ['name' => 'Radiator Hose Set', 'description' => 'Silicone radiator hoses', 'price' => 6500, 'brand' => 'HosePro', 'model' => 'HSE-005', 'image' => 'images/products/hse-005.jpg'],
        ['name' => 'Coolant Reservoir', 'description' => 'Coolant overflow reservoir', 'price' => 2800, 'brand' => 'ReservoirTech', 'model' => 'RSV-006', 'image' => 'images/products/rsv-006.jpg'],
        ['name' => 'Temperature Sensor', 'description' => 'Engine temperature sensor', 'price' => 2200, 'brand' => 'SensorPro', 'model' => 'SNS-007', 'image' => 'images/products/sns-007.jpg'],
        ['name' => 'Cooling System Flush Kit', 'description' => 'Complete cooling system flush kit', 'price' => 4500, 'brand' => 'FlushTech', 'model' => 'FLS-008', 'image' => 'images/products/fls-008.jpg'],
        ['name' => 'Radiator Cap', 'description' => 'High-pressure radiator cap', 'price' => 1800, 'brand' => 'CapPro', 'model' => 'CAP-009', 'image' => 'images/products/cap-009.jpg'],
        ['name' => 'Cooling System Additive', 'description' => 'Cooling system protection additive', 'price' => 1200, 'brand' => 'AdditiveTech', 'model' => 'ADD-010', 'image' => 'images/products/add-010.jpg']
    ],
    'Fuel System' => [
        ['name' => 'High-Flow Fuel Pump', 'description' => 'High-pressure fuel pump for performance', 'price' => 18000, 'brand' => 'PumpPro', 'model' => 'PMP-001', 'image' => 'images/products/pmp-001.jpg'],
        ['name' => 'Fuel Injector Set', 'description' => 'Performance fuel injectors', 'price' => 22000, 'brand' => 'InjectorTech', 'model' => 'INJ-002', 'image' => 'images/products/inj-002.jpg'],
        ['name' => 'Fuel Filter Assembly', 'description' => 'High-quality fuel filter', 'price' => 3500, 'brand' => 'FilterPro', 'model' => 'FLT-003', 'image' => 'images/products/flt-003.jpg'],
        ['name' => 'Fuel Pressure Regulator', 'description' => 'Adjustable fuel pressure regulator', 'price' => 8500, 'brand' => 'RegulatorTech', 'model' => 'REG-004', 'image' => 'images/products/reg-004.jpg'],
        ['name' => 'Fuel Rail Kit', 'description' => 'Performance fuel rail kit', 'price' => 15000, 'brand' => 'RailPro', 'model' => 'RAL-005', 'image' => 'images/products/ral-005.jpg'],
        ['name' => 'Fuel Tank Sending Unit', 'description' => 'Fuel level


// Get all categories
$categories = getAllCategories($conn);

// Get seller IDs (we'll use the first few sellers)
$seller_query = "SELECT id FROM users WHERE role = 'seller' LIMIT 3";
$seller_result = $conn->query($seller_query);
$sellers = [];
while ($row = $seller_result->fetch_assoc()) {
    $sellers[] = $row['id'];
}

if (empty($sellers)) {
    echo "No sellers found. Please create some seller accounts first.\n";
    exit;
}

$total_products = 0;

foreach ($categories as $category) {
    $category_name = $category['name'];
    
    if (isset($products_data[$category_name])) {
        $products = $products_data[$category_name];
        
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
                $category['id'], 
                $product['name'], 
                $product['description'], 
                $product['price'], 
                $stock_quantity, 
                $product['brand'], 
                $product['model'], 
                $year_from, 
                $year_to
            );
            
            if ($stmt->execute()) {
                $total_products++;
                echo "Added: {$product['name']} to {$category_name}\n";
            } else {
                echo "Error adding: {$product['name']} - " . $stmt->error . "\n";
            }
        }
    }
}

echo "\nTotal products added: $total_products\n";
echo "Script completed successfully!\n";
?> 