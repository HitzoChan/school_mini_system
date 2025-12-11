<?php
// auth.php
session_start();

function ensure_logged_in() {
    if (!isset($_SESSION['user'])) {
        header('Location: /school_mini_system/login.php');
        exit;
    }
}

function ensure_role($role) {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== $role) {
        header('Location: /school_mini_system/login.php');
        exit;
    }
}
