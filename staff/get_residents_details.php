<?php
require_once __DIR__ . '/../includes/config.php';


// Hindi na kailangan ng session_start() dito dahil nasa config.php na

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    exit('Unauthorized');
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$resident_id = intval($_GET['id']);

$resident = $conn->query("
    SELECT u.*, rp.vaccination_status, rp.address, rp.phone, rp.occupation, rp.birth_date, rp.gender
    FROM users u
    LEFT JOIN resident_profiles rp ON u.id = rp.user_id
    WHERE u.id = $resident_id AND u.role = 'resident'
")->fetch_assoc();

if (!$resident) {
    exit('Resident not found');
}

$medicines = $conn->query("SELECT * FROM medicine_distribution WHERE resident_id = $resident_id ORDER BY distributed_at DESC LIMIT 5");
$reliefs = $conn->query("SELECT * FROM relief_distribution WHERE resident_id = $resident_id ORDER BY distributed_at DESC LIMIT 5");
$cashs = $conn->query("SELECT * FROM cash_assistance WHERE resident_id = $resident_id ORDER BY distributed_at DESC LIMIT 5");
?>
<div>
    <div class="border-b pb-3 mb-4">
        <h3 class="text-xl font-bold text-primary-dark"><?= htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name']) ?></h3>
        <p class="text-sm text-gray-500"><?= htmlspecialchars($resident['email']) ?></p>
        <p class="text-xs text-gray-400">Member since: <?= date('F j, Y', strtotime($resident['created_at'])) ?></p>
    </div>

    <!-- Service Tabs -->
    <div class="flex gap-4 border-b mb-4">
        <div class="service-tab active" data-tab="vaccination" onclick="switchTab('vaccination')">
            <i class="fas fa-syringe mr-1"></i> Vaccination
        </div>
        <div class="service-tab" data-tab="medicine" onclick="switchTab('medicine')">
            <i class="fas fa-pills mr-1"></i> Medicine
        </div>
        <div class="service-tab" data-tab="relief" onclick="switchTab('relief')">
            <i class="fas fa-box mr-1"></i> Relief Goods
        </div>
        <div class="service-tab" data-tab="cash" onclick="switchTab('cash')">
            <i class="fas fa-money-bill mr-1"></i> Cash Assistance
        </div>
    </div>

    <!-- Vaccination Panel -->
    <div id="panel-vaccination" class="service-panel active">
        <form method="POST" action="service_utilization.php">
            <input type="hidden" name="resident_id" value="<?= $resident_id ?>">
            <input type="hidden" name="service_type" value="vaccination">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Vaccination Status</label>
                <select name="vaccination_status" class="w-full p-2 border rounded-lg">
                    <option value="1" <?= $resident['vaccination_status'] == 1 ? 'selected' : '' ?>>✅ Vaccinated</option>
                    <option value="0" <?= $resident['vaccination_status'] == 0 ? 'selected' : '' ?>>❌ Not Vaccinated</option>
                </select>
            </div>
            
            <button type="submit" class="w-full bg-green-700 text-white py-2 rounded-lg hover:bg-green-800">
                <i class="fas fa-save mr-2"></i> Update Status
            </button>
        </form>
    </div>

    <!-- Medicine Panel -->
    <div id="panel-medicine" class="service-panel">
        <form method="POST" action="service_utilization.php" class="mb-4">
            <input type="hidden" name="resident_id" value="<?= $resident_id ?>">
            <input type="hidden" name="service_type" value="medicine">
            
            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-2">Medicine Name</label>
                <input type="text" name="medicine_name" required class="w-full p-2 border rounded-lg" placeholder="e.g., Paracetamol">
            </div>
            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-2">Quantity</label>
                <input type="number" name="quantity" required class="w-full p-2 border rounded-lg" min="1" value="1">
            </div>
            <button type="submit" class="w-full bg-green-700 text-white py-2 rounded-lg hover:bg-green-800">
                <i class="fas fa-plus-circle mr-2"></i> Record Medicine
            </button>
        </form>
        
        <?php if ($medicines && $medicines->num_rows > 0): ?>
            <div class="mt-4">
                <p class="text-sm font-semibold text-gray-700 mb-2">📜 Recent Records</p>
                <div class="bg-gray-50 rounded-lg p-2 max-h-40 overflow-y-auto">
                    <?php while ($m = $medicines->fetch_assoc()): ?>
                        <div class="py-1 border-b text-sm">
                            <span class="font-medium"><?= htmlspecialchars($m['medicine_name']) ?></span>
                            <span class="text-gray-500"> x<?= $m['quantity'] ?></span>
                            <span class="text-xs text-gray-400 float-right"><?= date('M d, Y', strtotime($m['distributed_at'])) ?></span>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Relief Panel -->
    <div id="panel-relief" class="service-panel">
        <form method="POST" action="service_utilization.php" class="mb-4">
            <input type="hidden" name="resident_id" value="<?= $resident_id ?>">
            <input type="hidden" name="service_type" value="relief">
            
            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-2">Package Type</label>
                <input type="text" name="package_type" required class="w-full p-2 border rounded-lg" placeholder="e.g., Food Pack">
            </div>
            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-2">Items</label>
                <textarea name="items" rows="2" class="w-full p-2 border rounded-lg" placeholder="Rice, Canned Goods, Noodles"></textarea>
            </div>
            <button type="submit" class="w-full bg-green-700 text-white py-2 rounded-lg hover:bg-green-800">
                <i class="fas fa-plus-circle mr-2"></i> Record Relief Goods
            </button>
        </form>
        
        <?php if ($reliefs && $reliefs->num_rows > 0): ?>
            <div class="mt-4">
                <p class="text-sm font-semibold text-gray-700 mb-2">📜 Recent Records</p>
                <div class="bg-gray-50 rounded-lg p-2 max-h-40 overflow-y-auto">
                    <?php while ($r = $reliefs->fetch_assoc()): ?>
                        <div class="py-1 border-b text-sm">
                            <span class="font-medium"><?= htmlspecialchars($r['package_type']) ?></span>
                            <span class="text-xs text-gray-400 float-right"><?= date('M d, Y', strtotime($r['distributed_at'])) ?></span>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cash Panel -->
    <div id="panel-cash" class="service-panel">
        <form method="POST" action="service_utilization.php" class="mb-4">
            <input type="hidden" name="resident_id" value="<?= $resident_id ?>">
            <input type="hidden" name="service_type" value="cash">
            
            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-2">Amount (₱)</label>
                <input type="number" name="amount" required class="w-full p-2 border rounded-lg" step="0.01" placeholder="0.00">
            </div>
            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-2">Purpose</label>
                <select name="purpose" class="w-full p-2 border rounded-lg">
                    <option value="Medical">Medical</option>
                    <option value="Financial">Financial</option>
                    <option value="Educational">Educational</option>
                    <option value="Emergency">Emergency</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-green-700 text-white py-2 rounded-lg hover:bg-green-800">
                <i class="fas fa-plus-circle mr-2"></i> Record Cash Assistance
            </button>
        </form>
        
        <?php if ($cashs && $cashs->num_rows > 0): ?>
            <div class="mt-4">
                <p class="text-sm font-semibold text-gray-700 mb-2">📜 Recent Records</p>
                <div class="bg-gray-50 rounded-lg p-2 max-h-40 overflow-y-auto">
                    <?php while ($c = $cashs->fetch_assoc()): ?>
                        <div class="py-1 border-b text-sm">
                            <span class="font-medium">₱<?= number_format($c['amount'], 2) ?></span>
                            <span class="text-gray-500"> (<?= htmlspecialchars($c['purpose']) ?>)</span>
                            <span class="text-xs text-gray-400 float-right"><?= date('M d, Y', strtotime($c['distributed_at'])) ?></span>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>