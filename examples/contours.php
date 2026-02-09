<?php

/**
 * OpenCV-PHP Contour Detection Example
 *
 * Demonstrates contour finding and analysis
 */

require_once __DIR__ . '/../src/functions.php';

use function CV\imread;
use function CV\imwrite;
use function CV\cvtColor;
use function CV\threshold;
use function CV\findContours;
use function CV\drawContours;
use function CV\contourArea;
use function CV\arcLength;
use function CV\boundingRect;
use function CV\minEnclosingCircle;
use function CV\convexHull;
use function CV\approxPolyDP;
use function CV\rectangle;
use function CV\circle;
use function CV\putText;
use const CV\COLOR_BGR2GRAY;
use const CV\THRESH_BINARY;
use const CV\FONT_HERSHEY_SIMPLEX;

echo "=== Contour Detection Example ===\n\n";

// Create a test image with shapes
$img = new \CV\Mat(400, 600, \CV\CV_8U, [255, 255, 255]);

// Draw various shapes
rectangle($img, [50, 50], [150, 150], [0, 0, 0], -1);         // Filled square
circle($img, [300, 100], 60, [0, 0, 0], -1);                   // Filled circle
\CV\fillPoly($img, [[450, 50], [550, 50], [500, 150]], [0, 0, 0]); // Triangle
rectangle($img, [50, 250], [200, 350], [0, 0, 0], -1);        // Rectangle
circle($img, [350, 300], 80, [0, 0, 0], -1);                   // Large circle

imwrite(__DIR__ . '/contour_original.jpg', $img);
echo "Created test image with shapes\n";

// Convert to grayscale
$gray = cvtColor($img, COLOR_BGR2GRAY);

// Apply threshold
list($_, $binary) = threshold($gray, 127, 255, THRESH_BINARY);

// Invert for contour detection (shapes should be white)
$binary = \CV\bitwise_not($binary);
imwrite(__DIR__ . '/contour_binary.jpg', $binary);

// Find contours
$contours = findContours($binary);
echo "Found " . count($contours) . " contours\n\n";

// Create output image
$output = $img->copy();

// Analyze each contour
foreach ($contours as $i => $contour) {
    echo "Contour $i:\n";

    // Calculate area
    $area = contourArea($contour);
    echo "  Area: " . number_format($area, 2) . " pixels\n";

    // Calculate perimeter
    $perimeter = arcLength($contour, true);
    echo "  Perimeter: " . number_format($perimeter, 2) . " pixels\n";

    // Get bounding rectangle
    list($x, $y, $w, $h) = boundingRect($contour);
    echo "  Bounding rect: x=$x, y=$y, w=$w, h=$h\n";

    // Get minimum enclosing circle
    list($center, $radius) = minEnclosingCircle($contour);
    echo "  Enclosing circle: center=(" . number_format($center[0], 1) . ", " . number_format($center[1], 1) . "), radius=" . number_format($radius, 1) . "\n";

    // Approximate polygon
    $epsilon = 0.02 * $perimeter;
    $approx = approxPolyDP($contour, $epsilon, true);
    $vertices = count($approx);
    echo "  Approximated vertices: $vertices\n";

    // Determine shape
    $shape = "Unknown";
    if ($vertices == 3) {
        $shape = "Triangle";
    } elseif ($vertices == 4) {
        $aspectRatio = $w / max(1, $h);
        if ($aspectRatio >= 0.9 && $aspectRatio <= 1.1) {
            $shape = "Square";
        } else {
            $shape = "Rectangle";
        }
    } elseif ($vertices > 6) {
        $circularity = 4 * M_PI * $area / ($perimeter * $perimeter);
        if ($circularity > 0.8) {
            $shape = "Circle";
        } else {
            $shape = "Polygon";
        }
    }
    echo "  Shape: $shape\n\n";

    // Draw on output
    // Draw contour
    drawContours($output, [$contour], 0, [0, 255, 0], 2);

    // Draw bounding rectangle
    rectangle($output, [$x, $y], [$x + $w, $y + $h], [255, 0, 0], 1);

    // Draw enclosing circle
    circle($output, [(int)$center[0], (int)$center[1]], (int)$radius, [0, 0, 255], 1);

    // Label shape
    putText($output, $shape, [$x, $y - 10], FONT_HERSHEY_SIMPLEX, 0.5, [0, 0, 0], 1);
}

imwrite(__DIR__ . '/contour_result.jpg', $output);
echo "Saved: contour_result.jpg\n";

// ============================================================================
// Convex Hull Example
// ============================================================================
echo "\n--- Convex Hull ---\n";

// Create image with non-convex shape
$hullImg = new \CV\Mat(300, 300, \CV\CV_8U, [255, 255, 255]);

// Draw a star-like shape
$starPoints = [
    [150, 20],
    [180, 100],
    [280, 100],
    [200, 150],
    [230, 250],
    [150, 190],
    [70, 250],
    [100, 150],
    [20, 100],
    [120, 100]
];
\CV\fillPoly($hullImg, $starPoints, [0, 0, 0]);

// Find contours
$grayHull = cvtColor($hullImg, COLOR_BGR2GRAY);
list($_, $binaryHull) = threshold($grayHull, 127, 255, THRESH_BINARY);
$binaryHull = \CV\bitwise_not($binaryHull);

$starContours = findContours($binaryHull);

if (!empty($starContours)) {
    // Calculate convex hull
    $hull = convexHull($starContours[0]);
    echo "Star contour points: " . count($starContours[0]) . "\n";
    echo "Convex hull points: " . count($hull) . "\n";

    // Draw result
    $hullOutput = $hullImg->copy();
    drawContours($hullOutput, [$starContours[0]], 0, [0, 255, 0], 2);
    \CV\polylines($hullOutput, $hull, true, [0, 0, 255], 2);

    imwrite(__DIR__ . '/contour_hull.jpg', $hullOutput);
    echo "Saved: contour_hull.jpg\n";
}

echo "\n=== Contour detection completed! ===\n";
