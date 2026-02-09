<?php

/**
 * 人脸检测示例 - 使用 Haar 级联分类器
 */

require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/CascadeClassifier.php';

use CV\Mat;
use CV\CascadeClassifier;
use function CV\imread;
use function CV\imwrite;
use function CV\cvtColor;
use function CV\rectangle;
use function CV\circle;
use function CV\putText;
use function CV\resize;
use const CV\COLOR_BGR2GRAY;
use const CV\FONT_HERSHEY_SIMPLEX;

echo "=== 人脸检测示例 ===\n\n";

// 创建测试图像 (模拟人脸的简单图形)
echo "创建测试图像...\n";
$testImage = __DIR__ . '/face_test.jpg';

// 创建一个带有椭圆"人脸"的测试图
$img = new Mat(400, 600, \CV\CV_8U, [230, 230, 230]);

// 画一个简单的脸部轮廓
\CV\ellipse($img, [200, 180], [70, 90], 0, 0, 360, [180, 150, 130], -1); // 脸
\CV\ellipse($img, [170, 150], [15, 10], 0, 0, 360, [255, 255, 255], -1); // 左眼白
\CV\ellipse($img, [230, 150], [15, 10], 0, 0, 360, [255, 255, 255], -1); // 右眼白
circle($img, [170, 150], 5, [50, 50, 50], -1); // 左眼球
circle($img, [230, 150], 5, [50, 50, 50], -1); // 右眼球
\CV\ellipse($img, [200, 210], [25, 10], 0, 0, 180, [150, 100, 100], 2); // 嘴

// 第二张脸
\CV\ellipse($img, [450, 200], [60, 80], 0, 0, 360, [190, 160, 140], -1);
\CV\ellipse($img, [425, 175], [12, 8], 0, 0, 360, [255, 255, 255], -1);
\CV\ellipse($img, [475, 175], [12, 8], 0, 0, 360, [255, 255, 255], -1);
circle($img, [425, 175], 4, [40, 40, 40], -1);
circle($img, [475, 175], 4, [40, 40, 40], -1);
\CV\ellipse($img, [450, 225], [20, 8], 0, 0, 180, [140, 90, 90], 2);

imwrite($testImage, $img);
echo "测试图像已创建: face_test.jpg\n\n";

// 加载级联分类器
echo "加载 Haar 级联分类器...\n";
$faceCascade = new CascadeClassifier(__DIR__ . '/../data/haarcascade_frontalface_default.xml');

if ($faceCascade->empty()) {
    echo "错误: 无法加载人脸级联分类器!\n";
    exit(1);
}

$info = $faceCascade->getInfo();
echo "级联分类器信息:\n";
echo "  - 窗口大小: {$info['windowSize'][0]}x{$info['windowSize'][1]}\n";
echo "  - 阶段数: {$info['stages']}\n";
echo "  - 特征数: {$info['features']}\n\n";

// 读取图像
$img = imread($testImage);
if ($img->empty()) {
    echo "错误: 无法读取图像!\n";
    exit(1);
}

echo "图像大小: {$img->cols}x{$img->rows}\n";

// 转换为灰度
echo "转换为灰度...\n";
$gray = cvtColor($img, COLOR_BGR2GRAY);

// 检测人脸
echo "检测人脸中...\n";
$startTime = microtime(true);

$faces = $faceCascade->detectMultiScale(
    $gray,
    1.1,    // scaleFactor
    5,      // minNeighbors
    0,      // flags
    [30, 30],  // minSize
    [300, 300] // maxSize
);

$elapsed = microtime(true) - $startTime;
echo sprintf("检测耗时: %.2f 秒\n", $elapsed);
echo "检测到 " . count($faces) . " 张人脸\n\n";

// 在图像上绘制检测结果
$output = $img->copy();

foreach ($faces as $i => $face) {
    list($x, $y, $w, $h) = $face;
    echo "人脸 " . ($i + 1) . ": x=$x, y=$y, w=$w, h=$h\n";

    // 绘制矩形框
    rectangle($output, [$x, $y], [$x + $w, $y + $h], [0, 255, 0], 2);

    // 添加标签
    putText($output, "Face " . ($i + 1), [$x, $y - 10], FONT_HERSHEY_SIMPLEX, 0.6, [0, 255, 0], 2);
}

// 保存结果
$outputFile = __DIR__ . '/face_detected.jpg';
imwrite($outputFile, $output);
echo "\n结果已保存: face_detected.jpg\n";

// 打开预览
if (PHP_OS_FAMILY === 'Darwin') {
    exec("open " . escapeshellarg($outputFile));
} elseif (PHP_OS_FAMILY === 'Linux') {
    exec("xdg-open " . escapeshellarg($outputFile) . " &");
}

echo "\n=== 完成 ===\n";
