<?php

declare(strict_types=1);

/**
 * Создает и настраивает подключение PDO к базе данных SQLite
 */
function createDatabaseConnection(string $databasePath): PDO
{
    if (!is_file($databasePath)) {
        throw new RuntimeException("Файл базы данных не найден: {$databasePath}");
    }

    $pdo = new PDO('sqlite:' . $databasePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    return $pdo;
}

/**
 * Возвращает список всех врачей (включая уволенных), отсортированный по ID
 *
 * @return array<int, array{id: int, full_name: string, status: string}>
 */
function getDoctors(PDO $pdo): array
{
    $statement = $pdo->prepare(
        'SELECT id, full_name, status
         FROM doctors
         ORDER BY id ASC'
    );
    $statement->execute();

    $doctors = [];
    foreach ($statement->fetchAll() as $row) {
        $doctors[] = [
            'id' => (int) $row['id'],
            'full_name' => (string) $row['full_name'],
            'status' => (string) $row['status'],
        ];
    }

    return $doctors;
}

/**
 * Возвращает список выполненных процедур с фильтрацией по ID врача
 * Сортировка: по ФИО врача (начинается с фамилии) и дате выполнения работы
 *
 * @return array<int, array{
 *     doctor_id: int,
 *     doctor_name: string,
 *     performed_at: string,
 *     service_title: string,
 *     actual_price: float
 * }>
 */
function getCompletedProcedures(PDO $pdo, ?int $doctorId = null): array
{
    $sql = 'SELECT
                d.id AS doctor_id,
                d.full_name AS doctor_name,
                cp.performed_at AS performed_at,
                s.title AS service_title,
                cp.actual_price AS actual_price
            FROM completed_procedures AS cp
            INNER JOIN doctors AS d ON d.id = cp.doctor_id
            INNER JOIN services AS s ON s.id = cp.service_id';

    if ($doctorId !== null) {
        $sql .= ' WHERE d.id = :doctor_id';
    }

    $sql .= ' ORDER BY d.full_name ASC, cp.performed_at ASC';

    $statement = $pdo->prepare($sql);

    if ($doctorId !== null) {
        $statement->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
    }

    $statement->execute();

    return $statement->fetchAll();
}