<?php

namespace CV;

/**
 * Geometric transformations
 */
class Transform
{
    /**
     * Get rotation matrix for 2D rotation
     *
     * @param array $center Center of rotation [x, y]
     * @param float $angle Rotation angle in degrees
     * @param float $scale Scale factor
     * @return array 2x3 transformation matrix
     */
    public static function getRotationMatrix2D(array $center, float $angle, float $scale = 1.0): array
    {
        $rad = deg2rad($angle);
        $cos = cos($rad) * $scale;
        $sin = sin($rad) * $scale;
        $cx = $center[0];
        $cy = $center[1];

        return [
            [$cos, $sin, (1 - $cos) * $cx - $sin * $cy],
            [-$sin, $cos, $sin * $cx + (1 - $cos) * $cy]
        ];
    }

    /**
     * Apply affine transformation
     *
     * @param Mat $src Source image
     * @param array $M 2x3 transformation matrix
     * @param array $dsize Output size [width, height]
     * @param int $flags Interpolation method
     * @param int $borderMode Border mode
     * @param array $borderValue Border value
     * @return Mat Transformed image
     */
    public static function warpAffine(Mat $src, array $M, array $dsize, int $flags = INTER_LINEAR, int $borderMode = BORDER_CONSTANT, array $borderValue = [0, 0, 0]): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $dstWidth = (int)$dsize[0];
        $dstHeight = (int)$dsize[1];

        if ($dstWidth <= 0 || $dstHeight <= 0) {
            $dstWidth = $src->cols;
            $dstHeight = $src->rows;
        }

        $dst = new Mat($dstHeight, $dstWidth, $src->dtype);
        $dst->channels = $src->channels;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        $srcWidth = $src->cols;
        $srcHeight = $src->rows;

        // Calculate inverse matrix
        $det = $M[0][0] * $M[1][1] - $M[0][1] * $M[1][0];
        if (abs($det) < 1e-10) {
            return $dst;
        }

        $invM = [
            [$M[1][1] / $det, -$M[0][1] / $det, ($M[0][1] * $M[1][2] - $M[1][1] * $M[0][2]) / $det],
            [-$M[1][0] / $det, $M[0][0] / $det, ($M[1][0] * $M[0][2] - $M[0][0] * $M[1][2]) / $det]
        ];

        // Fill with border value
        $b = (int)($borderValue[0] ?? 0);
        $g = (int)($borderValue[1] ?? 0);
        $r = (int)($borderValue[2] ?? 0);
        $bgColor = imagecolorallocate($dstImage, $r, $g, $b);
        imagefilledrectangle($dstImage, 0, 0, $dstWidth - 1, $dstHeight - 1, $bgColor);

        for ($dy = 0; $dy < $dstHeight; $dy++) {
            for ($dx = 0; $dx < $dstWidth; $dx++) {
                // Map destination to source
                $sx = $invM[0][0] * $dx + $invM[0][1] * $dy + $invM[0][2];
                $sy = $invM[1][0] * $dx + $invM[1][1] * $dy + $invM[1][2];

                if ($sx >= 0 && $sx < $srcWidth - 1 && $sy >= 0 && $sy < $srcHeight - 1) {
                    if ($flags === INTER_NEAREST) {
                        $color = imagecolorat($srcImage, (int)round($sx), (int)round($sy));
                    } else {
                        // Bilinear interpolation
                        $x0 = (int)floor($sx);
                        $y0 = (int)floor($sy);
                        $x1 = $x0 + 1;
                        $y1 = $y0 + 1;
                        $fx = $sx - $x0;
                        $fy = $sy - $y0;

                        $c00 = imagecolorat($srcImage, $x0, $y0);
                        $c10 = imagecolorat($srcImage, $x1, $y0);
                        $c01 = imagecolorat($srcImage, $x0, $y1);
                        $c11 = imagecolorat($srcImage, $x1, $y1);

                        $r = (int)(
                            (1 - $fx) * (1 - $fy) * (($c00 >> 16) & 0xFF) +
                            $fx * (1 - $fy) * (($c10 >> 16) & 0xFF) +
                            (1 - $fx) * $fy * (($c01 >> 16) & 0xFF) +
                            $fx * $fy * (($c11 >> 16) & 0xFF)
                        );
                        $g = (int)(
                            (1 - $fx) * (1 - $fy) * (($c00 >> 8) & 0xFF) +
                            $fx * (1 - $fy) * (($c10 >> 8) & 0xFF) +
                            (1 - $fx) * $fy * (($c01 >> 8) & 0xFF) +
                            $fx * $fy * (($c11 >> 8) & 0xFF)
                        );
                        $b = (int)(
                            (1 - $fx) * (1 - $fy) * ($c00 & 0xFF) +
                            $fx * (1 - $fy) * ($c10 & 0xFF) +
                            (1 - $fx) * $fy * ($c01 & 0xFF) +
                            $fx * $fy * ($c11 & 0xFF)
                        );

                        $color = imagecolorallocate($dstImage, $r, $g, $b);
                    }
                    imagesetpixel($dstImage, $dx, $dy, $color);
                }
            }
        }

        return $dst;
    }

    /**
     * Apply perspective transformation
     *
     * @param Mat $src Source image
     * @param array $M 3x3 transformation matrix
     * @param array $dsize Output size [width, height]
     * @param int $flags Interpolation method
     * @return Mat Transformed image
     */
    public static function warpPerspective(Mat $src, array $M, array $dsize, int $flags = INTER_LINEAR): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $dstWidth = (int)$dsize[0];
        $dstHeight = (int)$dsize[1];

        $dst = new Mat($dstHeight, $dstWidth, $src->dtype);
        $dst->channels = $src->channels;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        $srcWidth = $src->cols;
        $srcHeight = $src->rows;

        // Inverse perspective matrix
        $invM = self::invertMatrix3x3($M);
        if ($invM === null) {
            return $dst;
        }

        for ($dy = 0; $dy < $dstHeight; $dy++) {
            for ($dx = 0; $dx < $dstWidth; $dx++) {
                // Map destination to source (homogeneous coordinates)
                $w = $invM[2][0] * $dx + $invM[2][1] * $dy + $invM[2][2];
                if (abs($w) < 1e-10) continue;

                $sx = ($invM[0][0] * $dx + $invM[0][1] * $dy + $invM[0][2]) / $w;
                $sy = ($invM[1][0] * $dx + $invM[1][1] * $dy + $invM[1][2]) / $w;

                if ($sx >= 0 && $sx < $srcWidth - 1 && $sy >= 0 && $sy < $srcHeight - 1) {
                    $x0 = (int)floor($sx);
                    $y0 = (int)floor($sy);
                    $color = imagecolorat($srcImage, $x0, $y0);
                    imagesetpixel($dstImage, $dx, $dy, $color);
                }
            }
        }

        return $dst;
    }

    /**
     * Get perspective transformation matrix from 4 point correspondences
     *
     * @param array $src Source points (4 points)
     * @param array $dst Destination points (4 points)
     * @return array 3x3 transformation matrix
     */
    public static function getPerspectiveTransform(array $src, array $dst): array
    {
        // Simplified implementation using direct linear transform
        $A = [];
        $b = [];

        for ($i = 0; $i < 4; $i++) {
            $sx = $src[$i][0];
            $sy = $src[$i][1];
            $dx = $dst[$i][0];
            $dy = $dst[$i][1];

            $A[] = [$sx, $sy, 1, 0, 0, 0, -$dx * $sx, -$dx * $sy];
            $A[] = [0, 0, 0, $sx, $sy, 1, -$dy * $sx, -$dy * $sy];
            $b[] = $dx;
            $b[] = $dy;
        }

        // Solve using simple Gaussian elimination (simplified)
        // For production, use proper matrix solving
        $h = self::solveLinearSystem($A, $b);

        if ($h === null) {
            return [[1, 0, 0], [0, 1, 0], [0, 0, 1]];
        }

        return [
            [$h[0], $h[1], $h[2]],
            [$h[3], $h[4], $h[5]],
            [$h[6], $h[7], 1]
        ];
    }

    /**
     * Get affine transformation matrix from 3 point correspondences
     *
     * @param array $src Source points (3 points)
     * @param array $dst Destination points (3 points)
     * @return array 2x3 transformation matrix
     */
    public static function getAffineTransform(array $src, array $dst): array
    {
        $x1 = $src[0][0]; $y1 = $src[0][1];
        $x2 = $src[1][0]; $y2 = $src[1][1];
        $x3 = $src[2][0]; $y3 = $src[2][1];

        $u1 = $dst[0][0]; $v1 = $dst[0][1];
        $u2 = $dst[1][0]; $v2 = $dst[1][1];
        $u3 = $dst[2][0]; $v3 = $dst[2][1];

        $det = $x1 * ($y2 - $y3) - $y1 * ($x2 - $x3) + ($x2 * $y3 - $x3 * $y2);

        if (abs($det) < 1e-10) {
            return [[1, 0, 0], [0, 1, 0]];
        }

        $a = (($u1 * ($y2 - $y3) - $y1 * ($u2 - $u3) + ($u2 * $y3 - $u3 * $y2))) / $det;
        $b = (($x1 * ($u2 - $u3) - $u1 * ($x2 - $x3) + ($x2 * $u3 - $x3 * $u2))) / $det;
        $c = (($x1 * ($y2 * $u3 - $y3 * $u2) - $y1 * ($x2 * $u3 - $x3 * $u2) + $u1 * ($x2 * $y3 - $x3 * $y2))) / $det;

        $d = (($v1 * ($y2 - $y3) - $y1 * ($v2 - $v3) + ($v2 * $y3 - $v3 * $y2))) / $det;
        $e = (($x1 * ($v2 - $v3) - $v1 * ($x2 - $x3) + ($x2 * $v3 - $x3 * $v2))) / $det;
        $f = (($x1 * ($y2 * $v3 - $y3 * $v2) - $y1 * ($x2 * $v3 - $x3 * $v2) + $v1 * ($x2 * $y3 - $x3 * $y2))) / $det;

        return [[$a, $b, $c], [$d, $e, $f]];
    }

    /**
     * Remap image using coordinate maps
     *
     * @param Mat $src Source image
     * @param Mat $mapX X coordinate map
     * @param Mat $mapY Y coordinate map
     * @param int $interpolation Interpolation method
     * @return Mat Remapped image
     */
    public static function remap(Mat $src, Mat $mapX, Mat $mapY, int $interpolation = INTER_LINEAR): Mat
    {
        if ($src->empty() || $mapX->empty() || $mapY->empty()) {
            return new Mat();
        }

        $dstWidth = $mapX->cols;
        $dstHeight = $mapX->rows;

        $dst = new Mat($dstHeight, $dstWidth, $src->dtype);
        $dst->channels = $src->channels;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        $srcWidth = $src->cols;
        $srcHeight = $src->rows;

        for ($dy = 0; $dy < $dstHeight; $dy++) {
            for ($dx = 0; $dx < $dstWidth; $dx++) {
                $mapXVal = $mapX->at($dy, $dx);
                $mapYVal = $mapY->at($dy, $dx);

                $sx = is_array($mapXVal) ? $mapXVal[0] : $mapXVal;
                $sy = is_array($mapYVal) ? $mapYVal[0] : $mapYVal;

                if ($sx >= 0 && $sx < $srcWidth && $sy >= 0 && $sy < $srcHeight) {
                    $color = imagecolorat($srcImage, (int)$sx, (int)$sy);
                    imagesetpixel($dstImage, $dx, $dy, $color);
                }
            }
        }

        return $dst;
    }

    /**
     * Invert 3x3 matrix
     */
    private static function invertMatrix3x3(array $M): ?array
    {
        $det = $M[0][0] * ($M[1][1] * $M[2][2] - $M[1][2] * $M[2][1])
             - $M[0][1] * ($M[1][0] * $M[2][2] - $M[1][2] * $M[2][0])
             + $M[0][2] * ($M[1][0] * $M[2][1] - $M[1][1] * $M[2][0]);

        if (abs($det) < 1e-10) {
            return null;
        }

        $inv = [];
        $inv[0][0] = ($M[1][1] * $M[2][2] - $M[1][2] * $M[2][1]) / $det;
        $inv[0][1] = ($M[0][2] * $M[2][1] - $M[0][1] * $M[2][2]) / $det;
        $inv[0][2] = ($M[0][1] * $M[1][2] - $M[0][2] * $M[1][1]) / $det;
        $inv[1][0] = ($M[1][2] * $M[2][0] - $M[1][0] * $M[2][2]) / $det;
        $inv[1][1] = ($M[0][0] * $M[2][2] - $M[0][2] * $M[2][0]) / $det;
        $inv[1][2] = ($M[0][2] * $M[1][0] - $M[0][0] * $M[1][2]) / $det;
        $inv[2][0] = ($M[1][0] * $M[2][1] - $M[1][1] * $M[2][0]) / $det;
        $inv[2][1] = ($M[0][1] * $M[2][0] - $M[0][0] * $M[2][1]) / $det;
        $inv[2][2] = ($M[0][0] * $M[1][1] - $M[0][1] * $M[1][0]) / $det;

        return $inv;
    }

    /**
     * Solve linear system (simplified Gaussian elimination)
     */
    private static function solveLinearSystem(array $A, array $b): ?array
    {
        $n = count($b);

        // Augment matrix
        for ($i = 0; $i < $n; $i++) {
            $A[$i][] = $b[$i];
        }

        // Forward elimination
        for ($i = 0; $i < $n; $i++) {
            // Find pivot
            $maxRow = $i;
            for ($k = $i + 1; $k < $n; $k++) {
                if (abs($A[$k][$i]) > abs($A[$maxRow][$i])) {
                    $maxRow = $k;
                }
            }
            $temp = $A[$i];
            $A[$i] = $A[$maxRow];
            $A[$maxRow] = $temp;

            if (abs($A[$i][$i]) < 1e-10) {
                return null;
            }

            for ($k = $i + 1; $k < $n; $k++) {
                $factor = $A[$k][$i] / $A[$i][$i];
                for ($j = $i; $j <= $n; $j++) {
                    $A[$k][$j] -= $factor * $A[$i][$j];
                }
            }
        }

        // Back substitution
        $x = array_fill(0, $n, 0);
        for ($i = $n - 1; $i >= 0; $i--) {
            $x[$i] = $A[$i][$n];
            for ($j = $i + 1; $j < $n; $j++) {
                $x[$i] -= $A[$i][$j] * $x[$j];
            }
            $x[$i] /= $A[$i][$i];
        }

        return $x;
    }
}
