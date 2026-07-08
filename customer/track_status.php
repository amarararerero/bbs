<?php
require '../assets/db.php';
require '../assets/config.php';

// Force Login
check_login();

$order_id = isset($_GET['order_id']) ? sanitize($_GET['order_id']) : '';
$offset_class = '';

// Auto-detection of customer's recent order
if (!$order_id && isset($_SESSION['patron_phone'])) {
    $patron_phone = $_SESSION['patron_phone'];
    
    try {
        // Find most recent pending/preparing order
        $recent_stmt = $conn->prepare("
            SELECT o.Order_ID 
            FROM orders o 
            LEFT JOIN sales s ON o.Order_ID = s.Order_ID
            WHERE o.Customer_Phone = ? AND s.Order_ID IS NULL
            ORDER BY o.Order_Datetime DESC 
            LIMIT 1
        ");
        $recent_stmt->execute([$patron_phone]);
        $recent_order = $recent_stmt->fetch();
        
        if ($recent_order) {
            $order_id = $recent_order['Order_ID'];
        } else {
            // Fallback to most recent completed order
            $fallback_stmt = $conn->prepare("
                SELECT Order_ID 
                FROM orders 
                WHERE Customer_Phone = ? 
                ORDER BY Order_Datetime DESC 
                LIMIT 1
            ");
            $fallback_stmt->execute([$patron_phone]);
            $fallback_order = $fallback_stmt->fetch();
            if ($fallback_order) {
                $order_id = $fallback_order['Order_ID'];
            }
        }
    } catch (PDOException $e) {
        // Silently fail
    }
}

$is_cancelled = false;
$is_ready = false;
$items = [];
$total_amount = 0;

if ($order_id) {
    try {
        $status_stmt = $conn->prepare("
            SELECT o.Order_ID, o.Order_Status, SUM(od.Subtotal) as Total 
            FROM orders o 
            JOIN orderdetail od ON o.Order_ID = od.Order_ID
            WHERE o.Order_ID = ?
            GROUP BY o.Order_ID, o.Order_Status
        ");
        $status_stmt->execute([$order_id]);
        $order_data = $status_stmt->fetch();

        if (!$order_data) {
            $is_cancelled = true;
        } else {
            $is_cancelled = false;
            $status_val = $order_data['Order_Status'];
            $is_ready = ($status_val == 'Ready');
            $total_amount = $order_data['Total'];

            // Estimated wait: 10 mins base + 10 mins per 3 preparing orders
            $prep_count = $conn->query("SELECT COUNT(*) FROM orders WHERE Order_Status = 'Preparing'")->fetchColumn();
            $est_time = max(10, ceil($prep_count / 3) * 10);

            // Progress bar bar details
            $progress_width = 'w-0';
            if ($status_val == 'Preparing') {
                $progress_width = 'w-1/2';
            } elseif ($status_val == 'Ready') {
                $progress_width = 'w-full';
            }

            $step1_class = '';
            $step2_class = '';
            $step3_class = '';

            if ($status_val == 'Pending') {
                $step1_class = 'bg-amber-500 text-black active-step';
                $step2_class = 'bg-stone-950 border-2 border-stone-800 text-stone-600';
                $step3_class = 'bg-stone-950 border-2 border-stone-800 text-stone-600';
            } elseif ($status_val == 'Preparing') {
                $step1_class = 'bg-emerald-500 text-black';
                $step2_class = 'bg-amber-500 text-black active-step';
                $step3_class = 'bg-stone-950 border-2 border-stone-800 text-stone-600';
            } elseif ($status_val == 'Ready') {
                $step1_class = 'bg-emerald-500 text-black';
                $step2_class = 'bg-emerald-500 text-black';
                $step3_class = 'bg-emerald-500 text-black active-step';
            }

            // Fetch order item summaries
            $items_stmt = $conn->prepare("
                SELECT mi.Item_Name, od.Quantity, od.Subtotal 
                FROM orderdetail od 
                JOIN menuitem mi ON od.Item_ID = mi.Item_ID 
                WHERE od.Order_ID = ?
            ");
            $items_stmt->execute([$order_id]);
            $items = $items_stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $is_cancelled = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Status | Boss Burger Solo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/fill/style.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/bold/style.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/style.css" />
    <?php if (!$is_cancelled && isset($status_val) && !$is_ready): ?>
        <meta http-equiv="refresh" content="10">
    <?php endif; ?>
</head>

<body class="bg-stone-950 text-stone-200 selection:bg-red-600 selection:text-black min-h-screen flex flex-col relative">

    <div
        class="fixed inset-0 bg-[linear-gradient(to_right,#292524_1px,transparent_1px),linear-gradient(to_bottom,#292524_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_80%_80%_at_50%_50%,#000_10%,transparent_100%)] pointer-events-none z-0 opacity-20">
    </div>

    <nav class="fixed w-full z-40 bg-stone-950/90 backdrop-blur-xl border-b border-stone-800/50 top-0">
        <div class="max-w-[80%] mx-auto px-6 py-5 flex justify-between items-center">
            <div class="text-xl md:text-2xl font-black uppercase text-red-600 tracking-tighter" style="cursor: pointer;"
                onclick="window.location.href='../index.php'">
                Boss Burger<span> Solo</span>
            </div>
            <div class="flex gap-2 font-sans">
                <a href="<?php echo BASE_PATH; ?>/index.php"
                    class="text-[10px] md:text-xs font-black uppercase tracking-widest text-stone-400 hover:text-white transition flex items-center gap-2 bg-stone-900 px-4 py-2 rounded-lg">
                    <i class="ph ph-house-line text-lg"></i> <span class="hidden sm:inline">Home</span>
                </a>
                <a href="<?php echo BASE_PATH; ?>/customer/track_status.php"
                    class="text-[10px] md:text-xs font-black uppercase tracking-widest text-white hover:text-white transition flex items-center gap-2 bg-red-600 px-4 py-2 rounded-lg">
                    <i class="ph ph-magnifying-glass text-lg"></i> <span class="hidden sm:inline">Track Order</span>
                </a>
                <a href="<?php echo BASE_PATH; ?>/customer/view_menu.php?cart=open"
                    class="text-[10px] md:text-xs font-black uppercase tracking-widest hover:text-stone-200 text-stone-400 transition flex items-center gap-2 bg-stone-900 px-4 py-2 rounded-lg">
                    <i class="ph ph-shopping-cart text-lg"></i> <span class="hidden sm:inline">My Cart (<span
                            id="cart-count-bubble"><?php echo isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?></span>)</span>
                </a>
            </div>
        </div>
    </nav>

    <main
        class="relative z-10 w-full max-w-md mx-auto px-6 pt-32 pb-12 flex-1 flex flex-col items-center justify-center text-center <?php echo $offset_class; ?>">

        <?php if (!$order_id): ?>
            <!-- Form to lookup order if URL lacks one -->
            <div class="space-y-8 w-full max-w-sm">
                <div class="text-center">
                    <div class="inline-block bg-red-500/10 border border-red-500/20 p-6 rounded-full mb-4">
                        <i class="ph ph-magnifying-glass text-4xl text-red-600 animate-pulse"></i>
                    </div>
                    <h1 class="text-3xl font-black uppercase tracking-tighter text-white">Track Order</h1>
                    <p class="text-stone-500 text-xs mt-2 uppercase tracking-widest font-bold">Real-time status updates</p>
                </div>
                <form method="GET" action="track_status.php"
                    class="bg-stone-900/60 backdrop-blur-md border border-stone-800 rounded-[2rem] p-8 shadow-2xl space-y-6">
                    <div class="space-y-2 text-left">
                        <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Order Reference Code</label>
                        <input type="text" name="order_id" required placeholder="e.g. ORD5821"
                            class="w-full bg-stone-950 border border-stone-800 rounded-2xl px-6 py-4 text-sm focus:outline-none focus:border-red-600 transition text-white uppercase text-center font-black tracking-widest">
                    </div>
                    <button type="submit"
                        class="w-full bg-red-600 hover:bg-white text-black py-5 rounded-full font-black uppercase text-xs tracking-[0.3em] transition-all active:scale-95 shadow-xl shadow-red-600/10">
                        Track Live Status
                    </button>
                </form>
            </div>
        <?php elseif ($is_cancelled): ?>
            <div class="space-y-6 w-full text-center">
                <i class="ph-fill ph-warning-circle text-6xl text-red-600"></i>
                <h1 class="text-3xl font-black uppercase tracking-tighter">Order Cancelled</h1>
                <p class="text-stone-400 text-sm">Sorry, this order does not exist or was cancelled by the station. Please
                    speak to our staff.</p>
            </div>
        <?php else: ?>

            <div class="space-y-12 w-full">

                <div>
                    <p class="text-stone-500 text-[10px] font-black uppercase tracking-[0.4em] mb-4">Your Queue Number</p>
                    <h1 class="text-6xl md:text-8xl font-black text-white tracking-tighter leading-none">
                        #<span class="text-red-600"><?php echo htmlspecialchars($order_id); ?></span>
                    </h1>
                </div>

                <div class="bg-stone-900/60 backdrop-blur-md border border-stone-800 rounded-[2rem] p-8 shadow-2xl">

                    <div class="relative flex justify-between items-center mb-6 px-2">
                        <div class="absolute top-1/2 left-0 w-full h-1 bg-stone-800 -z-10 -translate-y-1/2 rounded-full">
                        </div>

                        <!-- Progress Bar -->
                        <div
                            class="absolute top-1/2 left-0 <?php echo $progress_width; ?> h-1 bg-emerald-500 -z-10 -translate-y-1/2 rounded-full transition-all duration-1000">
                        </div>

                        <!-- Step 1: Received -->
                        <div
                            class="w-10 h-10 rounded-full <?php echo $step1_class; ?> flex items-center justify-center font-bold z-10">
                            <i class="ph-bold ph-check text-lg"></i>
                        </div>

                        <!-- Step 2: Preparing -->
                        <div
                            class="w-10 h-10 rounded-full <?php echo $step2_class; ?> flex items-center justify-center font-bold z-10">
                            <i class="ph-fill ph-fire text-lg"></i>
                        </div>

                        <!-- Step 3: Ready -->
                        <div
                            class="w-10 h-10 rounded-full <?php echo $step3_class; ?> flex items-center justify-center font-bold z-10">
                            <i class="ph-fill ph-bell-ringing text-lg"></i>
                        </div>
                    </div>

                    <div
                        class="flex justify-between text-[9px] md:text-[10px] font-black uppercase tracking-widest text-stone-500">
                        <span
                            class="<?php echo ($status_val == 'Pending') ? 'text-amber-500' : 'text-emerald-500'; ?> w-1/3 text-left">Received</span>
                        <span
                            class="<?php echo ($status_val == 'Preparing') ? 'text-amber-500' : (($status_val == 'Ready') ? 'text-emerald-500' : ''); ?> w-1/3 text-center">Preparing</span>
                        <span class="<?php echo ($status_val == 'Ready') ? 'text-emerald-500' : ''; ?> w-1/3 text-right">Ready</span>
                    </div>

                    <div class="mt-8 pt-6 border-t border-stone-800/50">
                        <?php if ($status_val == 'Ready'): ?>
                            <p class="text-emerald-400 text-xs md:text-sm leading-relaxed font-black uppercase tracking-widest">
                                Order Complete! Please collect your food at the counter. Enjoy!
                            </p>
                        <?php elseif ($status_val == 'Preparing'): ?>
                            <p class="text-amber-400 text-xs md:text-sm leading-relaxed font-black uppercase tracking-widest mb-2">
                                Preparing Order
                            </p>
                            <p class="text-stone-400 text-xs md:text-sm leading-relaxed font-medium">
                                Hang tight! The chefs are grilling your order right now. Please wait for your number to be
                                called.
                            </p>
                        <?php else: ?>
                            <p class="text-stone-500 text-xs md:text-sm leading-relaxed font-black uppercase tracking-widest mb-2">
                                Order Placed
                            </p>
                            <p class="text-stone-400 text-xs md:text-sm leading-relaxed font-medium">
                                Received by system! Waiting for cashier confirmation and queue assignment.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($status_val == 'Pending' || $status_val == 'Preparing'): ?>
                    <div
                        class="bg-red-600/10 border border-red-600/20 p-5 rounded-[1.5rem] flex items-center justify-between text-left">
                        <div>
                            <h4 class="text-xs font-black uppercase text-red-500 tracking-wider">Est. Waiting Time</h4>
                            <p class="text-[10px] text-stone-500 mt-1 uppercase font-bold tracking-widest">Based on active
                                kitchen load</p>
                        </div>
                        <div class="text-right">
                            <span class="text-2xl font-black text-white tracking-tight">~<?php echo $est_time; ?></span>
                            <span class="text-[10px] font-black uppercase text-stone-400 tracking-wider">Mins</span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="bg-stone-900/30 border border-stone-800 rounded-[1.5rem] p-6 text-left">
                    <h3
                        class="text-[10px] font-black uppercase tracking-[0.2em] text-stone-500 mb-4 border-b border-stone-800/50 pb-2">
                        Order Summary</h3>
                    <ul class="text-sm font-medium text-stone-300 space-y-3">
                        <?php foreach ($items as $item): ?>
                            <li class="flex justify-between items-start">
                                <span><?php echo $item['Quantity']; ?>x
                                    <?php echo htmlspecialchars($item['Item_Name']); ?></span>
                                <span class="text-red-600 font-bold shrink-0">RM
                                    <?php echo number_format($item['Subtotal'], 2); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="mt-4 pt-4 border-t border-stone-800 flex justify-between items-center">
                        <span class="text-[10px] font-black uppercase tracking-[0.2em] text-stone-500">Total Amount</span>
                        <span class="text-xl font-black text-white">RM <?php echo number_format($total_amount * 1.06, 2); ?></span>
                    </div>
                </div>

            </div>
        <?php endif; ?>

    </main>

    <div class="relative z-10 p-6 flex justify-center mt-auto pb-8 <?php echo $offset_class; ?>">
        <a href="view_menu.php"
            class="text-stone-500 hover:text-white text-[10px] font-black uppercase tracking-widest flex items-center gap-2 transition bg-stone-900/50 border border-stone-800 px-6 py-3 rounded-full hover:bg-stone-800">
            <i class="ph-bold ph-arrow-left"></i> Return to Menu
        </a>
    </div>

</body>

</html>
