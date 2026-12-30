<?php

if (session_status() !== PHP_SESSION_ACTIVE) {

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])
    ]);

    session_start();
}

function e($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function h($value): string
{
    return e($value);
}

function redirect(string $url): never
{
    header("Location: $url");
    exit;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function checkCsrf(): void
{
    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'] ?? '',
            $_POST['csrf_token']
        )
    ) {
        http_response_code(419);
        die('CSRF token error.');
    }
}

function setFlash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function getFlash(): ?string
{
    $message = $_SESSION['flash'] ?? null;

    unset($_SESSION['flash']);

    return $message;
}
function isLoggedIn(): bool
{
    return isset($_SESSION['account_id']);
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'account_id' => $_SESSION['account_id'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role'],
        'user_id' => $_SESSION['user_id'] ?? null
    ];
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('Please log in to continue.');
        redirect('/login.php');
    }
}

function requireRole(string $role): void
{
    requireLogin();

    if (($_SESSION['role'] ?? null) !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }
}
function logAudit(
    PDO $pdo,
    string $action,
    string $entity,
    int $entityId,
    ?array $oldValues = null,
    ?array $newValues = null
): void {
    $user = currentUser();

    if ($user === null) {
        throw new RuntimeException('Audit requires an authenticated user.');
    }

    $stmt = $pdo->prepare(
        "INSERT INTO audit_logs (
            account_id,
            actor_email,
            action,
            entity,
            entity_id,
            old_values,
            new_values
        ) VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $user['account_id'],
        $user['email'],
        $action,
        $entity,
        $entityId,
        $oldValues !== null
            ? json_encode($oldValues, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            : null,
        $newValues !== null
            ? json_encode($newValues, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            : null
    ]);
}
