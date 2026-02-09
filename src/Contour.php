<?php

namespace CV;

/**
 * Contour detection and processing
 */
class Contour
{
    /**
     * Find contours in binary image
     *
     * @param Mat $src Binary source image
     * @param int $mode Contour retrieval mode
     * @param int $method Contour approximation method
     * @return array Array of contours (each contour is array of points)
     */
    public static function findContours(Mat $src, int $mode = 0, int $method = 0): array
    {
        if ($src->empty()) {
            return [];
        }

        $width = $src->cols;
        $height = $src->rows;
        $srcImage = $src->getGdImage();

        // Create binary array
        $binary = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($srcImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;
                $binary[$y][$x] = $gray > 127 ? 1 : 0;
            }
        }

        // Simple contour tracing using border following
        $visited = [];
        $contours = [];

        // 8-connectivity directions
        $dx = [1, 1, 0, -1, -1, -1, 0, 1];
        $dy = [0, 1, 1, 1, 0, -1, -1, -1];

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($binary[$y][$x] === 1 && !isset($visited["$y,$x"])) {
                    // Check if this is a border pixel
                    $isBorder = false;
                    for ($d = 0; $d < 8; $d++) {
                        $nx = $x + $dx[$d];
                        $ny = $y + $dy[$d];
                        if ($nx < 0 || $nx >= $width || $ny < 0 || $ny >= $height || $binary[$ny][$nx] === 0) {
                            $isBorder = true;
                            break;
                        }
                    }

                    if ($isBorder) {
                        $contour = self::traceContour($binary, $x, $y, $width, $height, $visited);
                        if (count($contour) > 2) {
                            $contours[] = $contour;
                        }
                    }
                }
            }
        }

        return $contours;
    }

    /**
     * Trace a single contour starting from given point
     */
    private static function traceContour(array &$binary, int $startX, int $startY, int $width, int $height, array &$visited): array
    {
        $contour = [];
        $dx = [1, 1, 0, -1, -1, -1, 0, 1];
        $dy = [0, 1, 1, 1, 0, -1, -1, -1];

        $x = $startX;
        $y = $startY;
        $dir = 0;

        do {
            $contour[] = [$x, $y];
            $visited["$y,$x"] = true;

            // Find next border pixel
            $found = false;
            for ($i = 0; $i < 8; $i++) {
                $d = ($dir + 6 + $i) % 8; // Start from dir-2
                $nx = $x + $dx[$d];
                $ny = $y + $dy[$d];

                if ($nx >= 0 && $nx < $width && $ny >= 0 && $ny < $height && $binary[$ny][$nx] === 1) {
                    $x = $nx;
                    $y = $ny;
                    $dir = $d;
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                break;
            }

        } while (!($x === $startX && $y === $startY) && count($contour) < $width * $height);

        return $contour;
    }

    /**
     * Draw contours on image
     *
     * @param Mat $img Target image
     * @param array $contours Array of contours
     * @param int $contourIdx Index of contour to draw (-1 for all)
     * @param array $color Color [B, G, R]
     * @param int $thickness Line thickness
     */
    public static function drawContours(Mat $img, array $contours, int $contourIdx, array $color, int $thickness = 1): void
    {
        if ($img->empty() || empty($contours)) {
            return;
        }

        if ($contourIdx < 0) {
            // Draw all contours
            foreach ($contours as $contour) {
                self::drawSingleContour($img, $contour, $color, $thickness);
            }
        } else if (isset($contours[$contourIdx])) {
            self::drawSingleContour($img, $contours[$contourIdx], $color, $thickness);
        }
    }

    /**
     * Draw a single contour
     */
    private static function drawSingleContour(Mat $img, array $contour, array $color, int $thickness): void
    {
        if (count($contour) < 2) {
            return;
        }

        for ($i = 0; $i < count($contour); $i++) {
            $pt1 = $contour[$i];
            $pt2 = $contour[($i + 1) % count($contour)];
            Draw::line($img, $pt1, $pt2, $color, $thickness);
        }
    }

    /**
     * Calculate contour area
     *
     * @param array $contour Contour points
     * @return float Area
     */
    public static function contourArea(array $contour): float
    {
        $n = count($contour);
        if ($n < 3) {
            return 0;
        }

        // Shoelace formula
        $area = 0;
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $area += $contour[$i][0] * $contour[$j][1];
            $area -= $contour[$j][0] * $contour[$i][1];
        }

        return abs($area) / 2;
    }

    /**
     * Calculate contour perimeter (arc length)
     *
     * @param array $contour Contour points
     * @param bool $closed Whether contour is closed
     * @return float Perimeter
     */
    public static function arcLength(array $contour, bool $closed = true): float
    {
        $n = count($contour);
        if ($n < 2) {
            return 0;
        }

        $length = 0;
        $limit = $closed ? $n : $n - 1;

        for ($i = 0; $i < $limit; $i++) {
            $j = ($i + 1) % $n;
            $dx = $contour[$j][0] - $contour[$i][0];
            $dy = $contour[$j][1] - $contour[$i][1];
            $length += sqrt($dx * $dx + $dy * $dy);
        }

        return $length;
    }

    /**
     * Approximate contour with polygon
     *
     * @param array $contour Input contour
     * @param float $epsilon Maximum distance from contour to approximation
     * @param bool $closed Whether contour is closed
     * @return array Approximated contour
     */
    public static function approxPolyDP(array $contour, float $epsilon, bool $closed = true): array
    {
        $n = count($contour);
        if ($n < 3) {
            return $contour;
        }

        // Douglas-Peucker algorithm
        return self::douglasPeucker($contour, $epsilon);
    }

    /**
     * Douglas-Peucker line simplification
     */
    private static function douglasPeucker(array $points, float $epsilon): array
    {
        $n = count($points);
        if ($n < 3) {
            return $points;
        }

        // Find point with maximum distance
        $maxDist = 0;
        $maxIdx = 0;

        $first = $points[0];
        $last = $points[$n - 1];

        for ($i = 1; $i < $n - 1; $i++) {
            $dist = self::pointLineDistance($points[$i], $first, $last);
            if ($dist > $maxDist) {
                $maxDist = $dist;
                $maxIdx = $i;
            }
        }

        // If max distance is greater than epsilon, recursively simplify
        if ($maxDist > $epsilon) {
            $left = self::douglasPeucker(array_slice($points, 0, $maxIdx + 1), $epsilon);
            $right = self::douglasPeucker(array_slice($points, $maxIdx), $epsilon);

            // Combine results
            return array_merge(array_slice($left, 0, -1), $right);
        } else {
            return [$first, $last];
        }
    }

    /**
     * Calculate perpendicular distance from point to line
     */
    private static function pointLineDistance(array $point, array $lineStart, array $lineEnd): float
    {
        $dx = $lineEnd[0] - $lineStart[0];
        $dy = $lineEnd[1] - $lineStart[1];

        if ($dx === 0 && $dy === 0) {
            $dx = $point[0] - $lineStart[0];
            $dy = $point[1] - $lineStart[1];
            return sqrt($dx * $dx + $dy * $dy);
        }

        $t = (($point[0] - $lineStart[0]) * $dx + ($point[1] - $lineStart[1]) * $dy) / ($dx * $dx + $dy * $dy);
        $t = max(0, min(1, $t));

        $nearestX = $lineStart[0] + $t * $dx;
        $nearestY = $lineStart[1] + $t * $dy;

        $dx = $point[0] - $nearestX;
        $dy = $point[1] - $nearestY;

        return sqrt($dx * $dx + $dy * $dy);
    }

    /**
     * Get bounding rectangle
     *
     * @param array $contour Contour points
     * @return array [x, y, width, height]
     */
    public static function boundingRect(array $contour): array
    {
        if (empty($contour)) {
            return [0, 0, 0, 0];
        }

        $minX = $maxX = $contour[0][0];
        $minY = $maxY = $contour[0][1];

        foreach ($contour as $point) {
            $minX = min($minX, $point[0]);
            $maxX = max($maxX, $point[0]);
            $minY = min($minY, $point[1]);
            $maxY = max($maxY, $point[1]);
        }

        return [(int)$minX, (int)$minY, (int)($maxX - $minX), (int)($maxY - $minY)];
    }

    /**
     * Get minimum enclosing circle
     *
     * @param array $contour Contour points
     * @return array [center [x, y], radius]
     */
    public static function minEnclosingCircle(array $contour): array
    {
        if (empty($contour)) {
            return [[0, 0], 0];
        }

        // Simple approach: use bounding rect center and max distance
        $rect = self::boundingRect($contour);
        $centerX = $rect[0] + $rect[2] / 2;
        $centerY = $rect[1] + $rect[3] / 2;

        $maxDist = 0;
        foreach ($contour as $point) {
            $dx = $point[0] - $centerX;
            $dy = $point[1] - $centerY;
            $dist = sqrt($dx * $dx + $dy * $dy);
            $maxDist = max($maxDist, $dist);
        }

        return [[$centerX, $centerY], $maxDist];
    }

    /**
     * Calculate convex hull
     *
     * @param array $contour Input points
     * @return array Convex hull points
     */
    public static function convexHull(array $contour): array
    {
        $n = count($contour);
        if ($n < 3) {
            return $contour;
        }

        // Sort points by x (and y for ties)
        usort($contour, function ($a, $b) {
            if ($a[0] !== $b[0]) {
                return $a[0] - $b[0];
            }
            return $a[1] - $b[1];
        });

        // Build lower hull
        $lower = [];
        foreach ($contour as $p) {
            while (count($lower) >= 2 && self::cross($lower[count($lower) - 2], $lower[count($lower) - 1], $p) <= 0) {
                array_pop($lower);
            }
            $lower[] = $p;
        }

        // Build upper hull
        $upper = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $p = $contour[$i];
            while (count($upper) >= 2 && self::cross($upper[count($upper) - 2], $upper[count($upper) - 1], $p) <= 0) {
                array_pop($upper);
            }
            $upper[] = $p;
        }

        // Remove last point of each half (it's repeated)
        array_pop($lower);
        array_pop($upper);

        return array_merge($lower, $upper);
    }

    /**
     * Cross product of vectors OA and OB
     */
    private static function cross(array $O, array $A, array $B): float
    {
        return ($A[0] - $O[0]) * ($B[1] - $O[1]) - ($A[1] - $O[1]) * ($B[0] - $O[0]);
    }

    /**
     * Calculate image moments
     *
     * @param array $contour Contour or binary image data
     * @return array Moments (m00, m10, m01, m20, m11, m02, etc.)
     */
    public static function moments(array $contour): array
    {
        $m = [
            'm00' => 0, 'm10' => 0, 'm01' => 0,
            'm20' => 0, 'm11' => 0, 'm02' => 0,
            'm30' => 0, 'm21' => 0, 'm12' => 0, 'm03' => 0
        ];

        $n = count($contour);
        if ($n < 3) {
            return $m;
        }

        // Calculate raw moments using Green's theorem
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $xi = $contour[$i][0];
            $yi = $contour[$i][1];
            $xj = $contour[$j][0];
            $yj = $contour[$j][1];

            $cross = $xi * $yj - $xj * $yi;

            $m['m00'] += $cross;
            $m['m10'] += ($xi + $xj) * $cross;
            $m['m01'] += ($yi + $yj) * $cross;
            $m['m20'] += ($xi * $xi + $xi * $xj + $xj * $xj) * $cross;
            $m['m11'] += ($xi * $yi * 2 + $xi * $yj + $xj * $yi + $xj * $yj * 2) * $cross;
            $m['m02'] += ($yi * $yi + $yi * $yj + $yj * $yj) * $cross;
        }

        $m['m00'] /= 2;
        $m['m10'] /= 6;
        $m['m01'] /= 6;
        $m['m20'] /= 12;
        $m['m11'] /= 24;
        $m['m02'] /= 12;

        // Central moments
        if ($m['m00'] !== 0) {
            $cx = $m['m10'] / $m['m00'];
            $cy = $m['m01'] / $m['m00'];

            $m['mu20'] = $m['m20'] - $cx * $m['m10'];
            $m['mu11'] = $m['m11'] - $cx * $m['m01'];
            $m['mu02'] = $m['m02'] - $cy * $m['m01'];
        }

        return $m;
    }
}
