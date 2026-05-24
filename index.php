<?php
require_once 'config.php';
require_once 'includes/header.php';

// Categories from Firebase products
$allCategories = [];
$catCounts = [];
foreach ($firebase->getProducts(['avail' => 'Yes']) as $p) {
    $cat = $p['Prod_Category'];
    $catCounts[$cat] = ($catCounts[$cat] ?? 0) + 1;
}
foreach ($catCounts as $cat => $cnt) {
    $allCategories[] = ['Prod_Category' => $cat, 'cnt' => $cnt];
}
usort($allCategories, fn($a, $b) => $b['cnt'] - $a['cnt']);
$sections = array_slice(array_column($allCategories, 'Prod_Category'), 0, 6);
if (empty($sections)) {
    $sections = ['Beverages', 'Snacks', 'Pantry'];
}

// ── Category icon map ───────────────────────────────────────────────────────
$catIcons = [
    'Beverages'       => 'fa-wine-bottle',
    'Snacks'          => 'fa-cookie-bite',
    'Pantry'          => 'fa-jar',
    'Household'       => 'fa-broom',
    'Health & Wellness' => 'fa-heart-pulse',
    'Frozen'          => 'fa-snowflake',
    'Bakery'          => 'fa-bread-slice',
    'Dairy & Chilled' => 'fa-cheese',
    'Pet Care'        => 'fa-paw',
    'Fashion'         => 'fa-shirt',
    'Electronics'     => 'fa-plug',
    'Fruits & Vegetables' => 'fa-apple-whole',
];

// ── Promo slides data ───────────────────────────────────────────────────────
$slides = [
    [
        'bg'      => 'linear-gradient(135deg,#2d5a1b 0%,#4a8c28 50%,#6aaa3a 100%)',
        'label'   => 'MEMBER EXCLUSIVE',
        'heading' => 'Fresh Beverages',
        'sub'     => 'UP TO 40% OFF',
        'dates'   => 'May 18 – May 31, Online Only',
        'link'    => '/landers2/member/products.php?category=Beverages',
        'icon'    => 'fa-wine-bottle',
    ],
    [
        'bg'      => 'linear-gradient(135deg,#1a3a5c 0%,#2d6a9f 50%,#3d8abf 100%)',
        'label'   => 'BULK DEALS',
        'heading' => 'Pantry Essentials',
        'sub'     => 'BUY MORE, SAVE MORE',
        'dates'   => 'While Supplies Last',
        'link'    => '/landers2/member/products.php?category=Pantry',
        'icon'    => 'fa-jar',
    ],
    [
        'bg'      => 'linear-gradient(135deg,#5c1a1a 0%,#9f2d2d 50%,#bf3d3d 100%)',
        'label'   => 'PAYDAY SALE',
        'heading' => 'Household Picks',
        'sub'     => 'UP TO 30% OFF',
        'dates'   => 'May 15 – May 17',
        'link'    => '/landers2/member/products.php?category=Household',
        'icon'    => 'fa-broom',
    ],
];
?>

<!-- ═══════════════════════════════════════════════════════════════
     MAIN LAYOUT: Sidebar | Banner | Promo
════════════════════════════════════════════════════════════════ -->
<div class="hp-layout">
    <div class="max-w-screen-xl mx-auto px-4 py-4 flex gap-4">

        <!-- ── LEFT SIDEBAR: Category nav ─────────────────────── -->
        <aside class="hp-sidebar hidden md:block flex-shrink-0">
            <ul class="hp-cat-list">
                <?php foreach ($allCategories as $cat): ?>
                <li>
                    <a href="/landers2/member/products.php?category=<?= urlencode($cat['Prod_Category']) ?>"
                       class="hp-cat-link">
                        <i class="fa-solid <?= $catIcons[$cat['Prod_Category']] ?? 'fa-tag' ?> hp-cat-icon"></i>
                        <span><?= htmlspecialchars($cat['Prod_Category']) ?></span>
                        <i class="fa-solid fa-chevron-right hp-cat-arrow"></i>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <!-- ── RIGHT MAIN CONTENT ─────────────────────────────── -->
        <div class="hp-main-content flex-grow min-w-0 flex flex-col gap-8">
            
            <!-- TOP ROW: Carousel + Promos -->
            <div class="flex gap-4 items-start">
                
                <!-- ── CENTER: Hero Carousel ──────────────────────────── -->
                <div class="hp-center flex-grow min-w-0">
            <div class="hp-carousel" id="hp-carousel">
                <!-- Slides -->
                <?php foreach ($slides as $i => $slide): ?>
                <div class="hp-slide <?= $i === 0 ? 'active' : '' ?>"
                     style="background:<?= $slide['bg'] ?>;">

                    <!-- LEFT: Text content -->
                    <div class="hp-slide-content">
                        <span class="hp-slide-label"><?= $slide['label'] ?></span>
                        <div class="hp-slide-logo">
                            <div class="hp-slide-logo-circle"><i class="fa-solid fa-leaf"></i></div>
                            <span>LANDERS</span>
                        </div>
                        <h2 class="hp-slide-heading"><?= $slide['heading'] ?></h2>
                        <div class="hp-slide-sub"><?= $slide['sub'] ?></div>
                        <p class="hp-slide-dates"><?= $slide['dates'] ?></p>
                        <a href="<?= $slide['link'] ?>" class="hp-slide-btn">SHOP NOW</a>
                    </div>

                    <!-- RIGHT: Decorative icon -->
                    <div class="hp-slide-icon-bg">
                        <i class="fa-solid <?= $slide['icon'] ?>"></i>
                    </div>

                </div>
                <?php endforeach; ?>

                <!-- Arrows -->
                <button class="hp-arrow hp-arrow-left" onclick="carouselPrev()">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <button class="hp-arrow hp-arrow-right" onclick="carouselNext()">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

                <!-- Dots -->
                <div class="hp-dots">
                    <?php foreach ($slides as $i => $slide): ?>
                    <button class="hp-dot <?= $i === 0 ? 'active' : '' ?>"
                            onclick="carouselGo(<?= $i ?>)"></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ── RIGHT: Promo Banners ────────────────────────────── -->
        <aside class="hp-promo hidden lg:flex flex-col gap-3 flex-shrink-0">

            <!-- Free Delivery Banner -->
            <div class="hp-promo-card hp-promo-delivery">
                <div class="hp-promo-brand">
                    <div class="hp-promo-logo-circle"><i class="fa-solid fa-leaf text-xs"></i></div>
                    <span>LANDERS</span>
                </div>
                <p class="hp-promo-enjoy">ENJOY</p>
                <p class="hp-promo-big">FREE<br>DELIVERY!</p>
                <a href="/landers2/member/products.php" class="hp-promo-link-btn">Shop Now</a>
            </div>

            <!-- Member Count Banner -->
            <div class="hp-promo-card hp-promo-marketplace">
                <div class="hp-promo-brand dark">
                    <div class="hp-promo-logo-circle dark"><i class="fa-solid fa-leaf text-xs"></i></div>
                    <span>LANDERS ONLINE</span>
                </div>
                <p class="hp-promo-market-text">More than</p>
                <p class="hp-promo-market-big"><?= number_format(array_sum(array_column($allCategories, 'cnt'))) ?>+</p>
                <p class="hp-promo-market-sub">Products available<br>only at Landers Online</p>
            </div>

            <!-- Membership Banner -->
            <div class="hp-promo-card hp-promo-member">
                <i class="fa-solid fa-star hp-promo-star-icon"></i>
                <p class="hp-promo-member-title">EXCLUSIVE<br>MEMBER DEALS</p>
                <?php if (!$isLoggedIn): ?>
                <a href="/landers2/register.php" class="hp-promo-link-btn">Join Now</a>
                <?php else: ?>
                <a href="/landers2/member/products.php" class="hp-promo-link-btn">Browse</a>
                <?php endif; ?>
            </div>

        </aside>
            </div> <!-- end top row -->

            <!-- ═══════════════════════════════════════════════════════════════
                 PRODUCT SECTIONS (one per category)
            ════════════════════════════════════════════════════════════════ -->
            <!-- ═══════════════════════════════════════════════════════════════
                 PRODUCT SECTIONS (Rendered by Firebase JS)
            ════════════════════════════════════════════════════════════════ -->
            <div class="hp-sections" id="hp-sections-container">
                 <div class="text-center py-16 text-gray-500 w-full">
                    <i class="fa-solid fa-spinner fa-spin text-3xl mb-4 text-landers-red"></i>
                    <p>Loading featured products from Firebase...</p>
                </div>
            </div> <!-- ends hp-sections -->
            
</div> <!-- ends hp-main-content -->
    </div>
</div>

<!-- Carousel JS -->
<script>
(function() {
    let current = 0;
    const slides = document.querySelectorAll('.hp-slide');
    const dots   = document.querySelectorAll('.hp-dot');
    let timer = setInterval(() => carouselNext(), 4000);

    function goTo(n) {
        slides[current].classList.remove('active');
        dots[current].classList.remove('active');
        current = (n + slides.length) % slides.length;
        slides[current].classList.add('active');
        dots[current].classList.add('active');
    }

    window.carouselNext = function() { clearInterval(timer); goTo(current + 1); timer = setInterval(() => carouselNext(), 4000); };
    window.carouselPrev = function() { clearInterval(timer); goTo(current - 1); timer = setInterval(() => carouselNext(), 4000); };
    window.carouselGo   = function(n) { clearInterval(timer); goTo(n);           timer = setInterval(() => carouselNext(), 4000); };
})();
</script>

<script type="module">
import { database, ref, get } from '/landers2/assets/js/firebase-init.js';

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

async function loadHomeProducts() {
    const container = document.getElementById('hp-sections-container');
    try {
        const snapshot = await get(ref(database, 'products'));
        if (snapshot.exists()) {
            const data = snapshot.val();
            const allProducts = Object.entries(data).map(([key, p]) => {
                let id = p?.id ?? parseInt(String(key).replace(/\D/g, ''), 10);
                if (!id && id !== 0) id = key;

                const name = p?.name ?? p?.Prod_Name ?? '';
                const brand = p?.brand ?? p?.Prod_Brand ?? '';
                const category = p?.category ?? p?.Prod_Category ?? '';
                const price = Number(p?.price ?? p?.Prod_Price ?? 0);
                const stockQty = Number(p?.stockQty ?? p?.Prod_StockQty ?? 0);
                const imageUrl = p?.imageUrl ?? p?.Prod_ImageURL ?? '';
                const availVal = p?.isAvailable ?? p?.Prod_IsAvailable ?? true;
                const desc = p?.description ?? p?.Prod_Desc ?? '';

                return {
                    id,
                    name: String(name),
                    brand: String(brand),
                    category: String(category),
                    price: Number.isFinite(price) ? price : 0,
                    stockQty: Number.isFinite(stockQty) ? stockQty : 0,
                    imageUrl: String(imageUrl),
                    description: String(desc),
                    isAvailable: availVal === true || availVal === 'Yes' || availVal === 1 || availVal === '1'
                };
            }).filter(p => p.isAvailable);
            
            const categoriesToDisplay = ['Beverages', 'Snacks', 'Pantry'];
            container.innerHTML = ''; // clear loading

            categoriesToDisplay.forEach(cat => {
                const catProducts = allProducts.filter(p => p.category === cat).slice(0, 4); // max 4 per row
                if (catProducts.length === 0) return;

                let cardsHtml = catProducts.map(p => {
                    let imgUrl = p.imageUrl;
                    // If not a full URL, link to local assets
                    if (imgUrl && !imgUrl.startsWith('http')) {
                        imgUrl = '/landers2/assets/images/products/' + imgUrl;
                    } else if (!imgUrl) {
                        imgUrl = 'https://placehold.co/400x400/eeeeee/999999?text=No+Image';
                    }

                    const badgesHtml = p.stockQty < 10 
                        ? `<span class="hp-badge hp-badge-low">LOW STOCK</span>` 
                        : (p.price >= 1500 ? `<span class="hp-badge hp-badge-member">MEMBER PRICE</span>` : '');

                    return `
                        <div class="hp-product-card">
                            <div class="hp-card-badges">${badgesHtml}</div>
                            <a href="/landers2/member/product_detail.php?id=${p.id}" class="hp-card-img-wrap">
                                <img src="${imgUrl}" alt="${p.name.replace(/'/g, '&#39;')}" class="hp-card-img" onerror="this.src='https://placehold.co/400x400/eeeeee/999999?text=No+Image'">
                            </a>
                            <div class="hp-card-body">
                                <p class="hp-card-brand">${p.brand || ''}</p>
                                <a href="/landers2/member/product_detail.php?id=${p.id}" class="hp-card-name">${p.name}</a>
                                <p class="hp-card-desc">${(p.description || '').substring(0,40)}</p>
                                <div class="hp-card-stars">
                                    <i class="fa-solid fa-star text-yellow-400"></i>
                                    <i class="fa-solid fa-star text-yellow-400"></i>
                                    <i class="fa-solid fa-star text-yellow-400"></i>
                                    <i class="fa-solid fa-star text-yellow-400"></i>
                                    <i class="fa-solid fa-star text-yellow-400"></i>
                                    <span class="text-gray-400 text-xs">(0)</span>
                                </div>
                                <p class="hp-card-price">${formatPrice(p.price)}</p>
                                <button onclick="window.addToCart(${p.id}, '${p.name.replace(/'/g, "\\'")}', ${p.price})" class="hp-atc-btn w-full mt-2 cursor-pointer border-none font-bold" style="background:#da291c; color:white; padding:8px; border-radius:4px; text-align:center;">
                                    <i class="fa-solid fa-cart-plus mr-1"></i> ADD TO CART
                                </button>
                            </div>
                        </div>
                    `;
                }).join('');

                const sectionHtml = `
                    <div class="hp-section">
                        <div class="hp-section-header">
                            <h2 class="hp-section-title">${cat}</h2>
                            <a href="/landers2/member/products.php?category=${encodeURIComponent(cat)}" class="hp-see-all">
                                See All <i class="fa-solid fa-circle-arrow-right"></i>
                            </a>
                        </div>
                        <div class="hp-product-row flex gap-4 overflow-x-auto pb-4">
                            ${cardsHtml}
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', sectionHtml);
            });
        } else {
            container.innerHTML = '<p class="text-center py-10">No products available.</p>';
        }
    } catch(err) {
        console.error("Firebase Home Error:", err);
        container.innerHTML = '<p class="text-red-500 text-center">Error loading products.</p>';
    }
}
loadHomeProducts();
</script>

<?php require_once 'includes/footer.php'; ?>
