<?php
declare(strict_types=1);

const MATERIALS_PER_PAGE = 10;

const CHEMICAL_FIELDS = [
    'carbon', 'silicon', 'manganese', 'chromium', 'nickel', 'molybdenum',
    'phosphorus', 'sulfur', 'copper', 'nitrogen', 'vanadium', 'boron',
    'niobium', 'aluminum', 'tungsten', 'other_elements',
];

const PROPERTY_FILTER_FIELDS = [
    'carbon' => 'Carbon (C)', 'silicon' => 'Silicon (Si)',
    'manganese' => 'Manganese (Mn)', 'chromium' => 'Chromium (Cr)',
    'nickel' => 'Nickel (Ni)', 'molybdenum' => 'Molybdenum (Mo)',
    'phosphorus' => 'Phosphorus (P)', 'sulfur' => 'Sulfur (S)',
    'copper' => 'Copper (Cu)', 'nitrogen' => 'Nitrogen (N)',
    'vanadium' => 'Vanadium (V)', 'boron' => 'Boron (B)',
    'niobium' => 'Niobium (Nb)', 'aluminum' => 'Aluminum (Al)',
    'tungsten' => 'Tungsten (W)', 'other_elements' => 'Other elements',
    'tensile_strength' => 'Tensile strength',
    'yield_strength' => 'Yield strength', 'elongation' => 'Elongation',
    'hardness' => 'Hardness', 'heat_treatment' => 'Heat treatment',
];

const PROPERTY_RANGE_FIELDS = [
    'carbon', 'silicon', 'manganese', 'chromium', 'nickel', 'molybdenum',
    'phosphorus', 'sulfur', 'copper', 'nitrogen', 'vanadium', 'boron',
    'niobium', 'aluminum', 'tungsten', 'tensile_strength', 'yield_strength',
    'elongation', 'hardness',
];

const CHEMICAL_ELEMENT_FIELDS = [
    'c' => 'carbon', 'si' => 'silicon', 'mn' => 'manganese',
    'cr' => 'chromium', 'ni' => 'nickel', 'mo' => 'molybdenum',
    'p' => 'phosphorus', 's' => 'sulfur', 'cu' => 'copper',
    'n' => 'nitrogen', 'v' => 'vanadium', 'b' => 'boron',
    'nb' => 'niobium', 'al' => 'aluminum', 'w' => 'tungsten',
];

const MECHANICAL_SIMILARITY_FIELDS = [
    'tensile_strength' => 'Tensile strength',
    'yield_strength' => 'Yield strength',
    'elongation' => 'Elongation',
];

const COMPARISON_SECTIONS = [
    'ข้อมูลทั่วไป' => [
        'material_code' => 'รหัสวัสดุ', 'material_name' => 'ชื่อวัสดุ',
        'standard' => 'มาตรฐาน', 'material_type' => 'ประเภท',
        'description' => 'รายละเอียด',
    ],
    'องค์ประกอบทางเคมี' => [
        'carbon' => 'Carbon (C)', 'silicon' => 'Silicon (Si)',
        'manganese' => 'Manganese (Mn)', 'chromium' => 'Chromium (Cr)',
        'nickel' => 'Nickel (Ni)', 'molybdenum' => 'Molybdenum (Mo)',
        'phosphorus' => 'Phosphorus (P)', 'sulfur' => 'Sulfur (S)',
        'copper' => 'Copper (Cu)', 'nitrogen' => 'Nitrogen (N)',
        'vanadium' => 'Vanadium (V)', 'boron' => 'Boron (B)',
        'niobium' => 'Niobium (Nb)', 'aluminum' => 'Aluminum (Al)',
        'tungsten' => 'Tungsten (W)', 'other_elements' => 'Other elements',
    ],
    'คุณสมบัติเชิงกล' => [
        'tensile_strength' => 'Tensile strength',
        'yield_strength' => 'Yield strength', 'elongation' => 'Elongation',
        'hardness' => 'Hardness', 'heat_treatment' => 'Heat treatment',
    ],
    'MTC / แหล่งอ้างอิง' => [
        'test_results' => 'ผลทดสอบจาก MTC',
        'source_note' => 'หมายเหตุ / แหล่งอ้างอิง',
    ],
];

function load_environment(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $separator = strpos($line, '=');
        if ($separator === false) {
            continue;
        }
        $name = trim(substr($line, 0, $separator));
        $value = trim(substr($line, $separator + 1));
        if ($name === '' || getenv($name) !== false) {
            continue;
        }
        if (strlen($value) >= 2 && (($value[0] === '"' && $value[-1] === '"') || ($value[0] === "'" && $value[-1] === "'"))) {
            $value = substr($value, 1, -1);
        } else {
            $comment = strpos($value, ' #');
            if ($comment !== false) {
                $value = rtrim(substr($value, 0, $comment));
            }
        }
        putenv($name . '=' . $value);
        $_ENV[$name] = $value;
    }
}

load_environment(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

function env_value(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : trim((string)$value);
}

function is_truthy(string $value): bool
{
    return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
}

function db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }
    $config = require __DIR__ . '/config.php';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    $drivers = PDO::getAvailableDrivers();

    if ($config['driver'] === 'sqlite') {
        if (!in_array('sqlite', $drivers, true)) {
            throw new RuntimeException('PHP PDO SQLite extension is required to use materials.db.');
        }
        $path = $config['sqlite_path'];
        $isAbsolutePath = str_starts_with($path, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1;
        if (!$isAbsolutePath) {
            $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . $path;
        }
        if (!is_file($path)) {
            throw new RuntimeException('SQLite database file was not found. Set DATABASE_PATH or upload materials.db.');
        }
        if (!is_readable($path) || !is_writable($path) || !is_writable(dirname($path))) {
            throw new RuntimeException('The PHP process needs read/write access to the SQLite database and its directory.');
        }
        $connection = new PDO('sqlite:' . $path, null, null, $options);
        $connection->exec('PRAGMA busy_timeout = 5000');
        return $connection;
    }

    if ($config['driver'] !== 'mysql') {
        throw new RuntimeException('Unsupported DB_DRIVER. Use sqlite or mysql.');
    }
    if (!in_array('mysql', $drivers, true)) {
        throw new RuntimeException('PHP PDO MySQL extension is required to connect to MySQL/MariaDB.');
    }
    $mysql = $config['mysql'];
    if ($mysql['database'] === '' || $mysql['username'] === '') {
        throw new RuntimeException('Set DB_NAME and DB_USER for the MySQL connection.');
    }
    $port = filter_var($mysql['port'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);
    if (!preg_match('/^[A-Za-z0-9_]+$/', $mysql['charset']) || $port === false) {
        throw new RuntimeException('DB_CHARSET or DB_PORT has an invalid value.');
    }
    if ($port !== (int)$mysql['port']) {
        throw new RuntimeException('DB_PORT has an invalid value.');
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $mysql['host'],
        $mysql['port'],
        $mysql['database'],
        $mysql['charset']
    );
    $connection = new PDO($dsn, $mysql['username'], $mysql['password'], $options);
    return $connection;
}

function all_materials(): array
{
    return db()->query('SELECT * FROM materials ORDER BY LOWER(material_code)')->fetchAll();
}

function fetch_materials_by_ids(array $ids): array
{
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = db()->prepare("SELECT * FROM materials WHERE id IN ($placeholders)");
    $statement->execute($ids);
    $indexed = [];
    foreach ($statement->fetchAll() as $row) {
        $indexed[(string)$row['id']] = $row;
    }
    return array_values(array_filter(array_map(
        static fn($id) => $indexed[(string)$id] ?? null,
        $ids
    )));
}

function fetch_standards(): array
{
    return db()->query("SELECT DISTINCT standard FROM materials WHERE standard IS NOT NULL AND standard != '' ORDER BY standard")->fetchAll(PDO::FETCH_COLUMN);
}

function number_pattern(): string
{
    return '[-+]?(?:\d+(?:\.\d*)?|\.\d+)';
}

function numeric_limits($value, ?string $field = null): ?array
{
    $text = trim((string)($value ?? ''));
    if (in_array($field, ['tensile_strength', 'yield_strength'], true)) {
        if (preg_match('/(' . number_pattern() . ')\s*[–—-]\s*(' . number_pattern() . ')\s*MPa/i', $text, $match)) {
            return [(float)$match[1], (float)$match[2]];
        }
        if (preg_match('/(' . number_pattern() . ')\s*MPa(?:\s*(min|max)\b)?/i', $text, $match)) {
            $number = (float)$match[1];
            return match (strtolower($match[2] ?? '')) {
                'min' => [$number, INF],
                'max' => [0.0, $number],
                default => [$number, $number],
            };
        }
    }
    $text = trim(explode('(', $text, 2)[0]);
    $text = preg_replace('/' . number_pattern() . '\s*[×x*]\s*C\s*%?\s*min/i', '', $text) ?? $text;
    $optionalUnit = '(?:[A-Za-z%]+\s*)?';
    preg_match('/(' . number_pattern() . ')\s*' . $optionalUnit . 'min\b/i', $text, $minimum);
    preg_match('/(' . number_pattern() . ')\s*' . $optionalUnit . 'max\b/i', $text, $maximum);
    if ($minimum || $maximum) {
        $lower = $minimum ? (float)$minimum[1] : 0.0;
        $upper = $maximum ? (float)$maximum[1] : INF;
    } elseif (preg_match('/(' . number_pattern() . ')\s*[–—-]\s*(' . number_pattern() . ')/', $text, $range)) {
        $lower = (float)$range[1];
        $upper = (float)$range[2];
    } elseif (preg_match('/' . number_pattern() . '/', $text, $single)) {
        $lower = $upper = (float)$single[0];
    } else {
        return null;
    }
    if (in_array($field, ['tensile_strength', 'yield_strength'], true) && stripos($text, 'ksi') !== false) {
        $mpaIndex = stripos($text, 'mpa');
        $ksiIndex = stripos($text, 'ksi');
        if ($mpaIndex === false || ($ksiIndex !== false && $ksiIndex < $mpaIndex)) {
            $lower *= 6.89476;
            $upper *= 6.89476;
        }
    }
    return [$lower, $upper];
}

function representative_value($value, string $field): ?float
{
    $limits = numeric_limits($value, $field);
    if ($limits === null) {
        return null;
    }
    [$lower, $upper] = $limits;
    if (is_finite($lower) && is_finite($upper)) {
        return ($lower + $upper) / 2;
    }
    if (is_finite($lower)) {
        return $lower;
    }
    return is_finite($upper) ? $upper : null;
}

function parse_requested_range(string $value): ?array
{
    $number = number_pattern();
    if (preg_match('/^\s*(>=|>|<=|<)\s*(' . $number . ')\s*$/', $value, $match)) {
        $numberValue = (float)$match[2];
        return in_array($match[1], ['>', '>='], true) ? [$numberValue, INF] : [-INF, $numberValue];
    }
    if (!preg_match('/^\s*(' . $number . ')(?:\s*[–—-]\s*(' . $number . '))?\s*$/', $value, $match)) {
        return null;
    }
    $lower = (float)$match[1];
    $upper = isset($match[2]) && $match[2] !== '' ? (float)$match[2] : $lower;
    return $lower <= $upper ? [$lower, $upper] : null;
}

function range_tolerance(string $value): float
{
    if (!preg_match('/^\s*(?:>=|>|<=|<)?\s*(' . number_pattern() . ')(?:\s*[–—-]\s*(' . number_pattern() . '))?\s*$/', trim($value), $match)) {
        return 0.0;
    }
    $precisionValue = $match[2] ?? $match[1];
    $decimal = explode('.', $precisionValue, 2)[1] ?? '';
    return pow(10, -strlen($decimal));
}

function has_explicit_numeric_range($value): bool
{
    $text = trim(explode('(', (string)($value ?? ''), 2)[0]);
    return preg_match('/' . number_pattern() . '\s*[–—-]\s*' . number_pattern() . '/', $text) === 1
        || (preg_match('/' . number_pattern() . '\s*(?:[A-Za-z%]+\s*)?min\b/i', $text)
            && preg_match('/' . number_pattern() . '\s*(?:[A-Za-z%]+\s*)?max\b/i', $text));
}

function parse_chemical_analyses($testResults): array
{
    $analyses = ['cast' => [], 'product' => []];
    $text = (string)($testResults ?? '');
    $number = number_pattern();
    $sectionPattern = '/\b(Cast|Product)\s+analysis(?:\s*\([^)]*\))?\s*:\s*(.*?)'
        . '(?=\s*(?:Cast|Product)\s+analysis\b|\s*(?:Lot\s|Longitudinal tensile\b)|$)/is';
    if (preg_match_all($sectionPattern, $text, $sections, PREG_SET_ORDER)) {
        foreach ($sections as $section) {
            $type = strtolower($section[1]);
            foreach (explode(',', $section[2]) as $pair) {
                if (!preg_match('/^\s*([A-Za-z]+(?:\([^)]*\))?)\s*(' . $number . ')\s*[.;]?\s*$/', $pair, $match)) {
                    continue;
                }
                $element = strtolower(preg_replace('/\([^)]*\)/', '', $match[1]) ?? $match[1]);
                $field = CHEMICAL_ELEMENT_FIELDS[$element] ?? null;
                if ($field !== null) {
                    $analyses[$type][$field] = $match[2];
                }
            }
        }
    }
    return $analyses;
}

function matches_numeric_limits(?array $limits, $sourceValue, float $requestedMin, float $requestedMax, float $tolerance): bool
{
    if ($limits === null) {
        return false;
    }
    $requestedMin -= $tolerance;
    $requestedMax += $tolerance;
    if ($limits[1] < $requestedMin || $limits[0] > $requestedMax) {
        return false;
    }
    return !(is_finite($limits[1]) && $limits[1] > $requestedMax && !has_explicit_numeric_range($sourceValue));
}

function matches_property_ranges(array $row, array $ranges): bool
{
    $analyses = parse_chemical_analyses($row['test_results'] ?? '');
    foreach ($ranges as $field => $bounds) {
        if (!in_array($field, PROPERTY_RANGE_FIELDS, true)) {
            continue;
        }
        [$requestedMin, $requestedMax, $tolerance] = $bounds;
        $standardValue = $row[$field] ?? null;
        $matched = matches_numeric_limits(numeric_limits($standardValue, $field), $standardValue, $requestedMin, $requestedMax, $tolerance);
        foreach (['cast', 'product'] as $analysisType) {
            $analysisValue = $analyses[$analysisType][$field] ?? null;
            if ($analysisValue !== null && matches_numeric_limits(numeric_limits($analysisValue, $field), $analysisValue, $requestedMin, $requestedMax, $tolerance)) {
                $matched = true;
            }
        }
        if (!$matched) {
            return false;
        }
    }
    return true;
}

function match_material(array $row, string $query, string $standard, string $materialType, array $propertyFilters, array $propertyRanges): bool
{
    if ($query !== '') {
        $searchFields = array_merge(['material_code', 'material_name', 'standard', 'description', 'test_results'], CHEMICAL_FIELDS);
        $haystack = '';
        foreach ($searchFields as $field) {
            $haystack .= ' ' . (string)($row[$field] ?? '');
        }
        if (stripos($haystack, $query) === false) {
            return false;
        }
    }
    if ($standard !== '') {
        $storedStandard = (string)($row['standard'] ?? '');
        if (stripos($storedStandard, $standard) === false) {
            return false;
        }
    }
    if ($materialType !== '' && strcasecmp((string)($row['material_type'] ?? ''), $materialType) !== 0) {
        return false;
    }
    foreach ($propertyFilters as $field => $value) {
        if (stripos((string)($row[$field] ?? ''), $value) === false) {
            return false;
        }
    }
    return matches_property_ranges($row, $propertyRanges);
}

function filtered_materials(string $query = '', string $standard = '', string $materialType = '', array $propertyFilters = [], array $propertyRanges = []): array
{
    return array_values(array_filter(
        all_materials(),
        static fn(array $row): bool => match_material($row, $query, $standard, $materialType, $propertyFilters, $propertyRanges)
    ));
}

function rank_similar_materials(array $source, array $candidates, int $limit = 10): array
{
    $ranked = [];
    foreach ($candidates as $candidate) {
        if ((string)($candidate['id'] ?? '') === (string)($source['id'] ?? '')) {
            continue;
        }
        $differences = [];
        foreach (MECHANICAL_SIMILARITY_FIELDS as $field => $label) {
            $sourceValue = representative_value($source[$field] ?? null, $field);
            $candidateValue = representative_value($candidate[$field] ?? null, $field);
            if ($sourceValue === null || $candidateValue === null) {
                continue;
            }
            $denominator = max(abs($sourceValue), abs($candidateValue), 1.0);
            $differences[] = [
                'field' => $field, 'label' => $label,
                'source_value' => $source[$field], 'candidate_value' => $candidate[$field],
                'difference_percent' => abs($sourceValue - $candidateValue) / $denominator * 100,
            ];
        }
        if (count($differences) < 2) {
            continue;
        }
        $average = array_sum(array_column($differences, 'difference_percent')) / count($differences);
        $ranked[] = [
            'material' => $candidate,
            'property_differences' => $differences,
            'average_difference' => $average,
            'same_type' => !empty($source['material_type']) && strcasecmp((string)$source['material_type'], (string)($candidate['material_type'] ?? '')) === 0,
        ];
    }
    usort($ranked, static function (array $a, array $b): int {
        return ($a['average_difference'] <=> $b['average_difference'])
            ?: (count($b['property_differences']) <=> count($a['property_differences']))
            ?: ((int)$b['same_type'] <=> (int)$a['same_type'])
            ?: strcasecmp((string)($a['material']['material_code'] ?? ''), (string)($b['material']['material_code'] ?? ''));
    });
    return array_slice($ranked, 0, $limit);
}

function insert_material(array $data): void
{
    $fields = array_merge(
        ['material_code', 'material_name', 'standard', 'material_type', 'description'],
        CHEMICAL_FIELDS,
        ['tensile_strength', 'yield_strength', 'elongation', 'heat_treatment', 'hardness', 'test_results', 'source_note']
    );
    $statement = db()->prepare('INSERT INTO materials (' . implode(', ', $fields) . ') VALUES (' . implode(', ', array_fill(0, count($fields), '?')) . ')');
    $statement->execute(array_map(static fn(string $field) => $data[$field] ?? null, $fields));
}

function update_material_record(int $id, array $data): bool
{
    $fields = array_merge(
        ['material_code', 'material_name', 'standard', 'material_type', 'description'],
        CHEMICAL_FIELDS,
        ['tensile_strength', 'yield_strength', 'elongation', 'heat_treatment', 'hardness', 'test_results', 'source_note']
    );
    $exists = db()->prepare('SELECT 1 FROM materials WHERE id = ?');
    $exists->execute([$id]);
    if (!$exists->fetchColumn()) {
        return false;
    }
    $assignments = array_map(static fn(string $field): string => $field . ' = ?', $fields);
    $statement = db()->prepare('UPDATE materials SET ' . implode(', ', $assignments) . ' WHERE id = ?');
    $values = array_map(static fn(string $field) => $data[$field] ?? null, $fields);
    $statement->execute(array_merge($values, [$id]));
    return true;
}

function delete_material_record(int $id): bool
{
    $statement = db()->prepare('DELETE FROM materials WHERE id = ?');
    $statement->execute([$id]);
    return $statement->rowCount() > 0;
}

function ensure_extra_column(string $columnName, string $columnType = 'TEXT'): void
{
    $columnType = strtoupper($columnType);
    if (!in_array($columnType, ['TEXT', 'INTEGER', 'REAL', 'NUMERIC'], true)) {
        throw new InvalidArgumentException('Unsupported column type');
    }
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $columnName)) {
        throw new InvalidArgumentException('Invalid column name');
    }
    if (strtolower(env_value('DB_DRIVER', 'sqlite')) === 'mysql') {
        $statement = db()->query("SHOW COLUMNS FROM materials LIKE '" . $columnName . "'");
        if ($statement->fetch()) {
            return;
        }
        db()->exec('ALTER TABLE materials ADD COLUMN `' . $columnName . '` ' . $columnType);
        return;
    }
    $columns = db()->query('PRAGMA table_info(materials)')->fetchAll();
    foreach ($columns as $column) {
        if ($column['name'] === $columnName) {
            return;
        }
    }
    db()->exec('ALTER TABLE materials ADD COLUMN "' . $columnName . '" ' . $columnType);
}

function query_context(): array
{
    $q = trim((string)($_GET['q'] ?? ''));
    $standard = trim((string)($_GET['standard'] ?? ''));
    $materialType = trim((string)($_GET['material_type'] ?? ''));
    $propertyFilters = [];
    $propertyInputValues = [];
    $propertyRanges = [];
    $propertyRangeValues = [];
    $rangeErrors = [];
    foreach (PROPERTY_FILTER_FIELDS as $field => $_label) {
        $value = trim((string)($_GET[$field] ?? ''));
        $legacyRange = trim((string)($_GET[$field . '_range'] ?? ''));
        $minText = trim((string)($_GET[$field . '_min'] ?? ''));
        $maxText = trim((string)($_GET[$field . '_max'] ?? ''));
        $hasLegacyBounds = $minText !== '' || $maxText !== '';
        if (in_array($field, PROPERTY_RANGE_FIELDS, true) && !$hasLegacyBounds) {
            $rangeText = $legacyRange !== '' ? $legacyRange : $value;
            if ($rangeText !== '') {
                $requestedRange = parse_requested_range($rangeText);
                if ($requestedRange !== null) {
                    $propertyRanges[$field] = [$requestedRange[0], $requestedRange[1], range_tolerance($rangeText)];
                    $propertyRangeValues[$field] = $rangeText;
                    $propertyInputValues[$field] = $rangeText;
                    if ($legacyRange !== '' && $value !== '' && $value !== $legacyRange) {
                        $propertyFilters[$field] = $value;
                    }
                    continue;
                }
                if ($legacyRange !== '') {
                    $rangeErrors[] = $field . ': กรุณากรอกช่วงค่า เช่น 0.06-0.14 หรือค่าเดี่ยว';
                    $propertyRangeValues[$field] = $rangeText;
                    $propertyInputValues[$field] = $rangeText;
                    continue;
                }
            }
        }
        if ($value !== '') {
            $propertyFilters[$field] = $value;
            $propertyInputValues[$field] = $value;
        }
    }
    $propertyValue = trim((string)($_GET['property_value'] ?? ''));
    if ($propertyValue !== '') {
        $propertyField = trim((string)($_GET['property_field'] ?? ''));
        if (!array_key_exists($propertyField, PROPERTY_FILTER_FIELDS)) {
            flash('กรุณาเลือกคุณสมบัติวัสดุที่ต้องการค้นหา', 'error');
        } else {
            $propertyFilters[$propertyField] = $propertyValue;
            $propertyInputValues[$propertyField] = $propertyValue;
        }
    }
    foreach (PROPERTY_RANGE_FIELDS as $field) {
        if (isset($propertyRanges[$field])) {
            continue;
        }
        $minText = trim((string)($_GET[$field . '_min'] ?? ''));
        $maxText = trim((string)($_GET[$field . '_max'] ?? ''));
        if ($minText === '' && $maxText === '') {
            continue;
        }
        if (($minText !== '' && !is_numeric($minText)) || ($maxText !== '' && !is_numeric($maxText))) {
            $rangeErrors[] = $field . ': กรุณากรอก min/max เป็นตัวเลข';
            continue;
        }
        $minimum = $minText !== '' ? (float)$minText : -INF;
        $maximum = $maxText !== '' ? (float)$maxText : INF;
        if (!is_finite($minimum) || !is_finite($maximum)) {
            $rangeErrors[] = $field . ': min/max ต้องเป็นค่าตัวเลขที่ถูกต้อง';
            continue;
        }
        if ($minimum > $maximum) {
            $rangeErrors[] = $field . ': ค่า min ต้องไม่มากกว่า max';
            continue;
        }
        $precisionValue = $maxText !== '' ? $maxText : $minText;
        $propertyRanges[$field] = [$minimum, $maximum, range_tolerance($precisionValue)];
        $propertyRangeValues[$field] = $minText !== '' && $maxText !== ''
            ? $minText . '-' . $maxText
            : ($minText !== '' ? '>=' . $minText : '<=' . $maxText);
        $propertyInputValues[$field] = $propertyRangeValues[$field];
    }
    foreach ($rangeErrors as $message) {
        flash($message, 'error');
    }
    $rows = filtered_materials($q, $standard, $materialType, $propertyFilters, $propertyRanges);
    $total = count($rows);
    $totalPages = max(1, (int)ceil($total / MATERIALS_PER_PAGE));
    $page = min(max((int)($_GET['page'] ?? 1), 1), $totalPages);
    $start = ($page - 1) * MATERIALS_PER_PAGE;
    $pageRows = array_slice($rows, $start, MATERIALS_PER_PAGE);
    $selectedId = isset($_GET['selected']) ? (string)$_GET['selected'] : null;
    $selected = null;
    foreach ($pageRows as $row) {
        if ($selectedId !== null && (string)$row['id'] === $selectedId) {
            $selected = $row;
            break;
        }
    }
    $selected ??= $pageRows[0] ?? null;
    $searchFilters = $propertyInputValues;
    foreach (PROPERTY_RANGE_FIELDS as $field) {
        foreach (['min', 'max'] as $bound) {
            $key = $field . '_' . $bound;
            if (trim((string)($_GET[$key] ?? '')) !== '') {
                $searchFilters[$key] = trim((string)$_GET[$key]);
            }
        }
    }
    return [
        'materials' => $pageRows, 'total_materials' => $total,
        'page' => $page, 'total_pages' => $totalPages,
        'first_result' => $total ? $start + 1 : 0,
        'last_result' => $start + count($pageRows),
        'selected' => $selected, 'q' => $q,
        'standards' => fetch_standards(), 'chosen_standard' => $standard,
        'chosen_type' => $materialType,
        'property_filters' => $propertyFilters,
        'property_input_values' => $propertyInputValues,
        'property_ranges' => $propertyRanges,
        'property_range_values' => $propertyRangeValues,
        'search_filters' => $searchFilters,
        'analysis_values' => parse_chemical_analyses($selected['test_results'] ?? ''),
    ];
}
