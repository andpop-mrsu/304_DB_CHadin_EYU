<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getPdo();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM doctors WHERE id = ?');
$stmt->execute([$id]);
$doctor = $stmt->fetch();
if ($doctor === false) {
    header('Location: index.php');
    exit;
}

$historyStmt = $pdo->prepare(
    'SELECT (SELECT COUNT(*) FROM appointments WHERE doctor_id = ?) +
            (SELECT COUNT(*) FROM completed_procedures WHERE doctor_id = ?)'
);
$historyStmt->execute([$id, $id]);
$hasHistory = (int) $historyStmt->fetchColumn() > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$hasHistory) {
        $del = $pdo->prepare('DELETE FROM doctors WHERE id = ?');
        $del->execute([$id]);
    } elseif ($doctor['status'] === 'active') {
        $upd = $pdo->prepare('UPDATE doctors SET status = "dismissed", dismissal_date = ? WHERE id = ?');
        $upd->execute([date('Y-m-d'), $id]);
    }
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление врача</title>
</head>
<body>
    <h1>Удаление врача</h1>
    <p>Врач: <strong><?= e($doctor['full_name']) ?></strong></p>

    <?php if ($hasHistory): ?>
        <p>У врача есть история приемов или оказанных услуг, поэтому полностью удалить его нельзя.</p>
        <?php if ($doctor['status'] === 'active'): ?>
            <form method="post">
                <button type="submit">Перевести в статус «Уволен»</button>
                <a href="index.php">Отмена</a>
            </form>
        <?php else: ?>
            <p><a href="index.php">Назад</a></p>
        <?php endif; ?>
    <?php else: ?>
        <p>Вы действительно хотите удалить этого врача?</p>
        <form method="post">
            <button type="submit">Удалить</button>
            <a href="index.php">Отмена</a>
        </form>
    <?php endif; ?>
</body>
</html>