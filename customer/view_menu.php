<?php
require '../assets/db.php';
require '../assets/config.php';

// Force Login
check_login();
$offset_class = '';

// Fetch categories and items
try {
    $categories = $conn->query("SELECT Category_Name FROM menucategory ORDER BY Category_Name")->fetchAll(PDO::FETCH_COLUMN);

    $menu_query = "SELECT mc.Category_Name, mi.Item_ID, mi.Item_Name, mi.Item_Price, mi.Item_Description, mi.Item_Image, mi.IS_Signature FROM menucategory mc JOIN menuitem mi ON mi.Category_ID = mc.Category_ID WHERE mi.Is_Active = 1 ORDER BY mc.Category_Name, mi.Item_Name";
    $menu_result = $conn->query($menu_query)->fetchAll();

    $menu_items_by_cat = [];
    foreach ($menu_result as $row) {
        $menu_items_by_cat[$row['Category_Name']][] = $row;
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu | Boss Burger Solo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/fill/style.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/style.css" />

</head>

<body class="bg-stone-950 text-stone-200 selection:bg-red-600 selection:text-black overflow-x-hidden">

    <div
        class="fixed inset-0 bg-[linear-gradient(to_right,#292524_1px,transparent_1px),linear-gradient(to_bottom,#292524_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_80%_80%_at_50%_50%,#000_10%,transparent_100%)] pointer-events-none z-0 opacity-30">
    </div>

    <nav class="fixed w-full z-40 bg-stone-950/90 backdrop-blur-xl border-b border-stone-800/50">
        <div class="max-w-[80%] mx-auto px-6 py-5 flex justify-between items-center">
            <div class="text-xl md:text-2xl font-black uppercase text-red-600 tracking-tighter" style="cursor: pointer;"
                onclick="window.location.href='../index.php'">
                Boss Burger<span> Solo</span>
            </div>
            <div class="flex gap-2">
                <?php if (isset($_SESSION['employee_id'])): ?>
                    <a href="<?php echo BASE_PATH; ?>/staff/pos.php"
                        class="text-[10px] md:text-xs font-black uppercase tracking-widest text-emerald-450 hover:text-emerald-300 transition flex items-center gap-2 bg-stone-900 px-4 py-2 rounded-lg border border-emerald-950">
                        <i class="ph-bold ph-shield-check text-lg"></i> <span class="hidden sm:inline">Staff POS</span>
                    </a>
                <?php endif; ?>
                <a href="<?php echo BASE_PATH; ?>/index.php"
                    class="text-[10px] md:text-xs font-black uppercase tracking-widest text-stone-400 hover:text-white transition flex items-center gap-2 bg-stone-900 px-4 py-2 rounded-lg">
                    <i class="ph ph-house-line text-lg"></i> <span class="hidden sm:inline">Home</span>
                </a>
                <a href="<?php echo BASE_PATH; ?>/customer/track_status.php"
                    class="text-[10px] md:text-xs font-black uppercase tracking-widest text-stone-400 hover:text-white transition flex items-center gap-2 bg-stone-900 px-4 py-2 rounded-lg">
                    <i class="ph ph-magnifying-glass text-lg"></i> <span class="hidden sm:inline">Track Order</span>
                </a>
                <button id="open-cart" type="button"
                    class="text-[10px] md:text-xs font-black uppercase tracking-widest hover:text-stone-200 text-white transition flex items-center gap-2 bg-red-600 hover:bg-red-800 px-4 py-2 rounded-lg">
                    <i class="ph ph-shopping-cart text-lg"></i> <span class="hidden sm:inline">My Cart (<span
                            id="cart-count-bubble"><?php echo isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?></span>)</span>
                </button>
            </div>
        </div>
    </nav>



    <header
        class="relative z-10 pt-32 pb-12 px-6 bg-gradient-to-b from-stone-900/40 to-stone-950 <?php echo $offset_class; ?>">
        <div class="max-w-3xl mx-auto text-center space-y-4">
            <h1 class="text-4xl md:text-6xl font-black uppercase tracking-tighter leading-none">
                THE <span class="text-red-600 italic">STATION.</span>
            </h1>
            <p class="text-stone-500 uppercase text-[10px] md:text-xs tracking-[0.4em] font-bold">Explore Our Full
                Lineup</p>

            <div class="max-w-md mx-auto mt-8 relative">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="ph ph-magnifying-glass text-stone-500 text-lg"></i>
                </div>
                <input type="text" id="menu-search" placeholder="Search for a burger, snack, or drink..."
                    class="w-full bg-stone-900 border border-stone-800 rounded-2xl py-3 pl-12 pr-4 text-sm text-white placeholder-stone-500 focus:outline-none focus:border-red-600 focus:ring-1 focus:ring-red-600 transition-all shadow-inner">
            </div>

            <!-- Price Range Filter -->
            <div class="max-w-md mx-auto mt-4 flex gap-3 items-center justify-between">
                <div class="flex-1 relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <span
                            class="text-stone-500 text-[10px] font-black uppercase tracking-wider font-mono">Min</span>
                    </div>
                    <input type="number" id="price-min" placeholder="0.00" min="0" step="0.01"
                        class="w-full bg-stone-900 border border-stone-800 rounded-2xl py-2.5 pl-14 pr-4 text-xs text-white placeholder-stone-600 focus:outline-none focus:border-red-600 focus:ring-1 focus:ring-red-600 transition-all font-mono">
                </div>
                <div class="text-stone-700 text-xs font-black uppercase select-none">—</div>
                <div class="flex-1 relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <span
                            class="text-stone-500 text-[10px] font-black uppercase tracking-wider font-mono">Max</span>
                    </div>
                    <input type="number" id="price-max" placeholder="100.00" min="0" step="0.01"
                        class="w-full bg-stone-900 border border-stone-800 rounded-2xl py-2.5 pl-14 pr-4 text-xs text-white placeholder-stone-600 focus:outline-none focus:border-red-600 focus:ring-1 focus:ring-red-600 transition-all font-mono">
                </div>
            </div>
        </div>
    </header>

    <div
        class="sticky top-[73px] md:top-[77px] z-30 bg-stone-950/95 backdrop-blur-md border-b border-stone-900 py-4 <?php echo $offset_class; ?>">
        <div
            class="max-w-3xl mx-auto px-6 flex justify-start md:flex-wrap md:justify-center gap-3 overflow-x-auto md:overflow-x-visible no-scrollbar pb-2">
            <button data-tab="all"
                class="tab-btn active-tab bg-red-600 text-black px-6 py-2.5 rounded-full text-[10px] md:text-xs font-black uppercase tracking-widest transition-all shrink-0">All</button>
            <?php foreach ($categories as $cat):
                $clean_cat = strtolower(str_replace(' ', '-', $cat));
                ?>
                <button data-tab="<?php echo $clean_cat; ?>"
                    class="tab-btn inactive-tab bg-stone-900 border border-stone-800 text-stone-400 hover:text-white px-6 py-2.5 rounded-full text-[10px] md:text-xs font-black uppercase tracking-widest transition-all shrink-0">
                    <?php echo htmlspecialchars($cat); ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <main class="relative z-10 max-w-3xl mx-auto px-6 py-12 min-h-[50vh] <?php echo $offset_class; ?>">
        <div id="menu-container" class="space-y-10">

            <?php foreach ($menu_items_by_cat as $cat_name => $items):
                $clean_cat = strtolower(str_replace(' ', '-', $cat_name));
                ?>
                <div class="category-group" data-category="<?php echo $clean_cat; ?>">
                    <div class="flex items-center gap-4 mb-4">
                        <h3 class="text-lg font-black uppercase tracking-[0.4em] text-stone-600">
                            <?php echo htmlspecialchars($cat_name); ?>
                        </h3>
                        <div class="h-px bg-stone-800/50 flex-1"></div>
                    </div>
                    <div class="space-y-2">

                        <?php foreach ($items as $item): ?>
                            <div class="menu-item group cursor-pointer flex gap-4 p-4 rounded-2xl hover:bg-stone-900/60 transition duration-300 border border-transparent hover:border-stone-800"
                                data-id="<?php echo htmlspecialchars($item['Item_ID']); ?>"
                                data-img="<?php echo htmlspecialchars($item['Item_Image'] ? $item['Item_Image'] : ''); ?>"
                                data-name="<?php echo htmlspecialchars($item['Item_Name']); ?>"
                                data-price="RM <?php echo number_format($item['Item_Price'], 2); ?>"
                                data-raw-price="<?php echo htmlspecialchars($item['Item_Price']); ?>"
                                data-desc="<?php echo htmlspecialchars($item['Item_Description']); ?>"
                                data-signature="<?php echo htmlspecialchars($item['IS_Signature']); ?>">

                                <?php if ($item['Item_Image']): ?>
                                    <img src="../assets/items/<?php echo htmlspecialchars($item['Item_Image']); ?>"
                                        onerror="this.src='https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=150&q=80'"
                                        class="w-20 h-20 md:w-24 md:h-24 object-cover rounded-xl shrink-0 border border-stone-800">
                                <?php else: ?>
                                    <div
                                        class="w-20 h-20 md:w-24 md:h-24 bg-stone-900 rounded-xl shrink-0 border border-stone-800 flex items-center justify-center">
                                        <i class="ph ph-hamburger text-3xl text-stone-600"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="flex-1 min-w-0 flex flex-col justify-center">
                                    <div class="flex justify-between items-start gap-4 mb-1">
                                        <h4
                                            class="font-black uppercase text-sm md:text-lg text-stone-200 group-hover:text-red-600 transition truncate flex items-center gap-1.5">
                                            <span class="truncate"><?php echo htmlspecialchars($item['Item_Name']); ?></span>
                                            <?php if (isset($item['IS_Signature']) && $item['IS_Signature'] == 1): ?>
                                                <span class="inline-flex items-center text-[9px] font-black uppercase tracking-wider text-amber-500 bg-amber-950/30 px-1.5 py-0.5 rounded border border-amber-900/30 gap-1 select-none shrink-0" title="Signature Dish">
                                                    <i class="ph-fill ph-star"></i> Signature
                                                </span>
                                            <?php endif; ?>
                                        </h4>
                                        <span class="text-red-600 font-bold shrink-0">RM
                                            <?php echo number_format($item['Item_Price'], 2); ?></span>
                                    </div>
                                    <p class="text-stone-500 text-xs md:text-sm line-clamp-2 leading-relaxed">
                                        <?php echo htmlspecialchars($item['Item_Description']); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($menu_items_by_cat)): ?>
                <div class="text-center text-stone-500 py-12">
                    No items available on the menu currently.
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Item Modal -->
    <div id="menu-modal"
        class="fixed inset-0 z-[100] hidden opacity-0 transition-opacity duration-300 items-center justify-center bg-stone-950/80 backdrop-blur-sm p-4">
        <div class="bg-stone-900 border border-stone-800 rounded-[2rem] max-w-lg w-full overflow-hidden relative shadow-2xl transform scale-95 transition-transform duration-300"
            id="modal-content">
            <button id="close-modal"
                class="absolute top-4 right-4 bg-stone-950/50 backdrop-blur border border-stone-800 p-2.5 rounded-full text-white hover:bg-red-600 hover:text-black transition z-10">
                <i class="ph ph-x text-lg"></i>
            </button>
            <div id="modal-img-container" class="w-full h-64 bg-stone-800 flex items-center justify-center">
                <img id="modal-img" src="" class="w-full h-full object-cover hidden">
                <i id="modal-icon" class="ph ph-hamburger text-6xl text-stone-600"></i>
            </div>
            <div class="p-8 space-y-6">
                <div class="flex justify-between items-start gap-4 border-b border-stone-800 pb-4">
                    <h3 id="modal-name" class="text-2xl font-black uppercase tracking-tight text-white"></h3>
                    <span id="modal-price" class="text-xl font-black text-red-600"></span>
                </div>
                <p id="modal-desc" class="text-stone-400 text-sm leading-relaxed"></p>

                <div class="flex flex-col sm:flex-row gap-4 items-center pt-4 border-t border-stone-800">
                    <div
                        class="flex items-center gap-4 bg-stone-950 border border-stone-800 rounded-2xl px-4 py-3 shrink-0">
                        <button type="button" id="modal-qty-minus"
                            class="text-stone-500 hover:text-red-600 text-sm font-black"><i
                                class="ph-bold ph-minus"></i></button>
                        <input type="number" id="modal-qty" value="1" min="1"
                            class="bg-transparent text-white font-black text-center w-8 focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        <button type="button" id="modal-qty-plus"
                            class="text-stone-500 hover:text-red-600 text-sm font-black"><i
                                class="ph-bold ph-plus"></i></button>
                    </div>
                    <div class="flex-1 w-full">
                        <input type="text" id="modal-remark" placeholder="Add remarks (e.g. no onions, extra sauce)..."
                            class="w-full bg-stone-950 border border-stone-800 rounded-2xl px-4 py-3.5 text-xs text-white focus:outline-none focus:border-red-600 transition font-medium">
                    </div>
                </div>

                <div class="pt-2">
                    <input type="hidden" name="item_id" id="modal-item-id" value="">
                    <button type="button" onclick="addToCartFromModal()"
                        class="w-full bg-red-600 hover:bg-red-700 text-black font-black uppercase tracking-widest text-xs py-4 rounded-xl transition">Add
                        to Order</button>
                </div>
            </div>
        </div>
    </div>

    <footer
        class="relative z-10 bg-stone-950 py-12 text-center border-t border-stone-900 mt-auto <?php echo $offset_class; ?>">
        <p class="text-[10px] font-black uppercase tracking-[0.6em] text-stone-600">&copy; 2026 Boss Burger Solo Group
        </p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Filter elements
            const searchInput = document.getElementById('menu-search');
            const priceMinInput = document.getElementById('price-min');
            const priceMaxInput = document.getElementById('price-max');
            const categoryGroups = document.querySelectorAll('.category-group');
            const tabBtns = document.querySelectorAll('.tab-btn');

            function applyFilters() {
                const term = searchInput.value.toLowerCase().trim();
                const minPrice = parseFloat(priceMinInput.value) || 0;
                const maxPrice = parseFloat(priceMaxInput.value) || Infinity;

                // Find currently active category tab
                const activeTab = document.querySelector('.tab-btn.active-tab');
                const activeCategory = activeTab ? activeTab.getAttribute('data-tab') : 'all';

                categoryGroups.forEach(group => {
                    const groupCategory = group.getAttribute('data-category');

                    // If activeCategory is not 'all', and this group doesn't match, hide it entirely
                    if (activeCategory !== 'all' && groupCategory !== activeCategory) {
                        group.style.display = 'none';
                        return;
                    }

                    let hasVisibleItems = false;
                    const items = group.querySelectorAll('.menu-item');

                    items.forEach(item => {
                        const name = item.getAttribute('data-name').toLowerCase();
                        const desc = item.getAttribute('data-desc').toLowerCase();
                        const rawPrice = parseFloat(item.getAttribute('data-raw-price')) || 0;

                        const matchesSearch = term === '' || name.includes(term) || desc.includes(term);
                        const matchesPrice = rawPrice >= minPrice && rawPrice <= maxPrice;

                        if (matchesSearch && matchesPrice) {
                            item.style.display = 'flex';
                            hasVisibleItems = true;
                        } else {
                            item.style.display = 'none';
                        }
                    });

                    // Show category block if it contains matching items, hide otherwise
                    if (hasVisibleItems) {
                        group.style.display = 'block';
                    } else {
                        group.style.display = 'none';
                    }
                });
            }

            // Input event listeners
            searchInput.addEventListener('input', () => {
                const term = searchInput.value.trim();

                // If searching, switch to 'all' tab visually to search across all categories
                if (term.length > 0) {
                    const allTabBtn = document.querySelector('[data-tab="all"]');
                    if (allTabBtn && !allTabBtn.classList.contains('active-tab')) {
                        tabBtns.forEach(b => {
                            b.classList.remove('bg-red-600', 'text-black', 'active-tab');
                            b.classList.add('bg-stone-900', 'text-stone-400', 'border', 'border-stone-800', 'inactive-tab');
                        });
                        allTabBtn.classList.add('bg-red-600', 'text-black', 'active-tab');
                        allTabBtn.classList.remove('bg-stone-900', 'text-stone-400', 'border', 'border-stone-800', 'inactive-tab');
                    }
                }
                applyFilters();
            });

            priceMinInput.addEventListener('input', applyFilters);
            priceMaxInput.addEventListener('input', applyFilters);

            // Tab logic
            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    // Update tab selection visually
                    tabBtns.forEach(b => {
                        b.classList.remove('bg-red-600', 'text-black', 'active-tab');
                        b.classList.add('bg-stone-900', 'text-stone-400', 'border', 'border-stone-800', 'inactive-tab');
                    });
                    btn.classList.add('bg-red-600', 'text-black', 'active-tab');
                    btn.classList.remove('bg-stone-900', 'text-stone-400', 'border', 'border-stone-800', 'inactive-tab');

                    // Reset search input when tab is clicked
                    searchInput.value = '';

                    applyFilters();
                });
            });

            // Modal Logic
            const modal = document.getElementById('menu-modal');
            const modalContent = document.getElementById('modal-content');
            document.querySelectorAll('.menu-item').forEach(item => {
                item.addEventListener('click', () => {
                    const imgSrc = item.dataset.img;
                    if (imgSrc && imgSrc !== '') {
                        document.getElementById('modal-img').src = '../assets/items/' + imgSrc;
                        document.getElementById('modal-img').classList.remove('hidden');
                        document.getElementById('modal-icon').classList.add('hidden');
                    } else {
                        document.getElementById('modal-img').classList.add('hidden');
                        document.getElementById('modal-icon').classList.remove('hidden');
                    }

                    const isSignature = item.dataset.signature === '1';
                    const modalName = document.getElementById('modal-name');
                    if (isSignature) {
                        modalName.innerHTML = item.dataset.name + ' <span class="inline-flex items-center text-[10px] font-black uppercase tracking-wider text-amber-500 bg-amber-950/30 px-1.5 py-0.5 rounded border border-amber-900/30 gap-1 select-none ml-2 align-middle" title="Signature Dish"><i class="ph-fill ph-star"></i> Signature</span>';
                    } else {
                        modalName.textContent = item.dataset.name;
                    }
                    document.getElementById('modal-price').textContent = item.dataset.price;
                    document.getElementById('modal-desc').textContent = item.dataset.desc;
                    document.getElementById('modal-item-id').value = item.dataset.id;

                    // Reset modal inputs to defaults
                    document.getElementById('modal-qty').value = 1;
                    document.getElementById('modal-remark').value = '';

                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    setTimeout(() => { modal.classList.remove('opacity-0'); modalContent.classList.remove('scale-95'); }, 10);
                });
            });

            const closeModal = () => {
                modal.classList.add('opacity-0');
                modalContent.classList.add('scale-95');
                setTimeout(() => modal.classList.add('hidden'), 300);
            };
            document.getElementById('close-modal').addEventListener('click', closeModal);

            // Modal Quantity Selector Logic
            const modalQty = document.getElementById('modal-qty');
            const btnQtyMinus = document.getElementById('modal-qty-minus');
            const btnQtyPlus = document.getElementById('modal-qty-plus');

            if (btnQtyMinus && btnQtyPlus && modalQty) {
                btnQtyMinus.addEventListener('click', () => {
                    let val = parseInt(modalQty.value);
                    if (val > 1) {
                        modalQty.value = val - 1;
                    }
                });

                btnQtyPlus.addEventListener('click', () => {
                    let val = parseInt(modalQty.value);
                    modalQty.value = val + 1;
                });
            }

            // AJAX Cart Adder function
            window.addToCartFromModal = function () {
                const id = document.getElementById('modal-item-id').value;
                const qty = document.getElementById('modal-qty').value;
                const remark = document.getElementById('modal-remark').value;
                updateCart('add', id, qty, remark);
                closeModal();
                toggleCart(true);
            };

            // Cart Sidebar Panel references
            const cartSidebar = document.getElementById('cart-sidebar');
            const cartPanel = document.getElementById('cart-panel');
            const cartOverlay = document.getElementById('cart-overlay');

            const toggleCart = (isOpen) => {
                if (isOpen) {
                    updateCart('get', '');
                    cartSidebar.classList.remove('invisible');
                    setTimeout(() => {
                        cartOverlay.classList.replace('opacity-0', 'opacity-100');
                        cartPanel.classList.replace('translate-x-full', 'translate-x-0');
                    }, 10);
                } else {
                    cartOverlay.classList.replace('opacity-100', 'opacity-0');
                    cartPanel.classList.replace('translate-x-0', 'translate-x-full');
                    setTimeout(() => cartSidebar.classList.add('invisible'), 300);
                }
            };

            const openCartBtn = document.getElementById('open-cart');
            if (openCartBtn) {
                openCartBtn.addEventListener('click', () => toggleCart(true));
            }

            const closeCartBtn = document.getElementById('close-cart');
            if (closeCartBtn) {
                closeCartBtn.addEventListener('click', () => toggleCart(false));
            }

            if (cartOverlay) {
                cartOverlay.addEventListener('click', () => toggleCart(false));
            }

            // Dine-in / Takeaway Toggle in Sidebar
            const btnDineIn = document.getElementById('btn-dinein');
            const btnTakeaway = document.getElementById('btn-takeaway');
            const tableContainer = document.getElementById('table-input-container');
            const tableInput = document.getElementById('table-number');
            const orderTypeInput = document.getElementById('order_type');

            if (btnDineIn && btnTakeaway) {
                function switchOrderType(type) {
                    if (type === 'dinein') {
                        btnDineIn.classList.add('bg-red-600', 'text-black', 'shadow-md');
                        btnDineIn.classList.remove('text-stone-500');
                        btnTakeaway.classList.remove('bg-red-600', 'text-black', 'shadow-md');
                        btnTakeaway.classList.add('text-stone-500');
                        tableContainer.classList.remove('slide-up');
                        tableContainer.classList.add('slide-down');
                        tableInput.setAttribute('required', 'true');
                        orderTypeInput.value = 'Dine-In';
                    } else {
                        btnTakeaway.classList.add('bg-red-600', 'text-black', 'shadow-md');
                        btnTakeaway.classList.remove('text-stone-500');
                        btnDineIn.classList.remove('bg-red-600', 'text-black', 'shadow-md');
                        btnDineIn.classList.add('text-stone-500');
                        tableContainer.classList.remove('slide-down');
                        tableContainer.classList.add('slide-up');
                        tableInput.removeAttribute('required');
                        tableInput.value = '';
                        orderTypeInput.value = 'Takeaway';
                    }
                }

                btnDineIn.addEventListener('click', () => switchOrderType('dinein'));
                btnTakeaway.addEventListener('click', () => switchOrderType('takeaway'));
            }

            // Global update cart function
            window.updateCart = function (action, id, qty = 1, remark = '') {
                const formData = new FormData();
                formData.append('action', action);
                formData.append('id', id);
                formData.append('qty', qty);
                formData.append('remark', remark);

                fetch('ajax_cart.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            document.getElementById('cart-items-wrapper').innerHTML = data.html;
                            document.getElementById('cart-grand-total').textContent = data.total;

                            document.querySelectorAll('#cart-count-bubble').forEach(bubble => {
                                bubble.textContent = data.count;
                            });

                            const checkoutBtn = document.getElementById('checkout-btn');
                            if (checkoutBtn) {
                                if (data.empty) {
                                    checkoutBtn.className = 'w-full bg-stone-800 text-stone-600 font-black uppercase tracking-widest py-4 rounded-xl transition cursor-not-allowed';
                                    checkoutBtn.disabled = true;
                                } else {
                                    checkoutBtn.className = 'w-full bg-red-600 hover:bg-red-700 text-black font-black uppercase tracking-widest py-4 rounded-xl transition';
                                    checkoutBtn.disabled = false;
                                }
                            }
                        }
                    });
            };

            window.updateRemark = function (id, remark) {
                const formData = new FormData();
                formData.append('action', 'update_remark');
                formData.append('id', id);
                formData.append('remark', remark);

                fetch('ajax_cart.php', {
                    method: 'POST',
                    body: formData
                });
            };

            // Auto-open cart if requested in URL
            if (window.location.search.includes('cart=open')) {
                toggleCart(true);
            }
        });
    </script>

    <!-- Cart Sidebar Drawer -->
    <div id="cart-sidebar" class="fixed inset-0 z-50 invisible transition-all duration-300">
        <!-- Overlay backdrop -->
        <div id="cart-overlay"
            class="absolute inset-0 bg-stone-950/60 backdrop-blur-sm opacity-0 transition-opacity duration-300"></div>

        <!-- Cart Panel -->
        <div id="cart-panel"
            class="absolute right-0 top-0 bottom-0 w-full max-w-md bg-stone-900/95 border-l border-stone-850 shadow-2xl translate-x-full transition-transform duration-300 flex flex-col z-10">
            <!-- Cart Header -->
            <div class="p-6 border-b border-stone-800 flex justify-between items-center bg-stone-950/40">
                <div class="flex items-center gap-2">
                    <i class="ph ph-shopping-cart text-2xl text-red-600"></i>
                    <h2 class="text-lg font-black uppercase tracking-tight text-white">Your Tray</h2>
                </div>
                <button id="close-cart" class="p-2 text-stone-400 hover:text-white transition">
                    <i class="ph ph-x text-xl"></i>
                </button>
            </div>

            <!-- Cart Items List (Scrollable) -->
            <div id="cart-items-wrapper" class="flex-1 overflow-y-auto p-6 space-y-4 no-scrollbar">
                <!-- Will be loaded dynamically via AJAX -->
            </div>

            <!-- Cart Footer / Checkout Form -->
            <div class="p-6 border-t border-stone-800 bg-stone-950/40 space-y-4">
                <div class="flex bg-stone-950 p-1 rounded-2xl border border-stone-800">
                    <button id="btn-dinein" type="button"
                        class="order-type-btn active flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest bg-red-600 text-black shadow-md transition-all">
                        Dine-In
                    </button>
                    <button id="btn-takeaway" type="button"
                        class="order-type-btn flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest text-stone-500 hover:text-white transition-all">
                        Takeaway
                    </button>
                </div>

                <form method="POST" action="confirm_order.php" id="checkout-form">
                    <input type="hidden" name="order_type" id="order_type" value="Dine-In">

                    <div id="table-input-container" class="slide-down">
                        <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Table
                            Number</label>
                        <div class="relative mt-2">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="ph-fill ph-chair text-stone-600 text-lg"></i>
                            </div>
                            <input type="number" name="table_number" id="table-number" placeholder="e.g. 12"
                                class="w-full bg-stone-950 border border-stone-800 rounded-xl pl-12 pr-4 py-4 text-sm focus:border-red-600 outline-none font-black text-white placeholder-stone-700 transition"
                                required>
                        </div>
                    </div>

                    <div class="flex justify-between items-end pt-4 pb-2">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-stone-500">Total
                                Amount</span>
                            <p class="text-[9px] text-stone-600 font-bold uppercase mt-0.5">Includes SST (6%)</p>
                        </div>
                        <span id="cart-grand-total" class="text-3xl font-black text-white leading-none">RM 0.00</span>
                    </div>

                    <button type="submit" id="checkout-btn"
                        class="w-full text-center bg-red-600 hover:bg-white text-black py-4 rounded-xl font-black uppercase text-xs tracking-[0.2em] transition-all active:scale-95 shadow-xl shadow-red-600/20 mt-4">
                        Confirm Order
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>