<?php

namespace CV;

/**
 * Image filtering functions
 */
class Filter
{
    /**
     * Apply normalized box blur
     *
     * @param Mat $src Source image
     * @param array $ksize Kernel size [width, height]
     * @return Mat Blurred image
     */
    public static function blur(Mat $src, array $ksize): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $width = $src->cols;
        $height = $src->rows;
        $kw = (int)$ksize[0];
        $kh = (int)$ksize[1];

        // Ensure odd kernel sizes
        if ($kw % 2 === 0) $kw++;
        if ($kh % 2 === 0) $kh++;

        $dst = $src->copy();
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        $halfKw = (int)($kw / 2);
        $halfKh = (int)($kh / 2);
        $kernelSize = $kw * $kh;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $sumR = $sumG = $sumB = 0;
                $count = 0;

                for ($ky = -$halfKh; $ky <= $halfKh; $ky++) {
                    for ($kx = -$halfKw; $kx <= $halfKw; $kx++) {
                        $px = $x + $kx;
                        $py = $y + $ky;

                        if ($px >= 0 && $px < $width && $py >= 0 && $py < $height) {
                            $rgb = imagecolorat($srcImage, $px, $py);
                            $sumR += ($rgb >> 16) & 0xFF;
                            $sumG += ($rgb >> 8) & 0xFF;
                            $sumB += $rgb & 0xFF;
                            $count++;
                        }
                    }
                }

                if ($count > 0) {
                    $r = (int)($sumR / $count);
                    $g = (int)($sumG / $count);
                    $b = (int)($sumB / $count);
                    $color = imagecolorallocate($dstImage, $r, $g, $b);
                    imagesetpixel($dstImage, $x, $y, $color);
                }
            }
        }

        return $dst;
    }

    /**
     * Apply Gaussian blur
     *
     * @param Mat $src Source image
     * @param array $ksize Kernel size [width, height]
     * @param float $sigmaX Standard deviation in X direction
     * @param float $sigmaY Standard deviation in Y direction
     * @return Mat Blurred image
     */
    public static function GaussianBlur(Mat $src, array $ksize, float $sigmaX = 0, float $sigmaY = 0): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $width = $src->cols;
        $height = $src->rows;
        $kw = (int)$ksize[0];
        $kh = (int)$ksize[1];

        // Ensure odd kernel sizes
        if ($kw % 2 === 0) $kw++;
        if ($kh % 2 === 0) $kh++;

        // Calculate sigma if not provided
        if ($sigmaX <= 0) {
            $sigmaX = 0.3 * (($kw - 1) * 0.5 - 1) + 0.8;
        }
        if ($sigmaY <= 0) {
            $sigmaY = $sigmaX;
        }

        // Generate Gaussian kernel
        $kernel = self::getGaussianKernel($kw, $kh, $sigmaX, $sigmaY);

        return self::applyKernel($src, $kernel);
    }

    /**
     * Apply median blur
     *
     * @param Mat $src Source image
     * @param int $ksize Kernel size (must be odd)
     * @return Mat Blurred image
     */
    public static function medianBlur(Mat $src, int $ksize): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        if ($ksize % 2 === 0) $ksize++;

        $width = $src->cols;
        $height = $src->rows;
        $half = (int)($ksize / 2);

        $dst = $src->copy();
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rValues = [];
                $gValues = [];
                $bValues = [];

                for ($ky = -$half; $ky <= $half; $ky++) {
                    for ($kx = -$half; $kx <= $half; $kx++) {
                        $px = max(0, min($width - 1, $x + $kx));
                        $py = max(0, min($height - 1, $y + $ky));

                        $rgb = imagecolorat($srcImage, $px, $py);
                        $rValues[] = ($rgb >> 16) & 0xFF;
                        $gValues[] = ($rgb >> 8) & 0xFF;
                        $bValues[] = $rgb & 0xFF;
                    }
                }

                sort($rValues);
                sort($gValues);
                sort($bValues);

                $medianIndex = (int)(count($rValues) / 2);
                $r = $rValues[$medianIndex];
                $g = $gValues[$medianIndex];
                $b = $bValues[$medianIndex];

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Apply bilateral filter
     *
     * @param Mat $src Source image
     * @param int $d Diameter of pixel neighborhood
     * @param float $sigmaColor Filter sigma in color space
     * @param float $sigmaSpace Filter sigma in coordinate space
     * @return Mat Filtered image
     */
    public static function bilateralFilter(Mat $src, int $d, float $sigmaColor, float $sigmaSpace): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $width = $src->cols;
        $height = $src->rows;
        $half = (int)($d / 2);

        $dst = $src->copy();
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $centerRgb = imagecolorat($srcImage, $x, $y);
                $centerR = ($centerRgb >> 16) & 0xFF;
                $centerG = ($centerRgb >> 8) & 0xFF;
                $centerB = $centerRgb & 0xFF;

                $sumR = $sumG = $sumB = $sumWeight = 0;

                for ($ky = -$half; $ky <= $half; $ky++) {
                    for ($kx = -$half; $kx <= $half; $kx++) {
                        $px = max(0, min($width - 1, $x + $kx));
                        $py = max(0, min($height - 1, $y + $ky));

                        $rgb = imagecolorat($srcImage, $px, $py);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;

                        // Spatial weight
                        $spatialDist = sqrt($kx * $kx + $ky * $ky);
                        $spatialWeight = exp(-($spatialDist * $spatialDist) / (2 * $sigmaSpace * $sigmaSpace));

                        // Color weight
                        $colorDist = sqrt(
                            pow($r - $centerR, 2) +
                            pow($g - $centerG, 2) +
                            pow($b - $centerB, 2)
                        );
                        $colorWeight = exp(-($colorDist * $colorDist) / (2 * $sigmaColor * $sigmaColor));

                        $weight = $spatialWeight * $colorWeight;
                        $sumR += $r * $weight;
                        $sumG += $g * $weight;
                        $sumB += $b * $weight;
                        $sumWeight += $weight;
                    }
                }

                if ($sumWeight > 0) {
                    $r = (int)($sumR / $sumWeight);
                    $g = (int)($sumG / $sumWeight);
                    $b = (int)($sumB / $sumWeight);
                    $color = imagecolorallocate($dstImage, $r, $g, $b);
                    imagesetpixel($dstImage, $x, $y, $color);
                }
            }
        }

        return $dst;
    }

    /**
     * Apply 2D convolution filter
     *
     * @param Mat $src Source image
     * @param array $kernel 2D kernel array
     * @return Mat Filtered image
     */
    public static function filter2D(Mat $src, array $kernel): Mat
    {
        return self::applyKernel($src, $kernel);
    }

    /**
     * Generate Gaussian kernel
     */
    private static function getGaussianKernel(int $kw, int $kh, float $sigmaX, float $sigmaY): array
    {
        $kernel = [];
        $sum = 0;
        $halfKw = (int)($kw / 2);
        $halfKh = (int)($kh / 2);

        for ($y = -$halfKh; $y <= $halfKh; $y++) {
            $row = [];
            for ($x = -$halfKw; $x <= $halfKw; $x++) {
                $value = exp(-(($x * $x) / (2 * $sigmaX * $sigmaX) + ($y * $y) / (2 * $sigmaY * $sigmaY)));
                $row[] = $value;
                $sum += $value;
            }
            $kernel[] = $row;
        }

        // Normalize
        for ($y = 0; $y < $kh; $y++) {
            for ($x = 0; $x < $kw; $x++) {
                $kernel[$y][$x] /= $sum;
            }
        }

        return $kernel;
    }

    /**
     * Apply convolution kernel
     */
    private static function applyKernel(Mat $src, array $kernel): Mat
    {
        if ($src->empty() || empty($kernel)) {
            return new Mat();
        }

        $width = $src->cols;
        $height = $src->rows;
        $kh = count($kernel);
        $kw = count($kernel[0]);
        $halfKh = (int)($kh / 2);
        $halfKw = (int)($kw / 2);

        $dst = $src->copy();
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $sumR = $sumG = $sumB = 0;

                for ($ky = 0; $ky < $kh; $ky++) {
                    for ($kx = 0; $kx < $kw; $kx++) {
                        $px = max(0, min($width - 1, $x + $kx - $halfKw));
                        $py = max(0, min($height - 1, $y + $ky - $halfKh));

                        $rgb = imagecolorat($srcImage, $px, $py);
                        $weight = $kernel[$ky][$kx];

                        $sumR += (($rgb >> 16) & 0xFF) * $weight;
                        $sumG += (($rgb >> 8) & 0xFF) * $weight;
                        $sumB += ($rgb & 0xFF) * $weight;
                    }
                }

                $r = max(0, min(255, (int)$sumR));
                $g = max(0, min(255, (int)$sumG));
                $b = max(0, min(255, (int)$sumB));

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Sharpen image
     *
     * @param Mat $src Source image
     * @param float $strength Sharpening strength (default 1.0)
     * @return Mat Sharpened image
     */
    public static function sharpen(Mat $src, float $strength = 1.0): Mat
    {
        $kernel = [
            [0, -$strength, 0],
            [-$strength, 1 + 4 * $strength, -$strength],
            [0, -$strength, 0]
        ];
        return self::applyKernel($src, $kernel);
    }

    /**
     * Apply emboss effect
     *
     * @param Mat $src Source image
     * @return Mat Embossed image
     */
    public static function emboss(Mat $src): Mat
    {
        $kernel = [
            [-2, -1, 0],
            [-1, 1, 1],
            [0, 1, 2]
        ];
        return self::applyKernel($src, $kernel);
    }
}
