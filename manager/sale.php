<?php
require '../assets/db.php';
require '../assets/config.php';

// Force Manager/Admin Login
check_role(['Admin', 'Manager']);

$success_message = isset($_SESSION['success_msg']) ? $_SESSION['success_msg'] : '';
$error_message = isset($_SESSION['error_msg']) ? $_SESSION['error_msg'] : '';
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);

// Handle void transaction request (delete from database)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'void_sale') {
    $sales_id = sanitize($_POST['sales_id']);
    $order_id = sanitize($_POST['order_id']);

    if (!empty($sales_id) && !empty($order_id)) {
        $conn->beginTransaction();
        try {
            // 1. Delete from sales
            $stmt1 = $conn->prepare("DELETE FROM sales WHERE Sales_ID = ?");
            $stmt1->execute([$sales_id]);

            // 2. Delete from orderdetail
            $stmt2 = $conn->prepare("DELETE FROM orderdetail WHERE Order_ID = ?");
            $stmt2->execute([$order_id]);

            // 3. Delete from orders
            $stmt3 = $conn->prepare("DELETE FROM orders WHERE Order_ID = ?");
            $stmt3->execute([$order_id]);

            $conn->commit();
            $_SESSION['success_msg'] = "Transaction '$sales_id' has been successfully voided and deleted.";
        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error_msg'] = "Failed to void transaction: " . $e->getMessage();
        }
    }
    header("Location: sale.php");
    exit();
}

// Fetch query filters
$start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : '';
$payment_method = isset($_GET['payment_method']) ? sanitize($_GET['payment_method']) : 'All';
$order_type = isset($_GET['order_type']) ? sanitize($_GET['order_type']) : 'All';
$search_query = isset($_GET['query']) ? sanitize($_GET['query']) : '';

// Build dynamic sql
$sql = "SELECT s.*, o.Order_Type, o.Customer_Phone, c.Customer_Name FROM sales s JOIN orders o ON s.Order_ID = o.Order_ID LEFT JOIN customer c ON o.Customer_Phone = c.Customer_Phone WHERE 1=1";
$params = [];

if (!empty($start_date)) {
    $sql .= " AND DATE(s.Sales_Datetime) >= ?";
    $params[] = $start_date;
}
if (!empty($end_date)) {
    $sql .= " AND DATE(s.Sales_Datetime) <= ?";
    $params[] = $end_date;
}
if ($payment_method !== 'All') {
    $sql .= " AND s.Payment_Method = ?";
    $params[] = $payment_method;
}
if ($order_type !== 'All') {
    $sql .= " AND o.Order_Type = ?";
    $params[] = $order_type;
}
if (!empty($search_query)) {
    $sql .= " AND (s.Sales_ID LIKE ? OR s.Order_ID LIKE ? OR o.Customer_Phone LIKE ? OR c.Customer_Name LIKE ?)";
    $search_term = '%' . $search_query . '%';
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$sql .= " ORDER BY s.Sales_Datetime DESC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $sales_rows = $stmt->fetchAll();

    // Fetch item details for the matching sales
    $filtered_order_ids = array_column($sales_rows, 'Order_ID');
    $sales_details = [];

    if (!empty($filtered_order_ids)) {
        $placeholders = str_repeat('?,', count($filtered_order_ids) - 1) . '?';
        $details_query = "SELECT od.*, mi.Item_Name, mi.Item_Price FROM orderdetail od JOIN menuitem mi ON od.Item_ID = mi.Item_ID WHERE od.Order_ID IN ($placeholders)";
        $details_stmt = $conn->prepare($details_query);
        $details_stmt->execute($filtered_order_ids);
        $details_rows = $details_stmt->fetchAll();

        foreach ($details_rows as $row) {
            $sales_details[$row['Order_ID']][] = $row;
        }
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Calculate filtered summary aggregates
$total_revenue = 0.00;
foreach ($sales_rows as $row) {
    $total_revenue += floatval($row['Total_Sales_Amount']);
}
$net_sales = $total_revenue / 1.06;
$sst_collected = $total_revenue - $net_sales;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report | Boss Burger Solo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/bold/style.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/fill/style.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/style.css" />
</head>

<body
    class="bg-stone-950 text-stone-200 selection:bg-red-650 selection:text-black min-h-screen flex font-sans overflow-x-hidden">

    <!-- Sidebar Inclusion -->
    <?php include '../shared/sidebar.php'; ?>

    <!-- Main Content Panel -->
    <main class="flex-1 ml-20 md:ml-64 p-6 md:p-10 flex flex-col relative">
        <div
            class="fixed inset-0 bg-[linear-gradient(to_right,#292524_1px,transparent_1px),linear-gradient(to_bottom,#292524_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_80%_80%_at_50%_50%,#000_10%,transparent_100%)] pointer-events-none z-0 opacity-20">
        </div>

        <!-- Header -->
        <header
            class="relative z-10 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8 shrink-0">
            <div>
                <h1 class="text-3xl font-black uppercase tracking-tight text-white flex items-center gap-3">
                    <span class="inline-block w-2.5 h-6 bg-red-600 rounded-full"></span>
                    Sales Report
                </h1>
                <p class="text-stone-500 uppercase text-[9px] tracking-[0.3em] font-bold mt-1">Transaction databases &
                    filters</p>
            </div>
            <button onclick="window.print()"
                class="bg-stone-900 border border-stone-850 hover:border-red-650 text-stone-300 hover:text-white px-5 py-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all shadow-lg flex items-center gap-2">
                <i class="ph ph-printer text-sm"></i> Print Report
            </button>
        </header>

        <!-- Notification Alerts -->
        <?php if (!empty($success_message)): ?>
            <div
                class="relative z-10 mb-6 p-4 bg-emerald-900/20 border border-emerald-800/50 rounded-2xl flex items-center gap-3">
                <i class="ph-fill ph-check-circle text-emerald-500 text-xl"></i>
                <p class="text-emerald-400 text-xs font-bold uppercase tracking-wider"><?php echo $success_message; ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="relative z-10 mb-6 p-4 bg-red-900/20 border border-red-800/50 rounded-2xl flex items-center gap-3">
                <i class="ph-fill ph-warning-circle text-red-500 text-xl"></i>
                <p class="text-red-400 text-xs font-bold uppercase tracking-wider"><?php echo $error_message; ?></p>
            </div>
        <?php endif; ?>

        <!-- Filters Section -->
        <section class="filter-section relative z-10 report-card rounded-[2.5rem] p-6 mb-8">
            <form method="GET" action="sale.php" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

                <!-- Start Date -->
                <div class="space-y-1">
                    <label class="text-[8px] font-black uppercase tracking-widest text-stone-500 ml-2">Start
                        Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>"
                        class="filter-input w-full px-4 py-3 rounded-xl text-xs font-bold">
                </div>

                <!-- End Date -->
                <div class="space-y-1">
                    <label class="text-[8px] font-black uppercase tracking-widest text-stone-500 ml-2">End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>"
                        class="filter-input w-full px-4 py-3 rounded-xl text-xs font-bold">
                </div>

                <!-- Payment Method -->
                <div class="space-y-1">
                    <label class="text-[8px] font-black uppercase tracking-widest text-stone-500 ml-2">Payment</label>
                    <select name="payment_method"
                        class="filter-input w-full px-4 py-3 rounded-xl text-xs font-bold font-sans">
                        <option value="All" <?php echo $payment_method === 'All' ? 'selected' : ''; ?>>All Methods
                        </option>
                        <option value="PayPal" <?php echo $payment_method === 'PayPal' ? 'selected' : ''; ?>>PayPal
                        </option>
                        <option value="Cash" <?php echo $payment_method === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                    </select>
                </div>

                <!-- Order Type -->
                <div class="space-y-1">
                    <label class="text-[8px] font-black uppercase tracking-widest text-stone-500 ml-2">Method</label>
                    <select name="order_type"
                        class="filter-input w-full px-4 py-3 rounded-xl text-xs font-bold font-sans">
                        <option value="All" <?php echo $order_type === 'All' ? 'selected' : ''; ?>>All Types</option>
                        <option value="Dine-In" <?php echo $order_type === 'Dine-In' ? 'selected' : ''; ?>>Dine-In
                        </option>
                        <option value="Takeaway" <?php echo $order_type === 'Takeaway' ? 'selected' : ''; ?>>Takeaway
                        </option>
                    </select>
                </div>

                <!-- Search Input / Button -->
                <div class="space-y-1">
                    <label class="text-[8px] font-black uppercase tracking-widest text-stone-500 ml-2">Search
                        ID/Phone</label>
                    <div class="flex gap-2">
                        <input type="text" name="query" value="<?php echo $search_query; ?>" placeholder="e.g. SLS4333"
                            class="filter-input w-full px-4 py-3 rounded-xl text-xs font-medium">
                        <button type="submit"
                            class="bg-red-600 hover:bg-red-700 text-black px-4 rounded-xl text-xs font-bold transition flex items-center justify-center">
                            <i class="ph ph-magnifying-glass font-bold text-sm"></i>
                        </button>
                    </div>
                </div>

            </form>
        </section>

        <!-- Printable Title -->
        <div class="print-only-title text-center my-6">
            <h1 class="text-2xl font-black uppercase tracking-tighter">Boss Burger Solo Sales Summary</h1>
            <p class="text-xs uppercase tracking-widest text-stone-500">Filtered Records Report</p>
        </div>

        <!-- Sales Listing Grid -->
        <div class="relative z-10 report-card rounded-[2.5rem] p-6 mb-12">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse font-sans">
                    <thead>
                        <tr
                            class="border-b border-stone-900 text-stone-500 text-[9px] font-black uppercase tracking-widest">
                            <th class="pb-3 pl-4">Sales ID</th>
                            <th class="pb-3">Datetime</th>
                            <th class="pb-3">Order Details</th>
                            <th class="pb-3 text-center">Type</th>
                            <th class="pb-3 text-center">Payment</th>
                            <th class="pb-3 text-right">Tax (SST)</th>
                            <th class="pb-3 text-right">Gross Total</th>
                            <th class="pb-3 text-center print-hidden">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-900/40">
                        <?php if (empty($sales_rows)): ?>
                            <tr>
                                <td colspan="8" class="py-12 text-center text-stone-500 text-xs">No transaction records
                                    match the active filters.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sales_rows as $row):
                                $sales_id = htmlspecialchars($row['Sales_ID']);
                                $order_id = htmlspecialchars($row['Order_ID']);
                                $gross_amt = floatval($row['Total_Sales_Amount']);
                                $tax_component = $gross_amt - ($gross_amt / 1.06);
                                $items_bought = isset($sales_details[$order_id]) ? $sales_details[$order_id] : [];
                                ?>
                                <tr class="text-xs font-bold text-stone-300 hover:bg-stone-900/20 transition duration-150">
                                    <td class="py-4 pl-4 font-mono font-black text-white"><?php echo $sales_id; ?></td>
                                    <td class="py-4 text-stone-400 text-[11px] font-medium leading-none">
                                        <?php echo date('Y-m-d', strtotime($row['Sales_Datetime'])); ?><br>
                                        <span
                                            class="text-[9px] text-stone-600 mt-1 inline-block"><?php echo date('H:i:s', strtotime($row['Sales_Datetime'])); ?></span>
                                    </td>
                                    <td class="py-4 max-w-sm">
                                        <!-- Collapsible details toggle -->
                                        <button onclick="toggleDetails('<?php echo $order_id; ?>')" type="button"
                                            class="text-stone-300 hover:text-red-655 font-black uppercase tracking-wider text-[10px] flex items-center gap-1">
                                            <i id="icon-<?php echo $order_id; ?>"
                                                class="ph ph-caret-right text-xs transition-transform"></i>
                                            Show Details (<?php echo count($items_bought); ?> Items)
                                        </button>

                                        <!-- Collapsible item listing -->
                                        <div id="details-<?php echo $order_id; ?>"
                                            class="hidden mt-2 bg-stone-950/60 p-3 rounded-xl border border-stone-900 space-y-1 max-w-xs font-sans">
                                            <?php foreach ($items_bought as $item): ?>
                                                <div class="flex justify-between text-[10px] text-stone-400">
                                                    <span><?php echo htmlspecialchars($item['Item_Name']); ?> <span
                                                            class="text-stone-600">×<?php echo intval($item['Quantity']); ?></span></span>
                                                    <span class="font-mono">RM
                                                        <?php echo number_format($item['Subtotal'], 2); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                            <div
                                                class="border-t border-stone-900 pt-1 flex justify-between text-[9px] text-stone-500 uppercase tracking-widest font-black">
                                                <span>Order ID</span>
                                                <span><?php echo $order_id; ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 text-center">
                                        <span
                                            class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded border border-stone-850 bg-stone-900/60 text-stone-400">
                                            <?php echo htmlspecialchars($row['Order_Type']); ?>
                                        </span>
                                    </td>
                                    <td class="py-4 text-center">
                                        <?php if ($row['Payment_Method'] === 'PayPal'): ?>
                                            <span
                                                class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded border border-blue-900/40 bg-blue-950/20 text-blue-400">
                                                PayPal
                                            </span>
                                        <?php else: ?>
                                            <span
                                                class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded border border-emerald-900/40 bg-emerald-950/20 text-emerald-400">
                                                Cash
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-4 text-right font-mono text-[11px] text-stone-500">RM
                                        <?php echo number_format($tax_component, 2); ?>
                                    </td>
                                    <td class="py-4 text-right pr-4 font-mono text-[11px] text-red-655 font-black">RM
                                        <?php echo number_format($gross_amt, 2); ?>
                                    </td>
                                    <td class="py-4 text-center print-hidden">
                                        <!-- Actions: Void sale -->
                                        <form method="POST" action="sale.php"
                                            onsubmit="return confirmVoid('<?php echo $sales_id; ?>');" class="inline">
                                            <input type="hidden" name="action" value="void_sale">
                                            <input type="hidden" name="sales_id" value="<?php echo $sales_id; ?>">
                                            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                                            <button type="submit"
                                                class="bg-stone-900 border border-stone-850 hover:border-red-655 text-stone-550 hover:text-red-500 w-8 h-8 rounded-lg flex items-center justify-center transition-all"
                                                title="Void Transaction">
                                                <i class="ph ph-trash text-sm"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Aggregates Footer Summary Card -->
            <div
                class="mt-8 border-t border-stone-900 pt-6 flex flex-col sm:flex-row justify-end gap-6 sm:gap-12 text-right">
                <div>
                    <span class="text-[9px] font-black uppercase tracking-widest text-stone-500">Net Sales</span>
                    <p class="text-sm font-black text-stone-400 font-mono mt-1">RM
                        <?php echo number_format($net_sales, 2); ?>
                    </p>
                </div>
                <div>
                    <span class="text-[9px] font-black uppercase tracking-widest text-stone-500">SST Collected</span>
                    <p class="text-sm font-black text-stone-400 font-mono mt-1">RM
                        <?php echo number_format($sst_collected, 2); ?>
                    </p>
                </div>
                <div>
                    <span class="text-[9px] font-black uppercase tracking-widest text-stone-500">Gross Sales</span>
                    <p class="text-lg font-black text-white font-mono mt-0.5">RM
                        <?php echo number_format($total_revenue, 2); ?>
                    </p>
                </div>
            </div>
        </div>
    </main>

    <!-- JS interactivity -->
    <script>
        function toggleDetails(orderId) {
            const detailBlock = document.getElementById(`details-${orderId}`);
            const caretIcon = document.getElementById(`icon-${orderId}`);
            if (detailBlock && caretIcon) {
                if (detailBlock.classList.contains('hidden')) {
                    detailBlock.classList.remove('hidden');
                    caretIcon.classList.add('rotate-90');
                } else {
                    detailBlock.classList.add('hidden');
                    caretIcon.classList.remove('rotate-90');
                }
            }
        }

        function confirmVoid(salesId) {
            return confirm(`[ALERT]:\nAre you sure you want to void and delete transaction ${salesId}?\nThis action will erase order records and cannot be undone.`);
        }
    </script>
</body>

</html>