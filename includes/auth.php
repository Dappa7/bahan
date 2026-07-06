<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth
{
    // Cek apakah user sudah login, redirect ke login kalau belum
    public static function requireLogin()
    {
        if (!isset($_SESSION['user_id'])) {
            header("Location: login.php");
            exit;
        }
    }

    // Cek apakah user sudah login, redirect ke index kalau sudah login (buat halaman login)
    public static function requireGuest()
    {
        if (isset($_SESSION['user_id'])) {
            header("Location: index.php");
            exit;
        }
    }

    // Cek apakah user punya role tertentu, redirect/abort kalau tidak
    public static function requireRole($allowedRoles)
    {
        self::requireLogin();

        if (is_string($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }

        $userRole = $_SESSION['user_role'] ?? '';
        if (!in_array($userRole, $allowedRoles)) {
            $_SESSION['error_message'] = "Anda tidak memiliki akses ke halaman tersebut.";
            header("Location: index.php");
            exit;
        }
    }

    public static function isLoggedIn()
    {
        return isset($_SESSION['user_id']);
    }

    public static function getUserId()
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function getUsername()
    {
        return $_SESSION['user_username'] ?? '';
    }

    public static function getName()
    {
        return $_SESSION['user_name'] ?? '';
    }

    public static function getRole()
    {
        return $_SESSION['user_role'] ?? '';
    }

    public static function isAdmin()
    {
        return self::getRole() === 'admin';
    }

    public static function isOperator()
    {
        return self::getRole() === 'operator';
    }

    public static function isSupervisor()
    {
        return self::getRole() === 'supervisor';
    }

    // Set pesan alert
    public static function setFlashError($message)
    {
        $_SESSION['flash_error'] = $message;
    }

    public static function setFlashSuccess($message)
    {
        $_SESSION['flash_success'] = $message;
    }

    // Render pesan flash alert
    public static function renderFlashAlerts()
    {
        $html = '';
        if (isset($_SESSION['flash_success'])) {
            $html .= '<div class="mb-4 p-4 text-sm text-green-700 bg-green-100 rounded-lg border border-green-200" role="alert">';
            $html .= '<span class="font-medium">Sukses!</span> ' . htmlspecialchars($_SESSION['flash_success']);
            $html .= '</div>';
            unset($_SESSION['flash_success']);
        }
        if (isset($_SESSION['flash_error'])) {
            $html .= '<div class="mb-4 p-4 text-sm text-red-700 bg-red-100 rounded-lg border border-red-200" role="alert">';
            $html .= '<span class="font-medium">Error!</span> ' . htmlspecialchars($_SESSION['flash_error']);
            $html .= '</div>';
            unset($_SESSION['flash_error']);
        }
        return $html;
    }
}
