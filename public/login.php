<?php

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

if (isLoggedIn()) {
    redirect('/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    checkCsrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Enter a valid email address.';

    } elseif ($password === '') {

        $error = 'Enter your password.';

    } else {

        $stmt = $pdo->prepare(
            "SELECT
                a.account_id,
                a.email,
                a.password_hash,
                a.user_id,
                r.name AS role
             FROM accounts a
             JOIN roles r ON a.role_id = r.role_id
             WHERE a.email = ?
             LIMIT 1"
        );

        $stmt->execute([$email]);

        $account = $stmt->fetch();

        if (
            $account &&
            password_verify($password, $account['password_hash'])
        ) {

            session_regenerate_id(true);

            $_SESSION['account_id'] = $account['account_id'];
            $_SESSION['email'] = $account['email'];
            $_SESSION['role'] = $account['role'];
            $_SESSION['user_id'] = $account['user_id'];

            setFlash('Welcome, ' . $account['email'] . '!');

            redirect('/');

        } else {

            $error = 'Invalid email or password.';

        }
    }
}

require_once __DIR__ . '/../src/header.php';

?>

<h1>Login</h1>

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

    <label>Email:</label><br>

    <input
        type="email"
        name="email"
        required
        value="<?= e($_POST['email'] ?? '') ?>"
    >

    <br>

    <label>Password:</label><br>

    <input
        type="password"
        name="password"
        required
    >

    <br>

    <button type="submit">
        Login
    </button>

</form>

<?php

require_once __DIR__ . '/../src/footer.php';

?>
