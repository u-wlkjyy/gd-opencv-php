# GD-OpenCV-PHP

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D7.4-8892BF.svg)](https://php.net/)

基于 PHP GD 扩展实现的 OpenCV 风格图像处理库，API 设计参考 OpenCV-Python (cv2)。

**无需安装 OpenCV！** 纯 PHP 实现，只依赖 GD 扩展。

## 特性

- 🖼️ **图像读写**: 支持 JPEG, PNG, GIF, BMP, WebP 格式
- 🎨 **颜色空间转换**: BGR/RGB/灰度/HSV 转换
- 🔧 **几何变换**: 缩放、旋转、翻转、仿射变换、透视变换
- 🌫️ **图像滤波**: 高斯模糊、中值滤波、双边滤波
- 📐 **边缘检测**: Canny、Sobel、Laplacian
- ⚫ **形态学操作**: 腐蚀、膨胀、开运算、闭运算
- 📊 **阈值处理**: 二值化、自适应阈值、Otsu
- ✏️ **绘图功能**: 线条、矩形、圆形、多边形、文字
- 📈 **直方图**: 计算、均衡化、比较
- 🔲 **轮廓检测**: 查找、绘制、分析轮廓
- ➕ **图像运算**: 加减乘除、位运算、混合
- 👤 **人脸检测**: Haar 级联分类器 (支持 OpenCV XML 格式)
- 📍 **特征检测**: 霍夫变换、角点检测、模板匹配
- 🔗 **连通域分析**: 标记、统计
- 🏔️ **图像金字塔**: 上采样、下采样
- 🎨 **色彩映射**: 18种颜色映射 (JET, HOT, VIRIDIS等)

## 安装

### 通过 Composer

```bash
composer require u-wlkjyy/gd-opencv-php
```

### 手动安装

```bash
git clone https://github.com/u-wlkjyy/gd-opencv-php.git
cd gd-opencv-php
composer install
```

## 系统要求

- PHP >= 7.4
- GD 扩展

## 快速开始

### 基本用法

```php
<?php
require_once 'vendor/autoload.php';

use function CV\imread;
use function CV\imwrite;
use function CV\cvtColor;
use function CV\GaussianBlur;
use const CV\COLOR_BGR2GRAY;

// 读取图像
$img = imread('input.jpg');

// 转换为灰度
$gray = cvtColor($img, COLOR_BGR2GRAY);

// 高斯模糊
$blurred = GaussianBlur($gray, [5, 5], 0);

// 保存结果
imwrite('output.jpg', $blurred);
```

### 人脸检测

```php
<?php
require_once 'vendor/autoload.php';

use CV\CascadeClassifier;
use function CV\imread;
use function CV\cvtColor;
use function CV\rectangle;
use function CV\imwrite;
use const CV\COLOR_BGR2GRAY;

// 加载级联分类器
$faceCascade = new CascadeClassifier('data/haarcascade_frontalface_default.xml');

// 读取图像
$img = imread('photo.jpg');
$gray = cvtColor($img, COLOR_BGR2GRAY);

// 检测人脸
$faces = $faceCascade->detectMultiScale($gray, 1.1, 3, 0, [30, 30]);

// 绘制检测框
foreach ($faces as $face) {
    list($x, $y, $w, $h) = $face;
    rectangle($img, [$x, $y], [$x + $w, $y + $h], [0, 255, 0], 2);
}

imwrite('detected.jpg', $img);
```

### 与 OpenCV-Python 对比

**OpenCV-Python:**
```python
import cv2

img = cv2.imread('input.jpg')
gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
edges = cv2.Canny(gray, 50, 150)
cv2.imwrite('edges.jpg', edges)
```

**GD-OpenCV-PHP:**
```php
<?php
use function CV\{imread, cvtColor, Canny, imwrite};
use const CV\COLOR_BGR2GRAY;

$img = imread('input.jpg');
$gray = cvtColor($img, COLOR_BGR2GRAY);
$edges = Canny($gray, 50, 150);
imwrite('edges.jpg', $edges);
```

## API 文档

### 图像读写

```php
// 读取图像
$img = imread('image.jpg');
$img = imread('image.jpg', IMREAD_GRAYSCALE);

// 保存图像
imwrite('output.jpg', $img);
imwrite('output.jpg', $img, [95]); // JPEG quality
```

### Mat 类

```php
use CV\Mat;
use const CV\CV_8U;

// 创建空白图像
$img = new Mat(480, 640, CV_8U);                // 黑色图像
$img = new Mat(480, 640, CV_8U, [255, 255, 255]); // 白色图像

// 创建全零/全一矩阵
$zeros = Mat::zeros(100, 100, CV_8U);
$ones = Mat::ones(100, 100, CV_8U);

// 访问像素
$pixel = $img->at($y, $x);
$img->set($y, $x, [255, 0, 0]);

// 图像属性
$height = $img->rows;
$width = $img->cols;
$channels = $img->channels;

// 复制和 ROI
$copy = $img->copy();
$roi = $img->roi($y, $x, $height, $width);
```

### 颜色空间转换

```php
$gray = cvtColor($img, COLOR_BGR2GRAY);
$rgb = cvtColor($img, COLOR_BGR2RGB);
$hsv = cvtColor($img, COLOR_BGR2HSV);
```

### 几何变换

```php
// 缩放
$resized = resize($img, [640, 480]);
$resized = resize($img, [], 0.5, 0.5);

// 旋转
$rotated = rotate($img, ROTATE_90_CLOCKWISE);

// 翻转
$flipped = flip($img, 1);  // 水平翻转
$flipped = flip($img, 0);  // 垂直翻转

// 自定义旋转
$M = getRotationMatrix2D([$cx, $cy], 45, 1.0);
$rotated = warpAffine($img, $M, [$width, $height]);
```

### 图像滤波

```php
$blurred = blur($img, [5, 5]);
$blurred = GaussianBlur($img, [5, 5], 0);
$blurred = medianBlur($img, 5);
$blurred = bilateralFilter($img, 9, 75, 75);
```

### 边缘检测

```php
$edges = Canny($gray, 50, 150);
$sobelX = Sobel($gray, CV_8U, 1, 0);
$sobelY = Sobel($gray, CV_8U, 0, 1);
$laplacian = Laplacian($gray, CV_8U);
```

### 形态学操作

```php
$kernel = getStructuringElement(MORPH_RECT, [5, 5]);
$eroded = erode($img, $kernel);
$dilated = dilate($img, $kernel);
$opened = morphologyEx($img, MORPH_OPEN, $kernel);
$closed = morphologyEx($img, MORPH_CLOSE, $kernel);
```

### 阈值处理

```php
// 固定阈值
list($thresh, $binary) = threshold($gray, 127, 255, THRESH_BINARY);

// Otsu 自动阈值
list($thresh, $binary) = threshold($gray, 0, 255, THRESH_BINARY | THRESH_OTSU);

// 自适应阈值
$binary = adaptiveThreshold($gray, 255, ADAPTIVE_THRESH_GAUSSIAN_C, THRESH_BINARY, 11, 2);
```

### 绘图

```php
line($img, [0, 0], [100, 100], [255, 0, 0], 2);
rectangle($img, [10, 10], [100, 100], [0, 255, 0], 2);
circle($img, [50, 50], 30, [0, 0, 255], 2);
ellipse($img, [100, 100], [50, 30], 45, 0, 360, [255, 255, 0], 2);
putText($img, 'Hello', [10, 50], FONT_HERSHEY_SIMPLEX, 1.0, [0, 0, 0], 2);
```

### 轮廓检测

```php
$contours = findContours($binary);
drawContours($img, $contours, -1, [0, 255, 0], 2);
$area = contourArea($contour);
$rect = boundingRect($contour);
$hull = convexHull($contour);
```

### 直方图

```php
$hist = calcHist($img, [0], null, [256], [0, 256]);
$equalized = equalizeHist($gray);
```

### 图像运算

```php
$result = add($img1, $img2);
$result = subtract($img1, $img2);
$result = addWeighted($img1, 0.5, $img2, 0.5, 0);
$result = bitwise_and($img1, $img2);
$result = bitwise_not($img);
$channels = split($img);
$merged = merge($channels);
```

## 示例

查看 `examples/` 目录获取更多示例:

```bash
# 运行综合测试
php examples/test_all.php

# 验证码生成
php examples/captcha.php

# 人脸检测
php examples/real_face_detection.php
```

## 已实现功能

| 类别 | 功能 |
|------|------|
| 图像 I/O | imread, imwrite, imshow |
| 颜色转换 | cvtColor (BGR/RGB/Gray/HSV) |
| 几何变换 | resize, rotate, flip, warpAffine, warpPerspective |
| 滤波器 | blur, GaussianBlur, medianBlur, bilateralFilter |
| 边缘检测 | Canny, Sobel, Laplacian, Scharr |
| 形态学 | erode, dilate, morphologyEx |
| 阈值 | threshold, adaptiveThreshold, inRange |
| 绘图 | line, rectangle, circle, ellipse, putText, polylines, fillPoly |
| 轮廓 | findContours, drawContours, contourArea, boundingRect, convexHull |
| 运算 | add, subtract, bitwise_and/or/xor/not, addWeighted |
| 直方图 | calcHist, equalizeHist, compareHist |
| 人脸检测 | CascadeClassifier (Haar cascade) |
| 霍夫变换 | HoughLines, HoughLinesP, HoughCircles |
| 角点检测 | cornerHarris, goodFeaturesToTrack |
| 模板匹配 | matchTemplate |
| 连通域 | connectedComponents, connectedComponentsWithStats |
| 图像金字塔 | pyrUp, pyrDown, buildPyramid |
| 边界处理 | copyMakeBorder |
| 色彩映射 | applyColorMap (18种色彩映射) |

## 测试

项目使用 PHPUnit 进行单元测试：

```bash
# 安装开发依赖
composer install

# 运行所有测试
composer test
# 或
./vendor/bin/phpunit

# 运行特定测试文件
./vendor/bin/phpunit tests/Unit/MatTest.php

# 生成测试覆盖率报告
composer test-coverage
```

测试覆盖：
- **81 个测试用例**
- **143 个断言**
- 覆盖 Mat、图像处理、绘图、特征检测、核心运算等模块

## 局限性

由于基于 PHP GD 实现，存在以下限制:

1. **性能**: 比原生 OpenCV 慢，不适合实时视频处理
2. **视频**: 不支持视频处理 (PHP GD 不支持视频编解码)
3. **深度学习**: 不支持 DNN 模块
4. **特征检测**: 不支持 SIFT/SURF/ORB 等复杂特征检测
5. **GPU**: 不支持 GPU 加速

## 许可证

MIT License

## 作者

- wlkjyy (wlkjyy@vip.qq.com)

## 贡献

欢迎提交 Issue 和 Pull Request！

GitHub: https://github.com/u-wlkjyy/gd-opencv-php
