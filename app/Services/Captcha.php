<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

/**
 * Self-hosted image CAPTCHA (no outside service, works on closed Government networks).
 *
 * - 5 characters from an alphabet without look-alikes (no 0/O, 1/I/L).
 * - Only a keyed hash of the answer is kept in the session, never the answer itself.
 * - Valid for 5 minutes and for ONE check only: right or wrong, a new image is needed afterwards.
 */
class Captcha
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const LENGTH = 5;

    private const TTL_SECONDS = 300;

    private const SESSION_KEY = 'captcha';

    /** Create a new code, remember it in the session and return the PNG bytes. */
    public static function image(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        Session::put(self::SESSION_KEY, self::payloadFor($code));

        return self::draw($code);
    }

    /** Check the answer once. The stored code is always discarded. */
    public static function check(mixed $answer): bool
    {
        $stored = Session::pull(self::SESSION_KEY);
        if (! is_array($stored) || ! is_string($answer) || ($stored['expires'] ?? 0) < now()->timestamp) {
            return false;
        }
        $answer = strtoupper(preg_replace('/\s+/', '', $answer));

        return hash_equals((string) $stored['hash'], self::hash($answer));
    }

    /** Session payload for a known code (used by the image generator and by automated tests). */
    public static function payloadFor(string $code): array
    {
        return ['hash' => self::hash(strtoupper($code)), 'expires' => now()->timestamp + self::TTL_SECONDS];
    }

    private static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private static function draw(string $code): string
    {
        $w = 200;
        $h = 64;
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, random_int(235, 250), random_int(235, 250), random_int(235, 250)));

        // Background noise: arcs and dots
        for ($i = 0; $i < 8; $i++) {
            $c = imagecolorallocate($img, random_int(150, 210), random_int(150, 210), random_int(150, 210));
            imagearc($img, random_int(0, $w), random_int(0, $h), random_int(40, 160), random_int(20, 80), random_int(0, 360), random_int(0, 360), $c);
        }
        for ($i = 0; $i < 350; $i++) {
            $c = imagecolorallocate($img, random_int(120, 220), random_int(120, 220), random_int(120, 220));
            imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $c);
        }

        $font = resource_path('fonts/DejaVuSans-Bold.ttf');
        $useTtf = function_exists('imagettftext') && is_file($font);
        $x = 16;
        foreach (str_split($code) as $ch) {
            $color = imagecolorallocate($img, random_int(10, 90), random_int(10, 90), random_int(40, 120));
            if ($useTtf) {
                imagettftext($img, random_int(22, 28), random_int(-25, 25), $x, random_int(40, 50), $color, $font, $ch);
            } else {
                imagestring($img, 5, $x, random_int(15, 35), $ch, $color);
            }
            $x += random_int(32, 38);
        }

        // Lines over the text
        for ($i = 0; $i < 4; $i++) {
            $c = imagecolorallocate($img, random_int(60, 140), random_int(60, 140), random_int(60, 140));
            imagesetthickness($img, random_int(1, 2));
            imageline($img, random_int(0, 30), random_int(0, $h), random_int($w - 30, $w), random_int(0, $h), $c);
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}
