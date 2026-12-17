<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class Pictures
{
    public static function create($file)
    {
        $src = imagecreatefromstring($file->get());
        ensureEco($src, 'Не удалось прочитать файл.', 'image');
        $name = bin2hex(random_bytes(16));
        $w = imagesx($src);
        $h = imagesy($src);
        $cw = (int) min($w, $h * 16 / 9);
        $ch = (int) min($h, $w * 9 / 16);
        foreach (['small' => 400, 'large' => 1200] as $key => $width) {
            $height = (int) ($width * 9 / 16);
            $dst = imagecreatetruecolor($width, $height);
            imagecopyresampled($dst, $src, 0, 0, intdiv($w - $cw, 2), intdiv($h - $ch, 2), $width, $height, $cw, $ch);
            ob_start();
            imagewebp($dst, null, 86);
            $bytes = ob_get_clean();
            ensureEco($bytes && Storage::disk('public')->put("$name-$key.webp", $bytes), 'Ошибка сохранения изображения.', 'image');
        }

        return $name;
    }

    public static function remove($name)
    {
        if ($name) {
            Storage::disk('public')->delete(["$name-small.webp", "$name-large.webp"]);
        }
    }
}
