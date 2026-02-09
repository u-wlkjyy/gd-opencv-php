<?php

namespace CV;

/**
 * Mat class - represents an n-dimensional dense numerical array (image matrix)
 * Similar to cv2.Mat in OpenCV-Python
 */
class Mat
{
    /** @var \GdImage|resource|null GD image resource */
    private $image = null;

    /** @var array Raw pixel data as 3D array [y][x][channel] */
    private array $data = [];

    /** @var int Image height (rows) */
    public int $rows = 0;

    /** @var int Image width (cols) */
    public int $cols = 0;

    /** @var int Number of channels */
    public int $channels = 3;

    /** @var int Data type */
    public int $dtype = CV_8U;

    /** @var array Shape as [height, width, channels] */
    public array $shape = [];

    /**
     * Create a new Mat object
     *
     * @param int $rows Height
     * @param int $cols Width
     * @param int $type Data type with channels (e.g., CV_8U for grayscale)
     * @param array|int|null $scalar Initial value (scalar or array for each channel)
     */
    public function __construct(int $rows = 0, int $cols = 0, int $type = CV_8U, $scalar = null)
    {
        $this->rows = $rows;
        $this->cols = $cols;
        $this->dtype = $type;

        if ($rows > 0 && $cols > 0) {
            $this->image = imagecreatetruecolor($cols, $rows);
            imagealphablending($this->image, false);
            imagesavealpha($this->image, true);

            if ($scalar !== null) {
                $this->fill($scalar);
            }

            $this->updateShape();
        }
    }

    /**
     * Create Mat from GD image resource
     *
     * @param \GdImage|resource $image
     * @return Mat
     */
    public static function fromGdImage($image): Mat
    {
        $mat = new Mat();
        $mat->image = $image;
        $mat->cols = imagesx($image);
        $mat->rows = imagesy($image);
        $mat->channels = 3;
        $mat->updateShape();
        return $mat;
    }

    /**
     * Create Mat from pixel array
     *
     * @param array $data 2D or 3D array of pixel values
     * @return Mat
     */
    public static function fromArray(array $data): Mat
    {
        $mat = new Mat();

        if (empty($data)) {
            return $mat;
        }

        $mat->rows = count($data);
        $mat->cols = count($data[0]);

        // Detect channels
        if (is_array($data[0][0])) {
            $mat->channels = count($data[0][0]);
        } else {
            $mat->channels = 1;
        }

        $mat->image = imagecreatetruecolor($mat->cols, $mat->rows);
        imagealphablending($mat->image, false);
        imagesavealpha($mat->image, true);

        // Set pixels
        for ($y = 0; $y < $mat->rows; $y++) {
            for ($x = 0; $x < $mat->cols; $x++) {
                if ($mat->channels === 1) {
                    $gray = (int)$data[$y][$x];
                    $color = imagecolorallocate($mat->image, $gray, $gray, $gray);
                } else {
                    $pixel = $data[$y][$x];
                    $b = (int)($pixel[0] ?? 0);
                    $g = (int)($pixel[1] ?? 0);
                    $r = (int)($pixel[2] ?? 0);
                    $color = imagecolorallocate($mat->image, $r, $g, $b);
                }
                imagesetpixel($mat->image, $x, $y, $color);
            }
        }

        $mat->updateShape();
        return $mat;
    }

    /**
     * Fill the image with a scalar value
     *
     * @param array|int $scalar
     */
    public function fill($scalar): void
    {
        if (!$this->image) {
            return;
        }

        if (is_array($scalar)) {
            $b = (int)($scalar[0] ?? 0);
            $g = (int)($scalar[1] ?? 0);
            $r = (int)($scalar[2] ?? 0);
        } else {
            $b = $g = $r = (int)$scalar;
        }

        $color = imagecolorallocate($this->image, $r, $g, $b);
        imagefilledrectangle($this->image, 0, 0, $this->cols - 1, $this->rows - 1, $color);
    }

    /**
     * Update shape array
     */
    private function updateShape(): void
    {
        if ($this->channels === 1) {
            $this->shape = [$this->rows, $this->cols];
        } else {
            $this->shape = [$this->rows, $this->cols, $this->channels];
        }
    }

    /**
     * Get GD image resource
     *
     * @return \GdImage|resource|null
     */
    public function getGdImage()
    {
        return $this->image;
    }

    /**
     * Set GD image resource
     *
     * @param \GdImage|resource $image
     */
    public function setGdImage($image): void
    {
        $this->image = $image;
        if ($image) {
            $this->cols = imagesx($image);
            $this->rows = imagesy($image);
            $this->updateShape();
        }
    }

    /**
     * Get pixel value at position
     *
     * @param int $y Row
     * @param int $x Column
     * @return array|int Pixel value (array for color, int for grayscale)
     */
    public function at(int $y, int $x)
    {
        if (!$this->image || $x < 0 || $x >= $this->cols || $y < 0 || $y >= $this->rows) {
            return $this->channels === 1 ? 0 : [0, 0, 0];
        }

        $rgb = imagecolorat($this->image, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;

        if ($this->channels === 1) {
            return $r; // For grayscale, R=G=B
        }

        return [$b, $g, $r]; // BGR format like OpenCV
    }

    /**
     * Set pixel value at position
     *
     * @param int $y Row
     * @param int $x Column
     * @param array|int $value Pixel value
     */
    public function set(int $y, int $x, $value): void
    {
        if (!$this->image || $x < 0 || $x >= $this->cols || $y < 0 || $y >= $this->rows) {
            return;
        }

        if (is_array($value)) {
            $b = (int)($value[0] ?? 0);
            $g = (int)($value[1] ?? 0);
            $r = (int)($value[2] ?? 0);
        } else {
            $b = $g = $r = (int)$value;
        }

        $color = imagecolorallocate($this->image, $r, $g, $b);
        imagesetpixel($this->image, $x, $y, $color);
    }

    /**
     * Clone the Mat object
     *
     * @return Mat
     */
    public function copy(): Mat
    {
        $mat = new Mat();
        $mat->rows = $this->rows;
        $mat->cols = $this->cols;
        $mat->channels = $this->channels;
        $mat->dtype = $this->dtype;
        $mat->shape = $this->shape;

        if ($this->image) {
            $mat->image = imagecreatetruecolor($this->cols, $this->rows);
            imagealphablending($mat->image, false);
            imagesavealpha($mat->image, true);
            imagecopy($mat->image, $this->image, 0, 0, 0, 0, $this->cols, $this->rows);
        }

        return $mat;
    }

    /**
     * Convert to array (like numpy array)
     *
     * @return array
     */
    public function toArray(): array
    {
        $result = [];

        for ($y = 0; $y < $this->rows; $y++) {
            $row = [];
            for ($x = 0; $x < $this->cols; $x++) {
                $row[] = $this->at($y, $x);
            }
            $result[] = $row;
        }

        return $result;
    }

    /**
     * Get a region of interest (ROI)
     *
     * @param int $y Start row
     * @param int $x Start column
     * @param int $height Height of ROI
     * @param int $width Width of ROI
     * @return Mat
     */
    public function roi(int $y, int $x, int $height, int $width): Mat
    {
        $mat = new Mat($height, $width, $this->dtype);
        $mat->channels = $this->channels;

        if ($this->image && $mat->image) {
            imagecopy($mat->image, $this->image, 0, 0, $x, $y, $width, $height);
        }

        $mat->updateShape();
        return $mat;
    }

    /**
     * Check if Mat is empty
     *
     * @return bool
     */
    public function empty(): bool
    {
        return $this->image === null || $this->rows === 0 || $this->cols === 0;
    }

    /**
     * Get size as [width, height]
     *
     * @return array
     */
    public function size(): array
    {
        return [$this->cols, $this->rows];
    }

    /**
     * Get total number of pixels
     *
     * @return int
     */
    public function total(): int
    {
        return $this->rows * $this->cols;
    }

    /**
     * Create zeros matrix
     *
     * @param int $rows
     * @param int $cols
     * @param int $type
     * @return Mat
     */
    public static function zeros(int $rows, int $cols, int $type = CV_8U): Mat
    {
        return new Mat($rows, $cols, $type, 0);
    }

    /**
     * Create ones matrix (255 for uint8)
     *
     * @param int $rows
     * @param int $cols
     * @param int $type
     * @return Mat
     */
    public static function ones(int $rows, int $cols, int $type = CV_8U): Mat
    {
        return new Mat($rows, $cols, $type, 255);
    }

    /**
     * Release resources
     */
    public function release(): void
    {
        if ($this->image) {
            imagedestroy($this->image);
            $this->image = null;
        }
        $this->rows = 0;
        $this->cols = 0;
        $this->shape = [];
    }

    /**
     * Destructor
     */
    public function __destruct()
    {
        // Note: Don't auto-release as copies may share resources
    }

    /**
     * String representation
     *
     * @return string
     */
    public function __toString(): string
    {
        return sprintf("Mat(%dx%d, %d channels)", $this->rows, $this->cols, $this->channels);
    }
}
