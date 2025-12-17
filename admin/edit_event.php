<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: /event_booking/login.php');
    exit;
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/header.php';

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    echo "<p class='error'>Некорректный идентификатор мероприятия.</p>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$event_id = (int)$_GET['id'];
$error = '';
$success = '';


$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    echo "<p class='error'>Мероприятие не найдено.</p>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_date  = $_POST['event_date'] ?? '';
    $location    = trim($_POST['location'] ?? '');
    $total_seats = (int)($_POST['total_seats'] ?? 0);
    $available_seats = (int)($_POST['available_seats'] ?? 0);

    if ($title === '' || $event_date === '' || $location === '' || $total_seats <= 0) {
        $error = 'Заполните все обязательные поля и укажите корректное количество мест.';
    } elseif ($available_seats < 0 || $available_seats > $total_seats) {
        $error = 'Количество свободных мест не может быть меньше 0 или больше общего количества мест.';
    } else {
        $update = $pdo->prepare("
            UPDATE events
            SET title = ?, description = ?, event_date = ?, location = ?, total_seats = ?, available_seats = ?
            WHERE id = ?
        ");
        $update->execute([$title, $description, $event_date, $location, $total_seats, $available_seats, $event_id]);

        $success = 'Изменения успешно сохранены.';

        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$event_id]);
        $event = $stmt->fetch();
    }
}
?>

<div class="page-header">
    <div>
        <h2>Редактирование мероприятия</h2>
        <p>Измените параметры события и сохраните изменения.</p>
    </div>
    <div>
        <a href="/event_booking/admin/events.php" class="btn-outline">К списку мероприятий</a>
    </div>
</div>

<section class="auth-layout">
    <article class="card-form">
        <h3 style="margin-bottom: 8px;">Параметры мероприятия</h3>

        <?php if ($error): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p class="success"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label for="title">Название *</label>
                <input type="text" id="title" name="title" required
                       value="<?php echo htmlspecialchars($event['title']); ?>">
            </div>

            <div class="form-group">
                <label for="description">Описание</label>
                <textarea id="description" name="description" rows="4"><?php
                    echo htmlspecialchars($event['description']);
                ?></textarea>
            </div>

            <div class="form-group">
                <label for="event_date">Дата и время (формат YYYY-MM-DD HH:MM:SS) *</label>
                <input type="text" id="event_date" name="event_date" required
                       value="<?php echo htmlspecialchars($event['event_date']); ?>">
            </div>

            <div class="form-group">
                <label for="location">Место проведения *</label>
                <input type="text" id="location" name="location" required
                       value="<?php echo htmlspecialchars($event['location']); ?>">
            </div>

            <div class="form-group">
                <label for="total_seats">Всего мест *</label>
                <input type="number" id="total_seats" name="total_seats" min="1" required
                       value="<?php echo (int)$event['total_seats']; ?>">
            </div>

            <div class="form-group">
                <label for="available_seats">Свободных мест *</label>
                <input type="number" id="available_seats" name="available_seats" min="0" required
                       value="<?php echo (int)$event['available_seats']; ?>">
            </div>

            <button type="submit" class="btn" style="width: 100%; margin-top: 4px;">Сохранить изменения</button>
        </form>
    </article>
</section>

<?php
require_once __DIR__ . '/../includes/footer.php';
