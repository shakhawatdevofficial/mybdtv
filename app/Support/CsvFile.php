<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Reads and writes the CSV files used to export and import lists.
 */
class CsvFile
{
    public const int MAX_ROWS = 5000;

    private const int SHOWN_ERRORS = 10;

    private const array FLAGS = ['yes' => true, 'no' => false, 'true' => true, 'false' => false, '1' => true, '0' => false];

    /** Tells Excel that the file is UTF-8, which Bangla names need. */
    private const string BOM = "\u{FEFF}";

    /**
     * Write rows straight to the browser, so that a long list never has to fit in memory.
     *
     * @param  list<string>  $columns
     * @param  iterable<list<string|int>>  $rows
     */
    public static function output(array $columns, iterable $rows): void
    {
        $stream = fopen('php://output', 'w');
        fwrite($stream, self::BOM);
        fputcsv($stream, $columns, escape: '');

        foreach ($rows as $row) {
            fputcsv($stream, array_map(self::disarm(...), $row), escape: '');
        }

        fclose($stream);
    }

    /**
     * Read the filled rows of a file, keyed by their row number in the spreadsheet.
     *
     * @param  list<string>  $columns
     * @param  list<string>  $required  Columns the file must have.
     * @return array<int, array<string, string>>
     */
    public static function read(string $path, array $columns, array $required): array
    {
        $content = Str::chopStart((string) file_get_contents($path), self::BOM);

        if (! mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")) {
            self::refuse('This file could not be read. In Excel, use "Save As" and choose "CSV UTF-8".');
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $separator = self::separator(Str::before($content, "\n"));
        $header = array_map(
            fn (?string $title): string => Str::snake(Str::lower(trim((string) $title))),
            fgetcsv($stream, separator: $separator, escape: '') ?: [],
        );
        $missing = array_diff($required, $header);

        if ($missing !== []) {
            self::refuse('The first row must have these column titles: '.implode(', ', $required).'. Missing: '.implode(', ', $missing).'.');
        }

        $rows = [];

        for ($number = 2; ($cells = fgetcsv($stream, separator: $separator, escape: '')) !== false; $number++) {
            $row = array_fill_keys($columns, '');

            foreach ($header as $index => $column) {
                if (array_key_exists($column, $row)) {
                    $row[$column] = self::rearm(trim((string) ($cells[$index] ?? '')));
                }
            }

            if (implode('', $row) !== '') {
                $rows[$number] = $row;
            }
        }

        fclose($stream);

        if ($rows === []) {
            self::refuse('This file has no rows to import.');
        }

        if (count($rows) > self::MAX_ROWS) {
            self::refuse('A file can have up to '.number_format(self::MAX_ROWS).' rows. Please split it.');
        }

        return $rows;
    }

    /**
     * Turn yes and no into a boolean. Anything else stays as it is, for validation to refuse.
     */
    public static function flag(string $value): bool|string
    {
        return self::FLAGS[Str::lower($value)] ?? $value;
    }

    /**
     * An empty cell keeps the current value, or the usual one for a new record.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function filled(array $values): array
    {
        return array_filter($values, fn (mixed $value): bool => $value !== '');
    }

    /**
     * Stop the import when any row has a mistake, and tell which ones.
     *
     * @param  array<int, string>  $errors  Messages keyed by row number.
     */
    public static function refuseRows(array $errors): void
    {
        if ($errors === []) {
            return;
        }

        $lines = array_map(fn (int $number, string $error): string => "Row {$number}: {$error}", array_keys($errors), $errors);
        $hidden = count($lines) - self::SHOWN_ERRORS;

        self::refuse(implode("\n", [
            'Nothing was imported. Please correct the file and try again.',
            ...array_slice($lines, 0, self::SHOWN_ERRORS),
            ...($hidden > 0 ? ["…and {$hidden} more."] : []),
        ]));
    }

    /**
     * Excel separates columns with semicolons or tabs in some regions.
     */
    private static function separator(string $firstLine): string
    {
        return collect([',', ';', "\t"])->sortByDesc(fn (string $separator): int => substr_count($firstLine, $separator))->first();
    }

    /**
     * A spreadsheet would run a cell that starts like a formula, so a quote is put in front of it.
     */
    private static function disarm(string|int $value): string
    {
        return preg_replace('/\A(?=[=+\-@\t\r])/', "'", (string) $value);
    }

    private static function rearm(string $value): string
    {
        return preg_replace("/\A'(?=[=+\-@])/", '', $value);
    }

    public static function refuse(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
