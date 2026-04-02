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
    <link rel="apple-touch-icon" href="api.php?manifest=icon">
    <link rel="manifest" href="api.php?manifest=1">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Link out to new specific files -->
    <link rel="stylesheet" href="styles.css">
    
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
                
                <!-- Month Navigator -->
                <div class="flex items-center justify-between bg-blue-100 text-blue-800 rounded-lg p-2 mb-6">
                    <button onclick="changeBudgetMonth(-1)" class="px-3 py-1 bg-white rounded shadow-sm hover:bg-blue-50 transition-colors font-bold">&larr; Prev</button>
                    <span id="budget-month-display" class="font-bold text-base sm:text-lg"></span>
                    <button onclick="changeBudgetMonth(1)" class="px-3 py-1 bg-white rounded shadow-sm hover:bg-blue-50 transition-colors font-bold">Next &rarr;</button>
                </div>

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
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-600 mb-1">Note (Optional)</label>
                        <input type="text" id="b-trans-note" placeholder="Where / What?" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div class="mb-6 flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200">
                        <input type="checkbox" id="b-trans-tracked" checked class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <label for="b-trans-tracked" class="ml-3 block text-sm font-bold text-gray-700 cursor-pointer">Count towards budget metrics</label>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                        Save Transaction
                    </button>
                </form>

                <div class="flex justify-between items-end mt-10 mb-3 border-b-2 border-gray-100 pb-2 gap-4">
                    <h3 class="font-bold text-gray-700 whitespace-nowrap" id="all-trans-title">All Monthly Transactions</h3>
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
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Note (Optional)</label>
                    <input type="text" id="edit-trans-note" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div class="mb-6 flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200">
                    <input type="checkbox" id="edit-trans-tracked" checked class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="edit-trans-tracked" class="ml-3 block text-sm font-bold text-gray-700 cursor-pointer">Count towards budget metrics</label>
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

    <!-- External Script loaded -->
    <script src="app.js"></script>

</body>
</html>