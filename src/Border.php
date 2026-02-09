<?php

namespace CV;

/**
 * 边界处理
 */
class Border
{
    /**
     * 为图像添加边界
     *
     * @param Mat $src 输入图像
     * @param int $top 上边界大小
     * @param int $bottom 下边界大小
     * @param int $left 左边界大小
     * @param int $right 右边界大小
     * @param int $borderType 边界类型
     * @param array $value 常数边界的颜色值 [B, G, R]
     * @return Mat
     */
    public static function copyMakeBorder(
        Mat $src,
        int $top,
        int $bottom,
        int $left,
        int $right,
        int $borderType = BORDER_CONSTANT,
        array $value = [0, 0, 0]
    ): Mat {
        if ($src->empty()) {
            return new Mat(1, 1, CV_8U);
        }

        $srcW = $src->cols;
        $srcH = $src->rows;
        $dstW = $srcW + $left + $right;
        $dstH = $srcH + $top + $bottom;

        $result = new Mat($dstH, $dstW, CV_8U, $value);
        $gdSrc = $src->getGdImage();
        $gdDst = $result->getGdImage();

        for ($y = 0; $y < $dstH; $y++) {
            for ($x = 0; $x < $dstW; $x++) {
                // 计算源图像中的对应坐标
                $sx = $x - $left;
                $sy = $y - $top;

                // 根据边界类型处理越界情况
                switch ($borderType) {
                    case BORDER_CONSTANT:
                        if ($sx < 0 || $sx >= $srcW || $sy < 0 || $sy >= $srcH) {
                            continue 2; // 保持初始化的常数值
                        }
                        break;

                    case BORDER_REPLICATE:
                        $sx = max(0, min($srcW - 1, $sx));
                        $sy = max(0, min($srcH - 1, $sy));
                        break;

                    case BORDER_REFLECT:
                        if ($sx < 0) $sx = -$sx;
                        if ($sy < 0) $sy = -$sy;
                        if ($sx >= $srcW) $sx = 2 * $srcW - $sx - 2;
                        if ($sy >= $srcH) $sy = 2 * $srcH - $sy - 2;
                        $sx = max(0, min($srcW - 1, $sx));
                        $sy = max(0, min($srcH - 1, $sy));
                        break;

                    case BORDER_REFLECT_101:
                    case BORDER_DEFAULT:
                        if ($sx < 0) $sx = -$sx - 1;
                        if ($sy < 0) $sy = -$sy - 1;
                        if ($sx >= $srcW) $sx = 2 * $srcW - $sx - 1;
                        if ($sy >= $srcH) $sy = 2 * $srcH - $sy - 1;
                        $sx = max(0, min($srcW - 1, $sx));
                        $sy = max(0, min($srcH - 1, $sy));
                        break;

                    case BORDER_WRAP:
                        while ($sx < 0) $sx += $srcW;
                        while ($sy < 0) $sy += $srcH;
                        $sx = $sx % $srcW;
                        $sy = $sy % $srcH;
                        break;

                    default:
                        if ($sx < 0 || $sx >= $srcW || $sy < 0 || $sy >= $srcH) {
                            continue 2;
                        }
                }

                $rgb = imagecolorat($gdSrc, $sx, $sy);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                $color = imagecolorallocate($gdDst, $r, $g, $b);
                imagesetpixel($gdDst, $x, $y, $color);
            }
        }

        return $result;
    }
}
