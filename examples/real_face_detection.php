<?php

/**
 * 真实人脸检测示例
 */

require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/CascadeClassifier.php';

use CV\CascadeClassifier;
use function CV\imread;
use function CV\imwrite;
use function CV\cvtColor;
use function CV\rectangle;
use function CV\putText;
use function CV\resize;
use const CV\COLOR_BGR2GRAY;
use const CV\FONT_HERSHEY_SIMPLEX;

echo "=== 真实人脸检测 ===\n\n";

// 加载级联分类器
$faceCascade = new CascadeClassifier(__DIR__ . '/../data/haarcascade_frontalface_default.xml');
$eyeCascade = new CascadeClassifier(__DIR__ . '/../data/haarcascade_eye.xml');

if ($faceCascade->empty()) {
    die("无法加载人脸分类器!\n");
}

$info = $faceCascade->getInfo();
echo "人脸分类器: {$info['stages']} 阶段, {$info['features']} 特征\n";

if (!$eyeCascade->empty()) {
    $eyeInfo = $eyeCascade->getInfo();
    echo "眼睛分类器: {$eyeInfo['stages']} 阶段, {$eyeInfo['features']} 特征\n";
}

// 读取图像
$img = imread(__DIR__ . '/real_face.jpg');
if ($img->empty()) {
    die("无法读取图像!\n");
}

echo "\n原始图像: {$img->cols}x{$img->rows}\n";

// 缩小图像加快检测速度
$scale = 1.0;
if ($img->cols > 400) {
    $scale = 400 / $img->cols;
    $img = resize($img, [(int)($img->cols * $scale), (int)($img->rows * $scale)]);
    echo "缩放后: {$img->cols}x{$img->rows}\n";
}

// 转灰度
$gray = cvtColor($img, COLOR_BGR2GRAY);

// 检测人脸
echo "\n检测人脸中...\n";
$start = microtime(true);

$faces = $faceCascade->detectMultiScale(
    $gray,
    1.05,   // scaleFactor
    2,      // minNeighbors (增加到2减少误检)
    0,
    [50, 50],  // 增大最小尺寸
    [0, 0]
);

$elapsed = microtime(true) - $start;
echo sprintf("耗时: %.2f 秒\n", $elapsed);
echo "检测到 " . count($faces) . " 张人脸\n";

// 绘制结果
$output = $img->copy();

foreach ($faces as $i => $face) {
    list($x, $y, $w, $h) = $face;
    echo "\n人脸 " . ($i + 1) . ": ($x, $y) {$w}x{$h}\n";

    // 绘制人脸框 (绿色)
    rectangle($output, [$x, $y], [$x + $w, $y + $h], [0, 255, 0], 2);
    putText($output, "Face", [$x, $y - 5], FONT_HERSHEY_SIMPLEX, 0.5, [0, 255, 0], 1);

    // 在人脸区域内检测眼睛
    if (!$eyeCascade->empty()) {
        $faceROI = $gray->roi($y, $x, $h, $w);
        $eyes = $eyeCascade->detectMultiScale($faceROI, 1.1, 3, 0, [10, 10], [50, 50]);

        echo "  检测到 " . count($eyes) . " 只眼睛\n";

        foreach ($eyes as $eye) {
            list($ex, $ey, $ew, $eh) = $eye;
            // 转换为原图坐标
            $ex += $x;
            $ey += $y;

            // 绘制眼睛框 (蓝色)
            rectangle($output, [$ex, $ey], [$ex + $ew, $ey + $eh], [255, 0, 0], 1);
        }
    }
}

// 保存结果
$outputFile = __DIR__ . '/real_face_detected.jpg';
imwrite($outputFile, $output);
echo "\n结果已保存: real_face_detected.jpg\n";

// 打开预览
if (PHP_OS_FAMILY === 'Darwin') {
    exec("open " . escapeshellarg($outputFile));
}

echo "\n=== 完成 ===\n";
