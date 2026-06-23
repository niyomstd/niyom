<?php
/**
 * config.php - การเชื่อมต่อฐานข้อมูล MMH Inventory
 * โรงพยาบาลแม่เมาะ
 * 
 * หน้าที่:
 * - เชื่อมต่อฐานข้อมูลด้วย PDO
 * - ตั้งค่า Error Handling
 * - Log Error ลงไฟล์
 */

declare(strict_types=1);

// ซ่อน Error จากผู้ใช้ (Production Mode)
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

// กำหนด timezone
date_default_timezone_set('Asia/Bangkok');

// Custom Error Handler - Log Error ลงไฟล์
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $logFile = __DIR__ . '/logs/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    $errorTypes = [
        E_ERROR => 'ERROR',
        E_WARNING => 'WARNING',
        E_PARSE => 'PARSE',
        E_NOTICE => 'NOTICE',
        E_CORE_ERROR => 'CORE_ERROR',
        E_CORE_WARNING => 'CORE_WARNING',
        E_COMPILE_ERROR => 'COMPILE_ERROR',
        E_COMPILE_WARNING => 'COMPILE_WARNING',
        E_USER_ERROR => 'USER_ERROR',
        E_USER_WARNING => 'USER_WARNING',
        E_USER_NOTICE => 'USER_NOTICE',
        E_STRICT => 'STRICT',
        E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
        E_DEPRECATED => 'DEPRECATED',
        E_USER_DEPRECATED => 'USER_DEPRECATED'
    ];
    
    $errorType = $errorTypes[$errno] ?? 'UNKNOWN';
    
    $logMessage = sprintf(
        "[%s] [%s] [%s] %s in %s on line %d\n",
        $timestamp,
        $errorType,
        $ipAddress,
        $errstr,
        $errfile,
        $errline
    );
    
    // สร้าง directory ถ้ายังไม่มี
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    // เขียน log
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    return true; // ไม่ให้ PHP แสดง error ปกติ
});

// Custom Exception Handler
set_exception_handler(function(Throwable $exception) {
    $logFile = __DIR__ . '/logs/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    $logMessage = sprintf(
        "[%s] [EXCEPTION] [%s] %s in %s on line %d\nStack Trace:\n%s\n\n",
        $timestamp,
        $ipAddress,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );
    
    // สร้าง directory ถ้ายังไม่มี
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    // เขียน log
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    // แสดงหน้า error แบบสุภาพให้ผู้ใช้
    http_response_code(500);
    echo '<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เกิดข้อผิดพลาด - MMH Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body text-center">
                        <h1 class="text-danger">⚠️ เกิดข้อผิดพลาด</h1>
                        <p class="lead">ระบบพบข้อผิดพลาดที่ไม่คาดคิด</p>
                        <p class="text-muted">เจ้าหน้าที่ได้รับการแจ้งเตือนแล้ว</p>
                        <a href="index.php" class="btn btn-primary">กลับสู่หน้าหลัก</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>';
    exit;
});

// ข้อมูลการเชื่อมต่อฐานข้อมูล
$dbHost = 'localhost';
$dbName = 'mmh_inventory';
$dbUser = 'root';
$dbPass = '';
$dbCharset = 'utf8mb4';

// DSN สำหรับ PDO
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

// Options สำหรับ PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => false
];

try {
    // สร้าง PDO Connection
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
    
    // ตรวจสอบการเชื่อมต่อ
    $pdo->setAttribute(PDO::ATTR_SERVER_INFO, '');
    
} catch (PDOException $e) {
    // Log การเชื่อมต่อล้มเหลว
    $logFile = __DIR__ . '/logs/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    $logMessage = sprintf(
        "[%s] [DB_CONNECTION_ERROR] [%s] %s\n",
        $timestamp,
        $ipAddress,
        $e->getMessage()
    );
    
    // สร้าง directory ถ้ายังไม่มี
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    // เขียน log
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    // แสดงหน้า error
    http_response_code(503);
    echo '<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ไม่สามารถเชื่อมต่อฐานข้อมูล - MMH Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body text-center">
                        <h1 class="text-danger">🔌 ไม่สามารถเชื่อมต่อฐานข้อมูล</h1>
                        <p class="lead">กรุณาติดต่อผู้ดูแลระบบ</p>
                        <a href="index.php" class="btn btn-primary">กลับสู่หน้าหลัก</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>';
    exit;
}
