<?php

namespace App\Services;

/**
 * Lightweight, zero-dependency OpenXML (.xlsx) Workbook Generator.
 * 
 * Generates genuine Microsoft Excel OpenXML (.xlsx) files using pure PHP
 * and the built-in zlib extension (gzdeflate).
 */
class SimpleXlsxWriter
{
    private string $sheetName = 'Laporan';
    private array $columns = [];
    private array $rows = [];
    private array $files = [];
    private array $mergeCells = [];

    public function __construct(string $sheetName = 'Laporan')
    {
        $this->sheetName = $sheetName;
    }

    public static function create(string $sheetName = 'Laporan'): self
    {
        return new self($sheetName);
    }

    /**
     * Merge a cell range, e.g. 'A1:C1'
     */
    public function mergeCells(string $range): self
    {
        $this->mergeCells[] = $range;
        return $this;
    }

    /**
     * Get Excel column letter for 1-based index (1 -> A, 27 -> AA)
     */
    public static function colLetter(int $colIndex): string
    {
        $letter = '';
        while ($colIndex > 0) {
            $mod = ($colIndex - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $colIndex = intval(($colIndex - $mod) / 26);
        }
        return $letter;
    }

    /**
     * Set column widths: [1 => 10, 2 => 25, ...]
     */
    public function setColumns(array $widths): self
    {
        $this->columns = $widths;
        return $this;
    }

    /**
     * Add a row of cells.
     * Each cell can be:
     * - A scalar value (string, int, float) -> rendered with default style
     * - An array: ['value' => ..., 'type' => 'string'|'number'|'currency', 'style' => 'header'|'title'|'left'|'center'|'right'|'currency'|'badge_green'|'badge_yellow'|'badge_red'|'total_label'|'total_currency'|'total_number']
     */
    public function addRow(array $cells, ?float $height = null): self
    {
        $this->rows[] = [
            'cells' => $cells,
            'height' => $height,
        ];
        return $this;
    }

    /**
     * Build and return the raw binary .xlsx content.
     */
    public function output(): string
    {
        $this->files = [];

        // 1. [Content_Types].xml
        $this->files['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' . "\n"
            . '  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' . "\n"
            . '  <Default Extension="xml" ContentType="application/xml"/>' . "\n"
            . '  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . "\n"
            . '  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' . "\n"
            . '  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . "\n"
            . '</Types>';

        // 2. _rels/.rels
        $this->files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . "\n"
            . '  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' . "\n"
            . '</Relationships>';

        // 3. xl/_rels/workbook.xml.rels
        $this->files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . "\n"
            . '  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' . "\n"
            . '  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' . "\n"
            . '</Relationships>';

        // 4. xl/workbook.xml
        $safeSheetName = htmlspecialchars($this->sheetName, ENT_XML1, 'UTF-8');
        $this->files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' . "\n"
            . '  <sheets>' . "\n"
            . '    <sheet name="' . $safeSheetName . '" sheetId="1" r:id="rId1"/>' . "\n"
            . '  </sheets>' . "\n"
            . '</workbook>';

        // 5. xl/styles.xml
        $this->files['xl/styles.xml'] = $this->buildStylesXml();

        // 6. xl/worksheets/sheet1.xml
        $this->files['xl/worksheets/sheet1.xml'] = $this->buildWorksheetXml();

        return $this->packZip();
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n"
            . '  <numFmts count="2">' . "\n"
            . '    <numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>' . "\n"
            . '    <numFmt numFmtId="165" formatCode="#,##0"/>' . "\n"
            . '  </numFmts>' . "\n"
            . '  <fonts count="8">' . "\n"
            . '    <font><sz val="10"/><name val="Calibri"/></font>' . "\n" // 0: Normal
            . '    <font><b/><sz val="13"/><color rgb="FF004D40"/><name val="Calibri"/></font>' . "\n" // 1: Title
            . '    <font><b/><sz val="10"/><color rgb="FF333333"/><name val="Calibri"/></font>' . "\n" // 2: Subtitle
            . '    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' . "\n" // 3: ColHeader
            . '    <font><b/><sz val="10"/><color rgb="FF047857"/><name val="Calibri"/></font>' . "\n" // 4: Green
            . '    <font><b/><sz val="10"/><color rgb="FFB45309"/><name val="Calibri"/></font>' . "\n" // 5: Yellow/Amber
            . '    <font><b/><sz val="10"/><color rgb="FFBE123C"/><name val="Calibri"/></font>' . "\n" // 6: Red
            . '    <font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>' . "\n" // 7: Bold Slate
            . '  </fonts>' . "\n"
            . '  <fills count="4">' . "\n"
            . '    <fill><patternFill patternType="none"/></fill>' . "\n" // 0
            . '    <fill><patternFill patternType="gray125"/></fill>' . "\n" // 1
            . '    <fill><patternFill patternType="solid"><fgColor rgb="FF008A82"/></patternFill></fill>' . "\n" // 2: Teal #008A82
            . '    <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>' . "\n" // 3: Total Row Gray
            . '  </fills>' . "\n"
            . '  <borders count="2">' . "\n"
            . '    <border><left/><right/><top/><bottom/><diagonal/></border>' . "\n" // 0: None
            . '    <border>' . "\n" // 1: Thin border
            . '      <left style="thin"><color rgb="FFCBD5E1"/></left>' . "\n"
            . '      <right style="thin"><color rgb="FFCBD5E1"/></right>' . "\n"
            . '      <top style="thin"><color rgb="FFCBD5E1"/></top>' . "\n"
            . '      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>' . "\n"
            . '    </border>' . "\n"
            . '  </borders>' . "\n"
            . '  <cellStyleXfs count="1">' . "\n"
            . '    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>' . "\n"
            . '  </cellStyleXfs>' . "\n"
            . '  <cellXfs count="14">' . "\n"
            . '    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' . "\n" // 0: Default
            . '    <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="center"/></xf>' . "\n" // 1: Title
            . '    <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="center"/></xf>' . "\n" // 2: Subtitle
            . '    <xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' . "\n" // 3: Header
            . '    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment horizontal="left" vertical="center"/></xf>' . "\n" // 4: Left
            . '    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>' . "\n" // 5: Center
            . '    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>' . "\n" // 6: Right
            . '    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>' . "\n" // 7: Currency
            . '    <xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>' . "\n" // 8: Badge Green
            . '    <xf numFmtId="0" fontId="5" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>' . "\n" // 9: Badge Yellow
            . '    <xf numFmtId="0" fontId="6" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>' . "\n" // 10: Badge Red
            . '    <xf numFmtId="0" fontId="7" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>' . "\n" // 11: Total Label / Center
            . '    <xf numFmtId="164" fontId="7" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>' . "\n" // 12: Total Currency
            . '    <xf numFmtId="165" fontId="7" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>' . "\n" // 13: Total Number
            . '  </cellXfs>' . "\n"
            . '</styleSheet>';
    }

    private function getStyleIndex(string $style): int
    {
        return match ($style) {
            'title' => 1,
            'subtitle' => 2,
            'header' => 3,
            'left' => 4,
            'center' => 5,
            'right' => 6,
            'currency' => 7,
            'badge_green' => 8,
            'badge_yellow' => 9,
            'badge_red' => 10,
            'total_label' => 11,
            'total_currency' => 12,
            'total_number' => 13,
            default => 0,
        };
    }

    private function buildWorksheetXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";

        // Columns definition
        if (!empty($this->columns)) {
            $xml .= '  <cols>' . "\n";
            $colIdx = 1;
            foreach ($this->columns as $width) {
                $xml .= '    <col min="' . $colIdx . '" max="' . $colIdx . '" width="' . (float) $width . '" customWidth="1"/>' . "\n";
                $colIdx++;
            }
            $xml .= '  </cols>' . "\n";
        }

        $xml .= '  <sheetData>' . "\n";

        $rowNum = 1;
        foreach ($this->rows as $r) {
            $heightAttr = !empty($r['height']) ? ' ht="' . (float) $r['height'] . '" customHeight="1"' : '';
            $xml .= '    <row r="' . $rowNum . '"' . $heightAttr . '>' . "\n";

            $colIdx = 1;
            foreach ($r['cells'] as $cell) {
                $colLetter = $this->getColumnLetter($colIdx);
                $cellRef = $colLetter . $rowNum;

                $val = is_array($cell) ? ($cell['value'] ?? '') : $cell;
                $style = is_array($cell) ? ($cell['style'] ?? '') : '';
                $type = is_array($cell) ? ($cell['type'] ?? '') : '';
                $styleIdx = $this->getStyleIndex($style);

                if ($val === null || $val === '') {
                    $xml .= '      <c r="' . $cellRef . '" s="' . $styleIdx . '"/>' . "\n";
                } elseif ($type === 'currency' || $type === 'number' || (is_numeric($val) && $type !== 'string')) {
                    $xml .= '      <c r="' . $cellRef . '" s="' . $styleIdx . '"><v>' . $val . '</v></c>' . "\n";
                } else {
                    $safeVal = htmlspecialchars((string) $val, ENT_XML1, 'UTF-8');
                    $xml .= '      <c r="' . $cellRef . '" t="inlineStr" s="' . $styleIdx . '"><is><t>' . $safeVal . '</t></is></c>' . "\n";
                }

                $colIdx++;
            }

            $xml .= '    </row>' . "\n";
            $rowNum++;
        }

        $xml .= '  </sheetData>' . "\n";

        if (!empty($this->mergeCells)) {
            $xml .= '  <mergeCells count="' . count($this->mergeCells) . '">' . "\n";
            foreach ($this->mergeCells as $range) {
                $xml .= '    <mergeCell ref="' . $range . '"/>' . "\n";
            }
            $xml .= '  </mergeCells>' . "\n";
        }

        $xml .= '</worksheet>';

        return $xml;
    }

    private function getColumnLetter(int $colIndex): string
    {
        $letter = '';
        while ($colIndex > 0) {
            $mod = ($colIndex - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $colIndex = intval(($colIndex - $mod) / 26);
        }
        return $letter;
    }

    /**
     * Pure PHP ZIP packer using gzdeflate (zlib).
     */
    private function packZip(): string
    {
        $zipData = '';
        $centralDir = '';
        $offset = 0;

        $time = time();
        $dtime = dechex((int) date('Y', $time) - 1980 << 25 | (int) date('m', $time) << 21 | (int) date('d', $time) << 16 |
                        (int) date('H', $time) << 11 | (int) date('i', $time) << 5 | (int) date('s', $time) >> 1);
        $hexdtime = pack('V', hexdec($dtime));

        foreach ($this->files as $name => $data) {
            $uncompressedSize = strlen($data);
            $crc = crc32($data);
            $compressedData = gzdeflate($data);
            $compressedSize = strlen($compressedData);

            // Local file header
            $header = "\x50\x4b\x03\x04";
            $header .= "\x14\x00"; // version needed: 2.0
            $header .= "\x00\x00"; // flags
            $header .= "\x08\x00"; // compression method: 8 (deflate)
            $header .= $hexdtime;
            $header .= pack('V', $crc);
            $header .= pack('V', $compressedSize);
            $header .= pack('V', $uncompressedSize);
            $header .= pack('v', strlen($name));
            $header .= pack('v', 0); // extra field length
            $header .= $name;

            $localHeaderOffset = $offset;
            $zipData .= $header . $compressedData;
            $offset = strlen($zipData);

            // Central directory entry
            $cd = "\x50\x4b\x01\x02";
            $cd .= "\x14\x00"; // version made by
            $cd .= "\x14\x00"; // version needed
            $cd .= "\x00\x00"; // flags
            $cd .= "\x08\x00"; // method
            $cd .= $hexdtime;
            $cd .= pack('V', $crc);
            $cd .= pack('V', $compressedSize);
            $cd .= pack('V', $uncompressedSize);
            $cd .= pack('v', strlen($name));
            $cd .= pack('v', 0);
            $cd .= pack('v', 0);
            $cd .= pack('v', 0);
            $cd .= pack('v', 0);
            $cd .= pack('V', 32); // external file attributes
            $cd .= pack('V', $localHeaderOffset);
            $cd .= $name;

            $centralDir .= $cd;
        }

        $centralDirOffset = strlen($zipData);
        $centralDirSize = strlen($centralDir);

        // End of central directory record
        $eocd = "\x50\x4b\x05\x06";
        $eocd .= "\x00\x00"; // disk number
        $eocd .= "\x00\x00"; // disk with start of CD
        $eocd .= pack('v', count($this->files)); // entries on this disk
        $eocd .= pack('v', count($this->files)); // total entries
        $eocd .= pack('V', $centralDirSize);
        $eocd .= pack('V', $centralDirOffset);
        $eocd .= "\x00\x00"; // comment length

        return $zipData . $centralDir . $eocd;
    }
}
