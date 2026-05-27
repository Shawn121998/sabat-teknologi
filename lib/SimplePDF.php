<?php

class SimplePDF
{
    private array $pages = [];
    private string $pageContent = '';
    private float $x = 40.0;
    private float $y = 780.0;
    private int $fontSize = 10;

    public function addPage(): void
    {
        $this->pageContent = '';
        $this->x = 40.0;
        $this->y = 780.0;
        $this->pages[] = '';
    }

    public function setFont(string $family = 'Helvetica', string $style = '', int $size = 10): void
    {
        $this->fontSize = $size;
    }

    public function cell(float $width, float $height, string $text = '', int $border = 0, int $ln = 0, string $align = 'L'): void
    {
        $safe = $this->escapeText($text);
        $this->pageContent .= "BT /F1 {$this->fontSize} Tf {$this->x} {$this->y} Td ({$safe}) Tj ET\n";
        $this->y -= $height;
        if ($ln) {
            $this->x = 40.0;
        } else {
            $this->x += $width;
        }
        $this->pages[count($this->pages) - 1] = $this->pageContent;
    }

    public function ln(float $height = 12.0): void
    {
        $this->y -= $height;
        $this->x = 40.0;
        $this->pages[count($this->pages) - 1] = $this->pageContent;
    }

    private function escapeText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    public function output(string $filename = 'report.pdf'): void
    {
        if (empty($this->pages)) {
            $this->addPage();
        }

        $contents = implode('', $this->pages);
        $stream = "BT /F1 {$this->fontSize} Tf 0 0 Td\n" . $contents;
        $streamLength = strlen($stream);

        $objects = [];
        $objects[] = "1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n";
        $objects[] = "2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n";
        $objects[] = "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Resources<</Font<</F1 5 0 R>>>>/Contents 4 0 R>>endobj\n";
        $objects[] = "4 0 obj<</Length {$streamLength}>>stream\n{$stream}\nendstream\nendobj\n";
        $objects[] = "5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xref = "xref\n0 " . (count($objects) + 1) . "\n";
        $xref .= "0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $xref .= sprintf('%010d 00000 n \n', $offset);
        }

        $pdf .= $xref;
        $pdf .= "trailer<</Size " . (count($objects) + 1) . "/Root 1 0 R>>\n";
        $pdf .= "startxref\n" . strlen($pdf) . "\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
        echo $pdf;
        exit;
    }
}
