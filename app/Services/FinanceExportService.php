<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class FinanceExportService
{
    public function __construct(
        private TransactionService $transactionService,
    ) {}

    /**
     * Build a formatted Office Open XML (.xlsx) workbook response for financial transactions.
     *
     * @param  Collection<int, Transaction>  $transactions
     * @param  array{totalIncome: float, totalExpense: float, netProfit: float}  $summary
     */
    public function exportExcel(
        Collection $transactions,
        array $summary,
        bool $includeFarmerColumns,
        string $title,
        string $filename
    ): Response {
        $rows = [];
        $rows[] = ['style' => 1, 'cells' => [$title]];
        $rows[] = ['style' => 0, 'cells' => ['Tanggal Ekspor', now()->format('Y-m-d H:i')]];
        $rows[] = ['style' => 0, 'cells' => ['Total Pemasukan (Rp)', $summary['totalIncome']]];
        $rows[] = ['style' => 0, 'cells' => ['Total Pengeluaran (Rp)', $summary['totalExpense']]];
        $rows[] = ['style' => 1, 'cells' => ['Saldo Kas Bersih (Rp)', $summary['netProfit']]];
        $rows[] = ['style' => 0, 'cells' => []];

        $headers = $includeFarmerColumns
            ? ['ID', 'Nama Petani', 'Email Petani', 'Tanggal', 'Tipe', 'Kategori', 'Nominal (Rp)', 'Keterangan']
            : ['ID', 'Tanggal', 'Tipe', 'Kategori', 'Nominal (Rp)', 'Keterangan'];

        $rows[] = ['style' => 2, 'cells' => $headers];

        foreach ($transactions as $trx) {
            $cells = $includeFarmerColumns
                ? [
                    $trx->id,
                    (string) $this->transactionService->escapeCsvFormula($trx->user?->name ?? 'N/A'),
                    (string) $this->transactionService->escapeCsvFormula($trx->user?->email ?? 'N/A'),
                    $trx->transaction_date->format('Y-m-d'),
                    $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                    (string) $this->transactionService->escapeCsvFormula($trx->category),
                    (float) $trx->amount,
                    (string) $this->transactionService->escapeCsvFormula($trx->description ?: '-'),
                ]
                : [
                    $trx->id,
                    $trx->transaction_date->format('Y-m-d'),
                    $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                    (string) $this->transactionService->escapeCsvFormula($trx->category),
                    (float) $trx->amount,
                    (string) $this->transactionService->escapeCsvFormula($trx->description ?: '-'),
                ];

            $rows[] = ['style' => 0, 'cells' => $cells];
        }

        $sheetXml = $this->buildWorksheetXml($rows);
        $binary = $this->packageXlsx($sheetXml);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Build a formatted PDF 1.4 report response for financial transactions.
     *
     * @param  Collection<int, Transaction>  $transactions
     * @param  array{totalIncome: float, totalExpense: float, netProfit: float}  $summary
     */
    public function exportPdf(
        Collection $transactions,
        array $summary,
        bool $includeFarmerColumns,
        string $title,
        string $filename
    ): Response {
        $lines = [
            ['font' => 'F2', 'size' => 14, 'text' => $title],
            ['font' => 'F1', 'size' => 9, 'text' => 'Dicetak pada: '.now()->format('d/m/Y H:i').' | Agrismart Platform Pertanian Terpadu'],
            ['font' => 'F1', 'size' => 9, 'text' => str_repeat('-', 92)],
            ['font' => 'F2', 'size' => 10, 'text' => 'Ringkasan Arus Kas:'],
            ['font' => 'F1', 'size' => 9, 'text' => '  Total Pemasukan   : Rp '.number_format($summary['totalIncome'], 0, ',', '.')],
            ['font' => 'F1', 'size' => 9, 'text' => '  Total Pengeluaran : Rp '.number_format($summary['totalExpense'], 0, ',', '.')],
            ['font' => 'F2', 'size' => 9, 'text' => '  Saldo Kas Bersih  : Rp '.number_format($summary['netProfit'], 0, ',', '.')],
            ['font' => 'F1', 'size' => 9, 'text' => str_repeat('-', 92)],
            ['font' => 'F2', 'size' => 9, 'text' => $includeFarmerColumns
                ? 'Tanggal    | Petani           | Tipe        | Kategori               | Nominal (Rp)'
                : 'Tanggal    | Tipe        | Kategori                  | Nominal (Rp)      | Keterangan'],
            ['font' => 'F1', 'size' => 9, 'text' => str_repeat('-', 92)],
        ];

        if ($transactions->isEmpty()) {
            $lines[] = ['font' => 'F1', 'size' => 9, 'text' => 'Tidak ada catatan transaksi pada periode yang dipilih.'];
        } else {
            foreach ($transactions as $trx) {
                $date = $trx->transaction_date->format('Y-m-d');
                $type = $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran';
                $amount = ($trx->type === 'income' ? '+' : '-').'Rp '.number_format((float) $trx->amount, 0, ',', '.');
                $category = mb_strimwidth((string) $trx->category, 0, 24, '..');

                if ($includeFarmerColumns) {
                    $farmer = mb_strimwidth((string) ($trx->user?->name ?? 'N/A'), 0, 16, '..');
                    $rowText = sprintf('%-10s | %-16s | %-11s | %-22s | %s', $date, $farmer, $type, $category, $amount);
                } else {
                    $desc = mb_strimwidth((string) ($trx->description ?: '-'), 0, 24, '..');
                    $rowText = sprintf('%-10s | %-11s | %-25s | %-17s | %s', $date, $type, $category, $amount, $desc);
                }

                $lines[] = ['font' => 'F1', 'size' => 8, 'text' => $rowText];
            }
        }

        $pdfBinary = $this->buildPdfDocument($lines);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Build OOXML worksheet XML from row definitions.
     *
     * @param  list<array{style: int, cells: list<int|float|string>}>  $rows
     */
    private function buildWorksheetXml(array $rows): string
    {
        $sheetRows = '';

        foreach ($rows as $rowIndex => $rowData) {
            $excelRow = $rowIndex + 1;
            $style = $rowData['style'];
            $cellsXml = '';

            foreach ($rowData['cells'] as $colIndex => $value) {
                $colLetter = $this->columnLetter($colIndex);
                $cellRef = $colLetter.$excelRow;

                if (is_int($value) || is_float($value)) {
                    $cellsXml .= '<c r="'.$cellRef.'" s="'.$style.'"><v>'.$value.'</v></c>';
                } else {
                    $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $cellsXml .= '<c r="'.$cellRef.'" s="'.$style.'" t="inlineStr"><is><t>'.$escaped.'</t></is></c>';
                }
            }

            $sheetRows .= '<row r="'.$excelRow.'">'.$cellsXml.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<cols>'
            .'<col min="1" max="1" width="12" customWidth="1"/>'
            .'<col min="2" max="4" width="20" customWidth="1"/>'
            .'<col min="5" max="6" width="24" customWidth="1"/>'
            .'<col min="7" max="8" width="28" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.$sheetRows.'</sheetData>'
            .'</worksheet>';
    }

    /**
     * Package worksheet XML into a valid .xlsx archive in memory.
     */
    private function packageXlsx(string $sheetXml): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'agrismart_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Unable to create temporary file for Excel export.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Unable to open ZipArchive for Excel export.');
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Laporan Keuangan" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="12"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF059669"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="3">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tempPath);
        @unlink($tempPath);

        if ($binary === false) {
            throw new RuntimeException('Unable to read generated Excel file.');
        }

        return $binary;
    }

    /**
     * Build a minimal, standards-compliant PDF 1.4 binary document using Courier / Helvetica Type1 fonts.
     *
     * @param  list<array{font: string, size: int, text: string}>  $lines
     */
    private function buildPdfDocument(array $lines): string
    {
        $linesPerPage = 48;
        $chunks = array_chunk($lines, $linesPerPage);
        if ($chunks === []) {
            $chunks = [[['font' => 'F1', 'size' => 10, 'text' => 'Laporan Keuangan Agrismart']]];
        }

        $objects = [];
        // 1: Catalog, 2: Pages, 3: Courier Regular, 4: Courier Bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold >>';

        $pageObjectIds = [];
        $nextId = 5;

        foreach ($chunks as $pageIndex => $pageLines) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjectIds[] = $pageId;

            $stream = "BT\n";
            $y = 800;

            foreach ($pageLines as $line) {
                $safeText = $this->escapePdfText($line['text']);
                $stream .= sprintf("/%s %d Tf\n36 %d Td\n(%s) Tj\n", $line['font'], $line['size'], $y, $safeText);
                $stream .= sprintf("1 0 0 1 0 0 Tm\n");
                $y -= ($line['size'] >= 13 ? 20 : 14);
            }

            $footer = sprintf('Halaman %d dari %d - Agrismart', $pageIndex + 1, count($chunks));
            $stream .= sprintf("/F1 8 Tf\n36 30 Td\n(%s) Tj\n", $this->escapePdfText($footer));
            $stream .= "ET\n";

            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $contentId
            );
        }

        $kidsRef = implode(' ', array_map(static fn (int $id): string => "{$id} 0 R", $pageObjectIds));
        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kidsRef, count($pageObjectIds));

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjects = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjects}\n0000000000 65535 f \n";

        foreach ($objects as $id => $_) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjects} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $num = $index;

        while ($num >= 0) {
            $letter = chr(65 + ($num % 26)).$letter;
            $num = intdiv($num, 26) - 1;
        }

        return $letter;
    }
}
