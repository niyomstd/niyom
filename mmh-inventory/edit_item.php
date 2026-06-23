<?php
/**
 * edit_item.php - แก้ไขข้อมูลสินค้า MMH Inventory
 * โรงพยาบาลแม่เมาะ
 * 
 * หน้าที่:
 * - ฟอร์มแก้ไขข้อมูลสินค้า
 * - ตรวจสอบ ID
 * - Prepared Statement
 * - CSRF Validation
 * - Transaction (beginTransaction, commit, rollback)
 * - Audit Log
 */

declare(strict_types=1);

$pageTitle = 'Edit Item';
$currentPage = 'inventory';

require_once 'header.php';

$errors = [];
$item = null;
$itemId = null;

// Get and validate ID from query string
if (isset($_GET['id'])) {
    $itemId = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    
    if ($itemId === false || $itemId <= 0) {
        $_SESSION['error_message'] = 'รหัสสินค้าไม่ถูกต้อง';
        redirect('inventory.php');
    }
} else {
    $_SESSION['error_message'] = 'กรุณาระบุรหัสสินค้า';
    redirect('inventory.php');
}

// Fetch item data
try {
    $stmt = $pdo->prepare("
        SELECT id, item_code, item_name, category, quantity, unit, unit_price, remark
        FROM inventory
        WHERE id = :id AND deleted_at IS NULL
    ");
    $stmt->execute([':id' => $itemId]);
    $item = $stmt->fetch();
    
    if (!$item) {
        $_SESSION['error_message'] = 'ไม่พบข้อมูลสินค้านี้';
        redirect('inventory.php');
    }
    
} catch (PDOException $e) {
    error_log("[EDIT ITEM FETCH ERROR] " . $e->getMessage());
    $_SESSION['error_message'] = 'เกิดข้อผิดพลาดในการโหลดข้อมูล';
    redirect('inventory.php');
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF Token
    if (!verify_csrf()) {
        $_SESSION['error_message'] = 'CSRF Token ไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง';
        redirect('edit_item.php?id=' . $itemId);
    }
    
    // Get and sanitize input
    $itemCode = isset($_POST['item_code']) ? trim($_POST['item_code']) : '';
    $itemName = isset($_POST['item_name']) ? trim($_POST['item_name']) : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $quantity = isset($_POST['quantity']) ? $_POST['quantity'] : '';
    $unit = isset($_POST['unit']) ? trim($_POST['unit']) : '';
    $unitPrice = isset($_POST['unit_price']) ? $_POST['unit_price'] : '';
    $remark = isset($_POST['remark']) ? trim($_POST['remark']) : '';
    
    // Validation
    // Required fields
    if (empty($itemCode)) {
        $errors[] = 'กรุณาระบุรหัสสินค้า';
    } elseif (strlen($itemCode) > 50) {
        $errors[] = 'รหัสสินค้าต้องไม่เกิน 50 ตัวอักษร';
    }
    
    if (empty($itemName)) {
        $errors[] = 'กรุณาระบุชื่อสินค้า';
    } elseif (strlen($itemName) > 255) {
        $errors[] = 'ชื่อสินค้าต้องไม่เกิน 255 ตัวอักษร';
    }
    
    if (empty($category)) {
        $errors[] = 'กรุณาระบุหมวดหมู่';
    } elseif (strlen($category) > 100) {
        $errors[] = 'หมวดหมู่ต้องไม่เกิน 100 ตัวอักษร';
    }
    
    if (empty($unit)) {
        $errors[] = 'กรุณาระบุหน่วยนับ';
    } elseif (strlen($unit) > 50) {
        $errors[] = 'หน่วยนับต้องไม่เกิน 50 ตัวอักษร';
    }
    
    // Numeric validation
    if (!validate_int($quantity, 0, 999999999)) {
        $errors[] = 'จำนวนต้องเป็นตัวเลขจำนวนเต็มบวก';
    }
    
    if (!validate_float($unitPrice, 0, 99999999.99)) {
        $errors[] = 'ราคาต่อหน่วยต้องเป็นตัวเลขทศนิยมไม่เกิน 2 ตำแหน่ง';
    }
    
    // Check duplicate item code (exclude current item)
    if (!empty($itemCode) && $itemCode !== $item['item_code']) {
        try {
            $stmt = $pdo->prepare("
                SELECT id FROM inventory 
                WHERE item_code = :item_code AND id != :id AND deleted_at IS NULL
            ");
            $stmt->execute([
                ':item_code' => $itemCode,
                ':id' => $itemId
            ]);
            if ($stmt->fetch()) {
                $errors[] = 'รหัสสินค้านี้มีอยู่ในระบบแล้ว';
            }
        } catch (PDOException $e) {
            error_log("[EDIT ITEM DUPLICATE CHECK ERROR] " . $e->getMessage());
            $errors[] = 'เกิดข้อผิดพลาดในการตรวจสอบรหัสสินค้า';
        }
    }
    
    // If no errors, update database with transaction
    if (empty($errors)) {
        try {
            // Begin Transaction
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                UPDATE inventory
                SET item_code = :item_code,
                    item_name = :item_name,
                    category = :category,
                    quantity = :quantity,
                    unit = :unit,
                    unit_price = :unit_price,
                    remark = :remark
                WHERE id = :id
            ");
            
            $stmt->execute([
                ':item_code' => $itemCode,
                ':item_name' => $itemName,
                ':category' => $category,
                ':quantity' => (int)$quantity,
                ':unit' => $unit,
                ':unit_price' => (float)$unitPrice,
                ':remark' => !empty($remark) ? $remark : null,
                ':id' => $itemId
            ]);
            
            // Commit Transaction
            $pdo->commit();
            
            // Audit Log
            audit_log('UPDATE', "UPDATE ITEM: รหัส {$itemCode} ชื่อ {$itemName}");
            
            // Set success message and redirect
            $_SESSION['success_message'] = 'แก้ไขข้อมูลเรียบร้อยแล้ว';
            redirect('inventory.php');
            
        } catch (PDOException $e) {
            // Rollback on error
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            
            error_log("[EDIT ITEM UPDATE ERROR] " . $e->getMessage());
            
            // Handle duplicate entry error
            if ($e->getCode() == 23000) {
                $errors[] = 'รหัสสินค้านี้มีอยู่ในระบบแล้ว';
            } else {
                $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
            }
        }
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-3">
            <i class="bi bi-pencil"></i> แก้ไขข้อมูลสินค้า
        </h2>
    </div>
</div>

<!-- Error Messages -->
<?php if (!empty($errors)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <h6 class="alert-heading"><i class="bi bi-exclamation-triangle"></i> ข้อผิดพลาดในการบันทึก:</h6>
    <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Edit Item Form -->
<div class="card card-shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">แบบฟอร์มแก้ไขสินค้า</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="edit_item.php?id=<?= $itemId ?>" class="needs-validation" novalidate>
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            
            <div class="row g-3">
                <!-- Item Code -->
                <div class="col-md-6">
                    <label for="item_code" class="form-label">รหัสสินค้า <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control" 
                           id="item_code" 
                           name="item_code" 
                           value="<?= e($item['item_code']) ?>"
                           maxlength="50"
                           required>
                    <div class="invalid-feedback">กรุณาระบุรหัสสินค้า</div>
                    <div class="form-text">ตัวอย่าง: MMH001, MED-001, EQP-001</div>
                </div>
                
                <!-- Item Name -->
                <div class="col-md-6">
                    <label for="item_name" class="form-label">ชื่อสินค้า <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control" 
                           id="item_name" 
                           name="item_name" 
                           value="<?= e($item['item_name']) ?>"
                           maxlength="255"
                           required>
                    <div class="invalid-feedback">กรุณาระบุชื่อสินค้า</div>
                </div>
                
                <!-- Category -->
                <div class="col-md-6">
                    <label for="category" class="form-label">หมวดหมู่ <span class="text-danger">*</span></label>
                    <select class="form-select" id="category" name="category" required>
                        <option value="">-- เลือกหมวดหมู่ --</option>
                        <option value="ยา" <?= $item['category'] === 'ยา' ? 'selected' : '' ?>>ยา</option>
                        <option value="เวชภัณฑ์" <?= $item['category'] === 'เวชภัณฑ์' ? 'selected' : '' ?>>เวชภัณฑ์</option>
                        <option value="อุปกรณ์การแพทย์" <?= $item['category'] === 'อุปกรณ์การแพทย์' ? 'selected' : '' ?>>อุปกรณ์การแพทย์</option>
                        <option value="เครื่องมือแพทย์" <?= $item['category'] === 'เครื่องมือแพทย์' ? 'selected' : '' ?>>เครื่องมือแพทย์</option>
                        <option value="วัสดุสิ้นเปลือง" <?= $item['category'] === 'วัสดุสิ้นเปลือง' ? 'selected' : '' ?>>วัสดุสิ้นเปลือง</option>
                        <option value="อื่นๆ" <?= $item['category'] === 'อื่นๆ' ? 'selected' : '' ?>>อื่นๆ</option>
                    </select>
                    <div class="invalid-feedback">กรุณาเลือกหมวดหมู่</div>
                </div>
                
                <!-- Quantity -->
                <div class="col-md-3">
                    <label for="quantity" class="form-label">จำนวน <span class="text-danger">*</span></label>
                    <input type="number" 
                           class="form-control" 
                           id="quantity" 
                           name="quantity" 
                           value="<?= e((string)$item['quantity']) ?>"
                           min="0"
                           max="999999999"
                           required>
                    <div class="invalid-feedback">กรุณาระบุจำนวน</div>
                </div>
                
                <!-- Unit -->
                <div class="col-md-3">
                    <label for="unit" class="form-label">หน่วยนับ <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control" 
                           id="unit" 
                           name="unit" 
                           value="<?= e($item['unit']) ?>"
                           maxlength="50"
                           placeholder="เช่น เม็ด, ขวด, ชิ้น"
                           required>
                    <div class="invalid-feedback">กรุณาระบุหน่วยนับ</div>
                </div>
                
                <!-- Unit Price -->
                <div class="col-md-6">
                    <label for="unit_price" class="form-label">ราคาต่อหน่วย (บาท) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">฿</span>
                        <input type="number" 
                               class="form-control" 
                               id="unit_price" 
                               name="unit_price" 
                               value="<?= e((string)$item['unit_price']) ?>"
                               min="0"
                               max="99999999.99"
                               step="0.01"
                               required>
                    </div>
                    <div class="invalid-feedback">กรุณาระบุราคาต่อหน่วย</div>
                </div>
                
                <!-- Remark -->
                <div class="col-12">
                    <label for="remark" class="form-label">หมายเหตุ</label>
                    <textarea class="form-control" 
                              id="remark" 
                              name="remark" 
                              rows="3"
                              maxlength="1000"><?= e($item['remark'] ?? '') ?></textarea>
                    <div class="form-text">ระบุข้อมูลเพิ่มเติม (ถ้ามี)</div>
                </div>
            </div>
            
            <!-- Submit Buttons -->
            <div class="row mt-4">
                <div class="col-12">
                    <hr>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-save"></i> บันทึกการแก้ไข
                    </button>
                    <a href="inventory.php" class="btn btn-outline-secondary btn-lg ms-2">
                        <i class="bi bi-x-circle"></i> ยกเลิก
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Form validation script
(function () {
    'use strict'
    
    var forms = document.querySelectorAll('.needs-validation')
    
    Array.prototype.slice.call(forms)
        .forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                }
                
                form.classList.add('was-validated')
            }, false)
        })
})()
</script>

<?php require_once 'footer.php'; ?>
