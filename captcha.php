<?php
// Simple image CAPTCHA. Requires GD extension.
session_start();
$width = 140; $height = 40;
$img = imagecreatetruecolor($width, $height);
$bg = imagecolorallocate($img, 245, 247, 250);
$fg = imagecolorallocate($img, 20, 20, 20);
$noise1 = imagecolorallocate($img, 200, 200, 200);
$noise2 = imagecolorallocate($img, 170, 170, 170);
imagefilledrectangle($img, 0, 0, $width, $height, $bg);

// Generate random text
$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$text = '';
for ($i = 0; $i < 5; $i++) { $text .= $chars[random_int(0, strlen($chars)-1)]; }

// Store hash in session under a per-token id
$token = $_GET['t'] ?? '';
if ($token === '') { $token = bin2hex(random_bytes(8)); }
$_SESSION['image_captcha'][$token] = $text;

// Add noise
for ($i = 0; $i < 30; $i++) {
    imageline($img, random_int(0,$width), random_int(0,$height), random_int(0,$width), random_int(0,$height), $noise1);
}
for ($i = 0; $i < 200; $i++) {
    imagesetpixel($img, random_int(0,$width-1), random_int(0,$height-1), $noise2);
}

// Write text with random angle
$font_size = 18;
$font_file = __DIR__ . '/assets/DejaVuSans.ttf';
if (!file_exists($font_file)) {
    // fallback to built-in fonts
    imagestring($img, 5, 20, 12, $text, $fg);
} else {
    $x = 15; $y = 28;
    for ($i = 0; $i < strlen($text); $i++) {
        $angle = random_int(-18, 18);
        $x += 18;
        imagettftext($img, $font_size, $angle, $x, $y, $fg, $font_file, $text[$i]);
    }
}

header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
imagepng($img);
imagedestroy($img);
