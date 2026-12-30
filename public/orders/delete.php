<?php

require_once __DIR__ . '/../../src/helpers.php';

requireRole('admin');

require_once __DIR__ . '/../../src/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/orders/');
}

checkCsrf();

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    setFlash('Invalid order ID.');
    redirect('/orders/');
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT
            user_id,
            courier_id,
            restaurant,
            dish_name,
            delivery_address,
            total_price
         FROM orders
         WHERE order_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$id]);

    $oldValues = $stmt->fetch();

    if (!$oldValues) {
        throw new RuntimeException('Order not found.');
    }

    $stmt = $pdo->prepare(
        "DELETE FROM orders
         WHERE order_id = ?"
    );

    $stmt->execute([$id]);

    logAudit(
        $pdo,
        'DELETE',
        'orders',
        $id,
        $oldValues,
        null
    );

    $pdo->commit();

    setFlash('Order deleted successfully.');

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    setFlash('Error while deleting order.');

}

redirect('/orders/');
