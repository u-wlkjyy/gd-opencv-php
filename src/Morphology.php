<?php

namespace CV;

/**
 * Morphological operations
 */
class Morphology
{
    /**
     * Create structuring element
     *
     * @param int $shape Shape type (MORPH_RECT, MORPH_CROSS, MORPH_ELLIPSE)
     * @param array $ksize Kernel size [width, height]
     * @return array 2D structuring element
     */
    public static function getStructuringElement(int $shape, array $ksize): array
    {
        $kw = (int)$ksize[0];
        $kh = (int)$ksize[1];
        $element = [];

        $centerX = (int)($kw / 2);
        $centerY = (int)($kh / 2);

        for ($y = 0; $y < $kh; $y++) {
            $row = [];
            for ($x = 0; $x < $kw; $x++) {
                switch ($shape) {
                    case MORPH_RECT:
                        $row[] = 1;
                        break;

                    case MORPH_CROSS:
                        $row[] = ($x === $centerX || $y === $centerY) ? 1 : 0;
                        break;

                    case MORPH_ELLIPSE:
                        $dx = ($x - $centerX) / max(1, $centerX);
                        $dy = ($y - $centerY) / max(1, $centerY);
                        $row[] = ($dx * $dx + $dy * $dy <= 1) ? 1 : 0;
                        break;

                    default:
                        $row[] = 1;
                }
            }
            $element[] = $row;
        }

        return $element;
    }

    /**
     * Erode image
     *
     * @param Mat $src Source image
     * @param array $kernel Structuring element
     * @param int $iterations Number of erosion iterations
     * @return Mat Eroded image
     */
    public static function erode(Mat $src, array $kernel, int $iterations = 1): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $result = $src->copy();

        for ($i = 0; $i < $iterations; $i++) {
            $result = self::applyMorphOp($result, $kernel, 'erode');
        }

        return $result;
    }

    /**
     * Dilate image
     *
     * @param Mat $src Source image
     * @param array $kernel Structuring element
     * @param int $iterations Number of dilation iterations
     * @return Mat Dilated image
     */
    public static function dilate(Mat $src, array $kernel, int $iterations = 1): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        $result = $src->copy();

        for ($i = 0; $i < $iterations; $i++) {
            $result = self::applyMorphOp($result, $kernel, 'dilate');
        }

        return $result;
    }

    /**
     * Apply morphological operation
     *
     * @param Mat $src Source image
     * @param int $op Operation type (MORPH_ERODE, MORPH_DILATE, etc.)
     * @param array $kernel Structuring element
     * @param int $iterations Number of iterations
     * @return Mat Result image
     */
    public static function morphologyEx(Mat $src, int $op, array $kernel, int $iterations = 1): Mat
    {
        if ($src->empty()) {
            return new Mat();
        }

        switch ($op) {
            case MORPH_ERODE:
                return self::erode($src, $kernel, $iterations);

            case MORPH_DILATE:
                return self::dilate($src, $kernel, $iterations);

            case MORPH_OPEN:
                // Opening = erosion followed by dilation
                $eroded = self::erode($src, $kernel, $iterations);
                return self::dilate($eroded, $kernel, $iterations);

            case MORPH_CLOSE:
                // Closing = dilation followed by erosion
                $dilated = self::dilate($src, $kernel, $iterations);
                return self::erode($dilated, $kernel, $iterations);

            case MORPH_GRADIENT:
                // Gradient = dilation - erosion
                $dilated = self::dilate($src, $kernel, $iterations);
                $eroded = self::erode($src, $kernel, $iterations);
                return self::subtract($dilated, $eroded);

            case MORPH_TOPHAT:
                // Top Hat = src - opening
                $opened = self::morphologyEx($src, MORPH_OPEN, $kernel, $iterations);
                return self::subtract($src, $opened);

            case MORPH_BLACKHAT:
                // Black Hat = closing - src
                $closed = self::morphologyEx($src, MORPH_CLOSE, $kernel, $iterations);
                return self::subtract($closed, $src);

            default:
                return $src->copy();
        }
    }

    /**
     * Apply single morphological operation (erode or dilate)
     */
    private static function applyMorphOp(Mat $src, array $kernel, string $op): Mat
    {
        $width = $src->cols;
        $height = $src->rows;
        $kh = count($kernel);
        $kw = count($kernel[0]);
        $halfKh = (int)($kh / 2);
        $halfKw = (int)($kw / 2);

        $dst = new Mat($height, $width, $src->dtype);
        $dst->channels = $src->channels;
        $srcImage = $src->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($op === 'erode') {
                    $minR = $minG = $minB = 255;
                } else {
                    $maxR = $maxG = $maxB = 0;
                }

                for ($ky = 0; $ky < $kh; $ky++) {
                    for ($kx = 0; $kx < $kw; $kx++) {
                        if ($kernel[$ky][$kx] === 0) {
                            continue;
                        }

                        $px = $x + $kx - $halfKw;
                        $py = $y + $ky - $halfKh;

                        // Border handling
                        $px = max(0, min($width - 1, $px));
                        $py = max(0, min($height - 1, $py));

                        $rgb = imagecolorat($srcImage, $px, $py);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;

                        if ($op === 'erode') {
                            $minR = min($minR, $r);
                            $minG = min($minG, $g);
                            $minB = min($minB, $b);
                        } else {
                            $maxR = max($maxR, $r);
                            $maxG = max($maxG, $g);
                            $maxB = max($maxB, $b);
                        }
                    }
                }

                if ($op === 'erode') {
                    $color = imagecolorallocate($dstImage, $minR, $minG, $minB);
                } else {
                    $color = imagecolorallocate($dstImage, $maxR, $maxG, $maxB);
                }
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }

    /**
     * Subtract two images
     */
    private static function subtract(Mat $src1, Mat $src2): Mat
    {
        $width = $src1->cols;
        $height = $src1->rows;

        $dst = new Mat($height, $width, CV_8U);
        $dst->channels = $src1->channels;
        $img1 = $src1->getGdImage();
        $img2 = $src2->getGdImage();
        $dstImage = $dst->getGdImage();

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb1 = imagecolorat($img1, $x, $y);
                $rgb2 = imagecolorat($img2, $x, $y);

                $r = max(0, (($rgb1 >> 16) & 0xFF) - (($rgb2 >> 16) & 0xFF));
                $g = max(0, (($rgb1 >> 8) & 0xFF) - (($rgb2 >> 8) & 0xFF));
                $b = max(0, ($rgb1 & 0xFF) - ($rgb2 & 0xFF));

                $color = imagecolorallocate($dstImage, $r, $g, $b);
                imagesetpixel($dstImage, $x, $y, $color);
            }
        }

        return $dst;
    }
}
