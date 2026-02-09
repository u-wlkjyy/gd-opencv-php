<?php

namespace CV\Tests\Unit;

use PHPUnit\Framework\TestCase;
use CV\Mat;
use function CV\cvtColor;
use function CV\threshold;
use function CV\rectangle;
use function CV\circle;
use function CV\findContours;
use function CV\drawContours;
use function CV\contourArea;
use function CV\arcLength;
use function CV\boundingRect;
use function CV\convexHull;
use function CV\cornerHarris;
use function CV\goodFeaturesToTrack;
use function CV\HoughLines;
use function CV\HoughCircles;
use function CV\matchTemplate;
use function CV\connectedComponents;
use function CV\Canny;
use const CV\CV_8U;
use const CV\COLOR_BGR2GRAY;
use const CV\THRESH_BINARY;
use const CV\TM_SQDIFF;
use const CV\HOUGH_GRADIENT;

class FeatureDetectionTest extends TestCase
{
    // ==================== Contours ====================

    public function testFindContours(): void
    {
        $img = new Mat(100, 100, CV_8U, [0, 0, 0]);
        rectangle($img, [20, 20], [80, 80], [255, 255, 255], -1);

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);

        $contours = findContours($binary);

        $this->assertIsArray($contours);
        $this->assertGreaterThan(0, count($contours));
    }

    public function testDrawContours(): void
    {
        $img = new Mat(100, 100, CV_8U, [0, 0, 0]);
        rectangle($img, [20, 20], [80, 80], [255, 255, 255], -1);

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);

        $contours = findContours($binary);

        $output = new Mat(100, 100, CV_8U, [0, 0, 0]);
        drawContours($output, $contours, -1, [0, 255, 0], 2);

        $this->assertFalse($output->empty());
    }

    public function testContourArea(): void
    {
        $contour = [[0, 0], [100, 0], [100, 100], [0, 100]];
        $area = contourArea($contour);

        $this->assertEquals(10000, $area, '', 100);
    }

    public function testArcLength(): void
    {
        $contour = [[0, 0], [100, 0], [100, 100], [0, 100]];
        $perimeter = arcLength($contour, true);

        $this->assertEquals(400, $perimeter, '', 10);
    }

    public function testBoundingRect(): void
    {
        $contour = [[10, 20], [50, 20], [50, 60], [10, 60]];
        $rect = boundingRect($contour);

        $this->assertEquals(10, $rect[0]); // x
        $this->assertEquals(20, $rect[1]); // y
        $this->assertEquals(40, $rect[2]); // width
        $this->assertEquals(40, $rect[3]); // height
    }

    public function testConvexHull(): void
    {
        $contour = [[0, 0], [50, 0], [50, 50], [25, 25], [0, 50]];
        $hull = convexHull($contour);

        $this->assertIsArray($hull);
        $this->assertGreaterThanOrEqual(4, count($hull));
    }

    // ==================== Corner Detection ====================

    public function testCornerHarris(): void
    {
        $img = new Mat(100, 100, CV_8U, [0, 0, 0]);
        rectangle($img, [20, 20], [80, 80], [255, 255, 255], -1);

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        $harris = cornerHarris($gray, 2, 3, 0.04);

        $this->assertFalse($harris->empty());
        $this->assertEquals($gray->rows, $harris->rows);
    }

    public function testGoodFeaturesToTrack(): void
    {
        $img = new Mat(100, 100, CV_8U, [128, 128, 128]);
        rectangle($img, [20, 20], [40, 40], [255, 255, 255], -1);
        rectangle($img, [60, 60], [80, 80], [0, 0, 0], -1);

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        $corners = goodFeaturesToTrack($gray, 10, 0.01, 10);

        $this->assertIsArray($corners);
    }

    // ==================== Hough Transform ====================

    public function testHoughLines(): void
    {
        $img = new Mat(100, 100, CV_8U, [0, 0, 0]);
        \CV\line($img, [0, 50], [99, 50], [255, 255, 255], 2);

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        $edges = Canny($gray, 50, 150);
        $lines = HoughLines($edges, 1, M_PI / 180, 30);

        $this->assertIsArray($lines);
    }

    public function testHoughCircles(): void
    {
        $img = new Mat(200, 200, CV_8U, [0, 0, 0]);
        circle($img, [100, 100], 50, [255, 255, 255], 2);

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        $circles = HoughCircles($gray, HOUGH_GRADIENT, 1, 50, 100, 30, 40, 60);

        $this->assertIsArray($circles);
    }

    // ==================== Template Matching ====================

    public function testMatchTemplate(): void
    {
        $img = new Mat(100, 100, CV_8U, [128, 128, 128]);
        rectangle($img, [30, 30], [50, 50], [255, 255, 255], -1);

        $templ = new Mat(20, 20, CV_8U, [255, 255, 255]);

        $result = matchTemplate($img, $templ, TM_SQDIFF);

        $this->assertFalse($result->empty());
        $this->assertEquals(81, $result->cols); // 100 - 20 + 1
        $this->assertEquals(81, $result->rows);
    }

    // ==================== Connected Components ====================

    public function testConnectedComponents(): void
    {
        $img = new Mat(100, 100, CV_8U, [0, 0, 0]);
        rectangle($img, [10, 10], [30, 30], [255, 255, 255], -1);
        rectangle($img, [60, 60], [80, 80], [255, 255, 255], -1);

        $gray = cvtColor($img, COLOR_BGR2GRAY);
        list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);

        list($numLabels, $labeled) = connectedComponents($binary);

        $this->assertGreaterThanOrEqual(2, $numLabels); // 至少有背景 + 2 个矩形
        $this->assertFalse($labeled->empty());
    }
}
