<?php

namespace CV;

/**
 * Haar 级联分类器 - 用于人脸检测等
 */
class CascadeClassifier
{
    /** @var array 级联阶段 */
    private array $stages = [];

    /** @var int 窗口宽度 */
    private int $windowWidth = 24;

    /** @var int 窗口高度 */
    private int $windowHeight = 24;

    /** @var array 特征 */
    private array $features = [];

    /** @var bool 是否加载成功 */
    private bool $loaded = false;

    /**
     * 构造函数
     * @param string|null $filename XML 文件路径
     */
    public function __construct(?string $filename = null)
    {
        if ($filename !== null) {
            $this->load($filename);
        }
    }

    /**
     * 加载级联分类器 XML 文件
     * @param string $filename
     * @return bool
     */
    public function load(string $filename): bool
    {
        if (!file_exists($filename)) {
            echo "Error: File not found: $filename\n";
            return false;
        }

        $xml = @simplexml_load_file($filename);
        if ($xml === false) {
            echo "Error: Failed to parse XML\n";
            return false;
        }

        // opencv_storage 格式 (OpenCV 4.x)
        if ($xml->getName() === 'opencv_storage' && isset($xml->cascade)) {
            return $this->loadNewFormat($xml->cascade);
        }

        // 尝试查找 cascade
        foreach ($xml->children() as $child) {
            if ($child->getName() === 'cascade' || strpos($child->getName(), 'cascade') !== false) {
                return $this->loadNewFormat($child);
            }
        }

        echo "Error: Unknown XML format\n";
        return false;
    }

    /**
     * 加载 OpenCV 新格式 (4.x)
     */
    private function loadNewFormat($cascade): bool
    {
        // 获取窗口大小
        $this->windowWidth = (int)($cascade->width ?? 24);
        $this->windowHeight = (int)($cascade->height ?? 24);

        // 解析特征
        if (isset($cascade->features)) {
            foreach ($cascade->features->children() as $feature) {
                $rects = [];
                if (isset($feature->rects)) {
                    foreach ($feature->rects->children() as $rect) {
                        $parts = preg_split('/\s+/', trim((string)$rect));
                        if (count($parts) >= 5) {
                            $rects[] = [
                                'x' => (int)$parts[0],
                                'y' => (int)$parts[1],
                                'width' => (int)$parts[2],
                                'height' => (int)$parts[3],
                                'weight' => (float)$parts[4]
                            ];
                        }
                    }
                }
                if (!empty($rects)) {
                    $this->features[] = $rects;
                }
            }
        }

        // 解析阶段
        if (isset($cascade->stages)) {
            foreach ($cascade->stages->children() as $stage) {
                $stageThreshold = (float)($stage->stageThreshold ?? 0);
                $weakClassifiers = [];

                if (isset($stage->weakClassifiers)) {
                    foreach ($stage->weakClassifiers->children() as $weak) {
                        $internalNodes = preg_split('/\s+/', trim((string)($weak->internalNodes ?? '')));
                        $leafValues = preg_split('/\s+/', trim((string)($weak->leafValues ?? '')));

                        if (count($internalNodes) >= 4 && count($leafValues) >= 2) {
                            $weakClassifiers[] = [
                                'featureIdx' => (int)$internalNodes[2],
                                'threshold' => (float)$internalNodes[3],
                                'left' => (float)$leafValues[0],
                                'right' => (float)$leafValues[1]
                            ];
                        }
                    }
                }

                if (!empty($weakClassifiers)) {
                    $this->stages[] = [
                        'threshold' => $stageThreshold,
                        'weakClassifiers' => $weakClassifiers
                    ];
                }
            }
        }

        $this->loaded = count($this->stages) > 0 && count($this->features) > 0;
        return $this->loaded;
    }

    /**
     * 加载 OpenCV 4.x 格式
     */
    private function loadOpenCV4Format($cascade): bool
    {
        // 获取窗口大小
        if (isset($cascade->height)) {
            $this->windowHeight = (int)$cascade->height;
        }
        if (isset($cascade->width)) {
            $this->windowWidth = (int)$cascade->width;
        }

        // 解析特征
        if (isset($cascade->features)) {
            foreach ($cascade->features->_ as $feature) {
                $rects = [];
                foreach ($feature->rects->_ as $rect) {
                    $parts = preg_split('/\s+/', trim((string)$rect));
                    if (count($parts) >= 5) {
                        $rects[] = [
                            'x' => (int)$parts[0],
                            'y' => (int)$parts[1],
                            'width' => (int)$parts[2],
                            'height' => (int)$parts[3],
                            'weight' => (float)$parts[4]
                        ];
                    }
                }
                $this->features[] = $rects;
            }
        }

        // 解析阶段
        if (isset($cascade->stages)) {
            foreach ($cascade->stages->_ as $stage) {
                $stageData = [
                    'threshold' => (float)($stage->stageThreshold ?? 0),
                    'weakClassifiers' => []
                ];

                if (isset($stage->weakClassifiers)) {
                    foreach ($stage->weakClassifiers->_ as $weak) {
                        $internalNodes = preg_split('/\s+/', trim((string)($weak->internalNodes ?? '')));
                        $leafValues = preg_split('/\s+/', trim((string)($weak->leafValues ?? '')));

                        if (count($internalNodes) >= 4 && count($leafValues) >= 2) {
                            $stageData['weakClassifiers'][] = [
                                'featureIdx' => (int)$internalNodes[2],
                                'threshold' => (float)$internalNodes[3],
                                'left' => (float)$leafValues[0],
                                'right' => (float)$leafValues[1]
                            ];
                        }
                    }
                }

                $this->stages[] = $stageData;
            }
        }

        $this->loaded = count($this->stages) > 0;
        return $this->loaded;
    }

    /**
     * 加载 OpenCV 2.x/3.x 格式
     */
    private function loadOpenCV2Format($node): bool
    {
        // 获取窗口大小
        if (isset($node->size)) {
            $size = preg_split('/\s+/', trim((string)$node->size));
            if (count($size) >= 2) {
                $this->windowWidth = (int)$size[0];
                $this->windowHeight = (int)$size[1];
            }
        }

        // 查找 stages
        $stagesNode = null;
        if (isset($node->stages)) {
            $stagesNode = $node->stages;
        }

        if ($stagesNode === null) {
            return false;
        }

        // 解析每个阶段
        foreach ($stagesNode->children() as $stage) {
            $stageData = [
                'threshold' => (float)($stage->stage_threshold ?? $stage->stageThreshold ?? 0),
                'weakClassifiers' => []
            ];

            // 查找树/弱分类器
            $trees = $stage->trees ?? $stage->weakClassifiers ?? null;
            if ($trees === null) continue;

            foreach ($trees->children() as $tree) {
                $weakClassifier = $this->parseTree($tree);
                if ($weakClassifier !== null) {
                    $stageData['weakClassifiers'][] = $weakClassifier;
                }
            }

            if (!empty($stageData['weakClassifiers'])) {
                $this->stages[] = $stageData;
            }
        }

        $this->loaded = count($this->stages) > 0;
        return $this->loaded;
    }

    /**
     * 解析决策树
     */
    private function parseTree($tree): ?array
    {
        // 尝试直接获取特征
        $feature = $tree->feature ?? null;
        if ($feature === null) {
            // 尝试从子节点获取
            foreach ($tree->children() as $child) {
                if (isset($child->feature)) {
                    $feature = $child->feature;
                    break;
                }
            }
        }

        if ($feature === null) {
            return null;
        }

        $rects = [];
        $rectsNode = $feature->rects ?? null;
        if ($rectsNode !== null) {
            foreach ($rectsNode->children() as $rect) {
                $parts = preg_split('/\s+/', trim((string)$rect));
                if (count($parts) >= 5) {
                    $rects[] = [
                        'x' => (int)$parts[0],
                        'y' => (int)$parts[1],
                        'width' => (int)$parts[2],
                        'height' => (int)$parts[3],
                        'weight' => (float)$parts[4]
                    ];
                }
            }
        }

        if (empty($rects)) {
            return null;
        }

        $this->features[] = $rects;

        $threshold = (float)($tree->threshold ?? $feature->threshold ?? 0);
        $leftVal = (float)($tree->left_val ?? $tree->leftVal ?? -1);
        $rightVal = (float)($tree->right_val ?? $tree->rightVal ?? 1);

        return [
            'featureIdx' => count($this->features) - 1,
            'threshold' => $threshold,
            'left' => $leftVal,
            'right' => $rightVal,
            'rects' => $rects
        ];
    }

    /**
     * 检测图像中的目标
     *
     * @param Mat $image 输入图像（灰度）
     * @param float $scaleFactor 每次搜索窗口缩放比例
     * @param int $minNeighbors 最小邻居数
     * @param int $flags 标志（未使用）
     * @param array $minSize 最小检测尺寸 [width, height]
     * @param array $maxSize 最大检测尺寸 [width, height]
     * @return array 检测到的矩形数组 [[x, y, w, h], ...]
     */
    public function detectMultiScale(
        Mat $image,
        float $scaleFactor = 1.1,
        int $minNeighbors = 3,
        int $flags = 0,
        array $minSize = [30, 30],
        array $maxSize = [0, 0]
    ): array {
        if (!$this->loaded || $image->empty()) {
            return [];
        }

        $width = $image->cols;
        $height = $image->rows;

        // 计算积分图
        $integral = $this->computeIntegralImage($image);
        $sqIntegral = $this->computeSquareIntegralImage($image);

        $candidates = [];

        // 设置最大尺寸
        if ($maxSize[0] <= 0) $maxSize[0] = $width;
        if ($maxSize[1] <= 0) $maxSize[1] = $height;

        // 多尺度检测
        $scale = 1.0;
        while (true) {
            $windowW = (int)($this->windowWidth * $scale);
            $windowH = (int)($this->windowHeight * $scale);

            if ($windowW > $maxSize[0] || $windowH > $maxSize[1]) {
                break;
            }
            if ($windowW > $width || $windowH > $height) {
                break;
            }

            if ($windowW >= $minSize[0] && $windowH >= $minSize[1]) {
                // 滑动窗口
                $stepX = max(1, (int)($scale * 2));
                $stepY = max(1, (int)($scale * 2));

                for ($y = 0; $y + $windowH <= $height; $y += $stepY) {
                    for ($x = 0; $x + $windowW <= $width; $x += $stepX) {
                        if ($this->detectAtPosition($integral, $sqIntegral, $x, $y, $scale)) {
                            $candidates[] = [
                                'x' => $x,
                                'y' => $y,
                                'w' => $windowW,
                                'h' => $windowH,
                                'scale' => $scale
                            ];
                        }
                    }
                }
            }

            $scale *= $scaleFactor;
        }

        // 合并重叠检测
        $result = $this->groupRectangles($candidates, $minNeighbors);

        return $result;
    }

    /**
     * 计算积分图
     */
    private function computeIntegralImage(Mat $image): array
    {
        $width = $image->cols;
        $height = $image->rows;
        $gdImage = $image->getGdImage();

        $integral = [];

        for ($y = 0; $y <= $height; $y++) {
            $integral[$y] = [];
            for ($x = 0; $x <= $width; $x++) {
                $integral[$y][$x] = 0;
            }
        }

        for ($y = 0; $y < $height; $y++) {
            $rowSum = 0;
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gdImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;

                $rowSum += $gray;
                $integral[$y + 1][$x + 1] = $integral[$y][$x + 1] + $rowSum;
            }
        }

        return $integral;
    }

    /**
     * 计算平方积分图（用于方差归一化）
     */
    private function computeSquareIntegralImage(Mat $image): array
    {
        $width = $image->cols;
        $height = $image->rows;
        $gdImage = $image->getGdImage();

        $sqIntegral = [];

        for ($y = 0; $y <= $height; $y++) {
            $sqIntegral[$y] = [];
            for ($x = 0; $x <= $width; $x++) {
                $sqIntegral[$y][$x] = 0;
            }
        }

        for ($y = 0; $y < $height; $y++) {
            $rowSum = 0;
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gdImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;

                $rowSum += $gray * $gray;
                $sqIntegral[$y + 1][$x + 1] = $sqIntegral[$y][$x + 1] + $rowSum;
            }
        }

        return $sqIntegral;
    }

    /**
     * 在指定位置检测
     */
    private function detectAtPosition(array &$integral, array &$sqIntegral, int $x, int $y, float $scale): bool
    {
        $windowW = (int)($this->windowWidth * $scale);
        $windowH = (int)($this->windowHeight * $scale);
        $area = $windowW * $windowH;
        $invArea = 1.0 / $area;

        // 计算窗口均值和方差
        $sum = $this->getRectSum($integral, $x, $y, $windowW, $windowH);
        $sqSum = $this->getRectSum($sqIntegral, $x, $y, $windowW, $windowH);

        $mean = $sum * $invArea;
        $variance = $sqSum * $invArea - $mean * $mean;

        if ($variance < 0) $variance = 0;
        $stdDev = sqrt($variance);

        if ($stdDev < 1) {
            return false; // 区域太平坦，跳过
        }

        // 归一化因子: 窗口面积 * 标准差
        $normFactor = $area * $stdDev;

        // 遍历所有阶段
        foreach ($this->stages as $stage) {
            $stageSum = 0;

            foreach ($stage['weakClassifiers'] as $weak) {
                $featureValue = $this->evaluateFeature($integral, $x, $y, $scale, $weak);

                // 归一化特征值
                $normalizedValue = $featureValue / $normFactor;

                if ($normalizedValue < $weak['threshold']) {
                    $stageSum += $weak['left'];
                } else {
                    $stageSum += $weak['right'];
                }
            }

            if ($stageSum < $stage['threshold']) {
                return false; // 未通过此阶段
            }
        }

        return true;
    }

    /**
     * 计算 Haar 特征值
     */
    private function evaluateFeature(array &$integral, int $x, int $y, float $scale, array $weak): float
    {
        $featureValue = 0;

        $rects = $weak['rects'] ?? ($this->features[$weak['featureIdx']] ?? []);

        foreach ($rects as $rect) {
            $rx = $x + (int)($rect['x'] * $scale);
            $ry = $y + (int)($rect['y'] * $scale);
            $rw = (int)($rect['width'] * $scale);
            $rh = (int)($rect['height'] * $scale);

            $sum = $this->getRectSum($integral, $rx, $ry, $rw, $rh);
            $featureValue += $sum * $rect['weight'];
        }

        return $featureValue;
    }

    /**
     * 使用积分图计算矩形区域和
     */
    private function getRectSum(array &$integral, int $x, int $y, int $w, int $h): float
    {
        $x1 = $x;
        $y1 = $y;
        $x2 = $x + $w;
        $y2 = $y + $h;

        return $integral[$y2][$x2] - $integral[$y1][$x2] - $integral[$y2][$x1] + $integral[$y1][$x1];
    }

    /**
     * 合并重叠的检测框
     */
    private function groupRectangles(array $candidates, int $minNeighbors): array
    {
        if (empty($candidates)) {
            return [];
        }

        $n = count($candidates);
        $labels = array_fill(0, $n, -1);
        $numLabels = 0;

        // 简单的重叠检测聚类
        for ($i = 0; $i < $n; $i++) {
            if ($labels[$i] >= 0) continue;

            $labels[$i] = $numLabels;
            $stack = [$i];

            while (!empty($stack)) {
                $current = array_pop($stack);

                for ($j = 0; $j < $n; $j++) {
                    if ($labels[$j] >= 0) continue;

                    if ($this->isOverlapping($candidates[$current], $candidates[$j])) {
                        $labels[$j] = $numLabels;
                        $stack[] = $j;
                    }
                }
            }

            $numLabels++;
        }

        // 合并每个组
        $result = [];
        for ($label = 0; $label < $numLabels; $label++) {
            $group = [];
            for ($i = 0; $i < $n; $i++) {
                if ($labels[$i] === $label) {
                    $group[] = $candidates[$i];
                }
            }

            if (count($group) >= $minNeighbors) {
                // 计算平均矩形
                $avgX = 0;
                $avgY = 0;
                $avgW = 0;
                $avgH = 0;

                foreach ($group as $rect) {
                    $avgX += $rect['x'];
                    $avgY += $rect['y'];
                    $avgW += $rect['w'];
                    $avgH += $rect['h'];
                }

                $count = count($group);
                $result[] = [
                    (int)($avgX / $count),
                    (int)($avgY / $count),
                    (int)($avgW / $count),
                    (int)($avgH / $count)
                ];
            }
        }

        return $result;
    }

    /**
     * 检查两个矩形是否重叠
     */
    private function isOverlapping(array $a, array $b): bool
    {
        $overlapThreshold = 0.5;

        $x1 = max($a['x'], $b['x']);
        $y1 = max($a['y'], $b['y']);
        $x2 = min($a['x'] + $a['w'], $b['x'] + $b['w']);
        $y2 = min($a['y'] + $a['h'], $b['y'] + $b['h']);

        if ($x2 <= $x1 || $y2 <= $y1) {
            return false;
        }

        $intersection = ($x2 - $x1) * ($y2 - $y1);
        $areaA = $a['w'] * $a['h'];
        $areaB = $b['w'] * $b['h'];
        $union = $areaA + $areaB - $intersection;

        return ($intersection / $union) > $overlapThreshold;
    }

    /**
     * 是否加载成功
     */
    public function empty(): bool
    {
        return !$this->loaded;
    }

    /**
     * 获取统计信息
     */
    public function getInfo(): array
    {
        return [
            'loaded' => $this->loaded,
            'windowSize' => [$this->windowWidth, $this->windowHeight],
            'stages' => count($this->stages),
            'features' => count($this->features)
        ];
    }
}
