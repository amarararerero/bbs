<?php
require '../assets/db.php';
require '../assets/config.php';

check_role(['Admin', 'Manager', 'Cashier', 'Staff']);

$success_message = isset($_SESSION['success_msg']) ? $_SESSION['success_msg'] : '';
$error_message = isset($_SESSION['error_msg']) ? $_SESSION['error_msg'] : '';
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'toggle_active') {
        $item_id = sanitize($_POST['item_id']);
        $current_status = intval($_POST['status']);
        $new_status = $current_status === 1 ? 0 : 1;

        try {
            $status_stmt = $conn->prepare("UPDATE menuitem SET Is_Active = ? WHERE Item_ID = ?");
            $status_stmt->execute([$new_status, $item_id]);
            $action_word = $new_status === 1 ? 'activated' : 'deactivated';
            $_SESSION['success_msg'] = "Menu item status updated. Item is now $action_word.";
        } catch (PDOException $e) {
            $_SESSION['error_msg'] = "Database error: " . $e->getMessage();
        }
    }

    header("Location: editmenu.php");
    exit();
}

try {
    $categories = $conn->query("SELECT * FROM menucategory ORDER BY Category_Name")->fetchAll();
    
    // Fetch menu items with category name
    $menu_query = "SELECT mi.*, mc.Category_Name FROM menuitem mi JOIN menucategory mc ON mi.Category_ID = mc.Category_ID ORDER BY mc.Category_Name, mi.Item_Name";
    $menu_result = $conn->query($menu_query)->fetchAll();

    $menu_items_by_cat = [];
    foreach ($menu_result as $row) {
        $menu_items_by_cat[$row['Category_Name']][] = $row;
    }
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Menu | Boss Burger Solo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/fill/style.css" />
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/bold/style.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/style.css" />
</head>
<body class="bg-stone-950 text-stone-200 selection:bg-red-650 selection:text-black min-h-screen flex font-sans overflow-x-hidden">

    <!-- Sidebar Inclusion -->
    <?php include '../shared/sidebar.php'; ?>

    <!-- Main Content Panel -->
    <main class="flex-1 ml-20 md:ml-64 p-6 md:p-10 flex flex-col relative">
        <div class="fixed inset-0 bg-[linear-gradient(to_right,#292524_1px,transparent_1px),linear-gradient(to_bottom,#292524_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_80%_80%_at_50%_50%,#000_10%,transparent_100%)] pointer-events-none z-0 opacity-20"></div>

        <!-- Header bar -->
        <header class="relative z-10 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8 shrink-0">
            <div>
                <h1 class="text-3xl font-black uppercase tracking-tight text-white flex items-center gap-3">
                    <span class="inline-block w-2.5 h-6 bg-red-600 rounded-full"></span>
                    Manage Menu
                </h1>
                <p class="text-stone-500 uppercase text-[9px] tracking-[0.3em] font-bold mt-1">Configure catalog offerings</p>
            </div>
            <a href="edititem.php" class="bg-red-600 hover:bg-red-700 text-black px-5 py-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all shadow-lg shadow-red-650/10 flex items-center gap-2">
                <i class="ph-bold ph-plus text-sm"></i> Add New Item
            </a>
        </header>

        <!-- Notification Alerts -->
        <?php if (!empty($success_message)): ?>
            <div class="relative z-10 mb-6 p-4 bg-emerald-900/20 border border-emerald-800/50 rounded-2xl flex items-center gap-3">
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

        <!-- Catalog list grouped by category -->
        <div class="relative z-10 space-y-12 pb-16">
            <?php foreach ($menu_items_by_cat as $cat_name => $items): ?>
                <div class="space-y-4">
                    <div class="flex items-center gap-4">
                        <h2 class="text-xs font-black uppercase tracking-[0.4em] text-stone-500"><?php echo htmlspecialchars($cat_name); ?></h2>
                        <div class="h-px bg-stone-900 flex-1"></div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                        <?php foreach ($items as $item): ?>
                            <div class="menu-card rounded-2xl p-5 flex flex-col justify-between gap-4 <?php echo $item['Is_Active'] == 0 ? 'opacity-55' : ''; ?>">
                                
                                <div class="flex gap-4">
                                    <?php if ($item['Item_Image']): ?>
                                        <img src="../assets/items/<?php echo htmlspecialchars($item['Item_Image']); ?>" 
                                             onerror="this.src='https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=150&q=80'" 
                                             class="w-16 h-16 object-cover rounded-xl border border-stone-900 shrink-0">
                                    <?php else: ?>
                                        <div class="w-16 h-16 bg-stone-900 rounded-xl border border-stone-850 flex items-center justify-center shrink-0">
                                            <i class="ph ph-hamburger text-2xl text-stone-600"></i>
                                        </div>
                                    <?php endif; ?>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <h4 class="font-black uppercase text-sm text-stone-250 truncate leading-none">
                                                <?php echo htmlspecialchars($item['Item_Name']); ?>
                                            </h4>
                                            <span class="text-red-650 font-bold text-xs shrink-0">RM <?php echo number_format($item['Item_Price'], 2); ?></span>
                                        </div>
                                        
                                        <div class="flex gap-1.5 mt-2 flex-wrap">
                                            <span class="text-[8px] font-black uppercase tracking-wider bg-stone-950 border border-stone-850 px-2 py-0.5 rounded-md text-stone-500">ID: <?php echo htmlspecialchars($item['Item_ID']); ?></span>
                                            <?php if ($item['IS_Signature'] == 1): ?>
                                                <span class="text-[8px] font-black uppercase tracking-wider bg-amber-950/40 border border-amber-900/30 px-2 py-0.5 rounded-md text-amber-500 flex items-center gap-1">
                                                    <i class="ph-fill ph-star"></i> Signature
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($item['Is_Active'] == 1): ?>
                                                <span class="text-[8px] font-black uppercase tracking-wider bg-emerald-950/40 border border-emerald-900/30 px-2 py-0.5 rounded-md text-emerald-500">Active</span>
                                            <?php else: ?>
                                                <span class="text-[8px] font-black uppercase tracking-wider bg-stone-900 border border-stone-800 px-2 py-0.5 rounded-md text-stone-500">Inactive</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <p class="text-stone-500 text-[10px] mt-3 line-clamp-2 leading-relaxed font-sans">
                                            <?php echo htmlspecialchars($item['Item_Description']); ?>
                                        </p>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="pt-3 border-t border-stone-900 flex justify-between items-center gap-3">
                                    <a href="edititem.php?id=<?php echo urlencode($item['Item_ID']); ?>" 
                                       class="flex-1 bg-stone-900 border border-stone-850 hover:border-red-650 text-stone-300 hover:text-white py-2 rounded-xl text-[10px] font-black uppercase tracking-widest text-center transition-all active:scale-95 block">
                                        Edit Details
                                    </a>
                                    
                                    <form method="POST" action="editmenu.php" class="flex-1 flex">
                                        <input type="hidden" name="action" value="toggle_active">
                                        <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($item['Item_ID']); ?>">
                                        <input type="hidden" name="status" value="<?php echo $item['Is_Active']; ?>">
                                        
                                        <?php if ($item['Is_Active'] == 1): ?>
                                            <button type="submit" class="w-full bg-stone-900 border border-stone-850 hover:border-red-650 text-red-500 hover:bg-red-950/20 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all active:scale-95 text-center flex items-center justify-center gap-1.5">
                                                <i class="ph ph-eye-slash text-xs"></i> Deactivate
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="w-full bg-stone-900 border border-stone-850 hover:border-emerald-650 text-emerald-500 hover:bg-emerald-950/20 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all active:scale-95 text-center flex items-center justify-center gap-1.5">
                                                <i class="ph ph-eye text-xs"></i> Activate
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

</body>
</html>