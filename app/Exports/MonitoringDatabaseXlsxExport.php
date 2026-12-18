<?php

declare(strict_types=1);

namespace App\Exports;

use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

/**
 * Generator file Excel (.xlsx) native tanpa dependency eksternal
 * untuk laporan Production Tables Inventory.
 */
class MonitoringDatabaseXlsxExport
{
    public static function generate(Collection $rows, array $meta = [], ?Collection $databaseStats = null): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'mon_db_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk export Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Gagal membuka arsip XLSX.');
        }

        $stats = $databaseStats ?? collect();

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::relsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::summaryWorksheetXml($stats, $meta));
        $zip->addFromString('xl/worksheets/sheet2.xml', self::worksheetXml($rows, $meta));

        $zip->close();

        return $tmpFile;
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - $mod - 1, 26);
        }

        return $letter;
    }

    private static function strCell(string $ref, string $value, int $style): string
    {
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . self::esc($value) . '</t></is></c>';
    }

    private static function numCell(string $ref, float|int $value, int $style): string
    {
        return '<c r="' . $ref . '" t="n" s="' . $style . '"><v>' . $value . '</v></c>';
    }

    private static function formulaCell(string $ref, string $formula, int $style): string
    {
        return '<c r="' . $ref . '" s="' . $style . '"><f>' . self::esc($formula) . '</f></c>';
    }

    private static function summaryWorksheetXml(Collection $stats, array $meta): string
    {
        $generatedAt = (string) ($meta['generated_at'] ?? now()->format('d M Y H:i:s'));
        $dbFilter = (string) ($meta['database_name'] ?? 'all');
        $typeFilter = (string) ($meta['database_type_label'] ?? 'Semua Jenis');
        $search = (string) ($meta['search'] ?? '');
        $totalDbCount = $stats->count();

        $totalSchemas = (int) $stats->sum('schema_count');
        $totalTables = (int) $stats->sum('table_count');
        $totalRows = (int) $stats->sum('total_rows');
        $totalData = round((float) $stats->sum('data_space_mb'), 2);
        $totalIdx = round((float) $stats->sum('index_space_mb'), 2);
        $totalUsed = round((float) $stats->sum('used_space_mb'), 2);
        $totalUnused = round((float) $stats->sum('unused_space_mb'), 2);
        $totalSpace = round((float) $stats->sum('total_space_mb'), 2);

        $filterSummary = "Generated: {$generatedAt}   |   Database: " . ($dbFilter === 'all' ? 'Semua Database' : $dbFilter)
            . "   |   Jenis: {$typeFilter}"
            . ($search !== '' ? "   |   Pencarian: \"{$search}\"" : '')
            . '   |   Total Database: ' . number_format($totalDbCount);

        $colWidths = [6, 30, 20, 12, 12, 16, 14, 14, 14, 14, 16, 14];
        $sheetRows = [];

        $r1 = '';
        for ($c = 1; $c <= 12; $c++) {
            $r1 .= $c === 1
                ? self::strCell('A1', 'DATABASE CAPACITY SUMMARY REPORT (GROUPED BY DATABASE)', 1)
                : self::strCell(self::colLetter($c) . '1', '', 1);
        }
        $sheetRows[] = '<row r="1" ht="30" customHeight="1">' . $r1 . '</row>';

        $r2 = '';
        for ($c = 1; $c <= 12; $c++) {
            $r2 .= $c === 1
                ? self::strCell('A2', $filterSummary, 2)
                : self::strCell(self::colLetter($c) . '2', '', 2);
        }
        $sheetRows[] = '<row r="2" ht="20" customHeight="1">' . $r2 . '</row>';
        $sheetRows[] = '<row r="3" ht="10" customHeight="1"/>';

        $r4 = self::strCell('A4', 'RINGKASAN', 3)
            . self::strCell('B4', 'Total DB: ' . number_format($totalDbCount), 3)
            . self::strCell('C4', 'Total Space: ' . number_format($totalSpace / 1024, 2) . ' GB', 3)
            . self::numCell('D4', $totalSchemas, 4)
            . self::numCell('E4', $totalTables, 4)
            . self::numCell('F4', $totalRows, 4)
            . self::numCell('G4', $totalData, 5)
            . self::numCell('H4', $totalIdx, 5)
            . self::numCell('I4', $totalUsed, 5)
            . self::numCell('J4', $totalUnused, 5)
            . self::numCell('K4', $totalSpace, 5)
            . self::strCell('L4', ($totalSpace > 0 ? round(($totalUsed / $totalSpace) * 100, 1) : 0) . '%', 3);
        $sheetRows[] = '<row r="4" ht="22" customHeight="1">' . $r4 . '</row>';
        $sheetRows[] = '<row r="5" ht="10" customHeight="1"/>';

        $headers = [
            'No',
            'Database',
            'Jenis Database',
            'Schema',
            'Tabel',
            'Total Rows',
            'Data (MB)',
            'Index (MB)',
            'Used (MB)',
            'Unused (MB)',
            'Total Space (MB)',
            'Utilisasi (%)',
        ];
        $r6 = '';
        foreach ($headers as $idx => $h) {
            $colNum = $idx + 1;
            $style = $colNum >= 4 ? 7 : 6;
            $r6 .= self::strCell(self::colLetter($colNum) . '6', $h, $style);
        }
        $sheetRows[] = '<row r="6" ht="24" customHeight="1">' . $r6 . '</row>';

        $rowNum = 7;
        $seq = 1;
        foreach ($stats as $stat) {
            $isAlt = ($seq % 2) === 0;
            $sTxt = $isAlt ? 10 : 8;
            $sCenter = $isAlt ? 11 : 9;
            $sInt = $isAlt ? 13 : 12;
            $sDec = $isAlt ? 15 : 14;
            $sBoldDec = $isAlt ? 17 : 16;

            $dbLabel = (string) ($stat['label'] ?? '-');
            $dbType = (string) ($stat['database_type'] ?? 'SQL Server');
            $colWidths[1] = max($colWidths[1], min(44, strlen($dbLabel) + 4));
            $colWidths[2] = max($colWidths[2], min(28, strlen($dbType) + 4));

            $pct = (float) ($stat['used_pct'] ?? 0);
            $pctStyle = $pct >= 90 ? 20 : ($pct >= 75 ? 19 : 18);

            $rowXml = self::numCell("A{$rowNum}", $seq, $sCenter)
                . self::strCell("B{$rowNum}", $dbLabel, $sTxt)
                . self::strCell("C{$rowNum}", $dbType, $sCenter)
                . self::numCell("D{$rowNum}", (int) ($stat['schema_count'] ?? 0), $sInt)
                . self::numCell("E{$rowNum}", (int) ($stat['table_count'] ?? 0), $sInt)
                . self::numCell("F{$rowNum}", (int) ($stat['total_rows'] ?? 0), $sInt)
                . self::numCell("G{$rowNum}", (float) ($stat['data_space_mb'] ?? 0), $sDec)
                . self::numCell("H{$rowNum}", (float) ($stat['index_space_mb'] ?? 0), $sDec)
                . self::numCell("I{$rowNum}", (float) ($stat['used_space_mb'] ?? 0), $sDec)
                . self::numCell("J{$rowNum}", (float) ($stat['unused_space_mb'] ?? 0), $sDec)
                . self::numCell("K{$rowNum}", (float) ($stat['total_space_mb'] ?? 0), $sBoldDec)
                . self::numCell("L{$rowNum}", $pct, $pctStyle);

            $sheetRows[] = '<row r="' . $rowNum . '" ht="20" customHeight="1">' . $rowXml . '</row>';
            $rowNum++;
            $seq++;
        }

        $lastDataRow = max(7, $rowNum - 1);
        if ($totalDbCount > 0) {
            $totRow = $rowNum;
            $rTot = self::strCell("A{$totRow}", '', 21)
                . self::strCell("B{$totRow}", 'GRAND TOTAL', 21)
                . self::strCell("C{$totRow}", number_format($totalDbCount) . ' DB', 21)
                . self::formulaCell("D{$totRow}", "SUM(D7:D{$lastDataRow})", 22)
                . self::formulaCell("E{$totRow}", "SUM(E7:E{$lastDataRow})", 22)
                . self::formulaCell("F{$totRow}", "SUM(F7:F{$lastDataRow})", 22)
                . self::formulaCell("G{$totRow}", "SUM(G7:G{$lastDataRow})", 23)
                . self::formulaCell("H{$totRow}", "SUM(H7:H{$lastDataRow})", 23)
                . self::formulaCell("I{$totRow}", "SUM(I7:I{$lastDataRow})", 23)
                . self::formulaCell("J{$totRow}", "SUM(J7:J{$lastDataRow})", 23)
                . self::formulaCell("K{$totRow}", "SUM(K7:K{$lastDataRow})", 23)
                . self::strCell("L{$totRow}", 'MB', 21);
            $sheetRows[] = '<row r="' . $totRow . '" ht="22" customHeight="1">' . $rTot . '</row>';
        }

        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $w) {
            $c = $idx + 1;
            $colsXml .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $autoFilterEnd = $totalDbCount > 0 ? $lastDataRow : 6;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="6" topLeftCell="A7" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '<autoFilter ref="A6:L' . $autoFilterEnd . '"/>'
            . '<mergeCells count="2">'
            . '<mergeCell ref="A1:L1"/>'
            . '<mergeCell ref="A2:L2"/>'
            . '</mergeCells>'
            . '<pageSetup orientation="landscape" paperSize="9"/>'
            . '</worksheet>';
    }

    private static function worksheetXml(Collection $rows, array $meta): string
    {
        $generatedAt = (string) ($meta['generated_at'] ?? now()->format('d M Y H:i:s'));
        $dbFilter = (string) ($meta['database_name'] ?? 'all');
        $typeFilter = (string) ($meta['database_type_label'] ?? 'Semua Jenis');
        $search = (string) ($meta['search'] ?? '');
        $totalCount = $rows->count();

        $totalRowsSum = (int) $rows->sum('row_count');
        $totalDataSum = 0.0;
        $totalIdxSum = 0.0;
        $totalUsedSum = 0.0;
        $totalUnusedSum = 0.0;
        $totalSpaceSum = 0.0;

        foreach ($rows as $r) {
            $d = (float) $r->data_size_mb;
            $i = (float) $r->index_size_mb;
            $u = (float) ($r->used_space_mb > 0 ? $r->used_space_mb : ($d + $i));
            $un = (float) ($r->unused_space_mb ?? 0);
            $t = (float) ($r->total_space_mb > 0 ? $r->total_space_mb : ($d + $i));
            $totalDataSum += $d;
            $totalIdxSum += $i;
            $totalUsedSum += $u;
            $totalUnusedSum += $un;
            $totalSpaceSum += $t;
        }

        $filterSummary = "Generated: {$generatedAt}   |   Database: " . ($dbFilter === 'all' ? 'Semua Database' : $dbFilter)
            . "   |   Jenis: {$typeFilter}"
            . ($search !== '' ? "   |   Pencarian: \"{$search}\"" : '')
            . '   |   Total Tabel: ' . number_format($totalCount);

        $colWidths = [6, 26, 18, 14, 38, 15, 14, 14, 14, 14, 16, 12];
        $sheetRows = [];

        // Row 1: Title Banner
        $r1 = '';
        for ($c = 1; $c <= 12; $c++) {
            $r1 .= $c === 1
                ? self::strCell('A1', 'PRODUCTION TABLES CAPACITY & INVENTORY REPORT', 1)
                : self::strCell(self::colLetter($c) . '1', '', 1);
        }
        $sheetRows[] = '<row r="1" ht="30" customHeight="1">' . $r1 . '</row>';

        // Row 2: Subtitle / Filter Meta
        $r2 = '';
        for ($c = 1; $c <= 12; $c++) {
            $r2 .= $c === 1
                ? self::strCell('A2', $filterSummary, 2)
                : self::strCell(self::colLetter($c) . '2', '', 2);
        }
        $sheetRows[] = '<row r="2" ht="20" customHeight="1">' . $r2 . '</row>';

        // Row 3: Spacer
        $sheetRows[] = '<row r="3" ht="10" customHeight="1"/>';

        // Row 4: KPI Summary Strip
        $r4 = self::strCell('A4', 'RINGKASAN', 3)
            . self::strCell('B4', 'Total Tabel: ' . number_format($totalCount), 3)
            . self::strCell('C4', 'Total Space: ' . number_format($totalSpaceSum / 1024, 2) . ' GB', 3)
            . self::strCell('D4', '', 3)
            . self::strCell('E4', 'Total Akumulasi', 3)
            . self::numCell('F4', $totalRowsSum, 4)
            . self::numCell('G4', round($totalDataSum, 2), 5)
            . self::numCell('H4', round($totalIdxSum, 2), 5)
            . self::numCell('I4', round($totalUsedSum, 2), 5)
            . self::numCell('J4', round($totalUnusedSum, 2), 5)
            . self::numCell('K4', round($totalSpaceSum, 2), 5)
            . self::strCell('L4', 'MB', 3);
        $sheetRows[] = '<row r="4" ht="22" customHeight="1">' . $r4 . '</row>';

        // Row 5: Spacer
        $sheetRows[] = '<row r="5" ht="10" customHeight="1"/>';

        // Row 6: Table Header
        $headers = [
            'No',
            'Database',
            'Jenis Database',
            'Schema',
            'Table Name',
            'Total Rows',
            'Data (MB)',
            'Index (MB)',
            'Used (MB)',
            'Unused (MB)',
            'Total Space (MB)',
            'Status',
        ];
        $r6 = '';
        foreach ($headers as $idx => $h) {
            $colNum = $idx + 1;
            $style = $colNum >= 6 && $colNum <= 11 ? 7 : 6;
            $r6 .= self::strCell(self::colLetter($colNum) . '6', $h, $style);
        }
        $sheetRows[] = '<row r="6" ht="24" customHeight="1">' . $r6 . '</row>';

        // Data Rows starting at Row 7
        $rowNum = 7;
        $seq = 1;
        foreach ($rows as $db) {
            $isAlt = ($seq % 2) === 0;
            $sTxt = $isAlt ? 10 : 8;
            $sCenter = $isAlt ? 11 : 9;
            $sInt = $isAlt ? 13 : 12;
            $sDec = $isAlt ? 15 : 14;
            $sBoldDec = $isAlt ? 17 : 16;

            $dbName = (string) ($db->database_name ?: ($db->domain->fqdn ?? '-'));
            $dbTypeName = (string) ($db->source->databaseType->name ?? $db->engine ?? 'SQL Server');
            $schemaName = (string) ($db->schema_name ?? 'dbo');
            $tableName = (string) ($db->table_name ?? '');
            $rowCount = (int) $db->row_count;
            $dataMb = round((float) $db->data_size_mb, 2);
            $idxMb = round((float) $db->index_size_mb, 2);
            $usedMb = round((float) ($db->used_space_mb > 0 ? $db->used_space_mb : ($dataMb + $idxMb)), 2);
            $unusedMb = round((float) ($db->unused_space_mb ?? 0), 2);
            $totalMb = round((float) ($db->total_space_mb > 0 ? $db->total_space_mb : ($dataMb + $idxMb)), 2);
            $status = strtolower((string) ($db->status ?? 'healthy'));

            $statusStyle = match ($status) {
                'critical' => 20,
                'warning' => 19,
                default => 18,
            };

            $colWidths[1] = max($colWidths[1], min(42, strlen($dbName) + 4));
            $colWidths[2] = max($colWidths[2], min(28, strlen($dbTypeName) + 4));
            $colWidths[3] = max($colWidths[3], min(24, strlen($schemaName) + 4));
            $colWidths[4] = max($colWidths[4], min(52, strlen($tableName) + 4));

            $rowXml = self::numCell("A{$rowNum}", $seq, $sCenter)
                . self::strCell("B{$rowNum}", $dbName, $sTxt)
                . self::strCell("C{$rowNum}", $dbTypeName, $sCenter)
                . self::strCell("D{$rowNum}", $schemaName, $sTxt)
                . self::strCell("E{$rowNum}", $tableName, $sTxt)
                . self::numCell("F{$rowNum}", $rowCount, $sInt)
                . self::numCell("G{$rowNum}", $dataMb, $sDec)
                . self::numCell("H{$rowNum}", $idxMb, $sDec)
                . self::numCell("I{$rowNum}", $usedMb, $sDec)
                . self::numCell("J{$rowNum}", $unusedMb, $sDec)
                . self::numCell("K{$rowNum}", $totalMb, $sBoldDec)
                . self::strCell("L{$rowNum}", strtoupper($status), $statusStyle);

            $sheetRows[] = '<row r="' . $rowNum . '" ht="19" customHeight="1">' . $rowXml . '</row>';
            $rowNum++;
            $seq++;
        }

        // Grand Total Footer Row
        $lastDataRow = max(7, $rowNum - 1);
        if ($totalCount > 0) {
            $totRow = $rowNum;
            $rTot = self::strCell("A{$totRow}", '', 21)
                . self::strCell("B{$totRow}", 'GRAND TOTAL', 21)
                . self::strCell("C{$totRow}", '', 21)
                . self::strCell("D{$totRow}", '', 21)
                . self::strCell("E{$totRow}", number_format($totalCount) . ' Tabel', 21)
                . self::formulaCell("F{$totRow}", "SUM(F7:F{$lastDataRow})", 22)
                . self::formulaCell("G{$totRow}", "SUM(G7:G{$lastDataRow})", 23)
                . self::formulaCell("H{$totRow}", "SUM(H7:H{$lastDataRow})", 23)
                . self::formulaCell("I{$totRow}", "SUM(I7:I{$lastDataRow})", 23)
                . self::formulaCell("J{$totRow}", "SUM(J7:J{$lastDataRow})", 23)
                . self::formulaCell("K{$totRow}", "SUM(K7:K{$lastDataRow})", 23)
                . self::strCell("L{$totRow}", 'MB', 21);
            $sheetRows[] = '<row r="' . $totRow . '" ht="22" customHeight="1">' . $rTot . '</row>';
        }

        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $w) {
            $c = $idx + 1;
            $colsXml .= '<col min="' . $c . '" max="' . $c . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $autoFilterEnd = $totalCount > 0 ? $lastDataRow : 6;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="6" topLeftCell="A7" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '<autoFilter ref="A6:L' . $autoFilterEnd . '"/>'
            . '<mergeCells count="2">'
            . '<mergeCell ref="A1:L1"/>'
            . '<mergeCell ref="A2:L2"/>'
            . '</mergeCells>'
            . '<pageSetup orientation="landscape" paperSize="9"/>'
            . '</worksheet>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.00"/>'
            . '</numFmts>'
            . '<fonts count="9">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>' // 0: normal
            . '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 1: title white
            . '<font><i/><sz val="9"/><color rgb="FF475569"/><name val="Calibri"/></font>' // 2: subtitle
            . '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>' // 3: bold dark
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 4: header white bold
            . '<font><b/><sz val="9"/><color rgb="FF166534"/><name val="Calibri"/></font>' // 5: healthy green
            . '<font><b/><sz val="9"/><color rgb="FF92400E"/><name val="Calibri"/></font>' // 6: warning amber
            . '<font><b/><sz val="9"/><color rgb="FF991B1B"/><name val="Calibri"/></font>' // 7: critical red
            . '<font><b/><sz val="10"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>' // 8: kpi bold navy
            . '</fonts>'
            . '<fills count="10">'
            . '<fill><patternFill patternType="none"/></fill>' // 0
            . '<fill><patternFill patternType="gray125"/></fill>' // 1
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>' // 2: navy title
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>' // 3: light slate
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE0E7FF"/></patternFill></fill>' // 4: kpi indigo tint
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>' // 5: dark header
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>' // 6: zebra alt
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>' // 7: healthy green
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>' // 8: warning amber
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>' // 9: critical red
            . '</fills>'
            . '<borders count="3">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>' // 0: none
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom></border>' // 1: thin grid
            . '<border><left style="thin"><color rgb="FF94A3B8"/></left><right style="thin"><color rgb="FF94A3B8"/></right><top style="medium"><color rgb="FF1E3A8A"/></top><bottom style="double"><color rgb="FF1E3A8A"/></bottom></border>' // 2: total border
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="24">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>' // 0: default
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 1: title
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 2: subtitle
            . '<xf numFmtId="0" fontId="8" fillId="4" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 3: kpi text
            . '<xf numFmtId="164" fontId="8" fillId="4" borderId="1" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 4: kpi int
            . '<xf numFmtId="165" fontId="8" fillId="4" borderId="1" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 5: kpi dec
            . '<xf numFmtId="0" fontId="4" fillId="5" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 6: hdr left
            . '<xf numFmtId="0" fontId="4" fillId="5" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 7: hdr right
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 8: text
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 9: center
            . '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 10: alt text
            . '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 11: alt center
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 12: int
            . '<xf numFmtId="164" fontId="0" fillId="6" borderId="1" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 13: alt int
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 14: dec
            . '<xf numFmtId="165" fontId="0" fillId="6" borderId="1" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 15: alt dec
            . '<xf numFmtId="165" fontId="3" fillId="0" borderId="1" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 16: bold dec
            . '<xf numFmtId="165" fontId="3" fillId="6" borderId="1" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 17: alt bold dec
            . '<xf numFmtId="0" fontId="5" fillId="7" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 18: healthy
            . '<xf numFmtId="0" fontId="6" fillId="8" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 19: warning
            . '<xf numFmtId="0" fontId="7" fillId="9" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 20: critical
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="2" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 21: total text
            . '<xf numFmtId="164" fontId="3" fillId="3" borderId="2" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 22: total int
            . '<xf numFmtId="165" fontId="3" fillId="3" borderId="2" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 23: total dec
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Database Summary" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Detail Tables" sheetId="2" r:id="rId2"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }
}
