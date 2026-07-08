<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = isset($_SESSION['employee_role']) ? $_SESSION['employee_role'] : '';
$emp_id = isset($_SESSION['employee_id']) ? $_SESSION['employee_id'] : '';
$base = defined('BASE_PATH') ? BASE_PATH : '/bbs';

// Access variables for easier rendering
$is_manager = in_array($role, ['Admin', 'Manager']);
$is_cashier = in_array($role, ['Cashier', 'Staff']);
?>
<aside class="fixed left-0 top-0 h-full w-20 md:w-64 bg-stone-900/50 backdrop-blur-xl border-r border-stone-800/50 z-50 flex flex-col">
    <div class="p-6">
        <div class="text-xl font-black uppercase text-red-600 tracking-tighter hidden md:block">
            BBS<span class="text-white"> Dashboard</span>
        </div>
        <div class="text-red-600 md:hidden flex justify-center">
            <i class="ph-fill ph-shield-check text-2xl"></i>
        </div>
    </div>

    <nav class="flex-1 px-4 space-y-2 mt-8 font-sans">
        <?php if ($is_manager): ?>
        <a href="<?php echo $base; ?>/manager/dashboard.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl <?php echo $current_page == 'dashboard.php' ? 'bg-red-600 text-black shadow-lg shadow-red-600/20' : 'text-stone-500 hover:bg-stone-800 hover:text-white'; ?> group transition-all">
            <i class="ph ph-chart-pie-slice text-xl"></i>
            <span class="text-[10px] font-black uppercase tracking-widest hidden md:block">Dashboard</span>
        </a>
        <?php endif; ?>
        
        <a href="<?php echo $base; ?>/staff/pos.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl <?php echo $current_page == 'pos.php' ? 'bg-red-600 text-black shadow-lg shadow-red-600/20' : 'text-stone-500 hover:bg-stone-800 hover:text-white'; ?> group transition-all">
            <i class="ph ph-monitor-play text-xl"></i>
            <span class="text-[10px] font-black uppercase tracking-widest hidden md:block">Live POS</span>
        </a>

        <a href="<?php echo $base; ?>/staff/editmenu.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl <?php echo in_array($current_page, ['editmenu.php', 'edititem.php']) ? 'bg-red-600 text-black shadow-lg shadow-red-600/20' : 'text-stone-500 hover:bg-stone-800 hover:text-white'; ?> group transition-all">
            <i class="ph ph-cooking-pot text-xl"></i>
            <span class="text-[10px] font-black uppercase tracking-widest hidden md:block">Manage Menu</span>
        </a>

        <a href="<?php echo $base; ?>/customer/view_menu.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl <?php echo $current_page == 'view_menu.php' ? 'bg-red-600 text-black shadow-lg shadow-red-600/20' : 'text-stone-500 hover:bg-stone-800 hover:text-white'; ?> group transition-all">
            <i class="ph ph-shopping-cart text-xl"></i>
            <span class="text-[10px] font-black uppercase tracking-widest hidden md:block">Take Order</span>
        </a>

        <?php if ($is_manager): ?>
        <a href="<?php echo $base; ?>/manager/sale.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl <?php echo $current_page == 'sale.php' ? 'bg-red-600 text-black shadow-lg shadow-red-600/20' : 'text-stone-500 hover:bg-stone-800 hover:text-white'; ?> group transition-all">
            <i class="ph ph-receipt text-xl"></i>
            <span class="text-[10px] font-black uppercase tracking-widest hidden md:block">Sales Report</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="p-4 border-t border-stone-800 font-sans">
        <div class="px-4 py-4 mb-2 hidden md:block">
            <p class="text-[9px] text-stone-500 uppercase tracking-widest font-bold">Current User</p>
            <p class="text-xs font-black text-white mt-1 uppercase"><?php echo htmlspecialchars($emp_id); ?></p>
            <p class="text-[9px] text-stone-500 uppercase tracking-widest font-bold mt-2">Role</p>
            <p class="text-[10px] font-bold text-red-500 mt-1 uppercase"><?php echo htmlspecialchars($role); ?></p>
        </div>
        <a href="<?php echo $base; ?>/logout.php" class="flex items-center gap-4 px-4 py-4 text-stone-500 hover:text-red-500 transition-colors rounded-2xl hover:bg-red-500/10">
            <i class="ph ph-sign-out text-xl"></i>
            <span class="text-[10px] font-black uppercase tracking-widest hidden md:block">Sign Out</span>
        </a>
    </div>
</aside>
