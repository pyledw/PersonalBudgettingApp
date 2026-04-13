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
                        <div class="px-4 py-2 text-xs font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">Settings & Tools</div>
                        <button onclick="switchBudgetTab('cat'); toggleMenu();" class="block w-full text-left px-4 py-3 hover:bg-blue-50 hover:text-blue-700 transition-colors font-medium text-sm">📁 Manage Categories</button>
                        <button onclick="switchBudgetTab('static'); toggleMenu();" class="block w-full text-left px-4 py-3 hover:bg-blue-50 hover:text-blue-700 transition-colors font-medium text-sm">🔁 Static Expenses</button>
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

                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-6 gap-3">
                    <div>
                        <h2 class="text-2xl font-semibold text-gray-700">Monthly Overview</h2>
                        <div class="flex items-center gap-4 mt-1">
                            <p class="text-sm font-medium text-gray-500" id="dash-days-left"></p>
                            <label class="flex items-center text-xs text-gray-600 font-medium cursor-pointer">
                                <input type="checkbox" id="toggle-hidden-cats" onchange="toggleHiddenMetrics(this.checked)" class="mr-1.5 w-3.5 h-3.5">
                                Show Hidden Metrics
                            </label>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="openSpilloverModal()" id="btn-spillover" class="text-sm bg-purple-100 text-purple-700 px-3 py-2 rounded-lg hover:bg-purple-200 transition-colors font-bold whitespace-nowrap border border-purple-200 shadow-sm mt-1 sm:mt-0 w-max hidden">🔁 Spillover</button>
                        <button onclick="openBudgetModal()" class="text-sm bg-blue-100 text-blue-700 px-3 py-2 rounded-lg hover:bg-blue-200 transition-colors font-bold whitespace-nowrap border border-blue-200 shadow-sm mt-1 sm:mt-0 w-max">⚙️ Set Budget</button>
                    </div>
                </div>

                <!-- Summary Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mb-8">
                    <div class="bg-gray-50 border border-gray-200 p-3 rounded-lg shadow-sm">
                        <p class="text-[10px] sm:text-xs text-gray-500 font-bold uppercase tracking-wider mb-1" title="Includes positive/negative rollover from previous months">Total Available ℹ️</p>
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
                        <p class="text-[10px] sm:text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Status</p>
                        <p id="dash-status" class="text-sm sm:text-base font-bold text-gray-400">---</p>
                        <p id="dash-expected" class="text-[10px] text-gray-500 mt-0.5 leading-tight"></p>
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

            <!-- SECTION: Static Expenses -->
            <section id="sec-budget-static" class="bg-white p-6 rounded-b-lg shadow-md hidden">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-semibold text-gray-700">Static (Recurring) Expenses</h2>
                </div>
                <p class="text-sm text-gray-600 mb-6">Automatically record recurring expenses on a specific day of the month.</p>
                <div class="mb-6">
                    <button onclick="openStaticModal()" class="w-full bg-green-50 text-green-700 font-bold py-3 rounded-lg border border-green-200 hover:bg-green-100 transition-colors shadow-sm">
                        + Add Recurring Expense
                    </button>
                </div>
                <div id="static-list-container" class="space-y-3">
                    <!-- Renders Static Expenses -->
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

            <section id="sec-g-manage" class="bg-white p-6 rounded-b-lg rounded-t-none shadow-md hidden no-print">
                <h2 class="text-2xl font-semibold mb-4 text-gray-700">Search & Manage Items</h2>
                <div class="mb-4">
                    <input type="text" id="search-query" placeholder="Search by product name..." onkeyup="handleSearch()" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none text-lg">
                </div>
                <div id="search-results" class="space-y-3"><p class="text-gray-500 text-center py-4">Type to search for items.</p></div>
            </section>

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
                <div class="flex items-center bg-gray-50 p-2 rounded-lg border border-gray-200 mb-2">
                    <input type="checkbox" id="new-cat-tracked" checked class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="new-cat-tracked" class="ml-2 block text-sm font-bold text-gray-700 cursor-pointer">Track in Metrics</label>
                </div>
                <div class="flex items-center bg-purple-50 p-2 rounded-lg border border-purple-200 mb-4">
                    <input type="checkbox" id="new-cat-rollover" class="w-4 h-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500">
                    <label for="new-cat-rollover" class="ml-2 block text-sm font-bold text-purple-800 cursor-pointer">Enable Monthly Spillover</label>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Monthly Budget Allocation ($)</label>
                    <input type="number" id="new-cat-budget" step="0.01" placeholder="0.00" class="w-full p-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Parent Category (Optional)</label>
                    <select id="new-cat-parent" class="w-full p-3 border border-gray-300 rounded-lg bg-white outline-none focus:ring-2 focus:ring-blue-500">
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
                <div class="flex items-center bg-gray-50 p-2 rounded-lg border border-gray-200 mb-2">
                    <input type="checkbox" id="edit-cat-tracked" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="edit-cat-tracked" class="ml-2 block text-sm font-bold text-gray-700 cursor-pointer">Track in Metrics</label>
                </div>
                <div class="flex items-center bg-purple-50 p-2 rounded-lg border border-purple-200 mb-4">
                    <input type="checkbox" id="edit-cat-rollover" class="w-4 h-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500">
                    <label for="edit-cat-rollover" class="ml-2 block text-sm font-bold text-purple-800 cursor-pointer">Enable Monthly Spillover</label>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Monthly Budget Allocation ($)</label>
                    <input type="number" id="edit-cat-budget" step="0.01" placeholder="0.00" class="w-full p-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500">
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

    <!-- Monthly Spillover Modal -->
    <div id="spillover-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-[60]">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-sm p-6 max-h-[90vh] flex flex-col">
            <h3 class="text-xl font-bold mb-1" id="spillover-modal-title">Manage Spillover</h3>
            <p class="text-xs text-gray-500 mb-4" id="spillover-modal-desc"></p>
            <form onsubmit="handleSaveSpillover(event)" class="overflow-y-auto flex-1 pr-2">
                <input type="hidden" id="spillover-month-key">
                <div id="spillover-list" class="space-y-2 mb-4">
                    <!-- Populated dynamically -->
                </div>
                <div class="flex space-x-3 mt-4 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeSpilloverModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 rounded-lg font-medium hover:bg-gray-300 transition-colors">Cancel</button>
                    <button type="submit" class="flex-1 bg-purple-600 text-white py-2 rounded-lg font-medium hover:bg-purple-700 transition-colors">Save Spillover</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit/New Static Expense Modal -->
    <div id="static-expense-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-[60]">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-sm p-6">
            <h3 class="text-xl font-bold mb-4" id="static-modal-title">Static Expense</h3>
            <form onsubmit="handleSaveStatic(event)">
                <input type="hidden" id="static-id">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Expense Name/Note</label>
                    <input type="text" id="static-name" required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Amount ($)</label>
                    <input type="number" id="static-amount" step="0.01" required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Category</label>
                    <select id="static-category" required class="w-full p-3 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-green-500 outline-none"></select>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Day of Month</label>
                        <input type="number" id="static-day" min="1" max="31" required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none" title="Day of month (1-31)">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-1">Start Date</label>
                        <input type="date" id="static-start" required class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none" title="When to start logging">
                        <p class="text-[10px] text-gray-500 mt-1">Past dates will auto-fill missed logs.</p>
                    </div>
                </div>
                <div class="mb-6 flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200">
                    <input type="checkbox" id="static-tracked" checked class="w-5 h-5 text-green-600 border-gray-300 rounded focus:ring-green-500">
                    <label for="static-tracked" class="ml-3 block text-sm font-bold text-gray-700 cursor-pointer">Count towards budget metrics</label>
                </div>
                <div class="flex space-x-2">
                    <button type="button" onclick="closeStaticModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 rounded-lg font-medium hover:bg-gray-300 transition-colors">Cancel</button>
                    <button type="submit" class="flex-1 bg-green-600 text-white py-2 rounded-lg font-medium hover:bg-green-700 transition-colors">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Grocery Modals & Toast -->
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

    <script>
        // ==========================================
        // PWA Service Worker Registration
        // ==========================================
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('api.php?sw=1').then(reg => {
                    console.log('PWA Service Worker registered.', reg.scope);
                }).catch(err => console.log('SW registration failed:', err));
            });
        }

        // ==========================================
        // APP INITIALIZATION & NAVIGATION
        // ==========================================
        let showHiddenMetrics = false;

        document.addEventListener("DOMContentLoaded", () => {
            initReceiptDates();
            document.getElementById('b-trans-date').valueAsDate = new Date();
            switchApp('budget'); 
        });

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

        function toggleHiddenMetrics(isChecked) {
            showHiddenMetrics = isChecked;
            renderBudgetDashboard();
            renderAllTransactions();
            renderCategoryOptions();
        }

        function switchApp(appName) {
            document.getElementById('app-selector').value = appName;
            
            if (appName === 'budget') {
                document.getElementById('app-budget').classList.remove('hidden');
                document.getElementById('app-grocery').classList.add('hidden');
                document.getElementById('nav-budget').classList.remove('hidden');
                document.getElementById('nav-grocery').classList.add('hidden');
                document.getElementById('budget-menu-container').classList.remove('hidden');
                loadBudgetData(); 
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
            ['dash', 'trans', 'cat', 'history', 'static'].forEach(id => {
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
            if (tabId === 'static') renderStaticExpenses();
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

        let budgetData = { total: 0, categories: [], transactions: [], static_expenses: [], spillovers: {} };
        let currentViewDate = new Date();
        let viewMonth = currentViewDate.getMonth();
        let viewYear = currentViewDate.getFullYear();

        async function loadBudgetData() {
            try {
                const res = await fetch('api.php?api=budget_get');
                const data = await res.json();
                if (data.success) {
                    budgetData = data.budget;
                    renderBudgetDashboard();
                    renderAllTransactions(); 
                    renderCategoryOptions();
                    
                    const historySec = document.getElementById('sec-budget-history');
                    if (historySec && !historySec.classList.contains('hidden')) renderHistoryTransactions();

                    const staticSec = document.getElementById('sec-budget-static');
                    if (staticSec && !staticSec.classList.contains('hidden')) renderStaticExpenses();
                }
            } catch (e) {
                showToast("Failed to load budget data", true);
            }
        }

        function changeBudgetMonth(delta) {
            currentViewDate.setMonth(currentViewDate.getMonth() + delta);
            viewMonth = currentViewDate.getMonth();
            viewYear = currentViewDate.getFullYear();
            renderBudgetDashboard();
            renderAllTransactions();
        }

        // --- HIERARCHY / TRACKING HELPERS ---

        function isCategoryTracked(catId) {
            if (showHiddenMetrics) return true;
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
            if (cat && cat.tracked === false && !showHiddenMetrics) return 0; 
            
            let spent = transactions.filter(t => t.categoryId === catId && (showHiddenMetrics || t.tracked !== false)).reduce((sum, t) => sum + parseFloat(t.amount), 0);
            const children = budgetData.categories.filter(c => c.parentId === catId);
            children.forEach(child => { spent += getCategorySpentRecursive(child.id, transactions); });
            return spent;
        }

        function getCategorySpillover(catId, targetYear, targetMonth) {
            const monthKey = `${targetYear}-${String(targetMonth + 1).padStart(2, '0')}`;
            return budgetData.spillovers?.[monthKey]?.amounts?.[catId] || 0;
        }

        function getMonthSurplus(catId, year, month) {
            const cat = budgetData.categories.find(c => c.id === catId);
            if (!cat) return 0;
            const baseAlloc = parseFloat(cat.allocated || 0);
            const appliedSpillover = getCategorySpillover(catId, year, month);
            const totalAlloc = baseAlloc + appliedSpillover;

            const spent = budgetData.transactions.filter(t => {
                if (t.categoryId !== catId) return false;
                if (t.tracked === false) return false; 
                const [ty, tm, td] = t.date.split('-');
                return parseInt(ty) === year && parseInt(tm) - 1 === month;
            }).reduce((sum, t) => sum + parseFloat(t.amount), 0);

            return totalAlloc - spent;
        }

        function getCategoryAllocatedRecursive(catId, includeSpillover = false, targetYear, targetMonth) {
            let cat = budgetData.categories.find(c => c.id === catId);
            if (cat && cat.tracked === false && !showHiddenMetrics) return 0;

            let allocated = parseFloat(cat?.allocated || 0);
            if (includeSpillover && cat && cat.rollover) {
                allocated += getCategorySpillover(cat.id, targetYear, targetMonth);
            }

            const children = budgetData.categories.filter(c => c.parentId === catId);
            children.forEach(child => { 
                allocated += getCategoryAllocatedRecursive(child.id, includeSpillover, targetYear, targetMonth); 
            });
            return allocated;
        }

        function getRawCategoryAllocatedRecursive(catId) {
            let cat = budgetData.categories.find(c => c.id === catId);
            let allocated = parseFloat(cat?.allocated || 0);
            const children = budgetData.categories.filter(c => c.parentId === catId);
            children.forEach(child => { allocated += getRawCategoryAllocatedRecursive(child.id); });
            return allocated;
        }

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
            const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
            document.getElementById('budget-month-display').textContent = `${monthNames[viewMonth]} ${viewYear}`;

            const monthlyTrans = budgetData.transactions.filter(t => {
                const [y, m, d] = t.date.split('-');
                const localDate = new Date(y, m - 1, d);
                return localDate.getMonth() === viewMonth && localDate.getFullYear() === viewYear;
            });

            const trackedMonthlyTrans = monthlyTrans.filter(t => isCategoryTracked(t.categoryId) && (showHiddenMetrics || t.tracked !== false));
            const totalSpent = trackedMonthlyTrans.reduce((sum, t) => sum + parseFloat(t.amount), 0);

            // Deduct untracked allocations (if not showing hidden)
            let untrackedAllocated = 0;
            if (!showHiddenMetrics) {
                budgetData.categories.forEach(c => {
                    if (c.tracked === false) {
                        const parentTracked = c.parentId ? isCategoryTracked(c.parentId) : true;
                        if (parentTracked) {
                            untrackedAllocated += getRawCategoryAllocatedRecursive(c.id);
                        }
                    }
                });
            }

            // Calculate exact spillovers applied to this month
            let totalSpillover = 0;
            const monthKey = `${viewYear}-${String(viewMonth + 1).padStart(2, '0')}`;
            if (budgetData.spillovers && budgetData.spillovers[monthKey]) {
                Object.entries(budgetData.spillovers[monthKey].amounts).forEach(([catId, amt]) => {
                    const cat = budgetData.categories.find(c => c.id === catId);
                    if (cat && (showHiddenMetrics || cat.tracked !== false)) {
                        totalSpillover += amt;
                    }
                });
            }

            const displayBudgetTotal = (parseFloat(budgetData.total) || 0) - untrackedAllocated + totalSpillover;
            const remaining = displayBudgetTotal - totalSpent;

            const now = new Date();
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            let percentTimePassed = 1;

            const daysLeftEl = document.getElementById('dash-days-left');
            if (viewYear === now.getFullYear() && viewMonth === now.getMonth()) {
                const currentDay = now.getDate();
                percentTimePassed = currentDay / daysInMonth;
                const daysLeft = daysInMonth - currentDay;
                daysLeftEl.textContent = daysLeft === 0 ? "Last day of the month!" : `⏳ ${daysLeft} days left in the month`;
            } else if (new Date(viewYear, viewMonth) < new Date(now.getFullYear(), now.getMonth())) {
                daysLeftEl.textContent = "Past Month";
                percentTimePassed = 1;
            } else {
                daysLeftEl.textContent = "Future Month";
                percentTimePassed = 0;
            }

            // Accurate High Level Expectation
            const expectedSpendByNow = displayBudgetTotal * percentTimePassed;
            const percentSpent = displayBudgetTotal > 0 ? (totalSpent / displayBudgetTotal) : 0;
            const statusEl = document.getElementById('dash-status');
            const expectedEl = document.getElementById('dash-expected');
            
            if (displayBudgetTotal === 0 && (parseFloat(budgetData.total) || 0) === 0) {
                statusEl.textContent = "⚠️ Budget Not Set";
                statusEl.className = "text-sm sm:text-base font-bold text-yellow-600";
                expectedEl.textContent = "";
            } else if (percentSpent <= percentTimePassed) {
                statusEl.textContent = "🟢 On Track";
                statusEl.className = "text-sm sm:text-base font-bold text-green-600";
                expectedEl.textContent = `Expected limit today: $${expectedSpendByNow.toFixed(2)}`;
            } else {
                statusEl.textContent = "🔴 Overspending";
                statusEl.className = "text-sm sm:text-base font-bold text-red-600";
                expectedEl.textContent = `Expected limit today: $${expectedSpendByNow.toFixed(2)}`;
            }

            document.getElementById('dash-budget-total').textContent = `$${displayBudgetTotal.toFixed(2)}`;
            document.getElementById('dash-spent').textContent = `$${totalSpent.toFixed(2)}`;
            
            const remEl = document.getElementById('dash-remaining');
            remEl.textContent = remaining < 0 ? `-$${Math.abs(remaining).toFixed(2)}` : `$${remaining.toFixed(2)}`;
            remEl.className = remaining < 0 ? 'text-lg sm:text-xl font-black text-red-600' : 'text-lg sm:text-xl font-black text-blue-600';

            renderCategoryBreakdown(monthlyTrans, percentTimePassed);
            renderRecentTransactions(monthlyTrans);
        }

        function renderCategoryBreakdown(monthlyTrans, pctTimePassed) {
            const rootCategories = budgetData.categories.filter(c => !c.parentId && (showHiddenMetrics || c.tracked !== false));
            rootCategories.sort((a, b) => a.name.localeCompare(b.name));
            let html = '';
            
            rootCategories.forEach(root => {
                const spent = getCategorySpentRecursive(root.id, monthlyTrans);
                const allocated = getCategoryAllocatedRecursive(root.id, true, viewYear, viewMonth);
                
                let catStatus = '';
                if (allocated > 0) {
                    catStatus = (spent / allocated) <= pctTimePassed 
                        ? '<span title="On Track" class="text-[10px] ml-2">🟢</span>' 
                        : '<span title="Overspending" class="text-[10px] ml-2">🔴</span>';
                }

                const appliedSpillover = getCategorySpillover(root.id, viewYear, viewMonth);
                const rolloverTag = appliedSpillover !== 0 ? ` <span class="text-xs text-purple-600 font-normal ml-1" title="Rolled over from previous month">(${appliedSpillover > 0 ? '+' : ''}$${appliedSpillover.toFixed(2)} roll)</span>` : '';

                if (spent > 0 || allocated > 0) {
                    const pct = allocated > 0 ? Math.min(100, (spent / allocated) * 100) : (spent > 0 ? 100 : 0);
                    const color = pct >= 100 ? 'bg-red-500' : 'bg-blue-500';
                    html += `
                    <div class="mb-4">
                        <div class="flex justify-between items-center font-bold text-gray-800 pb-1">
                            <button onclick="viewCategoryTransactions('${root.id}')" class="flex items-center hover:text-blue-600 hover:underline transition-colors text-left" title="Click to view transactions">${root.name} ${catStatus}</button>
                            <span>$${spent.toFixed(2)} <span class="text-gray-400 font-medium text-sm">/ $${allocated.toFixed(2)}${rolloverTag}</span></span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2 mb-2 overflow-hidden shadow-inner">
                            <div class="${color} h-2 rounded-full transition-all duration-500" style="width: ${pct}%"></div>
                        </div>
                        ${renderChildrenBreakdown(root.id, monthlyTrans, '', pctTimePassed)}
                    </div>`;
                }
            });
            document.getElementById('dash-breakdown').innerHTML = html || '<p class="text-gray-500 text-sm italic">No budget allocations or spending yet this month.</p>';
        }

        function renderChildrenBreakdown(parentId, monthlyTrans, prefix, pctTimePassed) {
            const children = budgetData.categories.filter(c => c.parentId === parentId && (showHiddenMetrics || c.tracked !== false));
            children.sort((a, b) => a.name.localeCompare(b.name));
            let html = '';
            children.forEach(child => {
                const spent = getCategorySpentRecursive(child.id, monthlyTrans);
                const allocated = getCategoryAllocatedRecursive(child.id, true, viewYear, viewMonth);
                
                let catStatus = '';
                if (allocated > 0) {
                    catStatus = (spent / allocated) <= pctTimePassed 
                        ? '<span title="On Track" class="text-[10px] ml-1">🟢</span>' 
                        : '<span title="Overspending" class="text-[10px] ml-1">🔴</span>';
                }

                const appliedSpillover = getCategorySpillover(child.id, viewYear, viewMonth);
                const rolloverTag = appliedSpillover !== 0 ? ` <span class="text-[10px] text-purple-500" title="Rolled over from previous month">(${appliedSpillover > 0 ? '+' : ''}$${appliedSpillover.toFixed(2)} roll)</span>` : '';

                if (spent > 0 || allocated > 0) {
                    html += `
                    <div class="flex justify-between items-center text-sm text-gray-600 py-1 pl-4 border-t border-gray-100 last:border-0">
                        <span class="truncate pr-2 flex items-center">
                            <span class="text-gray-300 mr-1">↳</span>
                            <button onclick="viewCategoryTransactions('${child.id}')" class="hover:text-blue-600 hover:underline transition-colors flex items-center" title="Click to view transactions">${prefix}${child.name} ${catStatus}</button>
                        </span>
                        <span>$${spent.toFixed(2)} <span class="text-gray-400 text-xs">/ $${allocated.toFixed(2)}${rolloverTag}</span></span>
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

            const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
            document.getElementById('cat-trans-title').textContent = `${cat.name} (${monthNames[viewMonth]} ${viewYear})`;

            const allCatIds = getCategoryAndChildrenIds(catId);
            const monthlyTrans = budgetData.transactions.filter(t => {
                const [y, m, d] = t.date.split('-');
                const localDate = new Date(y, m - 1, d);
                return localDate.getMonth() === viewMonth && localDate.getFullYear() === viewYear && allCatIds.includes(t.categoryId);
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
                    const untrackedTag = t.tracked !== false ? '' : '<span title="Not tracked in metrics" class="text-[12px] ml-1">🙈</span>';

                    html += `
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 flex justify-between items-center shadow-sm mb-2">
                        <div class="flex-1 overflow-hidden pr-2">
                            <p class="font-bold text-gray-800 text-sm truncate flex items-center">${cName} ${untrackedTag} <span class="text-gray-400 font-normal ml-2 text-xs">${dateStr}</span></p>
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

        function closeCatTransModal() { document.getElementById('cat-trans-modal').classList.add('hidden'); }

        function renderRecentTransactions(monthlyTrans) {
            const container = document.getElementById('dash-recent-trans');
            if (monthlyTrans.length === 0) {
                container.innerHTML = '<p class="text-sm text-gray-500 italic">No recent transactions.</p>';
                return;
            }
            let sorted = [...monthlyTrans].sort((a, b) => new Date(b.date) - new Date(a.date));
            let html = '';
            sorted.slice(0, 5).forEach(t => { 
                const cat = budgetData.categories.find(c => c.id === t.categoryId);
                const catName = cat ? cat.name : 'Unknown';
                const [y, m, d] = t.date.split('-');
                const dateStr = new Date(y, m - 1, d).toLocaleDateString(undefined, {month:'short', day:'numeric'});
                const untrackedTag = (isCategoryTracked(t.categoryId) && t.tracked !== false) ? '' : '<span title="Not tracked in metrics" class="text-[12px] ml-1">🙈</span>';
                
                html += `
                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 flex justify-between items-center shadow-sm">
                    <div class="flex-1 overflow-hidden pr-2">
                        <p class="font-bold text-gray-800 text-sm truncate">${catName} ${untrackedTag} <span class="text-gray-400 font-normal ml-2 text-xs">${dateStr}</span></p>
                        ${t.note ? `<p class="text-xs text-gray-500 truncate mt-0.5">${t.note}</p>` : ''}
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-bold text-gray-900">$${parseFloat(t.amount).toFixed(2)}</span>
                    </div>
                </div>
                `;
            });
            container.innerHTML = html;
            
            // Show / Hide the spillover button if any categories are flagged for it
            const hasRolloverCats = budgetData.categories.some(c => c.rollover === true);
            const btnSpillover = document.getElementById('btn-spillover');
            if (btnSpillover) {
                if (hasRolloverCats) btnSpillover.classList.remove('hidden');
                else btnSpillover.classList.add('hidden');
            }
        }

        function renderAllTransactions() {
            const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
            document.getElementById('all-trans-title').textContent = `Transactions for ${monthNames[viewMonth]} ${viewYear}`;

            const searchQuery = document.getElementById('trans-search')?.value.toLowerCase() || '';
            let monthlyTrans = budgetData.transactions.filter(t => {
                const [y, m, d] = t.date.split('-');
                const localDate = new Date(y, m - 1, d);
                return localDate.getMonth() === viewMonth && localDate.getFullYear() === viewYear;
            });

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
                const untrackedTag = (isCategoryTracked(t.categoryId) && t.tracked !== false) ? '' : '<span title="Not tracked in metrics" class="text-[12px] ml-1">🙈</span>';
                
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
                
                const matchesSearch = !searchQuery || catName.includes(searchQuery) || amountStr.includes(searchQuery) || noteStr.includes(searchQuery) || dateStr.includes(searchQuery);
                let matchesCat = true;
                if (categoryFilter !== 'all') {
                    const validIds = getCategoryAndChildrenIds(categoryFilter);
                    matchesCat = validIds.includes(t.categoryId);
                }
                return matchesSearch && matchesCat;
            });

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
                const untrackedTag = (isCategoryTracked(t.categoryId) && t.tracked !== false) ? '' : '<span title="Not tracked in metrics" class="text-[12px] ml-1">🙈</span>';
                
                html += `
                <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 flex justify-between items-center shadow-sm mb-2">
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
            const res = await fetch('api.php?api=budget_set_total', { method: 'POST', body: JSON.stringify({ total }) });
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
            const tracked = document.getElementById('b-trans-tracked').checked;

            if(!catId) { showToast("Please select or create a category.", true); return; }

            const res = await fetch('api.php?api=budget_add_transaction', {
                method: 'POST',
                body: JSON.stringify({ id: generateUUID(), amount, date, categoryId: catId, note, tracked })
            });
            if ((await res.json()).success) {
                showToast("Transaction saved successfully!");
                document.getElementById('b-trans-amount').value = '';
                document.getElementById('b-trans-note').value = '';
                document.getElementById('b-trans-tracked').checked = true;
                loadBudgetData(); 
            }
        }

        function openEditBudgetTrans(id) {
            const t = budgetData.transactions.find(x => x.id === id);
            if (!t) return;
            document.getElementById('edit-trans-id').value = t.id;
            document.getElementById('edit-trans-amount').value = t.amount;
            document.getElementById('edit-trans-date').value = t.date;
            document.getElementById('edit-trans-note').value = t.note || '';
            document.getElementById('edit-trans-tracked').checked = t.tracked !== false;
            
            const tree = buildCategoryTree(budgetData.categories);
            let transHtml = '<option value="" disabled>-- Select Category --</option>';
            tree.forEach(c => { transHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            
            const select = document.getElementById('edit-trans-category');
            select.innerHTML = transHtml;
            select.value = t.categoryId;

            document.getElementById('edit-transaction-modal').classList.remove('hidden');
        }

        function closeEditTransactionModal() { document.getElementById('edit-transaction-modal').classList.add('hidden'); }

        async function handleUpdateTransaction(e) {
            e.preventDefault();
            const id = document.getElementById('edit-trans-id').value;
            const amount = document.getElementById('edit-trans-amount').value;
            const date = document.getElementById('edit-trans-date').value;
            const categoryId = document.getElementById('edit-trans-category').value;
            const note = document.getElementById('edit-trans-note').value;
            const tracked = document.getElementById('edit-trans-tracked').checked;

            const res = await fetch('api.php?api=budget_edit_transaction', {
                method: 'POST', body: JSON.stringify({ id, amount, date, categoryId, note, tracked })
            });
            if ((await res.json()).success) {
                showToast("Transaction updated!");
                await loadBudgetData();
                closeEditTransactionModal();
            }
        }

        async function deleteBudgetTrans(id) {
            if(!confirm("Are you sure you want to delete this transaction?")) return;
            const res = await fetch('api.php?api=budget_del_transaction', { method: 'POST', body: JSON.stringify({ id }) });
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
            
            let transHtml = '<option value="" disabled selected>-- Select Category --</option>';
            tree.forEach(c => { transHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            document.getElementById('b-trans-category').innerHTML = transHtml;
            document.getElementById('static-category').innerHTML = transHtml;
            
            let parentHtml = '<option value="">None (Top Level Category)</option>';
            tree.forEach(c => { parentHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            document.getElementById('new-cat-parent').innerHTML = parentHtml;

            let histHtml = '<option value="all">All Categories</option>';
            tree.forEach(c => { histHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            const histSelect = document.getElementById('hist-category');
            if (histSelect) {
                const prevVal = histSelect.value;
                histSelect.innerHTML = histHtml;
                if(prevVal) histSelect.value = prevVal; 
            }

            const listContainer = document.getElementById('cat-list-container');
            if (tree.length === 0) {
                listContainer.innerHTML = '<p class="text-sm text-gray-500 italic py-2">No categories defined yet.</p>';
            } else {
                let listHtml = '';
                tree.forEach(c => {
                    const totalAlloc = getCategoryAllocatedRecursive(c.id, false);
                    const trackedText = c.tracked === false ? '<span title="Not tracked in metrics" class="text-[10px] ml-1">🙈</span>' : '';
                    const rollText = c.rollover ? '<span title="Rollover Enabled" class="text-[10px] ml-1">🔁</span>' : '';

                    listHtml += `
                    <div class="flex justify-between items-center py-2 border-b border-gray-100 last:border-0 text-sm text-gray-800 hover:bg-gray-50 px-1 rounded transition-colors">
                        <span class="truncate flex items-center">${c.displayName} ${trackedText} ${rollText}</span>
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
            document.getElementById('new-cat-rollover').checked = false;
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
            const rollover = document.getElementById('new-cat-rollover').checked;
            
            const newId = generateUUID();
            const startDate = new Date().toISOString().slice(0, 7); // YYYY-MM
            const res = await fetch('api.php?api=budget_add_category', {
                method: 'POST', body: JSON.stringify({ id: newId, name, parentId, allocated, tracked, rollover, startDate })
            });
            if ((await res.json()).success) {
                showToast("Category created!");
                await loadBudgetData(); 
                document.getElementById('b-trans-category').value = newId; 
                closeNewCategoryModal();
            }
        }

        function openEditCategoryModal(id) {
            const cat = budgetData.categories.find(c => c.id === id);
            if (!cat) return;
            
            const tree = buildCategoryTree(budgetData.categories.filter(c => c.id !== id));
            let parentHtml = '<option value="">None (Top Level Category)</option>';
            tree.forEach(c => { parentHtml += `<option value="${c.id}">${c.displayName}</option>`; });
            document.getElementById('edit-cat-parent').innerHTML = parentHtml;

            document.getElementById('edit-cat-id').value = cat.id;
            document.getElementById('edit-cat-name').value = cat.name;
            document.getElementById('edit-cat-budget').value = cat.allocated || '';
            document.getElementById('edit-cat-tracked').checked = cat.tracked !== false; 
            document.getElementById('edit-cat-rollover').checked = cat.rollover === true;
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
            const rollover = document.getElementById('edit-cat-rollover').checked;
            const parentId = document.getElementById('edit-cat-parent').value;
            
            const res = await fetch('api.php?api=budget_edit_category', {
                method: 'POST', body: JSON.stringify({ id, name, parentId, allocated, tracked, rollover })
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
            if(!confirm("Are you sure you want to delete this category? Any sub-categories will be moved to the top level, and its transactions will be marked as 'Unknown'.")) return;

            const res = await fetch('api.php?api=budget_del_category', {
                method: 'POST', body: JSON.stringify({ id })
            });
            if ((await res.json()).success) {
                showToast("Category deleted!");
                await loadBudgetData();
                closeEditCategoryModal();
            }
        }

        // --- SPILLOVER LOGIC ---
        function openSpilloverModal() {
            const prevMonth = viewMonth === 0 ? 11 : viewMonth - 1;
            const prevYear = viewMonth === 0 ? viewYear - 1 : viewYear;
            const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
            
            document.getElementById('spillover-modal-title').textContent = `Spillover into ${monthNames[viewMonth]} ${viewYear}`;
            document.getElementById('spillover-modal-desc').textContent = `Select category balances from ${monthNames[prevMonth]} ${prevYear} to carry forward.`;
            
            const targetMonthKey = `${viewYear}-${String(viewMonth + 1).padStart(2, '0')}`;
            document.getElementById('spillover-month-key').value = targetMonthKey;

            const listEl = document.getElementById('spillover-list');
            listEl.innerHTML = '';

            const rolloverCats = budgetData.categories.filter(c => c.rollover === true);
            if(rolloverCats.length === 0) {
                listEl.innerHTML = '<p class="text-sm text-gray-500 italic">No categories have Spillover enabled. Enable it in Manage Categories.</p>';
            } else {
                rolloverCats.forEach(c => {
                    const surplus = getMonthSurplus(c.id, prevYear, prevMonth);
                    const savedAmounts = budgetData.spillovers?.[targetMonthKey]?.amounts || {};
                    const isChecked = savedAmounts[c.id] !== undefined;
                    
                    const surplusColor = surplus >= 0 ? 'text-green-600' : 'text-red-600';
                    const surplusSign = surplus >= 0 ? '+' : '';
                    
                    listEl.innerHTML += `
                    <label class="flex items-center justify-between p-3 bg-gray-50 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-100 transition-colors">
                        <div class="flex items-center">
                            <input type="checkbox" name="spillover_cat" value="${c.id}" data-surplus="${surplus}" class="w-5 h-5 text-purple-600 rounded border-gray-300 focus:ring-purple-500" ${isChecked ? 'checked' : ''}>
                            <span class="ml-3 font-medium text-gray-700">${c.name}</span>
                        </div>
                        <span class="font-bold ${surplusColor}">${surplusSign}$${surplus.toFixed(2)}</span>
                    </label>
                    `;
                });
            }
            document.getElementById('spillover-modal').classList.remove('hidden');
        }

        function closeSpilloverModal() {
            document.getElementById('spillover-modal').classList.add('hidden');
        }

        async function handleSaveSpillover(e) {
            e.preventDefault();
            const monthKey = document.getElementById('spillover-month-key').value;
            const checkboxes = document.querySelectorAll('input[name="spillover_cat"]:checked');
            
            let amounts = {};
            checkboxes.forEach(cb => {
                amounts[cb.value] = parseFloat(cb.dataset.surplus);
            });

            const res = await fetch('api.php?api=budget_save_spillover', {
                method: 'POST', body: JSON.stringify({ monthKey, amounts })
            });

            if((await res.json()).success) {
                showToast("Spillover settings saved!");
                await loadBudgetData();
                closeSpilloverModal();
            }
        }

        // --- STATIC EXPENSES LOGIC ---
        function renderStaticExpenses() {
            const container = document.getElementById('static-list-container');
            const arr = budgetData.static_expenses || [];
            if (arr.length === 0) {
                container.innerHTML = '<p class="text-sm text-gray-500 italic py-2">No static expenses defined.</p>';
                return;
            }

            let html = '';
            arr.forEach(se => {
                const cat = budgetData.categories.find(c => c.id === se.categoryId);
                const cName = cat ? cat.name : 'Unknown';
                const trackedStr = se.tracked !== false ? '' : '<span class="text-[10px] ml-1" title="Untracked">🙈</span>';
                const startStr = se.startDate ? ` | Starts: ${se.startDate}` : '';
                
                html += `
                <div class="bg-gray-50 border border-gray-200 p-4 rounded-lg flex justify-between items-center shadow-sm">
                    <div>
                        <div class="font-bold text-gray-800">${se.name} ${trackedStr}</div>
                        <div class="text-xs text-gray-500 mt-0.5">Logs on day ${se.dayOfMonth}${startStr} | Cat: ${cName}</div>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="font-bold text-gray-900">$${parseFloat(se.amount).toFixed(2)}</span>
                        <button onclick="openEditStaticModal('${se.id}')" class="text-gray-400 hover:text-green-600 transition-colors text-lg" title="Edit">✏️</button>
                        <button onclick="deleteStatic('${se.id}')" class="text-gray-400 hover:text-red-500 transition-colors text-lg" title="Delete">🗑️</button>
                    </div>
                </div>`;
            });
            container.innerHTML = html;
        }

        function openStaticModal() {
            document.getElementById('static-id').value = '';
            document.getElementById('static-name').value = '';
            document.getElementById('static-amount').value = '';
            document.getElementById('static-category').value = '';
            document.getElementById('static-day').value = '1';
            document.getElementById('static-start').value = new Date().toISOString().split('T')[0];
            document.getElementById('static-tracked').checked = true;
            document.getElementById('static-modal-title').textContent = "New Static Expense";
            document.getElementById('static-expense-modal').classList.remove('hidden');
        }

        function openEditStaticModal(id) {
            const se = (budgetData.static_expenses || []).find(s => s.id === id);
            if (!se) return;
            document.getElementById('static-id').value = se.id;
            document.getElementById('static-name').value = se.name;
            document.getElementById('static-amount').value = se.amount;
            document.getElementById('static-category').value = se.categoryId;
            document.getElementById('static-day').value = se.dayOfMonth;
            document.getElementById('static-start').value = se.startDate || new Date().toISOString().split('T')[0];
            document.getElementById('static-tracked').checked = se.tracked !== false;
            document.getElementById('static-modal-title').textContent = "Edit Static Expense";
            document.getElementById('static-expense-modal').classList.remove('hidden');
        }

        function closeStaticModal() { document.getElementById('static-expense-modal').classList.add('hidden'); }

        async function handleSaveStatic(e) {
            e.preventDefault();
            const id = document.getElementById('static-id').value || generateUUID();
            const isEdit = !!document.getElementById('static-id').value;
            const payload = {
                id: id,
                name: document.getElementById('static-name').value,
                amount: document.getElementById('static-amount').value,
                categoryId: document.getElementById('static-category').value,
                dayOfMonth: document.getElementById('static-day').value,
                startDate: document.getElementById('static-start').value,
                tracked: document.getElementById('static-tracked').checked
            };

            const api = isEdit ? 'budget_edit_static' : 'budget_add_static';
            const res = await fetch(`api.php?api=${api}`, { method: 'POST', body: JSON.stringify(payload) });
            if ((await res.json()).success) {
                showToast(`Static expense ${isEdit ? 'updated' : 'created'}!`);
                await loadBudgetData();
                closeStaticModal();
            }
        }

        async function deleteStatic(id) {
            if(!confirm("Stop this static expense from automatically recording in the future?")) return;
            const res = await fetch('api.php?api=budget_del_static', { method: 'POST', body: JSON.stringify({ id }) });
            if((await res.json()).success) {
                showToast("Static expense deleted.");
                await loadBudgetData();
            }
        }

        // ==========================================
        // GROCERY MODULE LOGIC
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
            const res = await fetch(`api.php?api=lookup&barcode=${encodeURIComponent(barcode)}`);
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

            const res = await fetch('api.php?api=record', { method: 'POST', body: JSON.stringify(payload) });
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
            const res = await fetch(`api.php?api=lookup&barcode=${encodeURIComponent(barcode)}`);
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
                const res = await fetch(`api.php?api=search&query=${encodeURIComponent(query)}`);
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
            const res = await fetch(`api.php?api=lookup&barcode=${encodeURIComponent(barcode)}`);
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
            const res = await fetch('api.php?api=update', { method: 'POST', body: JSON.stringify(payload) });
            if ((await res.json()).success) {
                showToast('Item updated successfully!');
                closeGroceryEditModal();
                handleSearch();
            } else { showToast("Update failed", true); }
        }

        async function deleteEntireGroceryItem() {
            if(!confirm("Permanently delete this product and history?")) return;
            const barcode = document.getElementById('edit-old-barcode').value;
            const res = await fetch('api.php?api=delete_item', { method: 'POST', body: JSON.stringify({ barcode }) });
            if ((await res.json()).success) {
                showToast('Product deleted.');
                closeGroceryEditModal();
                handleSearch();
            }
        }

        async function deleteGroceryPriceRecord(barcode, date) {
            if(!confirm("Remove this specific price from history?")) return;
            const res = await fetch('api.php?api=delete_price', { method: 'POST', body: JSON.stringify({ barcode, date }) });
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

            const res = await fetch(`api.php?api=receipt&start=${encodeURIComponent(startStr)}&end=${encodeURIComponent(endStr)}`);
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