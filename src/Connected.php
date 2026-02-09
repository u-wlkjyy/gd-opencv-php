<?php

namespace CV;

/**
 * 连通域分析
 */
class Connected
{
    /**
     * 连通域标记
     *
     * @param Mat $src 输入二值图像
     * @param int $connectivity 连通性 (4 或 8)
     * @return array [numLabels, labeledImage]
     */
    public static function connectedComponents(Mat $src, int $connectivity = 8): array
    {
        if ($src->empty()) {
            return [0, new Mat(1, 1, CV_8U)];
        }

        $width = $src->cols;
        $height = $src->rows;
        $gdImage = $src->getGdImage();

        // 读取二值图像
        $binary = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gdImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;
                $binary[$y][$x] = ($gray > 0) ? 1 : 0;
            }
        }

        // 标签数组
        $labels = array_fill(0, $height, array_fill(0, $width, 0));
        $currentLabel = 0;
        $equivalences = [];

        // 第一遍扫描
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($binary[$y][$x] == 0) {
                    continue;
                }

                $neighbors = [];

                // 检查邻居
                if ($y > 0 && $labels[$y - 1][$x] > 0) {
                    $neighbors[] = $labels[$y - 1][$x];
                }
                if ($x > 0 && $labels[$y][$x - 1] > 0) {
                    $neighbors[] = $labels[$y][$x - 1];
                }

                if ($connectivity == 8) {
                    if ($y > 0 && $x > 0 && $labels[$y - 1][$x - 1] > 0) {
                        $neighbors[] = $labels[$y - 1][$x - 1];
                    }
                    if ($y > 0 && $x < $width - 1 && $labels[$y - 1][$x + 1] > 0) {
                        $neighbors[] = $labels[$y - 1][$x + 1];
                    }
                }

                if (empty($neighbors)) {
                    $currentLabel++;
                    $labels[$y][$x] = $currentLabel;
                    $equivalences[$currentLabel] = $currentLabel;
                } else {
                    $minLabel = min($neighbors);
                    $labels[$y][$x] = $minLabel;

                    // 记录等价关系
                    foreach ($neighbors as $neighbor) {
                        if ($neighbor != $minLabel) {
                            $equivalences[$neighbor] = $minLabel;
                        }
                    }
                }
            }
        }

        // 解析等价关系
        for ($i = 1; $i <= $currentLabel; $i++) {
            $root = $i;
            while ($equivalences[$root] != $root) {
                $root = $equivalences[$root];
            }
            $equivalences[$i] = $root;
        }

        // 重新编号
        $labelMap = [];
        $newLabel = 0;
        for ($i = 1; $i <= $currentLabel; $i++) {
            $root = $equivalences[$i];
            if (!isset($labelMap[$root])) {
                $newLabel++;
                $labelMap[$root] = $newLabel;
            }
        }

        // 第二遍扫描 - 应用最终标签
        $result = new Mat($height, $width, CV_8U);
        $gdResult = $result->getGdImage();
        $numLabels = $newLabel + 1; // 包括背景

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $label = $labels[$y][$x];
                if ($label > 0) {
                    $root = $equivalences[$label];
                    $finalLabel = $labelMap[$root];
                    // 归一化到可视化范围
                    $colorVal = (int)($finalLabel * 255 / max(1, $numLabels - 1));
                } else {
                    $finalLabel = 0;
                    $colorVal = 0;
                }

                $labels[$y][$x] = $finalLabel;
                $color = imagecolorallocate($gdResult, $colorVal, $colorVal, $colorVal);
                imagesetpixel($gdResult, $x, $y, $color);
            }
        }

        return [$numLabels, $result, $labels];
    }

    /**
     * 连通域标记（带统计信息）
     *
     * @param Mat $src 输入二值图像
     * @param int $connectivity 连通性 (4 或 8)
     * @return array [numLabels, labeledImage, stats, centroids]
     */
    public static function connectedComponentsWithStats(Mat $src, int $connectivity = 8): array
    {
        list($numLabels, $labeledImage, $labels) = self::connectedComponents($src, $connectivity);

        if ($numLabels <= 1) {
            return [$numLabels, $labeledImage, [], []];
        }

        $width = $src->cols;
        $height = $src->rows;

        // 初始化统计数据
        $stats = [];
        $centroids = [];

        for ($i = 0; $i < $numLabels; $i++) {
            $stats[$i] = [
                CC_STAT_LEFT => $width,
                CC_STAT_TOP => $height,
                CC_STAT_WIDTH => 0,
                CC_STAT_HEIGHT => 0,
                CC_STAT_AREA => 0
            ];
            $centroids[$i] = ['sumX' => 0, 'sumY' => 0, 'count' => 0];
        }

        // 计算统计信息
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $label = $labels[$y][$x];

                // 更新边界框
                if ($x < $stats[$label][CC_STAT_LEFT]) {
                    $stats[$label][CC_STAT_LEFT] = $x;
                }
                if ($y < $stats[$label][CC_STAT_TOP]) {
                    $stats[$label][CC_STAT_TOP] = $y;
                }

                // 更新面积
                $stats[$label][CC_STAT_AREA]++;

                // 更新质心
                $centroids[$label]['sumX'] += $x;
                $centroids[$label]['sumY'] += $y;
                $centroids[$label]['count']++;
            }
        }

        // 计算宽度、高度和质心
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $label = $labels[$y][$x];

                $right = $x - $stats[$label][CC_STAT_LEFT] + 1;
                if ($right > $stats[$label][CC_STAT_WIDTH]) {
                    $stats[$label][CC_STAT_WIDTH] = $right;
                }

                $bottom = $y - $stats[$label][CC_STAT_TOP] + 1;
                if ($bottom > $stats[$label][CC_STAT_HEIGHT]) {
                    $stats[$label][CC_STAT_HEIGHT] = $bottom;
                }
            }
        }

        // 计算最终质心
        $finalCentroids = [];
        for ($i = 0; $i < $numLabels; $i++) {
            if ($centroids[$i]['count'] > 0) {
                $finalCentroids[$i] = [
                    $centroids[$i]['sumX'] / $centroids[$i]['count'],
                    $centroids[$i]['sumY'] / $centroids[$i]['count']
                ];
            } else {
                $finalCentroids[$i] = [0, 0];
            }
        }

        return [$numLabels, $labeledImage, $stats, $finalCentroids];
    }
}
