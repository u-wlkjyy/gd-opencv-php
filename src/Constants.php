<?php

namespace CV;

/**
 * Color conversion codes - matching OpenCV constants
 */
const COLOR_BGR2GRAY = 6;
const COLOR_RGB2GRAY = 7;
const COLOR_GRAY2BGR = 8;
const COLOR_GRAY2RGB = 8;
const COLOR_BGR2RGB = 4;
const COLOR_RGB2BGR = 4;
const COLOR_BGR2HSV = 40;
const COLOR_RGB2HSV = 41;
const COLOR_HSV2BGR = 54;
const COLOR_HSV2RGB = 55;
const COLOR_BGR2LAB = 44;
const COLOR_RGB2LAB = 45;
const COLOR_LAB2BGR = 56;
const COLOR_LAB2RGB = 57;

/**
 * Image read modes
 */
const IMREAD_COLOR = 1;
const IMREAD_GRAYSCALE = 0;
const IMREAD_UNCHANGED = -1;

/**
 * Interpolation methods
 */
const INTER_NEAREST = 0;
const INTER_LINEAR = 1;
const INTER_AREA = 2;
const INTER_CUBIC = 3;
const INTER_LANCZOS4 = 4;

/**
 * Border types
 */
const BORDER_CONSTANT = 0;
const BORDER_REPLICATE = 1;
const BORDER_REFLECT = 2;
const BORDER_WRAP = 3;
const BORDER_REFLECT_101 = 4;
const BORDER_DEFAULT = BORDER_REFLECT_101;

/**
 * Threshold types
 */
const THRESH_BINARY = 0;
const THRESH_BINARY_INV = 1;
const THRESH_TRUNC = 2;
const THRESH_TOZERO = 3;
const THRESH_TOZERO_INV = 4;
const THRESH_OTSU = 8;
const THRESH_TRIANGLE = 16;

/**
 * Adaptive threshold methods
 */
const ADAPTIVE_THRESH_MEAN_C = 0;
const ADAPTIVE_THRESH_GAUSSIAN_C = 1;

/**
 * Morphological operation types
 */
const MORPH_ERODE = 0;
const MORPH_DILATE = 1;
const MORPH_OPEN = 2;
const MORPH_CLOSE = 3;
const MORPH_GRADIENT = 4;
const MORPH_TOPHAT = 5;
const MORPH_BLACKHAT = 6;

/**
 * Morphological shapes
 */
const MORPH_RECT = 0;
const MORPH_CROSS = 1;
const MORPH_ELLIPSE = 2;

/**
 * Flip codes
 */
const FLIP_VERTICAL = 0;
const FLIP_HORIZONTAL = 1;
const FLIP_BOTH = -1;

/**
 * Rotation codes
 */
const ROTATE_90_CLOCKWISE = 0;
const ROTATE_180 = 1;
const ROTATE_90_COUNTERCLOCKWISE = 2;

/**
 * Line types
 */
const LINE_4 = 4;
const LINE_8 = 8;
const LINE_AA = 16;

/**
 * Font faces
 */
const FONT_HERSHEY_SIMPLEX = 0;
const FONT_HERSHEY_PLAIN = 1;
const FONT_HERSHEY_DUPLEX = 2;
const FONT_HERSHEY_COMPLEX = 3;
const FONT_HERSHEY_TRIPLEX = 4;
const FONT_HERSHEY_COMPLEX_SMALL = 5;
const FONT_HERSHEY_SCRIPT_SIMPLEX = 6;
const FONT_HERSHEY_SCRIPT_COMPLEX = 7;

/**
 * Data types (similar to OpenCV)
 */
const CV_8U = 0;
const CV_8S = 1;
const CV_16U = 2;
const CV_16S = 3;
const CV_32S = 4;
const CV_32F = 5;
const CV_64F = 6;

/**
 * Template matching methods
 */
const TM_SQDIFF = 0;
const TM_SQDIFF_NORMED = 1;
const TM_CCORR = 2;
const TM_CCORR_NORMED = 3;
const TM_CCOEFF = 4;
const TM_CCOEFF_NORMED = 5;

/**
 * Hough transform methods
 */
const HOUGH_STANDARD = 0;
const HOUGH_PROBABILISTIC = 1;
const HOUGH_MULTI_SCALE = 2;
const HOUGH_GRADIENT = 3;

/**
 * Connected components stats
 */
const CC_STAT_LEFT = 0;
const CC_STAT_TOP = 1;
const CC_STAT_WIDTH = 2;
const CC_STAT_HEIGHT = 3;
const CC_STAT_AREA = 4;

/**
 * Color maps
 */
const COLORMAP_AUTUMN = 0;
const COLORMAP_BONE = 1;
const COLORMAP_JET = 2;
const COLORMAP_WINTER = 3;
const COLORMAP_RAINBOW = 4;
const COLORMAP_OCEAN = 5;
const COLORMAP_SUMMER = 6;
const COLORMAP_SPRING = 7;
const COLORMAP_COOL = 8;
const COLORMAP_HSV = 9;
const COLORMAP_PINK = 10;
const COLORMAP_HOT = 11;
const COLORMAP_PARULA = 12;
const COLORMAP_MAGMA = 13;
const COLORMAP_INFERNO = 14;
const COLORMAP_PLASMA = 15;
const COLORMAP_VIRIDIS = 16;
const COLORMAP_CIVIDIS = 17;
const COLORMAP_TWILIGHT = 18;
