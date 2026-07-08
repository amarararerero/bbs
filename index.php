<?php
require './assets/db.php';
require './assets/config.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boss Burger Solo | Street Food Heritage</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/fill/style.css" />
    <link rel="stylesheet" type="text/css" href="./assets/css/style.css" />
</head>

<body class="bg-neutral-950 text-neutral-100 selection:bg-red-600 selection:text-black">

    <nav class="fixed w-full z-50 bg-neutral-950/80 backdrop-blur-md border-b border-neutral-800/50">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <div class="text-xl font-black tracking-tighter uppercase text-red-600">
                Boss Burger<span class="text-white"> Solo</span>
            </div>
            <ul class="hidden md:flex space-x-8 text-[10px] font-black uppercase tracking-[0.2em] text-neutral-400">
                <li><a href="#home" class="hover:text-red-600 transition">Home</a></li>
                <li><a href="#about" class="hover:text-red-600 transition">About</a></li>
                <li><a href="#menu" class="hover:text-red-600 transition">Menu</a></li>
                <li><a href="#branches" class="hover:text-red-600 transition">Branches</a></li>
                <li><a href="#reviews" class="hover:text-red-600 transition">Reviews</a></li>
            </ul>

            <div class="wrap">
                <?php if (isset($_SESSION['employee_id'])): ?>
                    <div class="flex items-center gap-4">
                        <span class="text-[10px] text-stone-450 font-bold uppercase tracking-wider hidden lg:inline">
                            Hi, <?php echo htmlspecialchars($_SESSION['employee_name']); ?>
                            (<?php echo htmlspecialchars($_SESSION['employee_role']); ?>)
                        </span>
                        <?php if (in_array($_SESSION['employee_role'], ['Admin', 'Manager'])): ?>
                            <a href="<?php echo BASE_PATH; ?>/manager/dashboard.php"
                                class="bg-neutral-900 border border-neutral-800 hover:bg-neutral-800 text-neutral-200 px-4 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition">
                                Dashboard
                            </a>
                        <?php else: ?>
                            <a href="<?php echo BASE_PATH; ?>/staff/pos.php"
                                class="bg-neutral-900 border border-neutral-800 hover:bg-neutral-800 text-neutral-200 px-4 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition">
                                POS
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo BASE_PATH; ?>/logout.php"
                            class="bg-red-600 hover:bg-red-700 text-black px-4 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition">
                            Logout
                        </a>
                    </div>
                <?php elseif (isset($_SESSION['patron_phone'])): ?>
                    <div class="flex items-center gap-4">
                        <span class="text-[10px] text-stone-450 font-bold uppercase tracking-wider hidden lg:inline">
                            Hi, <?php echo htmlspecialchars($_SESSION['patron_name']); ?>
                        </span>
                        <a href="<?php echo BASE_PATH; ?>/customer/view_menu.php"
                            class="bg-neutral-900 border border-neutral-800 hover:bg-neutral-800 text-neutral-200 px-4 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition">
                            Go to Menu
                        </a>
                        <a href="<?php echo BASE_PATH; ?>/logout.php"
                            class="bg-red-600 hover:bg-red-700 text-black px-4 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition">
                            Logout
                        </a>
                    </div>
                <?php else: ?>
                    <a href="<?php echo BASE_PATH; ?>/login.php"
                        class="bg-red-600 hover:bg-white text-black px-5 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition">
                        Login / Order
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <section id="home" class="relative min-h-screen flex items-center justify-center pt-20">
        <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
            <div
                class="absolute top-24 z-50 bg-emerald-600 text-white px-6 py-3 rounded-full text-xs font-black uppercase tracking-widest shadow-xl shadow-emerald-600/20 animate-bounce">
                <i class="ph ph-check-circle text-lg align-middle mr-1"></i> Order Placed Successfully!
            </div>
        <?php endif; ?>

        <div class="absolute inset-0 z-0 overflow-hidden">
            <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1920&q=80"
                class="w-full h-full object-cover opacity-20 scale-105 " alt="Restaurant Ambiance">
            <div class="absolute inset-0 bg-gradient-to-t from-neutral-950 via-neutral-950/40 to-neutral-950"></div>
        </div>

        <div class="relative z-10 text-center px-6">
            <div class="inline-block border border-red-600/30 px-4 py-1 rounded-full mb-6">
                <span class="text-red-600 text-[10px] font-black uppercase tracking-[0.4em]">Eat Big • Eat Cheap</span>
            </div>
            <h1 class="text-6xl md:text-9xl font-black mb-8 tracking-tighter leading-[0.85] uppercase">
                STREET <br> <span class="text-red-600 italic">HERITAGE.</span>
            </h1>
            <p class="text-neutral-400 max-w-lg mx-auto mb-10 text-base md:text-lg leading-relaxed">
                Please take a seat and enjoy our fusion flavors. Your satisfaction is our top priority.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="<?php echo BASE_PATH; ?>/customer/view_menu.php"
                    class="bg-neutral-100 text-black px-8 py-4 text-sm font-black uppercase tracking-widest hover:bg-red-600 hover:text-white transition-all rounded-lg">
                    View Menu
                </a>
                <a href="#branches"
                    class="border border-neutral-700 px-8 py-4 text-sm font-black uppercase tracking-widest hover:bg-neutral-800 transition rounded-lg">
                    Find Us
                </a>
            </div>
        </div>
    </section>

    <section id="about" class="py-24 bg-neutral-900/20">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
                <div class="space-y-8">
                    <h2 class="text-xs font-black uppercase tracking-[0.5em] text-red-600">Where the Tracks Began</h2>
                    <h3 class="text-4xl md:text-6xl font-black uppercase leading-none">From A Simple To <span
                            class="text-red-600">Big Station</span></h3>
                    <p class="text-neutral-400 text-lg leading-relaxed">
                        Boss Burger Solo Empire started as a small canopy stall in Taman Sri Sentosa. Today, we are
                        expanding our vision to deliver premium, fresh, and innovative comfort food across multiple
                        branches.
                    </p>
                    <p class="text-neutral-500">
                        Our renowned "Magic Paste" spice blend has helped us excel in the street food market. We are
                        committed to high-efficiency service without compromising quality.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <img src="./assets/image/image1.jpg"
                        class="rounded-lg h-48 w-full object-cover grayscale hover:grayscale-0 transition duration-500">
                    <img src="./assets/image/image2.jpg"
                        class="rounded-lg h-48 w-full object-cover translate-y-8 grayscale hover:grayscale-0 transition duration-500">
                    <img src="./assets/image/image3.jpg"
                        class="rounded-lg h-48 w-full object-cover grayscale hover:grayscale-0 transition duration-500">
                    <img src="./assets/image/image4.jpg"
                        class="rounded-lg h-48 w-full object-cover translate-y-8 grayscale hover:grayscale-0 transition duration-500">
                </div>
            </div>
        </div>
    </section>

    <!-- Menu Section -->
    <section id="menu" class="relative py-16 overflow-hidden">
        <div
            class="absolute inset-0 bg-[linear-gradient(to_right,#292524_1px,transparent_1px),linear-gradient(to_bottom,#292524_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_60%_60%_at_50%_50%,#000_10%,transparent_100%)] pointer-events-none z-0 opacity-30">
        </div>

        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="mb-16">
                <h2 class="text-4xl md:text-6xl font-black uppercase tracking-tighter">Signatures <span
                        class="text-red-600">LineUp</span></h2>
                <p class="text-neutral-500 mt-4 uppercase text-xs tracking-widest">Western • Burgers • Mix Grills •
                    Drinks </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-12 gap-y-16">
                <?php
                $query = "SELECT mc.Category_Name, mi.Item_Name, mi.Item_Price, mi.Item_Description, mi.Item_Image FROM menucategory mc JOIN menuitem mi ON mi.Category_ID = mc.Category_ID WHERE mi.IS_Signature = 1 AND mc.Category_Name IN ('Gourmet Burger' , 'Western & Grill' , 'Roti John Padu') ORDER BY mc.Category_Name;";

                try {
                    $stmt = $conn->query($query);
                    $rows = $stmt->fetchAll();

                    $currentType = null;
                    $item_counts = [];

                    if (!empty($rows)) {
                        foreach ($rows as $row) {
                            if (!isset($item_counts[$row["Category_Name"]])) {
                                $item_counts[$row["Category_Name"]] = 0;
                            }
                            if ($item_counts[$row["Category_Name"]] >= 3) {
                                continue;
                            }

                            if ($currentType != $row['Category_Name']) {
                                if ($currentType !== null) {
                                    echo "</div>"; // Close previous category div
                                }
                                echo "<div class='space-y-8'>";
                                echo "<h3 class='text-xl font-black border-l-4 border-red-600 pl-4 uppercase tracking-widest'>" . htmlspecialchars($row['Category_Name']) . "</h3>";
                                $currentType = $row['Category_Name'];
                            }
                            $item_counts[$row["Category_Name"]]++;
                            ?>

                            <div class="group cursor-pointer flex gap-4 items-start border-b border-neutral-900 pb-6 mb-6 last:border-0 hover:bg-neutral-900/30 p-2 rounded-sm transition-all"
                                onclick="window.location.href='<?php echo BASE_PATH; ?>/customer/view_menu.php'">
                                <?php if ($row['Item_Image']): ?>
                                    <img src="assets/items/<?php echo htmlspecialchars($row['Item_Image']); ?>"
                                        onerror="this.src='https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=150&q=80'"
                                        class="w-20 h-20 object-cover rounded-lg shrink-0 grayscale group-hover:grayscale-0 transition duration-300">
                                <?php else: ?>
                                    <div
                                        class="w-20 h-20 bg-neutral-800 rounded-lg shrink-0 flex items-center justify-center grayscale group-hover:grayscale-0 transition duration-300">
                                        <i class="ph ph-hamburger text-3xl text-neutral-600"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-baseline mb-1 gap-2">
                                        <h4 class="text-lg font-bold group-hover:text-red-600 transition uppercase truncate">
                                            <?php echo htmlspecialchars($row['Item_Name']); ?>
                                        </h4>
                                        <span class="text-red-600 font-bold shrink-0">RM
                                            <?php echo number_format($row['Item_Price'], 2); ?></span>
                                    </div>
                                    <p class="text-neutral-500 text-xs leading-relaxed italic line-clamp-2">
                                        <?php echo htmlspecialchars($row['Item_Description']); ?>
                                    </p>
                                </div>
                            </div>

                            <?php
                        }
                        echo "</div>"; // Close last category div
                    } else {
                        echo "<p class='text-neutral-500 italic col-span-full'>No signature items available at the moment. Check back later!</p>";
                    }
                } catch (PDOException $e) {
                    echo "<p class='text-neutral-500 italic col-span-full'>Error loading menu signature items.</p>";
                }
                ?>
            </div>

            <div class="flex py-6 justify-center mt-8">
                <a href="<?php echo BASE_PATH; ?>/customer/view_menu.php"
                    class="bg-neutral-100 text-black px-8 py-4 text-sm font-black uppercase tracking-widest hover:bg-rose-500 hover:text-white transition-all rounded-lg flex justify-center items-center gap-2">
                    View All Menu <i class="text-xl ph-fill ph-arrow-circle-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Branches Section -->
    <section id="branches" class="relative py-24 bg-neutral-900/40 border-t border-neutral-900 overflow-hidden">
        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <h2 class="text-4xl md:text-6xl font-black uppercase tracking-tighter mb-16">Find <span
                    class="text-red-600">Us</span></h2>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-6 bg-neutral-950 p-8 border border-neutral-800 rounded-lg">
                        <h4 class="text-[10px] font-black uppercase tracking-[0.3em] text-red-600">Main Branch</h4>
                        <address class="not-italic text-neutral-100 text-sm leading-loose">
                            OUG Park Land <br>
                            Puchong <br>
                            Selangor
                        </address>
                        <div class="pt-4 border-t border-neutral-800">
                            <p class="text-neutral-500 text-xs">T: +6010-554 7701</p>
                        </div>
                    </div>

                    <div class="space-y-6 bg-neutral-950 p-8 border border-neutral-800 rounded-lg">
                        <h4 class="text-[10px] font-black uppercase tracking-[0.3em] text-red-600">Opening Hours</h4>
                        <ul class="text-neutral-100 text-sm space-y-4 uppercase font-bold">
                            <li class="flex justify-between border-b border-neutral-800 pb-2">
                                <span>Tue - Sun</span>
                                <span class="text-red-600">12PM - 12AM</span>
                            </li>
                            <li class="flex justify-between text-neutral-500">
                                <span>Monday</span>
                                <span class="bg-red-600/10 text-red-600 px-2 rounded">OFF DAY</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div
                    class="w-full h-80 bg-neutral-800 rounded-lg overflow-hidden relative border border-neutral-700 flex items-center justify-center">
                    <div class="text-center">
                        <i class="ph ph-map-pin text-4xl text-red-600 mb-2"></i>
                        <p class="text-[10px] uppercase tracking-widest text-neutral-500 font-bold">OUG Park Land,
                            Puchong</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Reviews Section -->
    <section id="reviews" class="relative py-24 bg-neutral-950 overflow-hidden">
        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
                <div class="lg:col-span-1">
                    <h2 class="text-4xl font-black uppercase mb-6">Real Talk <br>From Our <span
                            class="text-red-600">Favorite Customers.</span></h2>
                    <p class="text-neutral-400">See what the community is saying about the Boss Burger Solo experience.
                    </p>
                </div>
                <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div
                        class="bg-neutral-900/40 p-8 border border-neutral-800 rounded-sm italic text-neutral-300 relative">
                        "The meat is cooked well done, coy! The magic paste truly lives up to its name."
                        <p class="mt-4 not-italic font-black uppercase text-xs text-red-600">- Gordon Samsul</p>
                    </div>
                    <div
                        class="bg-neutral-900/40 p-8 border border-neutral-800 rounded-sm italic text-neutral-300 relative">
                        "Gelak la, sedak sokmo menu2 nya tuh. The Roti John here is to die for."
                        <p class="mt-4 not-italic font-black uppercase text-xs text-red-600">- Amirul Aming</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="relative bg-neutral-950 pt-16 pb-8 border-t border-neutral-900">
        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="flex flex-col md:flex-row justify-between items-start gap-12 mb-16">

                <div class="max-w-sm">
                    <div class="flex items-center gap-2 mb-4">
                        <i class="ph ph-cooking-pot text-red-600 text-3xl"></i>
                        <div class="text-2xl font-black uppercase tracking-tighter italic text-red-600">
                            Boss Burger<span class="text-white"> Solo</span>
                        </div>
                    </div>
                    <p class="text-neutral-400 text-sm leading-relaxed font-medium">
                        Eat Big, Eat Cheap. <span class="text-neutral-600 italic">Serving heritage-style western
                            fusion.</span>
                    </p>
                </div>

                <div class="w-full md:w-72 flex flex-col gap-5">
                    <h4 class="text-[10px] font-black uppercase tracking-[0.4em] text-red-600/80">Tap Into The Station
                    </h4>
                    <div class="grid grid-cols-1 gap-2">
                        <a href="#"
                            class="group px-4 h-12 rounded-xl bg-neutral-900/40 backdrop-blur-md flex items-center gap-3 border border-neutral-800 hover:border-pink-500/50 hover:bg-neutral-900 transition-all duration-300">
                            <i
                                class="ph ph-instagram-logo text-xl text-neutral-500 group-hover:text-pink-500 transition-colors"></i>
                            <span class="text-xs font-black uppercase tracking-widest text-neutral-300">Instagram</span>
                        </a>

                        <a href="https://www.tiktok.com/@bossburgersolo"
                            class="group px-4 h-12 rounded-xl bg-neutral-900/40 backdrop-blur-md flex items-center gap-3 border border-neutral-800 hover:border-rose-500/50 hover:bg-neutral-900 transition-all duration-300">
                            <i
                                class="ph ph-tiktok-logo text-xl text-neutral-500 group-hover:text-rose-500 transition-colors"></i>
                            <span class="text-xs font-black uppercase tracking-widest text-neutral-300">TikTok</span>
                        </a>

                        <a href="https://www.facebook.com/BossBurgerSoloChef/?locale=ms_MY"
                            class="group px-4 h-12 rounded-xl bg-neutral-900/40 backdrop-blur-md flex items-center gap-3 border border-neutral-800 hover:border-blue-500/50 hover:bg-neutral-900 transition-all duration-300">
                            <i
                                class="ph ph-facebook-logo text-xl text-neutral-500 group-hover:text-blue-500 transition-colors"></i>
                            <span class="text-xs font-black uppercase tracking-widest text-neutral-300">Facebook</span>
                        </a>
                    </div>
                </div>
            </div>

            <div
                class="pt-8 border-t border-neutral-900/50 flex flex-col md:flex-row justify-between items-center gap-4">
                <div class="text-[9px] font-black uppercase tracking-[0.5em] text-neutral-600">
                    &copy; 2026 Boss Burger Solo — All Rights Reserved.
                </div>
            </div>
        </div>
    </footer>

</body>

</html>