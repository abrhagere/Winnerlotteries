<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Excel, CSV, and PDF files for the desk ticket report.
 */
final class ReportExport
{
    /**
     * @param array<string, mixed> $report
     */
    public function csv(array $report): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Winner Lottery ticket report', (string) $report['generated_at']]);
        fputcsv($handle, []);
        fputcsv($handle, ['Figure', 'Count', 'Amount (ETB)']);
        $totals = $report['totals'];
        fputcsv($handle, ['Unsold tickets', $totals['unsold'], $totals['unsold_value']]);
        fputcsv($handle, ['Pending tickets', $totals['pending'], $totals['pending_value']]);
        fputcsv($handle, ['Sold tickets', $totals['sold'], $totals['earned']]);
        fputcsv($handle, ['Approved using FT', $totals['ft_approved'], $totals['ft_earned']]);
        fputcsv($handle, ['Money earned', $totals['sold'], $totals['earned']]);
        fputcsv($handle, []);
        fputcsv($handle, ['Pattern', 'Digits', 'Price', 'Unsold', 'Pending', 'Sold', 'Approved using FT', 'Earned (ETB)']);

        foreach ($report['patterns'] as $pattern) {
            fputcsv($handle, [
                $pattern['pattern'],
                $pattern['digits'],
                $pattern['price'],
                $pattern['unsold'],
                $pattern['pending'],
                $pattern['sold'],
                $pattern['ft_approved'],
                $pattern['earned'],
            ]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Ticket', 'Pattern', 'Status', 'Buyer', 'Phone', 'Price (ETB)', 'FT', 'Sender', 'Paid on', 'Submitted', 'Approved']);

        foreach ($report['tickets'] as $ticket) {
            fputcsv($handle, [
                ticket_no((string) $ticket['number']),
                $ticket['pattern'],
                $this->statusLabel((string) $ticket['status']),
                $ticket['buyer_name'],
                $ticket['buyer_phone'],
                $ticket['price'],
                $ticket['ft'],
                $ticket['sender_name'] ?? '',
                $ticket['paid_on'] ?? '',
                $ticket['bought_at'],
                $ticket['approved_at'],
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return is_string($csv) ? $csv : '';
    }

    /**
     * @param array<string, mixed> $report
     */
    public function xlsx(array $report): string
    {
        $totals = $report['totals'];
        $summary = [
            ['Winner Lottery ticket report', (string) $report['generated_at']],
            [],
            ['Figure', 'Count', 'Amount (ETB)'],
            ['Unsold tickets', $totals['unsold'], $totals['unsold_value']],
            ['Pending tickets', $totals['pending'], $totals['pending_value']],
            ['Sold tickets', $totals['sold'], $totals['earned']],
            ['Approved using FT', $totals['ft_approved'], $totals['ft_earned']],
            ['Money earned', $totals['sold'], $totals['earned']],
        ];

        $patterns = [['Pattern', 'Digits', 'Price', 'Unsold', 'Pending', 'Sold', 'Approved using FT', 'Earned (ETB)']];

        foreach ($report['patterns'] as $pattern) {
            $patterns[] = [
                $pattern['pattern'],
                $pattern['digits'],
                $pattern['price'],
                $pattern['unsold'],
                $pattern['pending'],
                $pattern['sold'],
                $pattern['ft_approved'],
                $pattern['earned'],
            ];
        }

        $tickets = [['Ticket', 'Pattern', 'Status', 'Buyer', 'Phone', 'Price (ETB)', 'FT', 'Sender', 'Paid on', 'Submitted', 'Approved']];

        foreach ($report['tickets'] as $ticket) {
            $tickets[] = [
                ticket_no((string) $ticket['number']),
                $ticket['pattern'],
                $this->statusLabel((string) $ticket['status']),
                (string) ($ticket['buyer_name'] ?? ''),
                (string) ($ticket['buyer_phone'] ?? ''),
                $ticket['price'],
                (string) $ticket['ft'],
                (string) ($ticket['sender_name'] ?? ''),
                (string) ($ticket['paid_on'] ?? ''),
                (string) ($ticket['bought_at'] ?? ''),
                (string) ($ticket['approved_at'] ?? ''),
            ];
        }

        $sheets = [
            'Summary'  => $summary,
            'Patterns' => $patterns,
            'Tickets'  => $tickets,
        ];

        $files = [
            '[Content_Types].xml'        => $this->contentTypes(count($sheets)),
            '_rels/.rels'                => $this->rootRels(),
            'xl/workbook.xml'            => $this->workbook(array_keys($sheets)),
            'xl/_rels/workbook.xml.rels' => $this->workbookRels(count($sheets)),
            'xl/styles.xml'              => $this->styles(),
        ];

        $index = 1;

        foreach ($sheets as $rows) {
            $files['xl/worksheets/sheet' . $index . '.xml'] = $this->sheet($rows);
            $index++;
        }

        return $this->zip($files);
    }

    /**
     * @param array<string, mixed> $report
     */
    public function pdf(array $report): string
    {
        return (new PdfReport())->build($report);
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            'available' => 'Unsold',
            'pending'   => 'Pending',
            'ready'     => 'Sold',
            default     => $status,
        };
    }

    /**
     * @param list<list<mixed>> $rows
     */
    private function sheet(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $r => $row) {
            $xml .= '<row r="' . ($r + 1) . '">';

            foreach ($row as $c => $value) {
                $cell = $this->column($c) . ($r + 1);

                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="' . $cell . '"><v>' . $value . '</v></c>';
                    continue;
                }

                $xml .= '<c r="' . $cell . '" t="inlineStr"><is><t>' . $this->xml((string) $value) . '</t></is></c>';
            }

            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    private function column(int $index): string
    {
        $name = '';
        $index++;

        while ($index > 0) {
            $index--;
            $name  = chr(65 + ($index % 26)) . $name;
            $index = intdiv($index, 26);
        }

        return $name;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypes(int $sheets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        for ($i = 1; $i <= $sheets; $i++) {
            $xml .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $xml . '</Types>';
    }

    private function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    /**
     * @param list<string> $names
     */
    private function workbook(array $names): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';

        foreach ($names as $i => $name) {
            $xml .= '<sheet name="' . $this->xml($name) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
        }

        return $xml . '</sheets></workbook>';
    }

    private function workbookRels(int $sheets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        for ($i = 1; $i <= $sheets; $i++) {
            $xml .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }

        $xml .= '<Relationship Id="rId' . ($sheets + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return $xml . '</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="1"><xf/></cellXfs>'
            . '</styleSheet>';
    }

    /**
     * @param array<string, string> $files
     */
    private function zip(array $files): string
    {
        $local   = '';
        $central = '';
        $offset  = 0;

        foreach ($files as $name => $data) {
            $crc     = crc32($data) & 0xFFFFFFFF;
            $length  = strlen($data);
            $nameLen = strlen($name);
            $header  = pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 0, 0, 0, $crc, $length, $length, $nameLen, 0);
            $local  .= $header . $name . $data;
            $central .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                0,
                0,
                0,
                $crc,
                $length,
                $length,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;
            $offset += strlen($header) + $nameLen + $length;
        }

        $end = pack('VvvvvVVv', 0x06054B50, 0, 0, count($files), count($files), strlen($central), strlen($local), 0);

        return $local . $central . $end;
    }
}
