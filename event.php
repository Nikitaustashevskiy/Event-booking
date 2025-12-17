<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    echo "<p class='error'>Некорректный запрос.</p>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$event_id = (int)$_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    echo "<p class='error'>Мероприятие не найдено.</p>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$error = '';
$success = '';
$user = $_SESSION['user'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        $error = 'Для бронирования необходимо войти в систему или зарегистрироваться.';
    } else {
        $seats = (int)($_POST['seats'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');

        if ($seats <= 0 || $phone === '') {
            $error = 'Пожалуйста, укажите количество мест и номер телефона.';
        } elseif ($seats > $event['available_seats']) {
            $error = 'Недостаточно свободных мест для бронирования.';
        } else {
            $customer_name  = $user['name'] . ' (тел: ' . $phone . ')';
            $customer_email = $user['email'];

            $pdo->beginTransaction();
            try {
                $insert = $pdo->prepare("INSERT INTO bookings (event_id, customer_name, customer_email, seats) VALUES (?, ?, ?, ?)");
                $insert->execute([$event_id, $customer_name, $customer_email, $seats]);

                $update = $pdo->prepare("UPDATE events SET available_seats = available_seats - ? WHERE id = ? AND available_seats >= ?");
                $update->execute([$seats, $event_id, $seats]);

                if ($update->rowCount() === 0) {
                    $pdo->rollBack();
                    $error = 'К сожалению, эти места уже были заняты. Попробуйте еще раз.';
                } else {
                    $pdo->commit();
                    $success = 'Бронирование успешно оформлено!';
                    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
                    $stmt->execute([$event_id]);
                    $event = $stmt->fetch();
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Ошибка при бронировании: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="page-header">
    <div>
        <h2><?php echo htmlspecialchars($event['title']); ?></h2>
        <p>Заполните форму, чтобы забронировать места на мероприятие.</p>
    </div>
</div>

<section class="event-grid">
    <article class="event-card">
        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
        <div class="event-meta">
            <span><strong>Дата и время:</strong> <?php echo htmlspecialchars($event['event_date']); ?></span>
            <span><strong>Место проведения:</strong> <?php echo htmlspecialchars($event['location']); ?></span>
            <span><strong>Свободных мест:</strong> <?php echo (int)$event['available_seats']; ?> из <?php echo (int)$event['total_seats']; ?></span>
        </div>
        <?php if (!empty($event['description'])): ?>
            <p class="event-description">
                <?php echo nl2br(htmlspecialchars($event['description'])); ?>
            </p>
        <?php endif; ?>
    </article>

    <article class="card-form">
        <h3 style="margin-bottom: 8px;">Форма бронирования</h3>

        <?php if ($error): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p class="success"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>

        <?php if (!$user): ?>
            <p class="info">
                Для бронирования необходимо выполнить вход в систему или зарегистрироваться.
            </p>
            <div style="display:flex; gap:8px; margin-top:8px;">
                <a href="/event_booking/login.php" class="btn">Войти</a>
                <a href="/event_booking/register.php" class="btn-outline">Регистрация</a>
            </div>
        <?php else: ?>
            <form method="post">
                <div class="form-group">
                    <label for="seats">Количество мест</label>
                    <input type="number" id="seats" name="seats" min="1" max="<?php echo (int)$event['available_seats']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Номер телефона</label>
                    <input type="text" id="phone" name="phone" required>
                </div>

                <button type="submit" class="btn">Забронировать</button>
            </form>
        <?php endif; ?>
    </article>
</section>

<?php
require_once __DIR__ . '/includes/footer.php';
