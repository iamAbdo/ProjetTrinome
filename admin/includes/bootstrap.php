<?php
declare(strict_types=1);
require __DIR__ . '/../../private/config.php';

ensure_session();

function is_admin_authenticated(): bool
{
    return isset($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin_authenticated()) {
        header('Location: login.php');
        exit;
    }
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Persist a short description of what the current admin just performed.
 */
function log_admin_action(string $action, ?int $adminId = null): void
{
    global $connection;

    if ($action === '') {
        return;
    }

    $adminId = $adminId ?? (int)($_SESSION['admin_id'] ?? 0);

    if ($adminId <= 0 || !$connection instanceof mysqli) {
        return;
    }

    try {
        $stmt = $connection->prepare('INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)');

        if (!$stmt) {
            return;
        }

        $stmt->bind_param('is', $adminId, $action);
        $stmt->execute();
    } catch (Throwable $exception) {
        // Logging must never break the main action.
    }
}

