<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getPdo();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM doctor_schedules WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();
if ($row === false) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $pdo->prepare('DELETE FROM doctor_schedules WHERE id = ?');
    $del->execute([$id]);
    header('Location: schedule.php?doctor_id=' . $row['doctor_id']);
    exit;
}

$days = getDayNames();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление из графика</title>
</head>
<body>
    <h1>Удалить часы работы?</h1>
    <p><?= e($days[(int) $row['day_of_week']]) ?>: <?= e($row['start_time']) ?> – <?= e($row['end_time']) ?></p>

    <form method="post">
        <button type="submit">Удалить</button>
        <a href="schedule.php?doctor_id=<?= e($row['doctor_id']) ?>">Отмена</a>
    </form>
</body>
</html>