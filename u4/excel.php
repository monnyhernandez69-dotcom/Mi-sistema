<?php
/* Genera un XLSX real (Open XML) sin depender de Composer. */
function xmlU4($s): string
{
    return htmlspecialchars(
        preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $s),
        ENT_XML1 | ENT_QUOTES,
        'UTF-8',
    );
}
function columnaU4(int $i): string
{
    $s = '';
    do {
        $s = chr(65 + ($i % 26)) . $s;
        $i = intdiv($i, 26) - 1;
    } while ($i >= 0);
    return $s;
}
function descargarExcelU4(
    string $negocio,
    string $titulo,
    string $filtro,
    array $encabezados,
    array $filas,
): void {
    if (!class_exists('ZipArchive')) {
        throw new Exception('Habilita la extensión ZIP de PHP para exportar Excel.');
    }
    $temp = tempnam(sys_get_temp_dir(), 'rep');
    $zip = new ZipArchive();
    try {
        if ($zip->open($temp, ZipArchive::OVERWRITE) !== true) {
            throw new Exception('No se pudo crear el archivo Excel.');
        }
        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?>' .
                '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
                '<Default Extension="rels" ' .
                'ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
                '<Default Extension="xml" ContentType="application/xml"/>' .
                '<Override PartName="/xl/workbook.xml" ' .
                'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override' .
                ' PartName="/xl/worksheets/sheet1.xml" ' .
                'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override' .
                ' PartName="/xl/styles.xml" ' .
                'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        );
        $zip->addFromString(
            '_rels/.rels',
            '<?xml version="1.0"?>' .
                '<Relationships ' .
                'xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
                '<Relationship Id="rId1" ' .
                'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"' .
                ' Target="xl/workbook.xml"/></Relationships>',
        );
        $zip->addFromString(
            'xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8"?>' .
                '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' .
                'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
                '<sheets><sheet name="Reporte" sheetId="1" r:id="rId1"/></sheets></workbook>',
        );
        $zip->addFromString(
            'xl/_rels/workbook.xml.rels',
            '<?xml version="1.0"?>' .
                '<Relationships ' .
                'xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
                '<Relationship Id="rId1" ' .
                'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"' .
                ' Target="worksheets/sheet1.xml"/>' .
                '<Relationship Id="rId2" ' .
                'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"' .
                ' Target="styles.xml"/></Relationships>',
        );
        $zip->addFromString(
            'xl/styles.xml',
            '<?xml version="1.0"?>' .
                '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
                '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/>' .
                '<color rgb="FFFFF6D6"/><sz val="12"/><name val="Calibri"/></font></fonts>' .
                '<fills count="3"><fill><patternFill patternType="none"/></fill><fill>' .
                '<patternFill patternType="gray125"/></fill><fill>' .
                '<patternFill patternType="solid"><fgColor rgb="FF0B3A3E"/>' .
                '<bgColor indexed="64"/></patternFill></fill></fills><borders count="1">' .
                '<border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>' .
                '<cellXfs count="2"><xf fontId="0" fillId="0" borderId="0" xfId="0"/>' .
                '<xf fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>' .
                '</cellXfs><cellStyles count="1">' .
                '<cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        );
        $todo = [
            [$negocio],
            [$titulo],
            [$filtro . ' | Emitido: ' . date('d/m/Y H:i')],
            $encabezados,
            ...$filas,
        ];
        $xml =
            '<?xml version="1.0" encoding="UTF-8"?>' .
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<sheetViews><sheetView workbookViewId="0">' .
            '<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>' .
            '</sheetView></sheetViews><cols>';
        foreach ($encabezados as $i => $v) {
            $xml .=
                '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="24" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';
        foreach ($todo as $r => $fila) {
            $n = $r + 1;
            $xml .= '<row r="' . $n . '">';
            foreach ($fila as $c => $valor) {
                $ref = columnaU4($c) . $n;
                $estilo = $n === 1 || $n === 4 ? ' s="1"' : '';
                // Las cadenas se escriben como texto; nunca se interpretan como fórmulas.
                if (is_int($valor) || is_float($valor)) {
                    $xml .= '<c r="' . $ref . '"' . $estilo . '><v>' . $valor . '</v></c>';
                } else {
                    $xml .=
                        '<c r="' .
                        $ref .
                        '" t="inlineStr"' .
                        $estilo .
                        '><is><t xml:space="preserve">' .
                        xmlU4($valor ?? '') .
                        '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $ultima = columnaU4(count($encabezados) - 1);
        $xml .=
            '</sheetData><autoFilter ref="A4:' .
            $ultima .
            max(4, count($todo)) .
            '"/><mergeCells count="3"><mergeCell ref="A1:' .
            $ultima .
            '1"/><mergeCell ref="A2:' .
            $ultima .
            '2"/><mergeCell ref="A3:' .
            $ultima .
            '3"/></mergeCells></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="reporte_' . date('Ymd_His') . '.xlsx"');
        header('Content-Length: ' . filesize($temp));
        readfile($temp);
    } finally {
        if (file_exists($temp)) {
            unlink($temp);
        }
    }
    exit();
}
