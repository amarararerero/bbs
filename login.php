<?php
require './assets/db.php';
require './assets/config.php';

// AJAX check if customer phone already exists
if (isset($_GET['check_phone'])) {
    header('Content-Type: application/json');
    $phone = trim($_GET['check_phone']);
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM customer WHERE Customer_Phone = ?");
        $stmt->execute([$phone]);
        $exists = $stmt->fetchColumn() > 0;
        echo json_encode(['exists' => $exists]);
    } catch (PDOException $e) {
        echo json_encode(['exists' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login_type = isset($_POST['type']) ? $_POST['type'] : 'staff';

    if ($login_type == 'staff') {
        // Staff Authentication
        $employee_id = trim($_POST['employee_id']);
        $secret_code = trim($_POST['secret_code']);

        try {
            $stmt = $conn->prepare("SELECT * FROM employee WHERE Employee_ID = ? AND Employee_Contact = ?");
            $stmt->execute([$employee_id, $secret_code]);
            $row = $stmt->fetch();

            if ($row) {
                // Clear any patron session variables to avoid cross-role contamination
                unset($_SESSION['patron_phone']);
                unset($_SESSION['patron_name']);
                unset($_SESSION['cart']);
                unset($_SESSION['remarks']);

                $_SESSION['employee_id'] = $row['Employee_ID'];
                $_SESSION['employee_name'] = $row['Employee_Name'];
                $_SESSION['employee_role'] = $row['Employee_Role'];
                
                // Redirect based on exact role
                if (in_array($row['Employee_Role'], ['Admin', 'Manager'])) {
                    header("Location: " . BASE_PATH . "/manager/dashboard.php");
                } else {
                    header("Location: " . BASE_PATH . "/staff/pos.php");
                }
                exit();
            } else {
                $error_message = "Invalid Staff ID or Contact Code.";
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }

    } elseif ($login_type == 'customer') {
        // Customer / Patron Authentication
        $phone = trim($_POST['phone']);
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';

        try {
            // Check if customer exists
            $stmt = $conn->prepare("SELECT * FROM customer WHERE Customer_Phone = ?");
            $stmt->execute([$phone]);
            $patron = $stmt->fetch();

            if (!$patron) {
                $final_name = !empty($name) ? $name : 'New Patron';
                $insert_stmt = $conn->prepare("INSERT INTO customer (Customer_Phone, Customer_Name) VALUES (?, ?)");
                $insert_stmt->execute([$phone, $final_name]);
            } else {
                if (!empty($name)) {
                    $update_stmt = $conn->prepare("UPDATE customer SET Customer_Name = ? WHERE Customer_Phone = ?");
                    $update_stmt->execute([$name, $phone]);
                }
            }

            unset($_SESSION['employee_id']);
            unset($_SESSION['employee_name']);
            unset($_SESSION['employee_role']);

            // Set session variables
            $_SESSION['patron_phone'] = $phone;
            
            // Retrieve name to store in session
            $name_stmt = $conn->prepare("SELECT Customer_Name FROM customer WHERE Customer_Phone = ?");
            $name_stmt->execute([$phone]);
            $customer_name = $name_stmt->fetchColumn();
            $_SESSION['patron_name'] = $customer_name ? $customer_name : 'New Patron';

            header("Location: " . BASE_PATH . "/customer/view_menu.php");
            exit();
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Station | Boss Burger Solo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css" href="./assets/css/style.css" />
</head>
<body class="bg-stone-950 text-stone-200 selection:bg-red-600 selection:text-black overflow-hidden min-h-screen flex items-center justify-center">

    <div class="fixed inset-0 bg-[linear-gradient(to_right,#292524_1px,transparent_1px),linear-gradient(to_bottom,#292524_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_80%_80%_at_50%_50%,#000_10%,transparent_100%)] pointer-events-none z-0 opacity-30"></div>

    <main class="relative z-10 w-full max-w-md p-6">
        <div class="space-y-8">
            
            <div class="text-center">
                <div class="text-3xl font-black uppercase text-red-600 tracking-tighter italic">
                    Boss Burger<span class="text-white"> Solo</span>
                </div>
                <p class="text-stone-500 text-[10px] font-black uppercase tracking-[0.4em] mt-2">Authentication Station</p>
            </div>

            <div class="station-card rounded-[3rem] p-8 md:p-12 shadow-2xl">
                <div class="flex bg-stone-950 p-1 rounded-2xl mb-10 border border-stone-800">
                    <button id="btn-patron" onclick="switchMode('patron')" class="flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest bg-red-600 text-black transition-all">
                        Customer
                    </button>
                    <button id="btn-command" onclick="switchMode('command')" class="flex-1 py-3 rounded-xl text-[10px] font-black uppercase tracking-widest text-stone-500 hover:text-white transition-all">
                        Staff
                    </button>
                </div>

                <?php if ($error_message != ''): ?>
                    <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-xl text-center">
                        <p class="text-red-500 text-xs font-bold uppercase tracking-widest"><?php echo htmlspecialchars($error_message); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Patron Login Form -->
                <form id="form-patron" action="login.php" method="POST" class="space-y-6">
                    <input type="hidden" name="type" value="customer">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase tracking-widest text-stone-500 ml-2">Phone Number</label>
                        <div class="relative">
                            <span class="absolute left-6 top-1/2 -translate-y-1/2 text-red-600 font-bold text-sm">+60</span>
                            <input type="tel" name="phone" id="customer-phone" required placeholder="12-3456789" class="w-full bg-stone-950 border border-stone-800 rounded-2xl pl-16 pr-6 py-4 text-sm focus:border-red-600 outline-none transition-all">
                        </div>
                    </div>

                    <!-- Hidden Name Input field for New Customers -->
                    <div id="new-customer-name-wrapper" class="space-y-2 max-h-0 overflow-hidden opacity-0 transition-all duration-500 ease-in-out">
                        <label class="text-[10px] font-black uppercase tracking-widest text-amber-500 ml-2">Welcome! What should we call you?</label>
                        <input type="text" name="name" id="customer-name" placeholder="Your Full Name" class="w-full bg-stone-950 border border-stone-800 rounded-2xl px-6 py-4 text-sm focus:border-red-600 outline-none transition-all">
                    </div>
                    
                    <button type="submit" id="submit-patron-btn" class="w-full bg-red-600 hover:bg-white text-black py-5 rounded-full font-black uppercase text-xs tracking-[0.3em] transition-all active:scale-95 shadow-xl shadow-red-600/10">
                        Log In
                    </button>
                    <p class="text-[9px] text-stone-500 text-center mt-4">We use your phone number to keep in touch regarding your order.</p>
                </form>

                <!-- Staff Login Form -->
                <form id="form-command" action="login.php" method="POST" class="space-y-6 hidden">
                    <input type="hidden" name="type" value="staff">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase tracking-widest text-stone-500 ml-2">Staff ID</label>
                        <input type="text" name="employee_id" required placeholder="e.g. EMP01" class="w-full bg-stone-950 border border-stone-800 rounded-2xl px-6 py-4 text-sm focus:border-red-600 outline-none transition-all font-black text-white">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black uppercase tracking-widest text-stone-500 ml-2">Password</label>
                        <input type="password" name="secret_code" required placeholder="••••••••" class="w-full bg-stone-950 border border-stone-800 rounded-2xl px-6 py-4 text-sm focus:border-red-600 outline-none transition-all font-black text-white">
                    </div>
                    <button type="submit" class="w-full bg-stone-100 hover:bg-red-600 text-black py-5 rounded-full font-black uppercase text-xs tracking-[0.3em] transition-all active:scale-95 shadow-xl">
                        Authorize Entry
                    </button>
                </form>
            </div>
            
            <p class="text-center mt-10 text-[9px] text-stone-700 font-black uppercase tracking-[0.5em]">
                &copy; 2026 Boss Burger Solo
            </p>
        </div>
    </main>

    <script>
        function switchMode(mode) {
            const pBtn = document.getElementById('btn-patron');
            const cBtn = document.getElementById('btn-command');
            const pForm = document.getElementById('form-patron');
            const cForm = document.getElementById('form-command');

            if (mode === 'patron') {
                pBtn.classList.add('bg-red-600', 'text-black');
                pBtn.classList.remove('text-stone-500');
                cBtn.classList.remove('bg-red-600', 'text-black');
                cBtn.classList.add('text-stone-500', 'bg-transparent');
                pForm.classList.remove('hidden');
                cForm.classList.add('hidden');
            } else {
                cBtn.classList.add('bg-red-600', 'text-black');
                cBtn.classList.remove('text-stone-500');
                pBtn.classList.remove('bg-red-600', 'text-black');
                pBtn.classList.add('text-stone-500', 'bg-transparent');
                cForm.classList.remove('hidden');
                pForm.classList.add('hidden');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const patronForm = document.getElementById('form-patron');
            const phoneInput = document.getElementById('customer-phone');
            const nameWrapper = document.getElementById('new-customer-name-wrapper');
            const nameInput = document.getElementById('customer-name');
            const submitBtn = document.getElementById('submit-patron-btn');

            let isNewCheckDone = false;

            patronForm.addEventListener('submit', (e) => {
                if (isNewCheckDone) {
                    return; // Allow form submission to complete
                }

                e.preventDefault();

                const phoneVal = phoneInput.value.trim();
                if (!phoneVal) return;

                fetch(`login.php?check_phone=${encodeURIComponent(phoneVal)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.exists) {
                        isNewCheckDone = true;
                        patronForm.submit();
                    } else {
                        nameWrapper.classList.remove('max-h-0', 'opacity-0');
                        nameWrapper.classList.add('max-h-40', 'opacity-100', 'mt-4');
                        nameInput.required = true;
                        nameInput.focus();

                        submitBtn.textContent = 'Register & Enter';
                        submitBtn.classList.remove('bg-red-600');
                        submitBtn.classList.add('bg-amber-500', 'shadow-amber-500/10');

                        isNewCheckDone = true;
                    }
                })
                .catch(err => {
                    isNewCheckDone = true;
                    patronForm.submit();
                });
            });

            phoneInput.addEventListener('input', () => {
                if (isNewCheckDone) {
                    isNewCheckDone = false;
                    nameWrapper.classList.add('max-h-0', 'opacity-0');
                    nameWrapper.classList.remove('max-h-40', 'opacity-100', 'mt-4');
                    nameInput.required = false;
                    nameInput.value = '';
                    submitBtn.textContent = 'Log In';
                    submitBtn.classList.remove('bg-amber-500', 'shadow-amber-500/10');
                    submitBtn.classList.add('bg-red-600');
                }
            });
        });
    </script>
</body>
</html>
