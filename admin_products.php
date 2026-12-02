admin_products.php

<?php
// admin_products.php
session_start();

$dataFile = 'data/products.json';


if (!is_dir('data')) {
    mkdir('data', 0755, true);
}
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([], JSON_PRETTY_PRINT));
}

$products = json_decode(file_get_contents($dataFile), true);
if (!is_array($products)) {
    $products = [];
}

$flashMessage = '';
$flashType = 'success';

function saveProducts($file, $data) {
    return file_put_contents($file, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) !== false;
}

// Handle POST actions (Add, Edit, Delete, Toggle Active)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $editId = trim($_POST['edit_id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? 'Accessories');
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $image = trim($_POST['image'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = isset($_POST['active']) ? 'active' : 'draft';

        if ($name === '') {
            $flashMessage = 'Product name is required.';
            $flashType = 'error';
        } else {
            if ($editId !== '') {
                // Update existing record
                foreach ($products as &$p) {
                    if ((string)$p['id'] === $editId) {
                        $p['name'] = $name;
                        $p['category'] = $category;
                        $p['price'] = round($price, 2);
                        $p['stock'] = max(0, $stock);
                        $p['image'] = $image;
                        $p['description'] = $description;
                        $p['status'] = $status;
                        $p['updated_at'] = date('Y-m-d H:i:s');
                        break;
                    }
                }
                unset($p);
                saveProducts($dataFile, $products);
                $flashMessage = "Updated product: {$name}";
            } else {
                // Generate unique ID
                $newId = 'pl_' . substr(uniqid(), -6);
                $products[] = [
                    'id' => $newId,
                    'name' => $name,
                    'category' => $category,
                    'price' => round($price, 2),
                    'stock' => max(0, $stock),
                    'image' => $image,
                    'description' => $description,
                    'status' => $status,
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                saveProducts($dataFile, $products);
                $flashMessage = "Added new product: {$name} (ID: {$newId})";
            }
        }
    } elseif ($action === 'delete') {
        $deleteId = trim($_POST['delete_id'] ?? '');
        $products = array_filter($products, fn($p) => (string)$p['id'] !== $deleteId);
        saveProducts($dataFile, $products);
        $flashMessage = "Deleted product record ({$deleteId}).";
    } elseif ($action === 'toggle_status') {
        $toggleId = trim($_POST['toggle_id'] ?? '');
        foreach ($products as &$p) {
            if ((string)$p['id'] === $toggleId) {
                $current = $p['status'] ?? 'active';
                $p['status'] = ($current === 'active') ? 'draft' : 'active';
                $p['updated_at'] = date('Y-m-d H:i:s');
                $flashMessage = "Changed status for {$p['name']} to " . strtoupper($p['status']) . ".";
                break;
            }
        }
        unset($p);
        saveProducts($dataFile, $products);
    }
}


$totalSkus = count($products);
$totalUnits = 0;
$catalogValue = 0;
$lowStockCount = 0;

foreach ($products as $p) {
    $qty = isset($p['stock']) ? (int)$p['stock'] : 10; // default fallback if legacy record lacks stock
    $totalUnits += $qty;
    $catalogValue += ((float)($p['price'] ?? 0)) * $qty;
    if ($qty <= 3) {
        $lowStockCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Admin | Peak Lineup Internal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f1f5f9; color: #0f172a; }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between antialiased">

    <!-- Internal Admin Top Bar (Distinct from customer storefront) -->
    <header class="sticky top-0 z-40 bg-slate-900 text-white border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="text-lg font-extrabold tracking-tight uppercase">PEAK LINEUP</span>
                <span class="px-2.5 py-0.5 rounded-md bg-amber-500/20 text-amber-300 border border-amber-500/30 text-xs font-bold uppercase tracking-wider">
                    Admin Console
                </span>
            </div>

            <div class="flex items-center gap-4 text-xs sm:text-sm">
                <span class="hidden sm:inline text-slate-400">
                    DB Source: <code class="text-slate-200 bg-slate-800 px-1.5 py-0.5 rounded">data/products.json</code>
                </span>
                <a href="product_list.php" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium transition-colors flex items-center gap-1.5">
                    <span>Live Storefront</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Admin Workspace -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow w-full">

        <!-- Page Title & Primary Action -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Catalog & Inventory Database</h1>
                <p class="text-sm text-slate-500 mt-0.5">Manage product records, pricing, stock levels, and storefront visibility.</p>
            </div>
            <button 
                type="button" 
                onclick="openModal()" 
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-blue-600 text-white text-sm font-semibold shadow-sm transition-colors"
            >
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Add Product Record</span>
            </button>
        </div>


        <?php if ($flashMessage !== ''): ?>
            <div class="mb-6 px-4 py-3 rounded-xl border text-sm font-medium flex items-center justify-between <?= $flashType === 'error' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid <?= $flashType === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
                    <span><?= htmlspecialchars($flashMessage) ?></span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="opacity-60 hover:opacity-100">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>


        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total SKUs</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= $totalSkus ?></p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Units in Stock</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1"><?= $totalUnits ?></p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Inventory Value</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">$<?= number_format($catalogValue, 2) ?></p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Low / Out of Stock</p>
                <p class="text-2xl font-extrabold <?= $lowStockCount > 0 ? 'text-amber-600' : 'text-slate-900' ?> mt-1"><?= $lowStockCount ?></p>
            </div>
        </div>

        <!-- Admin Table Container -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            
            <!-- Quick Admin Filter Bar -->
            <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/60">
                <div class="relative flex-grow max-w-sm">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input 
                        type="text" 
                        id="admin-search" 
                        placeholder="Filter by ID, product name, or category..." 
                        class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-200 bg-white text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <select id="admin-status-filter" class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 focus:outline-none">
                        <option value="all">All Statuses</option>
                        <option value="active">Active Only</option>
                        <option value="draft">Draft / Hidden</option>
                    </select>
                </div>
            </div>

            <!-- Responsive Data Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-4">ID</th>
                            <th class="py-3.5 px-4">Product</th>
                            <th class="py-3.5 px-4">Category</th>
                            <th class="py-3.5 px-4 text-right">Price</th>
                            <th class="py-3.5 px-4 text-center">Stock</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="admin-table-body" class="divide-y divide-slate-100 text-sm">
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    No records found in <code class="text-slate-600">data/products.json</code>. Click "Add Product Record" to create one.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): 
                                $id = (string)($p['id'] ?? '');
                                $name = $p['name'] ?? 'Untitled';
                                $cat = $p['category'] ?? 'Uncategorized';
                                $price = (float)($p['price'] ?? 0);
                                $stock = isset($p['stock']) ? (int)$p['stock'] : 10;
                                $status = $p['status'] ?? 'active';
                                $image = $p['image'] ?? '';
                                $desc = $p['description'] ?? '';
                            ?>
                                <tr 
                                    class="admin-row hover:bg-slate-50/80 transition-colors"
                                    data-search="<?= htmlspecialchars(strtolower($id . ' ' . $name . ' ' . $cat)) ?>"
                                    data-status="<?= htmlspecialchars($status) ?>"
                                >
                                    <!-- Record ID -->
                                    <td class="py-3.5 px-4 font-mono text-xs text-slate-500 whitespace-nowrap">
                                        <?= htmlspecialchars($id) ?>
                                    </td>

                                    <!-- Thumbnail + Name + Truncated Description -->
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0 p-1">
                                                <?php if ($image !== ''): ?>
                                                    <img src="<?= htmlspecialchars($image) ?>" alt="" class="w-full h-full object-contain">
                                                <?php else: ?>
                                                    <i class="fa-solid fa-image text-slate-300 text-xs"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="min-w-0 max-w-xs">
                                                <p class="font-semibold text-slate-900 truncate"><?= htmlspecialchars($name) ?></p>
                                                <p class="text-xs text-slate-400 truncate"><?= htmlspecialchars($desc ?: 'No description') ?></p>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Category Badge -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 text-xs font-medium">
                                            <?= htmlspecialchars($cat) ?>
                                        </span>
                                    </td>

                                    <!-- Price -->
                                    <td class="py-3.5 px-4 text-right font-mono font-semibold text-slate-900 whitespace-nowrap">
                                        $<?= number_format($price, 2) ?>
                                    </td>

                                    <!-- Stock Indicator -->
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <?php if ($stock === 0): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-xs font-bold">0 (Out)</span>
                                        <?php elseif ($stock <= 3): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"><?= $stock ?> (Low)</span>
                                        <?php else: ?>
                                            <span class="text-slate-700 font-medium text-xs"><?= $stock ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Visibility Status Toggle -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="toggle_id" value="<?= htmlspecialchars($id) ?>">
                                            <button 
                                                type="submit" 
                                                title="Click to toggle visibility"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition-colors <?= $status === 'active' ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' ?>"
                                            >
                                                <span class="w-1.5 h-1.5 rounded-full <?= $status === 'active' ? 'bg-emerald-600' : 'bg-slate-500' ?>"></span>
                                                <?= $status === 'active' ? 'Active' : 'Draft' ?>
                                            </button>
                                        </form>
                                    </td>

                                    <!-- Edit & Delete Actions -->
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button 
                                                type="button"
                                                onclick='editProduct(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition-colors"
                                            >
                                                Edit
                                            </button>
                                            <form method="POST" class="inline" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($name)) ?> permanently?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="delete_id" value="<?= htmlspecialchars($id) ?>">
                                                <button 
                                                    type="submit" 
                                                    class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold transition-colors"
                                                >
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Add / Edit Product Modal -->
    <div id="product-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <h2 id="modal-title" class="text-base font-extrabold text-slate-900">Add Product Record</h2>
                <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-slate-700">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="edit_id" id="field-edit-id" value="">

                <div>
                    <label for="field-name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Product Name *</label>
                    <input type="text" name="name" id="field-name" required placeholder="e.g., 9'6&quot; Noserider Single Fin" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="field-category" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Category</label>
                        <select name="category" id="field-category" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:border-blue-500">
                            <option value="Surfboards">Surfboards</option>
                            <option value="Fins">Fins</option>
                            <option value="Filming Packages">Filming Packages</option>
                            <option value="Accessories">Accessories</option>
                        </select>
                    </div>
                    <div>
                        <label for="field-price" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Price ($)</label>
                        <input type="number" step="0.01" min="0" name="price" id="field-price" required placeholder="0.00" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label for="field-stock" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Stock Qty</label>
                        <input type="number" step="1" min="0" name="stock" id="field-stock" value="10" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label for="field-image" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Image Path / URL</label>
                    <input type="text" name="image" id="field-image" placeholder="images/board-01.jpg" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm font-mono focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label for="field-description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Description</label>
                    <textarea name="description" id="field-description" rows="3" placeholder="Specs, dimensions, or package deliverables..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-blue-500"></textarea>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="active" id="field-active" checked class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-sm font-medium text-slate-700">Published on live storefront</span>
                    </label>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-blue-600 text-white text-sm font-semibold transition-colors">
                        Save Record
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
            <span>PEAK LINEUP — Internal Catalog Administration</span>
            <span>Restricted Access</span>
        </div>
    </footer>

    <script>
        const modal = document.getElementById('product-modal');
        const modalTitle = document.getElementById('modal-title');
        const fieldEditId = document.getElementById('field-edit-id');
        const fieldName = document.getElementById('field-name');
        const fieldCategory = document.getElementById('field-category');
        const fieldPrice = document.getElementById('field-price');
        const fieldStock = document.getElementById('field-stock');
        const fieldImage = document.getElementById('field-image');
        const fieldDescription = document.getElementById('field-description');
        const fieldActive = document.getElementById('field-active');

        function openModal() {
            modalTitle.textContent = 'Add Product Record';
            fieldEditId.value = '';
            fieldName.value = '';
            fieldCategory.value = 'Surfboards';
            fieldPrice.value = '';
            fieldStock.value = '10';
            fieldImage.value = '';
            fieldDescription.value = '';
            fieldActive.checked = true;
            modal.classList.remove('hidden');
        }

        function editProduct(product) {
            modalTitle.textContent = `Edit Record (${product.id})`;
            fieldEditId.value = product.id || '';
            fieldName.value = product.name || '';
            fieldCategory.value = product.category || 'Accessories';
            fieldPrice.value = product.price ?? '';
            fieldStock.value = product.stock ?? 10;
            fieldImage.value = product.image || '';
            fieldDescription.value = product.description || '';
            fieldActive.checked = (product.status || 'active') === 'active';
            modal.classList.remove('hidden');
        }

        function closeModal() {
            modal.classList.add('hidden');
        }

        // Close modal on backdrop click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        // Live table search & status filter
        const adminSearch = document.getElementById('admin-search');
        const statusFilter = document.getElementById('admin-status-filter');
        const rows = document.querySelectorAll('.admin-row');

        function filterAdminTable() {
            const q = adminSearch.value.toLowerCase().trim();
            const status = statusFilter.value;

            rows.forEach(row => {
                const matchesText = q === '' || row.dataset.search.includes(q);
                const matchesStatus = status === 'all' || row.dataset.status === status;
                row.style.display = (matchesText && matchesStatus) ? '' : 'none';
            });
        }

        if (adminSearch) adminSearch.addEventListener('input', filterAdminTable);
        if (statusFilter) statusFilter.addEventListener('change', filterAdminTable);
    </script>
</body>
</html>