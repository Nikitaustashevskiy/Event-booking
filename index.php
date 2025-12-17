<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';


$q = trim($_GET['q'] ?? '');
$has_seats = isset($_GET['has_seats']) && $_GET['has_seats'] === '1';
$date_from = trim($_GET['date_from'] ?? '');
$date_to   = trim($_GET['date_to'] ?? '');


$sql = "SELECT * FROM events WHERE event_date >= NOW()";
$params = [];


if ($q !== '') {
    $sql .= " AND (title LIKE ? OR location LIKE ? OR description LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($has_seats) {
    $sql .= " AND available_seats > 0";
}


if ($date_from !== '') {
    $sql .= " AND DATE(event_date) >= ?";
    $params[] = $date_from;
}

if ($date_to !== '') {
    $sql .= " AND DATE(event_date) <= ?";
    $params[] = $date_to;
}

$sql .= " ORDER BY event_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h2>Ближайшие мероприятия</h2>
        <p>Выберите интересующее событие, воспользуйтесь поиском и при необходимости ограничьте даты.</p>
    </div>
</div>

<form method="get" class="filter-form">
    <div class="filter-form-top">
        <input
            type="text"
            name="q"
            placeholder="Поиск по названию или месту"
            value="<?php echo htmlspecialchars($q); ?>"
        >
        <div class="filter-dates">
            <span>с</span>
            <input
                type="date"
                name="date_from"
                value="<?php echo htmlspecialchars($date_from); ?>"
            >
            <span>по</span>
            <input
                type="date"
                name="date_to"
                value="<?php echo htmlspecialchars($date_to); ?>"
            >
        </div>
        <button type="submit" class="btn">Поиск</button>
    </div>

    <div class="filter-form-bottom">
        <label class="filter-checkbox">
            <input
                type="checkbox"
                name="has_seats"
                value="1"
                <?php if ($has_seats) echo 'checked'; ?>
            >
            только с доступными местами
        </label>
    </div>
</form>

<?php if (empty($events)): ?>
    <p>По заданным условиям мероприятия не найдены.</p>
<?php else: ?>
    <section id="events" class="event-grid">
        <?php foreach ($events as $event): ?>
            <article class="event-card">
                <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                <div class="event-meta">
                    <span><strong>Дата и время:</strong> <?php echo htmlspecialchars($event['event_date']); ?></span>
                    <span><strong>Место:</strong> <?php echo htmlspecialchars($event['location']); ?></span>
                    <span><strong>Свободных мест:</strong> <?php echo (int)$event['available_seats']; ?> из <?php echo (int)$event['total_seats']; ?></span>
                </div>
                <span class="badge">
                    <span class="badge-dot"></span>
                    Доступно онлайн-бронирование
                </span>
                <?php if (!empty($event['description'])): ?>
                    <p class="event-description">
                        <?php echo nl2br(htmlspecialchars(mb_strimwidth($event['description'], 0, 180, '...'))); ?>
                    </p>
                <?php endif; ?>
                <div class="event-actions">
                    <a class="btn" href="event.php?id=<?php echo (int)$event['id']; ?>">Забронировать</a>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
