<?php
declare(strict_types=1);

class GeneradorPdf
{
    private array $paginas = [];
    private array $lineasPagina = [];

    public function nuevaPagina(): void
    {
        if ($this->lineasPagina !== []) {
            $this->paginas[] = $this->lineasPagina;
        }
        $this->lineasPagina = [];
    }

    public function linea(string $texto = '', float $tamano = 10, float $y = 0): void
    {
        $this->lineasPagina[] = [
            'texto' => $texto,
            'tamano' => $tamano,
            'y' => $y,
        ];
    }

    public function generar(string $tituloArchivo): void
    {
        if ($this->lineasPagina !== []) {
            $this->paginas[] = $this->lineasPagina;
        }

        if ($this->paginas === []) {
            $this->paginas[] = [];
        }

        $paginasBytes = count($this->paginas);
        $objetos = [];
        $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($indice = 0; $indice < $paginasBytes; $indice++) {
            $kids[] = (4 + $indice * 2) . ' 0 R';
        }
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $paginasBytes . ' >>';
        $objetos[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        for ($indice = 0; $indice < $paginasBytes; $indice++) {
            $comandos = [];
            $y = 760.0;
            foreach ($this->paginas[$indice] as $linea) {
                if ($linea['y'] > 0) {
                    $y = $linea['y'];
                }
                $comandos[] = 'BT /F1 ' . number_format($linea['tamano'], 1, '.', '')
                    . ' Tf 40 ' . number_format($y, 1, '.', '') . ' Td '
                    . '(' . $this->escapar($linea['texto']) . ') Tj ET';
                $y -= max(14.0, $linea['tamano'] + 4.0);
            }

            $stream = implode("\n", $comandos);
            $paginaId = 4 + $indice * 2;
            $streamId = $paginaId + 1;
            $objetos[$paginaId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] '
                . '/Resources << /Font << /F1 3 0 R >> >> /Contents ' . $streamId . ' 0 R >>';
            $objetos[$streamId] = '<< /Length ' . strlen($stream) . " >>\nstream\n"
                . $stream . "\nendstream";
        }

        ksort($objetos);
        $pdf = "%PDF-1.4\n";
        $desplazamientos = [0 => 0];
        foreach ($objetos as $id => $objeto) {
            $desplazamientos[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objeto . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $maximo = max(array_keys($objetos));
        $pdf .= "xref\n0 " . ($maximo + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maximo; $id++) {
            $pdf .= isset($desplazamientos[$id])
                ? sprintf("%010d 00000 n \n", $desplazamientos[$id])
                : "0000000000 00000 f \n";
        }
        $pdf .= "trailer\n<< /Size " . ($maximo + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xref . "\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $tituloArchivo . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }

    private function escapar(string $texto): string
    {
        if (function_exists('iconv')) {
            $texto = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        }
        $texto = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $texto);
        return preg_replace('/[^\\x20-\\x7E]/', '', $texto) ?? '';
    }
}
