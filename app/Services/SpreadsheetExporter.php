<?php

namespace App\Services;

use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SpreadsheetExporter
{
    /**
     * Every cell is written as text: a value beginning with "=" must never become a formula.
     *
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|null>>  $rows
     */
    public function download(string $filename, array $headings, iterable $rows): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'export');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow($this->row($headings));

        foreach ($rows as $row) {
            $writer->addRow($this->row($row));
        }

        $writer->close();

        return response()->download($path, $filename)->deleteFileAfterSend();
    }

    /** @param  list<string|int|null>  $values */
    private function row(array $values): Row
    {
        return new Row(array_map(fn (string|int|null $value): StringCell => new StringCell((string) $value), $values));
    }
}
