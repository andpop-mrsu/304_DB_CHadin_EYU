<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getPdo();
$doctorId = filter_input(INPUT_GET, 'doctor_id', FILTER_VALIDATE_INT);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = $id !== false && $id !== null;

if ($doctorId === false || $doctorId === null) {
    header('Location: index.php');
    exit;
}

$days = getDayNames();
$error = null;
$form = ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '18:00'];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM doctor_schedules WHERE id = ? AND doctor_id = ?');
    $stmt->execute([$id, $doctorId]);
    $row = $stmt->fetch();
    if ($row === false) {
        header('Location: schedule.php?doctor_id=' . $doctorId);
        exit;
    }
    $form = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $day = (int) ($_POST['day_of_week'] ?? 0);
    $start = trim((string) ($_POST['start_time'] ?? ''));
    $end = trim((string) ($_POST['end_time'] ?? ''));
    $form = ['day_of_week' => $day, 'start_time' => $start, 'end_time' => $end];

    if (!isset($days[$day]) || $start === '' || $end === '' || $end <= $start) {
        $error = 'Проверьте день недели и время (время окончания должно быть больше начала).';
    } else {
        if ($isEdit) {
            $stmt = $pdo->prepare('UPDATE doctor_schedules SET day_of_week = ?, start_time = ?, end_time = ? WHERE id = ?');
            $stmt->execute([$day, $start, $end, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)');
            $stmt->execute([$doctorId, $day, $start, $end]);
        }
        header('Location: schedule.php?doctor_id=' . $doctorId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Редактировать график' : 'Добавить график' ?></title>
</head>
<body>
    <h1><?= $isEdit ? 'Редактировать часы работы' : 'Добавить часы работы' ?></h1>

    <?php if ($error !== null): ?>
        <p><strong><?= e($error) ?></strong></p>
    <?php endif; ?>

    <form method="post">
        <p>
            <label>День недели:<br>
                <select name="day_of_week">
                    <?php foreach ($days as $num => $name): ?>
                        <option value="<?= e($num) ?>" <?= (int) $form['day_of_week'] === $num ? 'selected' : '' ?>>
                            <?= e($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>
        <p>
            <label>Начало:<br>
                <input type="time" name="start_time" value="<?= e($form['start_time']) ?>" required>
            </label>
        </p>
        <p>
            <label>Окончание:<br>
                <input type="time" name="end_time" value="<?= e($form['end_time']) ?>" required>
            </label>
        </p>
        <p>
            <button type="submit">Сохранить</button>
            <a href="schedule.php?doctor_id=<?= e($doctorId) ?>">Отмена</a>
        </p>
    </form>
</body>
</html>