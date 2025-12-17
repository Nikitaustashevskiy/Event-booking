<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    header('Location: /event_booking/login.php');
    exit;
}

$user = $_SESSION['user'];


$q         = trim($_GET['q'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to   = trim($_GET['date_to'] ?? '');


$sql = "
    SELECT b.*, e.title, e.event_date, e.location
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    WHERE b.customer_email = ?
";
$params = [$user['email']];

if ($q !== '') {
    $sql .= " AND e.title LIKE ?";
    $params[] = '%' . $q . '%';
}

if ($date_from !== '') {
    $sql .= " AND DATE(e.event_date) >= ?";
    $params[] = $date_from;
}

if ($date_to !== '') {
    $sql .= " AND DATE(e.event_date) <= ?";
    $params[] = $date_to;
}

$sql .= " ORDER BY e.event_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Мои бронирования</h2>
        <p>Список мероприятий, на которые вы записались. Используйте поиск и диапазон дат.</p>
    </div>
</div>

<form method="get" class="filter-form" style="margin-bottom: 12px;">
    <div class="filter-form-top">
        <input
            type="text"
            name="q"
            placeholder="Поиск по названию события"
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
</form>

<div class="table-card">
    <?php if (empty($bookings)): ?>
        <p>Бронирований по выбранным условиям нет.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                <tr>
                    <th>Мероприятие</th>
                    <th>Дата и место</th>
                    <th>Мест</th>
                    <th>Дата бронирования</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($b['title']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($b['event_date']); ?><br>
                            <span style="font-size: 0.8rem; color:#6b7280;">
                                <?php echo htmlspecialchars($b['location']); ?>
                            </span>
                        </td>
                        <td><?php echo (int)$b['seats']; ?></td>
                        <td><?php echo htmlspecialchars($b['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
