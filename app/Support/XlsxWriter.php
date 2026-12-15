<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Penulis berkas .xlsx minimal tanpa dependensi eksternal.
 */
final class XlsxWriter
{
    /**
     * @param  array<int, array{nama: string, judul: string, headers: array<int, string>, baris: array<int, array<int, mixed>>}>  $sheets
     */
    public static function buat(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'spp-rekap-').'.xlsx';
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat berkas Excel.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes(count($sheets)));
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbook($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels(count($sheets)));
        $zip->addFromString('xl/styles.xml', self::styles());

        foreach (array_values($sheets) as $index => $sheet) {
            $zip->addFromString(
                'xl/worksheets/sheet'.($index + 1).'.xml',
                self::worksheet($sheet),
            );
        }

        $zip->close();

        return $path;
    }

    private static function contentTypes(int $jumlahSheet): string
    {
        $overrides = '';

        for ($index = 1; $index <= $jumlahSheet; $index++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$index.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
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

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int, array{nama: string, judul: string, headers: array<int, string>, baris: array<int, array<int, mixed>>}>  $sheets
     */
    private static function workbook(array $sheets): string
    {
        $daftar = '';

        foreach (array_values($sheets) as $index => $sheet) {
            $daftar .= '<sheet name="'.self::esc(self::namaSheet($sheet['nama'], $index)).'" sheetId="'.($index + 1).'" r:id="rId'.($index + 1).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$daftar.'</sheets>'
            .'</workbook>';
    }

    private static function workbookRels(int $jumlahSheet): string
    {
        $rels = '';

        for ($index = 1; $index <= $jumlahSheet; $index++) {
            $rels .= '<Relationship Id="rId'.$index.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$index.'.xml"/>';
        }

        $rels .= '<Relationship Id="rId'.($jumlahSheet + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF14432A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1A5534"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  array{nama: string, judul: string, headers: array<int, string>, baris: array<int, array<int, mixed>>}  $sheet
     */
    private static function worksheet(array $sheet): string
    {
        $headers = array_values($sheet['headers']);
        $baris = array_values($sheet['baris']);
        $lebarKolom = self::hitungLebar($headers, $baris);

        $kolom = '';
        foreach ($lebarKolom as $index => $lebar) {
            $kolom .= '<col min="'.($index + 1).'" max="'.($index + 1).'" width="'.$lebar.'" customWidth="1"/>';
        }

        $isi = '<row r="1"><c r="A1" t="inlineStr" s="1"><is><t>'.self::esc($sheet['judul']).'</t></is></c></row>';

        $isi .= '<row r="2">';
        foreach ($headers as $index => $header) {
            $ref = self::kolom($index).'2';
            $isi .= '<c r="'.$ref.'" t="inlineStr" s="2"><is><t>'.self::esc($header).'</t></is></c>';
        }
        $isi .= '</row>';

        foreach ($baris as $offset => $data) {
            $nomorBaris = $offset + 3;
            $isi .= '<row r="'.$nomorBaris.'">';

            foreach (array_values($data) as $index => $nilai) {
                $ref = self::kolom($index).$nomorBaris;

                if (is_int($nilai) || is_float($nilai)) {
                    $isi .= '<c r="'.$ref.'" s="3"><v>'.$nilai.'</v></c>';
                } else {
                    $isi .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.self::esc((string) $nilai).'</t></is></c>';
                }
            }

            $isi .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="2" topLeftCell="A3" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<cols>'.$kolom.'</cols>'
            .'<sheetData>'.$isi.'</sheetData>'
            .'</worksheet>';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $baris
     * @return array<int, float>
     */
    private static function hitungLebar(array $headers, array $baris): array
    {
        $lebar = [];

        foreach ($headers as $index => $header) {
            $lebar[$index] = max(10, mb_strlen($header) + 2);
        }

        foreach ($baris as $data) {
            foreach (array_values($data) as $index => $nilai) {
                $panjang = mb_strlen((string) $nilai);
                $lebar[$index] = max($lebar[$index] ?? 10, min(48, $panjang + 2));
            }
        }

        return $lebar;
    }

    private static function kolom(int $index): string
    {
        $nama = '';
        $index++;

        while ($index > 0) {
            $sisa = ($index - 1) % 26;
            $nama = chr(65 + $sisa).$nama;
            $index = intdiv($index - 1, 26);
        }

        return $nama;
    }

    private static function namaSheet(string $nama, int $index): string
    {
        $nama = trim(preg_replace('/[\\\\\\/?*\\[\\]:]/u', ' ', $nama) ?? '');

        if ($nama === '') {
            $nama = 'Sheet '.($index + 1);
        }

        return mb_substr($nama, 0, 31);
    }

    private static function esc(string $teks): string
    {
        return htmlspecialchars($teks, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
