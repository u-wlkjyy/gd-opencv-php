<?php

namespace CV;

/**
 * Edge detection and gradient functions
 */
class Edge
{
    /**
     * Canny edge detection
     *
     * @param Mat $src Source image (preferably grayscale)
     * @param float $threshold1 First threshold for hysteresis
     * @param float $threshold2 Second threshold for hysteresis
     * @param int $apertureSize Aperture size for Sobel operator
     * @return Mat Edge image
     */
    public static function Canny(Mat $src, float $threshold1, float $threshold2, int $apertureSize = 3): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        // Convert to grayscale if needed
        if ($src->channels > 1) {
            $gray = CV::cvtColor($src, COLOR_BGR2GRAY);
        } else {
            $gray = $src->copy();
        }

        // Apply Gaussian blur
        $blurred = Filter::GaussianBlur($gray, [5, 5], 1.4);

        // Get gradients using Sobel
        $gradX = self::Sobel($blurred, CV_8U, 1, 0, $apertureSize);
        $gradY = self::Sobel($blurred, CV_8U, 0, 1, $apertureSize);

        $width = $src->cols;
        $height = $src->rows;

        // Calculate magnitude and direction
        $magnitude = [];
        $direction = [];

        $gxImage = $gradX->getGdImage();
        $gyImage = $gradY->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $gx = (imagecolorat($gxImage, $x, $y) & 0xFF) - 128;
                $gy = (imagecolorat($gyImage, $x, $y) & 0xFF) - 128;

                $magnitude[$y][$x] = sqrt($gx * $gx + $gy * $gy);
                $direction[$y][$x] = atan2($gy, $gx) * 180 / M_PI;
            }
        }

        // Non-maximum suppression
        $suppressed = [];
        for ($y = 1; $y < $height - 1; $y++) {
            for ($x = 1; $x < $width - 1; $x++) {
                $angle = $direction[$y][$x];

                // Quantize angle to 0, 45, 90, 135
                if (($angle >= -22.5 && $angle < 22.5) || ($angle >= 157.5 || $angle < -157.5)) {
                    $neighbor1 = $magnitude[$y][$x - 1];
                    $neighbor2 = $magnitude[$y][$x + 1];
                } elseif (($angle >= 22.5 && $angle < 67.5) || ($angle >= -157.5 && $angle < -112.5)) {
                    $neighbor1 = $magnitude[$y - 1][$x + 1];
                    $neighbor2 = $magnitude[$y + 1][$x - 1];
                } elseif (($angle >= 67.5 && $angle < 112.5) || ($angle >= -112.5 && $angle < -67.5)) {
                    $neighbor1 = $magnitude[$y - 1][$x];
                    $neighbor2 = $magnitude[$y + 1][$x];
                } else {
                    $neighbor1 = $magnitude[$y - 1][$x - 1];
                    $neighbor2 = $magnitude[$y + 1][$x + 1];
                }

                if ($magnitude[$y][$x] >= $neighbor1 && $magnitude[$y][$x] >= $neighbor2) {
                    $suppressed[$y][$x] = $magnitude[$y][$x];
                } else {
                    $suppressed[$y][$x] = 0;
                }
            }
        }

        // Double thresholding and hysteresis
        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = 1;
        $dstImage = $dst->getGdImage();

        $strong = 255;
        $weak = 50;

        $edges = [];
        for ($y = 1; $y < $height - 1; $y++) {
            for ($x = 1; $x < $width - 1; $x++) {
                $val = $suppressed[$y][$x] ?? 0;

                if ($val >= $threshold2) {
                    $edges[$y][$x] = $strong;
                } elseif ($val >= $threshold1) {
                    $edges[$y][$x] = $weak;
                } else {
                    $edges[$y][$x] = 0;
                }
            }
        }

        // Hysteresis - connect weak edges to strong edges
        for ($y = 1; $y < $height - 1; $y++) {
            for ($x = 1; $x < $width - 1; $x++) {
                if (($edges[$y][$x] ?? 0) === $weak) {
                    $hasStrongNeighbor = false;
                    for ($dy = -1; $dy <= 1; $dy++) {
                        for ($dx = -1; $dx <= 1; $dx++) {
                            if (($edges[$y + $dy][$x + $dx] ?? 0) === $strong) {
                                $hasStrongNeighbor = true;
                                break 2;
                            }
                        }
                    }
                    $edges[$y][$x] = $hasStrongNeighbor ? $strong : 0;
                }
            }
        }

        // Write to output
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $val = $edges[$y][$x] ?? 0;
                $color = imagecolorallocate($dstImage, $val, $val, $val);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        $dst->shape = [$height, $width];
        return $dst;
    }

    /**
     * Sobel derivative
     *
     * @param Mat $src Source image
     * @param int $ddepth Destination depth
     * @param int $dx Order of derivative in x
     * @param int $dy Order of derivative in y
     * @param int $ksize Kernel size (1, 3, 5, or 7)
     * @return Mat Gradient image
     */
    public static function Sobel(Mat $src, int $ddepth, int $dx, int $dy, int $ksize = 3): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        // Sobel kernels
        $kernelX3 = [
            [-1, 0, 1],
            [-2, 0, 2],
            [-1, 0, 1]
        ];

        $kernelY3 = [
            [-1, -2, -1],
            [0, 0, 0],
            [1, 2, 1]
        ];

        $kernelX5 = [
            [-1, -2, 0, 2, 1],
            [-4, -8, 0, 8, 4],
            [-6, -12, 0, 12, 6],
            [-4, -8, 0, 8, 4],
            [-1, -2, 0, 2, 1]
        ];

        $kernelY5 = [
            [-1, -4, -6, -4, -1],
            [-2, -8, -12, -8, -2],
            [0, 0, 0, 0, 0],
            [2, 8, 12, 8, 2],
            [1, 4, 6, 4, 1]
        ];

        if ($dx > 0 && $dy === 0) {
            $kernel = $ksize === 5 ? $kernelX5 : $kernelX3;
        } elseif ($dy > 0 && $dx === 0) {
            $kernel = $ksize === 5 ? $kernelY5 : $kernelY3;
        } else {
            // Combined gradient
            $gradX = self::Sobel($src, $ddepth, 1, 0, $ksize);
            $gradY = self::Sobel($src, $ddepth, 0, 1, $ksize);
            return self::addWeighted($gradX, 0.5, $gradY, 0.5, 0);
        }

        return self::applyGradientKernel($src, $kernel);
    }

    /**
     * Laplacian derivative
     *
     * @param Mat $src Source image
     * @param int $ddepth Destination depth
     * @param int $ksize Kernel size
     * @return Mat Laplacian image
     */
    public static function Laplacian(Mat $src, int $ddepth, int $ksize = 1): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        if ($ksize === 1) {
            $kernel = [
                [0, 1, 0],
                [1, -4, 1],
                [0, 1, 0]
            ];
        } else {
            $kernel = [
                [2, 0, 2],
                [0, -8, 0],
                [2, 0, 2]
            ];
        }

        return self::applyGradientKernel($src, $kernel);
    }

    /**
     * Scharr derivative (more accurate than Sobel)
     *
     * @param Mat $src Source image
     * @param int $ddepth Destination depth
     * @param int $dx Order of derivative in x
     * @param int $dy Order of derivative in y
     * @return Mat Gradient image
     */
    public static function Scharr(Mat $src, int $ddepth, int $dx, int $dy): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $kernelX = [
            [-3, 0, 3],
            [-10, 0, 10],
            [-3, 0, 3]
        ];

        $kernelY = [
            [-3, -10, -3],
            [0, 0, 0],
            [3, 10, 3]
        ];

        if ($dx > 0 && $dy === 0) {
            return self::applyGradientKernel($src, $kernelX);
        } elseif ($dy > 0 && $dx === 0) {
            return self::applyGradientKernel($src, $kernelY);
        } else {
            $gradX = self::Scharr($src, $ddepth, 1, 0);
            $gradY = self::Scharr($src, $ddepth, 0, 1);
            return self::addWeighted($gradX, 0.5, $gradY, 0.5, 0);
        }
    }

    /**
     * Apply gradient kernel (handles negative values)
     */
    private static function applyGradientKernel(Mat $src, array $kernel): Mat
    {
        $width = $src->cols;
        $height = $src->rows;
        $kh = count($kernel);
        $kw = count($kernel[0]);
        $halfKh = (int)($kh / 2);
        $halfKw = (int)($kw / 2);

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = $src->channels;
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

                // Map to 0-255 range (add 128 for signed values)
                $r = max(0, min(255, (int)(abs($sumR) / 4)));
                $g = max(0, min(255, (int)(abs($sumG) / 4)));
                $b = max(0, min(255, (int)(abs($sumB) / 4)));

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

                $r = max(0, min(255, (int)(
                    $alpha * (($rgb1 >> 16) & 0xFF) +
                    $beta * (($rgb2 >> 16) & 0xFF) +
                    $gamma
                )));
                $g = max(0, min(255, (int)(
                    $alpha * (($rgb1 >> 8) & 0xFF) +
                    $beta * (($rgb2 >> 8) & 0xFF) +
                    $gamma
                )));
                $b = max(0, min(255, (int)(
                    $alpha * ($rgb1 & 0xFF) +
                    $beta * ($rgb2 & 0xFF) +
                    $gamma
                )));

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }
}
