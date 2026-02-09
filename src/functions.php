<?php

/**
 * OpenCV-PHP Functions API
 * Provides cv2-style function interface
 */

namespace CV;

require_once __DIR__ . '/Constants.php';
require_once __DIR__ . '/Mat.php';
require_once __DIR__ . '/CV.php';
require_once __DIR__ . '/Filter.php';
require_once __DIR__ . '/Edge.php';
require_once __DIR__ . '/Morphology.php';
require_once __DIR__ . '/Draw.php';
require_once __DIR__ . '/Threshold.php';
require_once __DIR__ . '/Histogram.php';
require_once __DIR__ . '/Contour.php';
require_once __DIR__ . '/Core.php';
require_once __DIR__ . '/Transform.php';
require_once __DIR__ . '/Hough.php';
require_once __DIR__ . '/Template.php';
require_once __DIR__ . '/Corner.php';
require_once __DIR__ . '/Connected.php';
require_once __DIR__ . '/Pyramid.php';
require_once __DIR__ . '/Border.php';
require_once __DIR__ . '/ColorMap.php';

// ============================================================================
// Image I/O Functions
// ============================================================================

/**
 * Read an image from file
 */
function imread(string $filename, int $flags = IMREAD_COLOR): Mat
{
    return CV::imread($filename, $flags);
}

/**
 * Write an image to file
 */
function imwrite(string $filename, Mat $img, array $params = []): bool
{
    return CV::imwrite($filename, $img, $params);
}

/**
 * Display an image
 */
function imshow(string $winname, Mat $mat): void
{
    CV::imshow($winname, $mat);
}

/**
 * Wait for key press
 */
function waitKey(int $delay = 0): int
{
    return CV::waitKey($delay);
}

// ============================================================================
// Color Space Conversion
// ============================================================================

/**
 * Convert image color space
 */
function cvtColor(Mat $src, int $code): Mat
{
    return CV::cvtColor($src, $code);
}

// ============================================================================
// Geometric Transformations
// ============================================================================

/**
 * Resize image
 */
function resize(Mat $src, array $dsize = [], float $fx = 0, float $fy = 0, int $interpolation = INTER_LINEAR): Mat
{
    return CV::resize($src, $dsize, $fx, $fy, $interpolation);
}

/**
 * Rotate image
 */
function rotate(Mat $src, int $rotateCode): Mat
{
    return CV::rotate($src, $rotateCode);
}

/**
 * Flip image
 */
function flip(Mat $src, int $flipCode): Mat
{
    return CV::flip($src, $flipCode);
}

/**
 * Apply affine transformation
 */
function warpAffine(Mat $src, array $M, array $dsize, int $flags = INTER_LINEAR, int $borderMode = BORDER_CONSTANT, array $borderValue = [0, 0, 0]): Mat
{
    return Transform::warpAffine($src, $M, $dsize, $flags, $borderMode, $borderValue);
}

/**
 * Apply perspective transformation
 */
function warpPerspective(Mat $src, array $M, array $dsize, int $flags = INTER_LINEAR): Mat
{
    return Transform::warpPerspective($src, $M, $dsize, $flags);
}

/**
 * Get rotation matrix
 */
function getRotationMatrix2D(array $center, float $angle, float $scale = 1.0): array
{
    return Transform::getRotationMatrix2D($center, $angle, $scale);
}

/**
 * Get perspective transform matrix
 */
function getPerspectiveTransform(array $src, array $dst): array
{
    return Transform::getPerspectiveTransform($src, $dst);
}

/**
 * Get affine transform matrix
 */
function getAffineTransform(array $src, array $dst): array
{
    return Transform::getAffineTransform($src, $dst);
}

// ============================================================================
// Image Filtering
// ============================================================================

/**
 * Box blur
 */
function blur(Mat $src, array $ksize): Mat
{
    return Filter::blur($src, $ksize);
}

/**
 * Gaussian blur
 */
function GaussianBlur(Mat $src, array $ksize, float $sigmaX = 0, float $sigmaY = 0): Mat
{
    return Filter::GaussianBlur($src, $ksize, $sigmaX, $sigmaY);
}

/**
 * Median blur
 */
function medianBlur(Mat $src, int $ksize): Mat
{
    return Filter::medianBlur($src, $ksize);
}

/**
 * Bilateral filter
 */
function bilateralFilter(Mat $src, int $d, float $sigmaColor, float $sigmaSpace): Mat
{
    return Filter::bilateralFilter($src, $d, $sigmaColor, $sigmaSpace);
}

/**
 * 2D filter (convolution)
 */
function filter2D(Mat $src, int $ddepth, array $kernel): Mat
{
    return Filter::filter2D($src, $kernel);
}

// ============================================================================
// Edge Detection
// ============================================================================

/**
 * Canny edge detection
 */
function Canny(Mat $src, float $threshold1, float $threshold2, int $apertureSize = 3): Mat
{
    return Edge::Canny($src, $threshold1, $threshold2, $apertureSize);
}

/**
 * Sobel derivative
 */
function Sobel(Mat $src, int $ddepth, int $dx, int $dy, int $ksize = 3): Mat
{
    return Edge::Sobel($src, $ddepth, $dx, $dy, $ksize);
}

/**
 * Laplacian derivative
 */
function Laplacian(Mat $src, int $ddepth, int $ksize = 1): Mat
{
    return Edge::Laplacian($src, $ddepth, $ksize);
}

/**
 * Scharr derivative
 */
function Scharr(Mat $src, int $ddepth, int $dx, int $dy): Mat
{
    return Edge::Scharr($src, $ddepth, $dx, $dy);
}

// ============================================================================
// Morphological Operations
// ============================================================================

/**
 * Get structuring element
 */
function getStructuringElement(int $shape, array $ksize): array
{
    return Morphology::getStructuringElement($shape, $ksize);
}

/**
 * Erode image
 */
function erode(Mat $src, array $kernel, int $iterations = 1): Mat
{
    return Morphology::erode($src, $kernel, $iterations);
}

/**
 * Dilate image
 */
function dilate(Mat $src, array $kernel, int $iterations = 1): Mat
{
    return Morphology::dilate($src, $kernel, $iterations);
}

/**
 * Apply morphological operation
 */
function morphologyEx(Mat $src, int $op, array $kernel, int $iterations = 1): Mat
{
    return Morphology::morphologyEx($src, $op, $kernel, $iterations);
}

// ============================================================================
// Thresholding
// ============================================================================

/**
 * Apply threshold
 */
function threshold(Mat $src, float $thresh, float $maxval, int $type): array
{
    return Threshold::threshold($src, $thresh, $maxval, $type);
}

/**
 * Apply adaptive threshold
 */
function adaptiveThreshold(Mat $src, float $maxValue, int $adaptiveMethod, int $thresholdType, int $blockSize, float $C): Mat
{
    return Threshold::adaptiveThreshold($src, $maxValue, $adaptiveMethod, $thresholdType, $blockSize, $C);
}

/**
 * In range threshold
 */
function inRange(Mat $src, array $lowerb, array $upperb): Mat
{
    return Threshold::inRange($src, $lowerb, $upperb);
}

// ============================================================================
// Drawing Functions
// ============================================================================

/**
 * Draw line
 */
function line(Mat $img, array $pt1, array $pt2, array $color, int $thickness = 1, int $lineType = LINE_8): void
{
    Draw::line($img, $pt1, $pt2, $color, $thickness, $lineType);
}

/**
 * Draw rectangle
 */
function rectangle(Mat $img, array $pt1, array $pt2, array $color, int $thickness = 1, int $lineType = LINE_8): void
{
    Draw::rectangle($img, $pt1, $pt2, $color, $thickness, $lineType);
}

/**
 * Draw circle
 */
function circle(Mat $img, array $center, int $radius, array $color, int $thickness = 1, int $lineType = LINE_8): void
{
    Draw::circle($img, $center, $radius, $color, $thickness, $lineType);
}

/**
 * Draw ellipse
 */
function ellipse(Mat $img, array $center, array $axes, float $angle, float $startAngle, float $endAngle, array $color, int $thickness = 1): void
{
    Draw::ellipse($img, $center, $axes, $angle, $startAngle, $endAngle, $color, $thickness);
}

/**
 * Draw polylines
 */
function polylines(Mat $img, array $pts, bool $isClosed, array $color, int $thickness = 1): void
{
    Draw::polylines($img, $pts, $isClosed, $color, $thickness);
}

/**
 * Draw filled polygon
 */
function fillPoly(Mat $img, array $pts, array $color): void
{
    Draw::fillPoly($img, $pts, $color);
}

/**
 * Put text
 */
function putText(Mat $img, string $text, array $org, int $fontFace, float $fontScale, array $color, int $thickness = 1, int $lineType = LINE_8, bool $bottomLeftOrigin = false): void
{
    Draw::putText($img, $text, $org, $fontFace, $fontScale, $color, $thickness, $lineType, $bottomLeftOrigin);
}

/**
 * Get text size
 */
function getTextSize(string $text, int $fontFace, float $fontScale, int $thickness): array
{
    return Draw::getTextSize($text, $fontFace, $fontScale, $thickness);
}

/**
 * Draw arrowed line
 */
function arrowedLine(Mat $img, array $pt1, array $pt2, array $color, int $thickness = 1, int $tipLength = 10): void
{
    Draw::arrowedLine($img, $pt1, $pt2, $color, $thickness, $tipLength);
}

// ============================================================================
// Histogram Functions
// ============================================================================

/**
 * Calculate histogram
 */
function calcHist(Mat $src, array $channels, ?Mat $mask, array $histSize, array $ranges): array
{
    return Histogram::calcHist($src, $channels, $mask, $histSize, $ranges);
}

/**
 * Equalize histogram
 */
function equalizeHist(Mat $src): Mat
{
    return Histogram::equalizeHist($src);
}

/**
 * Compare histograms
 */
function compareHist(array $hist1, array $hist2, int $method = 0): float
{
    return Histogram::compareHist($hist1, $hist2, $method);
}

// ============================================================================
// Contour Functions
// ============================================================================

/**
 * Find contours
 */
function findContours(Mat $src, int $mode = 0, int $method = 0): array
{
    return Contour::findContours($src, $mode, $method);
}

/**
 * Draw contours
 */
function drawContours(Mat $img, array $contours, int $contourIdx, array $color, int $thickness = 1): void
{
    Contour::drawContours($img, $contours, $contourIdx, $color, $thickness);
}

/**
 * Calculate contour area
 */
function contourArea(array $contour): float
{
    return Contour::contourArea($contour);
}

/**
 * Calculate arc length
 */
function arcLength(array $contour, bool $closed = true): float
{
    return Contour::arcLength($contour, $closed);
}

/**
 * Approximate polygon
 */
function approxPolyDP(array $contour, float $epsilon, bool $closed = true): array
{
    return Contour::approxPolyDP($contour, $epsilon, $closed);
}

/**
 * Get bounding rectangle
 */
function boundingRect(array $contour): array
{
    return Contour::boundingRect($contour);
}

/**
 * Get minimum enclosing circle
 */
function minEnclosingCircle(array $contour): array
{
    return Contour::minEnclosingCircle($contour);
}

/**
 * Calculate convex hull
 */
function convexHull(array $contour): array
{
    return Contour::convexHull($contour);
}

/**
 * Calculate moments
 */
function moments(array $contour): array
{
    return Contour::moments($contour);
}

// ============================================================================
// Core Operations
// ============================================================================

/**
 * Add images
 */
function add(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
{
    return Core::add($src1, $src2, $mask);
}

/**
 * Subtract images
 */
function subtract(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
{
    return Core::subtract($src1, $src2, $mask);
}

/**
 * Multiply images
 */
function multiply(Mat $src1, Mat $src2, float $scale = 1.0): Mat
{
    return Core::multiply($src1, $src2, $scale);
}

/**
 * Divide images
 */
function divide(Mat $src1, Mat $src2, float $scale = 1.0): Mat
{
    return Core::divide($src1, $src2, $scale);
}

/**
 * Bitwise AND
 */
function bitwise_and(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
{
    return Core::bitwise_and($src1, $src2, $mask);
}

/**
 * Bitwise OR
 */
function bitwise_or(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
{
    return Core::bitwise_or($src1, $src2, $mask);
}

/**
 * Bitwise XOR
 */
function bitwise_xor(Mat $src1, Mat $src2, ?Mat $mask = null): Mat
{
    return Core::bitwise_xor($src1, $src2, $mask);
}

/**
 * Bitwise NOT
 */
function bitwise_not(Mat $src, ?Mat $mask = null): Mat
{
    return Core::bitwise_not($src, $mask);
}

/**
 * Weighted addition
 */
function addWeighted(Mat $src1, float $alpha, Mat $src2, float $beta, float $gamma): Mat
{
    return Core::addWeighted($src1, $alpha, $src2, $beta, $gamma);
}

/**
 * Absolute difference
 */
function absdiff(Mat $src1, Mat $src2): Mat
{
    return Core::absdiff($src1, $src2);
}

/**
 * Calculate mean
 */
function mean(Mat $src, ?Mat $mask = null): array
{
    return Core::mean($src, $mask);
}

/**
 * Find min and max locations
 */
function minMaxLoc(Mat $src, ?Mat $mask = null): array
{
    return Core::minMaxLoc($src, $mask);
}

/**
 * Normalize image
 */
function normalize(Mat $src, float $alpha = 0, float $beta = 255, int $normType = 0): Mat
{
    return Core::normalize($src, $alpha, $beta, $normType);
}

/**
 * Split channels
 */
function split(Mat $src): array
{
    return Core::split($src);
}

/**
 * Merge channels
 */
function merge(array $channels): Mat
{
    return Core::merge($channels);
}

/**
 * Apply look-up table
 */
function LUT(Mat $src, array $lut): Mat
{
    return Core::LUT($src, $lut);
}

// ============================================================================
// Hough Transform
// ============================================================================

/**
 * Standard Hough line detection
 */
function HoughLines(Mat $src, float $rho, float $theta, int $threshold, float $srn = 0, float $stn = 0): array
{
    return Hough::HoughLines($src, $rho, $theta, $threshold, $srn, $stn);
}

/**
 * Probabilistic Hough line detection
 */
function HoughLinesP(Mat $src, float $rho, float $theta, int $threshold, float $minLineLength = 0, float $maxLineGap = 0): array
{
    return Hough::HoughLinesP($src, $rho, $theta, $threshold, $minLineLength, $maxLineGap);
}

/**
 * Hough circle detection
 */
function HoughCircles(Mat $src, int $method, float $dp, float $minDist, float $param1 = 100, float $param2 = 100, int $minRadius = 0, int $maxRadius = 0): array
{
    return Hough::HoughCircles($src, $method, $dp, $minDist, $param1, $param2, $minRadius, $maxRadius);
}

// ============================================================================
// Template Matching
// ============================================================================

/**
 * Template matching
 */
function matchTemplate(Mat $image, Mat $templ, int $method = TM_SQDIFF): Mat
{
    return Template::matchTemplate($image, $templ, $method);
}

// ============================================================================
// Corner Detection
// ============================================================================

/**
 * Harris corner detection
 */
function cornerHarris(Mat $src, int $blockSize, int $ksize, float $k): Mat
{
    return Corner::cornerHarris($src, $blockSize, $ksize, $k);
}

/**
 * Shi-Tomasi corner detection (Good Features to Track)
 */
function goodFeaturesToTrack(Mat $src, int $maxCorners, float $qualityLevel, float $minDistance, int $blockSize = 3, bool $useHarrisDetector = false, float $k = 0.04): array
{
    return Corner::goodFeaturesToTrack($src, $maxCorners, $qualityLevel, $minDistance, $blockSize, $useHarrisDetector, $k);
}

/**
 * Subpixel corner refinement
 */
function cornerSubPix(Mat $src, array $corners, array $winSize, array $zeroZone, int $maxIterations = 30, float $epsilon = 0.001): array
{
    return Corner::cornerSubPix($src, $corners, $winSize, $zeroZone, $maxIterations, $epsilon);
}

// ============================================================================
// Connected Components
// ============================================================================

/**
 * Connected components labeling
 */
function connectedComponents(Mat $src, int $connectivity = 8): array
{
    return Connected::connectedComponents($src, $connectivity);
}

/**
 * Connected components labeling with stats
 */
function connectedComponentsWithStats(Mat $src, int $connectivity = 8): array
{
    return Connected::connectedComponentsWithStats($src, $connectivity);
}

// ============================================================================
// Image Pyramid
// ============================================================================

/**
 * Downsample image (reduce size)
 */
function pyrDown(Mat $src, array $dstSize = []): Mat
{
    return Pyramid::pyrDown($src, $dstSize);
}

/**
 * Upsample image (increase size)
 */
function pyrUp(Mat $src, array $dstSize = []): Mat
{
    return Pyramid::pyrUp($src, $dstSize);
}

/**
 * Build Gaussian pyramid
 */
function buildPyramid(Mat $src, int $maxLevel): array
{
    return Pyramid::buildPyramid($src, $maxLevel);
}

// ============================================================================
// Border
// ============================================================================

/**
 * Add border to image
 */
function copyMakeBorder(Mat $src, int $top, int $bottom, int $left, int $right, int $borderType = BORDER_CONSTANT, array $value = [0, 0, 0]): Mat
{
    return Border::copyMakeBorder($src, $top, $bottom, $left, $right, $borderType, $value);
}

// ============================================================================
// Color Map
// ============================================================================

/**
 * Apply color map to image
 */
function applyColorMap(Mat $src, int $colormap): Mat
{
    return ColorMap::applyColorMap($src, $colormap);
}
