<?php
/**
 * inventory.php - รายการสินค้าคงคลัง MMH Inventory
 * โรงพยาบาลแม่เมาะ
 * 
 * หน้าที่:
 * - แสดงตารางสินค้าทั้งหมด
 * - Search, Pagination, Sort
 * - Responsive Table
 */

declare(strict_types=1);

$pageTitle = 'Inventory List';
$currentPage = 'inventory';

require_once 'header.php';

// Parameters สำหรับ Pagination และ Search
$page = isset($_GET['page']) && validate_int($_GET['page'], 1) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$sortBy = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'created_at';
$sortOrder = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// Validate sort columns
$allowedSortColumns = ['id', 'item_code', 'item_name', 'category', 'quantity', 'unit_price', 'created_at'];
if (!in_array($sortBy, $allowedSortColumns)) {
    $sortBy = 'created_at';
}

try {
    // Build WHERE clause for search
    $whereClause = "WHERE deleted_at IS NULL";
    $params = [];
    
    if (!empty($search)) {
        $whereClause .= " AND (item_code LIKE :search OR item_name LIKE :search OR category LIKE :search)";
        $params[':search'] = "%{$search}%";
    }
    
    // Count total records
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM inventory {$whereClause}");
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);
    
    // Fetch items with pagination
    $sql = "
        SELECT id, item_code, item_name, category, quantity, unit, unit_price, created_at
        FROM inventory
        {$whereClause}
        ORDER BY {$sortBy} {$sortOrder}
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($sql);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $items = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("[INVENTORY ERROR] " . $e->getMessage());
    $_SESSION['error_message'] = 'ไม่สามารถโหลดข้อมูลสินค้าได้';
    $items = [];
    $totalRecords = 0;
    $totalPages = 0;
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-3">
            <i class="bi bi-box-seam"></i> รายการสินค้าคงคลัง
        </h2>
    </div>
</div>

<!-- Search and Filter -->
<div class="card card-shadow mb-4">
    <div class="card-body">
        <form method="GET" action="inventory.php" class="row g-3">
            <div class="col-md-8">
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" 
                           class="form-control" 
                           name="search" 
                           placeholder="ค้นหาด้วยรหัสสินค้า, ชื่อสินค้า, หรือหมวดหมู่"
                           value="<?= e($search) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> ค้นหา
                </button>
            </div>
            <div class="col-md-2">
                <a href="inventory.php" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-x-circle"></i> ล้างค่า
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Items Table -->
<div class="card card-shadow">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="bi bi-list"></i> สินค้าทั้งหมด (<?= e((string)$totalRecords) ?> รายการ)
        </h5>
        <a href="add_item.php" class="btn btn-light btn-sm">
            <i class="bi bi-plus-circle"></i> เพิ่มสินค้าใหม่
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th>
                            <a href="?sort=item_code&order=<?= $sortBy === 'item_code' && $sortOrder === 'asc' ? 'desc' : 'asc' ?>&search=<?= e($search) ?>" class="text-decoration-none text-dark">
                                รหัสสินค้า
                                <?php if ($sortBy === 'item_code'): ?>
                                    <i class="bi bi-chevron-<?= $sortOrder === 'asc' ? 'up' : 'down' ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?sort=item_name&order=<?= $sortBy === 'item_name' && $sortOrder === 'asc' ? 'desc' : 'asc' ?>&search=<?= e($search) ?>" class="text-decoration-none text-dark">
                                ชื่อสินค้า
                                <?php if ($sortBy === 'item_name'): ?>
                                    <i class="bi bi-chevron-<?= $sortOrder === 'asc' ? 'up' : 'down' ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?sort=category&order=<?= $sortBy === 'category' && $sortOrder === 'asc' ? 'desc' : 'asc' ?>&search=<?= e($search) ?>" class="text-decoration-none text-dark">
                                หมวดหมู่
                                <?php if ($sortBy === 'category'): ?>
                                    <i class="bi bi-chevron-<?= $sortOrder === 'asc' ? 'up' : 'down' ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-center">
                            <a href="?sort=quantity&order=<?= $sortBy === 'quantity' && $sortOrder === 'asc' ? 'desc' : 'asc' ?>&search=<?= e($search) ?>" class="text-decoration-none text-dark">
                                จำนวน
                                <?php if ($sortBy === 'quantity'): ?>
                                    <i class="bi bi-chevron-<?= $sortOrder === 'asc' ? 'up' : 'down' ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-end">หน่วย</th>
                        <th class="text-end">
                            <a href="?sort=unit_price&order=<?= $sortBy === 'unit_price' && $sortOrder === 'asc' ? 'desc' : 'asc' ?>&search=<?= e($search) ?>" class="text-decoration-none text-dark">
                                ราคา/หน่วย
                                <?php if ($sortBy === 'unit_price'): ?>
                                    <i class="bi bi-chevron-<?= $sortOrder === 'asc' ? 'up' : 'down' ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th class="text-end">มูลค่ารวม</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                            <p class="text-muted mt-3">ไม่พบข้อมูลสินค้า</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                        <?php $totalValue = $item['quantity'] * $item['unit_price']; ?>
                        <tr>
                            <td><?= e($item['item_code']) ?></td>
                            <td><?= e($item['item_name']) ?></td>
                            <td>
                                <span class="badge bg-secondary"><?= e($item['category']) ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($item['quantity'] <= 10): ?>
                                    <span class="badge bg-danger"><?= e((string)$item['quantity']) ?></span>
                                <?php elseif ($item['quantity'] <= 50): ?>
                                    <span class="badge bg-warning text-dark"><?= e((string)$item['quantity']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-success"><?= e((string)$item['quantity']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end"><?= e($item['unit']) ?></td>
                            <td class="text-end"><?= number_format((float)$item['unit_price'], 2) ?></td>
                            <td class="text-end fw-bold"><?= number_format((float)$totalValue, 2) ?></td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="edit_item.php?id=<?= $item['id'] ?>" 
                                       class="btn btn-outline-primary" 
                                       title="แก้ไข">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="delete_item.php?id=<?= $item['id'] ?>" 
                                       class="btn btn-outline-danger" 
                                       onclick="return confirmDelete('<?= e($item['item_name']) ?>')"
                                       title="ลบ">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="card-footer">
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mb-0">
                <!-- Previous Page -->
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&sort=<?= e($sortBy) ?>&order=<?= e($sortOrder) ?>&search=<?= e($search) ?>">
                        <i class="bi bi-chevron-left"></i> ก่อนหน้า
                    </a>
                </li>
                
                <!-- Page Numbers -->
                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&sort=<?= e($sortBy) ?>&order=<?= e($sortOrder) ?>&search=<?= e($search) ?>">
                        <?= e((string)$i) ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <!-- Next Page -->
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&sort=<?= e($sortBy) ?>&order=<?= e($sortOrder) ?>&search=<?= e($search) ?>">
                        ถัดไป <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
