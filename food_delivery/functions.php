<?php
require_once __DIR__ . '/config.php';

function redirect($path) {
    header("Location: $path");
    exit;
}

function flash($key, $msg = null) {
    if ($msg === null) {
        $v = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $v;
    }
    $_SESSION['flash'][$key] = $msg;
}

function h($str) { // escape output (prevents XSS)
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function post($key, $default = null) {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function get($key, $default = null) {
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}