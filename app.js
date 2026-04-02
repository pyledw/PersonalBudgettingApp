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

function changeBudgetMonth(delta) {
    currentViewDate.setMonth(currentViewDate.getMonth() + delta);
    viewMonth = currentViewDate.getMonth();
    viewYear = currentViewDate.getFullYear();
    renderBudgetDashboard();
    renderAllTransactions();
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
    
    // Only sum transactions that are both in this category and are NOT explicitly untracked
    let spent = transactions.filter(t => t.categoryId === catId && t.tracked !== false).reduce((sum, t) => sum + parseFloat(t.amount), 0);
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
    const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
    document.getElementById('budget-month-display').textContent = `${monthNames[viewMonth]} ${viewYear}`;

    const monthlyTrans = budgetData.transactions.filter(t => {
        const [y, m, d] = t.date.split('-');
        const localDate = new Date(y, m - 1, d);
        return localDate.getMonth() === viewMonth && localDate.getFullYear() === viewYear;
    });

    // Calculate spent ONLY for tracked categories AND tracked transactions
    const trackedMonthlyTrans = monthlyTrans.filter(t => isCategoryTracked(t.categoryId) && t.tracked !== false);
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

    const percentSpent = displayBudgetTotal > 0 ? (totalSpent / displayBudgetTotal) : 0;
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

    renderCategoryBreakdown(monthlyTrans, percentTimePassed);
    renderRecentTransactions(monthlyTrans);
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

    const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
    document.getElementById('cat-trans-title').textContent = `${cat.name} (${monthNames[viewMonth]} ${viewYear})`;

    // Include child categories recursively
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
            <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 flex justify-between items-center shadow-sm">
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
}

function renderAllTransactions() {
    const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
    document.getElementById('all-trans-title').textContent = `Transactions for ${monthNames[viewMonth]} ${viewYear}`;

    const searchQuery = document.getElementById('trans-search')?.value.toLowerCase() || '';
    
    // Fetch ALL transactions for the currently viewed month including untracked for management UI
    let monthlyTrans = budgetData.transactions.filter(t => {
        const [y, m, d] = t.date.split('-');
        const localDate = new Date(y, m - 1, d);
        return localDate.getMonth() === viewMonth && localDate.getFullYear() === viewYear;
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
        document.getElementById('b-trans-tracked').checked = true; // reset to default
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
    document.getElementById('edit-trans-tracked').checked = t.tracked !== false; // defaults true
    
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
    const res = await fetch('api.php?api=budget_add_category', {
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
    
    const res = await fetch('api.php?api=budget_edit_category', {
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

    const res = await fetch('api.php?api=budget_del_category', {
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