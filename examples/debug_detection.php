<?php
/**
 * 调试人脸检测
 */

require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/CascadeClassifier.php';

use function CV\imread;
use function CV\cvtColor;
use const CV\COLOR_BGR2GRAY;

$img = imread(__DIR__ . '/real_face.jpg');
$gray = cvtColor($img, COLOR_BGR2GRAY);

echo "Image: {$gray->cols}x{$gray->rows}\n";

// 加载分类器
$xml = simplexml_load_file(__DIR__ . '/../data/haarcascade_frontalface_default.xml');
$cascade = $xml->cascade;

// 获取第一阶段信息
$firstStage = $cascade->stages->_[0];
echo "\nFirst stage threshold: " . (string)$firstStage->stageThreshold . "\n";
echo "Weak classifiers: " . count($firstStage->weakClassifiers->_) . "\n";

// 打印前几个弱分类器
echo "\nFirst 3 weak classifiers:\n";
$features = [];
foreach ($cascade->features->_ as $f) {
    $rects = [];
    foreach ($f->rects->_ as $r) {
        $rects[] = trim((string)$r);
    }
    $features[] = $rects;
}

for ($i = 0; $i < 3; $i++) {
    $weak = $firstStage->weakClassifiers->_[$i];
    $nodes = preg_split('/\s+/', trim((string)$weak->internalNodes));
    $leaves = preg_split('/\s+/', trim((string)$weak->leafValues));

    $featureIdx = (int)$nodes[2];
    echo "  Weak $i: featureIdx=$featureIdx, threshold={$nodes[3]}, left={$leaves[0]}, right={$leaves[1]}\n";
    echo "    Feature rects: " . implode(" | ", $features[$featureIdx]) . "\n";
}

// 手动计算积分图和检测
echo "\n\n=== Manual detection test ===\n";

$gdImg = $gray->getGdImage();
$width = $gray->cols;
$height = $gray->rows;

// 计算积分图
$integral = [];
for ($y = 0; $y <= $height; $y++) {
    $integral[$y] = array_fill(0, $width + 1, 0);
}

for ($y = 0; $y < $height; $y++) {
    $rowSum = 0;
    for ($x = 0; $x < $width; $x++) {
        $rgb = imagecolorat($gdImg, $x, $y);
        $g = ($rgb >> 16) & 0xFF;
        $rowSum += $g;
        $integral[$y + 1][$x + 1] = $integral[$y][$x + 1] + $rowSum;
    }
}

// 平方积分图
$sqIntegral = [];
for ($y = 0; $y <= $height; $y++) {
    $sqIntegral[$y] = array_fill(0, $width + 1, 0.0);
}

for ($y = 0; $y < $height; $y++) {
    $rowSum = 0;
    for ($x = 0; $x < $width; $x++) {
        $rgb = imagecolorat($gdImg, $x, $y);
        $g = ($rgb >> 16) & 0xFF;
        $rowSum += $g * $g;
        $sqIntegral[$y + 1][$x + 1] = $sqIntegral[$y][$x + 1] + $rowSum;
    }
}

function getRectSum(&$img, $x, $y, $w, $h) {
    return $img[$y + $h][$x + $w] - $img[$y][$x + $w] - $img[$y + $h][$x] + $img[$y][$x];
}

// 测试一个窗口位置 (人脸应该在图像上半部中央)
$testX = 100;  // 大约在中央偏左
$testY = 80;   // 上部
$windowSize = 24;
$scale = 8.0; // 人脸大概200像素
$windowW = (int)($windowSize * $scale);
$windowH = (int)($windowSize * $scale);

echo "Testing window at ($testX, $testY), size {$windowW}x{$windowH}\n";

$area = $windowW * $windowH;
$sum = getRectSum($integral, $testX, $testY, $windowW, $windowH);
$sqSum = getRectSum($sqIntegral, $testX, $testY, $windowW, $windowH);

$mean = $sum / $area;
$variance = ($sqSum / $area) - ($mean * $mean);
if ($variance < 0) $variance = 0;
$stdDev = sqrt($variance);

echo "Mean: $mean, StdDev: $stdDev\n";

// 计算第一个特征
$featureIdx = 0;
$featureRects = $features[$featureIdx];
$featureValue = 0;

foreach ($featureRects as $rectStr) {
    $parts = preg_split('/\s+/', $rectStr);
    $rx = $testX + (int)($parts[0] * $scale);
    $ry = $testY + (int)($parts[1] * $scale);
    $rw = max(1, (int)($parts[2] * $scale));
    $rh = max(1, (int)($parts[3] * $scale));
    $weight = (float)$parts[4];

    $rectSum = getRectSum($integral, $rx, $ry, $rw, $rh);
    $featureValue += $rectSum * $weight;
    echo "  Rect ($rx,$ry,{$rw}x{$rh})*$weight = $rectSum * $weight\n";
}

echo "Raw feature value: $featureValue\n";

// 归一化
$normFactor = $area * $stdDev;
$normalizedValue = $featureValue / $normFactor;

echo "Normalized value: $normalizedValue\n";

// 第一个弱分类器的阈值
$weak0 = $firstStage->weakClassifiers->_[0];
$nodes = preg_split('/\s+/', trim((string)$weak0->internalNodes));
$threshold = (float)$nodes[3];

echo "Threshold: $threshold\n";
echo "Decision: " . ($normalizedValue < $threshold ? "LEFT" : "RIGHT") . "\n";
