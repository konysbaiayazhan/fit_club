<?php
if (session_status() === PHP_SESSION_NONE) {
    // Cookie-ді JavaScript-ке жасыру және басқа сайттан жіберуді шектеу
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function redirect_if_logged_in(): void
{
    if (is_logged_in()) {
        header('Location: profile.php');
        exit;
    }
}

// Тек әкімшіге рұқсат
function require_admin(): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        die('Бұл бетке тек әкімші кіре алады.');
    }
}

// ---- CSRF қорғанысы ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_check(): void
{
    $token   = $_POST['csrf'] ?? '';
    $session = $_SESSION['csrf'] ?? '';
    // Сессиядағы токен бос болса да қабылдамаймыз
    if ($session === '' || !is_string($token) || !hash_equals($session, $token)) {
        http_response_code(403);
        die('Қауіпсіздік қатесі (CSRF). Бетті жаңартып, қайта көріңіз.');
    }
}

// ---- Бір реттік хабарламалар ----
function flash_set(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
