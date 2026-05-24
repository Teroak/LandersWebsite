<?php
require_once '../config.php';

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$sortBy = $_GET['sort'] ?? 'name_asc';

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$sortBy = $_GET['sort'] ?? 'name_asc';

// Products will be fetched via Firebase in JS
// Provide static categories for the sidebar since we don't have a distinct query anymore
$categories = ['Household', 'Pantry', 'Beverages', 'Snacks', 'Health & Wellness'];


require_once '../includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Header -->
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Shop All Products</h1>
        <p id="product-count" class="text-gray-500 mt-1">Loading products...</p>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar Filters -->
        <aside class="lg:w-64 flex-shrink-0">
            <form method="GET" id="filter-form">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-6">
                    <!-- Search -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Search</label>
                        <div class="relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Product name, brand..." class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-1 focus:ring-landers-red focus:border-landers-red">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        </div>
                    </div>

                    <!-- Categories -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Category</label>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="category" value="" <?= !$category ? 'checked' : '' ?> class="text-landers-red" onchange="this.form.submit()">
                                <span class="text-sm text-gray-600">All Categories</span>
                            </label>
                            <?php foreach ($categories as $cat): ?>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="category" value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'checked' : '' ?> class="text-landers-red" onchange="this.form.submit()">
                                    <span class="text-sm text-gray-600"><?= htmlspecialchars($cat) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Sort -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Sort By</label>
                        <select name="sort" class="w-full border border-gray-300 rounded-lg text-sm p-2 focus:ring-1 focus:ring-landers-red focus:border-landers-red" onchange="this.form.submit()">
                            <option value="name_asc" <?= $sortBy === 'name_asc' ? 'selected' : '' ?>>Name (A-Z)</option>
                            <option value="name_desc" <?= $sortBy === 'name_desc' ? 'selected' : '' ?>>Name (Z-A)</option>
                            <option value="price_asc" <?= $sortBy === 'price_asc' ? 'selected' : '' ?>>Price (Low to High)</option>
                            <option value="price_desc" <?= $sortBy === 'price_desc' ? 'selected' : '' ?>>Price (High to Low)</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full bg-landers-red text-white py-2 rounded-lg font-medium hover:bg-green-800 transition">Apply Filters</button>
                    <a href="/landers2/member/products.php" class="block text-center text-sm text-gray-500 hover:text-landers-red">Clear Filters</a>
                </div>
            </form>
        </aside>

        <!-- Product Grid -->
        <div class="flex-1">
            <div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                <!-- Loading State -->
                <div class="col-span-full text-center py-16 text-gray-500">
                    <i class="fa-solid fa-spinner fa-spin text-3xl mb-4 text-landers-red"></i>
                    <p>Loading products from Firebase...</p>
                </div>
            </div>
            
            <div id="no-products" class="hidden bg-white rounded-xl p-16 text-center border border-gray-100">
                <i class="fa-solid fa-box-open text-gray-300 text-5xl mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-700">No products found</h3>
                <p class="text-gray-400 mt-2">Try adjusting your search or filters.</p>
            </div>
        </div>
    </div>
</div>

<script type="module">
import { database, ref, get } from '/landers2/assets/js/firebase-init.js';

let allProducts = [];

const productGrid = document.getElementById('product-grid');
const noProductsMsg = document.getElementById('no-products');
const productCount = document.getElementById('product-count');

// DOM Elements for Filters
const searchInput = document.querySelector('input[name="search"]');
const categoryRadios = document.querySelectorAll('input[name="category"]');
const sortSelect = document.querySelector('select[name="sort"]');
const filterForm = document.getElementById('filter-form');

// Prevent form from reloading page for client-side filtering
filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    applyFilters();
});
categoryRadios.forEach(r => r.addEventListener('change', applyFilters));
sortSelect.addEventListener('change', applyFilters);
searchInput.addEventListener('input', applyFilters); // real-time search!

// Fetch Products from Firebase
async function loadProducts() {
    try {
        const snapshot = await get(ref(database, 'products'));
        if (snapshot.exists()) {
            const data = snapshot.val();
            allProducts = Object.entries(data).map(([key, p]) => normalizeProduct(key, p)).filter(p => p.isAvailable);
            applyFilters();
        } else {
            productGrid.innerHTML = '';
            productCount.textContent = '0 products found';
            noProductsMsg.classList.remove('hidden');
        }
    } catch (error) {
        console.error("Error fetching products: ", error);
        productGrid.innerHTML = '<p class="text-red-500 col-span-full text-center py-10">Error loading products.</p>';
        productCount.textContent = 'Error loading products';
    }
}

function normalizeProduct(key, p) {
    let id = p?.id ?? parseInt(String(key).replace(/\D/g, ''), 10);
    if (!id && id !== 0) id = key;

    const name = p?.name ?? p?.Prod_Name ?? '';
    const brand = p?.brand ?? p?.Prod_Brand ?? '';
    const category = p?.category ?? p?.Prod_Category ?? '';
    const price = Number(p?.price ?? p?.Prod_Price ?? 0);
    const stockQty = Number(p?.stockQty ?? p?.Prod_StockQty ?? 0);
    const imageUrl = p?.imageUrl ?? p?.Prod_ImageURL ?? '';
    const availVal = p?.isAvailable ?? p?.Prod_IsAvailable ?? true;

    return {
        id,
        name: String(name),
        brand: String(brand),
        category: String(category),
        price: Number.isFinite(price) ? price : 0,
        stockQty: Number.isFinite(stockQty) ? stockQty : 0,
        imageUrl: String(imageUrl),
        isAvailable: availVal === true || availVal === 'Yes' || availVal === 1 || availVal === '1'
    };
}

function applyFilters() {
    const searchTerm = searchInput.value.toLowerCase();
    const categoryEl = document.querySelector('input[name="category"]:checked');
    const category = categoryEl ? categoryEl.value : "";
    const sortBy = sortSelect.value;

    let filtered = allProducts.filter(p => {
        const n = (p.name || '').toLowerCase();
        const b = (p.brand || '').toLowerCase();
        const matchSearch = n.includes(searchTerm) || b.includes(searchTerm);
        const matchCat = category === "" || p.category === category;
        return matchSearch && matchCat;
    });

    // Sort
    filtered.sort((a, b) => {
        if (sortBy === 'price_asc') return a.price - b.price;
        if (sortBy === 'price_desc') return b.price - a.price;
        if (sortBy === 'name_desc') return b.name.localeCompare(a.name);
        return a.name.localeCompare(b.name); // name_asc default
    });

    renderProducts(filtered);
}

// Format price utility
function formatPrice(price) {
    return '₱' + Number(price).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

window.addToCart = function(prodId, prodName, prodPrice) {
    fetch('/landers2/member/cart_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', prod_id: prodId, qty: 1 })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert(prodName + ' added to cart!');
            // Update cart badge if it exists
            const badge = document.querySelector('.cart-badge');
            if (badge) badge.textContent = data.cart_count;
        } else {
            alert(data.message || 'Error adding to cart');
        }
    })
    .catch(err => {
        console.error(err);
        alert('Error adding to cart');
    });
}

function renderProducts(products) {
    productGrid.innerHTML = '';
    
    if (products.length === 0) {
        noProductsMsg.classList.remove('hidden');
        productCount.textContent = '0 products found';
        return;
    }
    
    noProductsMsg.classList.add('hidden');
    productCount.textContent = products.length + ' products found';

    products.forEach(p => {
        const stockHtml = p.stockQty <= 10 
            ? `<span class="text-xs text-red-500 font-medium">Only ${p.stockQty} left!</span>`
            : `<span class="text-xs text-green-600 font-medium">In Stock</span>`;

        // Local image handling
        let imgUrl = p.imageUrl;
        if (imgUrl && !imgUrl.startsWith('http')) {
            imgUrl = '/landers2/assets/images/products/' + imgUrl;
        } else if (!imgUrl) {
            imgUrl = 'https://placehold.co/400x400/eeeeee/999999?text=No+Image';
        }

        // We use window.addToCart because module scope prevents inline onclick handlers from seeing functions
        const html = `
            <div class="product-card bg-white border border-gray-100 rounded-xl overflow-hidden flex flex-col shadow-sm hover:shadow-md transition">
                <a href="/landers2/member/product_detail.php?id=${p.id}">
                    <div class="h-44 bg-gray-100 overflow-hidden">
                        <img src="${imgUrl}" alt="${p.name}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                    </div>
                </a>
                <div class="p-4 flex flex-col flex-grow">
                    <span class="text-xs font-semibold text-landers-red uppercase tracking-wider">${p.category}</span>
                    <a href="/landers2/member/product_detail.php?id=${p.id}" class="mt-1 font-bold text-gray-900 hover:text-landers-red leading-snug text-sm">${p.name}</a>
                    <p class="text-xs text-gray-500 mt-0.5">${p.brand}</p>

                    <div class="mt-auto pt-3 flex items-center justify-between">
                        <div>
                            <div class="text-xl font-extrabold text-gray-900">${formatPrice(p.price)}</div>
                            ${stockHtml}
                        </div>
                        <button onclick="window.addToCart(${p.id}, '${String(p.name).replace(/'/g, "\\'")}', ${p.price})"
                                class="flex items-center gap-2 bg-landers-red text-white px-3 py-2 rounded-lg text-sm font-medium hover:bg-green-800 transition shadow-sm">
                            <i class="fa-solid fa-cart-plus"></i> Add
                        </button>
                    </div>
                </div>
            </div>
        `;
        productGrid.insertAdjacentHTML('beforeend', html);
    });
}

// Start fetching
loadProducts();
</script>

<?php require_once '../includes/footer.php'; ?>
