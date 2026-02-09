<?php

namespace CV;

/**
 * Drawing functions
 */
class Draw
{
    /**
     * Draw a line
     *
     * @param Mat $img Target image
     * @param array $pt1 Start point [x, y]
     * @param array $pt2 End point [x, y]
     * @param array $color Color [B, G, R]
     * @param int $thickness Line thickness
     * @param int $lineType Line type (LINE_4, LINE_8, LINE_AA)
     */
    public static function line(Mat $img, array $pt1, array $pt2, array $color, int $thickness = 1, int $lineType = LINE_8): void
    {
        if ($img->empty()) {
            return;
        }

        $image = $img->getGdImage();
        $gdColor = self::allocateColor($image, $color);

        $x1 = (int)$pt1[0];
        $y1 = (int)$pt1[1];
        $x2 = (int)$pt2[0];
        $y2 = (int)$pt2[1];

        if ($thickness === 1) {
            if ($lineType === LINE_AA) {
                imageantialias($image, true);
            }
            imageline($image, $x1, $y1, $x2, $y2, $gdColor);
            if ($lineType === LINE_AA) {
                imageantialias($image, false);
            }
        } else {
            // Draw thick line using polygon
            imagesetthickness($image, $thickness);
            imageline($image, $x1, $y1, $x2, $y2, $gdColor);
            imagesetthickness($image, 1);
        }
    }

    /**
     * Draw a rectangle
     *
     * @param Mat $img Target image
     * @param array $pt1 Top-left corner [x, y]
     * @param array $pt2 Bottom-right corner [x, y]
     * @param array $color Color [B, G, R]
     * @param int $thickness Line thickness (-1 for filled)
     * @param int $lineType Line type
     */
    public static function rectangle(Mat $img, array $pt1, array $pt2, array $color, int $thickness = 1, int $lineType = LINE_8): void
    {
        if ($img->empty()) {
            return;
        }

        $image = $img->getGdImage();
        $gdColor = self::allocateColor($image, $color);

        $x1 = (int)$pt1[0];
        $y1 = (int)$pt1[1];
        $x2 = (int)$pt2[0];
        $y2 = (int)$pt2[1];

        if ($thickness < 0) {
            imagefilledrectangle($image, $x1, $y1, $x2, $y2, $gdColor);
        } else {
            imagesetthickness($image, $thickness);
            imagerectangle($image, $x1, $y1, $x2, $y2, $gdColor);
            imagesetthickness($image, 1);
        }
    }

    /**
     * Draw a circle
     *
     * @param Mat $img Target image
     * @param array $center Center point [x, y]
     * @param int $radius Circle radius
     * @param array $color Color [B, G, R]
     * @param int $thickness Line thickness (-1 for filled)
     * @param int $lineType Line type
     */
    public static function circle(Mat $img, array $center, int $radius, array $color, int $thickness = 1, int $lineType = LINE_8): void
    {
        if ($img->empty()) {
            return;
        }

        $image = $img->getGdImage();
        $gdColor = self::allocateColor($image, $color);

        $cx = (int)$center[0];
        $cy = (int)$center[1];
        $diameter = $radius * 2;

        if ($lineType === LINE_AA) {
            imageantialias($image, true);
        }

        if ($thickness < 0) {
            imagefilledellipse($image, $cx, $cy, $diameter, $diameter, $gdColor);
        } else {
            // Draw multiple ellipses for thickness
            for ($i = 0; $i < $thickness; $i++) {
                $d = $diameter - $i * 2;
                if ($d > 0) {
                    imageellipse($image, $cx, $cy, $d, $d, $gdColor);
                }
            }
        }

        if ($lineType === LINE_AA) {
            imageantialias($image, false);
        }
    }

    /**
     * Draw an ellipse
     *
     * @param Mat $img Target image
     * @param array $center Center point [x, y]
     * @param array $axes Axes lengths [width/2, height/2]
     * @param float $angle Rotation angle
     * @param float $startAngle Start angle
     * @param float $endAngle End angle
     * @param array $color Color [B, G, R]
     * @param int $thickness Line thickness (-1 for filled)
     */
    public static function ellipse(Mat $img, array $center, array $axes, float $angle, float $startAngle, float $endAngle, array $color, int $thickness = 1): void
    {
        if ($img->empty()) {
            return;
        }

        $image = $img->getGdImage();
        $gdColor = self::allocateColor($image, $color);

        $cx = (int)$center[0];
        $cy = (int)$center[1];
        $width = (int)($axes[0] * 2);
        $height = (int)($axes[1] * 2);

        if ($thickness < 0) {
            if ($startAngle === 0 && $endAngle === 360) {
                imagefilledellipse($image, $cx, $cy, $width, $height, $gdColor);
            } else {
                imagefilledarc($image, $cx, $cy, $width, $height, (int)$startAngle, (int)$endAngle, $gdColor, IMG_ARC_PIE);
            }
        } else {
            if ($startAngle === 0 && $endAngle === 360) {
                imageellipse($image, $cx, $cy, $width, $height, $gdColor);
            } else {
                imagearc($image, $cx, $cy, $width, $height, (int)$startAngle, (int)$endAngle, $gdColor);
            }
        }
    }

    /**
     * Draw polylines
     *
     * @param Mat $img Target image
     * @param array $pts Array of points
     * @param bool $isClosed Whether to close the polyline
     * @param array $color Color [B, G, R]
     * @param int $thickness Line thickness
     */
    public static function polylines(Mat $img, array $pts, bool $isClosed, array $color, int $thickness = 1): void
    {
        if ($img->empty() || empty($pts)) {
            return;
        }

        $image = $img->getGdImage();
        $gdColor = self::allocateColor($image, $color);

        $points = [];
        foreach ($pts as $pt) {
            $points[] = (int)$pt[0];
            $points[] = (int)$pt[1];
        }

        if ($isClosed) {
            $points[] = (int)$pts[0][0];
            $points[] = (int)$pts[0][1];
        }

        imagesetthickness($image, $thickness);

        for ($i = 0; $i < count($points) - 2; $i += 2) {
            imageline($image, $points[$i], $points[$i + 1], $points[$i + 2], $points[$i + 3], $gdColor);
        }

        imagesetthickness($image, 1);
    }

    /**
     * Draw filled polygon
     *
     * @param Mat $img Target image
     * @param array $pts Array of points
     * @param array $color Color [B, G, R]
     */
    public static function fillPoly(Mat $img, array $pts, array $color): void
    {
        if ($img->empty() || empty($pts)) {
            return;
        }

        $image = $img->getGdImage();
        $gdColor = self::allocateColor($image, $color);

        $points = [];
        foreach ($pts as $pt) {
            $points[] = (int)$pt[0];
            $points[] = (int)$pt[1];
        }

        imagefilledpolygon($image, $points, $gdColor);
    }

    /**
     * Draw text
     *
     * @param Mat $img Target image
     * @param string $text Text string
     * @param array $org Origin point [x, y]
     * @param int $fontFace Font face
     * @param float $fontScale Font scale
     * @param array $color Color [B, G, R]
     * @param int $thickness Line thickness
     * @param int $lineType Line type
     * @param bool $bottomLeftOrigin If true, origin is at bottom-left
     */
    public static function putText(Mat $img, string $text, array $org, int $fontFace, float $fontScale, array $color, int $thickness = 1, int $lineType = LINE_8, bool $bottomLeftOrigin = false): void
    {
        if ($img->empty()) {
            return;
        }

        $image = $img->getGdImage();
        $gdColor = self::allocateColor($image, $color);

        $x = (int)$org[0];
        $y = (int)$org[1];

        // Map font scale to GD font size (1-5)
        $gdFont = max(1, min(5, (int)($fontScale * 3)));

        // Calculate string dimensions
        $stringWidth = imagefontwidth($gdFont) * strlen($text);
        $stringHeight = imagefontheight($gdFont);

        if ($bottomLeftOrigin) {
            $y -= $stringHeight;
        }

        // Draw with thickness simulation
        for ($i = 0; $i < $thickness; $i++) {
            imagestring($image, $gdFont, $x + $i, $y, $text, $gdColor);
            if ($thickness > 1) {
                imagestring($image, $gdFont, $x, $y + $i, $text, $gdColor);
            }
        }
    }

    /**
     * Draw text with TrueType font
     *
     * @param Mat $img Target image
     * @param string $text Text string
     * @param array $org Origin point [x, y]
     * @param string $fontFile Path to TTF font file
     * @param float $fontSize Font size in points
     * @param array $color Color [B, G, R]
     * @param float $angle Rotation angle
     */
    public static function putTextTTF(Mat $img, string $text, array $org, string $fontFile, float $fontSize, array $color, float $angle = 0): void
    {
        if ($img->empty() || !file_exists($fontFile)) {
            return;
        }

        $image = $img->getGdImage();
        $gdColor = self::allocateColor($image, $color);

        $x = (int)$org[0];
        $y = (int)$org[1];

        imagettftext($image, $fontSize, $angle, $x, $y, $gdColor, $fontFile, $text);
    }

    /**
     * Get text size
     *
     * @param string $text Text string
     * @param int $fontFace Font face
     * @param float $fontScale Font scale
     * @param int $thickness Thickness
     * @return array [width, height] and baseline
     */
    public static function getTextSize(string $text, int $fontFace, float $fontScale, int $thickness): array
    {
        $gdFont = max(1, min(5, (int)($fontScale * 3)));

        $width = imagefontwidth($gdFont) * strlen($text);
        $height = imagefontheight($gdFont);

        return [[$width, $height], (int)($height * 0.2)];
    }

    /**
     * Draw arrow line
     *
     * @param Mat $img Target image
     * @param array $pt1 Start point
     * @param array $pt2 End point (arrow tip)
     * @param array $color Color [B, G, R]
     * @param int $thickness Line thickness
     * @param int $tipLength Arrow tip length
     */
    public static function arrowedLine(Mat $img, array $pt1, array $pt2, array $color, int $thickness = 1, int $tipLength = 10): void
    {
        // Draw the main line
        self::line($img, $pt1, $pt2, $color, $thickness);

        // Calculate arrow head
        $dx = $pt2[0] - $pt1[0];
        $dy = $pt2[1] - $pt1[1];
        $length = sqrt($dx * $dx + $dy * $dy);

        if ($length === 0) {
            return;
        }

        $dx /= $length;
        $dy /= $length;

        // Perpendicular direction
        $px = -$dy;
        $py = $dx;

        // Arrow head points
        $tipX = $pt2[0] - $dx * $tipLength;
        $tipY = $pt2[1] - $dy * $tipLength;

        $arrow1 = [
            $tipX + $px * $tipLength * 0.5,
            $tipY + $py * $tipLength * 0.5
        ];
        $arrow2 = [
            $tipX - $px * $tipLength * 0.5,
            $tipY - $py * $tipLength * 0.5
        ];

        self::line($img, $pt2, $arrow1, $color, $thickness);
        self::line($img, $pt2, $arrow2, $color, $thickness);
    }

    /**
     * Allocate GD color from BGR array
     */
    private static function allocateColor($image, array $color): int
    {
        $b = (int)($color[0] ?? 0);
        $g = (int)($color[1] ?? 0);
        $r = (int)($color[2] ?? 0);
        $a = isset($color[3]) ? (int)((255 - $color[3]) / 2) : 0;

        if ($a > 0) {
            return imagecolorallocatealpha($image, $r, $g, $b, $a);
        }
        return imagecolorallocate($image, $r, $g, $b);
    }
}
