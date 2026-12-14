<?php
// Penulis XLSX sederhana: XML OOXML diarsipkan sebagai ZIP (deflate) tanpa ekstensi zip PHP.

function buatArsipZip(array $files): string
{
    $data = '';
    $pusat = '';
    $waktu = getdate();
    $jam = ($waktu['hours'] << 11) | ($waktu['minutes'] << 5) | ($waktu['seconds'] >> 1);
    $tanggal = (($waktu['year'] - 1980) << 9) | ($waktu['mon'] << 5) | $waktu['mday'];

    foreach ($files as $nama => $isi) {
        $crc = crc32($isi);
        $padat = gzdeflate($isi, 6);
        $metode = 8;
        if ($padat === false) {
            $padat = $isi;
            $metode = 0;
        }
        $offset = strlen($data);

        $data .= pack(
            'VvvvvvVVVvv',
            0x04034b50,
            20,
            0x0800,
            $metode,
            $jam,
            $tanggal,
            $crc,
            strlen($padat),
            strlen($isi),
            strlen($nama),
            0
        ) . $nama . $padat;

        $pusat .= pack(
            'VvvvvvvVVVvvvvvVV',
            0x02014b50,
            20,
            20,
            0x0800,
            $metode,
            $jam,
            $tanggal,
            $crc,
            strlen($padat),
            strlen($isi),
            strlen($nama),
            0,
            0,
            0,
            0,
            0,
            $offset
        ) . $nama;
    }

    return $data . $pusat . pack(
        'VvvvvVVv',
        0x06054b50,
        0,
        0,
        count($files),
        count($files),
        strlen($pusat),
        strlen($data),
        0
    );
}

function xlsxTeks(string $teks): string
{
    return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// Satu lembar kerja: judul, periode, header tabel, isi, dan baris total.
function xlsxLembar(array $lembar, string $periode): string
{
    $kolom = $lembar['kolom'];
    $lebar = $lembar['lebar'];
    $baris = $lembar['baris'];
    $total = $lembar['total'] ?? [];
    $huruf = range('A', 'Z');
    $jumlahKolom = count($kolom);
    $jumlahBaris = count($baris);
    $kolomTerakhir = $huruf[$jumlahKolom - 1];
    $barisTotalMulai = 5 + $jumlahBaris;

    $barisXml = '';
    $merge = ['A1:' . $kolomTerakhir . '1', 'A2:' . $kolomTerakhir . '2'];

    $barisXml .= '<row r="1" ht="24" customHeight="1"><c r="A1" s="4" t="inlineStr"><is><t>'
        . xlsxTeks($lembar['judul']) . '</t></is></c></row>';
    $barisXml .= '<row r="2"><c r="A2" s="5" t="inlineStr"><is><t>'
        . xlsxTeks('Periode: ' . $periode . ' | Dicetak: ' . date('d-m-Y H:i')) . '</t></is></c></row>';

    $barisXml .= '<row r="4" ht="22" customHeight="1">';
    foreach ($kolom as $index => $judul) {
        $barisXml .= '<c r="' . $huruf[$index] . '4" s="1" t="inlineStr"><is><t>' . xlsxTeks($judul) . '</t></is></c>';
    }
    $barisXml .= '</row>';

    foreach ($baris as $indexBaris => $isiBaris) {
        $nomor = $indexBaris + 5;
        $barisXml .= '<row r="' . $nomor . '">';
        foreach ($isiBaris as $indexKolom => $isi) {
            if ($indexKolom >= $jumlahKolom) {
                break;
            }
            $ref = $huruf[$indexKolom] . $nomor;
            if (is_int($isi)) {
                $barisXml .= '<c r="' . $ref . '" s="2"><v>' . $isi . '</v></c>';
            } else {
                $barisXml .= '<c r="' . $ref . '" s="2" t="inlineStr"><is><t>'
                    . xlsxTeks((string)$isi) . '</t></is></c>';
            }
        }
        $barisXml .= '</row>';
    }

    // Baris total boleh lebih dari satu (mis. total masuk dan total keluar).
    foreach (array_values($total) as $indexTotal => $barisTotal) {
        $nomor = $barisTotalMulai + $indexTotal;
        $nilai = $barisTotal['nilai'] ?? [];
        if ($nilai === []) {
            $merge[] = 'A' . $nomor . ':' . $kolomTerakhir . $nomor;
        } else {
            $kolomNilaiPertama = min(array_keys($nilai));
            if ($kolomNilaiPertama > 1) {
                $merge[] = 'A' . $nomor . ':' . $huruf[$kolomNilaiPertama - 1] . $nomor;
            }
        }

        $barisXml .= '<row r="' . $nomor . '" ht="20" customHeight="1">'
            . '<c r="A' . $nomor . '" s="3" t="inlineStr"><is><t>' . xlsxTeks($barisTotal['label']) . '</t></is></c>';
        foreach ($nilai as $indexKolom => $angka) {
            $barisXml .= '<c r="' . $huruf[$indexKolom] . $nomor . '" s="3"><v>' . (int)$angka . '</v></c>';
        }
        $barisXml .= '</row>';
    }

    $barisTerakhir = $total === [] ? 4 + $jumlahBaris : $barisTotalMulai + count($total) - 1;

    $kolomXml = '';
    foreach (array_slice($lebar, 0, $jumlahKolom) as $index => $ukuran) {
        $kolomXml .= '<col min="' . ($index + 1) . '" max="' . ($index + 1)
            . '" width="' . $ukuran . '" customWidth="1"/>';
    }

    $filterXml = $jumlahBaris > 0
        ? '<autoFilter ref="A4:' . $kolomTerakhir . (4 + $jumlahBaris) . '"/>'
        : '';

    $mergeXml = '';
    if ($merge !== []) {
        $mergeXml = '<mergeCells count="' . count($merge) . '">'
            . implode('', array_map(static fn(string $ref): string => '<mergeCell ref="' . $ref . '"/>', $merge))
            . '</mergeCells>';
    }

    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<dimension ref="A1:' . $kolomTerakhir . $barisTerakhir . '"/>'
        . '<sheetViews><sheetView tabSelected="1" workbookViewId="0">'
        . '<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>'
        . '<selection pane="bottomLeft" activeCell="A5" sqref="A5"/>'
        . '</sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>'
        . '<cols>' . $kolomXml . '</cols>'
        . '<sheetData>' . $barisXml . '</sheetData>'
        . $filterXml
        . $mergeXml
        . '</worksheet>';
}

// Bangun berkas XLSX berisi beberapa lembar laporan.
function xlsxLaporan(array $lembar, string $periode): string
{
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="4">'
        . '<font><sz val="11"/><color rgb="FF202A31"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF34434A"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><b/><sz val="14"/><color rgb="FF202A31"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><i/><sz val="10"/><color rgb="FF667079"/><name val="Calibri"/><family val="2"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF3F5"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFD9E1E6"/></left><right style="thin"><color rgb="FFD9E1E6"/></right>'
        . '<top style="thin"><color rgb="FFD9E1E6"/></top><bottom style="thin"><color rgb="FFD9E1E6"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="6">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
        . '<alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">'
        . '<alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $daftarLembar = '';
    $daftarRel = '';
    $berkas = [];

    foreach (array_values($lembar) as $index => $data) {
        $nomor = $index + 1;
        $daftarLembar .= '<sheet name="' . xlsxTeks($data['nama'])
            . '" sheetId="' . $nomor . '" r:id="rId' . $nomor . '"/>';
        $daftarRel .= '<Relationship Id="rId' . $nomor
            . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"'
            . ' Target="worksheets/sheet' . $nomor . '.xml"/>';
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . $nomor
            . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $berkas['xl/worksheets/sheet' . $nomor . '.xml'] = xlsxLembar($data, $periode);
    }

    $contentTypes .= '</Types>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $daftarLembar . '</sheets>'
        . '</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . $daftarRel
        . '<Relationship Id="rId' . (count($lembar) + 1)
        . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    return buatArsipZip([
        '[Content_Types].xml' => $contentTypes,
        '_rels/.rels' => $rels,
        'xl/workbook.xml' => $workbook,
        'xl/_rels/workbook.xml.rels' => $workbookRels,
        'xl/styles.xml' => $styles,
    ] + $berkas);
}
