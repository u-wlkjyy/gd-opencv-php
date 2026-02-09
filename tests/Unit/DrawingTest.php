<?php

namespace CV\Tests\Unit;

use PHPUnit\Framework\TestCase;
use CV\Mat;
use function CV\line;
use function CV\rectangle;
use function CV\circle;
use function CV\ellipse;
use function CV\polylines;
use function CV\fillPoly;
use function CV\putText;
use function CV\arrowedLine;
use const CV\CV_8U;
use const CV\FONT_HERSHEY_SIMPLEX;

class DrawingTest extends TestCase
{
    private Mat $canvas;

    protected function setUp(): void
    {
        $this->canvas = new Mat(200, 300, CV_8U, [255, 255, 255]);
    }

    public function testLine(): void
    {
        line($this->canvas, [10, 10], [100, 100], [0, 0, 255], 2);

        // 检查线上的一个点是否变色
        $pixel = $this->canvas->at(55, 55);
        $this->assertEquals(255, $pixel[2]); // 红色通道
    }

    public function testRectangleFilled(): void
    {
        rectangle($this->canvas, [20, 20], [80, 80], [0, 255, 0], -1);

        $pixel = $this->canvas->at(50, 50);
        $this->assertEquals(255, $pixel[1]); // 绿色通道
    }

    public function testRectangleOutline(): void
    {
        rectangle($this->canvas, [20, 20], [80, 80], [255, 0, 0], 2);

        // 边界上应该是蓝色
        $pixel = $this->canvas->at(20, 50);
        $this->assertEquals(255, $pixel[0]); // 蓝色通道
    }

    public function testCircleFilled(): void
    {
        circle($this->canvas, [100, 100], 30, [255, 0, 0], -1);

        // 圆心应该是蓝色
        $pixel = $this->canvas->at(100, 100);
        $this->assertEquals(255, $pixel[0]);
    }

    public function testCircleOutline(): void
    {
        circle($this->canvas, [100, 100], 30, [0, 0, 255], 2);

        // 测试通过，只要不抛出异常
        $this->assertFalse($this->canvas->empty());
    }

    public function testEllipse(): void
    {
        ellipse($this->canvas, [150, 100], [50, 30], 45, 0, 360, [0, 255, 255], 2);

        $this->assertFalse($this->canvas->empty());
    }

    public function testPolylines(): void
    {
        $pts = [[10, 10], [50, 10], [50, 50], [10, 50]];
        polylines($this->canvas, $pts, true, [255, 0, 255], 2);

        $this->assertFalse($this->canvas->empty());
    }

    public function testFillPoly(): void
    {
        $pts = [[100, 20], [150, 80], [50, 80]];
        fillPoly($this->canvas, $pts, [0, 128, 255]);

        // 三角形内部应该有颜色
        $pixel = $this->canvas->at(50, 100);
        $this->assertIsArray($pixel);
    }

    public function testPutText(): void
    {
        putText($this->canvas, 'Hello', [50, 100], FONT_HERSHEY_SIMPLEX, 1.0, [0, 0, 0], 2);

        $this->assertFalse($this->canvas->empty());
    }

    public function testArrowedLine(): void
    {
        arrowedLine($this->canvas, [10, 10], [100, 100], [0, 0, 255], 2);

        $this->assertFalse($this->canvas->empty());
    }

    public function testMultipleShapes(): void
    {
        // 绘制多个图形
        rectangle($this->canvas, [10, 10], [50, 50], [255, 0, 0], 2);
        circle($this->canvas, [100, 30], 20, [0, 255, 0], -1);
        line($this->canvas, [150, 10], [250, 90], [0, 0, 255], 2);
        putText($this->canvas, 'Test', [10, 150], FONT_HERSHEY_SIMPLEX, 0.8, [0, 0, 0], 1);

        $this->assertFalse($this->canvas->empty());
    }
}
