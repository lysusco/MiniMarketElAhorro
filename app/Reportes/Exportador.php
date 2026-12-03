<?php

namespace App\Reportes;

use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Convierte el resultado de un reporte en PDF, Excel (.xlsx) o CSV.
 */
class Exportador
{
    public static function pdf(array $reporte): Response
    {
        return Pdf::loadView('reportes.pdf', compact('reporte'))
            ->setPaper('letter', 'landscape')
            ->download($reporte['archivo'].'.pdf');
    }

    public static function xlsx(array $reporte): StreamedResponse
    {
        $libro = new Spreadsheet;

        foreach (array_values($reporte['tablas']) as $indice => $tabla) {
            $hoja = $indice === 0 ? $libro->getActiveSheet() : $libro->createSheet();
            $hoja->setTitle(mb_substr(array_keys($reporte['tablas'])[$indice], 0, 31));

            $columnas = count($tabla['encabezados']);
            $ultimaLetra = Coordinate::stringFromColumnIndex($columnas);
            $ultimaFila = count($tabla['filas']) + 1;

            // Los textos se guardan como texto: un nombre que empiece con "=" no debe ejecutarse como fórmula.
            foreach ([$tabla['encabezados'], ...$tabla['filas']] as $r => $fila) {
                foreach ($fila as $c => $valor) {
                    $celda = $hoja->getCell(Coordinate::stringFromColumnIndex($c + 1).($r + 1));

                    is_string($valor)
                        ? $celda->setValueExplicit($valor, DataType::TYPE_STRING)
                        : $celda->setValue($valor);
                }
            }

            $hoja->getStyle("A1:{$ultimaLetra}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            ]);

            if ($ultimaFila > 1) {
                foreach ($tabla['formatos'] as $columna => $formato) {
                    $letra = Coordinate::stringFromColumnIndex($columna + 1);
                    $hoja->getStyle("{$letra}2:{$letra}{$ultimaFila}")
                        ->getNumberFormat()
                        ->setFormatCode(match ($formato) {
                            'moneda' => '"$" #,##0.00',
                            'entero' => '#,##0',
                            default => 'General',
                        });
                }

                $hoja->setAutoFilter("A1:{$ultimaLetra}{$ultimaFila}");
            }

            for ($c = 1; $c <= $columnas; $c++) {
                $hoja->getColumnDimensionByColumn($c)->setAutoSize(true);
            }

            $hoja->freezePane('A2');
        }

        $libro->setActiveSheetIndex(0);
        $escritor = new Xlsx($libro);

        return response()->streamDownload(
            fn () => $escritor->save('php://output'),
            $reporte['archivo'].'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * CSV con separador ";" y tildes en UTF-8 con BOM, para que Excel en español lo abra bien.
     * Solo exporta la primera tabla del reporte.
     */
    public static function csv(array $reporte): StreamedResponse
    {
        $tabla = array_values($reporte['tablas'])[0];

        return response()->streamDownload(function () use ($tabla) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, $tabla['encabezados'], ';');

            foreach ($tabla['filas'] as $fila) {
                foreach ($fila as $indice => $valor) {
                    $fila[$indice] = self::valorCsv($valor, $tabla['formatos'][$indice] ?? null);
                }

                fputcsv($salida, $fila, ';');
            }

            fclose($salida);
        }, $reporte['archivo'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Formato legible para el PDF: pesos con separador de miles y entero sin decimales.
     */
    public static function formatear(mixed $valor, ?string $formato): string
    {
        if (! is_numeric($valor)) {
            return (string) $valor;
        }

        return match ($formato) {
            'moneda' => '$ '.number_format((float) $valor, fmod((float) $valor, 1.0) == 0.0 ? 0 : 2, ',', '.'),
            'entero' => number_format((float) $valor, 0, ',', '.'),
            default => (string) $valor,
        };
    }

    private static function valorCsv(mixed $valor, ?string $formato): mixed
    {
        if (! is_numeric($valor)) {
            return self::textoSeguro($valor);
        }

        return match ($formato) {
            'moneda' => number_format((float) $valor, 2, ',', ''),
            'entero' => (string) (int) $valor,
            default => $valor,
        };
    }

    /**
     * En CSV, un texto que empieza con = + - @ se interpreta como fórmula al abrirlo en Excel.
     * Se antepone un apóstrofo para neutralizarlo.
     */
    private static function textoSeguro(mixed $valor): mixed
    {
        if (is_string($valor) && $valor !== '' && str_contains('=+-@', $valor[0])) {
            return "'".$valor;
        }

        return $valor;
    }
}
