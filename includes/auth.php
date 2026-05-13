<?php
function session_init(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 60 * 60 * 24 * 30, // 30 Tage
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function is_logged_in(): bool {
    session_init();
    return !empty($_SESSION['authenticated']);
}

function require_login(): void {
    if (!is_logged_in()) {
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: /login.php?redirect=' . $redirect);
        exit;
    }
}

function login(string $password): bool {
    session_init();
    if (hash_equals(APP_PASSWORD, $password)) {
        session_regenerate_id(true);
        $_SESSION['authenticated'] = true;
        return true;
    }
    return false;
}

function logout(): void {
    session_init();
    $_SESSION = [];
    session_destroy();
}
