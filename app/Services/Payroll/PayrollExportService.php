<?php

namespace App\Services\Payroll;

use App\Models\PayrollBatch;
use App\Models\PayrollBatchEmployee;
use ZipArchive;

class PayrollExportService
{
    public function export(PayrollBatch $batch): string
    {
        $batch->loadMissing('employees');

        $headers = [
            'No',
            'Employee Name',
            'Email',
            'Email Validation',
            'Delivery Method',
            'File Status',
            'Payroll Slip Reference',
            'Email Status',
            'Sent At',
            'Retry Count',
            'Last Error',
        ];

        $rows = [$headers];

        $employees = $batch->employees->sortBy('employee_name')->values();

        foreach ($employees as $index => $employee) {
            $rows[] = [
                (string) ($index + 1),
                $employee->employee_name,
                (string) ($employee->employee_email ?? '-'),
                $employee->email_validation_status,
                $employee->delivery_method === PayrollBatchEmployee::METHOD_GOOGLE_DRIVE ? 'Google Drive Link' : 'PDF Attachment',
                $employee->fileStatusLabel(),
                (string) ($employee->slipReference() ?? '-'),
                $employee->emailStatusLabel(),
                $employee->sent_at?->format('Y-m-d H:i:s') ?? '-',
                (string) $employee->retry_count,
                (string) ($employee->last_error ?? '-'),
            ];
        }

        return $this->buildWorkbook($rows, 'Payroll Distribution');
    }

    public function template(): string
    {
        return $this->buildWorkbook([['NAMA', 'EMAIL']], 'Payroll Employees');
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function buildWorkbook(array $rows, string $sheetName): string
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'payroll-export-');

        if ($temporaryFile === false) {
            abort(500, 'Unable to create export file.');
        }

        $zip = new ZipArchive;

        if ($zip->open($temporaryFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Unable to build export file.');
        }

        $sharedStrings = [];
        $sharedLookup = [];
        $worksheetRows = [];
        $maxColumns = 1;

        foreach ($rows as $rowIndex => $row) {
            $cells = [];
            $maxColumns = max($maxColumns, count($row));

            foreach ($row as $columnIndex => $value) {
                if (! array_key_exists($value, $sharedLookup)) {
                    $sharedLookup[$value] = count($sharedStrings);
                    $sharedStrings[] = $value;
                }

                $column = $this->indexToColumnReference($columnIndex);
                $cells[] = '<c r="'.$column.($rowIndex + 1).'" t="s"><v>'.$sharedLookup[$value].'</v></c>';
            }

            $worksheetRows[] = '<row r="'.($rowIndex + 1).'">'.implode('', $cells).'</row>';
        }

        $lastColumn = $this->indexToColumnReference($maxColumns - 1);
        $lastRow = count($rows);
        $count = count($sharedStrings);
        $sharedStringItems = collect($sharedStrings)
            ->map(fn (string $value): string => '<si><t xml:space="preserve">'.$this->escape($value).'</t></si>')
            ->implode('');
        $sheetData = implode('', $worksheetRows);

        $zip->addFromString('[Content_Types].xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
    <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>
XML);
        $zip->addFromString('_rels/.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML);
        $zip->addFromString('xl/workbook.xml', str_replace(
            '__SHEET_NAME__',
            $this->escape($sheetName),
            <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="__SHEET_NAME__" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>
XML));
        $zip->addFromString('xl/_rels/workbook.xml.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
    <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>
XML);
        $zip->addFromString('xl/styles.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>
    <fills count="1"><fill><patternFill patternType="none"/></fill></fills>
    <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
    <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
    <cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>
    <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML);
        $zip->addFromString('xl/sharedStrings.xml', <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="{$count}" uniqueCount="{$count}">{$sharedStringItems}</sst>
XML);
        $zip->addFromString('xl/worksheets/sheet1.xml', <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <dimension ref="A1:{$lastColumn}{$lastRow}"/>
    <sheetData>{$sheetData}</sheetData>
</worksheet>
XML);
        $zip->close();

        return $temporaryFile;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function indexToColumnReference(int $index): string
    {
        $reference = '';
        $number = $index + 1;

        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $reference = chr(65 + $remainder).$reference;
            $number = intdiv($number - 1, 26);
        }

        return $reference;
    }
}
