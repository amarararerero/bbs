<?php
require '../assets/db.php';
require '../assets/config.php';

// Force Staff Login
check_role(['Admin', 'Manager', 'Cashier', 'Staff']);

$item_id = isset($_GET['id']) ? sanitize($_GET['id']) : '';
$is_edit = !empty($item_id);

$error_message = '';
$item = [
    'Item_ID' => '',
    'Item_Name' => '',
    'Category_ID' => '',
    'Item_Price' => '',
    'Item_Description' => '',
    'Item_Image' => '',
    'IS_Signature' => 0
];

// Fetch the existing menu item details if in Edit mode
if ($is_edit) {
    try {
        $stmt = $conn->prepare("SELECT * FROM menuitem WHERE Item_ID = ?");
        $stmt->execute([$item_id]);
        $fetched_item = $stmt->fetch();
        
        if (!$fetched_item) {
            $_SESSION['error_msg'] = "Error: Menu item with ID '$item_id' not found.";
            header("Location: editmenu.php");
            exit();
        }
        $item = $fetched_item;
    } catch (PDOException $e) {
        die("Database query error: " . $e->getMessage());
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_img = '';
    
    // Determine the Item ID to use for the file name
    $id_to_use = $is_edit ? $item_id : sanitize($_POST['item_id']);
    
    // 1. Process File Upload if a file was provided
    if (isset($_FILES['item_image_file']) && $_FILES['item_image_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['item_image_file']['tmp_name'];
        $fileName = $_FILES['item_image_file']['name'];
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        $newFileName = strtolower($id_to_use) . '.' . $fileExtension;
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $uploadFileDir = '../assets/items/';
            
            // Ensure folder exists
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            
            $dest_path = $uploadFileDir . $newFileName;
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $item_img = $newFileName;
            } else {
                $error_message = 'Error moving the uploaded file to assets folder.';
            }
        } else {
            $error_message = 'Upload failed. Allowed extensions: ' . implode(', ', $allowedExtensions);
        }
    }

    // 2. Process form data if upload succeeded or wasn't sent
    if (empty($error_message)) {
        if ($is_edit) {
            // Edit Mode POST
            $item_name = sanitize($_POST['item_name']);
            $category_id = intval($_POST['category_id']);
            $item_price = floatval($_POST['item_price']);
            $item_desc = sanitize($_POST['item_description']);
            
            // Manual path override
            $manual_img = sanitize($_POST['item_image']);
            
            if (!empty($item_img)) {
                // Use uploaded file
                $final_img = $item_img;
            } elseif (!empty($manual_img)) {
                // Use override input
                $final_img = $manual_img;
            } else {
                // Keep old item image
                $final_img = $item['Item_Image'];
            }
            
            $is_signature = isset($_POST['is_signature']) ? 1 : 0;

            if (!empty($item_name) && $item_price > 0) {
                try {
                    $update_stmt = $conn->prepare("UPDATE menuitem SET Item_Name = ?, Category_ID = ?, Item_Price = ?, Item_Description = ?, Item_Image = ?, IS_Signature = ? WHERE Item_ID = ?");
                    $update_stmt->execute([$item_name, $category_id, $item_price, $item_desc, $final_img, $is_signature, $item_id]);
                    $_SESSION['success_msg'] = "Menu item '$item_name' updated successfully.";
                    header("Location: editmenu.php");
                    exit();
                } catch (PDOException $e) {
                    $error_message = "Database error: " . $e->getMessage();
                }
            } else {
                $error_message = "Error: Invalid inputs. Please check required fields.";
            }
        } else {
            // Add Mode POST
            $new_item_id = sanitize($_POST['item_id']);
            $item_name = sanitize($_POST['item_name']);
            $category_id = intval($_POST['category_id']);
            $item_price = floatval($_POST['item_price']);
            $item_desc = sanitize($_POST['item_description']);
            
            $manual_img = sanitize($_POST['item_image']);
            $final_img = !empty($item_img) ? $item_img : (!empty($manual_img) ? $manual_img : '');
            
            $is_signature = isset($_POST['is_signature']) ? 1 : 0;

            if (!empty($new_item_id) && !empty($item_name) && $item_price > 0) {
                try {
                    // Check duplicates
                    $check_stmt = $conn->prepare("SELECT COUNT(*) FROM menuitem WHERE Item_ID = ?");
                    $check_stmt->execute([$new_item_id]);
                    if ($check_stmt->fetchColumn() > 0) {
                        $error_message = "Error: Item ID '$new_item_id' already exists.";
                        // Keep input values
                        $item = [
                            'Item_ID' => $new_item_id,
                            'Item_Name' => $item_name,
                            'Category_ID' => $category_id,
                            'Item_Price' => $item_price,
                            'Item_Description' => $item_desc,
                            'Item_Image' => $final_img,
                            'IS_Signature' => $is_signature
                        ];
                    } else {
                        $insert_stmt = $conn->prepare("INSERT INTO menuitem (Item_ID, Item_Name, Category_ID, Item_Price, Item_Description, Item_Image, IS_Signature, Is_Active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                        $insert_stmt->execute([$new_item_id, $item_name, $category_id, $item_price, $item_desc, $final_img, $is_signature]);
                        $_SESSION['success_msg'] = "Menu item '$item_name' added successfully.";
                        header("Location: editmenu.php");
                        exit();
                    }
                } catch (PDOException $e) {
                    $error_message = "Database error: " . $e->getMessage();
                }
            } else {
                $error_message = "Error: Invalid inputs. Please check required fields.";
            }
        }
    }
}

// Fetch categories for the select dropdown
try {
    $categories = $conn->query("SELECT * FROM menucategory ORDER BY Category_Name")->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit Menu Item' : 'Add Menu Item'; ?> | Boss Burger Solo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css" />
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/bold/style.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/style.css" />
</head>
<body class="bg-stone-950 text-stone-200 selection:bg-red-650 selection:text-black min-h-screen flex font-sans overflow-x-hidden">

    <!-- Sidebar Inclusion -->
    <?php include '../shared/sidebar.php'; ?>

    <!-- Main Content Panel -->
    <main class="flex-1 ml-20 md:ml-64 p-6 md:p-10 flex flex-col relative justify-center items-center">
        <div class="fixed inset-0 bg-[linear-gradient(to_right,#292524_1px,transparent_1px),linear-gradient(to_bottom,#292524_1px,transparent_1px)] bg-[size:48px_48px] [mask-image:radial-gradient(ellipse_80%_80%_at_50%_50%,#000_10%,transparent_100%)] pointer-events-none z-0 opacity-20"></div>

        <div class="w-full max-w-xl relative z-10 space-y-6 my-8">
            <!-- Header/Back Nav -->
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-black uppercase tracking-tight text-white flex items-center gap-3">
                        <span class="inline-block w-2.5 h-6 bg-red-600 rounded-full"></span>
                        <?php echo $is_edit ? 'Edit Menu Item' : 'Add Menu Item'; ?>
                    </h1>
                    <p class="text-stone-500 uppercase text-[9px] tracking-[0.3em] font-bold mt-1">
                        <?php echo $is_edit ? 'Update item: ' . htmlspecialchars($item['Item_ID']) : 'Insert new flavor in catalog'; ?>
                    </p>
                </div>
                <a href="editmenu.php" class="bg-stone-900 border border-stone-850 hover:border-stone-755 text-stone-300 hover:text-white px-4 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all flex items-center gap-2">
                    <i class="ph ph-arrow-left text-xs"></i> Back
                </a>
            </div>

            <!-- Error Alerts -->
            <?php if (!empty($error_message)): ?>
                <div class="p-4 bg-red-900/20 border border-red-800/50 rounded-2xl flex items-center gap-3">
                    <i class="ph-fill ph-warning-circle text-red-500 text-xl"></i>
                    <p class="text-red-400 text-xs font-bold uppercase tracking-wider"><?php echo htmlspecialchars($error_message); ?></p>
                </div>
            <?php endif; ?>

            <!-- Form Card -->
            <div class="form-card rounded-[2rem] p-8 shadow-2xl">
                <form method="POST" action="edititem.php<?php echo $is_edit ? '?id=' . urlencode($item_id) : ''; ?>" enctype="multipart/form-data" class="space-y-6">
                    
                    <div class="space-y-1.5">
                        <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">
                            Item ID <?php echo $is_edit ? '(Cannot be changed)' : '(Unique shortcode, e.g. B8)'; ?>
                        </label>
                        <input type="text" name="item_id" value="<?php echo htmlspecialchars($item['Item_ID']); ?>" 
                               <?php echo $is_edit ? 'readonly' : 'required'; ?> placeholder="e.g. B8" 
                               class="w-full bg-stone-950 border border-stone-850 rounded-xl px-4 py-4 text-xs text-white focus:border-red-600 outline-none font-bold uppercase transition <?php echo $is_edit ? 'bg-stone-950/50 text-stone-400 cursor-not-allowed border-stone-900' : ''; ?>">
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Item Name</label>
                        <input type="text" name="item_name" value="<?php echo htmlspecialchars($item['Item_Name'], ENT_QUOTES); ?>" required placeholder="e.g. Double Cheeseburger" 
                               class="w-full bg-stone-950 border border-stone-850 rounded-xl px-4 py-4 text-xs text-white focus:border-red-600 outline-none font-medium transition">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Category</label>
                            <select name="category_id" required 
                                    class="w-full bg-stone-950 border border-stone-850 rounded-xl px-4 py-4 text-xs text-stone-300 focus:border-red-600 outline-none font-bold transition">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['Category_ID']; ?>" <?php echo $cat['Category_ID'] == $item['Category_ID'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['Category_Name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Price (RM)</label>
                            <input type="number" step="0.01" name="item_price" value="<?php echo htmlspecialchars($item['Item_Price']); ?>" required placeholder="14.90" 
                                   class="w-full bg-stone-950 border border-stone-850 rounded-xl px-4 py-4 text-xs text-white focus:border-red-600 outline-none font-mono font-bold transition">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Description</label>
                        <textarea name="item_description" rows="4" placeholder="Describe the flavors of this masterwork item..." 
                                  class="w-full bg-stone-950 border border-stone-850 rounded-xl px-4 py-4 text-xs text-white focus:border-red-600 outline-none font-medium transition resize-none"><?php echo htmlspecialchars($item['Item_Description'], ENT_QUOTES); ?></textarea>
                    </div>

                    <!-- Photo Section -->
                    <div class="space-y-4 border-t border-stone-900 pt-4">
                        
                        <?php if ($is_edit && !empty($item['Item_Image'])): ?>
                            <div class="flex items-center gap-4 bg-stone-950/40 p-4 rounded-2xl border border-stone-900">
                                <img src="../assets/items/<?php echo htmlspecialchars($item['Item_Image']); ?>" 
                                     onerror="this.src='https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=150&q=80'" 
                                     class="w-16 h-16 object-cover rounded-xl border border-stone-900 shrink-0">
                                <div>
                                    <p class="text-[8px] text-stone-600 font-bold uppercase tracking-wider">Current Image</p>
                                    <p class="text-xs text-stone-300 font-mono font-bold mt-0.5 truncate max-w-[250px]"><?php echo htmlspecialchars($item['Item_Image']); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="space-y-1.5">
                            <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Upload New Photo</label>
                            <input type="file" name="item_image_file" accept="image/jpeg, image/png, image/jpg, image/webp" 
                                   class="w-full bg-stone-950 border border-stone-850 rounded-xl px-4 py-3 text-xs text-stone-400 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-black file:uppercase file:bg-red-600 file:text-black hover:file:bg-red-750 transition-all cursor-pointer">
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[9px] font-black uppercase tracking-widest text-stone-500 ml-2">Or Manual Image Filename (Optional Override)</label>
                            <input type="text" name="item_image" value="<?php echo htmlspecialchars($item['Item_Image']); ?>" placeholder="e.g. b8.jpg" 
                                   class="w-full bg-stone-950 border border-stone-850 rounded-xl px-4 py-4 text-xs text-white focus:border-red-600 outline-none font-medium transition">
                            <p class="text-[8px] text-stone-600 ml-2">To reuse an existing image, enter the filename here instead of uploading.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <label class="relative flex items-center cursor-pointer select-none">
                            <input type="checkbox" name="is_signature" value="1" <?php echo $item['IS_Signature'] == 1 ? 'checked' : ''; ?> class="sr-only peer">
                            <div class="w-9 h-5 bg-stone-950 border border-stone-850 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[4px] after:left-[4px] after:bg-stone-500 peer-checked:after:bg-amber-500 after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-amber-950/30 peer-checked:border-amber-900/50"></div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-stone-400 peer-checked:text-amber-500 ml-3 transition-colors">Mark as Signature Item</span>
                        </label>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-black font-black uppercase tracking-widest text-xs py-4 rounded-xl transition-all shadow-lg active:scale-95">
                            <?php echo $is_edit ? 'Update Menu Item' : 'Create Menu Item'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

</body>
</html>
