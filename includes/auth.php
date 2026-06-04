<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');
session_start();

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generate_csrf_token()) . '">';
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_role($roles = []) {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
    
    if (!empty($roles)) {
        $allowed = (array)$roles;
        if (!in_array($_SESSION['user_role'], $allowed)) {
            header("Location: dashboard.php?err=unauthorized");
            exit();
        }
    }
}

function get_logged_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function get_logged_user_role() {
    return $_SESSION['user_role'] ?? null;
}
