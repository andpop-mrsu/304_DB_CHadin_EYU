<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$doctors = [];
$procedures = [];
$selectedDoctorId = null;
$errorMessage = null;

try {
    $pdo = createDatabaseConnection(__DIR__ . '/clinic.db');
    $doctors = getDoctors($pdo);

    $doctorsById = [];
    foreach ($doctors as $doctor) {
        $doctorsById[$doctor['id']] = $doctor;
    }

    $rawDoctorId = $_GET['doctor_id'] ?? '';
    if (!is_string($rawDoctorId)) {
        $errorMessage = 'Некорректный формат параметра фильтрации.';
    } elseif ($rawDoctorId !== '') {
        $parsedId = filter_var($rawDoctorId, FILTER_VALIDATE_INT);
        if ($parsedId === false || !array_key_exists($parsedId, $doctorsById)) {
            $errorMessage = 'Врач с указанным номером не найден в базе данных.';
        } else {
            $selectedDoctorId = $parsedId;
        }
    }

    if ($errorMessage === null) {
        $procedures = getCompletedProcedures($pdo, $selectedDoctorId);
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка базы данных: ' . $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Выполненные услуги врачей клиники</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 32px auto;
            max-width: 960px;
            padding: 0 16px;
            color: #222;
        }
        h1 {
            font-size: 24px;
            margin-bottom: 20px;
        }
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            margin-bottom: 24px;
            padding: 16px;
            background-color: #f5f7fa;
            border: 1px solid #dce1e7;
            border-radius: 6px;
        }
        .filter-form select,
        .filter-form button {
            padding: 8px 12px;
            font-size: 14px;
        }
        .filter-form button {
            cursor: pointer;
            background-color: #2563eb;
            color: #fff;
            border: none;
            border-radius: 4px;
        }
        .filter-form button:hover {
            background-color: #1d4ed8;
        }
        .alert-error {
            padding: 12px 16px;
            margin-bottom: 20px;
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            border-radius: 6px;
        }
        .empty-state {
            padding: 16px;
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            color: #4b5563;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            text-align: left;
        }
        th {
            background-color: #f3f4f6;
        }
        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .col-number,
        .col-price {
            text-align: right;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <h1>Услуги, оказанные врачами клиники</h1>

    <form class="filter-form" method="get" action="index.php">
        <label for="doctor_id">Номер врача:</label>
        <select id="doctor_id" name="doctor_id">
            <option value="">Все врачи</option>
            <?php foreach ($doctors as $doctor): ?>
                <option
                    value="<?= htmlspecialchars((string) $doctor['id'], ENT_QUOTES, 'UTF-8') ?>"
                    <?= $selectedDoctorId === $doctor['id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars((string) $doctor['id'], ENT_QUOTES, 'UTF-8') ?> —
                    <?= htmlspecialchars($doctor['full_name'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($doctor['status'] === 'dismissed'): ?>
                        (уволен)
                    <?php endif; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if ($errorMessage !== null): ?>
        <div class="alert-error">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php elseif ($procedures === []): ?>
        <div class="empty-state">
            Выполненных услуг по выбранному фильтру не найдено.
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th class="col-number">№ врача</th>
                    <th>ФИО врача</th>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th class="col-price">Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($procedures as $procedure): ?>
                    <tr>
                        <td class="col-number">
                            <?= htmlspecialchars((string) $procedure['doctor_id'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td>
                            <?= htmlspecialchars((string) $procedure['doctor_name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td>
                            <?= htmlspecialchars((string) $procedure['performed_at'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td>
                            <?= htmlspecialchars((string) $procedure['service_title'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="col-price">
                            <?= htmlspecialchars(number_format((float) $procedure['actual_price'], 2, '.', ' '), ENT_QUOTES, 'UTF-8') ?> руб.
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>