<?php
/**
 * init.php - Security Center ของระบบ MMH Inventory
 * โรงพยาบาลแม่เมาะ
 * 
 * หน้าที่:
 * - Session Security
 * - CSRF Protection
 * - Security Headers
 * - Helper Functions
 */

declare(strict_types=1);

// เริ่ม Session อย่างปลอดภัย
if (session_status() === PHP_SESSION_NONE) {
    // Regenerate Session ID เพื่อป้องกัน Session Fixation
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', '0'); // ตั้งเป็น 1 ถ้าใช้ HTTPS
    ini_set('session.use_only_cookies', '1');
    
    session_start();
    
    // Regenerate Session ID ทุกครั้งที่เริ่ม session ใหม่
    if (!isset($_SESSION['_created'])) {
        $_SESSION['_created'] = time();
    } elseif (time() - $_SESSION['_created'] > 1800) {
        // Regenerate ทุก 30 นาที
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }
}

// สร้าง CSRF Token ถ้ายังไม่มี
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Security Headers - ป้องกันการโจมตีต่างๆ
 */
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' https://cdn.jsdelivr.net; style-src \'self\' \'unsafe-inline\' https://cdn.jsdelivr.net; font-src \'self\' https://cdn.jsdelivr.net; img-src \'self\' data:;');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

/**
 * Helper Function: Escape Output
 * ป้องกัน XSS โดยแปลง special characters
 * 
 * @param string|null $str ข้อความที่ต้องการ escape
 * @return string ข้อความที่ escape แล้ว
 */
function e(?string $str): string
{
    return $str === null ? '' : htmlspecialchars($str ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Helper Function: Get CSRF Token
 * ส่งคืน CSRF Token สำหรับใช้ในฟอร์ม
 * 
 * @return string CSRF Token
 */
function csrf_token(): string
{
    return $_SESSION['csrf_token'] ?? '';
}

/**
 * Helper Function: Verify CSRF Token
 * ตรวจสอบ CSRF Token จากฟอร์ม
 * 
 * @return bool true ถ้า token ถูกต้อง, false ถ้าไม่ถูกต้อง
 */
function verify_csrf(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }
    
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    
    if (empty($token) || empty($sessionToken)) {
        return false;
    }
    
    return hash_equals($sessionToken, $token);
}

/**
 * Helper Function: Redirect
 * ทำการ redirect ไปยัง URL ที่กำหนดอย่างปลอดภัย
 * 
 * @param string $url URL ที่จะ redirect
 * @param int $statusCode HTTP Status Code
 * @return void
 */
function redirect(string $url, int $statusCode = 302): void
{
    // Validate URL - อนุญาตเฉพาะ relative URL หรือ domain เดียวกัน
    if (strpos($url, '//') === 0 || strpos($url, '://') !== false) {
        $parsedUrl = parse_url($url);
        $host = $_SERVER['HTTP_HOST'] ?? '';
        
        if (isset($parsedUrl['host']) && $parsedUrl['host'] !== $host) {
            $url = 'index.php'; // Default to home if external URL
        }
    }
    
    header("Location: {$url}", true, $statusCode);
    exit;
}

/**
 * Helper Function: Audit Log
 * บันทึกการกระทำของผู้ใช้ลงในฐานข้อมูล
 * 
 * @param string $action ประเภทการกระทำ (CREATE, UPDATE, DELETE)
 * @param string $description รายละเอียดการกระทำ
 * @return bool true ถ้าบันทึกสำเร็จ, false ถ้าล้มเหลว
 */
function audit_log(string $action, string $description): bool
{
    try {
        require_once __DIR__ . '/config.php';
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $description = trim($description);
        
        $stmt = $pdo->prepare("INSERT INTO audit_logs (action, description, ip_address) VALUES (:action, :description, :ip)");
        return $stmt->execute([
            ':action' => $action,
            ':description' => $description,
            ':ip' => $ipAddress
        ]);
    } catch (Exception $e) {
        // Log error แต่ไม่แสดงให้ผู้ใช้เห็น
        error_log("[AUDIT LOG ERROR] " . $e->getMessage());
        return false;
    }
}

/**
 * Helper Function: Get Client IP Address
 * ดึง IP Address ของผู้ใช้อย่างปลอดภัย
 * 
 * @return string IP Address
 */
function get_client_ip(): string
{
    $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = explode(',', $_SERVER[$key])[0];
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    return '0.0.0.0';
}

/**
 * Helper Function: Sanitize Input
 * ทำความสะอาดข้อมูล input
 * 
 * @param string|null $input ข้อมูล input
 * @return string ข้อมูลที่ sanitize แล้ว
 */
function sanitize_input(?string $input): string
{
    if ($input === null) {
        return '';
    }
    
    $input = trim($input);
    $input = stripslashes($input);
    return htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Helper Function: Validate Integer
 * ตรวจสอบว่าเป็นตัวเลขจำนวนเต็มหรือไม่
 * 
 * @param mixed $value ค่าที่ต้องการตรวจสอบ
 * @param int $min ค่าต่ำสุดที่อนุญาต
 * @param int $max ค่าสูงสุดที่อนุญาต
 * @return bool true ถ้าถูกต้อง, false ถ้าไม่ถูกต้อง
 */
function validate_int($value, int $min = 0, int $max = PHP_INT_MAX): bool
{
    if (!is_numeric($value)) {
        return false;
    }
    
    $intVal = (int)$value;
    return $intVal >= $min && $intVal <= $max;
}

/**
 * Helper Function: Validate Float
 * ตรวจสอบว่าเป็นตัวเลขทศนิยมหรือไม่
 * 
 * @param mixed $value ค่าที่ต้องการตรวจสอบ
 * @param float $min ค่าต่ำสุดที่อนุญาต
 * @param float $max ค่าสูงสุดที่อนุญาต
 * @return bool true ถ้าถูกต้อง, false ถ้าไม่ถูกต้อง
 */
function validate_float($value, float $min = 0.0, float $max = PHP_FLOAT_MAX): bool
{
    if (!is_numeric($value)) {
        return false;
    }
    
    $floatVal = (float)$value;
    return $floatVal >= $min && $floatVal <= $max;
}

/**
 * Helper Function: Check Referer
 * ตรวจสอบว่า request มาจาก domain เดียวกัน
 * 
 * @return bool true ถ้าถูกต้อง, false ถ้าไม่ถูกต้อง
 */
function check_referer(): bool
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    
    if (empty($referer)) {
        return false;
    }
    
    $parsedReferer = parse_url($referer);
    return isset($parsedReferer['host']) && $parsedReferer['host'] === $host;
}
