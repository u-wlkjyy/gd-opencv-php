<?php

namespace CV;

/**
 * Core CV class - provides static methods matching OpenCV Python API
 */
class CV
{
    /**
     * Read an image from file
     *
     * @param string $filename Path to image file
     * @param int $flags Read mode (IMREAD_COLOR, IMREAD_GRAYSCALE, etc.)
     * @return Mat
     */
    public static function imread(string $filename, int $flags = IMREAD_COLOR): Mat
    {
        if (!file_exists($filename)) {
            return new Mat();
        }

        $info = getimagesize($filename);
        if ($info === false) {
            return new Mat();
        }

        $mime = $info['mime'];
        $image = null;

        switch ($mime) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($filename);
                break;
            case 'image/png':
                $image = imagecreatefrompng($filename);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($filename);
                break;
            case 'image/bmp':
            case 'image/x-ms-bmp':
                $image = imagecreatefrombmp($filename);
                break;
            case 'image/webp':
                $image = imagecreatefromwebp($filename);
                break;
            default:
                return new Mat();
        }

        if (!$image) {
            return new Mat();
        }

        // Convert to true color if needed
        $width = imagesx($image);
        $height = imagesy($image);
        $trueColor = imagecreatetruecolor($width, $height);
        imagealphablending($trueColor, false);
        imagesavealpha($trueColor, true);
        imagecopy($trueColor, $image, 0, 0, 0, 0, $width, $height);
        imagedestroy($image);

        $mat = Mat::fromGdImage($trueColor);

        // Convert to grayscale if requested
        if ($flags === IMREAD_GRAYSCALE) {
            $mat = self::cvtColor($mat, COLOR_BGR2GRAY);
        }

        return $mat;
    }

    /**
     * Write image to file
     *
     * @param string $filename Output filename
     * @param Mat $img Image to write
     * @param array $params Optional parameters (e.g., JPEG quality)
     * @return bool Success status
     */
    public static function imwrite(string $filename, Mat $img, array $params = []): bool
    {
        if ($img->empty()) {
            return false;
        }

        $image = $img->getGdImage();
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                $quality = $params[0] ?? 95;
                return imagejpeg($image, $filename, $quality);
            case 'png':
                $compression = $params[0] ?? 9;
                return imagepng($image, $filename, $compression);
            case 'gif':
                return imagegif($image, $filename);
            case 'bmp':
                return imagebmp($image, $filename);
            case 'webp':
                $quality = $params[0] ?? 80;
                return imagewebp($image, $filename, $quality);
            default:
                return false;
        }
    }

    /**
     * Display image (outputs to browser or saves temp file)
     *
     * @param string $winname Window name (used as title)
     * @param Mat $mat Image to display
     */
    public static function imshow(string $winname, Mat $mat): void
    {
        if ($mat->empty()) {
            return;
        }

        if (php_sapi_name() === 'cli') {
            // In CLI mode, save to temp file and try to open
            $tmpFile = sys_get_temp_dir() . '/' . preg_replace('/[^a-zA-Z0-9]/', '_', $winname) . '.png';
            self::imwrite($tmpFile, $mat);
            echo "Image saved to: $tmpFile\n";

            // Try to open with system viewer
            if (PHP_OS_FAMILY === 'Darwin') {
                exec("open " . escapeshellarg($tmpFile));
            } elseif (PHP_OS_FAMILY === 'Linux') {
                exec("xdg-open " . escapeshellarg($tmpFile) . " &");
            } elseif (PHP_OS_FAMILY === 'Windows') {
                exec("start " . escapeshellarg($tmpFile));
            }
        } else {
            // In web mode, output directly
            header('Content-Type: image/png');
            imagepng($mat->getGdImage());
        }
    }

    /**
     * Wait for key press (simplified version)
     *
     * @param int $delay Delay in milliseconds (0 = wait forever)
     * @return int Key code
     */
    public static function waitKey(int $delay = 0): int
    {
        if (php_sapi_name() === 'cli' && $delay > 0) {
            usleep($delay * 1000);
        }
        return 0;
    }

    /**
     * Convert image color space
     *
     * @param Mat $src Source image
     * @param int $code Conversion code
     * @return Mat Converted image
     */
    public static function cvtColor(Mat $src, int $code): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $srcImage = $src->getGdImage();
        $width = $src->cols;
        $height = $src->rows;

        $dst = new Mat($height, $width, CV_8U);
        $dstImage = $dst->getGdImage();

        switch ($code) {
            case COLOR_BGR2GRAY:
            case COLOR_RGB2GRAY:
                $dst->channels = 1;
                for ($y = 0; $y < $height; $y++) {
                    for ($x = 0; $x < $width; $x++) {
                        $rgb = imagecolorat($srcImage, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;
                        // Standard grayscale conversion
                        $gray = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                        $color = imagecolorallocate($dstImage, $gray, $gray, $gray);
                        imagesetpixel($dstImage, $x, $y, $color);
                    }
                }
                break;

            case COLOR_GRAY2BGR:
            case COLOR_GRAY2RGB:
                $dst->channels = 3;
                // Already handled by GD (grayscale stored as RGB with R=G=B)
                imagecopy($dstImage, $srcImage, 0, 0, 0, 0, $width, $height);
                break;

            case COLOR_BGR2RGB:
            case COLOR_RGB2BGR:
                $dst->channels = 3;
                for ($y = 0; $y < $height; $y++) {
                    for ($x = 0; $x < $width; $x++) {
                        $rgb = imagecolorat($srcImage, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;
                        // Swap R and B
                        $color = imagecolorallocate($dstImage, $b, $g, $r);
                        imagesetpixel($dstImage, $x, $y, $color);
                    }
                }
                break;

            case COLOR_BGR2HSV:
            case COLOR_RGB2HSV:
                $dst->channels = 3;
                for ($y = 0; $y < $height; $y++) {
                    for ($x = 0; $x < $width; $x++) {
                        $rgb = imagecolorat($srcImage, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;

                        // Convert to HSV
                        $hsv = self::rgbToHsv($r, $g, $b);
                        $color = imagecolorallocate($dstImage, $hsv[0], $hsv[1], $hsv[2]);
                        imagesetpixel($dstImage, $x, $y, $color);
                    }
                }
                break;

            case COLOR_HSV2BGR:
            case COLOR_HSV2RGB:
                $dst->channels = 3;
                for ($y = 0; $y < $height; $y++) {
                    for ($x = 0; $x < $width; $x++) {
                        $hsv = imagecolorat($srcImage, $x, $y);
                        $h = ($hsv >> 16) & 0xFF;
                        $s = ($hsv >> 8) & 0xFF;
                        $v = $hsv & 0xFF;

                        $rgb = self::hsvToRgb($h, $s, $v);
                        $color = imagecolorallocate($dstImage, $rgb[0], $rgb[1], $rgb[2]);
                        imagesetpixel($dstImage, $x, $y, $color);
                    }
                }
                break;

            default:
                // Unknown conversion, just copy
                imagecopy($dstImage, $srcImage, 0, 0, 0, 0, $width, $height);
                break;
        }

        $dst->shape = $dst->channels === 1 ? [$height, $width] : [$height, $width, $dst->channels];
        return $dst;
    }

    /**
     * Resize image
     *
     * @param Mat $src Source image
     * @param array $dsize Destination size [width, height]
     * @param float $fx Scale factor along horizontal axis
     * @param float $fy Scale factor along vertical axis
     * @param int $interpolation Interpolation method
     * @return Mat Resized image
     */
    public static function resize(Mat $src, array $dsize = [], float $fx = 0, float $fy = 0, int $interpolation = INTER_LINEAR): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $srcImage = $src->getGdImage();
        $srcWidth = $src->cols;
        $srcHeight = $src->rows;

        // Calculate destination size
        if (!empty($dsize) && $dsize[0] > 0 && $dsize[1] > 0) {
            $dstWidth = (int)$dsize[0];
            $dstHeight = (int)$dsize[1];
        } else {
            $dstWidth = (int)($srcWidth * $fx);
            $dstHeight = (int)($srcHeight * $fy);
        }

        if ($dstWidth <= 0 || $dstHeight <= 0) {
            return new Mat();
        }

        $dst = new Mat($dstHeight, $dstWidth, $src->dtype);
        $dst->channels = $src->channels;
        $dstImage = $dst->getGdImage();

        // Use GD resampling
        if ($interpolation === INTER_NEAREST) {
            imagecopyresized($dstImage, $srcImage, 0, 0, 0, 0, $dstWidth, $dstHeight, $srcWidth, $srcHeight);
        } else {
            imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $dstWidth, $dstHeight, $srcWidth, $srcHeight);
        }

        $dst->shape = $dst->channels === 1 ? [$dstHeight, $dstWidth] : [$dstHeight, $dstWidth, $dst->channels];
        return $dst;
    }

    /**
     * Rotate image
     *
     * @param Mat $src Source image
     * @param int $rotateCode Rotation code
     * @return Mat Rotated image
     */
    public static function rotate(Mat $src, int $rotateCode): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $srcImage = $src->getGdImage();

        switch ($rotateCode) {
            case ROTATE_90_CLOCKWISE:
                $rotated = imagerotate($srcImage, -90, 0);
                break;
            case ROTATE_180:
                $rotated = imagerotate($srcImage, 180, 0);
                break;
            case ROTATE_90_COUNTERCLOCKWISE:
                $rotated = imagerotate($srcImage, 90, 0);
                break;
            default:
                return $src->copy();
        }

        $dst = Mat::fromGdImage($rotated);
        $dst->channels = $src->channels;
        return $dst;
    }

    /**
     * Flip image
     *
     * @param Mat $src Source image
     * @param int $flipCode 0=vertical, 1=horizontal, -1=both
     * @return Mat Flipped image
     */
    public static function flip(Mat $src, int $flipCode): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $srcImage = $src->getGdImage();
        $width = $src->cols;
        $height = $src->rows;

        $dst = new Mat($height, $width, $src->dtype);
        $dst->channels = $src->channels;
        $dstImage = $dst->getGdImage();

        switch ($flipCode) {
            case FLIP_VERTICAL:
                imageflip($srcImage, IMG_FLIP_VERTICAL);
                imagecopy($dstImage, $srcImage, 0, 0, 0, 0, $width, $height);
                imageflip($srcImage, IMG_FLIP_VERTICAL); // Restore original
                break;
            case FLIP_HORIZONTAL:
                imageflip($srcImage, IMG_FLIP_HORIZONTAL);
                imagecopy($dstImage, $srcImage, 0, 0, 0, 0, $width, $height);
                imageflip($srcImage, IMG_FLIP_HORIZONTAL);
                break;
            case FLIP_BOTH:
                imageflip($srcImage, IMG_FLIP_BOTH);
                imagecopy($dstImage, $srcImage, 0, 0, 0, 0, $width, $height);
                imageflip($srcImage, IMG_FLIP_BOTH);
                break;
            default:
                imagecopy($dstImage, $srcImage, 0, 0, 0, 0, $width, $height);
        }

        return $dst;
    }

    /**
     * Helper: RGB to HSV conversion
     */
    private static function rgbToHsv(int $r, int $g, int $b): array
    {
        $r /= 255;
        $g /= 255;
        $b /= 255;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $diff = $max - $min;

        $h = 0;
        $s = ($max == 0) ? 0 : ($diff / $max);
        $v = $max;

        if ($diff != 0) {
            if ($max == $r) {
                $h = 60 * fmod((($g - $b) / $diff), 6);
            } elseif ($max == $g) {
                $h = 60 * ((($b - $r) / $diff) + 2);
            } else {
                $h = 60 * ((($r - $g) / $diff) + 4);
            }
        }

        if ($h < 0) {
            $h += 360;
        }

        // OpenCV uses H: 0-180, S: 0-255, V: 0-255
        return [
            (int)($h / 2),
            (int)($s * 255),
            (int)($v * 255)
        ];
    }

    /**
     * Helper: HSV to RGB conversion
     */
    private static function hsvToRgb(int $h, int $s, int $v): array
    {
        $h = $h * 2; // Convert from OpenCV range
        $s /= 255;
        $v /= 255;

        $c = $v * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $v - $c;

        if ($h < 60) {
            $r = $c; $g = $x; $b = 0;
        } elseif ($h < 120) {
            $r = $x; $g = $c; $b = 0;
        } elseif ($h < 180) {
            $r = 0; $g = $c; $b = $x;
        } elseif ($h < 240) {
            $r = 0; $g = $x; $b = $c;
        } elseif ($h < 300) {
            $r = $x; $g = 0; $b = $c;
        } else {
            $r = $c; $g = 0; $b = $x;
        }

        return [
            (int)(($r + $m) * 255),
            (int)(($g + $m) * 255),
            (int)(($b + $m) * 255)
        ];
    }
}
