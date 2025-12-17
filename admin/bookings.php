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


$event_id = isset($_GET['event_id']) && ctype_digit($_GET['event_id']) ? (int)$_GET['event_id'] : null;
$q        = trim($_GET['q'] ?? '');
$from     = trim($_GET['from'] ?? '');
$to       = trim($_GET['to'] ?? '');


$eventsStmt = $pdo->query("SELECT id, title FROM events ORDER BY event_date DESC");
$eventsList = $eventsStmt->fetchAll();


$sql = "
    SELECT b.*, e.title, e.event_date, e.location
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    WHERE 1=1
";
$params = [];


if ($event_id) {
    $sql      .= " AND e.id = ?";
    $params[] = $event_id;
}


if ($q !== '') {
    $sql      .= " AND (b.customer_name LIKE ? OR b.customer_email LIKE ?)";
    $like      = '%' . $q . '%';
    $params[]  = $like;
    $params[]  = $like;
}


if ($from !== '') {
    $sql      .= " AND DATE(e.event_date) >= ?";
    $params[] = $from;
}
if ($to !== '') {
    $sql      .= " AND DATE(e.event_date) <= ?";
    $params[] = $to;
}

$sql .= " ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h2>Бронирования</h2>
        <p>Поиск по мероприятиям и клиентам.</p>
    </div>
    <div>
        <a href="/event_booking/admin/events.php" class="btn-outline">К мероприятиям</a>
    </div>
</div>

<section class="card-form" style="margin-bottom: 16px; max-width: 100%;">
    <form method="get" class="filter-form-admin">
        <div class="form-group">
            <label for="event_id">Мероприятие</label>
            <select id="event_id" name="event_id">
                <option value="">Все мероприятия</option>
                <?php foreach ($eventsList as $e): ?>
                    <option
                        value="<?php echo (int)$e['id']; ?>"
                        <?php if ($event_id === (int)$e['id']) echo 'selected'; ?>
                    >
                        <?php echo htmlspecialchars($e['title']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="q">Клиент (имя или e-mail)</label>
            <input
                type="text"
                id="q"
                name="q"
                placeholder="Поиск по клиенту"
                value="<?php echo htmlspecialchars($q); ?>"
            >
        </div>

        <div class="form-group">
            <label>Дата события (с / по)</label>
            <div class="filter-date-range">
                <input
                    type="date"
                    name="from"
                    value="<?php echo htmlspecialchars($from); ?>"
                    title="С даты"
                >
                <input
                    type="date"
                    name="to"
                    value="<?php echo htmlspecialchars($to); ?>"
                    title="По дату"
                >
            </div>
        </div>

        <div class="form-group">
            <button type="submit" class="btn" style="width: 100%; margin-top: 0;">Поиск</button>
        </div>
    </form>
</section>

<div class="table-card">
    <?php if (empty($bookings)): ?>
        <p>Бронирований по выбранным условиям нет.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Мероприятие</th>
                    <th>Дата и место</th>
                    <th>Клиент</th>
                    <th>E-mail</th>
                    <th>Мест</th>
                    <th>Дата бронирования</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><?php echo (int)$b['id']; ?></td>
                        <td><?php echo htmlspecialchars($b['title']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($b['event_date']); ?><br>
                            <span style="font-size: 0.8rem; color:#6b7280;">
                                <?php echo htmlspecialchars($b['location']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($b['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars($b['customer_email']); ?></td>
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
require_once __DIR__ . '/../includes/footer.php';
