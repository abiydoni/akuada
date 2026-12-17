<?php

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * ReportExcelHelper — Generator file Excel (.xlsx) valid multi-sheet tanpa dependensi eksternal.
 * Memanfaatkan mesin ZIP pure-PHP dari ProductExcelHelper agar 100% kompatibel di Windows & Linux.
 */
class ReportExcelHelper
{
    /**
     * Buat biner .xlsx dari daftar sheet:
     * [
     *   ['name' => 'Nama Sheet', 'headers' => [...], 'rows' => [[...], ...]],
     * ]
     */
    public static function generateWorkbook(array $sheets): string
    {
        if (empty($sheets)) {
            $sheets = [['name' => 'Laporan', 'headers' => ['Info'], 'rows' => [['Tidak ada data']]]];
        }

        $sharedStrings = [];
        $sharedStringMap = [];
        $getStringIndex = static function (string $val) use (&$sharedStrings, &$sharedStringMap): int {
            if (!isset($sharedStringMap[$val])) {
                $sharedStringMap[$val] = count($sharedStrings);
                $sharedStrings[] = $val;
            }
            return $sharedStringMap[$val];
        };

        $sheetXmlMap = [];
        $sheetMeta   = [];
        $usedNames   = [];

        foreach (array_values($sheets) as $idx => $sheet) {
            $sheetNum  = $idx + 1;
            $rawName   = preg_replace('/[\\\\\/\?\*\[\]\:]/', ' ', (string)($sheet['name'] ?? ('Sheet ' . $sheetNum)));
            $cleanName = trim(mb_substr($rawName, 0, 28)) ?: ('Sheet ' . $sheetNum);
            if (isset($usedNames[strtolower($cleanName)])) {
                $cleanName = mb_substr($cleanName, 0, 24) . ' ' . $sheetNum;
            }
            $usedNames[strtolower($cleanName)] = true;

            $headers = is_array($sheet['headers'] ?? null) ? $sheet['headers'] : [];
            $rows    = is_array($sheet['rows'] ?? null) ? $sheet['rows'] : [];

            $sheetXmlMap[$sheetNum] = self::buildWorksheetXml($headers, $rows, $getStringIndex);
            $sheetMeta[] = [
                'id'   => $sheetNum,
                'rid'  => 'rId' . $sheetNum,
                'name' => $cleanName,
            ];
        }

        // [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' . "\n";
        $contentTypes .= '  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' . "\n";
        $contentTypes .= '  <Default Extension="xml" ContentType="application/xml"/>' . "\n";
        $contentTypes .= '  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . "\n";
        foreach ($sheetMeta as $sm) {
            $contentTypes .= '  <Override PartName="/xl/worksheets/sheet' . $sm['id'] . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' . "\n";
        }
        $contentTypes .= '  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . "\n";
        $contentTypes .= '  <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>' . "\n";
        $contentTypes .= '</Types>';

        // _rels/.rels
        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rootRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . "\n";
        $rootRels .= '  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' . "\n";
        $rootRels .= '</Relationships>';

        // xl/workbook.xml
        $wbXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $wbXml .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' . "\n";
        $wbXml .= '  <sheets>' . "\n";
        foreach ($sheetMeta as $sm) {
            $safeName = htmlspecialchars($sm['name'], ENT_XML1, 'UTF-8');
            $wbXml .= '    <sheet name="' . $safeName . '" sheetId="' . $sm['id'] . '" r:id="' . $sm['rid'] . '"/>' . "\n";
        }
        $wbXml .= '  </sheets>' . "\n";
        $wbXml .= '</workbook>';

        // xl/_rels/workbook.xml.rels
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $wbRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . "\n";
        foreach ($sheetMeta as $sm) {
            $wbRels .= '  <Relationship Id="' . $sm['rid'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sm['id'] . '.xml"/>' . "\n";
        }
        $stylesRid = 'rId' . (count($sheetMeta) + 1);
        $stringsRid = 'rId' . (count($sheetMeta) + 2);
        $wbRels .= '  <Relationship Id="' . $stylesRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' . "\n";
        $wbRels .= '  <Relationship Id="' . $stringsRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>' . "\n";
        $wbRels .= '</Relationships>';

        // xl/sharedStrings.xml
        $uniqueCount = count($sharedStrings);
        $sstXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sstXml .= '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $uniqueCount . '" uniqueCount="' . $uniqueCount . '">' . "\n";
        foreach ($sharedStrings as $str) {
            $safe = htmlspecialchars($str, ENT_XML1, 'UTF-8');
            $sstXml .= '  <si><t>' . $safe . '</t></si>' . "\n";
        }
        $sstXml .= '</sst>';

        // xl/styles.xml (Style 0 = normal, Style 1 = header bold purple, Style 2 = number #,##0)
        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $stylesXml .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
        $stylesXml .= '  <numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>' . "\n";
        $stylesXml .= '  <fonts count="2">' . "\n";
        $stylesXml .= '    <font><sz val="10"/><name val="Calibri"/></font>' . "\n";
        $stylesXml .= '    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' . "\n";
        $stylesXml .= '  </fonts>' . "\n";
        $stylesXml .= '  <fills count="3">' . "\n";
        $stylesXml .= '    <fill><patternFill patternType="none"/></fill>' . "\n";
        $stylesXml .= '    <fill><patternFill patternType="gray125"/></fill>' . "\n";
        $stylesXml .= '    <fill><patternFill patternType="solid"><fgColor rgb="FF5B21B6"/><bgColor indexed="64"/></patternFill></fill>' . "\n";
        $stylesXml .= '  </fills>' . "\n";
        $stylesXml .= '  <borders count="2">' . "\n";
        $stylesXml .= '    <border><left/><right/><top/><bottom/><diagonal/></border>' . "\n";
        $stylesXml .= '    <border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>' . "\n";
        $stylesXml .= '  </borders>' . "\n";
        $stylesXml .= '  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' . "\n";
        $stylesXml .= '  <cellXfs count="3">' . "\n";
        $stylesXml .= '    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"/>' . "\n";
        $stylesXml .= '    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' . "\n";
        $stylesXml .= '    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>' . "\n";
        $stylesXml .= '  </cellXfs>' . "\n";
        $stylesXml .= '</styleSheet>';

        $files = [
            '[Content_Types].xml'        => $contentTypes,
            '_rels/.rels'                => $rootRels,
            'xl/workbook.xml'            => $wbXml,
            'xl/_rels/workbook.xml.rels' => $wbRels,
            'xl/styles.xml'              => $stylesXml,
            'xl/sharedStrings.xml'       => $sstXml,
        ];
        foreach ($sheetXmlMap as $num => $xml) {
            $files['xl/worksheets/sheet' . $num . '.xml'] = $xml;
        }

        return ProductExcelHelper::packageZip($files);
    }

    /**
     * Kirim response unduhan .xlsx langsung dari Controller.
     */
    public static function download(ResponseInterface $response, string $filename, array $sheets): ResponseInterface
    {
        if (!str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }
        $binary = self::generateWorkbook($sheets);
        return $response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setBody($binary);
    }

    private static function buildWorksheetXml(array $headers, array $rows, callable $getStringIndex): string
    {
        $colCount = count($headers);
        $colWidths = array_fill(0, max(1, $colCount), 14);
        foreach ($headers as $c => $h) {
            $colWidths[$c] = max($colWidths[$c] ?? 14, min(42, mb_strlen((string)$h) + 5));
        }
        foreach ($rows as $row) {
            foreach (array_values($row) as $c => $val) {
                $len = mb_strlen((string)$val) + 3;
                $colWidths[$c] = max($colWidths[$c] ?? 14, min(46, $len));
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
        $xml .= '  <cols>' . "\n";
        foreach ($colWidths as $c => $w) {
            $colIdx = $c + 1;
            $xml .= '    <col min="' . $colIdx . '" max="' . $colIdx . '" width="' . $w . '" customWidth="1"/>' . "\n";
        }
        $xml .= '  </cols>' . "\n";
        $xml .= '  <sheetData>' . "\n";

        $rowNum = 1;
        if (!empty($headers)) {
            $xml .= '    <row r="' . $rowNum . '" ht="22" customHeight="1">' . "\n";
            foreach (array_values($headers) as $c => $h) {
                $ref = self::colLetter($c) . $rowNum;
                $si  = $getStringIndex((string)$h);
                $xml .= '      <c r="' . $ref . '" t="s" s="1"><v>' . $si . '</v></c>' . "\n";
            }
            $xml .= '    </row>' . "\n";
            $rowNum++;
        }

        foreach ($rows as $row) {
            $xml .= '    <row r="' . $rowNum . '">' . "\n";
            foreach (array_values($row) as $c => $val) {
                $ref = self::colLetter($c) . $rowNum;
                if (is_int($val) || is_float($val)) {
                    $xml .= '      <c r="' . $ref . '" s="2"><v>' . $val . '</v></c>' . "\n";
                } else {
                    $str = (string)($val ?? '');
                    if ($str === '') {
                        $xml .= '      <c r="' . $ref . '" s="0"/>' . "\n";
                    } else {
                        $si = $getStringIndex($str);
                        $xml .= '      <c r="' . $ref . '" t="s" s="0"><v>' . $si . '</v></c>' . "\n";
                    }
                }
            }
            $xml .= '    </row>' . "\n";
            $rowNum++;
        }

        $xml .= '  </sheetData>' . "\n";
        $xml .= '</worksheet>';
        return $xml;
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = (int)floor($index / 26) - 1;
        }
        return $letter;
    }
}
