<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getPdo();
$doctorId = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);
if ($doctorId === false || $doctorId === null) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id, full_name FROM doctors WHERE id = ?');
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch();
if ($doctor === false) {
    header('Location: index.php');
    exit;
}

$schStmt = $pdo->prepare(
    'SELECT id, day_of_week, start_time, end_time
     FROM doctor_schedules
     WHERE doctor_id = ?
     ORDER BY day_of_week ASC, start_time ASC'
);
$schStmt->execute([$doctorId]);
$schedules = $schStmt->fetchAll();
$days = getDayNames();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>График работы</title>
</head>
<body>
    <h1>График работы: <?= e($doctor['full_name']) ?></h1>
    <p><a href="index.php">← Назад к врачам</a></p>

    <?php if ($schedules === []): ?>
        <p>График работы еще не заполнен.</p>
    <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>День недели</th>
                    <th>С</th>
                    <th>До</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedules as $row): ?>
                    <tr>
                        <td><?= e($days[(int) $row['day_of_week']]) ?></td>
                        <td><?= e($row['start_time']) ?></td>
                        <td><?= e($row['end_time']) ?></td>
                        <td>
                            <a href="schedule_form.php?doctor_id=<?= e($doctorId) ?>&id=<?= e($row['id']) ?>">Редактировать</a> |
                            <a href="schedule_delete.php?id=<?= e($row['id']) ?>">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p><a href="schedule_form.php?doctor_id=<?= e($doctorId) ?>">Добавить часы работы</a></p>
</body>
</html>