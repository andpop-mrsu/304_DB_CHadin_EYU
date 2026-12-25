<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getPdo();
$services = $pdo->query('SELECT id, title, price, duration_minutes FROM services ORDER BY title ASC')->fetchAll();
$patients = $pdo->query('SELECT id, full_name, phone FROM patients ORDER BY full_name ASC')->fetchAll();

$src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$serviceId = filter_var($src['service_id'] ?? '', FILTER_VALIDATE_INT);
$date = trim((string) ($src['date'] ?? date('Y-m-d', strtotime('+1 day'))));
$doctorId = filter_var($src['doctor_id'] ?? '', FILTER_VALIDATE_INT);
$error = null;

// Выбранная услуга
$service = null;
if ($serviceId !== false && $serviceId !== null) {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch() ?: null;
}

// Врачи только подходящей специализации
$doctors = [];
if ($service !== null) {
    $stmt = $pdo->prepare(
        'SELECT d.id, d.full_name, sp.name AS specialization
         FROM doctors AS d
         INNER JOIN specializations AS sp ON sp.id = d.specialization_id
         INNER JOIN specialization_services AS ss ON ss.specialization_id = d.specialization_id
         WHERE ss.service_id = ? AND d.status = "active"
         ORDER BY d.full_name ASC'
    );
    $stmt->execute([$service['id']]);
    $doctors = $stmt->fetchAll();
}

$validDoctorIds = array_map(static fn (array $d): int => (int) $d['id'], $doctors);
if ($doctorId === false || !in_array($doctorId, $validDoctorIds, true)) {
    $doctorId = null;
}

// Свободное время из графика минус существующие записи
$slots = [];
if ($service !== null && $doctorId !== null && $date !== '') {
    $dayOfWeek = (int) date('N', strtotime($date));

    $schStmt = $pdo->prepare('SELECT start_time, end_time FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ? ORDER BY start_time');
    $schStmt->execute([$doctorId, $dayOfWeek]);
    $shifts = $schStmt->fetchAll();

    $appStmt = $pdo->prepare(
        'SELECT start_time, end_time
         FROM appointments
         WHERE doctor_id = ? AND start_time LIKE ? AND status IN ("scheduled", "completed")'
    );
    $appStmt->execute([$doctorId, $date . ' %']);
    $busy = $appStmt->fetchAll();

    $duration = (int) $service['duration_minutes'];
    foreach ($shifts as $shift) {
        $start = timeToMinutes($shift['start_time']);
        $end = timeToMinutes($shift['end_time']);
        for ($t = $start; $t + $duration <= $end; $t += 30) {
            $slotStart = $t;
            $slotEnd = $t + $duration;
            $isBusy = false;

            foreach ($busy as $b) {
                $bStart = timeToMinutes(substr($b['start_time'], 11, 5));
                $bEnd = timeToMinutes(substr($b['end_time'], 11, 5));
                if ($slotStart < $bEnd && $slotEnd > $bStart) {
                    $isBusy = true;
                    break;
                }
            }

            if (!$isBusy) {
                $s = minutesToTime($slotStart);
                $eTime = minutesToTime($slotEnd);
                $slots[$s] = ['start' => $s, 'end' => $eTime];
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientId = (int) ($_POST['patient_id'] ?? 0);
    $startTime = (string) ($_POST['start_time'] ?? '');

    if ($service === null || $doctorId === null || $patientId <= 0 || !isset($slots[$startTime])) {
        $error = 'Проверьте выбранные данные и свободное время.';
    } else {
        $slot = $slots[$startTime];
        $ins = $pdo->prepare(
            'INSERT INTO appointments (doctor_id, patient_id, service_id, start_time, end_time, status)
             VALUES (?, ?, ?, ?, ?, "scheduled")'
        );
        $ins->execute([
            $doctorId,
            $patientId,
            $service['id'],
            $date . ' ' . $slot['start'],
            $date . ' ' . $slot['end'],
        ]);
        header('Location: appointment_form.php?service_id=' . $service['id'] . '&date=' . urlencode($date) . '&doctor_id=' . $doctorId . '&saved=1');
        exit;
    }
}

$appointments = $pdo->query(
    'SELECT a.start_time, a.end_time, a.status, d.full_name AS doctor, p.full_name AS patient, s.title AS service
     FROM appointments AS a
     INNER JOIN doctors AS d ON d.id = a.doctor_id
     INNER JOIN patients AS p ON p.id = a.patient_id
     INNER JOIN services AS s ON s.id = a.service_id
     ORDER BY a.start_time DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Предварительная запись</title>
</head>
<body>
    <h1>Предварительная запись к врачу</h1>
    <p><a href="index.php">← Назад к врачам</a></p>

    <?php if (isset($_GET['saved'])): ?>
        <p><strong>Запись успешно добавлена!</strong></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p><strong><?= e($error) ?></strong></p>
    <?php endif; ?>

    <!-- Выбор услуги, даты и врача -->
    <form method="get">
        <p>
            <label>1. Услуга:<br>
                <select name="service_id" onchange="this.form.submit()">
                    <option value="">-- Выберите услугу --</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?= e($s['id']) ?>" <?= $service !== null && (int) $service['id'] === (int) $s['id'] ? 'selected' : '' ?>>
                            <?= e($s['title']) ?> (<?= e($s['duration_minutes']) ?> мин, <?= e($s['price']) ?> руб.)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>
        <p>
            <label>2. Дата:<br>
                <input type="date" name="date" value="<?= e($date) ?>" onchange="this.form.submit()">
            </label>
        </p>
        <?php if ($service !== null): ?>
            <p>
                <label>3. Врач:<br>
                    <select name="doctor_id" onchange="this.form.submit()">
                        <option value="">-- Выберите врача --</option>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= e($d['id']) ?>" <?= $doctorId === (int) $d['id'] ? 'selected' : '' ?>>
                                <?= e($d['full_name']) ?> (<?= e($d['specialization']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </p>
        <?php endif; ?>
        <noscript><button type="submit">Показать варианты</button></noscript>
    </form>

    <!-- Выбор времени и пациента -->
    <?php if ($service !== null && $doctorId !== null): ?>
        <form method="post">
            <input type="hidden" name="service_id" value="<?= e($service['id']) ?>">
            <input type="hidden" name="date" value="<?= e($date) ?>">
            <input type="hidden" name="doctor_id" value="<?= e($doctorId) ?>">

            <?php if ($slots === []): ?>
                <p>На дату <?= e($date) ?> свободного времени нет.</p>
            <?php else: ?>
                <p>
                    <label>4. Свободное время:<br>
                        <select name="start_time" required>
                            <?php foreach ($slots as $slot): ?>
                                <option value="<?= e($slot['start']) ?>"><?= e($slot['start']) ?> – <?= e($slot['end']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </p>
                <p>
                    <label>5. Пациент:<br>
                        <select name="patient_id" required>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?= e($p['id']) ?>"><?= e($p['full_name']) ?> (<?= e($p['phone']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </p>
                <button type="submit">Записаться</button>
            <?php endif; ?>
        </form>
    <?php endif; ?>

    <h2>Текущие записи</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Время</th>
                <th>Врач</th>
                <th>Пациент</th>
                <th>Услуга</th>
                <th>Статус</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($appointments as $a): ?>
                <tr>
                    <td><?= e($a['start_time']) ?> – <?= e(substr($a['end_time'], 11, 5)) ?></td>
                    <td><?= e($a['doctor']) ?></td>
                    <td><?= e($a['patient']) ?></td>
                    <td><?= e($a['service']) ?></td>
                    <td><?= e($a['status']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>