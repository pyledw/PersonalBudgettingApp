<?php
// ==========================================
// PHP BACKEND: Data Storage & API Logic
// ==========================================

// We use one master text file to store all application data (Budget + Grocery)
$dataFile = __DIR__ . '/grocery_data.json';

// --- PWA: Dynamic Manifest ---
if (isset($_GET['manifest'])) {
    if ($_GET['manifest'] === 'icon') {
        header('Content-Type: image/svg+xml');
        echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" rx="112" fill="#2563eb"/><text x="50%" y="50%" dominant-baseline="central" text-anchor="middle" font-size="250">💰</text></svg>';
        exit;
    }
    
    header('Content-Type: application/manifest+json');
    $b64Icon = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" rx="112" fill="#2563eb"/><text x="50%" y="50%" dominant-baseline="central" text-anchor="middle" font-size="250">💰</text></svg>');
    
    echo json_encode([
        "name" => "FinTracker",
        "short_name" => "FinTracker",
        "start_url" => "./",
        "display" => "standalone",
        "background_color" => "#f3f4f6",
        "theme_color" => "#2563eb",
        "icons" => [
            [
                "src" => $b64Icon,
                "sizes" => "192x192 512x512",
                "type" => "image/svg+xml",
                "purpose" => "any maskable"
            ]
        ]
    ]);
    exit;
}

// --- PWA: Dynamic Service Worker ---
if (isset($_GET['sw'])) {
    header('Content-Type: application/javascript');
    echo "
    const CACHE_NAME = 'fintracker-cache-v1';
    const ASSETS = [
        './',
        'https://cdn.tailwindcss.com',
        'https://unpkg.com/html5-qrcode',
        'https://cdn.jsdelivr.net/npm/chart.js'
    ];

    self.addEventListener('install', event => {
        event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS)));
    });

    self.addEventListener('fetch', event => {
        // Only handle GET requests, ignore POST/API
        if (event.request.method !== 'GET') return;
        
        const url = new URL(event.request.url);
        // Bypass caching for dynamic backend API calls
        if (url.search.includes('api=') || url.search.includes('manifest=') || url.search.includes('sw=')) {
            return fetch(event.request);
        }

        // Network-first strategy: try grabbing latest, fallback to cache if offline
        event.respondWith(
            fetch(event.request).catch(() => caches.match(event.request))
        );
    });
    ";
    exit;
}

// Helper to read data and ensure proper data structures exist
function readData() {
    global $dataFile;
    if (!file_exists($dataFile)) {
        return ['items' => [], 'budget' => ['total' => 0, 'categories' => [], 'transactions' => []]];
    }
    $json = file_get_contents($dataFile);
    $data = json_decode($json, true);
    if (!$data) $data = [];
    
    // Ensure both core modules exist so we never hit errors
    if (!isset($data['items'])) $data['items'] = [];
    if (!isset($data['budget'])) $data['budget'] = ['total' => 0, 'categories' => [], 'transactions' => []];
    
    return $data;
}

// Helper to save data
function saveData($data) {
    global $dataFile;
    $result = file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT));
    return $result !== false;
}

// Intercept API requests from the frontend JavaScript
if (isset($_GET['api'])) {
    header('Content-Type: application/json');
    $action = $_GET['api'];
    $data = readData();

    // ==========================================
    // BUDGET API ROUTES
    // ==========================================

    if ($action === 'budget_get') {
        echo json_encode(['success' => true, 'budget' => $data['budget']]);
        exit;
    }

    if ($action === 'budget_set_total' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $data['budget']['total'] = (float)($input['total'] ?? 0);
        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save budget total.']);
        }
        exit;
    }

    if ($action === 'budget_add_category' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $data['budget']['categories'][] = [
            'id' => $input['id'],
            'name' => trim($input['name']),
            'parentId' => !empty($input['parentId']) ? $input['parentId'] : null,
            'allocated' => (float)($input['allocated'] ?? 0),
            'tracked' => isset($input['tracked']) ? (bool)$input['tracked'] : true
        ];
        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save category.']);
        }
        exit;
    }

    if ($action === 'budget_edit_category' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? '';
        
        foreach ($data['budget']['categories'] as &$cat) {
            if ($cat['id'] === $id) {
                $cat['name'] = trim($input['name']);
                $cat['parentId'] = !empty($input['parentId']) ? $input['parentId'] : null;
                $cat['allocated'] = (float)($input['allocated'] ?? 0);
                $cat['tracked'] = isset($input['tracked']) ? (bool)$input['tracked'] : true;
                break;
            }
        }
        unset($cat); // break reference
        
        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to edit category.']);
        }
        exit;
    }

    if ($action === 'budget_del_category' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? '';

        // Prevent subcategories from becoming orphaned, move them to top level
        foreach ($data['budget']['categories'] as &$cat) {
            if ($cat['parentId'] === $id) {
                $cat['parentId'] = null; 
            }
        }
        unset($cat);

        // Remove the category
        $data['budget']['categories'] = array_values(array_filter($data['budget']['categories'], function($c) use ($id) {
            return $c['id'] !== $id;
        }));

        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete category.']);
        }
        exit;
    }

    if ($action === 'budget_add_transaction' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $data['budget']['transactions'][] = [
            'id' => $input['id'],
            'amount' => (float)$input['amount'],
            'date' => $input['date'],
            'categoryId' => $input['categoryId'],
            'note' => trim($input['note'] ?? '')
        ];
        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save transaction.']);
        }
        exit;
    }

    if ($action === 'budget_edit_transaction' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? '';
        foreach ($data['budget']['transactions'] as &$t) {
            if ($t['id'] === $id) {
                $t['amount'] = (float)$input['amount'];
                $t['date'] = $input['date'];
                $t['categoryId'] = $input['categoryId'];
                $t['note'] = trim($input['note'] ?? '');
                break;
            }
        }
        unset($t);
        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to edit transaction.']);
        }
        exit;
    }

    if ($action === 'budget_del_transaction' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? '';
        $data['budget']['transactions'] = array_values(array_filter($data['budget']['transactions'], function($t) use ($id) {
            return $t['id'] !== $id;
        }));
        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete transaction.']);
        }
        exit;
    }


    // ==========================================
    // GROCERY API ROUTES (Legacy Module)
    // ==========================================

    if ($action === 'lookup') {
        $barcode = $_GET['barcode'] ?? '';
        if (isset($data['items'][$barcode])) {
            echo json_encode(['success' => true, 'item' => $data['items'][$barcode]]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
        }
        exit;
    }

    if ($action === 'record' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $barcode = trim($input['barcode'] ?? '');
        $name = trim($input['name'] ?? '');
        $oz = trim($input['oz'] ?? '');
        $price = (float)($input['price'] ?? 0);
        $date = date('Y-m-d H:i:s');

        if (empty($barcode)) {
            echo json_encode(['success' => false, 'message' => 'Barcode is required.']);
            exit;
        }

        if (!isset($data['items'][$barcode])) {
            $data['items'][$barcode] = ['name' => $name, 'oz' => $oz, 'history' => []];
        } else {
            if (!empty($name)) { $data['items'][$barcode]['name'] = $name; }
        }

        $data['items'][$barcode]['history'][] = ['date' => $date, 'price' => $price];

        usort($data['items'][$barcode]['history'], function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Server error: Cannot write to JSON file.']);
        }
        exit;
    }

    if ($action === 'search') {
        $query = strtolower($_GET['query'] ?? '');
        $results = [];
        foreach ($data['items'] as $bcode => $item) {
            if ($query === '' || strpos(strtolower($item['name']), $query) !== false) {
                $item['barcode'] = $bcode;
                $results[] = $item;
            }
        }
        echo json_encode(['success' => true, 'results' => $results]);
        exit;
    }

    if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $oldBarcode = trim($input['old_barcode'] ?? '');
        $newBarcode = trim($input['new_barcode'] ?? '');
        $newName = trim($input['new_name'] ?? '');
        $newOz = trim($input['new_oz'] ?? '');

        if (!isset($data['items'][$oldBarcode])) {
            echo json_encode(['success' => false, 'message' => 'Original item not found.']);
            exit;
        }

        $itemData = $data['items'][$oldBarcode];
        $itemData['name'] = $newName;
        $itemData['oz'] = $newOz;

        if ($oldBarcode !== $newBarcode) {
            if (isset($data['items'][$newBarcode])) {
                echo json_encode(['success' => false, 'message' => 'The new barcode is already in use by another item.']);
                exit;
            }
            $data['items'][$newBarcode] = $itemData;
            unset($data['items'][$oldBarcode]);
        } else {
            $data['items'][$oldBarcode] = $itemData;
        }

        if (saveData($data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Server error: Cannot write to JSON file.']);
        }
        exit;
    }

    if ($action === 'delete_item' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $barcode = trim($input['barcode'] ?? '');
        if (isset($data['items'][$barcode])) {
            unset($data['items'][$barcode]);
            if (saveData($data)) { echo json_encode(['success' => true]); } 
            else { echo json_encode(['success' => false, 'message' => 'Server error.']); }
        } else { echo json_encode(['success' => false, 'message' => 'Item not found.']); }
        exit;
    }

    if ($action === 'delete_price' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $barcode = trim($input['barcode'] ?? '');
        $date = trim($input['date'] ?? '');
        if (isset($data['items'][$barcode])) {
            $data['items'][$barcode]['history'] = array_values(array_filter(
                $data['items'][$barcode]['history'],
                function($hist) use ($date) { return $hist['date'] !== $date; }
            ));
            if (saveData($data)) { echo json_encode(['success' => true]); } 
            else { echo json_encode(['success' => false, 'message' => 'Server error.']); }
        } else { echo json_encode(['success' => false, 'message' => 'Item not found.']); }
        exit;
    }

    if ($action === 'receipt') {
        $start = $_GET['start'] ?? '';
        $end = $_GET['end'] ?? '';
        $results = [];
        if (empty($start) || empty($end)) { echo json_encode(['success' => false, 'message' => 'Missing dates.']); exit; }
        foreach ($data['items'] as $bcode => $item) {
            foreach ($item['history'] as $hist) {
                if ($hist['date'] >= $start && $hist['date'] <= $end) {
                    $results[] = [ 'name' => $item['name'], 'barcode' => $bcode, 'price' => $hist['price'], 'date' => $hist['date'] ];
                }
            }
        }
        usort($results, function($a, $b) { return strtotime($a['date']) - strtotime($b['date']); });
        echo json_encode(['success' => true, 'results' => $results]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid API action']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>FinTracker</title>
    
    <!-- PWA Meta Tags -->
    <meta name="theme-color" content="#2563eb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="FinTracker">
    <link rel="apple-touch-icon" href="?manifest=icon">
    <link rel="manifest" href="?manifest=1">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Hide number input spinners */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        input[type="number"] { -moz-appearance: textfield; }

        /* Print Styles */
        @media print {
            body * { visibility: hidden; }
            #receipt-printable, #receipt-printable * { visibility: visible; }
            #receipt-printable { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 20px; border: none !important; box-shadow: none !important; }
            .no-print { display: none !important; }
            input#receipt-tax { border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans antialiased min-h-screen pb-10">

    <!-- Unified Header & Navigation -->
    <header class="bg-blue-600 text-white shadow-md sticky top-0 z-10 no-print">
        <div class="max-w-3xl mx-auto px-2 sm:px-4 pt-4 pb-0">
            <!-- App Switcher & Menu -->
            <div class="flex justify-between items-center mb-3 px-2 gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-2xl">💰</span>
                    <select id="app-selector" onchange="switchApp(this.value)" class="bg-blue-800 text-white border border-blue-500 rounded py-2 px-3 text-lg font-bold outline-none cursor-pointer hover:bg-blue-700 transition-colors">
                        <option value="budget">Budget Tracker</option>
                        <option value="grocery">Grocery Tracker</option>
                    </select>
                </div>
                <!-- Budget Hamburger Menu -->
                <div id="budget-menu-container" class="relative">
                    <button id="menu-btn" onclick="toggleMenu()" class="text-white text-3xl focus:outline-none hover:text-blue-200 transition-colors">☰</button>
                    <div id="settings-menu" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-md shadow-xl py-1 z-50 text-gray-800 border border-gray-200">
                        <div class="px-4 py-2 text-xs font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">Settings & History</div>
                        <button onclick="switchBudgetTab('cat'); toggleMenu();" class="block w-full text-left px-4 py-3 hover:bg-blue-50 hover:text-blue-700 transition-colors font-medium text-sm">📁 Manage Categories</button>
                        <button onclick="switchBudgetTab('history'); toggleMenu();" class="block w-full text-left px-4 py-3 hover:bg-blue-50 hover:text-blue-700 transition-colors font-medium text-sm">📜 All Spend History</button>
                    </div>
                </div>
            </div>
            
            <!-- Budget Tabs -->
            <div id="nav-budget" class="flex gap-1">
                <button onclick="switchBudgetTab('dash')" id="tab-b-dash" class="flex-1 bg-blue-700 hover:bg-blue-800 py-3 px-1 rounded-t-lg font-medium transition-colors text-[11px] sm:text-sm md:text-base leading-tight">Dashboard</button>
                <button onclick="switchBudgetTab('trans')" id="tab-b-trans" class="flex-1 bg-blue-500 hover:bg-blue-800 py-3 px-1 rounded-t-lg font-medium transition-colors text-[11px] sm:text-sm md:text-base leading-tight">Record Spend</button>
            </div>

            <!-- Grocery Tabs -->
            <div id="nav-grocery" class="flex gap-1 hidden">
                <button onclick="switchGroceryTab('record')" id="tab-g-record" class="flex-1 bg-blue-700 hover:bg-blue-800 py-3 px-1 rounded-t-lg font-medium transition-colors text-[11px] sm:text-sm md:text-base leading-tight">Record</button>
                <button onclick="switchGroceryTab('lookup')" id="tab-g-lookup" class="flex-1 bg-blue-500 hover:bg-blue-800 py-3 px-1 rounded-t-lg font-medium transition-colors text-[11px] sm:text-sm md:text-base leading-tight">Lookup</button>
                <button onclick="switchGroceryTab('manage')" id="tab-g-manage" class="flex-1 bg-blue-500 hover:bg-blue-800 py-3 px-1 rounded-t-lg font-medium transition-colors text-[11px] sm:text-sm md:text-base leading-tight">Manage</button>
                <button onclick="switchGroceryTab('receipt')" id="tab-g-receipt" class="flex-1 bg-blue-500 hover:bg-blue-800 py-3 px-1 rounded-t-lg font-medium transition-colors text-[11px] sm:text-sm md:text-base leading-tight">Receipts</button>
            </div>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-6">

        <!-- ========================================== -->
        <!-- BUDGET APP MODULE -->
        <!-- ========================================== -->
        <div id="app-budget">

            <!-- SECTION: Budget Dashboard -->
            <section id="sec-budget-dash" class="bg-white p-6 rounded-b-lg rounded-t-none shadow-md">
                <div class="flex justify-between items-start sm:items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-semibold text-gray-700">Monthly Overview</h2>
                        <p class="text-sm font-medium text-gray-500 mt-0.5" id="dash-days-left"></p>
                    </div>
                    <button onclick="openBudgetModal()" class="text-sm bg-blue-100 text-blue-700 px-3 py-2 rounded-lg hover:bg-blue-200 transition-colors font-bold whitespace-nowrap border border-blue-200 shadow-sm mt-1 sm:mt-0">⚙️ Set Budget</button>
                </div>

                <!-- Summary Cards -->
                <div class="grid grid-cols-2 gap-3 sm:gap-4 mb-8">
                    <div class="bg-gray-50 border border-gray-200 p-3 rounded-lg shadow-sm">
                        <p class="text-[10px] sm:text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Tracked Budget</p>
                        <p id="dash-budget-total" class="text-lg sm:text-xl font-black text-gray-800">$0.00</p>
                    </div>
                    <div class="bg-gray-50 border border-gray-200 p-3 rounded-lg shadow-sm">
                        <p class="text-[10px] sm:text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Spent So Far</p>
                        <p id="dash-spent" class="text-lg sm:text-xl font-black text-red-600">$0.00</p>
                    </div>
                    <div class="bg-gray-50 border border-gray-200 p-3 rounded-lg shadow-sm">
                        <p class="text-[10px] sm:text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Remaining</p>
                        <p id="dash-remaining" class="text-lg sm:text-xl font-black text-blue-600">$0.00</p>
                    </div>
                    <div class="bg-gray-50 border border-gray-200 p-3 rounded-lg shadow-sm flex flex-col justify-center">
                        <p class="text-[10px] sm:text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Month Status</p>
                        <p id="dash-status" class="text-sm sm:text-base font-bold text-gray-400">---</p>
                    </div>
                </div>

                <!-- Category Breakdown -->
                <h3 class="font-bold text-gray-700 mb-3 border-b-2 border-gray-100 pb-2">Spending by Category</h3>
                <div id="dash-breakdown" class="mb-8">
                    <!-- Rendered by JS -->
                </div>

                <!-- Recent Transactions -->
                <h3 class="font-bold text-gray-700 mb-3 border-b-2 border-gray-100 pb-2">Recent Transactions</h3>
                <div id="dash-recent-trans" class="space-y-2">
                    <!-- Rendered by JS -->
                </div>
            </section>

            <!-- SECTION: Record Transaction -->
            <section id="sec-budget-trans" class="bg-white p-6 rounded-b-lg rounded-t-none shadow-md hidden">
                <h2 class="text-2xl font-semibold mb-4 text-gray-700">Record Spending</h2>
                <form id="budget-record-form" onsubmit="handleAddTransaction(event)">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Amount ($)</label>
                        <input type="number" id="b-trans-amount" step="0.01" required placeholder="0.00" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none text-lg">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Date</label>
                        <input type="date" id="b-trans-date" required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Category</label>
                        <div class="flex gap-2">
                            <select id="b-trans-category" required class="w-full p-3 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                                <!-- Populated via JS -->
                            </select>
                            <button type="button" onclick="openNewCategoryModal()" class="bg-gray-100 text-gray-800 border border-gray-300 px-4 rounded-lg font-bold whitespace-nowrap hover:bg-gray-200">+ New</button>
                        </div>
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Note (Optional)</label>
                        <input type="text" id="b-trans-note" placeholder="Where / What?" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                        Save Transaction
                    </button>
                </form>

                <div class="flex justify-between items-end mt-10 mb-3 border-b-2 border-gray-100 pb-2 gap-4">
                    <h3 class="font-bold text-gray-700 whitespace-nowrap">All Monthly Transactions</h3>
                    <input type="text" id="trans-search" oninput="renderAllTransactions()" placeholder="Search..." class="text-sm font-normal p-1.5 border border-gray-300 rounded focus:ring-1 focus:ring-blue-500 outline-none w-full sm:w-1/3">
                </div>
                <div id="all-trans-list" class="space-y-2">
                    <!-- Rendered by JS -->
                </div>
            </section>

            <!-- SECTION: Manage Categories -->
            <section id="sec-budget-cat" class="bg-white p-6 rounded-b-lg shadow-md hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-semibold text-gray-700">Manage Categories</h2>
                </div>
                <div class="mb-6">
                    <button onclick="openNewCategoryModal()" class="w-full bg-blue-50 text-blue-700 font-bold py-3 rounded-lg border border-blue-200 hover:bg-blue-100 transition-colors shadow-sm">
                        + Add New Category
                    </button>
                </div>
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <h3 class="font-bold text-gray-700 border-b pb-2 mb-2">Category Hierarchy</h3>
                    <div id="cat-list-container">
                        <!-- Renders a flat tree with indents -->
                    </div>
                </div>
            </section>

            <!-- SECTION: All Spend History -->
            <section id="sec-budget-history" class="bg-white p-6 rounded-b-lg shadow-md hidden">
                <h2 class="text-2xl font-semibold mb-4 text-gray-700">All Spend History</h2>
                <div class="flex flex-col md:flex-row gap-3 mb-6 bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <div class="flex-1">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Search text</label>
                        <input type="text" id="hist-search" oninput="renderHistoryTransactions()" placeholder="Search amount, note..." class="w-full p-2 border border-gray-300 rounded focus:ring-1 focus:ring-blue-500 outline-none text-sm">
                    </div>
                    <div class="flex-1">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Filter Category</label>
                        <select id="hist-category" onchange="renderHistoryTransactions()" class="w-full p-2 border border-gray-300 rounded focus:ring-1 focus:ring-blue-500 outline-none bg-white text-sm">
                            <option value="all">All Categories</option>
                            <!-- Populated via JS -->
                        </select>
                    </div>
                    <div class="flex-1">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Sort By</label>
                        <select id="hist-sort" onchange="renderHistoryTransactions()" class="w-full p-2 border border-gray-300 rounded focus:ring-1 focus:ring-blue-500 outline-none bg-white text-sm">
                            <option value="date-desc">Date (Newest First)</option>
                            <option value="date-asc">Date (Oldest First)</option>
                            <option value="amt-desc">Amount (High to Low)</option>
                            <option value="amt-asc">Amount (Low to High)</option>
                            <option value="cat-asc">Category (A to Z)</option>
                        </select>
                    </div>
                </div>
                <div id="hist-list" class="space-y-2">
                    <!-- Rendered by JS -->
                </div>
            </section>
        </div>


        <!-- ========================================== -->
        <!-- GROCERY APP MODULE (Legacy) -->
        <!-- ========================================== -->
        <div id="app-grocery" class="hidden">
            
            <!-- SECTION 1: Record Purchase -->
            <section id="sec-g-record" class="bg-white p-6 rounded-b-lg rounded-t-none shadow-md no-print hidden">
                <h2 class="text-2xl font-semibold mb-4 text-gray-700">Record a Grocery Purchase</h2>
                <form id="record-form" onsubmit="handleRecord(event)">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Barcode</label>
                        <div class="flex gap-2">
                            <input type="text" id="rec-barcode" required placeholder="Scan or type barcode" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none text-lg">
                            <button type="button" onclick="startScanner('rec-barcode')" class="bg-gray-800 text-white px-4 rounded-lg flex items-center justify-center hover:bg-gray-700 shadow" title="Scan with Camera">📷</button>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Product Name</label>
                        <input type="text" id="rec-name" required placeholder="e.g., Gallon of Milk" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none text-lg">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Ounces (OZ)</label>
                        <input type="number" id="rec-oz" step="0.01" placeholder="e.g., 16" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none text-lg transition-colors">
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Current Price ($)</label>
                        <input type="number" id="rec-price" step="0.01" required placeholder="0.00" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none text-lg">
                    </div>
                    <div class="mb-6 flex items-center bg-green-50 p-3 rounded-lg border border-green-200">
                        <input type="checkbox" id="rec-bogo" class="w-5 h-5 text-green-600 border-gray-300 rounded focus:ring-green-500">
                        <label for="rec-bogo" class="ml-3 block text-sm font-bold text-green-800 cursor-pointer">BOGO (Record as ½ Price)</label>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition-colors">Save Price</button>
                </form>
            </section>

            <!-- SECTION 2: Price Lookup -->
            <section id="sec-g-lookup" class="bg-white p-6 rounded-b-lg rounded-t-none shadow-md hidden no-print">
                <h2 class="text-2xl font-semibold mb-4 text-gray-700">Price Lookup</h2>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Scan Barcode to Lookup</label>
                    <div class="flex gap-2">
                        <input type="text" id="look-barcode" placeholder="Scan barcode..." class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none text-lg">
                        <button type="button" onclick="startScanner('look-barcode')" class="bg-gray-800 text-white px-4 rounded-lg flex items-center justify-center hover:bg-gray-700 shadow">📷</button>
                    </div>
                </div>

                <div id="look-results" class="hidden">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                        <h3 id="look-res-name" class="text-xl font-bold text-blue-800">Product Name</h3>
                        <p class="text-sm text-blue-600 mt-1">Barcode: <span id="look-res-bcode"></span> <span id="look-res-oz-wrap" class="hidden">| Size: <span id="look-res-oz" class="font-bold"></span> oz</span></p>
                    </div>
                    <h4 class="font-semibold text-gray-700 mb-2">Price History</h4>
                    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                </tr>
                            </thead>
                            <tbody id="look-res-history" class="bg-white divide-y divide-gray-200"></tbody>
                        </table>
                    </div>
                </div>
                <div id="look-notfound" class="hidden text-center py-6 text-gray-500">Item not found. Try recording it first!</div>
            </section>

            <!-- SECTION 3: Manage / Search -->
            <section id="sec-g-manage" class="bg-white p-6 rounded-b-lg rounded-t-none shadow-md hidden no-print">
                <h2 class="text-2xl font-semibold mb-4 text-gray-700">Search & Manage Items</h2>
                <div class="mb-4">
                    <input type="text" id="search-query" placeholder="Search by product name..." onkeyup="handleSearch()" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none text-lg">
                </div>
                <div id="search-results" class="space-y-3"><p class="text-gray-500 text-center py-4">Type to search for items.</p></div>
            </section>

            <!-- SECTION 4: Receipt Builder -->
            <section id="sec-g-receipt" class="bg-white p-6 rounded-b-lg rounded-t-none shadow-md hidden">
                <h2 class="text-2xl font-semibold mb-4 text-gray-700 no-print">Grocery Receipt Builder</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4 no-print">
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Start Date & Time</label>
                        <input type="datetime-local" id="recp-start" class="w-full p-2 border border-gray-300 rounded-lg text-sm bg-gray-50">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">End Date & Time</label>
                        <input type="datetime-local" id="recp-end" class="w-full p-2 border border-gray-300 rounded-lg text-sm bg-gray-50">
                    </div>
                </div>
                <button onclick="generateReceipt()" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition-colors mb-6 no-print">Generate Receipt</button>

                <div id="receipt-results" class="hidden">
                    <div id="receipt-printable" class="bg-[#fdfbf7] border border-gray-300 shadow-sm rounded p-4 sm:p-6 font-mono text-sm max-w-sm mx-auto text-gray-800">
                        <div class="text-center mb-4 border-b border-dashed border-gray-400 pb-2">
                            <h3 class="font-bold text-xl uppercase tracking-widest">GROCERY RUN</h3>
                            <p id="receipt-date-range" class="text-[10px] text-gray-500 mt-1"></p>
                        </div>
                        <div id="receipt-items" class="space-y-3 mb-4 border-b border-dashed border-gray-400 pb-4"></div>
                        <div class="space-y-2">
                            <div class="flex justify-between font-bold text-gray-700"><span>SUBTOTAL</span><span id="receipt-subtotal">$0.00</span></div>
                            <div class="flex justify-between items-center text-gray-700">
                                <span class="font-bold">TAX</span>
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center no-print text-gray-500">
                                        <input type="number" id="receipt-tax-rate" step="0.01" placeholder="Rate" oninput="calculateTaxFromRate()" class="w-14 p-1 border-b border-gray-400 focus:border-blue-500 focus:outline-none text-right font-mono bg-transparent text-xs">
                                        <span class="ml-1 text-xs">%</span>
                                    </div>
                                    <div class="flex items-center">
                                        <span class="mr-1">$</span>
                                        <input type="number" id="receipt-tax" step="0.01" value="0.00" oninput="handleManualTax()" class="w-20 p-1 border-b border-gray-400 focus:border-blue-500 focus:outline-none text-right font-mono bg-transparent">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-between font-bold text-xl mt-4 pt-4 border-t-2 border-gray-800 text-black"><span>TOTAL</span><span id="receipt-total">$0.00</span></div>
                    </div>
                    <div class="text-center mt-6 no-print">
                        <button onclick="window.print()" class="bg-gray-800 text-white px-8 py-2 rounded-lg font-bold shadow hover:bg-gray-700 transition-colors">🖨️ Print Receipt</button>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- ========================================== -->
    <!-- MODALS (Global Overlays) -->
    <!-- ========================================== -->

    <!-- Category Transactions Modal -->
    <div id="cat-trans-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-[60]">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md p-6 max-h-[90vh] flex flex-col">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800" id="cat-trans-title">Category Transactions</h3>
                <button onclick="closeCatTransModal()" class="text-gray-500 hover:text-gray-800 text-3xl leading-none">&times;</button>
            </div>
            <div class="overflow-y-auto flex-1 pr-2 space-y-2" id="cat-trans-list">
                <!-- Renders specific category transactions dynamically -->
            </div>
            <div class="mt-4 pt-4 border-t border-gray-200">
                <button onclick="closeCatTransModal()" class="w-full bg-gray-200 text-gray-800 py-2 rounded-lg font-medium hover:bg-gray-300 transition-colors">Close</button>
            </div>
        </div>
    </div>

    <!-- Edit Total Budget Modal -->
    <div id="edit-budget-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-sm p-6">
            <h3 class="text-xl font-bold mb-4">Set Monthly Budget Limit</h3>
            <form onsubmit="handleSetTotalBudget(event)">
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Total Budget Amount ($)</label>
                    <input type="number" id="edit-budget-total" step="0.01" required class="w-full p-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex space-x-3">
                    <button type="button" onclick="closeBudgetModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 rounded-lg font-medium hover:bg-gray-300 transition-colors">Cancel</button>
                    <button type="submit" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create New Category Modal -->
    <div id="new-category-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-[60]">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-sm p-6">
            <h3 class="text-xl font-bold mb-4">New Category</h3>
            <form onsubmit="handleCreateCategory(event)">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Category Name</label>
                    <input type="text" id="new-cat-name" required placeholder="e.g. Eating Out" class="w-full p-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4 flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200">
                    <input type="checkbox" id="new-cat-tracked" checked class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="new-cat-tracked" class="ml-3 block text-sm font-bold text-gray-700 cursor-pointer">Track in Metrics</label>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Monthly Budget Allocation ($)</label>
                    <input type="number" id="new-cat-budget" step="0.01" placeholder="0.00" class="w-full p-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Directly allocated to this level. Child categories roll up automatically.</p>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Parent Category (Optional)</label>
                    <select id="new-cat-parent" class="w-full p-3 border border-gray-300 rounded-lg bg-white outline-none focus:ring-2 focus:ring-blue-500">
                        <!-- Populated via JS -->
                    </select>
                </div>
                <div class="flex space-x-3">
                    <button type="button" onclick="closeNewCategoryModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 rounded-lg font-medium hover:bg-gray-300 transition-colors">Cancel</button>
                    <button type="submit" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors">Create</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="edit-category-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-[60]">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-sm p-6">
            <h3 class="text-xl font-bold mb-4">Edit Category</h3>
            <form onsubmit="handleUpdateCategory(event)">
                <input type="hidden" id="edit-cat-id">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Category Name</label>
                    <input type="text" id="edit-cat-name" required class="w-full p-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4 flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200">
                    <input type="checkbox" id="edit-cat-tracked" class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="edit-cat-tracked" class="ml-3 block text-sm font-bold text-gray-700 cursor-pointer">Track in Metrics</label>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Monthly Budget Allocation ($)</label>
                    <input type="number" id="edit-cat-budget" step="0.01" placeholder="0.00" class="w-full p-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Direct allocation only. Do not manually sum children here.</p>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Parent Category</label>
                    <select id="edit-cat-parent" class="w-full p-3 border border-gray-300 rounded-lg bg-white outline-none focus:ring-2 focus:ring-blue-500">
                    </select>
                </div>
                <div class="flex space-x-2">
                    <button type="button" onclick="handleDeleteCategory()" class="flex-1 bg-red-100 text-red-700 py-2 rounded-lg font-medium hover:bg-red-200 transition-colors">Delete</button>
                    <button type="button" onclick="closeEditCategoryModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 rounded-lg font-medium hover:bg-gray-300 transition-colors">Cancel</button>
                    <button type="submit" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Transaction Modal -->
    <div id="edit-transaction-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-[60]">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-sm p-6">
            <h3 class="text-xl font-bold mb-4">Edit Transaction</h3>
            <form onsubmit="handleUpdateTransaction(event)">
                <input type="hidden" id="edit-trans-id">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Amount ($)</label>
                    <input type="number" id="edit-trans-amount" step="0.01" required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Date</label>
                    <input type="date" id="edit-trans-date" required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Category</label>
                    <select id="edit-trans-category" required class="w-full p-3 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                        <!-- Populated via JS -->
                    </select>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Note (Optional)</label>
                    <input type="text" id="edit-trans-note" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div class="flex space-x-3">
                    <button type="button" onclick="closeEditTransactionModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 rounded-lg font-medium hover:bg-gray-300 transition-colors">Cancel</button>
                    <button type="submit" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Grocery: Modal for Editing Item & Viewing History -->
    <div id="edit-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex flex-col items-center justify-center p-4 z-50 no-print">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md p-6 flex flex-col max-h-[90vh]">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold">Manage Grocery Product</h3>
                <button type="button" onclick="closeGroceryEditModal()" class="text-gray-500 hover:text-gray-800 text-3xl leading-none">&times;</button>
            </div>
            
            <div class="overflow-y-auto pr-2 flex-1">
                <form id="edit-form" onsubmit="submitGroceryEdit(event)">
                    <input type="hidden" id="edit-old-barcode">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Product Name</label>
                        <input type="text" id="edit-name" required class="w-full p-3 border border-gray-300 rounded-lg">
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Barcode</label>
                            <input type="text" id="edit-barcode" required class="w-full p-3 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Ounces (OZ)</label>
                            <input type="number" id="edit-oz" step="0.01" class="w-full p-3 border border-gray-300 rounded-lg">
                        </div>
                    </div>
                    <div class="flex space-x-3 mb-6">
                        <button type="button" onclick="closeGroceryEditModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 rounded-lg font-medium">Cancel</button>
                        <button type="submit" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium">Save Changes</button>
                    </div>
                </form>

                <div class="mt-4 border-t pt-4 border-gray-200">
                    <div class="flex justify-between items-center mb-2">
                        <h4 class="font-bold text-gray-700">Purchase History</h4>
                        <button type="button" onclick="toggleGroceryGraph()" class="text-sm bg-blue-100 text-blue-700 px-3 py-1 rounded-lg hover:bg-blue-200 transition-colors font-medium">📊 View Graph</button>
                    </div>
                    <div id="graph-container" class="hidden mb-4 relative w-full h-48"><canvas id="priceChart"></canvas></div>
                    <div class="bg-gray-50 border border-gray-200 rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Del</th>
                                </tr>
                            </thead>
                            <tbody id="edit-history-list" class="bg-white divide-y divide-gray-200 text-sm"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-200 text-center">
                <button type="button" onclick="deleteEntireGroceryItem()" class="text-red-600 hover:text-red-800 text-sm font-bold flex items-center justify-center w-full py-2 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">🗑️ Delete Entire Product Forever</button>
            </div>
        </div>
    </div>

    <!-- Scanner Modal -->
    <div id="scanner-modal" class="fixed inset-0 bg-black bg-opacity-90 hidden flex flex-col items-center justify-center z-[60] p-4 no-print">
        <div class="w-full max-w-md bg-white rounded-lg overflow-hidden relative">
            <div class="p-4 bg-gray-800 text-white flex justify-between items-center">
                <h3 class="font-bold">Scan Barcode</h3>
                <button onclick="stopScanner()" class="text-white hover:text-red-400 text-2xl font-bold leading-none">&times;</button>
            </div>
            <div id="reader" class="w-full bg-black"></div>
        </div>
        <button onclick="stopScanner()" class="mt-6 bg-red-600 text-white px-8 py-3 rounded-full font-bold shadow-lg hover:bg-red-700 transition-colors">Cancel Scanning</button>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-4 right-4 bg-gray-800 text-white px-6 py-3 rounded-lg shadow-xl transform translate-y-20 opacity-0 transition-all duration-300 z-[100] font-medium no-print">
        Success message
    </div>

    <!-- Javascript Logic -->
    <script>
        // ==========================================
        // PWA Service Worker Registration
        // ==========================================
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('?sw=1').then(reg => {
                    console.log('PWA Service Worker registered.', reg.scope);
                }).catch(err => console.log('SW registration failed:', err));
            });
        }

        // ==========================================
        // APP INITIALIZATION & NAVIGATION
        // ==========================================
        
        document.addEventListener("DOMContentLoaded", () => {
            initReceiptDates();
            document.getElementById('b-trans-date').valueAsDate = new Date();
            switchApp('budget'); // Start on budget app by default
        });

        // Close menu if clicking outside of it
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('settings-menu');
            const btn = document.getElementById('menu-btn');
            if (menu && !menu.classList.contains('hidden')) {
                if (!menu.contains(event.target) && !btn.contains(event.target)) {
                    menu.classList.add('hidden');
                }
            }
        });

        function toggleMenu() {
            document.getElementById('settings-menu').classList.toggle('hidden');
        }

        function switchApp(appName) {
            document.getElementById('app-selector').value = appName;
            
            if (appName === 'budget') {
                document.getElementById('app-budget').classList.remove('hidden');
                document.getElementById('app-grocery').classList.add('hidden');
                document.getElementById('nav-budget').classList.remove('hidden');
                document.getElementById('nav-grocery').classList.add('hidden');
                document.getElementById('budget-menu-container').classList.remove('hidden');
                loadBudgetData(); // Load fresh budget data from server
                switchBudgetTab('dash');
            } else {
                document.getElementById('app-budget').classList.add('hidden');
                document.getElementById('app-grocery').classList.remove('hidden');
                document.getElementById('nav-budget').classList.add('hidden');
                document.getElementById('nav-grocery').classList.remove('hidden');
                document.getElementById('budget-menu-container').classList.add('hidden');
                switchGroceryTab('record');
            }
        }

        function switchBudgetTab(tabId) {
            ['dash', 'trans', 'cat', 'history'].forEach(id => {
                const sec = document.getElementById(`sec-budget-${id}`);
                if (sec) sec.classList.add('hidden');
                const tab = document.getElementById(`tab-b-${id}`);
                if (tab) tab.classList.replace('bg-blue-700', 'bg-blue-500');
            });
            const activeSec = document.getElementById(`sec-budget-${tabId}`);
            if (activeSec) activeSec.classList.remove('hidden');
            const activeTab = document.getElementById(`tab-b-${tabId}`);
            if (activeTab) activeTab.classList.replace('bg-blue-500', 'bg-blue-700');
            
            if (tabId === 'history') renderHistoryTransactions();
        }

        function switchGroceryTab(tabId) {
            ['record', 'lookup', 'manage', 'receipt'].forEach(id => {
                document.getElementById(`sec-g-${id}`).classList.add('hidden');
                document.getElementById(`tab-g-${id}`).classList.replace('bg-blue-700', 'bg-blue-500');
            });
            document.getElementById(`sec-g-${tabId}`).classList.remove('hidden');
            document.getElementById(`tab-g-${tabId}`).classList.replace('bg-blue-500', 'bg-blue-700');
            if(tabId === 'manage') handleSearch();
        }

        function showToast(message, isError = false) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-xl transform transition-all duration-300 z-[100] font-medium ${isError ? 'bg-red-600 text-white' : 'bg-gray-800 text-white'}`;
            toast.style.transform = 'translateY(0)';
            toast.style.opacity = '1';
            setTimeout(() => {
                toast.style.transform = 'translateY(20px)';
                toast.style.opacity = '0';
            }, 3000);
        }

        function generateUUID() {
            if (typeof crypto !== 'undefined' && crypto.randomUUID) return crypto.randomUUID();
            return Date.now().toString(36) + Math.random().toString(36).substring(2);
        }


        // ==========================================
        // BUDGET MODULE LOGIC
        // ==========================================
        
        let budgetData = { total: 0, categories: [], transactions: [] };

        async function loadBudgetData() {
            try {
                const res = await fetch('?api=budget_get');
                const data = await res.json();
                if (data.success) {
                    budgetData = data.budget;
                    renderBudgetDashboard();
                    renderAllTransactions(); // Refresh the list in Record tab
                    renderCategoryOptions();
                    
                    // Refresh history tab if active
                    const historySec = document.getElementById('sec-budget-history');
                    if (historySec && !historySec.classList.contains('hidden')) {
                        renderHistoryTransactions();
                    }
                }
            } catch (e) {
                showToast("Failed to load budget data", true);
            }
        }

        // --- HIERARCHY / TRACKING HELPERS ---

        function isCategoryTracked(catId) {
            if (!catId) return true;
            let current = budgetData.categories.find(c => c.id === catId);
            while (current) {
                if (current.tracked === false) return false;
                if (!current.parentId) break;
                current = budgetData.categories.find(c => c.id === current.parentId);
            }
            return true;
        }

        function getCategorySpentRecursive(catId, transactions) {
            let cat = budgetData.categories.find(c => c.id === catId);
            if (cat && cat.tracked === false) return 0; // Exclude entire untracked branch
            
            let spent = transactions.filter(t => t.categoryId === catId).reduce((sum, t) => sum + parseFloat(t.amount), 0);
            const children = budgetData.categories.filter(c => c.parentId === catId);
            children.forEach(child => { spent += getCategorySpentRecursive(child.id, transactions); });
            return spent;
        }

        function getCategoryAllocatedRecursive(catId) {
            let cat = budgetData.categories.find(c => c.id === catId);
            if (cat && cat.tracked === false) return 0; // Exclude entire untracked branch

            let allocated = parseFloat(cat?.allocated || 0);
            const children = budgetData.categories.filter(c => c.parentId === catId);
            children.forEach(child => { allocated += getCategoryAllocatedRecursive(child.id); });
            return allocated;
        }

        // Used solely to subtract off-books allocation from the global budget
        function getRawCategoryAllocatedRecursive(catId) {
            let cat = budgetData.categories.find(c => c.id === catId);
            let allocated = parseFloat(cat?.allocated || 0);
            const children = budgetData.categories.filter(c => c.parentId === catId);
            children.forEach(child => { allocated += getRawCategoryAllocatedRecursive(child.id); });
            return allocated;
        }

        // Helper to get array of all ID's beneath a category (including itself)
        function getCategoryAndChildrenIds(catId) {
            let ids = [catId];
            const children = budgetData.categories.filter(c => c.parentId === catId);
            children.forEach(child => {
                ids = ids.concat(getCategoryAndChildrenIds(child.id));
            });
            return ids;
        }

        // --- DASHBOARD ---
        function renderBudgetDashboard() {
            const now = new Date();
            const currentMonth = now.getMonth();
            const currentYear = now.getFullYear();
            
            const monthlyTrans = budgetData.transactions.filter(t => {
                const [y, m, d] = t.date.split('-');
                const localDate = new Date(y, m - 1, d);
                return localDate.getMonth() === currentMonth && localDate.getFullYear() === currentYear;
            });

            // Calculate spent ONLY for tracked categories
            const trackedMonthlyTrans = monthlyTrans.filter(t => isCategoryTracked(t.categoryId));
            const totalSpent = trackedMonthlyTrans.reduce((sum, t) => sum + parseFloat(t.amount), 0);

            // Subtract untracked category allocations from the global visible budget
            let untrackedAllocated = 0;
            budgetData.categories.forEach(c => {
                if (c.tracked === false) {
                    // Only process the highest level untracked categories to prevent double counting
                    const parentTracked = c.parentId ? isCategoryTracked(c.parentId) : true;
                    if (parentTracked) {
                        untrackedAllocated += getRawCategoryAllocatedRecursive(c.id);
                    }
                }
            });

            const displayBudgetTotal = (parseFloat(budgetData.total) || 0) - untrackedAllocated;
            const remaining = displayBudgetTotal - totalSpent;

            // "On Track" Math & Days Left Math
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
            const currentDay = now.getDate();
            const percentTimePassed = currentDay / daysInMonth;
            const percentSpent = displayBudgetTotal > 0 ? (totalSpent / displayBudgetTotal) : 0;
            
            const daysLeft = daysInMonth - currentDay;
            const daysLeftText = daysLeft === 0 ? "Last day of the month!" : `⏳ ${daysLeft} days left in the month`;
            document.getElementById('dash-days-left').textContent = daysLeftText;

            const statusEl = document.getElementById('dash-status');
            if (displayBudgetTotal === 0) {
                statusEl.textContent = "⚠️ Budget Not Set";
                statusEl.className = "text-sm sm:text-base font-bold text-yellow-600";
            } else if (percentSpent <= percentTimePassed) {
                statusEl.textContent = "🟢 On Track";
                statusEl.className = "text-sm sm:text-base font-bold text-green-600";
            } else {
                statusEl.textContent = "🔴 Overspending";
                statusEl.className = "text-sm sm:text-base font-bold text-red-600";
            }

            document.getElementById('dash-budget-total').textContent = `$${displayBudgetTotal.toFixed(2)}`;
            document.getElementById('dash-spent').textContent = `$${totalSpent.toFixed(2)}`;
            
            const remEl = document.getElementById('dash-remaining');
            remEl.textContent = remaining < 0 ? `-$${Math.abs(remaining).toFixed(2)}` : `$${remaining.toFixed(2)}`;
            remEl.className = remaining < 0 ? 'text-lg sm:text-xl font-black text-red-600' : 'text-lg sm:text-xl font-black text-blue-600';

            renderCategoryBreakdown(trackedMonthlyTrans, percentTimePassed);
            renderRecentTransactions(trackedMonthlyTrans);
        }

        function renderCategoryBreakdown(monthlyTrans, pctTimePassed) {
            const rootCategories = budgetData.categories.filter(c => !c.parentId && c.tracked !== false);
            rootCategories.sort((a, b) => a.name.localeCompare(b.name));
            let html = '';
            
            rootCategories.forEach(root => {
                const spent = getCategorySpentRecursive(root.id, monthlyTrans);
                const allocated = getCategoryAllocatedRecursive(root.id);
                
                let catStatus = '';
                if (allocated > 0) {
                    catStatus = (spent / allocated) <= pctTimePassed 
                        ? '<span title="On Track" class="text-[10px] ml-2">🟢</span>' 
                        : '<span title="Overspending" class="text-[10px] ml-2">🔴</span>';
                }

                if (spent > 0 || allocated > 0) {
                    const pct = allocated > 0 ? Math.min(100, (spent / allocated) * 100) : (spent > 0 ? 100 : 0);
                    const color = pct >= 100 ? 'bg-red-500' : 'bg-blue-500';
                    html += `
                    <div class="mb-4">
                        <div class="flex justify-between items-center font-bold text-gray-800 pb-1">
                            <button onclick="viewCategoryTransactions('${root.id}')" class="flex items-center hover:text-blue-600 hover:underline transition-colors text-left" title="Click to view transactions">${root.name} ${catStatus}</button>
                            <span>$${spent.toFixed(2)} <span class="text-gray-400 font-medium text-sm">/ $${allocated.toFixed(2)}</span></span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2 mb-2 overflow-hidden shadow-inner">
                            <div class="${color} h-2 rounded-full transition-all duration-500" style="width: ${pct}%"></div>
                        </div>
                        ${renderChildrenBreakdown(root.id, monthlyTrans, '', pctTimePassed)}
                    </div>`;
                }
            });
            document.getElementById('dash-breakdown').innerHTML = html || '<p class="text-gray-500 text-sm italic">No tracked budget allocations or spending yet this month.</p>';
        }

        function renderChildrenBreakdown(parentId, monthlyTrans, prefix, pctTimePassed) {
            const children = budgetData.categories.filter(c => c.parentId === parentId && c.tracked !== false);
            children.sort((a, b) => a.name.localeCompare(b.name));
            let html = '';
            children.forEach(child => {
                const spent = getCategorySpentRecursive(child.id, monthlyTrans);
                const allocated = getCategoryAllocatedRecursive(child.id);
                
                let catStatus = '';
                if (allocated > 0) {
                    catStatus = (spent / allocated) <= pctTimePassed 
                        ? '<span title="On Track" class="text-[10px] ml-1">🟢</span>' 
                        : '<span title="Overspending" class="text-[10px] ml-1">🔴</span>';
                }

                if (spent > 0 || allocated > 0) {
                    html += `
                    <div class="flex justify-between items-center text-sm text-gray-600 py-1 pl-4 border-t border-gray-100 last:border-0">
                        <span class="truncate pr-2 flex items-center">
                            <span class="text-gray-300 mr-1">↳</span>
                            <button onclick="viewCategoryTransactions('${child.id}')" class="hover:text-blue-600 hover:underline transition-colors flex items-center" title="Click to view transactions">${prefix}${child.name} ${catStatus}</button>
                        </span>
                        <span>$${spent.toFixed(2)} <span class="text-gray-400 text-xs">/ $${allocated.toFixed(2)}</span></span>
                    </div>
                    ${renderChildrenBreakdown(child.id, monthlyTrans, prefix + '— ', pctTimePassed)}
                    `;
                }
            });
            return html;
        }

        function viewCategoryTransactions(catId) {
            const cat = budgetData.categories.find(c => c.id === catId);
            if (!cat) return;

            document.getElementById('cat-trans-title').textContent = `${cat.name} (Current Month)`;
            const now = new Date();
            const currentMonth = now.getMonth();
            const currentYear = now.getFullYear();

            // Include child categories recursively so the sum matches the "Spent" column in the dashboard
            const allCatIds = getCategoryAndChildrenIds(catId);

            const monthlyTrans = budgetData.transactions.filter(t => {
                const [y, m, d] = t.date.split('-');
                const localDate = new Date(y, m - 1, d);
                return localDate.getMonth() === currentMonth && localDate.getFullYear() === currentYear && allCatIds.includes(t.categoryId);
            });

            const container = document.getElementById('cat-trans-list');
            if (monthlyTrans.length === 0) {
                container.innerHTML = '<p class="text-sm text-gray-500 italic py-4 text-center">No transactions recorded for this category.</p>';
            } else {
                let sorted = [...monthlyTrans].sort((a, b) => new Date(b.date) - new Date(a.date));
                let html = '';
                sorted.forEach(t => {
                    const c = budgetData.categories.find(x => x.id === t.categoryId);
                    const cName = c ? c.name : 'Unknown';
                    const [y, m, d] = t.date.split('-');
                    const dateStr = new Date(y, m - 1, d).toLocaleDateString(undefined, {month:'short', day:'numeric'});
                    html += `
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 flex justify-between items-center shadow-sm">
                        <div class="flex-1 overflow-hidden pr-2">
                            <p class="font-bold text-gray-800 text-sm truncate flex items-center">${cName} <span class="text-gray-400 font-normal ml-2 text-xs">${dateStr}</span></p>
                            ${t.note ? `<p class="text-xs text-gray-500 truncate mt-0.5">${t.note}</p>` : ''}
                        </div>
                        <span class="font-bold text-gray-900 shrink-0">$${parseFloat(t.amount).toFixed(2)}</span>
                    </div>
                    `;
                });
                container.innerHTML = html;
            }

            document.getElementById('cat-trans-modal').classList.remove('hidden');
        }

        function closeCatTransModal() {
            document.getElementById('cat-trans-modal').classList.add('hidden');
        }

        function renderRecentTransactions(monthlyTrans) {
            const container = document.getElementById('dash-recent-trans');
            if (monthlyTrans.length === 0) {
                container.innerHTML = '<p class="text-sm text-gray-500 italic">No recent transactions.</p>';
                return;
            }
            
            // Sort newest first
            let sorted = [...monthlyTrans].sort((a, b) => new Date(b.date) - new Date(a.date));
            
            let html = '';
            sorted.slice(0, 5).forEach(t => { 
                const cat = budgetData.categories.find(c => c.id === t.categoryId);
                const catName = cat ? cat.name : 'Unknown';
                const [y, m, d] = t.date.split('-');
                const dateStr = new Date(y, m - 1, d).toLocaleDateString(undefined, {month:'short', day:'numeric'});
                
                html += `
                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 flex justify-between items-center shadow-sm">
                    <div class="flex-1 overflow-hidden pr-2">
                        <p class="font-bold text-gray-800 text-sm truncate">${catName} <span class="text-gray-400 font-normal ml-2 text-xs">${dateStr}</span></p>
                        ${t.note ? `<p class="text-xs text-gray-500 truncate mt-0.5">${t.note}</p>` : ''}
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-bold text-gray-900">$${parseFloat(t.amount).toFixed(2)}</span>
                    </div>
                </div>
                `;
            });
            container.innerHTML = html;
        }

        function renderAllTransactions() {
            const now = new Date();
            const currentMonth = now.getMonth();
            const currentYear = now.getFullYear();
            const searchQuery = document.getElementById('trans-search')?.value.toLowerCase() || '';
            
            // Fetch ALL transactions including untracked for management UI
            let monthlyTrans = budgetData.transactions.filter(t => {
                const [y, m, d] = t.date.split('-');
                const localDate = new Date(y, m - 1, d);
                return localDate.getMonth() === currentMonth && localDate.getFullYear() === currentYear;
            });

            // Filter by search query if text exists
            if (searchQuery) {
                monthlyTrans = monthlyTrans.filter(t => {
                    const cat = budgetData.categories.find(c => c.id === t.categoryId);
                    const catName = cat ? cat.name.toLowerCase() : 'unknown';
                    const amountStr = t.amount.toString();
                    const noteStr = (t.note || '').toLowerCase();
                    const dateStr = t.date;
                    
                    return catName.includes(searchQuery) || amountStr.includes(searchQuery) || noteStr.includes(searchQuery) || dateStr.includes(searchQuery);
                });
            }

            const container = document.getElementById('all-trans-list');
            if (monthlyTrans.length === 0) {
                container.innerHTML = '<p class="text-sm text-gray-500 italic">No transactions found.</p>';
                return;
            }

            let sorted = [...monthlyTrans].sort((a, b) => new Date(b.date) - new Date(a.date));
            
            let html = '';
            sorted.forEach(t => { 
                const cat = budgetData.categories.find(c => c.id === t.categoryId);
                const catName = cat ? cat.name : 'Unknown';
                const [y, m, d] = t.date.split('-');
                const dateStr = new Date(y, m - 1, d).toLocaleDateString(undefined, {month:'short', day:'numeric'});
                const untrackedTag = isCategoryTracked(t.categoryId) ? '' : '<span title="Not tracked in metrics" class="text-[12px] ml-1">🙈</span>';
                
                html += `
                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 flex justify-between items-center shadow-sm">
                    <div class="flex-1 overflow-hidden pr-2">
                        <p class="font-bold text-gray-800 text-sm truncate flex items-center">${catName} ${untrackedTag} <span class="text-gray-400 font-normal ml-2 text-xs">${dateStr}</span></p>
                        ${t.note ? `<p class="text-xs text-gray-500 truncate mt-0.5">${t.note}</p>` : ''}
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="font-bold text-gray-900">$${parseFloat(t.amount).toFixed(2)}</span>
                        <button onclick="openEditBudgetTrans('${t.id}')" class="text-gray-400 hover:text-blue-600 transition-colors text-lg" title="Edit">✏️</button>
                        <button onclick="deleteBudgetTrans('${t.id}')" class="text-gray-400 hover:text-red-500 transition-colors text-lg" title="Delete">🗑️</button>
                    </div>
                </div>
                `;
            });
            container.innerHTML = html;
        }

        // --- ALL SPEND HISTORY ---
        function renderHistoryTransactions() {
            const searchQuery = document.getElementById('hist-search').value.toLowerCase();
            const categoryFilter = document.getElementById('hist-category').value;
            const sortBy = document.getElementById('hist-sort').value;

            let filteredTrans = budgetData.transactions.filter(t => {
                const cat = budgetData.categories.find(c => c.id === t.categoryId);
                const catName = cat ? cat.name.toLowerCase() : 'unknown';
                const amountStr = t.amount.toString();
                const noteStr = (t.note || '').toLowerCase();
                const dateStr = t.date;
                
                // Match search
                const matchesSearch = !searchQuery || catName.includes(searchQuery) || amountStr.includes(searchQuery) || noteStr.includes(searchQuery) || dateStr.includes(searchQuery);
                
                // Match category
                let matchesCat = true;
                if (categoryFilter !== 'all') {
                    // Includes child categories in the filter
                    const validIds = getCategoryAndChildrenIds(categoryFilter);
                    matchesCat = validIds.includes(t.categoryId);
                }

                return matchesSearch && matchesCat;
            });

            // Sort
            filteredTrans.sort((a, b) => {
                if (sortBy === 'date-desc') return new Date(b.date) - new Date(a.date);
                if (sortBy === 'date-asc') return new Date(a.date) - new Date(b.date);
                if (sortBy === 'amt-desc') return parseFloat(b.amount) - parseFloat(a.amount);
                if (sortBy === 'amt-asc') return parseFloat(a.amount) - parseFloat(b.amount);
                if (sortBy === 'cat-asc') {
                    const catA = budgetData.categories.find(c => c.id === a.categoryId)?.name || 'Unknown';
                    const catB = budgetData.categories.find(c => c.id === b.categoryId)?.name || 'Unknown';
                    return catA.localeCompare(catB);
                }
                return 0;
            });

            const container = document.getElementById('hist-list');
            if (filteredTrans.length === 0) {
                container.innerHTML = '<p class="text-sm text-gray-500 italic py-4 text-center">No transactions found matching criteria.</p>';
                return;
            }

            let html = '';
            filteredTrans.forEach(t => { 
                const cat = budgetData.categories.find(c => c.id === t.categoryId);
                const catName = cat ? cat.name : 'Unknown';
                const [y, m, d] = t.date.split('-');
                const dateStr = new Date(y, m - 1, d).toLocaleDateString(undefined, {year: 'numeric', month:'short', day:'numeric'});
                const untrackedTag = isCategoryTracked(t.categoryId) ? '' : '<span title="Not tracked in metrics" class="text-[12px] ml-1">🙈</span>';
                
                html += `
                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 flex justify-between items-center shadow-sm">
                    <div class="flex-1 overflow-hidden pr-2">
                        <p class="font-bold text-gray-800 text-sm truncate flex items-center">${catName} ${untrackedTag} <span class="text-gray-400 font-normal ml-2 text-xs">${dateStr}</span></p>
                        ${t.note ? `<p class="text-xs text-gray-500 truncate mt-0.5">${t.note}</p>` : ''}
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="font-bold text-gray-900">$${parseFloat(t.amount).toFixed(2)}</span>
                        <button onclick="openEditBudgetTrans('${t.id}')" class="text-gray-400 hover:text-blue-600 transition-colors text-lg" title="Edit">✏️</button>
                        <button onclick="deleteBudgetTrans('${t.id}')" class="text-gray-400 hover:text-red-500 transition-colors text-lg" title="Delete">🗑️</button>
                    </div>
                </div>
                `;
            });
            container.innerHTML = html;
        }

        // --- BUDGET ACTIONS ---
        function openBudgetModal() {
            document.getElementById('edit-budget-total').value = budgetData.total || '';
            document.getElementById('edit-budget-modal').classList.remove('hidden');
        }
        function closeBudgetModal() { document.getElementById('edit-budget-modal').classList.add('hidden'); }

        async function handleSetTotalBudget(e) {
            e.preventDefault();
            const total = document.getElementById('edit-budget-total').value;
            const res = await fetch('?api=budget_set_total', { method: 'POST', body: JSON.stringify({ total }) });
            if ((await res.json()).success) {
                budgetData.total = parseFloat(total);
                renderBudgetDashboard();
                closeBudgetModal();
                showToast("Monthly budget limit saved.");
            }
        }

        // --- TRANSACTIONS ---
        async function handleAddTransaction(e) {
            e.preventDefault();
            const amount = document.getElementById('b-trans-amount').value;
            const date = document.getElementById('b-trans-date').value;
            const catId = document.getElementById('b-trans-category').value;
            const note = document.getElementById('b-trans-note').value;

            if(!catId) { showToast("Please select or create a category.", true); return; }

            const res = await fetch('?api=budget_add_transaction', {
                method: 'POST',
                body: JSON.stringify({ id: generateUUID(), amount, date, categoryId: catId, note })
            });
            if ((await res.json()).success) {
                showToast("Transaction saved successfully!");
                document.getElementById('b-trans-amount').value = '';
                document.getElementById('b-trans-note').value = '';
                loadBudgetData(); // Refresh state
            }
        }

        function openEditBudgetTrans(id) {
            const t = budgetData.transactions.find(x => x.id === id);
            if (!t) return;

            document.getElementById('edit-trans-id').value = t.id;
            document.getElementById('edit-trans-amount').value = t.amount;
            document.getElementById('edit-trans-date').value = t.date;
            document.getElementById('edit-trans-note').value = t.note || '';
            
            // Setup Categories
            const tree = buildCategoryTree(budgetData.categories);
            let transHtml = '<option value="" disabled>-- Select Category --</option>';
            tree.forEach(c => { transHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            
            const select = document.getElementById('edit-trans-category');
            select.innerHTML = transHtml;
            select.value = t.categoryId;

            document.getElementById('edit-transaction-modal').classList.remove('hidden');
        }

        function closeEditTransactionModal() {
            document.getElementById('edit-transaction-modal').classList.add('hidden');
        }

        async function handleUpdateTransaction(e) {
            e.preventDefault();
            const id = document.getElementById('edit-trans-id').value;
            const amount = document.getElementById('edit-trans-amount').value;
            const date = document.getElementById('edit-trans-date').value;
            const categoryId = document.getElementById('edit-trans-category').value;
            const note = document.getElementById('edit-trans-note').value;

            const res = await fetch('?api=budget_edit_transaction', {
                method: 'POST', body: JSON.stringify({ id, amount, date, categoryId, note })
            });
            if ((await res.json()).success) {
                showToast("Transaction updated!");
                await loadBudgetData();
                closeEditTransactionModal();
            }
        }

        async function deleteBudgetTrans(id) {
            if(!confirm("Are you sure you want to delete this transaction?")) return;
            const res = await fetch('?api=budget_del_transaction', { method: 'POST', body: JSON.stringify({ id }) });
            if((await res.json()).success) {
                showToast("Transaction deleted.");
                loadBudgetData();
            }
        }

        // --- CATEGORIES ---
        function buildCategoryTree(categories, parentId = null, prefix = '') {
            let result = [];
            let children = categories.filter(c => c.parentId === parentId);
            children.sort((a, b) => a.name.localeCompare(b.name));
            
            children.forEach(child => {
                result.push({ ...child, displayName: prefix + child.name });
                result = result.concat(buildCategoryTree(categories, child.id, prefix + '— '));
            });
            return result;
        }

        function renderCategoryOptions() {
            const tree = buildCategoryTree(budgetData.categories);
            
            // Dropdown for Recording UI
            let transHtml = '<option value="" disabled selected>-- Select Category --</option>';
            tree.forEach(c => { transHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            document.getElementById('b-trans-category').innerHTML = transHtml;
            
            // Dropdown for creating new sub-categories
            let parentHtml = '<option value="">None (Top Level Category)</option>';
            tree.forEach(c => { parentHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            document.getElementById('new-cat-parent').innerHTML = parentHtml;

            // Dropdown for the History Filter
            let histHtml = '<option value="all">All Categories</option>';
            tree.forEach(c => { histHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            const histSelect = document.getElementById('hist-category');
            if (histSelect) {
                const prevVal = histSelect.value;
                histSelect.innerHTML = histHtml;
                if(prevVal) histSelect.value = prevVal; // preserve selection
            }

            // List in Categories Tab
            const listContainer = document.getElementById('cat-list-container');
            if (tree.length === 0) {
                listContainer.innerHTML = '<p class="text-sm text-gray-500 italic py-2">No categories defined yet.</p>';
            } else {
                let listHtml = '';
                tree.forEach(c => {
                    // Show full recursive allocated here for visual management
                    const totalAlloc = getCategoryAllocatedRecursive(c.id);
                    const trackedText = c.tracked === false ? '<span title="Not tracked in metrics" class="text-[10px] ml-1">🙈</span>' : '';

                    listHtml += `
                    <div class="flex justify-between items-center py-2 border-b border-gray-100 last:border-0 text-sm text-gray-800 hover:bg-gray-50 px-1 rounded transition-colors">
                        <span class="truncate flex items-center">${c.displayName} ${trackedText}</span>
                        <div class="flex items-center gap-3 shrink-0 ml-2">
                            <span class="font-medium text-gray-500">$${totalAlloc.toFixed(2)}</span>
                            <button onclick="openEditCategoryModal('${c.id}')" class="text-blue-600 hover:text-blue-800 hover:bg-blue-100 font-bold px-3 py-1 bg-blue-50 rounded-lg transition-colors">Edit</button>
                        </div>
                    </div>`;
                });
                listContainer.innerHTML = listHtml;
            }
        }

        function openNewCategoryModal() {
            document.getElementById('new-cat-name').value = '';
            document.getElementById('new-cat-budget').value = '';
            document.getElementById('new-cat-tracked').checked = true;
            document.getElementById('new-cat-parent').value = '';
            document.getElementById('new-category-modal').classList.remove('hidden');
        }
        function closeNewCategoryModal() { document.getElementById('new-category-modal').classList.add('hidden'); }

        async function handleCreateCategory(e) {
            e.preventDefault();
            const name = document.getElementById('new-cat-name').value;
            const parentId = document.getElementById('new-cat-parent').value;
            const allocated = document.getElementById('new-cat-budget').value;
            const tracked = document.getElementById('new-cat-tracked').checked;
            
            const newId = generateUUID();
            const res = await fetch('?api=budget_add_category', {
                method: 'POST', body: JSON.stringify({ id: newId, name, parentId, allocated, tracked })
            });
            if ((await res.json()).success) {
                showToast("Category created!");
                await loadBudgetData(); // Fetch newly added category back
                document.getElementById('b-trans-category').value = newId; // Auto-select it in form
                closeNewCategoryModal();
            }
        }

        function openEditCategoryModal(id) {
            const cat = budgetData.categories.find(c => c.id === id);
            if (!cat) return;
            
            // Populate parent dropdown, excluding the category itself to prevent loops
            const tree = buildCategoryTree(budgetData.categories.filter(c => c.id !== id));
            let parentHtml = '<option value="">None (Top Level Category)</option>';
            tree.forEach(c => { parentHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            document.getElementById('edit-cat-parent').innerHTML = parentHtml;

            document.getElementById('edit-cat-id').value = cat.id;
            document.getElementById('edit-cat-name').value = cat.name;
            document.getElementById('edit-cat-budget').value = cat.allocated || '';
            document.getElementById('edit-cat-tracked').checked = cat.tracked !== false; // default true if missing
            document.getElementById('edit-cat-parent').value = cat.parentId || '';
            
            document.getElementById('edit-category-modal').classList.remove('hidden');
        }

        function closeEditCategoryModal() { document.getElementById('edit-category-modal').classList.add('hidden'); }

        async function handleUpdateCategory(e) {
            e.preventDefault();
            const id = document.getElementById('edit-cat-id').value;
            const name = document.getElementById('edit-cat-name').value;
            const allocated = document.getElementById('edit-cat-budget').value;
            const tracked = document.getElementById('edit-cat-tracked').checked;
            const parentId = document.getElementById('edit-cat-parent').value;
            
            const res = await fetch('?api=budget_edit_category', {
                method: 'POST', body: JSON.stringify({ id, name, parentId, allocated, tracked })
            });
            if ((await res.json()).success) {
                showToast("Category updated!");
                await loadBudgetData();
                closeEditCategoryModal();
            }
        }

        async function handleDeleteCategory() {
            const id = document.getElementById('edit-cat-id').value;
            if(!id) return;
            
            if(!confirm("Are you sure you want to delete this category? Any sub-categories will be moved to the top level, and its transactions will be marked as 'Unknown'.")) {
                return;
            }

            const res = await fetch('?api=budget_del_category', {
                method: 'POST', body: JSON.stringify({ id })
            });
            if ((await res.json()).success) {
                showToast("Category deleted!");
                await loadBudgetData();
                closeEditCategoryModal();
            } else {
                showToast("Failed to delete category.", true);
            }
        }


        // ==========================================
        // GROCERY MODULE LOGIC (Legacy)
        // ==========================================
        
        let html5QrCode = null;
        let currentScanTarget = '';

        function startScanner(targetId) {
            currentScanTarget = targetId;
            document.getElementById('scanner-modal').classList.remove('hidden');
            if (!html5QrCode) html5QrCode = new Html5Qrcode("reader");
            
            html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 250, height: 150 }, aspectRatio: 1.0 },
                (decodedText) => {
                    stopScanner();
                    document.getElementById(currentScanTarget).value = decodedText;
                    if (currentScanTarget === 'rec-barcode') processRecordBarcode(decodedText);
                    else if (currentScanTarget === 'look-barcode') processLookupBarcode(decodedText);
                },
                () => {} // ignore stream errors
            ).catch((err) => {
                alert("Could not start camera. Ensure you have granted camera permissions.");
                stopScanner();
            });
        }

        function stopScanner() {
            document.getElementById('scanner-modal').classList.add('hidden');
            if (html5QrCode && html5QrCode.isScanning) html5QrCode.stop().catch(()=>{});
        }

        async function processRecordBarcode(barcode) {
            if(!barcode) return;
            const res = await fetch(`?api=lookup&barcode=${encodeURIComponent(barcode)}`);
            const data = await res.json();
            const ozInput = document.getElementById('rec-oz');

            if(data.success) {
                document.getElementById('rec-name').value = data.item.name || '';
                ozInput.value = data.item.oz || '';
                ozInput.setAttribute('readonly', true);
                ozInput.classList.add('bg-gray-100', 'text-gray-500');
            } else {
                ozInput.removeAttribute('readonly');
                ozInput.classList.remove('bg-gray-100', 'text-gray-500');
            }
            if(document.getElementById('rec-name').value) document.getElementById('rec-price').focus();
            else document.getElementById('rec-name').focus();
        }

        document.getElementById('rec-barcode').addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); processRecordBarcode(e.target.value.trim()); }
        });

        document.getElementById('rec-barcode').addEventListener('input', () => {
            const ozInput = document.getElementById('rec-oz');
            ozInput.removeAttribute('readonly');
            ozInput.classList.remove('bg-gray-100', 'text-gray-500');
            ozInput.value = '';
            document.getElementById('rec-name').value = '';
        });

        async function handleRecord(e) {
            e.preventDefault();
            const form = document.getElementById('record-form');
            if (!form.checkValidity()) { form.reportValidity(); return; }

            let finalPrice = parseFloat(document.getElementById('rec-price').value);
            const isBogo = document.getElementById('rec-bogo').checked;
            if (isBogo) finalPrice = Math.round((finalPrice / 2) * 100) / 100;

            const payload = {
                barcode: document.getElementById('rec-barcode').value,
                name: document.getElementById('rec-name').value,
                oz: document.getElementById('rec-oz').value,
                price: finalPrice
            };

            const res = await fetch('?api=record', { method: 'POST', body: JSON.stringify(payload) });
            const data = await res.json();
            if (data.success) {
                showToast(isBogo ? 'BOGO half-price recorded successfully!' : 'Grocery recorded successfully!');
                document.getElementById('rec-barcode').value = '';
                document.getElementById('rec-name').value = '';
                document.getElementById('rec-oz').value = '';
                document.getElementById('rec-price').value = '';
                document.getElementById('rec-bogo').checked = false;
                const ozInput = document.getElementById('rec-oz');
                ozInput.removeAttribute('readonly');
                ozInput.classList.remove('bg-gray-100', 'text-gray-500');
            } else { showToast(data.message, true); }
        }

        async function processLookupBarcode(barcode) {
            if(!barcode) return;
            const res = await fetch(`?api=lookup&barcode=${encodeURIComponent(barcode)}`);
            const data = await res.json();
            const resultsDiv = document.getElementById('look-results');
            const notFoundDiv = document.getElementById('look-notfound');

            if (data.success) {
                resultsDiv.classList.remove('hidden');
                notFoundDiv.classList.add('hidden');
                document.getElementById('look-res-name').textContent = data.item.name;
                document.getElementById('look-res-bcode').textContent = barcode;

                if (data.item.oz) {
                    document.getElementById('look-res-oz').textContent = data.item.oz;
                    document.getElementById('look-res-oz-wrap').classList.remove('hidden');
                } else { document.getElementById('look-res-oz-wrap').classList.add('hidden'); }

                const tbody = document.getElementById('look-res-history');
                tbody.innerHTML = '';
                data.item.history.forEach(hist => {
                    const d = new Date(hist.date);
                    const dateStr = d.toLocaleDateString() + ' ' + d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                    tbody.innerHTML += `<tr><td class="px-4 py-3 text-sm text-gray-700">${dateStr}</td><td class="px-4 py-3 text-sm text-gray-900 text-right font-medium">$${parseFloat(hist.price).toFixed(2)}</td></tr>`;
                });
                document.getElementById('look-barcode').value = '';
            } else {
                resultsDiv.classList.add('hidden');
                notFoundDiv.classList.remove('hidden');
            }
        }

        document.getElementById('look-barcode').addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); processLookupBarcode(e.target.value.trim()); }
        });

        let searchTimeout = null;
        function handleSearch() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(async () => {
                const query = document.getElementById('search-query').value.trim();
                const res = await fetch(`?api=search&query=${encodeURIComponent(query)}`);
                const data = await res.json();
                const container = document.getElementById('search-results');
                container.innerHTML = '';

                if(data.success && data.results.length > 0) {
                    data.results.forEach(item => {
                        const latestPrice = item.history.length > 0 ? parseFloat(item.history[0].price).toFixed(2) : '0.00';
                        const ozText = item.oz ? ` | Size: ${item.oz} oz` : '';
                        const div = document.createElement('div');
                        div.className = 'bg-gray-50 border border-gray-200 p-4 rounded-lg flex justify-between items-center hover:bg-gray-100 cursor-pointer';
                        div.innerHTML = `<div><h4 class="font-bold text-gray-800">${item.name}</h4><p class="text-xs text-gray-500">Barcode: ${item.barcode}${ozText} | Last Price: $${latestPrice}</p></div><button class="text-blue-600 font-medium px-3 py-1 border border-blue-200 rounded bg-white shadow-sm">Manage</button>`;
                        div.onclick = () => openGroceryEditModal(item.barcode);
                        container.appendChild(div);
                    });
                } else { container.innerHTML = '<p class="text-gray-500 text-center py-4">No items found.</p>'; }
            }, 300);
        }

        let currentItemHistory = [];
        let priceChartInstance = null;

        async function openGroceryEditModal(barcode) {
            const res = await fetch(`?api=lookup&barcode=${encodeURIComponent(barcode)}`);
            const data = await res.json();
            if(!data.success) { showToast("Item not found.", true); return; }

            document.getElementById('edit-old-barcode').value = barcode;
            document.getElementById('edit-barcode').value = barcode;
            document.getElementById('edit-name').value = data.item.name || '';
            document.getElementById('edit-oz').value = data.item.oz || '';
            currentItemHistory = data.item.history;
            document.getElementById('graph-container').classList.add('hidden');
            
            const tbody = document.getElementById('edit-history-list');
            tbody.innerHTML = '';
            if (data.item.history.length === 0) {
                 tbody.innerHTML = '<tr><td colspan="3" class="px-4 py-3 text-center text-sm text-gray-500">No price history available.</td></tr>';
            } else {
                data.item.history.forEach(hist => {
                    const d = new Date(hist.date);
                    const dateStr = d.toLocaleDateString() + ' ' + d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                    tbody.innerHTML += `<tr><td class="px-4 py-2 text-sm text-gray-700">${dateStr}</td><td class="px-4 py-2 text-sm text-gray-900 text-right font-medium">$${parseFloat(hist.price).toFixed(2)}</td><td class="px-4 py-2 text-center"><button type="button" onclick="deleteGroceryPriceRecord('${barcode}', '${hist.date}')" class="text-gray-400 hover:text-red-600">🗑️</button></td></tr>`;
                });
            }
            document.getElementById('edit-modal').classList.remove('hidden');
        }

        function closeGroceryEditModal() { document.getElementById('edit-modal').classList.add('hidden'); }

        function toggleGroceryGraph() {
            const container = document.getElementById('graph-container');
            container.classList.toggle('hidden');
            if (!container.classList.contains('hidden')) {
                const ctx = document.getElementById('priceChart').getContext('2d');
                if (priceChartInstance) priceChartInstance.destroy();
                const chronologicalHistory = [...currentItemHistory].reverse();
                const labels = chronologicalHistory.map(h => new Date(h.date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' }));
                const dataPoints = chronologicalHistory.map(h => parseFloat(h.price));
                priceChartInstance = new Chart(ctx, {
                    type: 'line',
                    data: { labels, datasets: [{ label: 'Price ($)', data: dataPoints, borderColor: '#2563eb', backgroundColor: 'rgba(37, 99, 235, 0.1)', borderWidth: 2, fill: true, tension: 0.1 }] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                });
            }
        }

        async function submitGroceryEdit(e) {
            e.preventDefault();
            const payload = {
                old_barcode: document.getElementById('edit-old-barcode').value,
                new_barcode: document.getElementById('edit-barcode').value,
                new_name: document.getElementById('edit-name').value,
                new_oz: document.getElementById('edit-oz').value
            };
            const res = await fetch('?api=update', { method: 'POST', body: JSON.stringify(payload) });
            if ((await res.json()).success) {
                showToast('Item updated successfully!');
                closeGroceryEditModal();
                handleSearch();
            } else { showToast("Update failed", true); }
        }

        async function deleteEntireGroceryItem() {
            if(!confirm("Permanently delete this product and history?")) return;
            const barcode = document.getElementById('edit-old-barcode').value;
            const res = await fetch('?api=delete_item', { method: 'POST', body: JSON.stringify({ barcode }) });
            if ((await res.json()).success) {
                showToast('Product deleted.');
                closeGroceryEditModal();
                handleSearch();
            }
        }

        async function deleteGroceryPriceRecord(barcode, date) {
            if(!confirm("Remove this specific price from history?")) return;
            const res = await fetch('?api=delete_price', { method: 'POST', body: JSON.stringify({ barcode, date }) });
            if ((await res.json()).success) {
                showToast('Price record removed.');
                openGroceryEditModal(barcode);
            }
        }

        // --- Grocery Receipt Logic ---
        function initReceiptDates() {
            const now = new Date();
            const formatDT = d => { const pad = n => n.toString().padStart(2, '0'); return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`; };
            document.getElementById('recp-start').value = formatDT(new Date(now.getFullYear(), now.getMonth(), now.getDate(), 0, 0));
            document.getElementById('recp-end').value = formatDT(new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59));
        }

        let currentReceiptSubtotal = 0;
        async function generateReceipt() {
            const startRaw = document.getElementById('recp-start').value;
            const endRaw = document.getElementById('recp-end').value;
            if (!startRaw || !endRaw) { showToast("Select both dates.", true); return; }

            const startStr = startRaw.replace('T', ' ') + ':00';
            const endStr = endRaw.replace('T', ' ') + ':59';

            const res = await fetch(`?api=receipt&start=${encodeURIComponent(startStr)}&end=${encodeURIComponent(endStr)}`);
            const data = await res.json();
            if (data.success) {
                document.getElementById('receipt-results').classList.remove('hidden');
                const fmt = { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' };
                document.getElementById('receipt-date-range').textContent = `${new Date(startRaw).toLocaleString(undefined, fmt)} - ${new Date(endRaw).toLocaleString(undefined, fmt)}`;

                const container = document.getElementById('receipt-items');
                container.innerHTML = '';
                currentReceiptSubtotal = 0;

                if (data.results.length === 0) container.innerHTML = '<div class="text-center text-gray-500 py-4 italic">No items recorded in this timeframe.</div>';
                else {
                    data.results.forEach(item => {
                        currentReceiptSubtotal += parseFloat(item.price);
                        container.innerHTML += `<div class="flex justify-between items-start"><div class="pr-2"><div class="font-bold text-gray-800">${item.name}</div><div class="text-[10px] text-gray-500">${item.barcode}</div></div><div class="whitespace-nowrap font-medium text-gray-900">$${parseFloat(item.price).toFixed(2)}</div></div>`;
                    });
                }
                document.getElementById('receipt-subtotal').textContent = `$${currentReceiptSubtotal.toFixed(2)}`;
                document.getElementById('receipt-tax-rate').value = '';
                document.getElementById('receipt-tax').value = '0.00';
                calculateReceiptTotal();
            } else { showToast(data.message, true); }
        }

        function calculateTaxFromRate() {
            const rate = parseFloat(document.getElementById('receipt-tax-rate').value);
            document.getElementById('receipt-tax').value = (!isNaN(rate) && rate >= 0) ? (currentReceiptSubtotal * (rate / 100)).toFixed(2) : '0.00';
            calculateReceiptTotal();
        }

        function handleManualTax() {
            document.getElementById('receipt-tax-rate').value = '';
            calculateReceiptTotal();
        }

        function calculateReceiptTotal() {
            document.getElementById('receipt-total').textContent = `$${(currentReceiptSubtotal + (parseFloat(document.getElementById('receipt-tax').value) || 0)).toFixed(2)}`;
        }
    </script>
</body>
</html>