<?php

/**
 * Test images for the edge-case fixtures. Run by setup.sh inside the container, with
 * memory_limit lifted for the two large ones. Existing files are kept.
 */

chdir('/var/www/html');

/** Plain field with a red marker top left and a green one top right. */
$canvas = static function (int $w, int $h): GdImage {
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, 40, 80, 160));
    $edge = (int) (min($w, $h) / 4);
    imagefilledrectangle($im, 0, 0, $edge, $edge, imagecolorallocate($im, 220, 30, 30));
    imagefilledrectangle($im, $w - $edge, 0, $w, $edge, imagecolorallocate($im, 30, 200, 30));

    return $im;
};

/** JPEG with an EXIF block that holds nothing but the orientation tag. */
$jpeg = static function (string $file, int $w, int $h, int $orientation = 0) use ($canvas): void {
    if (is_file($file)) {
        return;
    }

    ob_start();
    imagejpeg($canvas($w, $h), null, 85);
    $data = (string) ob_get_clean();

    if ($orientation) {
        $exif = "Exif\0\0II*\0" . pack('VvvvVvvV', 8, 1, 0x0112, 3, 1, $orientation, 0, 0);
        $data = substr($data, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($data, 2);
    }

    file_put_contents($file, $data);
};

$jpeg('images/ec-huge.jpg', 9000, 6000);
$jpeg('images/ec-24mp.jpg', 6000, 4000);
$jpeg('images/ec-exif6.jpg', 1600, 1000, 6);
$jpeg('images/ec-exif6-small.jpg', 400, 250, 6);

if (!is_file('images/ec-transparent.png')) {
    $im = imagecreatetruecolor(1000, 1000);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagefilledellipse($im, 500, 500, 600, 600, imagecolorallocate($im, 200, 60, 60));
    imagepng($im, 'images/ec-transparent.png');
}
