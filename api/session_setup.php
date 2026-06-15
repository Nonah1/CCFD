<?php
//secure session setup and CSRF token generation
//set secure cookie params b4 starting the session
@ini_set('session.use_strict_mode', 1);
@ini_set('session.cookie_httponly', 1);
@ini_set('display_errors', 0);
@ini_set('log_errors', 1);
@ini_set('log_errors_max_len', 1024);
error_reporting(E_ALL);

function ccfd_fatal_error_handler() {
    $error = error_get_last();
    if (!$error) {
        return;
    }
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
    if (!in_array($error['type'], $fatalTypes, true)) {
        return;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
        http_response_code(500);
    }

    $message = htmlspecialchars($error['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $file = htmlspecialchars($error['file'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $line = (int) $error['line'];

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Application Error</title>';
    echo '<style>body{margin:0;font-family:Segoe UI,Arial,sans-serif;background:#111;color:#f4f4f4}.ccfd-error-shell{display:flex;align-items:center;justify-content:center;height:100vh;padding:20px}.ccfd-error-box{max-width:720px;width:100%;background:#1f2937;border:1px solid #334155;border-radius:16px;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,.35)}.ccfd-error-box h1{margin:0 0 .75rem;font-size:1.5rem;color:#f8fafc}.ccfd-error-box p{margin:.5rem 0;color:#cbd5e1}.ccfd-error-box code{background:#0f172a;color:#e2e8f0;padding:.2rem .4rem;border-radius:6px;display:block;margin-top:.75rem;white-space:pre-wrap}</style>';
    echo '</head><body><div class="ccfd-error-shell"><div class="ccfd-error-box"><h1>Server Error</h1><p>An internal error occurred while rendering this page.</p><code>' . $message . '</code><p><strong>File:</strong> ' . $file . ' <strong>Line:</strong> ' . $line . '</p><p>Please refresh or contact the administrator.</p></div></div></body></html>';
    flush();
}
register_shutdown_function('ccfd_fatal_error_handler');

//set Secure flag if we're on HTTPS to avoid issues in development
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
@ini_set('session.cookie_secure', $isSecure ? 1 : 0);

// set SameSite 
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
} else {
    @ini_set('session.cookie_samesite', 'Strict');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// generate a CSRF token for forms if not present
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    } catch (Exception $e) {
        //less secure token if random_bytes unavailable
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(16));
    }
}

?>
