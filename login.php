<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'admin') {
        header('Location: /event_booking/admin/events.php');
    } else {
        header('Location: /event_booking/index.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Пожалуйста, заполните все поля.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Неверный e-mail или пароль.';
        } else {
            $_SESSION['user'] = [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];

            if ($user['role'] === 'admin') {
                header('Location: /event_booking/admin/events.php');
            } else {
                header('Location: /event_booking/index.php');
            }
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-layout">
    <section>
        <div class="auth-tagline">
            <span class="auth-dot"></span>
            Единая система входа для пользователей и администратора
        </div>
        <h2 class="auth-hero-title">Вход в систему</h2>
        <p class="auth-hero-text">
            Войдите под своей учетной записью. В зависимости от вашей роли вы получите доступ либо к бронированию событий, либо к административной панели.
        </p>
        <p class="auth-hero-text">
            Если у вас еще нет аккаунта — сначала пройдите регистрацию.
        </p>
    </section>

    <section>
        <div class="card-form">
            <h3 style="margin-bottom: 8px;">Авторизация</h3>

            <?php if ($error): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn" style="width: 100%; margin-top: 4px;">Войти</button>
            </form>

            <p style="font-size: 0.82rem; color: #6b7280; margin-top: 10px;">
                Нет аккаунта? <a href="/event_booking/register.php">Зарегистрируйтесь</a>.
            </p>
        </div>
    </section>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
