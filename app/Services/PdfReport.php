<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Builds a Unicode PDF of the desk ticket report.
 */
final class PdfReport
{
    private const PAGE_W = 595.28;

    private const PAGE_H = 841.89;

    private const MARGIN = 36.0;

    private TrueTypeFont $latin;

    private TrueTypeFont $ethiopic;

    /** @var list<string> */
    private array $pages = [];

    private string $draw = '';

    private float $y = 0.0;

    public function __construct()
    {
        $this->latin    = new TrueTypeFont(APPPATH . 'Fonts/DejaVuSans.ttf');
        $this->ethiopic = new TrueTypeFont(APPPATH . 'Fonts/AbyssinicaSIL-Regular.ttf');
    }

    /**
     * @param array<string, mixed> $report
     */
    public function build(array $report): string
    {
        $this->pages = [];
        $this->newPage();

        $totals = $report['totals'];
        $this->heading('Winner Lottery ticket report');
        $this->line('Generated ' . (string) $report['generated_at'], 10, 0.35);
        $this->gap(10);

        $this->section('Summary');
        $this->table(
            ['Figure', 'Count', 'Amount'],
            [
                ['Unsold tickets', (string) $totals['unsold'], etb((int) $totals['unsold_value'])],
                ['Pending tickets', (string) $totals['pending'], etb((int) $totals['pending_value'])],
                ['Sold tickets', (string) $totals['sold'], etb((int) $totals['earned'])],
                ['Approved using FT', (string) $totals['ft_approved'], etb((int) $totals['ft_earned'])],
                ['Money earned', (string) $totals['sold'], etb((int) $totals['earned'])],
            ],
            [220, 90, 140]
        );

        $this->section('By pattern');
        $patternRows = [];

        foreach ($report['patterns'] as $pattern) {
            $patternRows[] = [
                (string) $pattern['pattern'],
                (string) $pattern['digits'],
                (string) $pattern['unsold'],
                (string) $pattern['pending'],
                (string) $pattern['sold'],
                (string) $pattern['ft_approved'],
                etb((int) $pattern['earned']),
            ];
        }

        if ($patternRows === []) {
            $this->line('No tickets yet.', 10, 0.35);
        } else {
            $this->table(
                ['Pattern', 'Digits', 'Unsold', 'Pending', 'Sold', 'FT', 'Earned'],
                $patternRows,
                [80, 50, 55, 60, 50, 40, 115]
            );
        }

        $groups = [
            'Pending tickets' => $report['pending'],
            'Sold tickets'    => $report['sold'],
            'Unsold tickets'  => $report['unsold'],
        ];

        foreach ($groups as $title => $rows) {
            $this->section($title . ' (' . count($rows) . ')');

            if ($rows === []) {
                $this->line('None.', 10, 0.35);
                continue;
            }

            $table = [];

            foreach ($rows as $row) {
                $table[] = [
                    ticket_no((string) $row['number']),
                    (string) $row['pattern'],
                    (string) ($row['buyer_name'] ?? ''),
                    (string) ($row['buyer_phone'] ?? ''),
                    etb((int) $row['price']),
                    (string) ($row['ft'] ?? ''),
                    (string) ($row['sender_name'] ?? ''),
                    (string) ($row['paid_on'] ?? ''),
                    (string) ($row['approved_at'] ?: $row['bought_at'] ?: ''),
                ];
            }

            $this->table(
                ['Ticket', 'Pattern', 'Buyer', 'Phone', 'Price', 'FT', 'Sender', 'Paid on', 'When'],
                $table,
                [58, 40, 70, 62, 48, 68, 72, 52, 53]
            );
        }

        $this->finishPage();

        return $this->assemble();
    }

    private function heading(string $text): void
    {
        $this->line($text, 18, 0.05);
        $this->gap(4);
    }

    private function section(string $text): void
    {
        $this->ensure(36);
        $this->gap(12);
        $this->line($text, 13, 0.05);
        $this->gap(6);
    }

    private function line(string $text, float $size, float $gray): void
    {
        $this->ensure($size + 6);
        $this->drawText(self::MARGIN, $this->y, $text, $size, $gray);
        $this->y -= $size + 4;
    }

    private function gap(float $amount): void
    {
        $this->y -= $amount;
    }

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $rows
     * @param list<float|int>    $widths
     */
    private function table(array $headers, array $rows, array $widths): void
    {
        $this->tableRow($headers, $widths, true);

        foreach ($rows as $row) {
            $this->tableRow($row, $widths, false);
        }
    }

    /**
     * @param list<string>    $cells
     * @param list<float|int> $widths
     */
    private function tableRow(array $cells, array $widths, bool $header): void
    {
        $size   = $header ? 8.5 : 8.0;
        $height = 16.0;
        $this->ensure($height + 2);
        $x = self::MARGIN;

        if ($header) {
            $this->drawRect(self::MARGIN, $this->y - 4, array_sum($widths), $height, 0.93);
        }

        foreach ($cells as $i => $cell) {
            $width = (float) $widths[$i];
            $this->drawText($x + 3, $this->y, $this->fit((string) $cell, $width - 6, $size), $size, $header ? 0.2 : 0.08);
            $x += $width;
        }

        $this->y -= $height;
        $this->drawLine(self::MARGIN, $this->y + 10, self::MARGIN + array_sum($widths), $this->y + 10);
    }

    private function fit(string $text, float $width, float $size): string
    {
        if ($this->measure($text, $size) <= $width) {
            return $text;
        }

        $ellipsis = '…';

        while ($text !== '' && $this->measure($text . $ellipsis, $size) > $width) {
            $text = mb_substr($text, 0, mb_strlen($text, 'UTF-8') - 1, 'UTF-8');
        }

        return $text . $ellipsis;
    }

    private function measure(string $text, float $size): float
    {
        $width = 0.0;

        foreach ($this->runs($text) as $run) {
            $width += $run['font']->textWidth($run['text'], $size);
        }

        return $width;
    }

    private function drawText(float $x, float $y, string $text, float $size, float $gray): void
    {
        foreach ($this->runs($text) as $run) {
            $hex = '';

            foreach ($run['font']->codepoints($run['text']) as $code) {
                $hex .= sprintf('%04X', $run['font']->gid($code));
            }

            if ($hex === '') {
                continue;
            }

            $this->draw .= sprintf(
                "BT /%s %.2F Tf %.3F g 1 0 0 1 %.2F %.2F Tm <%s> Tj ET\n",
                $run['name'],
                $size,
                $gray,
                $x,
                $y,
                $hex
            );
            $x += $run['font']->textWidth($run['text'], $size);
        }
    }

    /**
     * @return list<array{name: string, font: TrueTypeFont, text: string}>
     */
    private function runs(string $text): array
    {
        $runs    = [];
        $current = '';
        $font    = null;
        $name    = 'F1';

        foreach ($this->latin->codepoints($text) as $code) {
            $useEthiopic = ! $this->latin->has($code) && $this->ethiopic->has($code);
            $nextFont    = $useEthiopic ? $this->ethiopic : $this->latin;
            $nextName    = $useEthiopic ? 'F2' : 'F1';
            $char        = mb_convert_encoding(pack('N', $code), 'UTF-8', 'UCS-4BE');

            if ($font !== null && $nextName !== $name) {
                $runs[]  = ['name' => $name, 'font' => $font, 'text' => $current];
                $current = '';
            }

            $font    = $nextFont;
            $name    = $nextName;
            $current .= $char;
        }

        if ($font !== null && $current !== '') {
            $runs[] = ['name' => $name, 'font' => $font, 'text' => $current];
        }

        return $runs;
    }

    private function drawRect(float $x, float $y, float $w, float $h, float $gray): void
    {
        $this->draw .= sprintf("%.3F g %.2F %.2F %.2F %.2F re f 0 g\n", $gray, $x, $y, $w, $h);
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->draw .= sprintf("0.75 G 0.4 w %.2F %.2F m %.2F %.2F l S 0 G\n", $x1, $y1, $x2, $y2);
    }

    private function ensure(float $need): void
    {
        if ($this->y - $need < self::MARGIN) {
            $this->finishPage();
            $this->newPage();
        }
    }

    private function newPage(): void
    {
        $this->draw = '';
        $this->y    = self::PAGE_H - self::MARGIN;
    }

    private function finishPage(): void
    {
        $this->pages[] = $this->draw;
        $this->draw    = '';
    }

    private function assemble(): string
    {
        $objects   = [];
        $objects[] = '';
        $catalog   = 1;
        $pages     = 2;
        $font1     = 3;
        $font2     = 4;
        $cid1      = 5;
        $cid2      = 6;
        $desc1     = 7;
        $desc2     = 8;
        $file1     = 9;
        $file2     = 10;
        $uni1      = 11;
        $uni2      = 12;
        $next      = 13;
        $pageIds   = [];
        $contentIds = [];

        foreach ($this->pages as $content) {
            $pageIds[]    = $next++;
            $contentIds[] = $next++;
        }

        $kids = implode(' ', array_map(static fn (int $id): string => $id . ' 0 R', $pageIds));

        $objects[$catalog] = '<< /Type /Catalog /Pages ' . $pages . ' 0 R >>';
        $objects[$pages]   = '<< /Type /Pages /Kids [' . $kids . '] /Count ' . count($pageIds) . ' >>';
        $objects[$font1]   = $this->type0('DejaVuSans', $cid1, $uni1);
        $objects[$font2]   = $this->type0('AbyssinicaSIL', $cid2, $uni2);
        $objects[$cid1]    = $this->cidFont('DejaVuSans', $desc1, $this->latin);
        $objects[$cid2]    = $this->cidFont('AbyssinicaSIL', $desc2, $this->ethiopic);
        $objects[$desc1]   = $this->descriptor('DejaVuSans', $file1, $this->latin);
        $objects[$desc2]   = $this->descriptor('AbyssinicaSIL', $file2, $this->ethiopic);
        $objects[$file1]   = $this->stream($this->latin->data, '/Length1 ' . strlen($this->latin->data));
        $objects[$file2]   = $this->stream($this->ethiopic->data, '/Length1 ' . strlen($this->ethiopic->data));
        $objects[$uni1]    = $this->stream($this->toUnicode($this->latin));
        $objects[$uni2]    = $this->stream($this->toUnicode($this->ethiopic));

        foreach ($this->pages as $i => $content) {
            $objects[$pageIds[$i]] = sprintf(
                '<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 %d 0 R /F2 %d 0 R >> >> /Contents %d 0 R >>',
                $pages,
                self::PAGE_W,
                self::PAGE_H,
                $font1,
                $font2,
                $contentIds[$i]
            );
            $objects[$contentIds[$i]] = $this->stream($content);
        }

        $pdf    = "%PDF-1.4\n";
        $offset = [];
        $max    = $next - 1;

        for ($id = 1; $id <= $max; $id++) {
            $offset[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objects[$id] . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . ($max + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= $max; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offset[$id]);
        }

        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";

        return $pdf;
    }

    private function type0(string $name, int $cid, int $unicode): string
    {
        return '<< /Type /Font /Subtype /Type0 /BaseFont /' . $name . ' /Encoding /Identity-H /DescendantFonts [' . $cid . ' 0 R] /ToUnicode ' . $unicode . ' 0 R >>';
    }

    private function cidFont(string $name, int $descriptor, TrueTypeFont $font): string
    {
        $widths = [];

        for ($gid = 0; $gid < $font->numGlyphs; $gid++) {
            $widths[] = $font->pdfWidth($gid);
        }

        return '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /' . $name
            . ' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >>'
            . ' /FontDescriptor ' . $descriptor . ' 0 R /CIDToGIDMap /Identity /DW 1000 /W [0 [' . implode(' ', $widths) . ']] >>';
    }

    private function descriptor(string $name, int $file, TrueTypeFont $font): string
    {
        $scale = 1000 / max(1, $font->unitsPerEm);
        $bbox  = array_map(static fn (int $n): int => (int) round($n * $scale), $font->bbox);

        return '<< /Type /FontDescriptor /FontName /' . $name . ' /Flags 32 /FontBBox [' . implode(' ', $bbox) . ']'
            . ' /ItalicAngle 0 /Ascent ' . (int) round($font->ascent * $scale)
            . ' /Descent ' . (int) round($font->descent * $scale)
            . ' /CapHeight ' . (int) round($font->ascent * $scale)
            . ' /StemV 80 /FontFile2 ' . $file . ' 0 R >>';
    }

    private function stream(string $data, string $extra = ''): string
    {
        $dict = '<< /Length ' . strlen($data) . ($extra !== '' ? ' ' . $extra : '') . ' >>';

        return $dict . "\nstream\n" . $data . "\nendstream";
    }

    private function toUnicode(TrueTypeFont $font): string
    {
        $pairs = [];

        for ($gid = 1; $gid < $font->numGlyphs; $gid++) {
            $code = $font->unicodeFor($gid);

            if ($code < 1) {
                continue;
            }

            $pairs[] = sprintf('<%04X> <%s>', $gid, $this->utf16($code));
        }

        $chunks = array_chunk($pairs, 100);
        $cmap   = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n"
            . "/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n"
            . "/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n"
            . "1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";

        foreach ($chunks as $chunk) {
            $cmap .= count($chunk) . " beginbfchar\n" . implode("\n", $chunk) . "\nendbfchar\n";
        }

        return $cmap . "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend\n";
    }

    private function utf16(int $code): string
    {
        if ($code <= 0xFFFF) {
            return sprintf('%04X', $code);
        }

        $code -= 0x10000;

        return sprintf('%04X%04X', 0xD800 + ($code >> 10), 0xDC00 + ($code & 0x3FF));
    }
}
