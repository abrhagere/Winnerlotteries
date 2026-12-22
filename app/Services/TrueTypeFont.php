<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Minimal TrueType reader for embedding a desk-report PDF.
 */
final class TrueTypeFont
{
    public readonly string $data;

    public readonly int $unitsPerEm;

    public readonly int $ascent;

    public readonly int $descent;

    /** @var array{0: int, 1: int, 2: int, 3: int} */
    public readonly array $bbox;

    public readonly int $numGlyphs;

    /** @var array<int, int> */
    private array $cmap = [];

    /** @var array<int, int> */
    private array $advances = [];

    /** @var array<int, int> */
    private array $gidToUnicode = [];

    public function __construct(string $path)
    {
        $data = @file_get_contents($path);

        if (! is_string($data) || strlen($data) < 12) {
            throw new RuntimeException('The report font could not be read.');
        }

        $this->data = $data;
        $tables     = $this->tables();

        foreach (['head', 'hhea', 'maxp', 'hmtx', 'cmap'] as $need) {
            if (! isset($tables[$need])) {
                throw new RuntimeException('The report font is missing ' . $need . '.');
            }
        }

        $head = $tables['head']['offset'];
        $hhea = $tables['hhea']['offset'];
        $maxp = $tables['maxp']['offset'];

        $this->unitsPerEm = $this->u16($head + 18);
        $this->bbox       = [
            $this->i16($head + 36),
            $this->i16($head + 38),
            $this->i16($head + 40),
            $this->i16($head + 42),
        ];
        $this->ascent           = $this->i16($hhea + 4);
        $this->descent          = $this->i16($hhea + 6);
        $this->numGlyphs        = $this->u16($maxp + 4);
        $numberOfHMetrics       = $this->u16($hhea + 34);
        $this->advances         = $this->readAdvances($tables['hmtx']['offset'], $numberOfHMetrics);
        $this->cmap             = $this->readCmap($tables['cmap']['offset']);

        foreach ($this->cmap as $code => $gid) {
            if (! isset($this->gidToUnicode[$gid])) {
                $this->gidToUnicode[$gid] = $code;
            }
        }
    }

    public function gid(int $codepoint): int
    {
        return $this->cmap[$codepoint] ?? 0;
    }

    public function has(int $codepoint): bool
    {
        return isset($this->cmap[$codepoint]);
    }

    public function advance(int $gid): int
    {
        return $this->advances[$gid] ?? ($this->advances[0] ?? 0);
    }

    public function unicodeFor(int $gid): int
    {
        return $this->gidToUnicode[$gid] ?? 0;
    }

    public function pdfWidth(int $gid): int
    {
        if ($this->unitsPerEm < 1) {
            return 0;
        }

        return (int) round($this->advance($gid) * 1000 / $this->unitsPerEm);
    }

    public function textWidth(string $text, float $size): float
    {
        $width = 0.0;

        foreach ($this->codepoints($text) as $code) {
            $width += $this->pdfWidth($this->gid($code)) * $size / 1000;
        }

        return $width;
    }

    /**
     * @return list<int>
     */
    public function codepoints(string $text): array
    {
        $codes = [];
        $len   = mb_strlen($text, 'UTF-8');

        for ($i = 0; $i < $len; $i++) {
            $char = mb_substr($text, $i, 1, 'UTF-8');
            $utf  = mb_convert_encoding($char, 'UCS-4BE', 'UTF-8');
            $codes[] = unpack('N', $utf)[1];
        }

        return $codes;
    }

    /**
     * @return array<string, array{offset: int, length: int}>
     */
    private function tables(): array
    {
        $count  = $this->u16(4);
        $tables = [];

        for ($i = 0; $i < $count; $i++) {
            $entry  = 12 + ($i * 16);
            $tag    = substr($this->data, $entry, 4);
            $tables[$tag] = [
                'offset' => $this->u32($entry + 8),
                'length' => $this->u32($entry + 12),
            ];
        }

        return $tables;
    }

    /**
     * @return array<int, int>
     */
    private function readAdvances(int $offset, int $numberOfHMetrics): array
    {
        $advances = [];
        $last     = 0;

        for ($gid = 0; $gid < $this->numGlyphs; $gid++) {
            if ($gid < $numberOfHMetrics) {
                $last = $this->u16($offset + ($gid * 4));
            }

            $advances[$gid] = $last;
        }

        return $advances;
    }

    /**
     * @return array<int, int>
     */
    private function readCmap(int $offset): array
    {
        $count   = $this->u16($offset + 2);
        $chosen  = null;
        $best    = -1;

        for ($i = 0; $i < $count; $i++) {
            $rec      = $offset + 4 + ($i * 8);
            $platform = $this->u16($rec);
            $encoding = $this->u16($rec + 2);
            $sub      = $offset + $this->u32($rec + 4);
            $format   = $this->u16($sub);
            $score    = 0;

            if ($platform === 3 && $encoding === 10 && $format === 12) {
                $score = 4;
            } elseif ($platform === 3 && $encoding === 1 && $format === 4) {
                $score = 3;
            } elseif ($platform === 0 && in_array($format, [4, 12], true)) {
                $score = 2;
            } elseif (in_array($format, [4, 12], true)) {
                $score = 1;
            }

            if ($score > $best) {
                $best   = $score;
                $chosen = $sub;
            }
        }

        if ($chosen === null) {
            return [];
        }

        return $this->u16($chosen) === 12 ? $this->cmap12($chosen) : $this->cmap4($chosen);
    }

    /**
     * @return array<int, int>
     */
    private function cmap4(int $offset): array
    {
        $segCount = intdiv($this->u16($offset + 6), 2);
        $endAt    = $offset + 14;
        $startAt  = $endAt + ($segCount * 2) + 2;
        $deltaAt  = $startAt + ($segCount * 2);
        $rangeAt  = $deltaAt + ($segCount * 2);
        $map      = [];

        for ($i = 0; $i < $segCount; $i++) {
            $end   = $this->u16($endAt + ($i * 2));
            $start = $this->u16($startAt + ($i * 2));
            $delta = $this->i16($deltaAt + ($i * 2));
            $range = $this->u16($rangeAt + ($i * 2));

            if ($start === 0xFFFF) {
                continue;
            }

            for ($code = $start; $code <= $end; $code++) {
                if ($range === 0) {
                    $gid = ($code + $delta) & 0xFFFF;
                } else {
                    $glyphAt = $rangeAt + ($i * 2) + $range + (($code - $start) * 2);
                    $gid     = $this->u16($glyphAt);

                    if ($gid !== 0) {
                        $gid = ($gid + $delta) & 0xFFFF;
                    }
                }

                if ($gid !== 0) {
                    $map[$code] = $gid;
                }
            }
        }

        return $map;
    }

    /**
     * @return array<int, int>
     */
    private function cmap12(int $offset): array
    {
        $groups = $this->u32($offset + 12);
        $map    = [];

        for ($i = 0; $i < $groups; $i++) {
            $at    = $offset + 16 + ($i * 12);
            $start = $this->u32($at);
            $end   = $this->u32($at + 4);
            $gid   = $this->u32($at + 8);

            for ($code = $start; $code <= $end; $code++) {
                $map[$code] = $gid + ($code - $start);
            }
        }

        return $map;
    }

    private function u16(int $offset): int
    {
        return unpack('n', substr($this->data, $offset, 2))[1];
    }

    private function i16(int $offset): int
    {
        $value = $this->u16($offset);

        return $value >= 0x8000 ? $value - 0x10000 : $value;
    }

    private function u32(int $offset): int
    {
        return unpack('N', substr($this->data, $offset, 4))[1];
    }
}
