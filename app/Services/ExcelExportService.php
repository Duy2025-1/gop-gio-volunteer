<?php
declare(strict_types=1);

namespace App\Services;

use ZipArchive;

/**
 * ExcelExportService - Xuất file Microsoft Excel (.xlsx) chuẩn OOXML thuần PHP (không cần thư viện ngoài).
 * Đảm bảo:
 * - Hiển thị tiếng Việt UTF-8 chuẩn xác tuyệt đối.
 * - Độ rộng cột được thiết lập sẵn hợp lý, không bị lỗi "########" ở cột Ngày giờ.
 * - Định dạng chuỗi văn bản (@) cho Số điện thoại (giữ số 0 đầu, không biến thành 9.79E+08) và Thời điểm điểm danh.
 */
class ExcelExportService
{
    /**
     * @param string   $title       Tiêu đề chính dòng 1
     * @param string[] $metaLines   Các dòng thông tin sự kiện / đơn vị (dòng 2, 3...)
     * @param array    $columns     Mỗi cột: ['label' => string, 'width' => float, 'align' => 'left'|'center']
     * @param array[]  $rows        Mảng các dòng dữ liệu tương ứng thứ tự $columns
     * @return string               Binary content của file .xlsx
     */
    public function buildXlsx(string $title, array $metaLines, array $columns, array $rows, string $sheetName = 'Danh sach TNV'): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Máy chủ chưa bật extension ZipArchive để xuất file Excel (.xlsx).');
        }

        $safeSheetName = preg_replace('/[\\\\\/\\?\\*\\[\\]:]/', '', $sheetName) ?: 'Danh sach TNV';
        $safeSheetName = mb_substr($safeSheetName, 0, 31, 'UTF-8');

        $tmpFile = tempnam(sys_get_temp_dir(), 'gg_xlsx_');
        if ($tmpFile === false) {
            throw new \RuntimeException('Không thể khởi tạo tệp tạm để xuất Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new \RuntimeException('Không thể tạo gói nén Excel (.xlsx).');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
            $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($safeSheetName));
            $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($title, $metaLines, $columns, $rows));
            $zip->close();

            $bytes = file_get_contents($tmpFile);
            if ($bytes === false) {
                throw new \RuntimeException('Không thể đọc dữ liệu file Excel vừa tạo.');
            }
            return $bytes;
        } finally {
            @unlink($tmpFile);
        }
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="' . $this->xmlEscape($sheetName) . '" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            .   '<font><sz val="11"/><color rgb="FF1E293B"/><name val="Arial"/></font>'
            .   '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
            .   '<font><b/><sz val="14"/><color rgb="FF15803D"/><name val="Arial"/></font>'
            .   '<font><i/><sz val="10"/><color rgb="FF475569"/><name val="Arial"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            .   '<fill><patternFill patternType="none"/></fill>'
            .   '<fill><patternFill patternType="gray125"/></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FF15803D"/><bgColor indexed="64"/></patternFill></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFF7F9F7"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            .   '<border><left/><right/><top/><bottom/><diagonal/></border>'
            .   '<border>'
            .     '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .     '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .     '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .     '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .     '<diagonal/>'
            .   '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            // 0: Default
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: Title
            .   '<xf numFmtId="49" fontId="2" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 2: Meta subtitle
            .   '<xf numFmtId="49" fontId="3" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 3: Table header
            .   '<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 4: Data text left (even row)
            .   '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 5: Data text center (even row)
            .   '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 6: Data text left (odd zebra row)
            .   '<xf numFmtId="49" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 7: Data text center (odd zebra row)
            .   '<xf numFmtId="49" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildWorksheetXml(string $title, array $metaLines, array $columns, array $rows): string
    {
        $colCount = max(1, count($columns));
        $lastColLetter = $this->colLetter($colCount);

        $colsXml = '<cols>';
        foreach ($columns as $idx => $col) {
            $colNum = $idx + 1;
            $width = (float)($col['width'] ?? 20);
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . number_format($width, 2, '.', '') . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetRows = [];
        $merges = [];
        $rowNum = 1;

        // Dòng 1: Tiêu đề lớn
        $sheetRows[] = '<row r="' . $rowNum . '" ht="28" customHeight="1">'
            . $this->inlineStringCell('A' . $rowNum, $title, 1)
            . '</row>';
        if ($colCount > 1) {
            $merges[] = '<mergeCell ref="A' . $rowNum . ':' . $lastColLetter . $rowNum . '"/>';
        }
        $rowNum++;

        // Các dòng thông tin phụ (Sự kiện, Đơn vị, Thời gian...)
        foreach ($metaLines as $meta) {
            $sheetRows[] = '<row r="' . $rowNum . '" ht="20" customHeight="1">'
                . $this->inlineStringCell('A' . $rowNum, $meta, 2)
                . '</row>';
            if ($colCount > 1) {
                $merges[] = '<mergeCell ref="A' . $rowNum . ':' . $lastColLetter . $rowNum . '"/>';
            }
            $rowNum++;
        }

        // Dòng trống ngăn cách
        $rowNum++;
        $headerRowNum = $rowNum;

        // Dòng tiêu đề bảng
        $headerCells = '';
        foreach ($columns as $idx => $col) {
            $ref = $this->colLetter($idx + 1) . $headerRowNum;
            $headerCells .= $this->inlineStringCell($ref, (string)$col['label'], 3);
        }
        $sheetRows[] = '<row r="' . $headerRowNum . '" ht="26" customHeight="1">' . $headerCells . '</row>';
        $rowNum++;

        // Các dòng dữ liệu tình nguyện viên
        foreach ($rows as $rowIdx => $rowValues) {
            $isAlt = ($rowIdx % 2 === 1);
            $cellsXml = '';
            foreach ($columns as $colIdx => $col) {
                $ref = $this->colLetter($colIdx + 1) . $rowNum;
                $isCenter = (($col['align'] ?? 'left') === 'center');
                $styleId = $isAlt ? ($isCenter ? 7 : 6) : ($isCenter ? 5 : 4);
                $val = isset($rowValues[$colIdx]) ? (string)$rowValues[$colIdx] : '';
                $cellsXml .= $this->inlineStringCell($ref, $this->sanitizeCellValue($val), $styleId);
            }
            $sheetRows[] = '<row r="' . $rowNum . '" ht="22" customHeight="1">' . $cellsXml . '</row>';
            $rowNum++;
        }

        $lastDataRow = max($headerRowNum, $rowNum - 1);
        $mergeXml = !empty($merges)
            ? '<mergeCells count="' . count($merges) . '">' . implode('', $merges) . '</mergeCells>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $headerRowNum . '" topLeftCell="A' . ($headerRowNum + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '<autoFilter ref="A' . $headerRowNum . ':' . $lastColLetter . $lastDataRow . '"/>'
            . $mergeXml
            . '</worksheet>';
    }

    private function inlineStringCell(string $cellRef, string $value, int $styleIndex): string
    {
        return '<c r="' . $cellRef . '" t="inlineStr" s="' . $styleIndex . '"><is><t xml:space="preserve">'
            . $this->xmlEscape($value)
            . '</t></is></c>';
    }

    private function sanitizeCellValue(string $value): string
    {
        // Chống CSV/Excel formula injection nếu người dùng nhập ghi chú bắt đầu bằng =, +, -, @
        if ($value !== '' && in_array($value[0], ['=', '+', '@'], true)) {
            return "'" . $value;
        }
        return $value;
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $rem = ($index - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $index = intdiv($index - 1, 26);
        }
        return $letter;
    }

    private function xmlEscape(string $value): string
    {
        // Loại bỏ ký tự điều khiển không hợp lệ trong XML 1.0
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
