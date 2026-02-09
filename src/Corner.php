<?php

namespace CV;

/**
 * 角点检测
 */
class Corner
{
    /**
     * Harris 角点检测
     *
     * @param Mat $src 输入图像（灰度）
     * @param int $blockSize 邻域大小
     * @param int $ksize Sobel 算子孔径
     * @param float $k Harris 检测器自由参数
     * @return Mat 角点响应图
     */
    public static function cornerHarris(Mat $src, int $blockSize, int $ksize, float $k): Mat
    {
        if ($src->empty()) {
            return new Mat(1, 1, CV_8U);
        }

        $width = $src->cols;
        $height = $src->rows;

        // 计算梯度
        $gradX = Edge::Sobel($src, CV_8U, 1, 0, $ksize);
        $gradY = Edge::Sobel($src, CV_8U, 0, 1, $ksize);

        $gdGradX = $gradX->getGdImage();
        $gdGradY = $gradY->getGdImage();

        // 转换梯度为浮点数
        $Ix = [];
        $Iy = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $gx = ((imagecolorat($gdGradX, $x, $y) >> 16) & 0xFF) - 128;
                $gy = ((imagecolorat($gdGradY, $x, $y) >> 16) & 0xFF) - 128;
                $Ix[$y][$x] = $gx / 128.0;
                $Iy[$y][$x] = $gy / 128.0;
            }
        }

        // 计算 Ix^2, Iy^2, Ix*Iy
        $Ixx = [];
        $Iyy = [];
        $Ixy = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $Ixx[$y][$x] = $Ix[$y][$x] * $Ix[$y][$x];
                $Iyy[$y][$x] = $Iy[$y][$x] * $Iy[$y][$x];
                $Ixy[$y][$x] = $Ix[$y][$x] * $Iy[$y][$x];
            }
        }

        // 高斯加权求和
        $half = (int)($blockSize / 2);
        $harrisResponse = [];
        $minR = PHP_FLOAT_MAX;
        $maxR = PHP_FLOAT_MIN;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $sumIxx = 0;
                $sumIyy = 0;
                $sumIxy = 0;

                for ($dy = -$half; $dy <= $half; $dy++) {
                    for ($dx = -$half; $dx <= $half; $dx++) {
                        $ny = min(max($y + $dy, 0), $height - 1);
                        $nx = min(max($x + $dx, 0), $width - 1);

                        $sumIxx += $Ixx[$ny][$nx];
                        $sumIyy += $Iyy[$ny][$nx];
                        $sumIxy += $Ixy[$ny][$nx];
                    }
                }

                // Harris 响应: R = det(M) - k * trace(M)^2
                $det = $sumIxx * $sumIyy - $sumIxy * $sumIxy;
                $trace = $sumIxx + $sumIyy;
                $R = $det - $k * $trace * $trace;

                $harrisResponse[$y][$x] = $R;
                if ($R < $minR) $minR = $R;
                if ($R > $maxR) $maxR = $R;
            }
        }

        // 归一化到 0-255
        $result = new Mat($height, $width, CV_8U);
        $gdResult = $result->getGdImage();

        $range = $maxR - $minR;
        if ($range < 0.0001) $range = 1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $normalized = (int)(($harrisResponse[$y][$x] - $minR) / $range * 255);
                $normalized = max(0, min(255, $normalized));
                $color = imagecolorallocate($gdResult, $normalized, $normalized, $normalized);
                imagesetpixel($gdResult, $x, $y, $color);
            }
        }

        return $result;
    }

    /**
     * Shi-Tomasi 角点检测 (Good Features to Track)
     *
     * @param Mat $src 输入图像（灰度）
     * @param int $maxCorners 最大角点数
     * @param float $qualityLevel 最小特征值阈值（相对于最大值）
     * @param float $minDistance 角点之间的最小距离
     * @param int $blockSize 邻域大小
     * @param bool $useHarrisDetector 是否使用 Harris 检测器
     * @param float $k Harris 参数
     * @return array 角点坐标 [[x, y], ...]
     */
    public static function goodFeaturesToTrack(
        Mat $src,
        int $maxCorners,
        float $qualityLevel,
        float $minDistance,
        int $blockSize = 3,
        bool $useHarrisDetector = false,
        float $k = 0.04
    ): array {
        if ($src->empty()) {
            return [];
        }

        $width = $src->cols;
        $height = $src->rows;

        // 计算梯度
        $gradX = Edge::Sobel($src, CV_8U, 1, 0, 3);
        $gradY = Edge::Sobel($src, CV_8U, 0, 1, 3);

        $gdGradX = $gradX->getGdImage();
        $gdGradY = $gradY->getGdImage();

        // 计算每个像素的角点响应
        $half = (int)($blockSize / 2);
        $cornerResponse = [];
        $maxResponse = 0;

        for ($y = $half; $y < $height - $half; $y++) {
            for ($x = $half; $x < $width - $half; $x++) {
                $sumIxx = 0;
                $sumIyy = 0;
                $sumIxy = 0;

                for ($dy = -$half; $dy <= $half; $dy++) {
                    for ($dx = -$half; $dx <= $half; $dx++) {
                        $gx = ((imagecolorat($gdGradX, $x + $dx, $y + $dy) >> 16) & 0xFF) - 128;
                        $gy = ((imagecolorat($gdGradY, $x + $dx, $y + $dy) >> 16) & 0xFF) - 128;

                        $sumIxx += $gx * $gx;
                        $sumIyy += $gy * $gy;
                        $sumIxy += $gx * $gy;
                    }
                }

                if ($useHarrisDetector) {
                    // Harris: R = det - k * trace^2
                    $det = $sumIxx * $sumIyy - $sumIxy * $sumIxy;
                    $trace = $sumIxx + $sumIyy;
                    $response = $det - $k * $trace * $trace;
                } else {
                    // Shi-Tomasi: min eigenvalue
                    $trace = $sumIxx + $sumIyy;
                    $det = $sumIxx * $sumIyy - $sumIxy * $sumIxy;
                    $discriminant = $trace * $trace / 4 - $det;
                    if ($discriminant < 0) $discriminant = 0;
                    $response = $trace / 2 - sqrt($discriminant);
                }

                if ($response > 0) {
                    $cornerResponse[] = [$x, $y, $response];
                    if ($response > $maxResponse) {
                        $maxResponse = $response;
                    }
                }
            }
        }

        // 按响应值排序
        usort($cornerResponse, function($a, $b) {
            return $b[2] <=> $a[2];
        });

        // 过滤角点
        $threshold = $maxResponse * $qualityLevel;
        $minDistSq = $minDistance * $minDistance;
        $corners = [];

        foreach ($cornerResponse as $corner) {
            if ($corner[2] < $threshold) {
                break;
            }

            // 检查与已选角点的距离
            $tooClose = false;
            foreach ($corners as $selected) {
                $dx = $corner[0] - $selected[0];
                $dy = $corner[1] - $selected[1];
                if ($dx * $dx + $dy * $dy < $minDistSq) {
                    $tooClose = true;
                    break;
                }
            }

            if (!$tooClose) {
                $corners[] = [$corner[0], $corner[1]];
                if (count($corners) >= $maxCorners) {
                    break;
                }
            }
        }

        return $corners;
    }

    /**
     * 亚像素角点精化
     *
     * @param Mat $src 输入图像（灰度）
     * @param array $corners 角点坐标
     * @param array $winSize 搜索窗口大小
     * @param array $zeroZone 死区大小
     * @param int $maxIterations 最大迭代次数
     * @param float $epsilon 精度阈值
     * @return array 精化后的角点坐标
     */
    public static function cornerSubPix(
        Mat $src,
        array $corners,
        array $winSize,
        array $zeroZone,
        int $maxIterations = 30,
        float $epsilon = 0.001
    ): array {
        if ($src->empty() || empty($corners)) {
            return $corners;
        }

        $width = $src->cols;
        $height = $src->rows;
        $gdImage = $src->getGdImage();

        $halfWinX = $winSize[0];
        $halfWinY = $winSize[1];
        $halfZeroX = $zeroZone[0];
        $halfZeroY = $zeroZone[1];

        $refinedCorners = [];

        foreach ($corners as $corner) {
            $cx = $corner[0];
            $cy = $corner[1];

            for ($iter = 0; $iter < $maxIterations; $iter++) {
                $sumA = 0;
                $sumB = 0;
                $sumC = 0;
                $sumD = 0;
                $sumE = 0;

                for ($dy = -$halfWinY; $dy <= $halfWinY; $dy++) {
                    for ($dx = -$halfWinX; $dx <= $halfWinX; $dx++) {
                        // 跳过死区
                        if ($halfZeroX >= 0 && $halfZeroY >= 0) {
                            if (abs($dx) <= $halfZeroX && abs($dy) <= $halfZeroY) {
                                continue;
                            }
                        }

                        $nx = (int)round($cx + $dx);
                        $ny = (int)round($cy + $dy);

                        if ($nx < 1 || $nx >= $width - 1 || $ny < 1 || $ny >= $height - 1) {
                            continue;
                        }

                        // 计算梯度
                        $gx = ((imagecolorat($gdImage, $nx + 1, $ny) >> 16) & 0xFF) -
                              ((imagecolorat($gdImage, $nx - 1, $ny) >> 16) & 0xFF);
                        $gy = ((imagecolorat($gdImage, $nx, $ny + 1) >> 16) & 0xFF) -
                              ((imagecolorat($gdImage, $nx, $ny - 1) >> 16) & 0xFF);

                        $sumA += $gx * $gx;
                        $sumB += $gx * $gy;
                        $sumC += $gy * $gy;
                        $sumD += $gx * $gx * $dx + $gx * $gy * $dy;
                        $sumE += $gx * $gy * $dx + $gy * $gy * $dy;
                    }
                }

                // 求解线性方程组
                $det = $sumA * $sumC - $sumB * $sumB;
                if (abs($det) < 0.0001) {
                    break;
                }

                $newCx = ($sumC * $sumD - $sumB * $sumE) / $det;
                $newCy = ($sumA * $sumE - $sumB * $sumD) / $det;

                $dx = $newCx - $cx;
                $dy = $newCy - $cy;

                $cx = $newCx;
                $cy = $newCy;

                if ($dx * $dx + $dy * $dy < $epsilon * $epsilon) {
                    break;
                }
            }

            $refinedCorners[] = [$cx, $cy];
        }

        return $refinedCorners;
    }
}
