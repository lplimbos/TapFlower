<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Minimal QR code encoder (ISO/IEC 18004), byte mode, versions 1–10, SVG output.
 *
 * Kept dependency-free on purpose: the card URLs are short (~45 bytes), so this
 * covers everything TapFlower prints. Algorithm follows Project Nayuki's
 * reference implementation (MIT).
 */
final class QrCode
{
    /** Error-correction levels => format bits. */
    private const ECL_BITS = ['L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2];

    /**
     * Per version, per level: [ec codewords per block, blocks in group 1, data cw per group-1 block,
     * blocks in group 2, data cw per group-2 block].
     */
    private const BLOCKS = [
        1 => ['L' => [7, 1, 19, 0, 0], 'M' => [10, 1, 16, 0, 0], 'Q' => [13, 1, 13, 0, 0], 'H' => [17, 1, 9, 0, 0]],
        2 => ['L' => [10, 1, 34, 0, 0], 'M' => [16, 1, 28, 0, 0], 'Q' => [22, 1, 22, 0, 0], 'H' => [28, 1, 16, 0, 0]],
        3 => ['L' => [15, 1, 55, 0, 0], 'M' => [26, 1, 44, 0, 0], 'Q' => [18, 2, 17, 0, 0], 'H' => [22, 2, 13, 0, 0]],
        4 => ['L' => [20, 1, 80, 0, 0], 'M' => [18, 2, 32, 0, 0], 'Q' => [26, 2, 24, 0, 0], 'H' => [16, 4, 9, 0, 0]],
        5 => ['L' => [26, 1, 108, 0, 0], 'M' => [24, 2, 43, 0, 0], 'Q' => [18, 2, 15, 2, 16], 'H' => [22, 2, 11, 2, 12]],
        6 => ['L' => [18, 2, 68, 0, 0], 'M' => [16, 4, 27, 0, 0], 'Q' => [24, 4, 19, 0, 0], 'H' => [28, 4, 15, 0, 0]],
        7 => ['L' => [20, 2, 78, 0, 0], 'M' => [18, 4, 31, 0, 0], 'Q' => [18, 2, 14, 4, 15], 'H' => [26, 4, 13, 1, 14]],
        8 => ['L' => [24, 2, 97, 0, 0], 'M' => [22, 2, 38, 2, 39], 'Q' => [22, 4, 18, 2, 19], 'H' => [26, 4, 14, 2, 15]],
        9 => ['L' => [30, 2, 116, 0, 0], 'M' => [22, 3, 36, 2, 37], 'Q' => [20, 4, 16, 4, 17], 'H' => [24, 4, 12, 4, 13]],
        10 => ['L' => [18, 2, 68, 2, 69], 'M' => [26, 4, 43, 1, 44], 'Q' => [24, 6, 19, 2, 20], 'H' => [28, 6, 15, 2, 16]],
    ];

    private const ALIGNMENT = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30],
        6 => [6, 34], 7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
    ];

    public readonly int $version;
    public readonly int $size;

    /** @var array<int, array<int, bool>> [y][x] */
    private array $modules = [];

    /** @var array<int, array<int, bool>> [y][x] */
    private array $isFunction = [];

    private function __construct(string $data, private readonly string $ecl, ?int $mask)
    {
        $len = strlen($data);
        $version = null;
        foreach (self::BLOCKS as $v => $levels) {
            $countBits = $v < 10 ? 8 : 16;
            if (4 + $countBits + 8 * $len <= self::dataCodewords($v, $ecl) * 8) {
                $version = $v;
                break;
            }
        }
        if ($version === null) {
            throw new InvalidArgumentException("Data too long for QR version 10-{$ecl} ({$len} bytes).");
        }

        $this->version = $version;
        $this->size = $version * 4 + 17;
        $row = array_fill(0, $this->size, false);
        $this->modules = array_fill(0, $this->size, $row);
        $this->isFunction = array_fill(0, $this->size, $row);

        $this->drawFunctionPatterns();
        $this->drawCodewords($this->addEccAndInterleave($this->encodeData($data)));

        if ($mask === null) {
            $best = PHP_INT_MAX;
            for ($m = 0; $m < 8; $m++) {
                $this->applyMask($m);
                $this->drawFormatBits($m);
                $penalty = $this->penalty();
                if ($penalty < $best) {
                    $best = $penalty;
                    $mask = $m;
                }
                $this->applyMask($m); // XOR undoes it
            }
        }
        $this->applyMask($mask);
        $this->drawFormatBits($mask);
    }

    /** Encode bytes. $ecl is L, M, Q or H. Pass $mask (0–7) only to force one (tests). */
    public static function encode(string $data, string $ecl = 'M', ?int $mask = null): self
    {
        if (! isset(self::ECL_BITS[$ecl])) {
            throw new InvalidArgumentException("Unknown error-correction level {$ecl}.");
        }
        if ($mask !== null && ($mask < 0 || $mask > 7)) {
            throw new InvalidArgumentException('Mask must be 0–7.');
        }

        return new self($data, $ecl, $mask);
    }

    public function isDark(int $x, int $y): bool
    {
        return $this->modules[$y][$x];
    }

    /**
     * SVG with a quiet zone. Size is in modules via viewBox; set physical size on the element
     * (e.g. width="20mm") or leave it to the print layout.
     */
    public function toSvg(int $quietZone = 4, string $dark = '#000', string $light = '#fff', ?string $width = null): string
    {
        $dim = $this->size + 2 * $quietZone;
        $path = '';
        for ($y = 0; $y < $this->size; $y++) {
            $x = 0;
            while ($x < $this->size) {
                if (! $this->modules[$y][$x]) {
                    $x++;
                    continue;
                }
                $start = $x;
                while ($x < $this->size && $this->modules[$y][$x]) {
                    $x++;
                }
                $path .= sprintf('M%d %dh%dv1h-%dz', $start + $quietZone, $y + $quietZone, $x - $start, $x - $start);
            }
        }
        $size = $width !== null ? sprintf(' width="%1$s" height="%1$s"', htmlspecialchars($width, ENT_XML1)) : '';

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d"%2$s shape-rendering="crispEdges">'
            .'<rect width="%1$d" height="%1$d" fill="%3$s"/><path fill="%4$s" d="%5$s"/></svg>',
            $dim, $size, htmlspecialchars($light, ENT_XML1), htmlspecialchars($dark, ENT_XML1), $path
        );
    }

    // ---- Encoding -------------------------------------------------------------------------

    private static function dataCodewords(int $version, string $ecl): int
    {
        [, $b1, $d1, $b2, $d2] = self::BLOCKS[$version][$ecl];

        return $b1 * $d1 + $b2 * $d2;
    }

    /** @return list<int> data codewords, padded to capacity */
    private function encodeData(string $data): array
    {
        $bits = [];
        $append = function (int $value, int $count) use (&$bits): void {
            for ($i = $count - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };

        $append(0b0100, 4); // byte mode
        $append(strlen($data), $this->version < 10 ? 8 : 16);
        foreach (unpack('C*', $data) ?: [] as $byte) {
            $append($byte, 8);
        }

        $capacity = self::dataCodewords($this->version, $this->ecl) * 8;
        $append(0, min(4, $capacity - count($bits)));
        $append(0, (8 - count($bits) % 8) % 8);
        for ($pad = 0xEC; count($bits) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $append($pad, 8);
        }

        $bytes = [];
        foreach (array_chunk($bits, 8) as $chunk) {
            $bytes[] = (int) bindec(implode('', $chunk));
        }

        return $bytes;
    }

    /** @param list<int> $data @return list<int> */
    private function addEccAndInterleave(array $data): array
    {
        [$ecLen, $b1, $d1, $b2, $d2] = self::BLOCKS[$this->version][$this->ecl];
        $divisor = self::rsDivisor($ecLen);

        $blocks = [];
        $eccs = [];
        $offset = 0;
        foreach (array_merge(array_fill(0, $b1, $d1), array_fill(0, $b2, $d2)) as $len) {
            $block = array_slice($data, $offset, $len);
            $offset += $len;
            $blocks[] = $block;
            $eccs[] = self::rsRemainder($block, $divisor);
        }

        $result = [];
        $maxData = max($d1, $d2);
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as $block) {
                if ($i < count($block)) {
                    $result[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecLen; $i++) {
            foreach ($eccs as $ecc) {
                $result[] = $ecc[$i];
            }
        }

        return $result;
    }

    /** @return list<int> */
    private static function rsDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMul($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMul($root, 0x02);
        }

        return $result;
    }

    /** @param list<int> $data @param list<int> $divisor @return list<int> */
    private static function rsRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coef) {
                $result[$i] ^= self::gfMul($coef, $factor);
            }
        }

        return $result;
    }

    private static function gfMul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    // ---- Module placement -----------------------------------------------------------------

    private function set(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    private function drawFunctionPatterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }

        foreach ([[3, 3], [$this->size - 4, 3], [3, $this->size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x < $this->size && $y >= 0 && $y < $this->size) {
                        $dist = max(abs($dx), abs($dy));
                        $this->set($x, $y, $dist !== 2 && $dist !== 4);
                    }
                }
            }
        }

        $pos = self::ALIGNMENT[$this->version];
        $n = count($pos);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($pos[$i] + $dx, $pos[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }

        $this->drawFormatBits(0); // reserve; real bits drawn after masking

        if ($this->version >= 7) {
            $rem = $this->version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($this->version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $this->size - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, $bit);
                $this->set($b, $a, $bit);
            }
        }
    }

    private function drawFormatBits(int $mask): void
    {
        $data = (self::ECL_BITS[$this->ecl] << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn (int $i): bool => (($bits >> $i) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $bit($i));
        }
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $bit($i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->set($this->size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $this->size - 15 + $i, $bit($i));
        }
        $this->set(8, $this->size - 8, true); // dark module
    }

    /** @param list<int> $codewords */
    private function drawCodewords(array $codewords): void
    {
        $total = count($codewords) * 8;
        $i = 0;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $this->size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $this->size - 1 - $vert : $vert;
                    if (! $this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($codewords[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                    // Remaining modules (remainder bits) stay light.
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                if ($this->isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    7 => (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0,
                };
                if ($invert) {
                    $this->modules[$y][$x] = ! $this->modules[$y][$x];
                }
            }
        }
    }

    /** Standard mask penalty (rules N1–N4). */
    private function penalty(): int
    {
        $n = $this->size;
        $score = 0;
        $lines = [];
        for ($y = 0; $y < $n; $y++) {
            $row = '';
            $col = '';
            for ($x = 0; $x < $n; $x++) {
                $row .= $this->modules[$y][$x] ? '1' : '0';
                $col .= $this->modules[$x][$y] ? '1' : '0';
            }
            $lines[] = $row;
            $lines[] = $col;
        }

        foreach ($lines as $line) {
            // N1: runs of 5+ same-color modules.
            preg_match_all('/0{5,}|1{5,}/', $line, $m);
            foreach ($m[0] as $run) {
                $score += 3 + strlen($run) - 5;
            }
            // N3: finder-like patterns, with light padding as the quiet zone.
            $padded = '0000'.$line.'0000';
            $score += 40 * (substr_count($padded, '10111010000') + substr_count($padded, '00001011101'));
        }

        // N2: 2x2 blocks of the same color.
        $dark = 0;
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                $c = $this->modules[$y][$x];
                $dark += $c ? 1 : 0;
                if ($x < $n - 1 && $y < $n - 1
                    && $c === $this->modules[$y][$x + 1]
                    && $c === $this->modules[$y + 1][$x]
                    && $c === $this->modules[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }

        // N4: balance of dark modules.
        $total = $n * $n;
        $k = (int) ceil(abs($dark * 20 - $total * 10) / $total) - 1;

        return $score + max(0, $k) * 10;
    }
}
