<?php

require_once __DIR__ . '/../../src/helpers.php';

requireRole('admin');

require_once __DIR__ . '/../../src/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/users/');
}

checkCsrf();

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('Invalid user ID.');
    redirect('/users/');
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT name, phone, email
         FROM users
         WHERE user_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$id]);

    $oldValues = $stmt->fetch();

    if (!$oldValues) {
        throw new RuntimeException('User not found.');
    }

    $stmt = $pdo->prepare(
        "DELETE FROM users
         WHERE user_id = ?"
    );

    $stmt->execute([$id]);

    logAudit(
        $pdo,
        'DELETE',
        'users',
        $id,
        $oldValues,
        null
    );

    $pdo->commit();

    setFlash('User deleted successfully.');

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    setFlash('Error while deleting user.');

}

redirect('/users/');
