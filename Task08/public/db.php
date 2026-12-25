<?php

declare(strict_types=1);

function getPdo(): PDO
{
    $dbPath = __DIR__ . '/../data/clinic.db';
    if (!is_file($dbPath)) {
        throw new RuntimeException("База данных не найдена: {$dbPath}");
    }

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    return $pdo;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function getDayNames(): array
{
    return [
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
        6 => 'Суббота',
        7 => 'Воскресенье',
    ];
}

function timeToMinutes(string $time): int
{
    [$h, $m] = explode(':', $time);
    return ((int) $h) * 60 + (int) $m;
}

function minutesToTime(int $minutes): string
{
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
}