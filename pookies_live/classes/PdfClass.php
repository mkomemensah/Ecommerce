<?php
// tiny pdf maker for receipts, no libraries needed
// y is measured from the top
class PdfClass
{
    public float $w = 595.28;
    public float $h = 841.89;
    private array $pages = [];
    private int $cur = -1;

    public function __construct() { $this->newPage(); }

    public function newPage(): void { $this->pages[] = []; $this->cur = count($this->pages) - 1; }

    private function col(array $c): string { return sprintf('%.3F %.3F %.3F', $c[0] / 255, $c[1] / 255, $c[2] / 255); }

    private function enc(string $s): string
    {
        $s = function_exists('mb_convert_encoding') ? mb_convert_encoding($s, 'Windows-1252', 'UTF-8') : utf8_decode($s);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    }

    public function width(string $s, float $size, bool $bold = false): float
    {
        $w = 0.0;
        foreach (str_split($s) as $ch) {
            if (ctype_digit($ch)) { $w += 556; }
            elseif (strpos(" .,:;'|!il", $ch) !== false) { $w += 278; }
            elseif (ctype_upper($ch)) { $w += 667; }
            elseif ($ch === 'm' || $ch === 'w') { $w += 833; }
            else { $w += 530; }
        }
        return $w / 1000 * $size * ($bold ? 1.06 : 1.0);
    }

    public function text(float $x, float $y, float $size, string $str, bool $bold = false, array $color = [17, 17, 17], string $align = 'L', float $boxW = 0): void
    {
        $tw = $this->width($str, $size, $bold);
        if ($align === 'R') { $x = $x + $boxW - $tw; }
        elseif ($align === 'C') { $x = $x + ($boxW - $tw) / 2; }
        $this->pages[$this->cur][] = sprintf("BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET",
            $bold ? 'F2' : 'F1', $size, $this->col($color), $x, $this->h - $y, $this->enc($str));
    }

    public function rect(float $x, float $y, float $w, float $h, array $fill): void
    {
        $this->pages[$this->cur][] = sprintf("%s rg %.2F %.2F %.2F %.2F re f", $this->col($fill), $x, $this->h - $y - $h, $w, $h);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [220, 210, 200], float $width = 0.6): void
    {
        $this->pages[$this->cur][] = sprintf("%.2F w %s RG %.2F %.2F m %.2F %.2F l S", $width, $this->col($color), $x1, $this->h - $y1, $x2, $this->h - $y2);
    }

    public function output(): string
    {
        $objs = [];
        $n = count($this->pages);
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $n; $i++) { $kids[] = (5 + $i * 2) . ' 0 R'; }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->pages as $i => $ops) {
            $pageId = 5 + $i * 2; $contId = $pageId + 1;
            $stream = implode("\n", $ops);
            $objs[$pageId] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', $this->w, $this->h, $contId);
            $objs[$contId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
        }
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        ksort($objs);
        foreach ($objs as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) { $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]); }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
        return $pdf;
    }
}
