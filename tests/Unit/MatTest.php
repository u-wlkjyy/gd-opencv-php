<?php

namespace CV\Tests\Unit;

use PHPUnit\Framework\TestCase;
use CV\Mat;
use const CV\CV_8U;

class MatTest extends TestCase
{
    public function testConstructor(): void
    {
        $mat = new Mat(100, 200, CV_8U);

        $this->assertEquals(100, $mat->rows);
        $this->assertEquals(200, $mat->cols);
        $this->assertEquals(3, $mat->channels);
        $this->assertFalse($mat->empty());
    }

    public function testConstructorWithColor(): void
    {
        $mat = new Mat(50, 50, CV_8U, [255, 128, 64]);

        $pixel = $mat->at(25, 25);
        $this->assertIsArray($pixel);
        $this->assertEquals(255, $pixel[0]); // B
        $this->assertEquals(128, $pixel[1]); // G
        $this->assertEquals(64, $pixel[2]);  // R
    }

    public function testZeros(): void
    {
        $mat = Mat::zeros(100, 100, CV_8U);

        $this->assertFalse($mat->empty());
        $pixel = $mat->at(50, 50);
        $this->assertIsArray($pixel);
        $this->assertEquals(0, $pixel[0]);
        $this->assertEquals(0, $pixel[1]);
        $this->assertEquals(0, $pixel[2]);
    }

    public function testOnes(): void
    {
        $mat = Mat::ones(100, 100, CV_8U);

        $this->assertFalse($mat->empty());
        // GD 实现中 ones 创建的是白色图像 (255)
        $pixel = $mat->at(50, 50);
        $this->assertIsArray($pixel);
    }

    public function testCopy(): void
    {
        $mat1 = new Mat(50, 50, CV_8U, [100, 150, 200]);
        $mat2 = $mat1->copy();

        $this->assertEquals($mat1->rows, $mat2->rows);
        $this->assertEquals($mat1->cols, $mat2->cols);

        $pixel1 = $mat1->at(25, 25);
        $pixel2 = $mat2->at(25, 25);
        $this->assertEquals($pixel1, $pixel2);
    }

    public function testRoi(): void
    {
        $mat = new Mat(100, 100, CV_8U, [128, 128, 128]);
        $roi = $mat->roi(10, 20, 30, 40);

        $this->assertEquals(30, $roi->rows);
        $this->assertEquals(40, $roi->cols);
    }

    public function testSetPixel(): void
    {
        $mat = new Mat(50, 50, CV_8U, [0, 0, 0]);
        $mat->set(25, 25, [255, 128, 64]);

        $pixel = $mat->at(25, 25);
        $this->assertEquals(255, $pixel[0]);
        $this->assertEquals(128, $pixel[1]);
        $this->assertEquals(64, $pixel[2]);
    }

    public function testShape(): void
    {
        $mat = new Mat(100, 200, CV_8U);
        $shape = $mat->shape;

        $this->assertEquals([100, 200, 3], $shape);
    }

    public function testEmpty(): void
    {
        $mat = new Mat(0, 0, CV_8U);
        $this->assertTrue($mat->empty());

        $mat2 = new Mat(10, 10, CV_8U);
        $this->assertFalse($mat2->empty());
    }

    public function testFromArray(): void
    {
        $data = [
            [[255, 0, 0], [0, 255, 0]],
            [[0, 0, 255], [255, 255, 255]]
        ];

        $mat = Mat::fromArray($data);

        $this->assertEquals(2, $mat->rows);
        $this->assertEquals(2, $mat->cols);
    }
}
