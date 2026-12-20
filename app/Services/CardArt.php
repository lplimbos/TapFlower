<?php

namespace App\Services;

use App\Models\Card;
use App\Support\CardCode;
use App\Support\CardTemplate;
use App\Support\ImagePdf;
use App\Support\ImagePptx;
use App\Support\QrCode;
use GdImage;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Draws finished cards from a restaurant's CardTemplate: previews, the print-shop PDF and the
 * editable PowerPoint file. Both files are the printed card size (CardTemplate::LONG_MM × SHORT_MM).
 */
class CardArt
{
    /** White modules kept around the QR inside its box. */
    private const QUIET = 2;

    /** The QR picture in the PowerPoint file, in pixels per mm (about 600 dpi). */
    private const QR_PX_PER_MM = 24;

    /** The back of one card as printed: art + waiter name + QR + printed code, cut to the card. */
    public function back(CardTemplate $template, string $name, string $code): GdImage
    {
        $img = $this->load($template->back);
        [$w, $h] = [imagesx($img), imagesy($img)];

        $this->qr($img, $template->fields['qr'], CardCode::qrUrl($code), $w, $h);
        $this->text($img, $template->fields['name'], $name, $w, $h);
        $this->text($img, $template->fields['code'], $code, $w, $h);

        return $this->fit($template, $img);
    }

    /** The front as printed, cut to the card. */
    public function front(CardTemplate $template): GdImage
    {
        return $this->fit($template, $this->load($template->front));
    }

    /** The blank back art, whole (the position editor shows what gets cut off). */
    public function art(CardTemplate $template): GdImage
    {
        return $this->load($template->back);
    }

    /**
     * Print-ready PDF: front, back, front, back… in the order given.
     *
     * @param  Collection<int, Card>  $cards  each with its waiter
     */
    public function pdf(CardTemplate $template, Collection $cards): string
    {
        $pdf = new ImagePdf($template->widthMm(), $template->heightMm());
        $pdf->addImage('front', $this->jpeg($this->front($template)));

        foreach ($cards as $card) {
            $pdf->addImage($card->code, $this->jpeg($this->back($template, $card->waiter->name, $card->code)));
            $pdf->addPage('front');
            $pdf->addPage($card->code);
        }

        return $pdf->output();
    }

    /**
     * Editable PowerPoint file in the same order as the PDF: one slide per side, the slide being
     * the card. On each back the art is a picture and the name, QR and code are separate
     * objects (two text boxes and a picture) that can be moved, retyped or restyled.
     *
     * @param  Collection<int, Card>  $cards  each with its waiter
     */
    public function pptx(CardTemplate $template, Collection $cards): string
    {
        [$wMm, $hMm] = [$template->widthMm(), $template->heightMm()];
        $pptx = new ImagePptx($wMm, $hMm);
        $pptx->addImage('front', $this->jpeg($this->front($template)), 'jpeg');
        $pptx->addImage('back', $this->jpeg($this->fit($template, $this->load($template->back))), 'jpeg');

        [$artW, $artH] = $template->artSize();
        [$cropX, $cropY] = $template->crop();
        $mmX = $wMm / ((1 - 2 * $cropX) * $artW); // mm per art pixel
        $mmY = $hMm / ((1 - 2 * $cropY) * $artH);

        $q = $template->fields['qr'];
        [$qx, $qy] = $template->toCard($q['x'], $q['y']);
        $qrSide = $q['w'] * $artW * $mmX;

        foreach ($cards as $card) {
            $pptx->addImage("qr-{$card->code}", $this->qrPng(CardCode::qrUrl($card->code), (int) round($qrSide * self::QR_PX_PER_MM)), 'png');

            $pptx->addSlide('Frente', [
                ['type' => 'picture', 'name' => 'Frente', 'image' => 'front', 'x' => 0, 'y' => 0, 'w' => $wMm, 'h' => $hMm],
            ]);
            $pptx->addSlide('Reverso '.$card->code, [
                ['type' => 'picture', 'name' => 'Arte del reverso', 'image' => 'back', 'x' => 0, 'y' => 0, 'w' => $wMm, 'h' => $hMm],
                ['type' => 'picture', 'name' => 'QR '.$card->code, 'image' => "qr-{$card->code}", 'x' => $qx * $wMm, 'y' => $qy * $hMm, 'w' => $qrSide, 'h' => $qrSide],
                $this->textBox($template, 'name', 'Nombre', $card->waiter->name, $artW, $artH, $mmX, $mmY),
                $this->textBox($template, 'code', 'Código', $card->code, $artW, $artH, $mmX, $mmY),
            ]);
        }

        return $pptx->output();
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

    /** Cut the art to the card's proportions, keeping its centre (CardTemplate::crop()). */
    private function fit(CardTemplate $template, GdImage $img): GdImage
    {
        [$cx, $cy] = $template->crop();
        [$w, $h] = [imagesx($img), imagesy($img)];
        $left = (int) round($cx * $w);
        $top = (int) round($cy * $h);
        if ($left === 0 && $top === 0) {
            return $img;
        }

        return imagecrop($img, ['x' => $left, 'y' => $top, 'width' => $w - 2 * $left, 'height' => $h - 2 * $top]) ?: $img;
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

    /**
     * One line in its box, the size the printed card uses ($f['h'] is the text size, shrunk if
     * the text is wider than the box).
     *
     * @return array{0: float, 1: float, 2: float} GD size in points, text width in px, bbox left
     */
    private function measure(array $f, string $text, int $w, int $h): array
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

        return [$size, $width, $box[0]];
    }

    private function text(GdImage $img, array $f, string $text, int $w, int $h): void
    {
        [$size, $width, $left] = $this->measure($f, $text, $w, $h);
        $maxWidth = $f['w'] * $w;

        $x = $f['x'] * $w + (($f['align'] ?? 'center') === 'center' ? ($maxWidth - $width) / 2 : 0) - $left;
        $baseline = ($f['y'] + 0.78 * $f['h']) * $h;
        [$r, $g, $b] = sscanf($f['color'], '#%02x%02x%02x');

        imagettftext($img, $size, 0, (int) round($x), (int) round($baseline), imagecolorallocate($img, $r, $g, $b), CardTemplate::fontPath($f['font']), $text);
    }

    /**
     * A PowerPoint text box that prints like text(): same font, size, colour and baseline. The box
     * is centred on the line (CardTemplate::FONTS mid), so PowerPoint and LibreOffice agree.
     */
    private function textBox(CardTemplate $template, string $key, string $label, string $text, int $artW, int $artH, float $mmX, float $mmY): array
    {
        $f = $template->fields[$key];
        $font = CardTemplate::font($f['font']);
        [$size] = $this->measure($f, $text, $artW, $artH);

        $emMm = ($size / 0.75) * $mmY;                   // GD points -> px -> mm
        $baselineMm = (($f['y'] + 0.78 * $f['h']) * $artH - $template->crop()[1] * $artH) * $mmY;
        $boxH = 2 * $emMm;
        $left = ($f['x'] - $template->crop()[0]) * $artW * $mmX;

        return [
            'type' => 'text', 'name' => $label, 'text' => $text,
            'x' => $left, 'y' => $baselineMm - $font['mid'] * $emMm - $boxH / 2,
            'w' => $f['w'] * $artW * $mmX, 'h' => $boxH,
            'font' => $font['family'], 'bold' => $font['bold'],
            'pt' => round($emMm * 72 / 25.4, 1), 'color' => ltrim($f['color'], '#'),
            'align' => ($f['align'] ?? 'center') === 'left' ? 'l' : 'ctr',
        ];
    }

    /** A rounded white square with the QR inside: always black on white, whatever the art. */
    private function qr(GdImage $img, array $f, string $url, int $w, int $h): void
    {
        $this->qrBox($img, (int) round($f['x'] * $w), (int) round($f['y'] * $h), (int) round($f['w'] * $w), $url);
    }

    /** The same QR box alone, as a PNG with see-through corners. */
    private function qrPng(string $url, int $side): string
    {
        $img = imagecreatetruecolor($side, $side);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 255, 255, 255, 127));
        imagealphablending($img, true);
        $this->qrBox($img, 0, 0, $side, $url);

        ob_start();
        imagepng($img, null, 9);

        return (string) ob_get_clean();
    }

    private function qrBox(GdImage $img, int $left, int $top, int $side, string $url): void
    {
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
