<?php

namespace CV\Tests\Unit;

use PHPUnit\Framework\TestCase;
use CV\Mat;
use function CV\add;
use function CV\subtract;
use function CV\multiply;
use function CV\divide;
use function CV\bitwise_and;
use function CV\bitwise_or;
use function CV\bitwise_xor;
use function CV\bitwise_not;
use function CV\addWeighted;
use function CV\absdiff;
use function CV\split;
use function CV\merge;
use function CV\mean;
use function CV\normalize;
use const CV\CV_8U;

class CoreOperationsTest extends TestCase
{
    private Mat $img1;
    private Mat $img2;

    protected function setUp(): void
    {
        $this->img1 = new Mat(50, 50, CV_8U, [100, 100, 100]);
        $this->img2 = new Mat(50, 50, CV_8U, [50, 50, 50]);
    }

    public function testAdd(): void
    {
        $result = add($this->img1, $this->img2);

        $pixel = $result->at(25, 25);
        $this->assertEquals(150, $pixel[0]);
    }

    public function testSubtract(): void
    {
        $result = subtract($this->img1, $this->img2);

        $pixel = $result->at(25, 25);
        $this->assertEquals(50, $pixel[0]);
    }

    public function testMultiply(): void
    {
        $result = multiply($this->img1, $this->img2);

        $this->assertFalse($result->empty());
    }

    public function testDivide(): void
    {
        $result = divide($this->img1, $this->img2);

        $this->assertFalse($result->empty());
    }

    public function testBitwiseAnd(): void
    {
        $result = bitwise_and($this->img1, $this->img2);

        $this->assertFalse($result->empty());
    }

    public function testBitwiseOr(): void
    {
        $result = bitwise_or($this->img1, $this->img2);

        $this->assertFalse($result->empty());
    }

    public function testBitwiseXor(): void
    {
        $result = bitwise_xor($this->img1, $this->img2);

        $this->assertFalse($result->empty());
    }

    public function testBitwiseNot(): void
    {
        $black = new Mat(10, 10, CV_8U, [0, 0, 0]);
        $result = bitwise_not($black);

        $pixel = $result->at(5, 5);
        $this->assertEquals(255, $pixel[0]);
    }

    public function testAddWeighted(): void
    {
        $result = addWeighted($this->img1, 0.7, $this->img2, 0.3, 0);

        $this->assertFalse($result->empty());
    }

    public function testAbsdiff(): void
    {
        $result = absdiff($this->img1, $this->img2);

        $pixel = $result->at(25, 25);
        $this->assertEquals(50, $pixel[0]);
    }

    public function testSplit(): void
    {
        $channels = split($this->img1);

        $this->assertCount(3, $channels);
        $this->assertInstanceOf(Mat::class, $channels[0]);
    }

    public function testMerge(): void
    {
        $channels = split($this->img1);
        $merged = merge($channels);

        $this->assertEquals(3, $merged->channels);
        $this->assertEquals($this->img1->rows, $merged->rows);
    }

    public function testMean(): void
    {
        $meanVal = mean($this->img1);

        $this->assertIsArray($meanVal);
        $this->assertEquals(100, $meanVal[0], '', 1);
    }

    public function testNormalize(): void
    {
        $normalized = normalize($this->img1, 0, 255);

        $this->assertFalse($normalized->empty());
    }
}
