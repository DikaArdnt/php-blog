<?php

namespace App;

class Captcha
{
    private int $image_width;
    private int $image_height;
    private int $text_length;
    private string $session_key = 'captcha_code';
    private $image;

    public function __construct(int $width = 100, int $height = 32, int $length = 6)
    {
        if (!extension_loaded('gd')) {
            throw new \Helpers\Exception('The GD library is not installed or enabled.');
        }

        $this->image_width = $width;
        $this->image_height = $height;
        $this->text_length = $length;
    }

    private function generateRandomText()
    {
        $char_set = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $random_text = substr(str_shuffle($char_set), 0, $this->text_length);
        $_SESSION[$this->session_key] = $random_text;
        return $random_text;
    }

    private function createImage()
    {
        $this->image = imagecreatetruecolor($this->image_width, $this->image_height);

        $bg_color = imagecolorallocate($this->image, 240, 240, 240);
        $text_color = imagecolorallocate($this->image, 20, 20, 20);
        $noise_color = imagecolorallocate($this->image, 150, 150, 150);

        imagefilledrectangle($this->image, 0, 0, $this->image_width, $this->image_height, $bg_color);

        for ($i = 0; $i < 5; $i++) {
            imageline($this->image, 0, rand(0, $this->image_height), $this->image_width, rand(0, $this->image_height), $noise_color);
        }

        for ($i = 0; $i < 1000; $i++) {
            imagesetpixel($this->image, rand(0, $this->image_width), rand(0, $this->image_height), $noise_color);
        }

        $text = $this->generateRandomText();
        $font_index = 5;

        $text_width = imagefontwidth($font_index) * strlen($text);
        $text_height = imagefontheight($font_index);

        $x = (int) (($this->image_width - $text_width) / 2);
        $y = (int) (($this->image_height - $text_height) / 2);

        imagestring($this->image, $font_index, $x, $y, $text, $text_color);
    }

    public function generate()
    {
        $this->createImage();
        header('Content-Type: image/png');
        imagepng($this->image);
        imagedestroy($this->image);
    }

    public static function verify(string $user_code)
    {
        $key = 'captcha_code';

        if (isset($_SESSION[$key]) && !empty($_SESSION[$key])) {
            $correct_code = $_SESSION[$key];
            unset($_SESSION[$key]);
            return strcasecmp($user_code, $correct_code) === 0;
        }

        return false;
    }

}