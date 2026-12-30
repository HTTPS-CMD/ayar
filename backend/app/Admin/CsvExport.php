<?php

namespace App\Admin;

use Closure;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Download as CSV" for the selected rows of any admin table. Excel opens it with Persian text intact. */
final class CsvExport
{
    /** @param array<string, Closure|string> $columns heading => attribute name or fn ($record) */
    public static function bulkAction(string $name, array $columns): BulkAction
    {
        return BulkAction::make('exportCsv')->label('خروجی اکسل (CSV)')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
            ->deselectRecordsAfterCompletion()
            ->action(fn (Collection $records) => self::download($name, $columns, $records));
    }

    public static function download(string $name, array $columns, iterable $records): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $records) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM, so Excel reads UTF-8
            fputcsv($out, array_keys($columns));
            foreach ($records as $record) {
                fputcsv($out, array_map(fn ($c) => self::cell($c instanceof Closure ? $c($record) : data_get($record, $c)), array_values($columns)));
            }
            fclose($out);
        }, "ayar-{$name}-".now()->format('Y-m-d-Hi').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function cell(mixed $v): string
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d H:i');
        }
        if (is_bool($v)) {
            return $v ? 'بله' : 'خیر';
        }
        $s = (string) $v;

        // Keep spreadsheet apps from running a cell as a formula.
        return preg_match('/^[=+\-@\t\r]/', $s) && ! is_numeric($s) ? "'".$s : $s;
    }
}
