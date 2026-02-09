<?php

/**
 * OpenCV-PHP 综合功能测试
 */

require_once __DIR__ . '/../src/functions.php';

use CV\Mat;
use function CV\imread;
use function CV\imwrite;
use function CV\cvtColor;
use function CV\resize;
use function CV\rotate;
use function CV\flip;
use function CV\GaussianBlur;
use function CV\medianBlur;
use function CV\blur;
use function CV\Canny;
use function CV\Sobel;
use function CV\Laplacian;
use function CV\threshold;
use function CV\adaptiveThreshold;
use function CV\erode;
use function CV\dilate;
use function CV\morphologyEx;
use function CV\getStructuringElement;
use function CV\rectangle;
use function CV\circle;
use function CV\line;
use function CV\putText;
use function CV\ellipse;
use function CV\polylines;
use function CV\fillPoly;
use function CV\equalizeHist;
use function CV\findContours;
use function CV\drawContours;
use function CV\contourArea;
use function CV\boundingRect;
use function CV\bitwise_not;
use function CV\bitwise_and;
use function CV\add;
use function CV\subtract;
use function CV\addWeighted;
use function CV\split;
use function CV\merge;
use function CV\inRange;
use function CV\warpAffine;
use function CV\getRotationMatrix2D;
use const CV\COLOR_BGR2GRAY;
use const CV\COLOR_BGR2HSV;
use const CV\THRESH_BINARY;
use const CV\THRESH_OTSU;
use const CV\ADAPTIVE_THRESH_GAUSSIAN_C;
use const CV\MORPH_RECT;
use const CV\MORPH_OPEN;
use const CV\MORPH_CLOSE;
use const CV\MORPH_GRADIENT;
use const CV\ROTATE_90_CLOCKWISE;
use const CV\CV_8U;
use const CV\FONT_HERSHEY_SIMPLEX;

$passed = 0;
$failed = 0;
$results = [];

function test($name, $callback) {
    global $passed, $failed, $results;
    echo "测试: $name ... ";
    try {
        $result = $callback();
        if ($result) {
            echo "✓ 通过\n";
            $passed++;
            $results[$name] = '✓';
        } else {
            echo "✗ 失败\n";
            $failed++;
            $results[$name] = '✗';
        }
    } catch (Exception $e) {
        echo "✗ 错误: " . $e->getMessage() . "\n";
        $failed++;
        $results[$name] = '✗ ' . $e->getMessage();
    }
}

echo "========================================\n";
echo "   OpenCV-PHP 功能测试\n";
echo "========================================\n\n";

// 创建测试图像
$testImg = new Mat(200, 300, CV_8U, [128, 128, 128]);
rectangle($testImg, [50, 50], [150, 150], [255, 255, 255], -1);
circle($testImg, [220, 100], 40, [0, 0, 0], -1);

// ============================================
echo "--- 1. 基础操作 ---\n";
// ============================================

test("Mat 创建", function() {
    $mat = new Mat(100, 100, CV_8U);
    return $mat->rows === 100 && $mat->cols === 100;
});

test("Mat::zeros", function() {
    $mat = Mat::zeros(50, 50, CV_8U);
    $pixel = $mat->at(0, 0);
    // zeros 返回全黑，BGR=[0,0,0]
    return !$mat->empty() && (is_array($pixel) ? $pixel[0] === 0 : $pixel === 0);
});

test("Mat::ones", function() {
    $mat = Mat::ones(50, 50, CV_8U);
    return !$mat->empty();
});

test("Mat 像素访问", function() {
    $mat = new Mat(10, 10, CV_8U, [100, 150, 200]);
    $pixel = $mat->at(5, 5);
    // 输入 [B=100, G=150, R=200]，存储为 RGB，读取返回 BGR
    // GD 存储: R=200, G=150, B=100
    // at() 返回: [B, G, R] = [100, 150, 200]
    return is_array($pixel) && $pixel[0] === 100;  // B=100
});

test("Mat 复制", function() {
    $mat1 = new Mat(10, 10, CV_8U, [255, 0, 0]);
    $mat2 = $mat1->copy();
    return $mat2->rows === 10 && !$mat2->empty();
});

test("Mat ROI", function() {
    $mat = new Mat(100, 100, CV_8U, [128, 128, 128]);
    $roi = $mat->roi(10, 10, 50, 50);
    return $roi->rows === 50 && $roi->cols === 50;
});

// ============================================
echo "\n--- 2. 颜色转换 ---\n";
// ============================================

test("BGR 转灰度", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    return $gray->channels === 1;
});

test("BGR 转 HSV", function() use ($testImg) {
    $hsv = cvtColor($testImg, COLOR_BGR2HSV);
    return $hsv->channels === 3;
});

// ============================================
echo "\n--- 3. 几何变换 ---\n";
// ============================================

test("resize 指定尺寸", function() use ($testImg) {
    $resized = resize($testImg, [150, 100]);
    return $resized->cols === 150 && $resized->rows === 100;
});

test("resize 按比例", function() use ($testImg) {
    $resized = resize($testImg, [], 0.5, 0.5);
    return $resized->cols === 150 && $resized->rows === 100;
});

test("rotate 90度", function() use ($testImg) {
    $rotated = rotate($testImg, ROTATE_90_CLOCKWISE);
    return $rotated->cols === $testImg->rows;
});

test("flip 水平", function() use ($testImg) {
    $flipped = flip($testImg, 1);
    return $flipped->cols === $testImg->cols;
});

test("flip 垂直", function() use ($testImg) {
    $flipped = flip($testImg, 0);
    return $flipped->rows === $testImg->rows;
});

test("warpAffine 旋转", function() use ($testImg) {
    $center = [$testImg->cols / 2, $testImg->rows / 2];
    $M = getRotationMatrix2D($center, 30, 1.0);
    $rotated = warpAffine($testImg, $M, [$testImg->cols, $testImg->rows]);
    return !$rotated->empty();
});

// ============================================
echo "\n--- 4. 滤波器 ---\n";
// ============================================

test("blur 均值模糊", function() use ($testImg) {
    $blurred = blur($testImg, [5, 5]);
    return !$blurred->empty();
});

test("GaussianBlur", function() use ($testImg) {
    $blurred = GaussianBlur($testImg, [5, 5], 0);
    return !$blurred->empty();
});

test("medianBlur", function() use ($testImg) {
    $blurred = medianBlur($testImg, 5);
    return !$blurred->empty();
});

// ============================================
echo "\n--- 5. 边缘检测 ---\n";
// ============================================

test("Canny", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $edges = Canny($gray, 50, 150);
    return $edges->channels === 1;
});

test("Sobel X", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $sobelX = Sobel($gray, CV_8U, 1, 0);
    return !$sobelX->empty();
});

test("Sobel Y", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $sobelY = Sobel($gray, CV_8U, 0, 1);
    return !$sobelY->empty();
});

test("Laplacian", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $lap = Laplacian($gray, CV_8U);
    return !$lap->empty();
});

// ============================================
echo "\n--- 6. 阈值处理 ---\n";
// ============================================

test("threshold 二值化", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    list($t, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
    return !$binary->empty() && $t === 127.0;
});

test("threshold Otsu", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    list($t, $binary) = threshold($gray, 0, 255, THRESH_BINARY | THRESH_OTSU);
    return !$binary->empty() && $t > 0;
});

test("adaptiveThreshold", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $adaptive = adaptiveThreshold($gray, 255, ADAPTIVE_THRESH_GAUSSIAN_C, THRESH_BINARY, 11, 2);
    return !$adaptive->empty();
});

test("inRange", function() use ($testImg) {
    $mask = inRange($testImg, [100, 100, 100], [200, 200, 200]);
    return $mask->channels === 1;
});

// ============================================
echo "\n--- 7. 形态学操作 ---\n";
// ============================================

test("getStructuringElement", function() {
    $kernel = getStructuringElement(MORPH_RECT, [5, 5]);
    return count($kernel) === 5 && count($kernel[0]) === 5;
});

test("erode", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
    $kernel = getStructuringElement(MORPH_RECT, [3, 3]);
    $eroded = erode($binary, $kernel);
    return !$eroded->empty();
});

test("dilate", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
    $kernel = getStructuringElement(MORPH_RECT, [3, 3]);
    $dilated = dilate($binary, $kernel);
    return !$dilated->empty();
});

test("morphologyEx OPEN", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
    $kernel = getStructuringElement(MORPH_RECT, [3, 3]);
    $opened = morphologyEx($binary, MORPH_OPEN, $kernel);
    return !$opened->empty();
});

test("morphologyEx CLOSE", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
    $kernel = getStructuringElement(MORPH_RECT, [3, 3]);
    $closed = morphologyEx($binary, MORPH_CLOSE, $kernel);
    return !$closed->empty();
});

// ============================================
echo "\n--- 8. 绘图功能 ---\n";
// ============================================

test("line", function() {
    $img = new Mat(100, 100, CV_8U, [255, 255, 255]);
    line($img, [0, 0], [99, 99], [0, 0, 255], 2);
    $pixel = $img->at(50, 50);
    return $pixel[2] === 255; // 红色线
});

test("rectangle", function() {
    $img = new Mat(100, 100, CV_8U, [255, 255, 255]);
    rectangle($img, [10, 10], [50, 50], [0, 255, 0], -1);
    $pixel = $img->at(30, 30);
    return $pixel[1] === 255; // 绿色填充
});

test("circle", function() {
    $img = new Mat(100, 100, CV_8U, [255, 255, 255]);
    circle($img, [50, 50], 20, [255, 0, 0], -1);
    $pixel = $img->at(50, 50);
    return $pixel[0] === 255; // 蓝色圆心
});

test("ellipse", function() {
    $img = new Mat(100, 100, CV_8U, [255, 255, 255]);
    ellipse($img, [50, 50], [30, 20], 0, 0, 360, [0, 0, 0], 2);
    return true; // 只要不报错就通过
});

test("putText", function() {
    $img = new Mat(100, 200, CV_8U, [255, 255, 255]);
    putText($img, "Test", [10, 50], FONT_HERSHEY_SIMPLEX, 1.0, [0, 0, 0], 2);
    return true;
});

test("polylines", function() {
    $img = new Mat(100, 100, CV_8U, [255, 255, 255]);
    $pts = [[10, 10], [50, 10], [50, 50], [10, 50]];
    polylines($img, $pts, true, [0, 0, 255], 2);
    return true;
});

test("fillPoly", function() {
    $img = new Mat(100, 100, CV_8U, [255, 255, 255]);
    $pts = [[20, 20], [80, 20], [50, 80]];
    fillPoly($img, $pts, [0, 255, 0]);
    return true;
});

// ============================================
echo "\n--- 9. 轮廓检测 ---\n";
// ============================================

test("findContours", function() {
    $img = new Mat(100, 100, CV_8U, [0, 0, 0]);
    rectangle($img, [20, 20], [80, 80], [255, 255, 255], -1);
    $gray = cvtColor($img, COLOR_BGR2GRAY);
    list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
    $contours = findContours($binary);
    return count($contours) > 0;
});

test("drawContours", function() {
    $img = new Mat(100, 100, CV_8U, [0, 0, 0]);
    rectangle($img, [20, 20], [80, 80], [255, 255, 255], -1);
    $gray = cvtColor($img, COLOR_BGR2GRAY);
    list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
    $contours = findContours($binary);
    $output = new Mat(100, 100, CV_8U, [0, 0, 0]);
    drawContours($output, $contours, -1, [0, 255, 0], 2);
    return true;
});

test("contourArea", function() {
    $contour = [[0, 0], [100, 0], [100, 100], [0, 100]];
    $area = contourArea($contour);
    return abs($area - 10000) < 100; // 约等于 10000
});

test("boundingRect", function() {
    $contour = [[10, 10], [50, 10], [50, 50], [10, 50]];
    $rect = boundingRect($contour);
    return $rect[0] === 10 && $rect[1] === 10 && $rect[2] === 40 && $rect[3] === 40;
});

// ============================================
echo "\n--- 10. 图像运算 ---\n";
// ============================================

test("bitwise_not", function() {
    $img = new Mat(10, 10, CV_8U, [0, 0, 0]);
    $inverted = bitwise_not($img);
    $pixel = $inverted->at(0, 0);
    return $pixel[0] === 255;
});

test("bitwise_and", function() {
    $img1 = new Mat(10, 10, CV_8U, [255, 255, 255]);
    $img2 = new Mat(10, 10, CV_8U, [128, 128, 128]);
    $result = bitwise_and($img1, $img2);
    return !$result->empty();
});

test("add", function() {
    $img1 = new Mat(10, 10, CV_8U, [100, 100, 100]);
    $img2 = new Mat(10, 10, CV_8U, [50, 50, 50]);
    $result = add($img1, $img2);
    $pixel = $result->at(0, 0);
    return $pixel[0] === 150;
});

test("subtract", function() {
    $img1 = new Mat(10, 10, CV_8U, [100, 100, 100]);
    $img2 = new Mat(10, 10, CV_8U, [50, 50, 50]);
    $result = subtract($img1, $img2);
    $pixel = $result->at(0, 0);
    return $pixel[0] === 50;
});

test("addWeighted", function() {
    $img1 = new Mat(10, 10, CV_8U, [100, 100, 100]);
    $img2 = new Mat(10, 10, CV_8U, [200, 200, 200]);
    $result = addWeighted($img1, 0.5, $img2, 0.5, 0);
    return !$result->empty();
});

// ============================================
echo "\n--- 11. 通道操作 ---\n";
// ============================================

test("split", function() use ($testImg) {
    $channels = split($testImg);
    return count($channels) === 3;
});

test("merge", function() use ($testImg) {
    $channels = split($testImg);
    $merged = merge($channels);
    return $merged->channels === 3;
});

// ============================================
echo "\n--- 12. 直方图 ---\n";
// ============================================

test("equalizeHist", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $equalized = equalizeHist($gray);
    return !$equalized->empty();
});

// ============================================
echo "\n--- 13. 图像 I/O ---\n";
// ============================================

test("imwrite PNG", function() use ($testImg) {
    $file = __DIR__ . '/test_output.png';
    $result = imwrite($file, $testImg);
    if ($result && file_exists($file)) {
        unlink($file);
        return true;
    }
    return false;
});

test("imwrite JPEG", function() use ($testImg) {
    $file = __DIR__ . '/test_output.jpg';
    $result = imwrite($file, $testImg);
    if ($result && file_exists($file)) {
        unlink($file);
        return true;
    }
    return false;
});

test("imread", function() {
    // 创建临时文件
    $img = new Mat(50, 50, CV_8U, [100, 150, 200]);
    $file = __DIR__ . '/test_read.png';
    imwrite($file, $img);

    $loaded = imread($file);
    unlink($file);

    return !$loaded->empty() && $loaded->rows === 50;
});

// ============================================
echo "\n--- 14. 新增功能 ---\n";
// ============================================

test("pyrDown", function() use ($testImg) {
    $down = \CV\pyrDown($testImg);
    return $down->cols === (int)(($testImg->cols + 1) / 2);
});

test("pyrUp", function() use ($testImg) {
    $up = \CV\pyrUp($testImg);
    return $up->cols === $testImg->cols * 2;
});

test("copyMakeBorder", function() use ($testImg) {
    $bordered = \CV\copyMakeBorder($testImg, 10, 10, 10, 10, \CV\BORDER_CONSTANT, [255, 0, 0]);
    return $bordered->cols === $testImg->cols + 20 && $bordered->rows === $testImg->rows + 20;
});

test("applyColorMap", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $colored = \CV\applyColorMap($gray, \CV\COLORMAP_JET);
    return $colored->channels === 3;
});

test("cornerHarris", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $harris = \CV\cornerHarris($gray, 2, 3, 0.04);
    return !$harris->empty();
});

test("goodFeaturesToTrack", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $corners = \CV\goodFeaturesToTrack($gray, 10, 0.01, 10);
    return is_array($corners);
});

test("connectedComponents", function() {
    $img = new Mat(100, 100, CV_8U, [0, 0, 0]);
    rectangle($img, [20, 20], [40, 40], [255, 255, 255], -1);
    rectangle($img, [60, 60], [80, 80], [255, 255, 255], -1);
    $gray = cvtColor($img, COLOR_BGR2GRAY);
    list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
    list($numLabels, $labeled) = \CV\connectedComponents($binary);
    return $numLabels >= 2;
});

test("matchTemplate", function() {
    $img = new Mat(100, 100, CV_8U, [128, 128, 128]);
    rectangle($img, [30, 30], [50, 50], [255, 255, 255], -1);
    $templ = new Mat(20, 20, CV_8U, [255, 255, 255]);
    $result = \CV\matchTemplate($img, $templ, \CV\TM_SQDIFF);
    return !$result->empty();
});

test("HoughLines", function() use ($testImg) {
    $gray = cvtColor($testImg, COLOR_BGR2GRAY);
    $edges = Canny($gray, 50, 150);
    $lines = \CV\HoughLines($edges, 1, M_PI / 180, 50);
    return is_array($lines);
});

test("HoughCircles", function() {
    $img = new Mat(200, 200, CV_8U, [0, 0, 0]);
    circle($img, [100, 100], 50, [255, 255, 255], 2);
    $gray = cvtColor($img, COLOR_BGR2GRAY);
    $circles = \CV\HoughCircles($gray, \CV\HOUGH_GRADIENT, 1, 50, 100, 30, 40, 60);
    return is_array($circles);
});

// ============================================
// 结果汇总
// ============================================
echo "\n========================================\n";
echo "   测试结果汇总\n";
echo "========================================\n";
echo "通过: $passed\n";
echo "失败: $failed\n";
echo "总计: " . ($passed + $failed) . "\n";
echo "通过率: " . number_format($passed / ($passed + $failed) * 100, 1) . "%\n";
echo "========================================\n";

if ($failed > 0) {
    echo "\n失败的测试:\n";
    foreach ($results as $name => $result) {
        if (strpos($result, '✗') === 0) {
            echo "  - $name: $result\n";
        }
    }
}
