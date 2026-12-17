<?php

namespace App\Support;

/** Turns an uploaded picture into a small square JPEG. Re-encoding also drops metadata such as GPS location. */
class AvatarImage
{
    public const SIZE = 256;

    /** @return string|null the JPEG bytes, or null when the file can't be read as a picture */
    public static function make(string $contents): ?string
    {
        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            return null;
        }

        $side = min(imagesx($source), imagesy($source));
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($square, 0, 0, imagecolorallocate($square, 255, 255, 255)); // behind transparent pictures
        imagecopyresampled(
            $square, $source,
            0, 0, intdiv(imagesx($source) - $side, 2), intdiv(imagesy($source) - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        );

        ob_start();
        imagejpeg($square, null, 85);

        return (string) ob_get_clean();
    }
}
