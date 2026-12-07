<?php
// Konfigurasi umum aplikasi
define('BASE_URL', 'http://localhost/pos_minimart/');
define('APP_NAME', 'Sistem POS Minimart');

// Konfigurasi session
session_start();

// Autoload classes
spl_autoload_register(function ($class_name) {
    $directories = [
        'classes/',
        'models/',
        'controllers/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Include database connection
require_once 'config/database.php';

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $allowedRoles)) {
        header('Location: unauthorized.php');
        exit();
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function formatCurrency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// ---------------------------------------------------------------
// Proteksi CSRF
// Token disimpan di session, disisipkan otomatis ke setiap
// <form method="POST"> (lihat ob_start di bawah), dan diperiksa
// pada setiap request POST.
// ---------------------------------------------------------------
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function injectCsrfField($html) {
    return preg_replace(
        '/(<form\b[^>]*\bmethod\s*=\s*["\']?post["\']?[^>]*>)/i',
        '$1' . csrfField(),
        $html
    );
}

function verifyCsrf() {
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && hash_equals($_SESSION['csrf_token'] ?? '', $sent);
}

csrfToken(); // pastikan token sudah ada sebelum ada output

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !verifyCsrf()) {
    http_response_code(403);
    exit('Permintaan ditolak: token keamanan (CSRF) tidak valid. Muat ulang halaman lalu coba lagi.');
}

ob_start(function ($html) {
    foreach (headers_list() as $header) {
        if (stripos($header, 'Content-Type: application/json') === 0) {
            return $html; // jangan ubah respons JSON
        }
    }
    return injectCsrfField($html);
});
?>
