<?php

namespace App\Services;

use RuntimeException;
use XMLWriter;
use ZipArchive;

class ExcelReport
{
    /**
     * Export a single worksheet. Labels are stored as inline strings so that
     * names supplied by venues are always displayed literally in Excel.
     */
    public function write(string $path, array $headers, iterable $rows): void
    {
        $sheet = new XMLWriter;
        $sheet->openMemory();
        $sheet->startDocument('1.0', 'UTF-8');
        $sheet->startElementNS(null, 'worksheet', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $sheet->startElement('sheetData');
        $this->writeRow($sheet, $headers);
        foreach ($rows as $row) {
            $this->writeRow($sheet, $row);
        }
        $sheet->endElement();
        $sheet->endElement();
        $sheet->endDocument();

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Không thể tạo tệp báo cáo.');
        }
        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $relationship = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $rels = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $zip->addFromString('_rels/.rels', $rels.'<Relationship Id="rId1" Type="'.$relationship.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="'.$relationship.'"><sheets><sheet name="Báo cáo" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels.'<Relationship Id="rId1" Type="'.$relationship.'/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet->outputMemory());
        if (! $zip->close()) {
            throw new RuntimeException('Không thể lưu tệp báo cáo.');
        }
    }

    private function writeRow(XMLWriter $sheet, array $values): void
    {
        $sheet->startElement('row');
        foreach ($values as $value) {
            $sheet->startElement('c');
            if (is_int($value) || is_float($value)) {
                $sheet->writeElement('v', (string) $value);
            } else {
                $sheet->writeAttribute('t', 'inlineStr');
                $sheet->startElement('is');
                $sheet->writeElement('t', (string) $value);
                $sheet->endElement();
            }
            $sheet->endElement();
        }
        $sheet->endElement();
    }
}
