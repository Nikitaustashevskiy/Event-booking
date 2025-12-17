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
    $name            = trim($_POST['name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $password_repeat = $_POST['password_repeat'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $password_repeat === '') {
        $error = 'Пожалуйста, заполните все поля.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный e-mail.';
    } elseif ($password !== $password_repeat) {
        $error = 'Пароли не совпадают.';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен содержать не менее 6 символов.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким e-mail уже зарегистрирован.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'user')");
            $insert->execute([$name, $email, $hash]);
            $user_id = $pdo->lastInsertId();

            $_SESSION['user'] = [
                'id'    => $user_id,
                'name'  => $name,
                'email' => $email,
                'role'  => 'user',
            ];

            header('Location: /event_booking/index.php');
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
            Общая регистрация для пользователей и администратора
        </div>
        <h2 class="auth-hero-title">Регистрация</h2>
        <p class="auth-hero-text">
            Создайте учетную запись, чтобы бронировать билеты на мероприятия. 
            При назначении роли «администратор» через базу данных вы получите доступ к админ-панели.
        </p>
        <p class="auth-hero-text">
            Роль пользователя или администратора хранится в таблице <strong>users</strong> в базе данных.
        </p>
    </section>

    <section>
        <div class="card-form">
            <h3 style="margin-bottom: 8px;">Создание аккаунта</h3>

            <?php if ($error): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label for="name">Имя и фамилия</label>
                    <input type="text" id="name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label for="password_repeat">Повтор пароля</label>
                    <input type="password" id="password_repeat" name="password_repeat" required>
                </div>

                <button type="submit" class="btn" style="width: 100%; margin-top: 4px;">Зарегистрироваться</button>
            </form>

            <p style="font-size: 0.82rem; color: #6b7280; margin-top: 10px;">
                Уже есть аккаунт? <a href="/event_booking/login.php">Войдите</a>.
            </p>
        </div>
    </section>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
