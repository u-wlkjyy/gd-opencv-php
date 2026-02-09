<?php

namespace CV;

/**
 * 模板匹配
 */
class Template
{
    /**
     * 模板匹配
     *
     * @param Mat $image 输入图像
     * @param Mat $templ 模板图像
     * @param int $method 匹配方法
     * @return Mat 结果图像（每个像素表示匹配程度）
     */
    public static function matchTemplate(Mat $image, Mat $templ, int $method = TM_SQDIFF): Mat
    {
        if ($image->empty() || $templ->empty()) {
            return new Mat(1, 1, CV_8U);
        }

        $imgW = $image->cols;
        $imgH = $image->rows;
        $tplW = $templ->cols;
        $tplH = $templ->rows;

        if ($tplW > $imgW || $tplH > $imgH) {
            return new Mat(1, 1, CV_8U);
        }

        $resultW = $imgW - $tplW + 1;
        $resultH = $imgH - $tplH + 1;

        $gdImage = $image->getGdImage();
        $gdTempl = $templ->getGdImage();

        // 预计算模板数据
        $templData = [];
        $templSum = 0;
        $templSqSum = 0;
        for ($ty = 0; $ty < $tplH; $ty++) {
            for ($tx = 0; $tx < $tplW; $tx++) {
                $rgb = imagecolorat($gdTempl, $tx, $ty);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $gray = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                $templData[$ty][$tx] = $gray;
                $templSum += $gray;
                $templSqSum += $gray * $gray;
            }
        }
        $templMean = $templSum / ($tplW * $tplH);
        $templStd = sqrt($templSqSum / ($tplW * $tplH) - $templMean * $templMean);
        if ($templStd < 1) $templStd = 1;

        // 计算结果
        $resultData = [];
        $minVal = PHP_FLOAT_MAX;
        $maxVal = PHP_FLOAT_MIN;

        for ($y = 0; $y < $resultH; $y++) {
            for ($x = 0; $x < $resultW; $x++) {
                $value = self::computeMatch(
                    $gdImage, $templData, $x, $y, $tplW, $tplH,
                    $method, $templSum, $templSqSum, $templMean, $templStd
                );
                $resultData[$y][$x] = $value;

                if ($value < $minVal) $minVal = $value;
                if ($value > $maxVal) $maxVal = $value;
            }
        }

        // 归一化到 0-255
        $result = new Mat($resultH, $resultW, CV_8U);
        $gdResult = $result->getGdImage();

        $range = $maxVal - $minVal;
        if ($range < 0.001) $range = 1;

        for ($y = 0; $y < $resultH; $y++) {
            for ($x = 0; $x < $resultW; $x++) {
                $normalized = (int)(($resultData[$y][$x] - $minVal) / $range * 255);
                $normalized = max(0, min(255, $normalized));
                $color = imagecolorallocate($gdResult, $normalized, $normalized, $normalized);
                imagesetpixel($gdResult, $x, $y, $color);
            }
        }

        return $result;
    }

    /**
     * 计算单点匹配值
     */
    private static function computeMatch(
        $gdImage, array $templData, int $x, int $y, int $tplW, int $tplH,
        int $method, float $templSum, float $templSqSum, float $templMean, float $templStd
    ): float {
        $imgSum = 0;
        $imgSqSum = 0;
        $crossSum = 0;
        $sqdiffSum = 0;

        for ($ty = 0; $ty < $tplH; $ty++) {
            for ($tx = 0; $tx < $tplW; $tx++) {
                $rgb = imagecolorat($gdImage, $x + $tx, $y + $ty);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $imgVal = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                $tplVal = $templData[$ty][$tx];

                $imgSum += $imgVal;
                $imgSqSum += $imgVal * $imgVal;
                $crossSum += $imgVal * $tplVal;
                $diff = $imgVal - $tplVal;
                $sqdiffSum += $diff * $diff;
            }
        }

        $n = $tplW * $tplH;
        $imgMean = $imgSum / $n;
        $imgStd = sqrt($imgSqSum / $n - $imgMean * $imgMean);
        if ($imgStd < 1) $imgStd = 1;

        switch ($method) {
            case TM_SQDIFF:
                return $sqdiffSum;

            case TM_SQDIFF_NORMED:
                $norm = sqrt($imgSqSum * $templSqSum);
                return ($norm > 0) ? $sqdiffSum / $norm : 0;

            case TM_CCORR:
                return $crossSum;

            case TM_CCORR_NORMED:
                $norm = sqrt($imgSqSum * $templSqSum);
                return ($norm > 0) ? $crossSum / $norm : 0;

            case TM_CCOEFF:
                return $crossSum - $n * $imgMean * $templMean;

            case TM_CCOEFF_NORMED:
                $ccoeff = $crossSum - $n * $imgMean * $templMean;
                $norm = $n * $imgStd * $templStd;
                return ($norm > 0) ? $ccoeff / $norm : 0;

            default:
                return $sqdiffSum;
        }
    }

    /**
     * 在匹配结果中找最佳位置
     *
     * @param Mat $result matchTemplate 的结果
     * @param int $method 使用的匹配方法
     * @return array [x, y, value]
     */
    public static function minMaxLoc(Mat $result, int $method = TM_SQDIFF): array
    {
        $width = $result->cols;
        $height = $result->rows;
        $gdImage = $result->getGdImage();

        $minVal = 255;
        $maxVal = 0;
        $minLoc = [0, 0];
        $maxLoc = [0, 0];

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gdImage, $x, $y);
                $val = ($rgb >> 16) & 0xFF;

                if ($val < $minVal) {
                    $minVal = $val;
                    $minLoc = [$x, $y];
                }
                if ($val > $maxVal) {
                    $maxVal = $val;
                    $maxLoc = [$x, $y];
                }
            }
        }

        // SQDIFF 方法最小值是最佳匹配，其他方法最大值是最佳匹配
        if ($method == TM_SQDIFF || $method == TM_SQDIFF_NORMED) {
            return ['minVal' => $minVal, 'maxVal' => $maxVal, 'minLoc' => $minLoc, 'maxLoc' => $maxLoc, 'bestLoc' => $minLoc];
        } else {
            return ['minVal' => $minVal, 'maxVal' => $maxVal, 'minLoc' => $minLoc, 'maxLoc' => $maxLoc, 'bestLoc' => $maxLoc];
        }
    }
}
