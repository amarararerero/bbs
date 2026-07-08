<?php
require '../assets/db.php';
require '../assets/config.php';

header('Content-Type: application/json');

$action = isset($_POST['action']) ? $_POST['action'] : '';
$id = isset($_POST['id']) ? $_POST['id'] : '';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['remarks'])) {
    $_SESSION['remarks'] = [];
}

if ($action == 'add' && $id) {
    $qty = isset($_POST['qty']) ? intval($_POST['qty']) : 1;
    $remark = isset($_POST['remark']) ? sanitize($_POST['remark']) : '';
    
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] += $qty;
    } else {
        $_SESSION['cart'][$id] = $qty;
    }
    
    if (!empty($remark)) {
        $_SESSION['remarks'][$id] = $remark;
    }
} elseif ($action == 'plus' && $id) {
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]++;
    }
} elseif ($action == 'minus' && $id) {
    if (isset($_SESSION['cart'][$id])) {
        if ($_SESSION['cart'][$id] > 1) {
            $_SESSION['cart'][$id]--;
        } else {
            unset($_SESSION['cart'][$id]);
            unset($_SESSION['remarks'][$id]);
        }
    }
} elseif ($action == 'remove' && $id) {
    unset($_SESSION['cart'][$id]);
    unset($_SESSION['remarks'][$id]);
} elseif ($action == 'update_remark' && $id) {
    $remark = isset($_POST['remark']) ? sanitize($_POST['remark']) : '';
    $_SESSION['remarks'][$id] = $remark;
}

// Generate HTML and totals
$html = '';
$grand_total = 0;
$count = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    
    try {
        $stmt = $conn->prepare("SELECT * FROM menuitem WHERE Item_ID IN ($placeholders)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
        
        foreach ($rows as $row) {
            $item_id = $row['Item_ID'];
            $qty = $_SESSION['cart'][$item_id];
            $count += $qty;
            $subtotal = $row['Item_Price'] * $qty;
            $grand_total += $subtotal;
            
            $img = htmlspecialchars($row['Item_Image'] ? $row['Item_Image'] : '');
            $name = htmlspecialchars($row['Item_Name']);
            $price_fmt = number_format($row['Item_Price'], 2);
            $item_remark = isset($_SESSION['remarks'][$item_id]) ? htmlspecialchars($_SESSION['remarks'][$item_id]) : '';
            
            $img_html = $img ? "<img src='../assets/items/$img' onerror=\"this.src='https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=150&q=80'\" class='w-16 h-16 object-cover rounded-xl border border-stone-850 shrink-0'>" : "<div class='w-16 h-16 bg-stone-850 rounded-xl border border-stone-800 flex items-center justify-center shrink-0'><i class='ph ph-hamburger text-2xl text-stone-600'></i></div>";
            
            $html .= "
            <div class='bg-stone-900/40 border border-stone-800 p-4 rounded-2xl flex flex-col gap-4 relative group' id='cart-row-$item_id'>
                <div class='flex gap-4 items-center w-full'>
                    $img_html
                    <div class='flex-1 min-w-0'>
                        <h4 class='font-black uppercase text-sm text-stone-200 truncate pr-6'>$name</h4>
                        <p class='text-red-650 font-bold text-xs mt-0.5'>RM $price_fmt</p>
                    </div>
                    <div class='flex flex-col items-end gap-2 shrink-0'>
                        <button type='button' onclick='updateCart(\"remove\", \"$item_id\")' class='text-stone-650 hover:text-red-500 transition absolute top-4 right-4 bg-stone-950 rounded-full w-6 h-6 flex items-center justify-center'>
                            <i class='ph-bold ph-x text-[10px]'></i>
                        </button>
                        <div class='flex items-center gap-3 bg-stone-950 border border-stone-850 rounded-lg px-2 py-1.5 mt-4 shadow-inner'>
                            <button type='button' onclick='updateCart(\"minus\", \"$item_id\")' class='text-stone-500 hover:text-red-650 transition active:scale-95'><i class='ph-bold ph-minus text-xs'></i></button>
                            <span class='text-xs font-black w-4 text-center text-white'>$qty</span>
                            <button type='button' onclick='updateCart(\"plus\", \"$item_id\")' class='text-stone-500 hover:text-red-650 transition active:scale-95'><i class='ph-bold ph-plus text-xs'></i></button>
                        </div>
                    </div>
                </div>
                <div class='w-full'>
                    <input type='text' placeholder='Add item remarks (e.g. no onions)...' value=\"$item_remark\" onchange=\"updateRemark('$item_id', this.value)\" class='w-full bg-stone-950 border border-stone-800 rounded-xl px-4 py-2.5 text-xs text-stone-400 focus:outline-none focus:border-red-650 transition font-medium'>
                </div>
            </div>";
        }
    } catch (PDOException $e) {
        // Suppress database connection errors in output JSON
    }
}

if ($html === '') {
    $html = "
    <div class='flex items-center justify-center text-stone-500 text-sm h-full flex-col gap-4 py-20'>
        <i class='ph ph-shopping-cart text-5xl'></i>
        <p>Your tray is currently empty.</p>
    </div>";
}

// SST 6% Calculation
$grand_total_sst = $grand_total * 1.06;

echo json_encode([
    'status' => 'success',
    'count' => $count,
    'total' => 'RM ' . number_format($grand_total_sst, 2),
    'html' => $html,
    'empty' => empty($_SESSION['cart'])
]);
?>
