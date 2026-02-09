<?php

namespace CV;

/**
 * Threshold and binarization functions
 */
class Threshold
{
    /**
     * Apply fixed-level threshold to image
     *
     * @param Mat $src Source image
     * @param float $thresh Threshold value
     * @param float $maxval Maximum value
     * @param int $type Threshold type
     * @return array [threshold_value, thresholded_image]
     */
    public static function threshold(Mat $src, float $thresh, float $maxval, int $type): array
    {
        if ($src->empty()) {
            return [0, new Mat()];
        }

        $width = $src->cols;
        $height = $src->rows;
        $useOtsu = ($type & THRESH_OTSU) !== 0;
        $useTriangle = ($type & THRESH_TRIANGLE) !== 0;
        $threshType = $type & 0x07; // Mask out OTSU and TRIANGLE flags

        // Calculate threshold using Otsu's method if requested
        if ($useOtsu) {
            $thresh = self::otsuThreshold($src);
        } elseif ($useTriangle) {
            $thresh = self::triangleThreshold($src);
        }

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = 1;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                // Use grayscale value
                $gray = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                $val = 0;

                switch ($threshType) {
                    case THRESH_BINARY:
                        $val = $gray > $thresh ? (int)$maxval : 0;
                        break;
                    case THRESH_BINARY_INV:
                        $val = $gray > $thresh ? 0 : (int)$maxval;
                        break;
                    case THRESH_TRUNC:
                        $val = $gray > $thresh ? (int)$thresh : $gray;
                        break;
                    case THRESH_TOZERO:
                        $val = $gray > $thresh ? $gray : 0;
                        break;
                    case THRESH_TOZERO_INV:
                        $val = $gray > $thresh ? 0 : $gray;
                        break;
                }

                $color = imagecolorallocate($dstImage, $val, $val, $val);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        $dst->shape = [$height, $width];
        return [$thresh, $dst];
    }

    /**
     * Apply adaptive threshold
     *
     * @param Mat $src Source image
     * @param float $maxValue Maximum value
     * @param int $adaptiveMethod Adaptive method
     * @param int $thresholdType Threshold type
     * @param int $blockSize Block size (odd number)
     * @param float $C Constant subtracted from mean
     * @return Mat Thresholded image
     */
    public static function adaptiveThreshold(Mat $src, float $maxValue, int $adaptiveMethod, int $thresholdType, int $blockSize, float $C): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        // Ensure odd block size
        if ($blockSize % 2 === 0) {
            $blockSize++;
        }

        $width = $src->cols;
        $height = $src->rows;
        $half = (int)($blockSize / 2);

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = 1;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        // Pre-compute grayscale values
        $gray = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $gray[$y][$x] = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
            }
        }

        // Generate Gaussian weights if needed
        $gaussianWeights = null;
        if ($adaptiveMethod === ADAPTIVE_THRESH_GAUSSIAN_C) {
            $gaussianWeights = self::getGaussianWeights($blockSize);
        }

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $sum = 0;
                $count = 0;
                $weightSum = 0;

                for ($ky = -$half; $ky <= $half; $ky++) {
                    for ($kx = -$half; $kx <= $half; $kx++) {
                        $px = max(0, min($width - 1, $x + $kx));
                        $py = max(0, min($height - 1, $y + $ky));

                        if ($adaptiveMethod === ADAPTIVE_THRESH_MEAN_C) {
                            $sum += $gray[$py][$px];
                            $count++;
                        } else {
                            $weight = $gaussianWeights[$ky + $half][$kx + $half];
                            $sum += $gray[$py][$px] * $weight;
                            $weightSum += $weight;
                        }
                    }
                }

                if ($adaptiveMethod === ADAPTIVE_THRESH_MEAN_C) {
                    $thresh = ($sum / $count) - $C;
                } else {
                    $thresh = ($sum / $weightSum) - $C;
                }

                $pixelValue = $gray[$y][$x];

                if ($thresholdType === THRESH_BINARY) {
                    $val = $pixelValue > $thresh ? (int)$maxValue : 0;
                } else {
                    $val = $pixelValue > $thresh ? 0 : (int)$maxValue;
                }

                $color = imagecolorallocate($dstImage, $val, $val, $val);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        $dst->shape = [$height, $width];
        return $dst;
    }

    /**
     * In range threshold (for color filtering)
     *
     * @param Mat $src Source image
     * @param array $lowerb Lower boundary [B, G, R] or [H, S, V]
     * @param array $upperb Upper boundary [B, G, R] or [H, S, V]
     * @return Mat Binary mask
     */
    public static function inRange(Mat $src, array $lowerb, array $upperb): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $width = $src->cols;
        $height = $src->rows;

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = 1;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        $lb = [(int)($lowerb[0] ?? 0), (int)($lowerb[1] ?? 0), (int)($lowerb[2] ?? 0)];
        $ub = [(int)($upperb[0] ?? 255), (int)($upperb[1] ?? 255), (int)($upperb[2] ?? 255)];

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                // Check if pixel is in range (BGR order)
                $inRange = ($b >= $lb[0] && $b <= $ub[0]) &&
                           ($g >= $lb[1] && $g <= $ub[1]) &&
                           ($r >= $lb[2] && $r <= $ub[2]);

                $val = $inRange ? 255 : 0;
                $color = imagecolorallocate($dstImage, $val, $val, $val);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        $dst->shape = [$height, $width];
        return $dst;
    }

    /**
     * Calculate Otsu's threshold
     */
    private static function otsuThreshold(Mat $src): float
    {
        $histogram = array_fill(0, 256, 0);
        $srcImage = $src->getGdImage();
        $width = $src->cols;
        $height = $src->rows;
        $totalPixels = $width * $height;

        // Build histogram
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $gray = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                $histogram[$gray]++;
            }
        }

        // Calculate total mean
        $sum = 0;
        for ($i = 0; $i < 256; $i++) {
            $sum += $i * $histogram[$i];
        }

        // Find optimal threshold
        $sumB = 0;
        $wB = 0;
        $maxVariance = 0;
        $threshold = 0;

        for ($t = 0; $t < 256; $t++) {
            $wB += $histogram[$t];
            if ($wB === 0) continue;

            $wF = $totalPixels - $wB;
            if ($wF === 0) break;

            $sumB += $t * $histogram[$t];

            $mB = $sumB / $wB;
            $mF = ($sum - $sumB) / $wF;

            $variance = $wB * $wF * ($mB - $mF) * ($mB - $mF);

            if ($variance > $maxVariance) {
                $maxVariance = $variance;
                $threshold = $t;
            }
        }

        return $threshold;
    }

    /**
     * Calculate triangle threshold
     */
    private static function triangleThreshold(Mat $src): float
    {
        $histogram = array_fill(0, 256, 0);
        $srcImage = $src->getGdImage();
        $width = $src->cols;
        $height = $src->rows;

        // Build histogram
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $gray = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                $histogram[$gray]++;
            }
        }

        // Find peak
        $maxVal = 0;
        $maxIdx = 0;
        for ($i = 0; $i < 256; $i++) {
            if ($histogram[$i] > $maxVal) {
                $maxVal = $histogram[$i];
                $maxIdx = $i;
            }
        }

        // Find min non-zero on right
        $minIdx = 255;
        for ($i = 255; $i >= 0; $i--) {
            if ($histogram[$i] > 0) {
                $minIdx = $i;
                break;
            }
        }

        // Calculate threshold using triangle method
        $maxDist = 0;
        $threshold = $maxIdx;

        for ($i = $maxIdx; $i <= $minIdx; $i++) {
            $dist = abs(($minIdx - $maxIdx) * $histogram[$i] - ($histogram[$minIdx] - $maxVal) * ($i - $maxIdx));
            if ($dist > $maxDist) {
                $maxDist = $dist;
                $threshold = $i;
            }
        }

        return $threshold;
    }

    /**
     * Generate Gaussian weights for adaptive threshold
     */
    private static function getGaussianWeights(int $size): array
    {
        $weights = [];
        $half = (int)($size / 2);
        $sigma = $size / 6.0;

        for ($y = -$half; $y <= $half; $y++) {
            $row = [];
            for ($x = -$half; $x <= $half; $x++) {
                $row[] = exp(-($x * $x + $y * $y) / (2 * $sigma * $sigma));
            }
            $weights[] = $row;
        }

        return $weights;
    }
}
