<?php

namespace App\Services\Reports;

use App\Support\ExportSanitizer;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class SpreadsheetExportService
{
    public function streamCsv(string $fileName, array $headers, iterable $rows, array $footerRows = []): StreamedResponse
    {
        $responseHeaders = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($headers, $rows, $footerRows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fwrite($handle, "sep=;\r\n");

            if ($headers !== []) {
                fputcsv($handle, ExportSanitizer::csvRow($headers), ';');
            }

            foreach ($rows as $row) {
                fputcsv($handle, ExportSanitizer::csvRow($row), ';');
            }

            foreach ($footerRows as $footerRow) {
                fputcsv($handle, ExportSanitizer::csvRow($footerRow), ';');
            }

            fclose($handle);
        }, 200, $responseHeaders);
    }

    /**
     * @param  array<int, array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>, footer?: array<int, array<int, mixed>>}>  $sheets
     */
    public function downloadXlsx(string $fileName, array $sheets): BinaryFileResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk ekspor XLSX.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'gotik_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Tidak dapat membuat file sementara XLSX.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Tidak dapat membuka arsip XLSX.');
        }

        $normalizedSheets = [];
        $usedNames = [];
        foreach (array_values($sheets) as $index => $sheet) {
            $baseName = trim(preg_replace('/[:\\\\\/?*\[\]]+/', ' ', (string) ($sheet['name'] ?? 'Sheet'.($index + 1))) ?? '');
            $sheetName = mb_substr($baseName !== '' ? $baseName : 'Sheet'.($index + 1), 0, 28);
            $candidate = $sheetName;
            $suffix = 2;
            while (in_array(mb_strtolower($candidate), $usedNames, true)) {
                $candidate = mb_substr($sheetName, 0, 24).'_'.$suffix;
                $suffix++;
            }
            $usedNames[] = mb_strtolower($candidate);

            $normalizedSheets[] = [
                'name' => $candidate,
                'headers' => $sheet['headers'] ?? [],
                'rows' => $sheet['rows'] ?? [],
                'footer' => $sheet['footer'] ?? [],
            ];
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml(count($normalizedSheets)));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($normalizedSheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml(count($normalizedSheets)));
        $zip->addFromString('xl/styles.xml', $this->stylesXml());

        foreach ($normalizedSheets as $index => $sheet) {
            $sheetNumber = $index + 1;
            $zip->addFromString(
                "xl/worksheets/sheet{$sheetNumber}.xml",
                $this->worksheetXml($sheet['headers'], $sheet['rows'], $sheet['footer'])
            );
        }

        $zip->close();

        return response()->download($tempPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        ])->deleteFileAfterSend(true);
    }

    private function contentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(array $sheets): string
    {
        $sheetNodes = '';
        foreach ($sheets as $index => $sheet) {
            $sheetNumber = $index + 1;
            $sheetNodes .= '<sheet name="'.$this->escapeXml($sheet['name']).'" sheetId="'.$sheetNumber.'" r:id="rId'.$sheetNumber.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetNodes.'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $styleRelId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId'.$styleRelId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="2">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEFF2FF"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="3">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="1" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    private function worksheetXml(array $headers, array $rows, array $footerRows): string
    {
        $rowIndex = 1;
        $rowsXml = '';

        if ($headers !== []) {
            $rowsXml .= $this->rowXml($rowIndex++, $headers, 1);
        }

        foreach ($rows as $row) {
            $rowsXml .= $this->rowXml($rowIndex++, $row, 0);
        }

        foreach ($footerRows as $footerRow) {
            $rowsXml .= $this->rowXml($rowIndex++, $footerRow, 2);
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .'</worksheet>';
    }

    private function rowXml(int $rowNumber, array $cells, int $styleIndex): string
    {
        $cellsXml = '';
        $colIndex = 0;

        foreach ($cells as $rawValue) {
            $colIndex++;
            $cellRef = $this->columnLetters($colIndex).$rowNumber;
            $sanitized = ExportSanitizer::csvCell($rawValue);

            if ($sanitized === null || $sanitized === '') {
                continue;
            }

            if (is_int($sanitized) || is_float($sanitized)) {
                $styleAttr = $styleIndex > 0 ? ' s="'.$styleIndex.'"' : '';
                $cellsXml .= '<c r="'.$cellRef.'"'.$styleAttr.'><v>'.$sanitized.'</v></c>';
            } else {
                $styleAttr = $styleIndex > 0 ? ' s="'.$styleIndex.'"' : '';
                $cellsXml .= '<c r="'.$cellRef.'" t="inlineStr"'.$styleAttr.'><is><t xml:space="preserve">'.$this->escapeXml((string) $sanitized).'</t></is></c>';
            }
        }

        return '<row r="'.$rowNumber.'">'.$cellsXml.'</row>';
    }

    private function columnLetters(int $index): string
    {
        $letters = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $index = intdiv($index - 1, 26);
        }

        return $letters;
    }

    private function escapeXml(string $value): string
    {
        // Strip control characters invalid in XML 1.0
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
