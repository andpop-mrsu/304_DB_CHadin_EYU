<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getPdo();
$doctors = $pdo->query(
    'SELECT d.id, d.full_name, d.phone, d.salary_percent, d.status, d.dismissal_date, s.name AS specialization
     FROM doctors AS d
     INNER JOIN specializations AS s ON s.id = d.specialization_id
     ORDER BY d.full_name ASC, d.id ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Врачи клиники</title>
</head>
<body>
    <h1>Врачи клиники</h1>

    <p>
        <a href="appointment_form.php">Предварительная запись к врачу</a>
    </p>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>ФИО</th>
                <th>Специализация</th>
                <th>Телефон</th>
                <th>Ставка</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($doctors as $doctor): ?>
                <tr>
                    <td><?= e($doctor['full_name']) ?></td>
                    <td><?= e($doctor['specialization']) ?></td>
                    <td><?= e($doctor['phone']) ?></td>
                    <td><?= e($doctor['salary_percent']) ?>%</td>
                    <td><?= $doctor['status'] === 'active' ? 'Работает' : 'Уволен (' . e($doctor['dismissal_date']) . ')' ?></td>
                    <td>
                        <a href="doctor_form.php?id=<?= e($doctor['id']) ?>">Редактировать</a> |
                        <a href="doctor_delete.php?id=<?= e($doctor['id']) ?>">Удалить</a> |
                        <a href="schedule.php?doctor_id=<?= e($doctor['id']) ?>">График</a> |
                        <a href="doctor_procedures.php?doctor_id=<?= e($doctor['id']) ?>">Оказанные услуги</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p>
        <a href="doctor_form.php">Добавить</a>
    </p>
</body>
</html>