<?php

namespace CV\Tests\Unit;

use PHPUnit\Framework\TestCase;
use CV\Mat;
use function CV\imread;
use function CV\imwrite;
use function CV\pyrDown;
use function CV\pyrUp;
use function CV\copyMakeBorder;
use function CV\applyColorMap;
use function CV\cvtColor;
use const CV\CV_8U;
use const CV\COLOR_BGR2GRAY;
use const CV\BORDER_CONSTANT;
use const CV\BORDER_REPLICATE;
use const CV\COLORMAP_JET;
use const CV\COLORMAP_HOT;
use const CV\COLORMAP_VIRIDIS;

class MiscFunctionsTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir();
    }

    // ==================== Image I/O ====================

    public function testImwriteAndImreadPng(): void
    {
        $img = new Mat(50, 50, CV_8U, [100, 150, 200]);
        $file = $this->tempDir . '/test_' . uniqid() . '.png';

        $result = imwrite($file, $img);
        $this->assertTrue($result);
        $this->assertFileExists($file);

        $loaded = imread($file);
        $this->assertFalse($loaded->empty());
        $this->assertEquals(50, $loaded->rows);
        $this->assertEquals(50, $loaded->cols);

        unlink($file);
    }

    public function testImwriteAndImreadJpeg(): void
    {
        $img = new Mat(100, 100, CV_8U, [255, 128, 64]);
        $file = $this->tempDir . '/test_' . uniqid() . '.jpg';

        $result = imwrite($file, $img);
        $this->assertTrue($result);

        $loaded = imread($file);
        $this->assertFalse($loaded->empty());

        unlink($file);
    }

    // ==================== Image Pyramid ====================

    public function testPyrDown(): void
    {
        $img = new Mat(200, 300, CV_8U, [128, 128, 128]);
        $down = pyrDown($img);

        $this->assertEquals(100, $down->rows);
        $this->assertEquals(150, $down->cols);
    }

    public function testPyrUp(): void
    {
        $img = new Mat(100, 150, CV_8U, [128, 128, 128]);
        $up = pyrUp($img);

        $this->assertEquals(200, $up->rows);
        $this->assertEquals(300, $up->cols);
    }

    public function testPyrDownUp(): void
    {
        $img = new Mat(200, 300, CV_8U, [128, 128, 128]);
        $down = pyrDown($img);
        $up = pyrUp($down);

        $this->assertEquals($img->rows, $up->rows);
        $this->assertEquals($img->cols, $up->cols);
    }

    // ==================== Border ====================

    public function testCopyMakeBorderConstant(): void
    {
        $img = new Mat(100, 100, CV_8U, [128, 128, 128]);
        $bordered = copyMakeBorder($img, 10, 20, 30, 40, BORDER_CONSTANT, [255, 0, 0]);

        $this->assertEquals(130, $bordered->rows); // 100 + 10 + 20
        $this->assertEquals(170, $bordered->cols); // 100 + 30 + 40
    }

    public function testCopyMakeBorderReplicate(): void
    {
        $img = new Mat(50, 50, CV_8U, [128, 128, 128]);
        $bordered = copyMakeBorder($img, 10, 10, 10, 10, BORDER_REPLICATE);

        $this->assertEquals(70, $bordered->rows);
        $this->assertEquals(70, $bordered->cols);
    }

    // ==================== Color Map ====================

    public function testApplyColorMapJet(): void
    {
        $img = new Mat(100, 100, CV_8U, [128, 128, 128]);
        $gray = cvtColor($img, COLOR_BGR2GRAY);
        $colored = applyColorMap($gray, COLORMAP_JET);

        $this->assertEquals(3, $colored->channels);
    }

    public function testApplyColorMapHot(): void
    {
        $img = new Mat(100, 100, CV_8U, [64, 64, 64]);
        $gray = cvtColor($img, COLOR_BGR2GRAY);
        $colored = applyColorMap($gray, COLORMAP_HOT);

        $this->assertEquals(3, $colored->channels);
    }

    public function testApplyColorMapViridis(): void
    {
        $img = new Mat(100, 100, CV_8U, [200, 200, 200]);
        $gray = cvtColor($img, COLOR_BGR2GRAY);
        $colored = applyColorMap($gray, COLORMAP_VIRIDIS);

        $this->assertEquals(3, $colored->channels);
    }

    public function testGradientColorMap(): void
    {
        // 创建渐变图像
        $img = new Mat(100, 256, CV_8U);
        $gdImage = $img->getGdImage();
        for ($x = 0; $x < 256; $x++) {
            $color = imagecolorallocate($gdImage, $x, $x, $x);
            for ($y = 0; $y < 100; $y++) {
                imagesetpixel($gdImage, $x, $y, $color);
            }
        }

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        $colored = applyColorMap($gray, COLORMAP_JET);

        $this->assertEquals(3, $colored->channels);
        $this->assertFalse($colored->empty());
    }
}
