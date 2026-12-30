<?php

require_once __DIR__ . '/../../src/helpers.php';

requireRole('admin');

require_once __DIR__ . '/../../src/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/couriers/');
}

checkCsrf();

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('Invalid courier ID.');
    redirect('/couriers/');
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT name, phone, status
         FROM couriers
         WHERE courier_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$id]);

    $oldValues = $stmt->fetch();

    if (!$oldValues) {
        throw new RuntimeException('Courier not found.');
    }

    $stmt = $pdo->prepare(
        "DELETE FROM couriers
         WHERE courier_id = ?"
    );

    $stmt->execute([$id]);

    logAudit(
        $pdo,
        'DELETE',
        'couriers',
        $id,
        $oldValues,
        null
    );

    $pdo->commit();

    setFlash('Courier deleted successfully.');

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    setFlash('Error while deleting courier.');

}

redirect('/couriers/');
