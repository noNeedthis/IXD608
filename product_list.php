<?php
// product_list.php
$dataFile = 'data/products.json';
$products = file_exists($dataFile) ? json_decode(file_get_contents($dataFile), true) : [];
if (!is_array($products)) {
    $products = [];
}

// Helper to detect or read category cleanly
function getProductCategory($product) {
    if (!empty($product['category'])) {
        return trim($product['category']);
    }
    $text = strtolower(($product['name'] ?? '') . ' ' . ($product['description'] ?? ''));
    if (strpos($text, 'board') !== false || strpos($text, 'noserider') !== false || strpos($text, 'takayama') !== false) {
        return 'Surfboards';
    }
    if (strpos($text, 'fin') !== false) {
        return 'Fins';
    }
    if (strpos($text, 'drone') !== false || strpos($text, 'filming') !== false || strpos($text, 'session') !== false || strpos($text, 'package') !== false) {
        return 'Filming Packages';
    }
    return 'Accessories';
}

// Collect unique categories for filter pills
$categories = ['All'];
foreach ($products as &$p) {
    $p['_resolved_category'] = getProductCategory($p);
    if (!in_array($p['_resolved_category'], $categories, true)) {
        $categories[] = $p['_resolved_category'];
    }
}
unset($p);

// Optional server-side query support (progressive enhancement)
$searchQuery = trim($_GET['q'] ?? '');
$selectedCategory = trim($_GET['category'] ?? 'All');
$sortBy = trim($_GET['sort'] ?? 'featured');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Catalog | Peak Lineup</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #0f172a; }
        /* Hide scrollbar for horizontal filter pills on mobile */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between antialiased">

    <!-- Header Navigation -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="index.html" class="flex items-center gap-2 group">
                <span class="text-2xl font-extrabold tracking-tight text-gray-900 group-hover:text-blue-600 transition-colors uppercase">
                    PEAK LINEUP
                </span>
            </a>

            <!-- Desktop Nav Tabs -->
            <nav class="hidden md:flex items-center space-x-1 lg:space-x-2">
                <a href="index.html" class="px-4 py-2 rounded-full text-sm font-semibold text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all">Filming</a>
                <a href="product_list.php" class="px-4 py-2 rounded-full text-sm font-semibold bg-gray-900 text-white transition-all shadow-sm">Store</a>
                <a href="#" class="px-4 py-2 rounded-full text-sm font-semibold text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all">Upload</a>
                <a href="#" class="px-4 py-2 rounded-full text-sm font-semibold text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all">Rankings</a>
                <a href="#" class="px-4 py-2 rounded-full text-sm font-semibold text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition-all">Account</a>
            </nav>

            <div class="flex items-center gap-4">
                <a href="cart.php" class="relative p-2.5 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-900 transition-colors">
                    <i class="fa-solid fa-cart-shopping"></i>
                </a>
                <div class="md:hidden">
                    <button id="mobile-menu-btn" class="p-2 text-gray-600 hover:text-gray-900 focus:outline-none">
                        <i class="fa-solid fa-bars text-xl" id="menu-icon"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Dropdown -->
        <div id="mobile-menu" class="hidden md:hidden border-b border-gray-100 bg-white px-4 pt-2 pb-4 space-y-2">
            <a href="index.html" class="block px-4 py-2.5 rounded-xl text-base font-semibold text-gray-600 hover:bg-gray-100">Filming</a>
            <a href="product_list.php" class="block px-4 py-2.5 rounded-xl text-base font-semibold bg-gray-900 text-white">Store</a>
            <a href="#" class="block px-4 py-2.5 rounded-xl text-base font-semibold text-gray-600 hover:bg-gray-100">Upload</a>
            <a href="#" class="block px-4 py-2.5 rounded-xl text-base font-semibold text-gray-600 hover:bg-gray-100">Rankings</a>
            <a href="#" class="block px-4 py-2.5 rounded-xl text-base font-semibold text-gray-600 hover:bg-gray-100">Account</a>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-20 flex-grow w-full">
        <div class="text-center mb-8 sm:mb-10">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight">
                Surf Equipment & Pro Gear
            </h1>
            <p class="text-gray-500 text-sm sm:text-base mt-2 max-w-2xl mx-auto">
                Explore our curated selection of high-performance longboards, fins, travel accessories, and drone session packages.
            </p>
        </div>

        <!-- Search, Filter & Sort Controls Bar -->
        <section aria-label="Catalog Controls" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 sm:p-5 mb-8">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                
                <!-- Search Input -->
                <div class="relative flex-grow lg:max-w-md">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </span>
                    <input 
                        type="text" 
                        id="catalog-search" 
                        value="<?= htmlspecialchars($searchQuery) ?>"
                        placeholder="Search boards, fins, gear..." 
                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-sm text-gray-900 placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                    >
                    <button 
                        type="button" 
                        id="clear-search-btn" 
                        aria-label="Clear search"
                        class="<?= $searchQuery === '' ? 'hidden' : '' ?> absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                    >
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <!-- Sort & Price Filter Group -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <!-- Max Price Filter -->
                    <div class="relative">
                        <label for="price-filter" class="sr-only">Filter by price</label>
                        <select 
                            id="price-filter" 
                            class="w-full sm:w-auto appearance-none pl-3.5 pr-9 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-sm font-medium text-gray-700 hover:bg-gray-100 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
                        >
                            <option value="all">All Prices</option>
                            <option value="under-150">Under $150</option>
                            <option value="150-500">$150 – $500</option>
                            <option value="over-500">Over $500</option>
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </span>
                    </div>

                    <!-- Sort Dropdown -->
                    <div class="relative">
                        <label for="catalog-sort" class="sr-only">Sort products</label>
                        <select 
                            id="catalog-sort" 
                            class="w-full sm:w-auto appearance-none pl-3.5 pr-9 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-sm font-medium text-gray-700 hover:bg-gray-100 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
                        >
                            <option value="featured" <?= $sortBy === 'featured' ? 'selected' : '' ?>>Sort: Featured</option>
                            <option value="price-asc" <?= $sortBy === 'price-asc' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price-desc" <?= $sortBy === 'price-desc' ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="name-asc" <?= $sortBy === 'name-asc' ? 'selected' : '' ?>>Name: A to Z</option>
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Category Filter Pills + Active Count -->
            <div class="mt-4 pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div id="category-filters" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 sm:pb-0">
                    <?php foreach ($categories as $cat): 
                        $isActive = (strcasecmp($selectedCategory, $cat) === 0);
                    ?>
                        <button 
                            type="button"
                            data-category="<?= htmlspecialchars($cat) ?>"
                            class="category-pill whitespace-nowrap px-4 py-1.5 rounded-full text-xs sm:text-sm font-semibold transition-all <?= $isActive ? 'bg-gray-900 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900' ?>"
                        >
                            <?= htmlspecialchars($cat) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-4 text-xs text-gray-500">
                    <span id="results-count" class="font-medium">
                        Showing <?= count($products) ?> <?= count($products) === 1 ? 'item' : 'items' ?>
                    </span>
                    <button 
                        type="button" 
                        id="reset-filters-btn" 
                        class="hidden text-blue-600 hover:text-blue-700 font-semibold underline underline-offset-2"
                    >
                        Reset all
                    </button>
                </div>
            </div>
        </section>

        <!-- Product Grid -->
        <div id="products-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (empty($products)): ?>
                <p class="col-span-full text-center text-gray-500 py-12">No products available at the moment.</p>
            <?php else: ?>
                <?php foreach ($products as $index => $product): ?>
                    <div 
                        class="product-card bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden flex flex-col justify-between hover:shadow-md transition-shadow"
                        data-index="<?= (int)$index ?>"
                        data-name="<?= htmlspecialchars(strtolower($product['name'] ?? '')) ?>"
                        data-description="<?= htmlspecialchars(strtolower($product['description'] ?? '')) ?>"
                        data-category="<?= htmlspecialchars($product['_resolved_category']) ?>"
                        data-price="<?= (float)($product['price'] ?? 0) ?>"
                    >
                        <div>
                            <?php if (!empty($product['image'])): ?>
                                <div class="relative w-full h-48 bg-white overflow-hidden flex items-center justify-center p-4">
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-gray-100 text-gray-600 text-[11px] font-semibold">
                                        <?= htmlspecialchars($product['_resolved_category']) ?>
                                    </span>
                                    <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-full object-contain">
                                </div>
                            <?php endif; ?>
                            <div class="p-6">
                                <h3 class="font-bold text-lg text-gray-900 mb-1"><?= htmlspecialchars($product['name']) ?></h3>
                                <p class="text-blue-600 font-extrabold text-xl mb-3">$<?= number_format($product['price'], 2) ?></p>
                                <p class="text-gray-500 text-sm line-clamp-2"><?= htmlspecialchars($product['description'] ?? '') ?></p>
                            </div>
                        </div>
                        <div class="p-6 pt-0">
                            <a href="product_item.php?id=<?= htmlspecialchars($product['id']) ?>" class="w-full py-3 rounded-xl bg-gray-900 hover:bg-blue-600 text-white font-semibold text-sm transition-all flex items-center justify-center gap-2">
                                <span>View Details</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Empty Search / Filter State -->
        <div id="empty-filter-state" class="hidden text-center bg-white rounded-2xl border border-gray-200 py-16 px-4">
            <i class="fa-solid fa-magnifying-glass text-gray-300 text-3xl mb-3"></i>
            <h3 class="text-base font-bold text-gray-900">No matching gear found</h3>
            <p class="text-sm text-gray-500 mt-1">Try adjusting your search terms, price range, or category filter.</p>
            <button 
                type="button" 
                id="empty-reset-btn" 
                class="mt-5 px-5 py-2.5 rounded-xl bg-gray-900 hover:bg-blue-600 text-white text-sm font-semibold transition-colors"
            >
                Clear Filters
            </button>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-50 border-t border-gray-100 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-xs text-gray-500 font-medium">&copy; 2026 PEAK LINEUP. All rights reserved.</p>
            <div class="flex items-center space-x-6 text-xs text-gray-400">
                <a href="#" class="hover:text-gray-600 transition-colors">Privacy Policy</a>
                <a href="#" class="hover:text-gray-600 transition-colors">Terms of Service</a>
                <a href="#" class="hover:text-gray-600 transition-colors">Contact Support</a>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Mobile Menu Toggle
            const menuBtn = document.getElementById('mobile-menu-btn');
            const mobileMenu = document.getElementById('mobile-menu');
            const menuIcon = document.getElementById('menu-icon');
            if (menuBtn && mobileMenu) {
                menuBtn.addEventListener('click', () => {
                    mobileMenu.classList.toggle('hidden');
                    if (menuIcon) {
                        menuIcon.classList.toggle('fa-bars');
                        menuIcon.classList.toggle('fa-xmark');
                    }
                });
            }

            // Catalog Search, Filter, and Sort Logic
            const searchInput = document.getElementById('catalog-search');
            const clearSearchBtn = document.getElementById('clear-search-btn');
            const priceFilter = document.getElementById('price-filter');
            const sortSelect = document.getElementById('catalog-sort');
            const categoryPills = document.querySelectorAll('.category-pill');
            const grid = document.getElementById('products-grid');
            const cards = Array.from(document.querySelectorAll('.product-card'));
            const resultsCount = document.getElementById('results-count');
            const resetFiltersBtn = document.getElementById('reset-filters-btn');
            const emptyState = document.getElementById('empty-filter-state');
            const emptyResetBtn = document.getElementById('empty-reset-btn');

            let activeCategory = <?= json_encode($selectedCategory) ?>;

            function matchesPriceRange(price, range) {
                if (range === 'under-150') return price < 150;
                if (range === '150-500') return price >= 150 && price <= 500;
                if (range === 'over-500') return price > 500;
                return true;
            }

            function updateCatalog() {
                const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
                const priceRange = priceFilter ? priceFilter.value : 'all';
                const sortMode = sortSelect ? sortSelect.value : 'featured';

                // Toggle clear search X button
                if (clearSearchBtn) {
                    clearSearchBtn.classList.toggle('hidden', query === '');
                }

                // Filter cards
                const visibleCards = [];
                cards.forEach(card => {
                    const name = card.dataset.name || '';
                    const desc = card.dataset.description || '';
                    const category = card.dataset.category || '';
                    const price = parseFloat(card.dataset.price || '0');

                    const matchesQuery = query === '' || name.includes(query) || desc.includes(query) || category.toLowerCase().includes(query);
                    const matchesCat = activeCategory.toLowerCase() === 'all' || category.toLowerCase() === activeCategory.toLowerCase();
                    const matchesPrice = matchesPriceRange(price, priceRange);

                    if (matchesQuery && matchesCat && matchesPrice) {
                        card.style.display = 'flex';
                        visibleCards.push(card);
                    } else {
                        card.style.display = 'none';
                    }
                });

                // Sort visible cards
                visibleCards.sort((a, b) => {
                    const priceA = parseFloat(a.dataset.price || '0');
                    const priceB = parseFloat(b.dataset.price || '0');
                    const nameA = a.dataset.name || '';
                    const nameB = b.dataset.name || '';
                    const idxA = parseInt(a.dataset.index || '0', 10);
                    const idxB = parseInt(b.dataset.index || '0', 10);

                    if (sortMode === 'price-asc') return priceA - priceB;
                    if (sortMode === 'price-desc') return priceB - priceA;
                    if (sortMode === 'name-asc') return nameA.localeCompare(nameB);
                    return idxA - idxB; // 'featured' original order
                });

                // Re-append sorted cards to grid
                if (grid) {
                    visibleCards.forEach(card => grid.appendChild(card));
                }

                // Update count & empty state
                const count = visibleCards.length;
                if (resultsCount) {
                    resultsCount.textContent = `Showing ${count} ${count === 1 ? 'item' : 'items'}`;
                }

                const hasActiveFilters = query !== '' || activeCategory.toLowerCase() !== 'all' || priceRange !== 'all' || sortMode !== 'featured';
                if (resetFiltersBtn) {
                    resetFiltersBtn.classList.toggle('hidden', !hasActiveFilters);
                }

                if (emptyState && grid) {
                    if (cards.length > 0 && count === 0) {
                        emptyState.classList.remove('hidden');
                        grid.classList.add('hidden');
                    } else {
                        emptyState.classList.add('hidden');
                        grid.classList.remove('hidden');
                    }
                }
            }

            function resetAllFilters() {
                if (searchInput) searchInput.value = '';
                if (priceFilter) priceFilter.value = 'all';
                if (sortSelect) sortSelect.value = 'featured';
                activeCategory = 'All';

                categoryPills.forEach(pill => {
                    const isAll = pill.dataset.category === 'All';
                    pill.className = `category-pill whitespace-nowrap px-4 py-1.5 rounded-full text-xs sm:text-sm font-semibold transition-all ${
                        isAll ? 'bg-gray-900 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900'
                    }`;
                });

                updateCatalog();
            }

            // Event Listeners
            if (searchInput) searchInput.addEventListener('input', updateCatalog);
            if (clearSearchBtn) {
                clearSearchBtn.addEventListener('click', () => {
                    searchInput.value = '';
                    searchInput.focus();
                    updateCatalog();
                });
            }
            if (priceFilter) priceFilter.addEventListener('change', updateCatalog);
            if (sortSelect) sortSelect.addEventListener('change', updateCatalog);
            if (resetFiltersBtn) resetFiltersBtn.addEventListener('click', resetAllFilters);
            if (emptyResetBtn) emptyResetBtn.addEventListener('click', resetAllFilters);

            categoryPills.forEach(pill => {
                pill.addEventListener('click', () => {
                    activeCategory = pill.dataset.category;
                    categoryPills.forEach(p => {
                        const isSelected = p === pill;
                        p.className = `category-pill whitespace-nowrap px-4 py-1.5 rounded-full text-xs sm:text-sm font-semibold transition-all ${
                            isSelected ? 'bg-gray-900 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-900'
                        }`;
                    });
                    updateCatalog();
                });
            });

            // Initialize state on load
            updateCatalog();
        });
    </script>
</body>
</html>