<?php
/**
 * delete_item.php - ลบสินค้า MMH Inventory (Soft Delete)
 * โรงพยาบาลแม่เมาะ
 * 
 * หน้าที่:
 * - ลบสินค้าแบบ Soft Delete
 * - ID Validation
 * - CSRF Validation
 * - Referer Check
 * - Confirm Dialog (JavaScript)
 * - Audit Log
 */

declare(strict_types=1);

require_once 'init.php';

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'ไม่อนุญาตให้เข้าถึงหน้านี้โดยตรง';
    redirect('inventory.php');
}

// Verify CSRF Token
if (!verify_csrf()) {
    $_SESSION['error_message'] = 'CSRF Token ไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง';
    redirect('inventory.php');
}

// Check Referer
if (!check_referer()) {
    $_SESSION['error_message'] = 'การร้องขอไม่ถูกต้อง (Invalid Referer)';
    redirect('inventory.php');
}

// Get and validate ID
$itemId = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : false;

if ($itemId === false || $itemId <= 0) {
    $_SESSION['error_message'] = 'รหัสสินค้าไม่ถูกต้อง';
    redirect('inventory.php');
}

try {
    // Fetch item data first for audit log
    $stmt = $pdo->prepare("
        SELECT id, item_code, item_name 
        FROM inventory 
        WHERE id = :id AND deleted_at IS NULL
    ");
    $stmt->execute([':id' => $itemId]);
    $item = $stmt->fetch();
    
    if (!$item) {
        $_SESSION['error_message'] = 'ไม่พบข้อมูลสินค้านี้ หรือถูกลบไปแล้ว';
        redirect('inventory.php');
    }
    
    // Begin Transaction
    $pdo->beginTransaction();
    
    // Soft Delete - Set deleted_at timestamp
    $stmt = $pdo->prepare("
        UPDATE inventory 
        SET deleted_at = NOW() 
        WHERE id = :id AND deleted_at IS NULL
    ");
    $stmt->execute([':id' => $itemId]);
    
    // Check if update was successful
    if ($stmt->rowCount() === 0) {
        throw new PDOException('ไม่สามารถลบข้อมูลได้');
    }
    
    // Commit Transaction
    $pdo->commit();
    
    // Audit Log
    $itemName = $item['item_name'];
    $itemCode = $item['item_code'];
    audit_log('DELETE', "DELETE ITEM: รหัส {$itemCode} ชื่อ {$itemName}");
    
    // Set success message and redirect
    $_SESSION['success_message'] = 'ลบสินค้าเรียบร้อยแล้ว';
    redirect('inventory.php');
    
} catch (PDOException $e) {
    // Rollback on error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("[DELETE ITEM ERROR] " . $e->getMessage());
    $_SESSION['error_message'] = 'เกิดข้อผิดพลาดในการลบข้อมูล';
    redirect('inventory.php');
    
} catch (Exception $e) {
    // Rollback on error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("[DELETE ITEM GENERAL ERROR] " . $e->getMessage());
    $_SESSION['error_message'] = 'เกิดข้อผิดพลาดที่ไม่คาดคิด';
    redirect('inventory.php');
}
