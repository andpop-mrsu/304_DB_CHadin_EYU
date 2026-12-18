<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Возвращает длину строки в символах (безопасно для UTF-8 даже без ext-mbstring)
 */
function utf8Length(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }

    $count = preg_match_all('/./us', $text);
    return $count === false ? strlen($text) : $count;
}

/**
 * Дополняет строку пробелами для ровного выравнивания колонок в таблице
 */
function utf8Pad(string $text, int $targetLength, int $padType = STR_PAD_RIGHT): string
{
    $padding = max(0, $targetLength - utf8Length($text));

    if ($padType === STR_PAD_LEFT) {
        return str_repeat(' ', $padding) . $text;
    }

    return $text . str_repeat(' ', $padding);
}

/**
 * Печатает таблицу с использованием символов псевдографики
 *
 * @param array<int, string> $headers
 * @param array<int, array<int, string>> $rows
 * @param array<int, int> $alignments
 */
function renderPseudographicTable(array $headers, array $rows, array $alignments): void
{
    $columnCount = count($headers);
    $columnWidths = [];

    for ($i = 0; $i < $columnCount; $i++) {
        $columnWidths[$i] = utf8Length($headers[$i]);
    }

    foreach ($rows as $row) {
        for ($i = 0; $i < $columnCount; $i++) {
            $cellLength = utf8Length($row[$i]);
            if ($cellLength > $columnWidths[$i]) {
                $columnWidths[$i] = $cellLength;
            }
        }
    }

    $buildBorder = static function (string $left, string $middle, string $right) use ($columnWidths): string {
        $segments = [];
        foreach ($columnWidths as $width) {
            $segments[] = str_repeat('─', $width + 2);
        }
        return $left . implode($middle, $segments) . $right . PHP_EOL;
    };

    $buildRow = static function (array $cells, array $cellAlignments) use ($columnWidths): string {
        $formattedCells = [];
        foreach ($cells as $index => $cell) {
            $formattedCells[] = ' ' . utf8Pad($cell, $columnWidths[$index], $cellAlignments[$index]) . ' ';
        }
        return '│' . implode('│', $formattedCells) . '│' . PHP_EOL;
    };

    $headerAlignments = array_fill(0, $columnCount, STR_PAD_RIGHT);

    echo $buildBorder('┌', '┬', '┐');
    echo $buildRow($headers, $headerAlignments);
    echo $buildBorder('├', '┼', '┤');

    foreach ($rows as $row) {
        echo $buildRow($row, $alignments);
    }

    echo $buildBorder('└', '┴', '┘');
}

try {
    $pdo = createDatabaseConnection(__DIR__ . '/clinic.db');
    $doctors = getDoctors($pdo);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Ошибка работы с базой данных: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

if ($doctors === []) {
    echo 'В базе данных нет ни одного врача.' . PHP_EOL;
    exit(0);
}

$doctorsById = [];
echo 'Список врачей клиники:' . PHP_EOL;
foreach ($doctors as $doctor) {
    $doctorsById[$doctor['id']] = $doctor;
    $statusSuffix = $doctor['status'] === 'dismissed' ? ' (уволен)' : '';
    echo sprintf('  %d — %s%s%s', $doctor['id'], $doctor['full_name'], $statusSuffix, PHP_EOL);
}
echo PHP_EOL;

$headers = ['№ врача', 'ФИО врача', 'Дата работы', 'Услуга', 'Стоимость'];
$alignments = [STR_PAD_LEFT, STR_PAD_RIGHT, STR_PAD_RIGHT, STR_PAD_RIGHT, STR_PAD_LEFT];

while (true) {
    echo 'Введите номер врача для фильтрации (Enter — все врачи, exit — выход): ';
    $rawInput = fgets(STDIN);

    if ($rawInput === false) {
        echo PHP_EOL;
        break;
    }

    $trimmedInput = trim($rawInput);

    if (strtolower($trimmedInput) === 'exit') {
        echo 'Выход из программы.' . PHP_EOL;
        break;
    }

    if ($trimmedInput === '') {
        $selectedDoctorId = null;
    } else {
        $parsedId = filter_var($trimmedInput, FILTER_VALIDATE_INT);
        if ($parsedId === false || !array_key_exists($parsedId, $doctorsById)) {
            echo 'Ошибка: врача с таким номером нет в базе. Повторите ввод.' . PHP_EOL . PHP_EOL;
            continue;
        }
        $selectedDoctorId = $parsedId;
    }

    echo PHP_EOL;

    try {
        $procedures = getCompletedProcedures($pdo, $selectedDoctorId);
    } catch (Throwable $exception) {
        fwrite(STDERR, 'Ошибка выполнения запроса: ' . $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    if ($procedures === []) {
        echo 'Выполненных услуг по заданному условию не найдено.' . PHP_EOL . PHP_EOL;
        continue;
    }

    $tableRows = [];
    foreach ($procedures as $procedure) {
        $tableRows[] = [
            (string) $procedure['doctor_id'],
            (string) $procedure['doctor_name'],
            (string) $procedure['performed_at'],
            (string) $procedure['service_title'],
            number_format((float) $procedure['actual_price'], 2, '.', ' ') . ' руб.',
        ];
    }

    renderPseudographicTable($headers, $tableRows, $alignments);
    echo PHP_EOL;
}