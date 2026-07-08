<?php
// config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sanitize inputs
function sanitize($data)
{
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8'); // Cut out the (') to avoid SQL injection attacks
}

// Session check for customers & staff
function check_login()
{
    if (!isset($_SESSION['patron_phone']) && !isset($_SESSION['employee_id'])) {
        header("Location: " . BASE_PATH . "/login.php");
        exit();
    }
}

// Session check for specific back-office roles
function check_role($roles = [])
{
    if (!isset($_SESSION['employee_id']) || !isset($_SESSION['employee_role']) || !in_array($_SESSION['employee_role'], $roles)) {
        header("Location: " . BASE_PATH . "/login.php");
        exit();
    }
}

// PayPal Sandbox Config
if (!defined('PAYPAL_CLIENT_ID')) {
    define('PAYPAL_CLIENT_ID', 'ASuvFhluISYFdRSYlfCftzGgZNv56hXBB5tI-dB_NYhIOdmR3Hq8NE52lYROZ6XR8doOWDtFke8pfSdW');
}

// Function to render order cards
function render_order_card($order, $next_status)
{
    $order_id = htmlspecialchars($order['Order_ID']);
    $order_type = htmlspecialchars($order['Order_Type']);
    $cust_name = htmlspecialchars($order['Customer_Name'] ?? 'Patron');
    $cust_phone = htmlspecialchars($order['Customer_Phone'] ?? 'Anonymous');
    $elapsed = $order['elapsed'];

    // Payment Method Badge
    $pay_method = htmlspecialchars($order['Payment_Method'] ?? 'PayPal');
    if ($pay_method === 'Cash') {
        $pay_badge = "<span class='text-[9px] font-black uppercase tracking-wider text-amber-500 bg-amber-950/30 px-1.5 py-0.5 rounded border border-amber-900/30'>Cash</span>";
    } else {
        $pay_badge = "<span class='text-[9px] font-black uppercase tracking-wider text-emerald-500 bg-emerald-950/30 px-1.5 py-0.5 rounded border border-emerald-900/30'>$pay_method</span>";
    }

    // Choose status class details
    $status_color = 'stone';
    $btn_text = 'Advance';
    $btn_class = 'bg-stone-850 hover:bg-stone-800 text-stone-300';
    $badge_class = 'bg-stone-900 border-stone-850 text-stone-400';
    $glow_border = '';

    if ($order['Order_Status'] === 'Pending') {
        $status_color = 'red';
        $btn_text = 'Start Cooking';
        $btn_class = 'bg-red-600 hover:bg-red-700 text-black shadow-lg shadow-red-650/20';
        $badge_class = 'bg-red-950/20 border-red-900/40 text-red-400';
        if ($elapsed >= 10) {
            $glow_border = 'border-red-600 shadow-lg shadow-red-950/20';
        }
    } elseif ($order['Order_Status'] === 'Preparing') {
        $status_color = 'amber';
        $btn_text = 'Mark Ready';
        $btn_class = 'bg-amber-500 hover:bg-amber-600 text-black shadow-lg shadow-amber-500/20';
        $badge_class = 'bg-amber-950/20 border-amber-900/40 text-amber-400';
    } elseif ($order['Order_Status'] === 'Ready') {
        $status_color = 'emerald';
        $btn_text = 'Complete Order';
        $btn_class = 'bg-emerald-600 hover:bg-emerald-700 text-black shadow-lg shadow-emerald-650/20';
        $badge_class = 'bg-emerald-950/20 border-emerald-900/40 text-emerald-400';
    }

    // Table/Takeaway formatting
    $items = $order['items'];

    echo "
    <div id='order-card-$order_id' class='pos-card rounded-2xl p-5 border border-stone-850 flex flex-col gap-4 relative $glow_border'>
        
        <!-- Order Card Header -->
        <div class='flex justify-between items-start gap-4'>
            <div>
                <span class='text-[10px] font-black text-white uppercase tracking-wider bg-stone-900 border border-stone-800 px-2.5 py-1 rounded-lg'>
                    $order_id
                </span>
                <span class='text-[9px] font-black uppercase tracking-widest px-2 py-0.5 rounded border ml-1.5 $badge_class'>
                    $order_type
                </span>
            </div>
            
            <div class='text-right'>
                <span class='text-[10px] font-black uppercase tracking-wider text-stone-500 flex items-center gap-1'>
                    <i class='ph ph-clock text-xs'></i> {$elapsed}m ago
                </span>
            </div>
        </div>
 
        <!-- Customer details -->
        <div class='bg-stone-950/40 border border-stone-900 rounded-xl px-3.5 py-2.5 flex flex-col gap-1.5'>
            <div class='flex justify-between text-[10px]'>
                <span class='text-stone-500 font-bold uppercase tracking-wider'>Customer</span>
                <span class='text-stone-300 font-black truncate max-w-[150px]'>$cust_name</span>
            </div>
            <div class='flex justify-between text-[10px]'>
                <span class='text-stone-500 font-bold uppercase tracking-wider'>Contact</span>
                <span class='text-stone-400 font-mono'>$cust_phone</span>
            </div>
            <div class='flex justify-between items-center text-[10px]'>
                <span class='text-stone-500 font-bold uppercase tracking-wider'>Payment</span>
                $pay_badge
            </div>
        </div>
 
        <!-- Ordered Items list -->
        <div class='space-y-2 py-1 flex-1 min-h-[50px] max-h-32 overflow-y-auto no-scrollbar'>
    ";

    foreach ($items as $item) {
        $qty = intval($item['Quantity']);
        $item_name = htmlspecialchars($item['Item_Name']);
        $remark = htmlspecialchars($item['Remark'] ?? '');

        // Strip out table/takeaway prefix in remark details for simpler kitchen view
        if (strpos($remark, ' | ') !== false) {
            $parts = explode(' | ', $remark, 2);
            $remark_details = $parts[1];
        } else {
            // Check if remark is just table/takeaway details
            if (preg_match('/^(Table \d+|Takeaway)$/i', $remark)) {
                $remark_details = '';
            } else {
                $remark_details = $remark;
            }
        }

        echo "
            <div class='flex flex-col border-b border-stone-850/30 pb-2 last:border-0 last:pb-0'>
                <div class='flex justify-between items-center text-xs'>
                    <span class='text-stone-300 font-bold'>$item_name</span>
                    <span class='text-red-650 font-black text-xs'>×$qty</span>
                </div>
        ";
        if (!empty($remark_details)) {
            echo "
                <p class='text-[9px] text-amber-500 font-semibold italic mt-0.5 uppercase'>- $remark_details</p>
            ";
        }
        echo "</div>";
    }

    echo "
        </div>

        <!-- Card Action Footer -->
        <div class='pt-3 border-t border-stone-850/50 flex gap-2'>
            <button onclick=\"updateOrderStatus('$order_id', '$next_status')\" type='button' class='w-full py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest text-center transition-all active:scale-95 $btn_class'>
                $btn_text
            </button>
        </div>
    </div>
    ";
}
?>