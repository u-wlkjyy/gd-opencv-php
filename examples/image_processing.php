<?php

/**
 * OpenCV-PHP Image Processing Example
 *
 * Demonstrates various image processing techniques
 */

require_once __DIR__ . '/../src/functions.php';

use function CV\imread;
use function CV\imwrite;
use function CV\cvtColor;
use function CV\GaussianBlur;
use function CV\medianBlur;
use function CV\bilateralFilter;
use function CV\Sobel;
use function CV\Laplacian;
use function CV\Canny;
use function CV\threshold;
use function CV\adaptiveThreshold;
use function CV\erode;
use function CV\dilate;
use function CV\morphologyEx;
use function CV\getStructuringElement;
use function CV\equalizeHist;
use const CV\COLOR_BGR2GRAY;
use const CV\CV_8U;
use const CV\THRESH_BINARY;
use const CV\THRESH_OTSU;
use const CV\ADAPTIVE_THRESH_GAUSSIAN_C;
use const CV\MORPH_RECT;
use const CV\MORPH_OPEN;
use const CV\MORPH_CLOSE;
use const CV\MORPH_GRADIENT;

// Load test image
$img = imread(__DIR__ . '/test.jpg');

if ($img->empty()) {
    // Create test image
    $img = new \CV\Mat(300, 400, CV_8U, [200, 200, 200]);

    // Add some patterns
    for ($y = 0; $y < 300; $y += 20) {
        \CV\line($img, [0, $y], [400, $y], [0, 0, 0], 1);
    }
    for ($x = 0; $x < 400; $x += 20) {
        \CV\line($img, [$x, 0], [$x, 300], [0, 0, 0], 1);
    }

    \CV\circle($img, [200, 150], 80, [50, 50, 50], -1);
    \CV\rectangle($img, [50, 50], [150, 150], [100, 100, 100], -1);

    imwrite(__DIR__ . '/test.jpg', $img);
}

$gray = cvtColor($img, COLOR_BGR2GRAY);

echo "=== Image Processing Examples ===\n\n";

// ============================================================================
// Filtering Examples
// ============================================================================
echo "--- Filtering ---\n";

// Gaussian Blur with different kernel sizes
$blur3 = GaussianBlur($img, [3, 3], 0);
$blur7 = GaussianBlur($img, [7, 7], 0);
$blur15 = GaussianBlur($img, [15, 15], 0);

imwrite(__DIR__ . '/filter_gaussian_3.jpg', $blur3);
imwrite(__DIR__ . '/filter_gaussian_7.jpg', $blur7);
imwrite(__DIR__ . '/filter_gaussian_15.jpg', $blur15);
echo "Saved Gaussian blur examples\n";

// Median Blur (good for salt-and-pepper noise)
$median = medianBlur($img, 5);
imwrite(__DIR__ . '/filter_median.jpg', $median);
echo "Saved median blur\n";

// Bilateral Filter (edge-preserving smoothing)
$bilateral = bilateralFilter($img, 9, 75, 75);
imwrite(__DIR__ . '/filter_bilateral.jpg', $bilateral);
echo "Saved bilateral filter\n";

// ============================================================================
// Edge Detection Examples
// ============================================================================
echo "\n--- Edge Detection ---\n";

// Sobel X and Y
$sobelX = Sobel($gray, CV_8U, 1, 0, 3);
$sobelY = Sobel($gray, CV_8U, 0, 1, 3);

imwrite(__DIR__ . '/edge_sobel_x.jpg', $sobelX);
imwrite(__DIR__ . '/edge_sobel_y.jpg', $sobelY);
echo "Saved Sobel X and Y\n";

// Laplacian
$laplacian = Laplacian($gray, CV_8U);
imwrite(__DIR__ . '/edge_laplacian.jpg', $laplacian);
echo "Saved Laplacian\n";

// Canny with different thresholds
$canny1 = Canny($gray, 50, 100);
$canny2 = Canny($gray, 100, 200);

imwrite(__DIR__ . '/edge_canny_50_100.jpg', $canny1);
imwrite(__DIR__ . '/edge_canny_100_200.jpg', $canny2);
echo "Saved Canny edge detection\n";

// ============================================================================
// Thresholding Examples
// ============================================================================
echo "\n--- Thresholding ---\n";

// Binary threshold
list($t1, $binary) = threshold($gray, 127, 255, THRESH_BINARY);
imwrite(__DIR__ . '/thresh_binary.jpg', $binary);
echo "Binary threshold at: $t1\n";

// Otsu's threshold
list($t2, $otsu) = threshold($gray, 0, 255, THRESH_BINARY | THRESH_OTSU);
imwrite(__DIR__ . '/thresh_otsu.jpg', $otsu);
echo "Otsu threshold at: $t2\n";

// Adaptive threshold
$adaptive = adaptiveThreshold($gray, 255, ADAPTIVE_THRESH_GAUSSIAN_C, THRESH_BINARY, 11, 2);
imwrite(__DIR__ . '/thresh_adaptive.jpg', $adaptive);
echo "Saved adaptive threshold\n";

// ============================================================================
// Morphological Operations
// ============================================================================
echo "\n--- Morphological Operations ---\n";

// Create structuring element
$kernel = getStructuringElement(MORPH_RECT, [5, 5]);

// Erosion
$eroded = erode($binary, $kernel, 1);
imwrite(__DIR__ . '/morph_erode.jpg', $eroded);

// Dilation
$dilated = dilate($binary, $kernel, 1);
imwrite(__DIR__ . '/morph_dilate.jpg', $dilated);

// Opening (erosion followed by dilation)
$opened = morphologyEx($binary, MORPH_OPEN, $kernel);
imwrite(__DIR__ . '/morph_open.jpg', $opened);

// Closing (dilation followed by erosion)
$closed = morphologyEx($binary, MORPH_CLOSE, $kernel);
imwrite(__DIR__ . '/morph_close.jpg', $closed);

// Morphological gradient
$gradient = morphologyEx($binary, MORPH_GRADIENT, $kernel);
imwrite(__DIR__ . '/morph_gradient.jpg', $gradient);

echo "Saved morphological operations\n";

// ============================================================================
// Histogram Equalization
// ============================================================================
echo "\n--- Histogram Equalization ---\n";

$equalized = equalizeHist($gray);
imwrite(__DIR__ . '/hist_equalized.jpg', $equalized);
echo "Saved histogram equalization\n";

echo "\n=== All image processing examples completed! ===\n";
