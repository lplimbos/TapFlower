<?php

namespace App\Support;

/**
 * Minimal PDF writer: every page is one JPEG filling the whole page. Enough for print-ready
 * cards, with no dependency. An image used on several pages (the card front) is stored once.
 */
final class ImagePdf
{
    /** @var array<string, array{jpeg: string, w: int, h: int}> */
    private array $images = [];

    /** @var list<string> image key per page */
    private array $pages = [];

    public function __construct(private readonly float $widthMm, private readonly float $heightMm) {}

    public function addImage(string $key, string $jpeg): void
    {
        [$w, $h] = getimagesizefromstring($jpeg);
        $this->images[$key] = ['jpeg' => $jpeg, 'w' => $w, 'h' => $h];
    }

    public function addPage(string $imageKey): void
    {
        $this->pages[] = $imageKey;
    }

    public function output(): string
    {
        $w = sprintf('%.3F', $this->widthMm * 72 / 25.4);
        $h = sprintf('%.3F', $this->heightMm * 72 / 25.4);

        // 1 = catalog, 2 = page tree, then one object per image, then page + content per page.
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 2 => ''];
        $n = 2;

        $imageIds = [];
        foreach ($this->images as $key => $img) {
            $imageIds[$key] = ++$n;
            $objects[$n] = "<< /Type /XObject /Subtype /Image /Width {$img['w']} /Height {$img['h']} /ColorSpace /DeviceRGB"
                .' /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($img['jpeg']).' >>'
                ."\nstream\n{$img['jpeg']}\nendstream";
        }

        $kids = [];
        foreach ($this->pages as $key) {
            $page = ++$n;
            $content = ++$n;
            $draw = "q {$w} 0 0 {$h} 0 0 cm /Im Do Q";
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$w} {$h}]"
                ." /Resources << /XObject << /Im {$imageIds[$key]} 0 R >> >> /Contents {$content} 0 R >>";
            $objects[$content] = '<< /Length '.strlen($draw)." >>\nstream\n{$draw}\nendstream";
            $kids[] = "{$page} 0 R";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach (array_keys($objects) as $id) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
