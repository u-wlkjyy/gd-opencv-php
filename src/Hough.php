<?php

namespace CV;

/**
 * 霍夫变换 - 用于检测直线和圆
 */
class Hough
{
    /**
     * 标准霍夫直线检测
     *
     * @param Mat $src 输入图像（边缘图，如 Canny 输出）
     * @param float $rho 距离分辨率（像素）
     * @param float $theta 角度分辨率（弧度）
     * @param int $threshold 累加器阈值
     * @param float $srn 多尺度霍夫变换参数（0 表示标准霍夫）
     * @param float $stn 多尺度霍夫变换参数
     * @return array 检测到的直线 [[rho, theta], ...]
     */
    public static function HoughLines(
        Mat $src,
        float $rho,
        float $theta,
        int $threshold,
        float $srn = 0,
        float $stn = 0
    ): array {
        if ($src->empty()) {
            return [];
        }

        $width = $src->cols;
        $height = $src->rows;
        $gdImage = $src->getGdImage();

        // 计算累加器尺寸
        $maxRho = sqrt($width * $width + $height * $height);
        $numRho = (int)(2 * $maxRho / $rho) + 1;
        $numTheta = (int)(M_PI / $theta);

        // 初始化累加器
        $accumulator = array_fill(0, $numRho, array_fill(0, $numTheta, 0));

        // 预计算 sin 和 cos
        $sinTable = [];
        $cosTable = [];
        for ($t = 0; $t < $numTheta; $t++) {
            $angle = $t * $theta;
            $sinTable[$t] = sin($angle);
            $cosTable[$t] = cos($angle);
        }

        // 投票
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gdImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;

                if ($gray > 0) { // 边缘点
                    for ($t = 0; $t < $numTheta; $t++) {
                        $r = $x * $cosTable[$t] + $y * $sinTable[$t];
                        $rIdx = (int)(($r + $maxRho) / $rho);
                        if ($rIdx >= 0 && $rIdx < $numRho) {
                            $accumulator[$rIdx][$t]++;
                        }
                    }
                }
            }
        }

        // 提取超过阈值的直线
        $lines = [];
        for ($rIdx = 0; $rIdx < $numRho; $rIdx++) {
            for ($t = 0; $t < $numTheta; $t++) {
                if ($accumulator[$rIdx][$t] >= $threshold) {
                    $r = $rIdx * $rho - $maxRho;
                    $angle = $t * $theta;
                    $lines[] = [$r, $angle];
                }
            }
        }

        return $lines;
    }

    /**
     * 概率霍夫直线检测
     *
     * @param Mat $src 输入图像（边缘图）
     * @param float $rho 距离分辨率
     * @param float $theta 角度分辨率
     * @param int $threshold 累加器阈值
     * @param float $minLineLength 最小线段长度
     * @param float $maxLineGap 最大线段间隙
     * @return array 检测到的线段 [[x1, y1, x2, y2], ...]
     */
    public static function HoughLinesP(
        Mat $src,
        float $rho,
        float $theta,
        int $threshold,
        float $minLineLength = 0,
        float $maxLineGap = 0
    ): array {
        if ($src->empty()) {
            return [];
        }

        $width = $src->cols;
        $height = $src->rows;
        $gdImage = $src->getGdImage();

        // 收集所有边缘点
        $edgePoints = [];
        $visited = array_fill(0, $height, array_fill(0, $width, false));

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gdImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;
                if ($gray > 0) {
                    $edgePoints[] = [$x, $y];
                }
            }
        }

        if (empty($edgePoints)) {
            return [];
        }

        // 随机打乱边缘点
        shuffle($edgePoints);

        $maxRho = sqrt($width * $width + $height * $height);
        $numRho = (int)(2 * $maxRho / $rho) + 1;
        $numTheta = (int)(M_PI / $theta);

        // 预计算 sin 和 cos
        $sinTable = [];
        $cosTable = [];
        for ($t = 0; $t < $numTheta; $t++) {
            $angle = $t * $theta;
            $sinTable[$t] = sin($angle);
            $cosTable[$t] = cos($angle);
        }

        $lines = [];
        $accumulator = array_fill(0, $numRho, array_fill(0, $numTheta, 0));

        foreach ($edgePoints as $point) {
            list($px, $py) = $point;

            if ($visited[$py][$px]) {
                continue;
            }

            // 投票
            $maxVotes = 0;
            $bestR = 0;
            $bestT = 0;

            for ($t = 0; $t < $numTheta; $t++) {
                $r = $px * $cosTable[$t] + $py * $sinTable[$t];
                $rIdx = (int)(($r + $maxRho) / $rho);
                if ($rIdx >= 0 && $rIdx < $numRho) {
                    $accumulator[$rIdx][$t]++;
                    if ($accumulator[$rIdx][$t] > $maxVotes) {
                        $maxVotes = $accumulator[$rIdx][$t];
                        $bestR = $rIdx;
                        $bestT = $t;
                    }
                }
            }

            if ($maxVotes >= $threshold) {
                // 沿直线方向找端点
                $angle = $bestT * $theta;
                $r = $bestR * $rho - $maxRho;

                // 找到该直线上的所有点
                $linePoints = [];
                foreach ($edgePoints as $ep) {
                    list($ex, $ey) = $ep;
                    $dist = abs($ex * $cosTable[$bestT] + $ey * $sinTable[$bestT] - $r);
                    if ($dist < $rho * 2) {
                        $linePoints[] = $ep;
                    }
                }

                if (count($linePoints) >= 2) {
                    // 按主方向排序
                    if (abs(cos($angle)) > abs(sin($angle))) {
                        usort($linePoints, function($a, $b) { return $a[0] - $b[0]; });
                    } else {
                        usort($linePoints, function($a, $b) { return $a[1] - $b[1]; });
                    }

                    // 分割成线段
                    $segments = self::splitIntoSegments($linePoints, $maxLineGap, $minLineLength);
                    foreach ($segments as $seg) {
                        $lines[] = $seg;
                        // 标记已使用的点
                        foreach ($linePoints as $lp) {
                            $visited[$lp[1]][$lp[0]] = true;
                        }
                    }
                }
            }
        }

        return $lines;
    }

    /**
     * 将点集分割成线段
     */
    private static function splitIntoSegments(array $points, float $maxGap, float $minLength): array
    {
        $segments = [];
        $n = count($points);
        if ($n < 2) return $segments;

        $startIdx = 0;
        for ($i = 1; $i < $n; $i++) {
            $dx = $points[$i][0] - $points[$i-1][0];
            $dy = $points[$i][1] - $points[$i-1][1];
            $gap = sqrt($dx * $dx + $dy * $dy);

            if ($gap > $maxGap || $i == $n - 1) {
                $endIdx = ($gap > $maxGap) ? $i - 1 : $i;

                $x1 = $points[$startIdx][0];
                $y1 = $points[$startIdx][1];
                $x2 = $points[$endIdx][0];
                $y2 = $points[$endIdx][1];

                $length = sqrt(($x2-$x1)*($x2-$x1) + ($y2-$y1)*($y2-$y1));
                if ($length >= $minLength) {
                    $segments[] = [$x1, $y1, $x2, $y2];
                }

                $startIdx = $i;
            }
        }

        return $segments;
    }

    /**
     * 霍夫圆检测
     *
     * @param Mat $src 输入图像（灰度图）
     * @param int $method 检测方法 (HOUGH_GRADIENT)
     * @param float $dp 累加器分辨率与图像分辨率的比值
     * @param float $minDist 检测到的圆心之间的最小距离
     * @param float $param1 Canny 边缘检测的高阈值
     * @param float $param2 累加器阈值
     * @param int $minRadius 最小圆半径
     * @param int $maxRadius 最大圆半径
     * @return array 检测到的圆 [[x, y, radius], ...]
     */
    public static function HoughCircles(
        Mat $src,
        int $method,
        float $dp,
        float $minDist,
        float $param1 = 100,
        float $param2 = 100,
        int $minRadius = 0,
        int $maxRadius = 0
    ): array {
        if ($src->empty()) {
            return [];
        }

        $width = $src->cols;
        $height = $src->rows;

        // 先做边缘检测
        $edges = Edge::Canny($src, $param1 / 2, $param1);
        $gdEdges = $edges->getGdImage();

        // 计算梯度方向
        $gradX = Edge::Sobel($src, CV_8U, 1, 0);
        $gradY = Edge::Sobel($src, CV_8U, 0, 1);
        $gdGradX = $gradX->getGdImage();
        $gdGradY = $gradY->getGdImage();

        if ($maxRadius <= 0) {
            $maxRadius = (int)(min($width, $height) / 2);
        }
        if ($minRadius <= 0) {
            $minRadius = 1;
        }

        // 累加器尺寸
        $accWidth = (int)($width / $dp);
        $accHeight = (int)($height / $dp);

        // 圆心累加器
        $accumulator = array_fill(0, $accHeight, array_fill(0, $accWidth, 0));

        // 收集边缘点和梯度
        $edgePoints = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gdEdges, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;
                if ($gray > 0) {
                    $gx = (imagecolorat($gdGradX, $x, $y) >> 16) & 0xFF;
                    $gy = (imagecolorat($gdGradY, $x, $y) >> 16) & 0xFF;
                    // 转换为有符号
                    $gx = $gx - 128;
                    $gy = $gy - 128;
                    $mag = sqrt($gx * $gx + $gy * $gy);
                    if ($mag > 0) {
                        $edgePoints[] = [$x, $y, $gx / $mag, $gy / $mag];
                    }
                }
            }
        }

        // 沿梯度方向投票
        foreach ($edgePoints as $point) {
            list($x, $y, $dx, $dy) = $point;

            for ($r = $minRadius; $r <= $maxRadius; $r++) {
                // 正向
                $cx = (int)(($x + $r * $dx) / $dp);
                $cy = (int)(($y + $r * $dy) / $dp);
                if ($cx >= 0 && $cx < $accWidth && $cy >= 0 && $cy < $accHeight) {
                    $accumulator[$cy][$cx]++;
                }
                // 反向
                $cx = (int)(($x - $r * $dx) / $dp);
                $cy = (int)(($y - $r * $dy) / $dp);
                if ($cx >= 0 && $cx < $accWidth && $cy >= 0 && $cy < $accHeight) {
                    $accumulator[$cy][$cx]++;
                }
            }
        }

        // 非极大值抑制并提取圆心
        $centers = [];
        $minDistSq = $minDist * $minDist / ($dp * $dp);

        for ($cy = 1; $cy < $accHeight - 1; $cy++) {
            for ($cx = 1; $cx < $accWidth - 1; $cx++) {
                $votes = $accumulator[$cy][$cx];
                if ($votes < $param2) continue;

                // 检查是否是局部最大值
                $isMax = true;
                for ($dy = -1; $dy <= 1 && $isMax; $dy++) {
                    for ($dx = -1; $dx <= 1 && $isMax; $dx++) {
                        if ($dx == 0 && $dy == 0) continue;
                        if ($accumulator[$cy + $dy][$cx + $dx] >= $votes) {
                            $isMax = false;
                        }
                    }
                }

                if ($isMax) {
                    // 检查与已有圆心的距离
                    $tooClose = false;
                    foreach ($centers as $c) {
                        $distSq = ($cx - $c[0]) * ($cx - $c[0]) + ($cy - $c[1]) * ($cy - $c[1]);
                        if ($distSq < $minDistSq) {
                            $tooClose = true;
                            break;
                        }
                    }

                    if (!$tooClose) {
                        $centers[] = [$cx, $cy, $votes];
                    }
                }
            }
        }

        // 对每个圆心确定半径
        $circles = [];
        foreach ($centers as $center) {
            $cx = $center[0] * $dp;
            $cy = $center[1] * $dp;

            // 半径投票
            $radiusVotes = array_fill($minRadius, $maxRadius - $minRadius + 1, 0);

            foreach ($edgePoints as $point) {
                $dist = sqrt(($point[0] - $cx) * ($point[0] - $cx) + ($point[1] - $cy) * ($point[1] - $cy));
                $r = (int)round($dist);
                if ($r >= $minRadius && $r <= $maxRadius) {
                    $radiusVotes[$r]++;
                }
            }

            // 找最佳半径
            $bestRadius = $minRadius;
            $maxRadiusVotes = 0;
            for ($r = $minRadius; $r <= $maxRadius; $r++) {
                if (isset($radiusVotes[$r]) && $radiusVotes[$r] > $maxRadiusVotes) {
                    $maxRadiusVotes = $radiusVotes[$r];
                    $bestRadius = $r;
                }
            }

            if ($maxRadiusVotes > 0) {
                $circles[] = [(int)$cx, (int)$cy, $bestRadius];
            }
        }

        return $circles;
    }
}
