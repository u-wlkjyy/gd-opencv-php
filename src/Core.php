<?php

namespace CV;

/**
 * Image arithmetic and logical operations
 */
class Core
{
    /**
     * Add two images
     *
     * @param Mat $src1 First image
     * @param Mat $src2 Second image
     * @param Mat|null $mask Optional mask
     * @return Mat Result image
     */
    public static function add(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
    {
        return self::arithmeticOp($src1, $src2, $mask, 'add');
    }

    /**
     * Subtract two images
     *
     * @param Mat $src1 First image
     * @param Mat $src2 Second image
     * @param Mat|null $mask Optional mask
     * @return Mat Result image
     */
    public static function subtract(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
    {
        return self::arithmeticOp($src1, $src2, $mask, 'subtract');
    }

    /**
     * Multiply two images
     *
     * @param Mat $src1 First image
     * @param Mat $src2 Second image
     * @param float $scale Optional scale factor
     * @return Mat Result image
     */
    public static function multiply(Mat $src1, Mat $src2, float $scale = 1.0): Mat
    {
        return self::arithmeticOp($src1, $src2, null, 'multiply', $scale);
    }

    /**
     * Divide two images
     *
     * @param Mat $src1 First image
     * @param Mat $src2 Second image
     * @param float $scale Optional scale factor
     * @return Mat Result image
     */
    public static function divide(Mat $src1, Mat $src2, float $scale = 1.0): Mat
    {
        return self::arithmeticOp($src1, $src2, null, 'divide', $scale);
    }

    /**
     * Bitwise AND
     *
     * @param Mat $src1 First image
     * @param Mat $src2 Second image
     * @param Mat|null $mask Optional mask
     * @return Mat Result image
     */
    public static function bitwise_and(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
    {
        return self::bitwiseOp($src1, $src2, $mask, 'and');
    }

    /**
     * Bitwise OR
     *
     * @param Mat $src1 First image
     * @param Mat $src2 Second image
     * @param Mat|null $mask Optional mask
     * @return Mat Result image
     */
    public static function bitwise_or(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
    {
        return self::bitwiseOp($src1, $src2, $mask, 'or');
    }

    /**
     * Bitwise XOR
     *
     * @param Mat $src1 First image
     * @param Mat $src2 Second image
     * @param Mat|null $mask Optional mask
     * @return Mat Result image
     */
    public static function bitwise_xor(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
    {
        return self::bitwiseOp($src1, $src2, $mask, 'xor');
    }

    /**
     * Bitwise NOT
     *
     * @param Mat $src Source image
     * @param Mat|null $mask Optional mask
     * @return Mat Result image
     */
    public static function bitwise_not(Mat $src, ?Mat $mask = null): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $width = $src->cols;
        $height = $src->rows;

        $dst = new Mat($height, $width, $src->dtype);
        $dst->channels = $src->channels;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();
        $maskImage = $mask ? $mask->getGdImage() : null;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);

                if ($maskImage) {
                    $maskVal = imagecolorat($maskImage, $x, $y) & 0xFF;
                    if ($maskVal === 0) {
                        $color = imagecolorallocate($dstImage, ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);
                        imagesetpixel($dstImage, $x, $y, $color);
                        continue;
                    }
                }

                $r = 255 - (($rgb >> 16) & 0xFF);
                $g = 255 - (($rgb >> 8) & 0xFF);
                $b = 255 - ($rgb & 0xFF);

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Weighted addition of two images
     *
     * @param Mat $src1 First image
     * @param float $alpha Weight of first image
     * @param Mat $src2 Second image
     * @param float $beta Weight of second image
     * @param float $gamma Scalar added to sum
     * @return Mat Blended image
     */
    public static function addWeighted(Mat $src1, float $alpha, Mat $src2, float $beta, float $gamma): Mat
    {
        return Edge::addWeighted($src1, $alpha, $src2, $beta, $gamma);
    }

    /**
     * Absolute difference between two images
     *
     * @param Mat $src1 First image
     * @param Mat $src2 Second image
     * @return Mat Absolute difference
     */
    public static function absdiff(Mat $src1, Mat $src2): Mat
    {
        if ($src1->empty() || $src2->empty()) {
            return new Mat();
        }

        $width = min($src1->cols, $src2->cols);
        $height = min($src1->rows, $src2->rows);

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = $src1->channels;
        $img1 = $src1->getGdImage();
        $img2 = $src2->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb1 = imagecolorat($img1, $x, $y);
                $rgb2 = imagecolorat($img2, $x, $y);

                $r = abs((($rgb1 >> 16) & 0xFF) - (($rgb2 >> 16) & 0xFF));
                $g = abs((($rgb1 >> 8) & 0xFF) - (($rgb2 >> 8) & 0xFF));
                $b = abs(($rgb1 & 0xFF) - ($rgb2 & 0xFF));

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Calculate mean value of image
     *
     * @param Mat $src Source image
     * @param Mat|null $mask Optional mask
     * @return array Mean values [B, G, R]
     */
    public static function mean(Mat $src, ?Mat $mask = null): array
    {
        if ($src->empty()) {
            return [0, 0, 0];
        }

        $width = $src->cols;
        $height = $src->rows;
        $srcImage = $src->getGdImage();
        $maskImage = $mask ? $mask->getGdImage() : null;

        $sumR = $sumG = $sumB = 0;
        $count = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($maskImage) {
                    $maskVal = imagecolorat($maskImage, $x, $y) & 0xFF;
                    if ($maskVal === 0) {
                        continue;
                    }
                }

                $rgb = imagecolorat($srcImage, $x, $y);
                $sumR += ($rgb >> 16) & 0xFF;
                $sumG += ($rgb >> 8) & 0xFF;
                $sumB += $rgb & 0xFF;
                $count++;
            }
        }

        if ($count === 0) {
            return [0, 0, 0];
        }

        return [$sumB / $count, $sumG / $count, $sumR / $count];
    }

    /**
     * Find minimum and maximum values
     *
     * @param Mat $src Source image
     * @param Mat|null $mask Optional mask
     * @return array [minVal, maxVal, minLoc, maxLoc]
     */
    public static function minMaxLoc(Mat $src, ?Mat $mask = null): array
    {
        if ($src->empty()) {
            return [0, 0, [0, 0], [0, 0]];
        }

        $width = $src->cols;
        $height = $src->rows;
        $srcImage = $src->getGdImage();
        $maskImage = $mask ? $mask->getGdImage() : null;

        $minVal = 255;
        $maxVal = 0;
        $minLoc = [0, 0];
        $maxLoc = [0, 0];

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($maskImage) {
                    $maskVal = imagecolorat($maskImage, $x, $y) & 0xFF;
                    if ($maskVal === 0) {
                        continue;
                    }
                }

                $rgb = imagecolorat($srcImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;

                if ($gray < $minVal) {
                    $minVal = $gray;
                    $minLoc = [$x, $y];
                }
                if ($gray > $maxVal) {
                    $maxVal = $gray;
                    $maxLoc = [$x, $y];
                }
            }
        }

        return [$minVal, $maxVal, $minLoc, $maxLoc];
    }

    /**
     * Normalize image
     *
     * @param Mat $src Source image
     * @param float $alpha Lower range boundary
     * @param float $beta Upper range boundary
     * @param int $normType Normalization type
     * @return Mat Normalized image
     */
    public static function normalize(Mat $src, float $alpha = 0, float $beta = 255, int $normType = 0): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        list($minVal, $maxVal) = self::minMaxLoc($src);
        $range = $maxVal - $minVal;

        if ($range === 0) {
            return $src->copy();
        }

        $width = $src->cols;
        $height = $src->rows;

        $dst = new Mat($height, $width, $src->dtype);
        $dst->channels = $src->channels;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                $r = (int)($alpha + ($r - $minVal) / $range * ($beta - $alpha));
                $g = (int)($alpha + ($g - $minVal) / $range * ($beta - $alpha));
                $b = (int)($alpha + ($b - $minVal) / $range * ($beta - $alpha));

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Split image into channels
     *
     * @param Mat $src Source image
     * @return array Array of single-channel Mat objects [B, G, R]
     */
    public static function split(Mat $src): array
    {
        if ($src->empty()) {
            return [];
        }

        $width = $src->cols;
        $height = $src->rows;
        $srcImage = $src->getGdImage();

        $channels = [];
        for ($c = 0; $c < 3; $c++) {
            $ch = new Mat($height, $width, CV_8U);
            $ch->channels = 1;
            $chImage = $ch->getGdImage();

            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $rgb = imagecolorat($srcImage, $x, $y);

                    switch ($c) {
                        case 0: $val = $rgb & 0xFF; break;          // Blue
                        case 1: $val = ($rgb >> 8) & 0xFF; break;   // Green
                        case 2: $val = ($rgb >> 16) & 0xFF; break;  // Red
                    }

                    $color = imagecolorallocate($chImage, $val, $val, $val);
                    imagesetpixel($chImage, $x, $y, $color);
                }
            }

            $ch->shape = [$height, $width];
            $channels[] = $ch;
        }

        return $channels;
    }

    /**
     * Merge channels into single image
     *
     * @param array $channels Array of single-channel Mat objects [B, G, R]
     * @return Mat Merged image
     */
    public static function merge(array $channels): Mat
    {
        if (empty($channels) || $channels[0]->empty()) {
            return new Mat();
        }

        $width = $channels[0]->cols;
        $height = $channels[0]->rows;

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = count($channels);
        $dstImage = $dst->getGdImage();

        $chImages = [];
        foreach ($channels as $ch) {
            $chImages[] = $ch->getGdImage();
        }

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $b = isset($chImages[0]) ? (imagecolorat($chImages[0], $x, $y) & 0xFF) : 0;
                $g = isset($chImages[1]) ? (imagecolorat($chImages[1], $x, $y) & 0xFF) : 0;
                $r = isset($chImages[2]) ? (imagecolorat($chImages[2], $x, $y) & 0xFF) : 0;

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Apply look-up table
     *
     * @param Mat $src Source image
     * @param array $lut Look-up table (256 values)
     * @return Mat Transformed image
     */
    public static function LUT(Mat $src, array $lut): Mat
    {
        if ($src->empty() || count($lut) !== 256) {
            return new Mat();
        }

        $width = $src->cols;
        $height = $src->rows;

        $dst = new Mat($height, $width, $src->dtype);
        $dst->channels = $src->channels;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $r = $lut[($rgb >> 16) & 0xFF];
                $g = $lut[($rgb >> 8) & 0xFF];
                $b = $lut[$rgb & 0xFF];

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Arithmetic operation helper
     */
    private static function arithmeticOp(Mat $src1, Mat $src2, ?Mat $mask, string $op, float $scale = 1.0): Mat
    {
        if ($src1->empty() || $src2->empty()) {
            return new Mat();
        }

        $width = min($src1->cols, $src2->cols);
        $height = min($src1->rows, $src2->rows);

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = $src1->channels;
        $img1 = $src1->getGdImage();
        $img2 = $src2->getGdImage();
        $dstImage = $dst->getGdImage();
        $maskImage = $mask ? $mask->getGdImage() : null;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($maskImage) {
                    $maskVal = imagecolorat($maskImage, $x, $y) & 0xFF;
                    if ($maskVal === 0) {
                        $color = imagecolorallocate($dstImage, 0, 0, 0);
                        imagesetpixel($dstImage, $x, $y, $color);
                        continue;
                    }
                }

                $rgb1 = imagecolorat($img1, $x, $y);
                $rgb2 = imagecolorat($img2, $x, $y);

                $r1 = ($rgb1 >> 16) & 0xFF;
                $g1 = ($rgb1 >> 8) & 0xFF;
                $b1 = $rgb1 & 0xFF;
                $r2 = ($rgb2 >> 16) & 0xFF;
                $g2 = ($rgb2 >> 8) & 0xFF;
                $b2 = $rgb2 & 0xFF;

                switch ($op) {
                    case 'add':
                        $r = min(255, $r1 + $r2);
                        $g = min(255, $g1 + $g2);
                        $b = min(255, $b1 + $b2);
                        break;
                    case 'subtract':
                        $r = max(0, $r1 - $r2);
                        $g = max(0, $g1 - $g2);
                        $b = max(0, $b1 - $b2);
                        break;
                    case 'multiply':
                        $r = min(255, (int)($r1 * $r2 / 255 * $scale));
                        $g = min(255, (int)($g1 * $g2 / 255 * $scale));
                        $b = min(255, (int)($b1 * $b2 / 255 * $scale));
                        break;
                    case 'divide':
                        $r = $r2 !== 0 ? min(255, (int)($r1 / $r2 * 255 * $scale)) : 0;
                        $g = $g2 !== 0 ? min(255, (int)($g1 / $g2 * 255 * $scale)) : 0;
                        $b = $b2 !== 0 ? min(255, (int)($b1 / $b2 * 255 * $scale)) : 0;
                        break;
                    default:
                        $r = $r1; $g = $g1; $b = $b1;
                }

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Bitwise operation helper
     */
    private static function bitwiseOp(Mat $src1, Mat $src2, ?Mat $mask, string $op): Mat
    {
        if ($src1->empty() || $src2->empty()) {
            return new Mat();
        }

        $width = min($src1->cols, $src2->cols);
        $height = min($src1->rows, $src2->rows);

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = $src1->channels;
        $img1 = $src1->getGdImage();
        $img2 = $src2->getGdImage();
        $dstImage = $dst->getGdImage();
        $maskImage = $mask ? $mask->getGdImage() : null;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($maskImage) {
                    $maskVal = imagecolorat($maskImage, $x, $y) & 0xFF;
                    if ($maskVal === 0) {
                        $color = imagecolorallocate($dstImage, 0, 0, 0);
                        imagesetpixel($dstImage, $x, $y, $color);
                        continue;
                    }
                }

                $rgb1 = imagecolorat($img1, $x, $y);
                $rgb2 = imagecolorat($img2, $x, $y);

                switch ($op) {
                    case 'and':
                        $result = $rgb1 & $rgb2;
                        break;
                    case 'or':
                        $result = $rgb1 | $rgb2;
                        break;
                    case 'xor':
                        $result = $rgb1 ^ $rgb2;
                        break;
                    default:
                        $result = $rgb1;
                }

                $r = ($result >> 16) & 0xFF;
                $g = ($result >> 8) & 0xFF;
                $b = $result & 0xFF;

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }
}
