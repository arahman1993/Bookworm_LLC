<?php
declare(strict_types=1);

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_set_cookie_params([
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function current_user(): ?array
{
    start_app_session();
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function login_employee(array $employee): void
{
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $employee['EID'],
        'role' => $employee['type'], // 'M' (Manager) or 'B' (Employee)
        'fname' => $employee['fname'],
        'lname' => $employee['lname'],
    ];
    $_SESSION['eid'] = $employee['EID'];
    unset($_SESSION['cid']);
}

function login_customer(array $customer): void
{
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $customer['CID'],
        'role' => 'C',
        'fname' => $customer['fname'],
        'lname' => $customer['lname'],
    ];
    $_SESSION['cid'] = $customer['CID'];
    unset($_SESSION['eid']);
}

function logout_user(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function dashboard_path_for(string $role): string
{
    return match ($role) {
        'M' => 'dashboardM.php',
        'B' => 'dashboardB.php',
        'C' => 'dashboardC.php',
        default => 'index.php',
    };
}

function role_label(string $role): string
{
    return match ($role) {
        'M' => 'Manager',
        'B' => 'Employee',
        'C' => 'Customer',
        default => 'Guest',
    };
}

/**
 * Enforces authentication and role-based access control on protected routes.
 *
 * @param string[] $allowedRoles
 */
function require_roles(array $allowedRoles): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: index.php');
        exit;
    }

    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        require_once __DIR__ . '/layout.php';
        render_header('Access Denied');
        echo '<div class="alert alert-danger" role="alert">';
        echo '<h1 class="h4 mb-2">Access Denied (403)</h1>';
        echo '<p class="mb-3">Your account role (' . e(role_label($user['role'])) . ') does not have permission to view this page.</p>';
        echo '<a class="btn btn-primary" href="' . e(dashboard_path_for($user['role'])) . '">Return to Dashboard</a>';
        echo '</div>';
        render_footer();
        exit;
    }

    return $user;
}
