<?php

namespace CV;

/**
 * 色彩映射
 */
class ColorMap
{
    /**
     * 应用色彩映射
     *
     * @param Mat $src 输入图像（灰度）
     * @param int $colormap 色彩映射类型
     * @return Mat 彩色图像
     */
    public static function applyColorMap(Mat $src, int $colormap): Mat
    {
        if ($src->empty()) {
            return new Mat(1, 1, CV_8U);
        }

        $width = $src->cols;
        $height = $src->rows;
        $gdSrc = $src->getGdImage();

        // 生成查找表
        $lut = self::getColorMapLUT($colormap);

        $result = new Mat($height, $width, CV_8U);
        $gdDst = $result->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gdSrc, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;

                $mapped = $lut[$gray];
                $color = imagecolorallocate($gdDst, $mapped[0], $mapped[1], $mapped[2]);
                imagesetpixel($gdDst, $x, $y, $color);
            }
        }

        return $result;
    }

    /**
     * 获取色彩映射查找表
     */
    private static function getColorMapLUT(int $colormap): array
    {
        $lut = [];

        switch ($colormap) {
            case COLORMAP_AUTUMN:
                for ($i = 0; $i < 256; $i++) {
                    $lut[$i] = [255, (int)($i), 0];
                }
                break;

            case COLORMAP_BONE:
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    if ($t < 0.375) {
                        $r = (int)(255 * $t * 8 / 3 * 7 / 8);
                        $g = (int)(255 * $t * 8 / 3 * 7 / 8);
                        $b = (int)(255 * $t * 8 / 3);
                    } elseif ($t < 0.75) {
                        $r = (int)(255 * (7/8 * (($t - 0.375) * 8/3) + 7/8 * 0.375 * 8/3));
                        $g = (int)(255 * (($t - 0.375) * 8/3 + 7/8 * 0.375 * 8/3));
                        $b = (int)(255 * (7/8 * (($t - 0.375) * 8/3) + 0.375 * 8/3));
                    } else {
                        $r = (int)(255 * (($t - 0.75) * 8/3 + 7/8));
                        $g = (int)(255 * (($t - 0.75) * 8/3 + 7/8));
                        $b = (int)(255 * (7/8 * (($t - 0.75) * 8/3) + 7/8));
                    }
                    $lut[$i] = [min(255, $r), min(255, $g), min(255, $b)];
                }
                break;

            case COLORMAP_JET:
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    if ($t < 0.125) {
                        $r = 0;
                        $g = 0;
                        $b = (int)(255 * (0.5 + $t * 4));
                    } elseif ($t < 0.375) {
                        $r = 0;
                        $g = (int)(255 * (($t - 0.125) * 4));
                        $b = 255;
                    } elseif ($t < 0.625) {
                        $r = (int)(255 * (($t - 0.375) * 4));
                        $g = 255;
                        $b = (int)(255 * (1 - ($t - 0.375) * 4));
                    } elseif ($t < 0.875) {
                        $r = 255;
                        $g = (int)(255 * (1 - ($t - 0.625) * 4));
                        $b = 0;
                    } else {
                        $r = (int)(255 * (1 - ($t - 0.875) * 4 * 0.5));
                        $g = 0;
                        $b = 0;
                    }
                    $lut[$i] = [min(255, max(0, $r)), min(255, max(0, $g)), min(255, max(0, $b))];
                }
                break;

            case COLORMAP_WINTER:
                for ($i = 0; $i < 256; $i++) {
                    $lut[$i] = [0, (int)($i), (int)(255 - $i / 2)];
                }
                break;

            case COLORMAP_RAINBOW:
                for ($i = 0; $i < 256; $i++) {
                    $h = (1 - $i / 255.0) * 300; // 色相从红到蓝
                    $s = 1.0;
                    $v = 1.0;
                    $rgb = self::hsvToRgb($h, $s, $v);
                    $lut[$i] = $rgb;
                }
                break;

            case COLORMAP_OCEAN:
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $r = (int)(255 * max(0, min(1, 3 * $t - 2)));
                    $g = (int)(255 * max(0, min(1, abs(3 * $t - 1.5) - 0.5)));
                    $b = (int)(255 * max(0, min(1, 1 - 3 * $t + 1)));
                    $lut[$i] = [$r, $g, $b];
                }
                break;

            case COLORMAP_SUMMER:
                for ($i = 0; $i < 256; $i++) {
                    $lut[$i] = [(int)($i), (int)(255 * (0.5 + $i / 510.0)), 102];
                }
                break;

            case COLORMAP_SPRING:
                for ($i = 0; $i < 256; $i++) {
                    $lut[$i] = [255, (int)($i), (int)(255 - $i)];
                }
                break;

            case COLORMAP_COOL:
                for ($i = 0; $i < 256; $i++) {
                    $lut[$i] = [(int)($i), (int)(255 - $i), 255];
                }
                break;

            case COLORMAP_HSV:
                for ($i = 0; $i < 256; $i++) {
                    $h = $i * 360 / 255.0;
                    $rgb = self::hsvToRgb($h, 1.0, 1.0);
                    $lut[$i] = $rgb;
                }
                break;

            case COLORMAP_PINK:
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $r = (int)(255 * sqrt((2 * $t + 1) / 3));
                    $g = (int)(255 * sqrt((2 * $t + 1 - $t) / 3));
                    $b = (int)(255 * sqrt($t));
                    $lut[$i] = [min(255, $r), min(255, $g), min(255, $b)];
                }
                break;

            case COLORMAP_HOT:
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    if ($t < 0.4) {
                        $r = (int)(255 * $t / 0.4);
                        $g = 0;
                        $b = 0;
                    } elseif ($t < 0.8) {
                        $r = 255;
                        $g = (int)(255 * ($t - 0.4) / 0.4);
                        $b = 0;
                    } else {
                        $r = 255;
                        $g = 255;
                        $b = (int)(255 * ($t - 0.8) / 0.2);
                    }
                    $lut[$i] = [$r, $g, min(255, $b)];
                }
                break;

            case COLORMAP_PARULA:
                // 简化的 Parula 颜色映射
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $r = (int)(255 * (0.2078 + 0.0924 * sin(2.5 * M_PI * $t + 0.5)));
                    $g = (int)(255 * (0.1647 + 0.3235 * $t + 0.2667 * sin(M_PI * $t)));
                    $b = (int)(255 * (0.5294 + 0.3431 * cos(1.5 * M_PI * $t)));
                    $lut[$i] = [
                        max(0, min(255, $r)),
                        max(0, min(255, $g)),
                        max(0, min(255, $b))
                    ];
                }
                break;

            case COLORMAP_MAGMA:
                // 简化的 Magma 颜色映射
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $r = (int)(255 * min(1, $t * 1.5));
                    $g = (int)(255 * pow($t, 1.5) * 0.7);
                    $b = (int)(255 * (0.3 + 0.5 * $t));
                    $lut[$i] = [min(255, $r), max(0, $g), min(255, $b)];
                }
                break;

            case COLORMAP_INFERNO:
                // 简化的 Inferno 颜色映射
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $r = (int)(255 * min(1, 0.5 + 1.5 * pow($t, 0.8)));
                    $g = (int)(255 * pow($t, 1.2) * 0.9);
                    $b = (int)(255 * max(0, 0.4 - 0.3 * pow($t - 0.5, 2)));
                    $lut[$i] = [min(255, $r), max(0, $g), max(0, $b)];
                }
                break;

            case COLORMAP_PLASMA:
                // 简化的 Plasma 颜色映射
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $r = (int)(255 * (0.05 + 0.85 * $t + 0.1 * sin(3 * M_PI * $t)));
                    $g = (int)(255 * pow($t, 2));
                    $b = (int)(255 * (0.53 + 0.45 * cos(M_PI * $t)));
                    $lut[$i] = [
                        max(0, min(255, $r)),
                        max(0, min(255, $g)),
                        max(0, min(255, $b))
                    ];
                }
                break;

            case COLORMAP_VIRIDIS:
                // 简化的 Viridis 颜色映射
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $r = (int)(255 * (0.267 + 0.004 * $t + 0.329 * pow($t, 2)));
                    $g = (int)(255 * (0.004 + 0.873 * $t - 0.376 * pow($t, 2)));
                    $b = (int)(255 * (0.329 + 0.423 * $t - 0.256 * pow($t, 2)));
                    $lut[$i] = [
                        max(0, min(255, $r)),
                        max(0, min(255, $g)),
                        max(0, min(255, $b))
                    ];
                }
                break;

            case COLORMAP_CIVIDIS:
                // 简化的 Cividis 颜色映射
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $r = (int)(255 * (-0.046 + 0.93 * $t + 0.116 * pow($t, 2)));
                    $g = (int)(255 * (0.135 + 0.373 * $t + 0.492 * pow($t, 2)));
                    $b = (int)(255 * (0.338 - 0.033 * $t + 0.195 * pow($t, 2)));
                    $lut[$i] = [
                        max(0, min(255, $r)),
                        max(0, min(255, $g)),
                        max(0, min(255, $b))
                    ];
                }
                break;

            case COLORMAP_TWILIGHT:
                // 简化的 Twilight 颜色映射（循环）
                for ($i = 0; $i < 256; $i++) {
                    $t = $i / 255.0;
                    $angle = $t * 2 * M_PI;
                    $r = (int)(255 * (0.5 + 0.4 * sin($angle)));
                    $g = (int)(255 * (0.3 + 0.2 * cos($angle)));
                    $b = (int)(255 * (0.5 + 0.4 * cos($angle + M_PI/3)));
                    $lut[$i] = [
                        max(0, min(255, $r)),
                        max(0, min(255, $g)),
                        max(0, min(255, $b))
                    ];
                }
                break;

            default: // COLORMAP_AUTUMN 作为默认
                for ($i = 0; $i < 256; $i++) {
                    $lut[$i] = [255, (int)($i), 0];
                }
        }

        return $lut;
    }

    /**
     * HSV 转 RGB
     */
    private static function hsvToRgb(float $h, float $s, float $v): array
    {
        $h = fmod($h, 360);
        if ($h < 0) $h += 360;

        $c = $v * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $v - $c;

        if ($h < 60) {
            $r = $c; $g = $x; $b = 0;
        } elseif ($h < 120) {
            $r = $x; $g = $c; $b = 0;
        } elseif ($h < 180) {
            $r = 0; $g = $c; $b = $x;
        } elseif ($h < 240) {
            $r = 0; $g = $x; $b = $c;
        } elseif ($h < 300) {
            $r = $x; $g = 0; $b = $c;
        } else {
            $r = $c; $g = 0; $b = $x;
        }

        return [
            (int)(($r + $m) * 255),
            (int)(($g + $m) * 255),
            (int)(($b + $m) * 255)
        ];
    }
}
