<?php
require '../assets/db.php';
require '../assets/config.php';

// Force Login
check_login();

// Redirect to menu if cart is empty
if (empty($_SESSION['cart'])) {
    header("Location: view_menu.php");
    exit();
}

$is_employee = isset($_SESSION['employee_id']);
$error_message = '';

// Stage 2: Payment Completed, Commit Order to Database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete') {
    $order_type = isset($_POST['order_type']) ? sanitize($_POST['order_type']) : 'Dine-In';
    $table_number = isset($_POST['table_number']) ? sanitize($_POST['table_number']) : '';
    $customer_phone = isset($_POST['customer_phone']) ? sanitize($_POST['customer_phone']) : '';
    $payment_method = isset($_POST['payment_method']) ? sanitize($_POST['payment_method']) : 'PayPal';
    $payment_id = isset($_POST['payment_id']) ? sanitize($_POST['payment_id']) : '';
    $total_amount = isset($_POST['total_amount']) ? floatval($_POST['total_amount']) : 0.00;

    $phone_val = !empty($customer_phone) ? $customer_phone : null;
    $employee_id = $is_employee ? $_SESSION['employee_id'] : 'SYS01';
    $datetime = date('Y-m-d H:i:s');
    $order_id = 'ORD' . rand(1000, 9999);

    // Pull cart items details to calculate subtotals safely on the backend
    $cart_items = [];
    $ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';

    try {
        $stmt = $conn->prepare("SELECT * FROM menuitem WHERE Item_ID IN ($placeholders)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $qty = $_SESSION['cart'][$row['Item_ID']];
            $row['quantity'] = $qty;
            $row['subtotal'] = $row['Item_Price'] * $qty;
            $cart_items[] = $row;
        }
    } catch (PDOException $e) {
        $error_message = "Database query failed: " . $e->getMessage();
    }

    if (empty($error_message)) {
        // Write records inside transaction block
        $conn->beginTransaction();
        try {
            // 1. Insert Order
            $sql_order = "INSERT INTO orders (Order_ID, Order_Datetime, Order_Type, Customer_Phone, Employee_ID, Order_Status) 
                          VALUES (?, ?, ?, ?, ?, 'Pending')";
            $stmt_order = $conn->prepare($sql_order);
            $stmt_order->execute([$order_id, $datetime, $order_type, $phone_val, $employee_id]);

            // 2. Insert Order Details
            $sql_detail = "INSERT INTO orderdetail (Order_ID, Item_ID, Quantity, Subtotal, Remark) VALUES (?, ?, ?, ?, ?)";
            $stmt_detail = $conn->prepare($sql_detail);

            foreach ($cart_items as $item) {
                $item_id = $item['Item_ID'];
                $qty = $item['quantity'];
                $subtotal = $item['subtotal'];

                $remarks_prefix = ($order_type == 'Dine-In') ? "Table " . $table_number : "Takeaway";
                $custom_remark = isset($_SESSION['remarks'][$item_id]) ? $_SESSION['remarks'][$item_id] : '';
                $final_remark = $remarks_prefix . (!empty($custom_remark) ? " | " . $custom_remark : "");

                $stmt_detail->execute([$order_id, $item_id, $qty, $subtotal, $final_remark]);
            }

            // 3. Insert Sales/Payment Record
            $sales_id = 'SLS' . rand(1000, 9999);
            $sql_sales = "INSERT INTO sales (Sales_ID, Order_ID, Sales_Datetime, Total_Sales_Amount, Payment_Method) 
                          VALUES (?, ?, ?, ?, ?)";
            $stmt_sales = $conn->prepare($sql_sales);
            $stmt_sales->execute([$sales_id, $order_id, $datetime, $total_amount, $payment_method]);

            $conn->commit();

            // Clear cart session variables
            unset($_SESSION['cart']);
            unset($_SESSION['remarks']);

            header("Location: track_status.php?order_id=" . $order_id . "&status=success");
            exit();
        } catch (Exception $e) {
            $conn->rollBack();
            $error_message = "Failed to commit order details: " . $e->getMessage();
        }
    }
}

// Stage 1: Review Order & Load PayPal smart button
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['action'])) {
    header("Location: view_menu.php?cart=open");
    exit();
}

// Capture variables from POST form submission (menu page cart drawer)
$order_type = isset($_POST['order_type']) ? sanitize($_POST['order_type']) : 'Dine-In';
$table_number = isset($_POST['table_number']) ? sanitize($_POST['table_number']) : '';
$customer_phone = '';

if ($is_employee) {
    $customer_phone = isset($_POST['customer_phone']) ? sanitize($_POST['customer_phone']) : '';
} else {
    $customer_phone = isset($_SESSION['patron_phone']) ? $_SESSION['patron_phone'] : '';
}

// Retrieve cart items details for displaying summary
$checkout_items = [];
$subtotal_amount = 0.00;
$ids = array_keys($_SESSION['cart']);
$placeholders = str_repeat('?,', count($ids) - 1) . '?';

try {
    $stmt = $conn->prepare("SELECT * FROM menuitem WHERE Item_ID IN ($placeholders)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $qty = $_SESSION['cart'][$row['Item_ID']];
        $row['quantity'] = $qty;
        $row['subtotal'] = $row['Item_Price'] * $qty;
        $checkout_items[] = $row;
        $subtotal_amount += $row['subtotal'];
    }
} catch (PDOException $e) {
    die("Database query failed: " . $e->getMessage());
}

$sst_tax = $subtotal_amount * 0.06;
$grand_total = $subtotal_amount + $sst_tax;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Payment | Boss Burger Solo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/bold/style.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/style.css" />
    <!-- PayPal Smart SDK Script -->
    <script src="https://www.paypal.com/sdk/js?client-id=<?php echo PAYPAL_CLIENT_ID; ?>&currency=MYR"></script>
</head>

<body
    class="bg-stone-950 text-stone-200 selection:bg-red-600 selection:text-black min-h-screen flex flex-col relative pb-12">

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
                    class="text-[10px] md:text-xs font-black uppercase tracking-widest text-stone-400 hover:text-white transition flex items-center gap-2 bg-stone-900 px-4 py-2 rounded-lg">
                    <i class="ph ph-magnifying-glass text-lg"></i> <span class="hidden sm:inline">Track Order</span>
                </a>
                <a href="<?php echo BASE_PATH; ?>/customer/view_menu.php?cart=open"
                    class="text-[10px] md:text-xs font-black uppercase tracking-widest hover:text-stone-200 text-white transition flex items-center gap-2 bg-red-600 hover:bg-red-800 px-4 py-2 rounded-lg">
                    <i class="ph ph-shopping-cart text-lg"></i> <span class="hidden sm:inline">My Cart (<span
                            id="cart-count-bubble"><?php echo isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?></span>)</span>
                </a>
            </div>
        </div>
    </nav>

    <main class="relative z-10 w-full max-w-md mx-auto px-6 pt-32 flex-1 flex flex-col justify-center">

        <?php if (!empty($error_message)): ?>
            <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-2xl text-center">
                <p class="text-red-500 text-xs font-bold uppercase tracking-widest">
                    <?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php endif; ?>

        <header class="mb-6 text-center space-y-2">
            <h1 class="text-3xl font-black uppercase tracking-tighter text-white">Review Order</h1>
            <p class="text-stone-500 uppercase text-[9px] tracking-[0.3em] font-bold">Boss Burger Solo Checkout</p>
        </header>

        <div class="checkout-card rounded-[2.5rem] p-6 shadow-2xl space-y-6">
            <!-- Order Type details header -->
            <div class="flex justify-between items-center bg-stone-950 border border-stone-800 px-5 py-4 rounded-2xl">
                <div>
                    <span class="text-[9px] font-black uppercase tracking-widest text-stone-500">Order Method</span>
                    <h3 class="text-sm font-black uppercase text-white mt-0.5">
                        <?php echo htmlspecialchars($order_type); ?></h3>
                </div>
                <?php if ($order_type === 'Dine-In'): ?>
                    <div class="text-right">
                        <span class="text-[9px] font-black uppercase tracking-widest text-stone-500">Table</span>
                        <h3 class="text-sm font-black uppercase text-red-650 mt-0.5">Table
                            <?php echo htmlspecialchars($table_number); ?></h3>
                    </div>
                <?php endif; ?>
            </div>

            <!-- List of items review -->
            <div class="space-y-4 max-h-60 overflow-y-auto pr-1 no-scrollbar">
                <?php foreach ($checkout_items as $item):
                    $item_id = htmlspecialchars($item['Item_ID']);
                    $item_remark = isset($_SESSION['remarks'][$item_id]) ? htmlspecialchars($_SESSION['remarks'][$item_id]) : '';
                    ?>
                    <div class="flex gap-4 items-center border-b border-stone-800/50 pb-3 last:border-0 last:pb-0">
                        <?php if ($item['Item_Image']): ?>
                            <img src="../assets/items/<?php echo htmlspecialchars($item['Item_Image']); ?>"
                                onerror="this.src='https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=150&q=80'"
                                class="w-12 h-12 object-cover rounded-xl border border-stone-800 shrink-0">
                        <?php else: ?>
                            <div
                                class="w-12 h-12 bg-stone-900 rounded-xl border border-stone-800 flex items-center justify-center shrink-0">
                                <i class="ph ph-hamburger text-lg text-stone-600"></i>
                            </div>
                        <?php endif; ?>

                        <div class="flex-1 min-w-0">
                            <h4 class="font-black uppercase text-xs text-stone-250 truncate">
                                <?php echo htmlspecialchars($item['Item_Name']); ?></h4>
                            <p class="text-stone-500 text-[10px] mt-0.5">RM
                                <?php echo number_format($item['Item_Price'], 2); ?> × <?php echo $item['quantity']; ?></p>
                            <?php if ($item_remark): ?>
                                <p class="text-[9px] text-stone-500 italic uppercase mt-0.5 truncate">-
                                    <?php echo $item_remark; ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs font-bold text-stone-200">RM
                            <?php echo number_format($item['subtotal'], 2); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Total price calculation breakdown -->
            <div class="border-t border-stone-800 pt-4 space-y-2">
                <div class="flex justify-between items-center text-xs">
                    <span class="text-stone-500 font-bold uppercase tracking-wider">Subtotal</span>
                    <span class="text-stone-300 font-bold">RM <?php echo number_format($subtotal_amount, 2); ?></span>
                </div>
                <div class="flex justify-between items-center text-xs">
                    <span class="text-stone-500 font-bold uppercase tracking-wider">SST (6%)</span>
                    <span class="text-stone-300 font-bold">RM <?php echo number_format($sst_tax, 2); ?></span>
                </div>
                <div class="flex justify-between items-end pt-2 border-t border-stone-800/30">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-stone-500">Total
                            Payable</span>
                        <p class="text-[9px] text-stone-600 uppercase font-bold">Final Sandbox Amount</p>
                    </div>
                    <span class="text-2xl font-black text-white leading-none">RM
                        <?php echo number_format($grand_total, 2); ?></span>
                </div>
            </div>

            <!-- Payment Method Selector -->
            <div class="pt-4 border-t border-stone-800 space-y-3">
                <span class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Choose Payment Method</span>
                <div class="grid grid-cols-2 gap-3 bg-stone-950 p-1 rounded-2xl border border-stone-800">
                    <button id="pay-paypal-tab" type="button" class="py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-center bg-red-600 text-black shadow-md">
                        <i class="ph ph-paypal text-sm align-middle mr-1.5"></i> PayPal
                    </button>
                    <button id="pay-cash-tab" type="button" class="py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-center text-stone-500 hover:text-white">
                        <i class="ph ph-coins text-sm align-middle mr-1.5"></i> Cash
                    </button>
                </div>
            </div>

            <!-- PayPal Option Container -->
            <div id="paypal-section" class="space-y-4 pt-4">
                <div id="paypal-button-container"></div>
            </div>

            <!-- Cash Option Container -->
            <div id="cash-section" class="hidden space-y-4 pt-4">
                <form method="POST" action="confirm_order.php" id="cash-payment-form">
                    <input type="hidden" name="action" value="complete">
                    <input type="hidden" name="order_type" value="<?php echo htmlspecialchars($order_type); ?>">
                    <input type="hidden" name="table_number" value="<?php echo htmlspecialchars($table_number); ?>">
                    <input type="hidden" name="customer_phone" value="<?php echo htmlspecialchars($customer_phone); ?>">
                    <input type="hidden" name="payment_method" value="Cash">
                    <input type="hidden" name="payment_id" value="CASH_AT_COUNTER">
                    <input type="hidden" name="total_amount" value="<?php echo number_format($grand_total, 2, '.', ''); ?>">
                    
                    <button type="submit" class="w-full text-center bg-red-600 hover:bg-white text-black py-4 rounded-xl font-black uppercase text-xs tracking-[0.2em] transition-all active:scale-95 shadow-xl shadow-red-650/20">
                        Confirm & Pay at Counter
                    </button>
                </form>
            </div>

            <div class="text-center pt-2">
                <a href="view_menu.php?cart=open"
                    class="text-[10px] font-black uppercase tracking-widest text-stone-500 hover:text-white transition">
                    Cancel & Edit Tray
                </a>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const grandTotalValue = '<?php echo number_format($grand_total, 2, ".", ""); ?>';

            // Payment method tabs switcher logic
            const paypalTab = document.getElementById('pay-paypal-tab');
            const cashTab = document.getElementById('pay-cash-tab');
            const paypalSection = document.getElementById('paypal-section');
            const cashSection = document.getElementById('cash-section');

            if (paypalTab && cashTab) {
                paypalTab.addEventListener('click', () => {
                    paypalTab.className = 'py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-center bg-red-600 text-black shadow-md';
                    cashTab.className = 'py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-center text-stone-500 hover:text-white';
                    paypalSection.classList.remove('hidden');
                    cashSection.classList.add('hidden');
                });

                cashTab.addEventListener('click', () => {
                    cashTab.className = 'py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-center bg-red-600 text-black shadow-md';
                    paypalTab.className = 'py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all text-center text-stone-500 hover:text-white';
                    cashSection.classList.remove('hidden');
                    paypalSection.classList.add('hidden');
                });
            }

            paypal.Buttons({
                // Set up the transaction details
                createOrder: function (data, actions) {
                    return actions.order.create({
                        purchase_units: [{
                            amount: {
                                currency_code: 'MYR',
                                value: grandTotalValue
                            }
                        }]
                    });
                },

                // Finalize the transaction after authorization
                onApprove: function (data, actions) {
                    return actions.order.capture().then(function (details) {
                        // Payment complete! Programmatically submit order save request
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = 'confirm_order.php';

                        // Hidden post parameters for complete action
                        const params = {
                            action: 'complete',
                            order_type: '<?php echo $order_type; ?>',
                            table_number: '<?php echo $table_number; ?>',
                            customer_phone: '<?php echo $customer_phone; ?>',
                            payment_method: 'PayPal',
                            payment_id: details.id,
                            total_amount: grandTotalValue
                        };

                        for (const key in params) {
                            if (params.hasOwnProperty(key)) {
                                const hiddenField = document.createElement('input');
                                hiddenField.type = 'hidden';
                                hiddenField.name = key;
                                hiddenField.value = params[key];
                                form.appendChild(hiddenField);
                            }
                        }

                        document.body.appendChild(form);
                        form.submit();
                    });
                },

                onError: function (err) {
                    console.error('PayPal Lifecycle Error: ', err);
                    alert('PayPal payment could not be processed. Please check sandbox credentials or connection.');
                }
            }).render('#paypal-button-container');
        });
    </script>
</body>

</html>