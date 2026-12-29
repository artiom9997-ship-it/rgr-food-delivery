<?php

require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/db.php';

if (isLoggedIn()) {
    redirect('/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    checkCsrf();

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {

        $error = 'Enter a valid name.';

    } elseif (!preg_match('/^[0-9+\-() ]{7,20}$/', $phone)) {

        $error = 'Enter a valid phone number.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {

        $error = 'Enter a valid email address.';

    } elseif (strlen($password) < 8) {

        $error = 'Password must contain at least 8 characters.';

    } else {

        try {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, phone, email)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([$name, $phone, $email]);

            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "SELECT role_id FROM roles WHERE name = 'user'"
            );

            $stmt->execute();
            $roleId = $stmt->fetchColumn();

            if (!$roleId) {
                throw new RuntimeException('User role not found.');
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO accounts (email, password_hash, role_id, user_id)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $email,
                $passwordHash,
                $roleId,
                $userId
            ]);

            $pdo->commit();

            setFlash('Registration successful. Please log in.');
            redirect('/login.php');

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23000') {
                $error = 'This email address is already registered.';
            } else {
                error_log($e->getMessage());
                $error = 'Registration failed. Please try again.';
            }

        } catch (RuntimeException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            $error = 'Registration failed. Please try again.';
        }
    }
}

require_once __DIR__ . '/../src/header.php';

?>

<h1>Register</h1>

<?php if ($error !== ''): ?>

    <p style="color: red;">
        <?= e($error) ?>
    </p>

<?php endif; ?>

<form method="post" action="">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= e(csrfToken()) ?>"
    >

    <label>Name:</label><br>
    <input
        type="text"
        name="name"
        maxlength="100"
        required
        value="<?= e($_POST['name'] ?? '') ?>"
    >

    <br>

    <label>Phone:</label><br>
    <input
        type="tel"
        name="phone"
        maxlength="20"
        required
        value="<?= e($_POST['phone'] ?? '') ?>"
    >

    <br>

    <label>Email:</label><br>
    <input
        type="email"
        name="email"
        maxlength="100"
        required
        value="<?= e($_POST['email'] ?? '') ?>"
    >

    <br>

    <label>Password:</label><br>
    <input
        type="password"
        name="password"
        minlength="8"
        required
    >

    <br>

    <button type="submit">
        Register
    </button>

</form>

<p>
    Already have an account?
    <a href="/login.php">Login</a>
</p>

<?php require_once __DIR__ . '/../src/footer.php'; ?>
