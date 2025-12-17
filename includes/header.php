<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Система бронирования билетов</title>
    <link rel="stylesheet" href="/event_booking/styles.css?v=3">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <div class="logo-block">
            <div class="logo-circle">EV</div>
            <div>
                <h1 class="site-title">Система бронирования билетов</h1>
                <p class="site-subtitle">Местные события • Простое онлайн-бронирование</p>
            </div>
        </div>
        <nav class="main-nav">
            <a href="/event_booking/index.php">Главная</a>
            <?php if ($user): ?>
                <a href="/event_booking/my_bookings.php">Мои бронирования</a>
            <?php endif; ?>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <a href="/event_booking/admin/events.php">Админ-панель</a>
            <?php endif; ?>
            <?php if ($user): ?>
                <span class="nav-user">Привет, <?php echo htmlspecialchars($user['name']); ?></span>
                <a href="/event_booking/logout.php" class="btn-outline">Выход</a>
            <?php else: ?>
                <a href="/event_booking/login.php">Вход</a>
                <a href="/event_booking/register.php" class="btn-outline">Регистрация</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">
