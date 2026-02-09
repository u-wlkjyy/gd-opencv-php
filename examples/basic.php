<?php

/**
 * OpenCV-PHP Basic Example
 *
 * This example demonstrates basic image operations similar to OpenCV-Python
 */

require_once __DIR__ . '/../src/functions.php';

use function CV\imread;
use function CV\imwrite;
use function CV\imshow;
use function CV\cvtColor;
use function CV\resize;
use function CV\GaussianBlur;
use function CV\Canny;
use function CV\threshold;
use function CV\rectangle;
use function CV\circle;
use function CV\putText;
use const CV\COLOR_BGR2GRAY;
use const CV\THRESH_BINARY;
use const CV\FONT_HERSHEY_SIMPLEX;

// Create a test image if none exists
$testImage = __DIR__ . '/test.jpg';

if (!file_exists($testImage)) {
    // Create a simple test image
    $img = new \CV\Mat(400, 600, \CV\CV_8U, [255, 255, 255]);

    // Draw some shapes
    rectangle($img, [50, 50], [250, 200], [255, 0, 0], 2);        // Blue rectangle
    circle($img, [400, 150], 80, [0, 255, 0], -1);                 // Filled green circle
    \CV\line($img, [50, 300], [550, 350], [0, 0, 255], 3);        // Red line
    putText($img, 'OpenCV-PHP', [150, 350], FONT_HERSHEY_SIMPLEX, 1.5, [0, 0, 0], 2);

    imwrite($testImage, $img);
    echo "Created test image: $testImage\n";
}

// ============================================================================
// Example 1: Read and display image info
// ============================================================================
echo "\n=== Example 1: Read Image ===\n";

$img = imread($testImage);

if (!$img->empty()) {
    echo "Image loaded successfully!\n";
    echo "Size: {$img->cols} x {$img->rows}\n";
    echo "Channels: {$img->channels}\n";
    echo "Shape: " . implode(' x ', $img->shape) . "\n";
} else {
    echo "Failed to load image\n";
    exit(1);
}

// ============================================================================
// Example 2: Convert to grayscale
// ============================================================================
echo "\n=== Example 2: Grayscale Conversion ===\n";

$gray = cvtColor($img, COLOR_BGR2GRAY);
echo "Converted to grayscale\n";
echo "Gray shape: " . implode(' x ', $gray->shape) . "\n";

imwrite(__DIR__ . '/output_gray.jpg', $gray);
echo "Saved: output_gray.jpg\n";

// ============================================================================
// Example 3: Resize image
// ============================================================================
echo "\n=== Example 3: Resize Image ===\n";

$resized = resize($img, [300, 200]);
echo "Resized to: {$resized->cols} x {$resized->rows}\n";

imwrite(__DIR__ . '/output_resized.jpg', $resized);
echo "Saved: output_resized.jpg\n";

// Scale by factor
$scaled = resize($img, [], 0.5, 0.5);
echo "Scaled to 50%: {$scaled->cols} x {$scaled->rows}\n";

// ============================================================================
// Example 4: Gaussian blur
// ============================================================================
echo "\n=== Example 4: Gaussian Blur ===\n";

$blurred = GaussianBlur($img, [15, 15], 0);
imwrite(__DIR__ . '/output_blurred.jpg', $blurred);
echo "Saved: output_blurred.jpg\n";

// ============================================================================
// Example 5: Edge detection (Canny)
// ============================================================================
echo "\n=== Example 5: Canny Edge Detection ===\n";

$edges = Canny($gray, 50, 150);
imwrite(__DIR__ . '/output_edges.jpg', $edges);
echo "Saved: output_edges.jpg\n";

// ============================================================================
// Example 6: Thresholding
// ============================================================================
echo "\n=== Example 6: Thresholding ===\n";

list($thresh_val, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
echo "Threshold value: $thresh_val\n";

imwrite(__DIR__ . '/output_binary.jpg', $binary);
echo "Saved: output_binary.jpg\n";

// ============================================================================
// Example 7: Drawing on image
// ============================================================================
echo "\n=== Example 7: Drawing ===\n";

$canvas = $img->copy();

// Draw shapes
rectangle($canvas, [10, 10], [100, 100], [0, 255, 0], 2);
circle($canvas, [200, 200], 50, [0, 0, 255], -1);
\CV\line($canvas, [0, 0], [$canvas->cols, $canvas->rows], [255, 0, 0], 2);
putText($canvas, 'Hello OpenCV-PHP!', [150, 50], FONT_HERSHEY_SIMPLEX, 1.0, [255, 255, 0], 2);

imwrite(__DIR__ . '/output_drawing.jpg', $canvas);
echo "Saved: output_drawing.jpg\n";

echo "\n=== All examples completed! ===\n";
