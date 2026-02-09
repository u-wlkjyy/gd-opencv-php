<?php

namespace CV;

/**
 * 图像金字塔
 */
class Pyramid
{
    /**
     * 向下采样（缩小图像）
     *
     * @param Mat $src 输入图像
     * @param array $dstSize 输出尺寸（默认为输入的一半）
     * @return Mat
     */
    public static function pyrDown(Mat $src, array $dstSize = []): Mat
    {
        if ($src->empty()) {
            return new Mat(1, 1, CV_8U);
        }

        $srcW = $src->cols;
        $srcH = $src->rows;

        // 默认尺寸为原来的一半
        $dstW = empty($dstSize) ? (int)(($srcW + 1) / 2) : $dstSize[0];
        $dstH = empty($dstSize) ? (int)(($srcH + 1) / 2) : $dstSize[1];

        // 5x5 高斯核
        $kernel = [
            [1,  4,  6,  4, 1],
            [4, 16, 24, 16, 4],
            [6, 24, 36, 24, 6],
            [4, 16, 24, 16, 4],
            [1,  4,  6,  4, 1]
        ];
        $kernelSum = 256;

        $gdSrc = $src->getGdImage();
        $result = new Mat($dstH, $dstW, CV_8U);
        $gdDst = $result->getGdImage();

        for ($dy = 0; $dy < $dstH; $dy++) {
            for ($dx = 0; $dx < $dstW; $dx++) {
                // 源图像中对应的位置
                $sx = $dx * 2;
                $sy = $dy * 2;

                $sumR = 0;
                $sumG = 0;
                $sumB = 0;

                // 应用高斯核
                for ($ky = -2; $ky <= 2; $ky++) {
                    for ($kx = -2; $kx <= 2; $kx++) {
                        $nx = max(0, min($srcW - 1, $sx + $kx));
                        $ny = max(0, min($srcH - 1, $sy + $ky));

                        $rgb = imagecolorat($gdSrc, $nx, $ny);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;

                        $weight = $kernel[$ky + 2][$kx + 2];
                        $sumR += $r * $weight;
                        $sumG += $g * $weight;
                        $sumB += $b * $weight;
                    }
                }

                $r = (int)($sumR / $kernelSum);
                $g = (int)($sumG / $kernelSum);
                $b = (int)($sumB / $kernelSum);

                $color = imagecolorallocate($gdDst, $r, $g, $b);
                imagesetpixel($gdDst, $dx, $dy, $color);
            }
        }

        return $result;
    }

    /**
     * 向上采样（放大图像）
     *
     * @param Mat $src 输入图像
     * @param array $dstSize 输出尺寸（默认为输入的两倍）
     * @return Mat
     */
    public static function pyrUp(Mat $src, array $dstSize = []): Mat
    {
        if ($src->empty()) {
            return new Mat(1, 1, CV_8U);
        }

        $srcW = $src->cols;
        $srcH = $src->rows;

        // 默认尺寸为原来的两倍
        $dstW = empty($dstSize) ? $srcW * 2 : $dstSize[0];
        $dstH = empty($dstSize) ? $srcH * 2 : $dstSize[1];

        $gdSrc = $src->getGdImage();

        // 先创建放大后的图像（插入零）
        $expanded = [];
        for ($y = 0; $y < $dstH; $y++) {
            for ($x = 0; $x < $dstW; $x++) {
                if ($y % 2 == 0 && $x % 2 == 0) {
                    $sx = $x / 2;
                    $sy = $y / 2;
                    if ($sx < $srcW && $sy < $srcH) {
                        $rgb = imagecolorat($gdSrc, $sx, $sy);
                        $expanded[$y][$x] = [
                            ($rgb >> 16) & 0xFF,
                            ($rgb >> 8) & 0xFF,
                            $rgb & 0xFF
                        ];
                    } else {
                        $expanded[$y][$x] = [0, 0, 0];
                    }
                } else {
                    $expanded[$y][$x] = [0, 0, 0];
                }
            }
        }

        // 5x5 高斯核（乘以4以补偿采样）
        $kernel = [
            [1,  4,  6,  4, 1],
            [4, 16, 24, 16, 4],
            [6, 24, 36, 24, 6],
            [4, 16, 24, 16, 4],
            [1,  4,  6,  4, 1]
        ];
        $kernelSum = 64; // 256 / 4

        $result = new Mat($dstH, $dstW, CV_8U);
        $gdDst = $result->getGdImage();

        for ($y = 0; $y < $dstH; $y++) {
            for ($x = 0; $x < $dstW; $x++) {
                $sumR = 0;
                $sumG = 0;
                $sumB = 0;

                for ($ky = -2; $ky <= 2; $ky++) {
                    for ($kx = -2; $kx <= 2; $kx++) {
                        $nx = max(0, min($dstW - 1, $x + $kx));
                        $ny = max(0, min($dstH - 1, $y + $ky));

                        $weight = $kernel[$ky + 2][$kx + 2];
                        $sumR += $expanded[$ny][$nx][0] * $weight;
                        $sumG += $expanded[$ny][$nx][1] * $weight;
                        $sumB += $expanded[$ny][$nx][2] * $weight;
                    }
                }

                $r = min(255, max(0, (int)($sumR / $kernelSum)));
                $g = min(255, max(0, (int)($sumG / $kernelSum)));
                $b = min(255, max(0, (int)($sumB / $kernelSum)));

                $color = imagecolorallocate($gdDst, $r, $g, $b);
                imagesetpixel($gdDst, $x, $y, $color);
            }
        }

        return $result;
    }

    /**
     * 构建高斯金字塔
     *
     * @param Mat $src 输入图像
     * @param int $maxLevel 最大层数
     * @return array Mat 数组
     */
    public static function buildPyramid(Mat $src, int $maxLevel): array
    {
        $pyramid = [$src];

        $current = $src;
        for ($i = 1; $i <= $maxLevel; $i++) {
            $current = self::pyrDown($current);
            if ($current->cols < 2 || $current->rows < 2) {
                break;
            }
            $pyramid[] = $current;
        }

        return $pyramid;
    }

    /**
     * 构建拉普拉斯金字塔
     *
     * @param Mat $src 输入图像
     * @param int $maxLevel 最大层数
     * @return array Mat 数组
     */
    public static function buildLaplacianPyramid(Mat $src, int $maxLevel): array
    {
        // 先构建高斯金字塔
        $gaussPyramid = self::buildPyramid($src, $maxLevel);
        $laplacianPyramid = [];

        $numLevels = count($gaussPyramid);

        for ($i = 0; $i < $numLevels - 1; $i++) {
            $expanded = self::pyrUp($gaussPyramid[$i + 1],
                [$gaussPyramid[$i]->cols, $gaussPyramid[$i]->rows]);

            // 计算差值
            $laplacian = Core::subtract($gaussPyramid[$i], $expanded);
            $laplacianPyramid[] = $laplacian;
        }

        // 最后一层是高斯金字塔的最顶层
        $laplacianPyramid[] = $gaussPyramid[$numLevels - 1];

        return $laplacianPyramid;
    }
}
