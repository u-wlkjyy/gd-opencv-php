<?php

namespace CV\Tests\Unit;

use PHPUnit\Framework\TestCase;
use CV\Mat;
use function CV\cvtColor;
use function CV\resize;
use function CV\rotate;
use function CV\flip;
use function CV\GaussianBlur;
use function CV\medianBlur;
use function CV\blur;
use function CV\threshold;
use function CV\adaptiveThreshold;
use function CV\inRange;
use function CV\Canny;
use function CV\Sobel;
use function CV\Laplacian;
use function CV\erode;
use function CV\dilate;
use function CV\morphologyEx;
use function CV\getStructuringElement;
use const CV\CV_8U;
use const CV\COLOR_BGR2GRAY;
use const CV\COLOR_BGR2HSV;
use const CV\ROTATE_90_CLOCKWISE;
use const CV\ROTATE_180;
use const CV\THRESH_BINARY;
use const CV\THRESH_OTSU;
use const CV\ADAPTIVE_THRESH_GAUSSIAN_C;
use const CV\MORPH_RECT;
use const CV\MORPH_OPEN;
use const CV\MORPH_CLOSE;

class ImageProcessingTest extends TestCase
{
    private Mat $testImage;

    protected function setUp(): void
    {
        $this->testImage = new Mat(200, 300, CV_8U, [128, 128, 128]);
    }

    // ==================== Color Conversion ====================

    public function testCvtColorBGR2Gray(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);

        $this->assertEquals(1, $gray->channels);
        $this->assertEquals($this->testImage->rows, $gray->rows);
        $this->assertEquals($this->testImage->cols, $gray->cols);
    }

    public function testCvtColorBGR2HSV(): void
    {
        $hsv = cvtColor($this->testImage, COLOR_BGR2HSV);

        $this->assertEquals(3, $hsv->channels);
        $this->assertEquals($this->testImage->rows, $hsv->rows);
        $this->assertEquals($this->testImage->cols, $hsv->cols);
    }

    // ==================== Geometric Transforms ====================

    public function testResizeWithSize(): void
    {
        $resized = resize($this->testImage, [150, 100]);

        $this->assertEquals(150, $resized->cols);
        $this->assertEquals(100, $resized->rows);
    }

    public function testResizeWithScale(): void
    {
        $resized = resize($this->testImage, [], 0.5, 0.5);

        $this->assertEquals(150, $resized->cols);
        $this->assertEquals(100, $resized->rows);
    }

    public function testRotate90(): void
    {
        $rotated = rotate($this->testImage, ROTATE_90_CLOCKWISE);

        $this->assertEquals($this->testImage->rows, $rotated->cols);
        $this->assertEquals($this->testImage->cols, $rotated->rows);
    }

    public function testRotate180(): void
    {
        $rotated = rotate($this->testImage, ROTATE_180);

        $this->assertEquals($this->testImage->rows, $rotated->rows);
        $this->assertEquals($this->testImage->cols, $rotated->cols);
    }

    public function testFlipHorizontal(): void
    {
        $flipped = flip($this->testImage, 1);

        $this->assertEquals($this->testImage->rows, $flipped->rows);
        $this->assertEquals($this->testImage->cols, $flipped->cols);
    }

    public function testFlipVertical(): void
    {
        $flipped = flip($this->testImage, 0);

        $this->assertEquals($this->testImage->rows, $flipped->rows);
        $this->assertEquals($this->testImage->cols, $flipped->cols);
    }

    // ==================== Filtering ====================

    public function testBlur(): void
    {
        $blurred = blur($this->testImage, [5, 5]);

        $this->assertFalse($blurred->empty());
        $this->assertEquals($this->testImage->rows, $blurred->rows);
        $this->assertEquals($this->testImage->cols, $blurred->cols);
    }

    public function testGaussianBlur(): void
    {
        $blurred = GaussianBlur($this->testImage, [5, 5], 0);

        $this->assertFalse($blurred->empty());
        $this->assertEquals($this->testImage->rows, $blurred->rows);
    }

    public function testMedianBlur(): void
    {
        $blurred = medianBlur($this->testImage, 5);

        $this->assertFalse($blurred->empty());
        $this->assertEquals($this->testImage->rows, $blurred->rows);
    }

    // ==================== Edge Detection ====================

    public function testCanny(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        $edges = Canny($gray, 50, 150);

        $this->assertEquals(1, $edges->channels);
        $this->assertEquals($gray->rows, $edges->rows);
    }

    public function testSobel(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        $sobelX = Sobel($gray, CV_8U, 1, 0);

        $this->assertFalse($sobelX->empty());
    }

    public function testLaplacian(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        $laplacian = Laplacian($gray, CV_8U);

        $this->assertFalse($laplacian->empty());
    }

    // ==================== Thresholding ====================

    public function testThresholdBinary(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        list($thresh, $binary) = threshold($gray, 127, 255, THRESH_BINARY);

        $this->assertFalse($binary->empty());
        $this->assertEquals(127.0, $thresh);
    }

    public function testThresholdOtsu(): void
    {
        // 创建有对比度的图像用于 Otsu
        $img = new Mat(100, 100, CV_8U, [50, 50, 50]);
        \CV\rectangle($img, [25, 25], [75, 75], [200, 200, 200], -1);

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        list($thresh, $binary) = threshold($gray, 0, 255, THRESH_BINARY | THRESH_OTSU);

        $this->assertFalse($binary->empty());
        $this->assertGreaterThanOrEqual(0, $thresh);
    }

    public function testAdaptiveThreshold(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        $adaptive = adaptiveThreshold($gray, 255, ADAPTIVE_THRESH_GAUSSIAN_C, THRESH_BINARY, 11, 2);

        $this->assertFalse($adaptive->empty());
    }

    public function testInRange(): void
    {
        $mask = inRange($this->testImage, [100, 100, 100], [200, 200, 200]);

        $this->assertEquals(1, $mask->channels);
    }

    // ==================== Morphological Operations ====================

    public function testGetStructuringElement(): void
    {
        $kernel = getStructuringElement(MORPH_RECT, [5, 5]);

        $this->assertCount(5, $kernel);
        $this->assertCount(5, $kernel[0]);
    }

    public function testErode(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
        $kernel = getStructuringElement(MORPH_RECT, [3, 3]);
        $eroded = erode($binary, $kernel);

        $this->assertFalse($eroded->empty());
    }

    public function testDilate(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
        $kernel = getStructuringElement(MORPH_RECT, [3, 3]);
        $dilated = dilate($binary, $kernel);

        $this->assertFalse($dilated->empty());
    }

    public function testMorphologyExOpen(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
        $kernel = getStructuringElement(MORPH_RECT, [3, 3]);
        $opened = morphologyEx($binary, MORPH_OPEN, $kernel);

        $this->assertFalse($opened->empty());
    }

    public function testMorphologyExClose(): void
    {
        $gray = cvtColor($this->testImage, COLOR_BGR2GRAY);
        list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
        $kernel = getStructuringElement(MORPH_RECT, [3, 3]);
        $closed = morphologyEx($binary, MORPH_CLOSE, $kernel);

        $this->assertFalse($closed->empty());
    }
}
