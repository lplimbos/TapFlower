<?php

namespace App\Services;

use App\Models\Card;
use App\Support\CardCode;
use App\Support\CardTemplate;
use App\Support\ImagePdf;
use App\Support\QrCode;
use GdImage;
use Illuminate\Support\Collection;
use RuntimeException;

/** Draws finished cards from a restaurant's CardTemplate: previews and the print-shop PDF. */
class CardArt
{
    /** White modules kept around the QR inside its box. */
    private const QUIET = 2;

    /** The back of one card: art + waiter name + QR + printed code. */
    public function back(CardTemplate $template, string $name, string $code): GdImage
    {
        $img = $this->load($template->back);
        [$w, $h] = [imagesx($img), imagesy($img)];

        $this->qr($img, $template->fields['qr'], CardCode::qrUrl($code), $w, $h);
        $this->text($img, $template->fields['name'], $name, $w, $h);
        $this->text($img, $template->fields['code'], $code, $w, $h);

        return $img;
    }

    /**
     * Print-ready PDF: front, back, front, back… in the order given.
     *
     * @param  Collection<int, Card>  $cards  each with its waiter
     */
    public function pdf(CardTemplate $template, Collection $cards): string
    {
        $pdf = new ImagePdf($template->widthMm, $template->heightMm());
        $pdf->addImage('front', $this->jpeg($this->load($template->front)));

        foreach ($cards as $card) {
            $pdf->addImage($card->code, $this->jpeg($this->back($template, $card->waiter->name, $card->code)));
            $pdf->addPage('front');
            $pdf->addPage($card->code);
        }

        return $pdf->output();
    }

    public function jpeg(GdImage $img, ?int $maxWidth = null): string
    {
        if ($maxWidth && imagesx($img) > $maxWidth) {
            $img = imagescale($img, $maxWidth, -1, IMG_BICUBIC);
        }
        ob_start();
        imagejpeg($img, null, 93);

        return (string) ob_get_clean();
    }

    private function load(string $path): GdImage
    {
        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (! $img) {
            throw new RuntimeException('No se pudo leer el arte de la tarjeta.');
        }
        imagepalettetotruecolor($img);

        return $img;
    }

    /** One line in its box, shrunk if it's wider than the box. $f['h'] is the text size. */
    private function text(GdImage $img, array $f, string $text, int $w, int $h): void
    {
        $font = CardTemplate::fontPath($f['font']);
        $size = $f['h'] * $h * 0.75; // GD sizes are points at 96 dpi: 1 px = 0.75
        $maxWidth = $f['w'] * $w;

        $box = imagettfbbox($size, 0, $font, $text);
        $width = $box[2] - $box[0];
        if ($width > $maxWidth) {
            $size *= $maxWidth / $width;
            $box = imagettfbbox($size, 0, $font, $text);
            $width = $box[2] - $box[0];
        }

        $x = $f['x'] * $w + (($f['align'] ?? 'center') === 'center' ? ($maxWidth - $width) / 2 : 0) - $box[0];
        $baseline = ($f['y'] + 0.78 * $f['h']) * $h;
        [$r, $g, $b] = sscanf($f['color'], '#%02x%02x%02x');

        imagettftext($img, $size, 0, (int) round($x), (int) round($baseline), imagecolorallocate($img, $r, $g, $b), $font, $text);
    }

    /** A rounded white square with the QR inside: always black on white, whatever the art. */
    private function qr(GdImage $img, array $f, string $url, int $w, int $h): void
    {
        $side = (int) round($f['w'] * $w);
        $left = (int) round($f['x'] * $w);
        $top = (int) round($f['y'] * $h);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);

        $r = (int) round($side * 0.05);
        imagefilledrectangle($img, $left + $r, $top, $left + $side - $r - 1, $top + $side - 1, $white);
        imagefilledrectangle($img, $left, $top + $r, $left + $side - 1, $top + $side - $r - 1, $white);
        foreach ([[$r, $r], [$side - $r - 1, $r], [$r, $side - $r - 1], [$side - $r - 1, $side - $r - 1]] as [$cx, $cy]) {
            imagefilledellipse($img, $left + $cx, $top + $cy, 2 * $r, 2 * $r, $white);
        }

        $qr = QrCode::encode($url, 'Q');
        $module = $side / ($qr->size + 2 * self::QUIET);
        for ($y = 0; $y < $qr->size; $y++) {
            for ($x = 0; $x < $qr->size; $x++) {
                if ($qr->isDark($x, $y)) {
                    imagefilledrectangle(
                        $img,
                        $left + (int) round(($x + self::QUIET) * $module),
                        $top + (int) round(($y + self::QUIET) * $module),
                        $left + (int) round(($x + self::QUIET + 1) * $module) - 1,
                        $top + (int) round(($y + self::QUIET + 1) * $module) - 1,
                        $black,
                    );
                }
            }
        }
    }
}
