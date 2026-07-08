<?php
require '../assets/db.php';
require '../assets/config.php';

// Force Staff Login
check_role(['Admin', 'Manager', 'Cashier', 'Staff']);

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = sanitize($_POST['order_id']);
    $new_status = sanitize($_POST['new_status']);
    
    if (in_array($new_status, ['Pending', 'Preparing', 'Ready', 'Completed'])) {
        try {
            $stmt = $conn->prepare("UPDATE orders SET Order_Status = ? WHERE Order_ID = ?");
            $stmt->execute([$new_status, $order_id]);
            
            // If the status is being set to Completed, let's record the checkout / sales update if not already created.
            // (Note: sales record is normally created upon customer checkout in confirm_order.php)
            
            if (isset($_POST['ajax']) && $_POST['ajax'] == 1) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'message' => "Order $order_id updated to $new_status."]);
                exit();
            }
        } catch (PDOException $e) {
            if (isset($_POST['ajax']) && $_POST['ajax'] == 1) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
                exit();
            }
        }
    }
    header("Location: pos.php");
    exit();
}

// Fetch all active orders
try {
    $orders_query = "SELECT o.*, c.Customer_Name, s.Payment_Method 
                     FROM orders o 
                     LEFT JOIN customer c ON o.Customer_Phone = c.Customer_Phone
                     LEFT JOIN sales s ON o.Order_ID = s.Order_ID
                     WHERE o.Order_Status IN ('Pending', 'Preparing', 'Ready') 
                     ORDER BY o.Order_Datetime ASC";
    $active_orders = $conn->query($orders_query)->fetchAll();

    $order_ids = array_column($active_orders, 'Order_ID');
    $order_details = [];
    if (!empty($order_ids)) {
        $placeholders = str_repeat('?,', count($order_ids) - 1) . '?';
        $details_query = "SELECT od.*, mi.Item_Name 
                          FROM orderdetail od 
                          JOIN menuitem mi ON od.Item_ID = mi.Item_ID 
                          WHERE od.Order_ID IN ($placeholders)";
        $stmt = $conn->prepare($details_query);
        $stmt->execute($order_ids);
        $details_rows = $stmt->fetchAll();
        
        foreach ($details_rows as $row) {
            $order_details[$row['Order_ID']][] = $row;
        }
    }
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}

$pending_orders = [];
$preparing_orders = [];
$ready_orders = [];

foreach ($active_orders as $order) {
    $order_id = $order['Order_ID'];
    $order['items'] = isset($order_details[$order_id]) ? $order_details[$order_id] : [];
    
    // Format elapsed time
    $created_time = strtotime($order['Order_Datetime']);
    $elapsed_mins = round((time() - $created_time) / 60);
    $order['elapsed'] = $elapsed_mins >= 0 ? $elapsed_mins : 0;

    if ($order['Order_Status'] === 'Pending') {
        $pending_orders[] = $order;
    } elseif ($order['Order_Status'] === 'Preparing') {
        $preparing_orders[] = $order;
    } elseif ($order['Order_Status'] === 'Ready') {
        $ready_orders[] = $order;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live POS Board | Boss Burger Solo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/bold/style.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/style.css" />
</head>
<body class="bg-stone-950 text-stone-200 selection:bg-red-650 selection:text-black min-h-screen flex font-sans overflow-x-hidden">

    <!-- Sidebar Inclusion -->
    <?php include '../shared/sidebar.php'; ?>

    <!-- Main Content Panel (offset for sidebar) -->
    <main class="flex-1 ml-20 md:ml-64 p-6 md:p-10 flex flex-col h-screen overflow-hidden relative">
        <div class="fixed inset-0 bg-[linear-gradient(to_right,#292524_1px,transparent_1px),linear-gradient(to_bottom,#292524_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_80%_80%_at_50%_50%,#000_10%,transparent_100%)] pointer-events-none z-0 opacity-20"></div>

        <!-- Header -->
        <header class="relative z-10 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8 shrink-0">
            <div>
                <h1 class="text-3xl font-black uppercase tracking-tight text-white flex items-center gap-3">
                    <span class="inline-block w-2.5 h-6 bg-red-600 rounded-full animate-pulse"></span>
                    Live POS Board
                </h1>
                <p class="text-stone-500 uppercase text-[9px] tracking-[0.3em] font-bold mt-1">Real-time Order Processing Station</p>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-[10px] text-stone-500 font-bold uppercase tracking-wider bg-stone-900 border border-stone-800 px-3 py-1.5 rounded-full flex items-center gap-2">
                    <i class="ph ph-arrows-counter-clockwise animate-spin text-red-650"></i> 
                    Auto-refreshing in <span id="refresh-timer">30</span>s
                </span>
                <button onclick="window.location.reload();" class="bg-stone-900 border border-stone-800 hover:border-red-600 text-stone-300 hover:text-white px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-all flex items-center gap-2">
                    <i class="ph ph-arrows-clockwise text-sm"></i> Sync Now
                </button>
            </div>
        </header>

        <!-- Kanban Board Area -->
        <div class="relative z-10 flex-1 grid grid-cols-1 lg:grid-cols-3 gap-6 overflow-hidden min-h-0 pb-4">
            
            <!-- Column 1: Pending (Red Accent) -->
            <div class="kanban-col rounded-[2rem] p-5 flex flex-col h-full min-h-0">
                <div class="flex justify-between items-center mb-4 shrink-0 px-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-red-500 shadow-lg shadow-red-500/50"></span>
                        <h2 class="font-black text-sm uppercase tracking-widest text-stone-300">Pending</h2>
                    </div>
                    <span class="bg-red-950/40 border border-red-900/50 text-red-400 text-[10px] font-black px-2.5 py-1 rounded-full">
                        <?php echo count($pending_orders); ?> Orders
                    </span>
                </div>
                
                <div class="flex-1 overflow-y-auto space-y-4 pr-1 no-scrollbar min-h-0">
                    <?php if (empty($pending_orders)): ?>
                        <div class="h-32 border border-dashed border-stone-850 rounded-2xl flex flex-col items-center justify-center text-stone-600 text-xs">
                            <i class="ph ph-tray text-2xl mb-2"></i> No pending orders.
                        </div>
                    <?php else: ?>
                        <?php foreach ($pending_orders as $order): ?>
                            <?php render_order_card($order, 'Preparing'); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Column 2: Preparing (Amber Accent) -->
            <div class="kanban-col rounded-[2rem] p-5 flex flex-col h-full min-h-0">
                <div class="flex justify-between items-center mb-4 shrink-0 px-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shadow-lg shadow-amber-500/50"></span>
                        <h2 class="font-black text-sm uppercase tracking-widest text-stone-300">Preparing</h2>
                    </div>
                    <span class="bg-amber-950/40 border border-amber-900/50 text-amber-400 text-[10px] font-black px-2.5 py-1 rounded-full">
                        <?php echo count($preparing_orders); ?> Orders
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto space-y-4 pr-1 no-scrollbar min-h-0">
                    <?php if (empty($preparing_orders)): ?>
                        <div class="h-32 border border-dashed border-stone-850 rounded-2xl flex flex-col items-center justify-center text-stone-600 text-xs">
                            <i class="ph ph-fire text-2xl mb-2"></i> Kitchen is currently quiet.
                        </div>
                    <?php else: ?>
                        <?php foreach ($preparing_orders as $order): ?>
                            <?php render_order_card($order, 'Ready'); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Column 3: Ready for Pickup (Green Accent) -->
            <div class="kanban-col rounded-[2rem] p-5 flex flex-col h-full min-h-0">
                <div class="flex justify-between items-center mb-4 shrink-0 px-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shadow-lg shadow-emerald-500/50"></span>
                        <h2 class="font-black text-sm uppercase tracking-widest text-stone-300">Ready</h2>
                    </div>
                    <span class="bg-emerald-950/40 border border-emerald-900/50 text-emerald-400 text-[10px] font-black px-2.5 py-1 rounded-full">
                        <?php echo count($ready_orders); ?> Orders
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto space-y-4 pr-1 no-scrollbar min-h-0">
                    <?php if (empty($ready_orders)): ?>
                        <div class="h-32 border border-dashed border-stone-850 rounded-2xl flex flex-col items-center justify-center text-stone-600 text-xs">
                            <i class="ph ph-bag text-2xl mb-2"></i> No orders ready for pickup.
                        </div>
                    <?php else: ?>
                        <?php foreach ($ready_orders as $order): ?>
                            <?php render_order_card($order, 'Completed'); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>

    <!-- JS Scripts for Live Interaction -->
    <script>
        // Refresh Timer Logic
        let timerVal = 30;
        const timerSpan = document.getElementById('refresh-timer');
        
        setInterval(() => {
            timerVal--;
            if (timerSpan) timerSpan.textContent = timerVal;
            if (timerVal <= 0) {
                window.location.reload();
            }
        }, 1000);

        function updateOrderStatus(orderId, nextStatus) {
            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('order_id', orderId);
            formData.append('new_status', nextStatus);
            formData.append('ajax', '1');

            const card = document.getElementById(`order-card-${orderId}`);
            if (card) {
                card.style.opacity = '0.5';
                card.style.transform = 'scale(0.95)';
            }

            fetch('pos.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.reload();
                } else {
                    alert('Error updating order: ' + data.message);
                    if (card) {
                        card.style.opacity = '1';
                        card.style.transform = 'none';
                    }
                }
            })
            .catch(err => {
                console.error(err);
                window.location.reload();
            });
        }
    </script>

</body>
</html>


