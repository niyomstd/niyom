<?php
/**
 * index.php - Dashboard ของระบบ MMH Inventory
 * โรงพยาบาลแม่เมาะ
 * 
 * หน้าที่:
 * - แสดงจำนวนสินค้าทั้งหมด
 * - แสดงจำนวนหมวดหมู่
 * - แสดงมูลค่าคงคลังรวม
 * - แสดงสินค้าใกล้หมด
 */

declare(strict_types=1);

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

require_once 'header.php';

try {
    // ดึงจำนวนสินค้าทั้งหมด (ไม่รวม soft delete)
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM inventory WHERE deleted_at IS NULL");
    $stmt->execute();
    $totalItems = $stmt->fetch()['total'];
    
    // ดึงจำนวนหมวดหมู่
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT category) as total FROM inventory WHERE deleted_at IS NULL");
    $stmt->execute();
    $totalCategories = $stmt->fetch()['total'];
    
    // ดึงมูลค่าคงคลังรวม
    $stmt = $pdo->prepare("SELECT SUM(quantity * unit_price) as total_value FROM inventory WHERE deleted_at IS NULL");
    $stmt->execute();
    $totalValue = $stmt->fetch()['total_value'] ?? 0;
    
    // ดึงสินค้าใกล้หมด (quantity <= 50)
    $stmt = $pdo->prepare("
        SELECT id, item_code, item_name, category, quantity, unit, unit_price 
        FROM inventory 
        WHERE deleted_at IS NULL AND quantity <= 50 
        ORDER BY quantity ASC 
        LIMIT 10
    ");
    $stmt->execute();
    $lowStockItems = $stmt->fetchAll();
    
    // ดึงสถิติหมวดหมู่
    $stmt = $pdo->prepare("
        SELECT category, COUNT(*) as count, SUM(quantity * unit_price) as value
        FROM inventory 
        WHERE deleted_at IS NULL 
        GROUP BY category 
        ORDER BY count DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $categoryStats = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("[DASHBOARD ERROR] " . $e->getMessage());
    $_SESSION['error_message'] = 'ไม่สามารถโหลดข้อมูล Dashboard ได้';
    $totalItems = 0;
    $totalCategories = 0;
    $totalValue = 0;
    $lowStockItems = [];
    $categoryStats = [];
}
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-speedometer2"></i> Dashboard
        </h2>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <!-- Total Items -->
    <div class="col-md-3">
        <div class="card card-shadow border-primary h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">สินค้าทั้งหมด</h6>
                        <h3 class="mb-0 text-primary"><?= e((string)$totalItems) ?></h3>
                        <small class="text-muted">รายการ</small>
                    </div>
                    <div class="text-primary">
                        <i class="bi bi-box-seam" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Total Categories -->
    <div class="col-md-3">
        <div class="card card-shadow border-success h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">หมวดหมู่</h6>
                        <h3 class="mb-0 text-success"><?= e((string)$totalCategories) ?></h3>
                        <small class="text-muted">หมวดหมู่</small>
                    </div>
                    <div class="text-success">
                        <i class="bi bi-tags" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Total Value -->
    <div class="col-md-3">
        <div class="card card-shadow border-info h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">มูลค่าคงคลัง</h6>
                        <h3 class="mb-0 text-info"><?= number_format((float)$totalValue, 2) ?> ฿</h3>
                        <small class="text-muted">บาท</small>
                    </div>
                    <div class="text-info">
                        <i class="bi bi-currency-dollar" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Low Stock Alert -->
    <div class="col-md-3">
        <div class="card card-shadow border-warning h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">สินค้าใกล้หมด</h6>
                        <h3 class="mb-0 text-warning"><?= e((string)count($lowStockItems)) ?></h3>
                        <small class="text-muted">รายการเตือน</small>
                    </div>
                    <div class="text-warning">
                        <i class="bi bi-exclamation-triangle" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Low Stock Items Table -->
<?php if (!empty($lowStockItems)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card card-shadow">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0">
                    <i class="bi bi-exclamation-triangle"></i> สินค้าใกล้หมดสต็อก
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>รหัสสินค้า</th>
                                <th>ชื่อสินค้า</th>
                                <th>หมวดหมู่</th>
                                <th class="text-center">จำนวนคงเหลือ</th>
                                <th class="text-end">หน่วย</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockItems as $item): ?>
                            <tr>
                                <td><?= e($item['item_code']) ?></td>
                                <td><?= e($item['item_name']) ?></td>
                                <td><?= e($item['category']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-<?= $item['quantity'] <= 10 ? 'danger' : 'warning' ?>">
                                        <?= e((string)$item['quantity']) ?>
                                    </span>
                                </td>
                                <td class="text-end"><?= e($item['unit']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Category Statistics -->
<?php if (!empty($categoryStats)): ?>
<div class="row">
    <div class="col-12">
        <div class="card card-shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-bar-chart"></i> สถิติหมวดหมู่สินค้า (Top 5)
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>หมวดหมู่</th>
                                <th class="text-center">จำนวนรายการ</th>
                                <th class="text-end">มูลค่ารวม (บาท)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categoryStats as $stat): ?>
                            <tr>
                                <td><?= e($stat['category']) ?></td>
                                <td class="text-center"><?= e((string)$stat['count']) ?></td>
                                <td class="text-end"><?= number_format((float)$stat['value'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Quick Actions -->
<div class="row mt-4">
    <div class="col-12 text-center">
        <a href="add_item.php" class="btn btn-primary btn-lg">
            <i class="bi bi-plus-circle"></i> เพิ่มสินค้าใหม่
        </a>
        <a href="inventory.php" class="btn btn-outline-secondary btn-lg ms-2">
            <i class="bi bi-list"></i> ดูรายการสินค้าทั้งหมด
        </a>
    </div>
</div>

<?php require_once 'footer.php'; ?>
