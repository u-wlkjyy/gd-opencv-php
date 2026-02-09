<?php

namespace CV;

/**
 * Histogram functions
 */
class Histogram
{
    /**
     * Calculate histogram
     *
     * @param Mat $src Source image
     * @param array $channels Channel indices
     * @param Mat|null $mask Optional mask
     * @param array $histSize Number of bins for each channel
     * @param array $ranges Range for each channel
     * @return array Histogram data
     */
    public static function calcHist(Mat $src, array $channels, ?Mat $mask, array $histSize, array $ranges): array
    {
        if ($src->empty()) {
            return [];
        }

        $histograms = [];
        $srcImage = $src->getGdImage();
        $maskImage = $mask ? $mask->getGdImage() : null;
        $width = $src->cols;
        $height = $src->rows;

        foreach ($channels as $idx => $channel) {
            $bins = $histSize[$idx] ?? 256;
            $min = $ranges[$idx * 2] ?? 0;
            $max = $ranges[$idx * 2 + 1] ?? 256;
            $binWidth = ($max - $min) / $bins;

            $hist = array_fill(0, $bins, 0);

            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    // Check mask
                    if ($maskImage) {
                        $maskVal = imagecolorat($maskImage, $x, $y) & 0xFF;
                        if ($maskVal === 0) {
                            continue;
                        }
                    }

                    $rgb = imagecolorat($srcImage, $x, $y);

                    // Extract channel value (BGR order)
                    switch ($channel) {
                        case 0: // Blue
                            $val = $rgb & 0xFF;
                            break;
                        case 1: // Green
                            $val = ($rgb >> 8) & 0xFF;
                            break;
                        case 2: // Red
                            $val = ($rgb >> 16) & 0xFF;
                            break;
                        default:
                            $val = ($rgb >> 16) & 0xFF;
                    }

                    $binIdx = min($bins - 1, max(0, (int)(($val - $min) / $binWidth)));
                    $hist[$binIdx]++;
                }
            }

            $histograms[] = $hist;
        }

        return $histograms;
    }

    /**
     * Equalize histogram
     *
     * @param Mat $src Source image (grayscale)
     * @return Mat Equalized image
     */
    public static function equalizeHist(Mat $src): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $width = $src->cols;
        $height = $src->rows;
        $totalPixels = $width * $height;

        // Calculate histogram
        $histogram = array_fill(0, 256, 0);
        $srcImage = $src->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;
                $histogram[$gray]++;
            }
        }

        // Calculate cumulative distribution function (CDF)
        $cdf = [];
        $cdf[0] = $histogram[0];
        for ($i = 1; $i < 256; $i++) {
            $cdf[$i] = $cdf[$i - 1] + $histogram[$i];
        }

        // Find minimum non-zero CDF value
        $cdfMin = 0;
        for ($i = 0; $i < 256; $i++) {
            if ($cdf[$i] > 0) {
                $cdfMin = $cdf[$i];
                break;
            }
        }

        // Build lookup table
        $lut = [];
        for ($i = 0; $i < 256; $i++) {
            if ($cdf[$i] === 0) {
                $lut[$i] = 0;
            } else {
                $lut[$i] = (int)round(($cdf[$i] - $cdfMin) / ($totalPixels - $cdfMin) * 255);
            }
        }

        // Apply lookup table
        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = 1;
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;
                $newVal = $lut[$gray];
                $color = imagecolorallocate($dstImage, $newVal, $newVal, $newVal);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        $dst->shape = [$height, $width];
        return $dst;
    }

    /**
     * Normalize histogram
     *
     * @param array $hist Input histogram
     * @param float $alpha Norm value or lower range boundary
     * @param float $beta Upper range boundary
     * @return array Normalized histogram
     */
    public static function normalize(array $hist, float $alpha = 0, float $beta = 1): array
    {
        $min = min($hist);
        $max = max($hist);
        $range = $max - $min;

        if ($range === 0) {
            return array_fill(0, count($hist), $alpha);
        }

        $normalized = [];
        foreach ($hist as $val) {
            $normalized[] = $alpha + ($val - $min) / $range * ($beta - $alpha);
        }

        return $normalized;
    }

    /**
     * Compare two histograms
     *
     * @param array $hist1 First histogram
     * @param array $hist2 Second histogram
     * @param int $method Comparison method (0=correlation, 1=chi-square, 2=intersection, 3=Bhattacharyya)
     * @return float Comparison result
     */
    public static function compareHist(array $hist1, array $hist2, int $method = 0): float
    {
        $n = min(count($hist1), count($hist2));

        switch ($method) {
            case 0: // Correlation
                $mean1 = array_sum($hist1) / $n;
                $mean2 = array_sum($hist2) / $n;

                $num = 0;
                $den1 = 0;
                $den2 = 0;

                for ($i = 0; $i < $n; $i++) {
                    $d1 = $hist1[$i] - $mean1;
                    $d2 = $hist2[$i] - $mean2;
                    $num += $d1 * $d2;
                    $den1 += $d1 * $d1;
                    $den2 += $d2 * $d2;
                }

                return ($den1 * $den2 > 0) ? $num / sqrt($den1 * $den2) : 0;

            case 1: // Chi-Square
                $sum = 0;
                for ($i = 0; $i < $n; $i++) {
                    if ($hist1[$i] > 0) {
                        $sum += pow($hist1[$i] - $hist2[$i], 2) / $hist1[$i];
                    }
                }
                return $sum;

            case 2: // Intersection
                $sum = 0;
                for ($i = 0; $i < $n; $i++) {
                    $sum += min($hist1[$i], $hist2[$i]);
                }
                return $sum;

            case 3: // Bhattacharyya
                $sum1 = array_sum($hist1);
                $sum2 = array_sum($hist2);
                $sum = 0;

                for ($i = 0; $i < $n; $i++) {
                    $sum += sqrt(($hist1[$i] / $sum1) * ($hist2[$i] / $sum2));
                }

                return sqrt(1 - $sum);

            default:
                return 0;
        }
    }
}
