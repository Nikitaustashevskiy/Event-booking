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

$error = '';
$success = '';


if (isset($_GET['delete']) && ctype_digit($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    $stmt->execute([$delete_id]);
    $success = 'Мероприятие удалено.';
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_date  = $_POST['event_date'] ?? '';
    $location    = trim($_POST['location'] ?? '');
    $total_seats = (int)($_POST['total_seats'] ?? 0);

    if ($title === '' || $event_date === '' || $location === '' || $total_seats <= 0) {
        $error = 'Заполните все обязательные поля и укажите корректное количество мест.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO events (title, description, event_date, location, total_seats, available_seats)
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $event_date, $location, $total_seats, $total_seats]);
        $success = 'Мероприятие успешно добавлено.';
    }
}


$q = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM events WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND (title LIKE ? OR location LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY event_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h2>Админ-панель: мероприятия</h2>
        <p>Управление списком местных событий и квотой мест.</p>
    </div>
    <form method="get" class="filter-form">
        <div class="filter-form-top">
            <input
                type="text"
                name="q"
                placeholder="Поиск по названию или месту"
                value="<?php echo htmlspecialchars($q); ?>"
            >
            <button type="submit" class="btn">Поиск</button>
            <a href="/event_booking/admin/bookings.php" class="btn-outline">Все бронирования</a>
        </div>
    </form>
</div>

<section class="admin-layout" style="margin-bottom: 12px;">
    <article class="card-form">
        <h3 style="margin-bottom: 8px;">Добавить новое мероприятие</h3>

        <?php if ($error): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p class="success"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="action" value="create">

            <div class="form-group">
                <label for="title">Название *</label>
                <input type="text" id="title" name="title" required>
            </div>

            <div class="form-group">
                <label for="description">Описание</label>
                <textarea id="description" name="description" rows="4"></textarea>
            </div>

            <div class="form-group">
                <label for="event_date">Дата и время (формат YYYY-MM-DD HH:MM:SS) *</label>
                <input type="text" id="event_date" name="event_date" placeholder="2025-12-31 19:00:00" required>
            </div>

            <div class="form-group">
                <label for="location">Место проведения *</label>
                <input type="text" id="location" name="location" required>
            </div>

            <div class="form-group">
                <label for="total_seats">Всего мест *</label>
                <input type="number" id="total_seats" name="total_seats" min="1" required>
            </div>

            <button type="submit" class="btn" style="width: 100%; margin-top: 4px;">Добавить мероприятие</button>
        </form>
    </article>

    <article>
        <div class="table-card">
            <h3 style="margin-bottom: 8px;">Список мероприятий</h3>

            <?php if (empty($events)): ?>
                <p>Мероприятий пока нет.</p>
            <?php else: ?>
                <div>
                    <table>
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Название</th>
                            <th>Дата и время</th>
                            <th>Место</th>
                            <th>Свободные / Всего</th>
                            <th>Действия</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td><?php echo (int)$event['id']; ?></td>
                                <td><?php echo htmlspecialchars($event['title']); ?></td>
                                <td><?php echo htmlspecialchars($event['event_date']); ?></td>
                                <td><?php echo htmlspecialchars($event['location']); ?></td>
                                <td><?php echo (int)$event['available_seats'] . ' / ' . (int)$event['total_seats']; ?></td>
                                <td>
                                    <a href="/event_booking/event.php?id=<?php echo (int)$event['id']; ?>" class="btn" style="font-size: 0.78rem; padding: 5px 10px;">Открыть</a>
                                    <a href="/event_booking/admin/edit_event.php?id=<?php echo (int)$event['id']; ?>"
                                       class="btn-outline"
                                       style="font-size: 0.78rem; padding: 5px 10px; margin-left: 4px;">
                                        Редактировать
                                    </a>
                                    <a href="/event_booking/admin/events.php?delete=<?php echo (int)$event['id']; ?>"
                                       class="btn-outline"
                                       style="font-size: 0.78rem; padding: 5px 10px; margin-left: 4px;"
                                       onclick="return confirm('Удалить мероприятие?');">
                                        Удалить
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </article>
</section>

<?php
require_once __DIR__ . '/../includes/footer.php';
