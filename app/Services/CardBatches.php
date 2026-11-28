<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Restaurant;
use App\Support\CardCode;
use App\Support\QrCode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Creates print runs ("batches") of cards and the files that go with them:
 * QR images + printed code for the print shop, and the URL list for writing chips.
 */
class CardBatches
{
    /**
     * Create $count new cards for $restaurant. They start at the restaurant with no waiter
     * (they open its default tap page); assigning waiters later is a data change.
     *
     * @return string the batch name
     */
    public function create(Restaurant $restaurant, int $count, ?string $batch = null): string
    {
        $max = (int) config('tapflower.max_batch', 500);
        if ($count < 1 || $count > $max) {
            throw new InvalidArgumentException("La cantidad debe estar entre 1 y {$max}.");
        }

        $batch ??= $this->nextBatchName($restaurant);
        if (! preg_match('/^[a-z0-9-]{1,64}$/', $batch)) {
            throw new InvalidArgumentException('El nombre del lote solo puede tener minúsculas, números y guiones.');
        }
        if (Card::where('batch', $batch)->exists()) {
            throw new InvalidArgumentException("El lote {$batch} ya existe.");
        }

        DB::transaction(function () use ($restaurant, $count, $batch) {
            $codes = $this->uniqueCodes($count);
            foreach ($codes as $code) {
                $card = Card::create(['code' => $code, 'batch' => $batch]);
                $card->assignTo($restaurant);
            }
        });

        return $batch;
    }

    /** tunaazul-1, tunaazul-2, ... */
    public function nextBatchName(Restaurant $restaurant): string
    {
        $used = Card::where('batch', 'like', $restaurant->slug.'-%')
            ->distinct()
            ->pluck('batch')
            ->map(fn ($b) => (int) substr($b, strlen($restaurant->slug) + 1))
            ->max() ?? 0;

        return $restaurant->slug.'-'.($used + 1);
    }

    /** @return Collection<int, Card> cards of a batch, sorted by code (the order of every file). */
    public function cards(string $batch): Collection
    {
        $cards = Card::with('restaurant')->where('batch', $batch)->orderBy('code')->get();
        if ($cards->isEmpty()) {
            throw new InvalidArgumentException("El lote {$batch} no existe.");
        }

        return $cards;
    }

    /**
     * Every file for a batch, as relative path => contents.
     *
     * @return array<string, string>
     */
    public function files(string $batch): array
    {
        $cards = $this->cards($batch);
        $restaurant = $cards->first()->restaurant;
        $bom = "\xEF\xBB\xBF"; // so Excel opens the CSVs as UTF-8

        $files = [];
        $print = [['codigo', 'archivo_qr', 'contenido_qr']];
        $chips = [['codigo', 'url_chip']];
        $sheet = [];

        foreach ($cards as $card) {
            $qrUrl = CardCode::qrUrl($card->code);
            $svg = QrCode::encode($qrUrl, 'Q')->toSvg();
            $files["qr/{$card->code}.svg"] = $svg;
            $print[] = [$card->code, "qr/{$card->code}.svg", $qrUrl];
            $chips[] = [$card->code, CardCode::nfcUrl($card->code)];
            $sheet[] = ['code' => $card->code, 'svg' => $svg];
        }

        $files['imprenta.csv'] = $bom.$this->csv($print);
        $files['chips.csv'] = $bom.$this->csv($chips);
        $files['hoja-de-prueba.html'] = view('cards.print-sheet', [
            'batch' => $batch,
            'restaurant' => $restaurant,
            'cards' => $sheet,
            'baseUrl' => CardCode::baseUrl(),
        ])->render();
        $files['LEEME.txt'] = $this->readme($batch, $restaurant, $cards->count());

        return $files;
    }

    /** Write a batch's files to $dir (created if needed). @return list<string> paths written */
    public function writeTo(string $batch, string $dir): array
    {
        $written = [];
        foreach ($this->files($batch) as $path => $contents) {
            $full = rtrim($dir, '/').'/'.$path;
            if (! is_dir(dirname($full)) && ! mkdir(dirname($full), 0775, true) && ! is_dir(dirname($full))) {
                throw new RuntimeException("No se pudo crear ".dirname($full));
            }
            file_put_contents($full, $contents);
            $written[] = $full;
        }

        return $written;
    }

    /** Zip of all files under a "{batch}/" folder. Caller deletes the returned temp file. */
    public function zip(string $batch): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cards').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el zip.');
        }
        foreach ($this->files($batch) as $file => $contents) {
            $zip->addFromString("{$batch}/{$file}", $contents);
        }
        $zip->close();

        return $path;
    }

    /** @return list<string> */
    private function uniqueCodes(int $count): array
    {
        $codes = [];
        while (count($codes) < $count) {
            $candidates = [];
            while (count($candidates) < ($count - count($codes)) * 2) {
                $candidates[CardCode::generate()] = true;
            }
            $taken = Card::whereIn('code', array_keys($candidates))->pluck('code')->flip();
            foreach (array_keys($candidates) as $code) {
                if (! isset($taken[$code]) && ! in_array($code, $codes, true) && count($codes) < $count) {
                    $codes[] = $code;
                }
            }
        }

        return $codes;
    }

    /** @param list<list<string>> $rows */
    private function csv(array $rows): string
    {
        $h = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($h, $row, ',', '"', '');
        }
        rewind($h);
        $out = stream_get_contents($h);
        fclose($h);

        return $out;
    }

    private function readme(string $batch, Restaurant $restaurant, int $count): string
    {
        $base = CardCode::baseUrl();

        return <<<TXT
        Lote {$batch} · {$restaurant->name} · {$count} tarjetas

        PARA LA IMPRENTA
        - Cada tarjeta lleva su código QR (carpeta qr/) y, debajo o junto a él, su código de 6 letras
          impreso en texto (el nombre del archivo, p. ej. qr/K7Q2MX.svg -> "K7Q2MX").
        - imprenta.csv lista cada código con su archivo QR (útil para impresión de datos variables).
        - Tamaño mínimo del QR: 18 mm, con su margen blanco incluido. No recortar ni tapar el margen blanco.
        - QR en negro sobre fondo blanco (o muy claro). No invertir colores.
        - El QR y el código impreso de cada tarjeta deben corresponder: mismo código, misma tarjeta.
        - hoja-de-prueba.html es una hoja de referencia (ábrala en el navegador e imprímala para revisar).

        PARA ESCRIBIR LOS CHIPS (NTAG215)
        - chips.csv lista la URL que va en el chip de cada tarjeta (registro URL/URI).
        - El chip lleva la misma tarjeta que el QR, pero termina en ?n (el QR termina en ?q).
        - Después de escribir, bloquee el chip (solo lectura) y revise la tarjeta en la página
          de revisión (/admin/revisar), que confirma que chip y QR coinciden.

        Todas las URL empiezan con {$base}/c/
        TXT;
    }
}
