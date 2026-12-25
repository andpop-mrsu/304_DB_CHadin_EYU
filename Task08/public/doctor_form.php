<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getPdo();
$specializations = $pdo->query(
    'SELECT sp.id, sp.name, GROUP_CONCAT(sv.title, ", ") AS services
     FROM specializations AS sp
     LEFT JOIN specialization_services AS ss ON ss.specialization_id = sp.id
     LEFT JOIN services AS sv ON sv.id = ss.service_id
     GROUP BY sp.id, sp.name
     ORDER BY sp.name ASC'
)->fetchAll();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = $id !== false && $id !== null;
$error = null;

$doctor = [
    'full_name' => '',
    'specialization_id' => $specializations[0]['id'] ?? '',
    'phone' => '',
    'salary_percent' => '35',
    'hire_date' => date('Y-m-d'),
    'status' => 'active',
    'dismissal_date' => '',
];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM doctors WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row === false) {
        header('Location: index.php');
        exit;
    }
    $doctor = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $doctor['specialization_id'] = (int) ($_POST['specialization_id'] ?? 0);
    $doctor['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $doctor['salary_percent'] = (float) ($_POST['salary_percent'] ?? 0);
    $doctor['hire_date'] = trim((string) ($_POST['hire_date'] ?? ''));
    $doctor['status'] = (string) ($_POST['status'] ?? 'active');
    $doctor['dismissal_date'] = trim((string) ($_POST['dismissal_date'] ?? ''));

    $dismissalDate = $doctor['status'] === 'dismissed' ? $doctor['dismissal_date'] : null;

    if ($doctor['full_name'] === '' || $doctor['phone'] === '' || $doctor['hire_date'] === '') {
        $error = 'Заполните ФИО, телефон и дату приема.';
    } elseif ($doctor['salary_percent'] <= 0 || $doctor['salary_percent'] > 100) {
        $error = 'Процент зарплаты должен быть от 1 до 100.';
    } elseif ($doctor['status'] === 'dismissed' && ($dismissalDate === '' || $dismissalDate < $doctor['hire_date'])) {
        $error = 'Для уволенного врача укажите дату увольнения (не раньше даты приема).';
    } else {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare(
                    'UPDATE doctors
                     SET specialization_id = ?, full_name = ?, phone = ?, salary_percent = ?, hire_date = ?, dismissal_date = ?, status = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $doctor['specialization_id'],
                    $doctor['full_name'],
                    $doctor['phone'],
                    $doctor['salary_percent'],
                    $doctor['hire_date'],
                    $dismissalDate,
                    $doctor['status'],
                    $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO doctors (specialization_id, full_name, phone, salary_percent, hire_date, dismissal_date, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $doctor['specialization_id'],
                    $doctor['full_name'],
                    $doctor['phone'],
                    $doctor['salary_percent'],
                    $doctor['hire_date'],
                    $dismissalDate,
                    $doctor['status'],
                ]);
            }
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            $error = 'Ошибка сохранения (возможно, такой телефон уже есть в базе).';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Редактировать врача' : 'Добавить врача' ?></title>
</head>
<body>
    <h1><?= $isEdit ? 'Редактировать врача' : 'Добавить врача' ?></h1>

    <?php if ($error !== null): ?>
        <p><strong><?= e($error) ?></strong></p>
    <?php endif; ?>

    <form method="post">
        <p>
            <label>ФИО:<br>
                <input type="text" name="full_name" value="<?= e($doctor['full_name']) ?>" required>
            </label>
        </p>
        <p>
            <label>Специализация:<br>
                <select name="specialization_id">
                    <?php foreach ($specializations as $sp): ?>
                        <option value="<?= e($sp['id']) ?>" <?= (int) $doctor['specialization_id'] === (int) $sp['id'] ? 'selected' : '' ?>>
                            <?= e($sp['name']) ?> (<?= e($sp['services'] ?? 'нет услуг') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>
        <p>
            <label>Телефон:<br>
                <input type="text" name="phone" value="<?= e($doctor['phone']) ?>" required>
            </label>
        </p>
        <p>
            <label>Процент зарплаты:<br>
                <input type="number" step="0.1" min="1" max="100" name="salary_percent" value="<?= e($doctor['salary_percent']) ?>" required>
            </label>
        </p>
        <p>
            <label>Дата приема:<br>
                <input type="date" name="hire_date" value="<?= e($doctor['hire_date']) ?>" required>
            </label>
        </p>
        <p>
            <label>Статус:<br>
                <select name="status">
                    <option value="active" <?= $doctor['status'] === 'active' ? 'selected' : '' ?>>Работает</option>
                    <option value="dismissed" <?= $doctor['status'] === 'dismissed' ? 'selected' : '' ?>>Уволен</option>
                </select>
            </label>
        </p>
        <p>
            <label>Дата увольнения (если уволен):<br>
                <input type="date" name="dismissal_date" value="<?= e($doctor['dismissal_date'] ?? '') ?>">
            </label>
        </p>
        <p>
            <button type="submit">Сохранить</button>
            <a href="index.php">Отмена</a>
        </p>
    </form>
</body>
</html>