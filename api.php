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
    const CACHE_NAME = 'fintracker-cache-v2';
    const ASSETS = [
        './',
        './index.php',
        './app.js',
        './styles.css',
        'https://cdn.tailwindcss.com',
        'https://unpkg.com/html5-qrcode',
        'https://cdn.jsdelivr.net/npm/chart.js'
    ];

    self.addEventListener('install', event => {
        event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS)));
    });

    self.addEventListener('fetch', event => {
        if (event.request.method !== 'GET') return;
        
        const url = new URL(event.request.url);
        // Bypass caching for dynamic backend API calls
        if (url.pathname.endsWith('api.php') || url.search.includes('api=') || url.search.includes('manifest=') || url.search.includes('sw=')) {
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
            'note' => trim($input['note'] ?? ''),
            'tracked' => isset($input['tracked']) ? (bool)$input['tracked'] : true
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
                $t['tracked'] = isset($input['tracked']) ? (bool)$input['tracked'] : true;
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