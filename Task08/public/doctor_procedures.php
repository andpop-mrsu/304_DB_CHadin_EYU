<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getPdo();
$doctorId = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);
if ($doctorId === false || $doctorId === null) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT full_name FROM doctors WHERE id = ?');
$stmt->execute([$doctorId]);
$doctor = $stmt->fetch();
if ($doctor === false) {
    header('Location: index.php');
    exit;
}

$procStmt = $pdo->prepare(
    'SELECT cp.performed_at, s.title AS service_title, p.full_name AS patient_name, cp.actual_price
     FROM completed_procedures AS cp
     INNER JOIN services AS s ON s.id = cp.service_id
     INNER JOIN patients AS p ON p.id = cp.patient_id
     WHERE cp.doctor_id = ?
     ORDER BY cp.performed_at ASC'
);
$procStmt->execute([$doctorId]);
$procedures = $procStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оказанные услуги</title>
</head>
<body>
    <h1>Оказанные услуги: <?= e($doctor['full_name']) ?></h1>
    <p><a href="index.php">← Назад к врачам</a></p>

    <?php if ($procedures === []): ?>
        <p>Услуг пока не оказано.</p>
    <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th>Пациент</th>
                    <th>Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($procedures as $proc): ?>
                    <tr>
                        <td><?= e($proc['performed_at']) ?></td>
                        <td><?= e($proc['service_title']) ?></td>
                        <td><?= e($proc['patient_name']) ?></td>
                        <td><?= e(number_format((float) $proc['actual_price'], 2, '.', ' ')) ?> руб.</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>