<?php

/**
 * OpenCV-PHP Transformation Example
 *
 * Demonstrates geometric transformations
 */

require_once __DIR__ . '/../src/functions.php';

use function CV\imread;
use function CV\imwrite;
use function CV\resize;
use function CV\rotate;
use function CV\flip;
use function CV\warpAffine;
use function CV\warpPerspective;
use function CV\getRotationMatrix2D;
use function CV\getPerspectiveTransform;
use function CV\getAffineTransform;
use function CV\rectangle;
use function CV\circle;
use function CV\putText;
use const CV\ROTATE_90_CLOCKWISE;
use const CV\ROTATE_180;
use const CV\ROTATE_90_COUNTERCLOCKWISE;
use const CV\INTER_LINEAR;
use const CV\FONT_HERSHEY_SIMPLEX;

echo "=== Geometric Transformations Example ===\n\n";

// Create a test image
$img = new \CV\Mat(300, 400, \CV\CV_8U, [240, 240, 240]);

// Add grid pattern
for ($i = 0; $i < 400; $i += 50) {
    \CV\line($img, [$i, 0], [$i, 300], [200, 200, 200], 1);
}
for ($i = 0; $i < 300; $i += 50) {
    \CV\line($img, [0, $i], [400, $i], [200, 200, 200], 1);
}

// Add some features
rectangle($img, [50, 50], [150, 150], [0, 0, 255], -1);
circle($img, [300, 150], 50, [0, 255, 0], -1);
putText($img, 'OpenCV', [100, 250], FONT_HERSHEY_SIMPLEX, 1.0, [255, 0, 0], 2);

imwrite(__DIR__ . '/transform_original.jpg', $img);
echo "Created original image\n";

// ============================================================================
// Resize Examples
// ============================================================================
echo "\n--- Resize ---\n";

// Resize to specific size
$resized1 = resize($img, [200, 150]);
imwrite(__DIR__ . '/transform_resize_200x150.jpg', $resized1);
echo "Resized to 200x150\n";

// Scale by factor
$resized2 = resize($img, [], 0.5, 0.5);
imwrite(__DIR__ . '/transform_resize_50percent.jpg', $resized2);
echo "Resized to 50%\n";

// Scale up
$resized3 = resize($img, [], 1.5, 1.5);
imwrite(__DIR__ . '/transform_resize_150percent.jpg', $resized3);
echo "Resized to 150%\n";

// ============================================================================
// Rotation Examples (90 degree increments)
// ============================================================================
echo "\n--- Rotation (90 degree) ---\n";

$rotated90 = rotate($img, ROTATE_90_CLOCKWISE);
imwrite(__DIR__ . '/transform_rotate_90cw.jpg', $rotated90);
echo "Rotated 90° clockwise\n";

$rotated180 = rotate($img, ROTATE_180);
imwrite(__DIR__ . '/transform_rotate_180.jpg', $rotated180);
echo "Rotated 180°\n";

$rotated270 = rotate($img, ROTATE_90_COUNTERCLOCKWISE);
imwrite(__DIR__ . '/transform_rotate_90ccw.jpg', $rotated270);
echo "Rotated 90° counter-clockwise\n";

// ============================================================================
// Flip Examples
// ============================================================================
echo "\n--- Flip ---\n";

$flipH = flip($img, 1);
imwrite(__DIR__ . '/transform_flip_horizontal.jpg', $flipH);
echo "Flipped horizontally\n";

$flipV = flip($img, 0);
imwrite(__DIR__ . '/transform_flip_vertical.jpg', $flipV);
echo "Flipped vertically\n";

$flipBoth = flip($img, -1);
imwrite(__DIR__ . '/transform_flip_both.jpg', $flipBoth);
echo "Flipped both axes\n";

// ============================================================================
// Affine Transformation (Custom Rotation)
// ============================================================================
echo "\n--- Affine Transformation ---\n";

// Rotate around center by arbitrary angle
$center = [$img->cols / 2, $img->rows / 2];
$angle = 30; // degrees
$scale = 1.0;

$M = getRotationMatrix2D($center, $angle, $scale);
$rotatedCustom = warpAffine($img, $M, [$img->cols, $img->rows]);
imwrite(__DIR__ . '/transform_rotate_30deg.jpg', $rotatedCustom);
echo "Rotated 30° around center\n";

// Rotate with scale
$M2 = getRotationMatrix2D($center, 45, 0.8);
$rotatedScaled = warpAffine($img, $M2, [$img->cols, $img->rows]);
imwrite(__DIR__ . '/transform_rotate_45deg_scale.jpg', $rotatedScaled);
echo "Rotated 45° with 80% scale\n";

// Shear transformation
$shearM = [
    [1, 0.3, 0],
    [0, 1, 0]
];
$sheared = warpAffine($img, $shearM, [(int)($img->cols * 1.3), $img->rows]);
imwrite(__DIR__ . '/transform_shear.jpg', $sheared);
echo "Applied shear transformation\n";

// ============================================================================
// Perspective Transformation
// ============================================================================
echo "\n--- Perspective Transformation ---\n";

// Define source and destination points
$srcPoints = [
    [50, 50],
    [350, 50],
    [350, 250],
    [50, 250]
];

// Perspective effect (like looking at a tilted plane)
$dstPoints = [
    [100, 50],
    [300, 80],
    [320, 220],
    [80, 250]
];

$perspM = getPerspectiveTransform($srcPoints, $dstPoints);
$perspective = warpPerspective($img, $perspM, [$img->cols, $img->rows]);
imwrite(__DIR__ . '/transform_perspective.jpg', $perspective);
echo "Applied perspective transformation\n";

// ============================================================================
// Affine Transform from Points
// ============================================================================
echo "\n--- Affine Transform from Points ---\n";

// Define 3 point correspondences
$srcPts = [
    [50, 50],
    [200, 50],
    [50, 200]
];

$dstPts = [
    [70, 100],
    [220, 80],
    [100, 250]
];

$affineM = getAffineTransform($srcPts, $dstPts);
$affineResult = warpAffine($img, $affineM, [$img->cols, $img->rows]);
imwrite(__DIR__ . '/transform_affine_points.jpg', $affineResult);
echo "Applied affine transform from point correspondences\n";

echo "\n=== Transformation examples completed! ===\n";
