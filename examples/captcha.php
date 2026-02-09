<?php

/**
 * 验证码生成器 - 使用 OpenCV-PHP
 */

require_once __DIR__ . '/../src/functions.php';

use CV\Mat;
use function CV\imwrite;
use function CV\line;
use function CV\circle;
use function CV\rectangle;
use function CV\putText;
use function CV\GaussianBlur;
use const CV\FONT_HERSHEY_SIMPLEX;

/**
 * 生成验证码
 */
function generateCaptcha(int $width = 200, int $height = 80, int $length = 4): array
{
    // 随机背景色 (浅色)
    $bgR = rand(230, 255);
    $bgG = rand(230, 255);
    $bgB = rand(230, 255);

    // 创建画布
    $img = new Mat($height, $width, \CV\CV_8U, [$bgB, $bgG, $bgR]);

    // 生成随机验证码文字
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[rand(0, strlen($chars) - 1)];
    }

    // 绘制干扰线
    for ($i = 0; $i < 8; $i++) {
        $color = [rand(100, 200), rand(100, 200), rand(100, 200)];
        line($img,
            [rand(0, $width), rand(0, $height)],
            [rand(0, $width), rand(0, $height)],
            $color,
            rand(1, 2)
        );
    }

    // 绘制干扰圆
    for ($i = 0; $i < 5; $i++) {
        $color = [rand(150, 220), rand(150, 220), rand(150, 220)];
        circle($img,
            [rand(0, $width), rand(0, $height)],
            rand(10, 30),
            $color,
            rand(1, 2)
        );
    }

    // 绘制干扰点
    for ($i = 0; $i < 100; $i++) {
        $color = [rand(0, 255), rand(0, 255), rand(0, 255)];
        $x = rand(0, $width - 1);
        $y = rand(0, $height - 1);
        $img->set($y, $x, $color);
    }

    // 绘制验证码文字
    $charWidth = ($width - 40) / $length;
    for ($i = 0; $i < $length; $i++) {
        // 随机深色
        $color = [rand(0, 100), rand(0, 100), rand(0, 100)];

        // 位置有轻微随机偏移
        $x = 20 + $i * $charWidth + rand(-5, 5);
        $y = $height / 2 + rand(-10, 10) + 10;

        // 随机字体大小
        $scale = 1.2 + rand(-2, 2) / 10;

        putText($img, $code[$i], [(int)$x, (int)$y], FONT_HERSHEY_SIMPLEX, $scale, $color, 2);
    }

    // 轻微模糊增加难度
    $img = GaussianBlur($img, [3, 3], 0);

    return ['image' => $img, 'code' => $code];
}

/**
 * 生成数学验证码
 */
function generateMathCaptcha(int $width = 200, int $height = 80): array
{
    // 随机背景色
    $bgR = rand(240, 255);
    $bgG = rand(240, 255);
    $bgB = rand(240, 255);

    $img = new Mat($height, $width, \CV\CV_8U, [$bgB, $bgG, $bgR]);

    // 生成数学表达式
    $num1 = rand(1, 20);
    $num2 = rand(1, 20);
    $operators = ['+', '-', '×'];
    $op = $operators[rand(0, 2)];

    switch ($op) {
        case '+':
            $answer = $num1 + $num2;
            break;
        case '-':
            // 确保结果为正
            if ($num1 < $num2) {
                $temp = $num1;
                $num1 = $num2;
                $num2 = $temp;
            }
            $answer = $num1 - $num2;
            break;
        case '×':
            $num1 = rand(1, 9);
            $num2 = rand(1, 9);
            $answer = $num1 * $num2;
            break;
    }

    $expression = "$num1 $op $num2 = ?";

    // 绘制干扰
    for ($i = 0; $i < 5; $i++) {
        $color = [rand(180, 230), rand(180, 230), rand(180, 230)];
        line($img,
            [rand(0, $width), rand(0, $height)],
            [rand(0, $width), rand(0, $height)],
            $color,
            1
        );
    }

    // 绘制表达式
    $color = [rand(0, 80), rand(0, 80), rand(0, 80)];
    putText($img, $expression, [20, 50], FONT_HERSHEY_SIMPLEX, 1.0, $color, 2);

    return ['image' => $img, 'answer' => $answer, 'expression' => $expression];
}

// ============================================================================
// 生成验证码示例
// ============================================================================

echo "=== 验证码生成器 ===\n\n";

// 生成多个普通验证码
echo "生成普通验证码:\n";
for ($i = 1; $i <= 5; $i++) {
    $captcha = generateCaptcha(200, 80, 4);
    $filename = __DIR__ . "/captcha_$i.png";
    imwrite($filename, $captcha['image']);
    echo "  captcha_$i.png - 验证码: {$captcha['code']}\n";
}

// 生成数学验证码
echo "\n生成数学验证码:\n";
for ($i = 1; $i <= 3; $i++) {
    $captcha = generateMathCaptcha(200, 80);
    $filename = __DIR__ . "/captcha_math_$i.png";
    imwrite($filename, $captcha['image']);
    echo "  captcha_math_$i.png - {$captcha['expression']} 答案: {$captcha['answer']}\n";
}

// 生成不同尺寸的验证码
echo "\n生成不同尺寸验证码:\n";
$sizes = [
    [150, 60, 4],
    [250, 100, 6],
    [300, 80, 5],
];

foreach ($sizes as $idx => $size) {
    $captcha = generateCaptcha($size[0], $size[1], $size[2]);
    $filename = __DIR__ . "/captcha_size_" . ($idx + 1) . ".png";
    imwrite($filename, $captcha['image']);
    echo "  captcha_size_" . ($idx + 1) . ".png - {$size[0]}x{$size[1]}, {$size[2]}位, 验证码: {$captcha['code']}\n";
}

echo "\n验证码已生成到 examples/ 目录!\n";

// 打开第一个验证码预览
$previewFile = __DIR__ . "/captcha_1.png";
if (PHP_OS_FAMILY === 'Darwin') {
    exec("open " . escapeshellarg($previewFile));
} elseif (PHP_OS_FAMILY === 'Linux') {
    exec("xdg-open " . escapeshellarg($previewFile) . " &");
} elseif (PHP_OS_FAMILY === 'Windows') {
    exec("start " . escapeshellarg($previewFile));
}
