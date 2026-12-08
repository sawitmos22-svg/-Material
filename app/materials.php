<?php
// Material search / comparison logic. Line-by-line port of the functions in app.py.

if (!defined('MATERIAL_APP')) {
    http_response_code(403);
    exit;
}

const MATERIALS_PER_PAGE = 10;

// Extend this list when adding new chemical elements or searchable attributes.
const CHEMICAL_FIELDS = [
    'carbon', 'silicon', 'manganese', 'chromium', 'nickel', 'molybdenum', 'phosphorus', 'sulfur',
    'copper', 'nitrogen', 'vanadium', 'boron', 'niobium', 'aluminum', 'tungsten', 'other_elements',
];

const PROPERTY_FILTER_FIELDS = [
    ['carbon', 'Carbon (C)'],
    ['silicon', 'Silicon (Si)'],
    ['manganese', 'Manganese (Mn)'],
    ['chromium', 'Chromium (Cr)'],
    ['nickel', 'Nickel (Ni)'],
    ['molybdenum', 'Molybdenum (Mo)'],
    ['phosphorus', 'Phosphorus (P)'],
    ['sulfur', 'Sulfur (S)'],
    ['copper', 'Copper (Cu)'],
    ['nitrogen', 'Nitrogen (N)'],
    ['vanadium', 'Vanadium (V)'],
    ['boron', 'Boron (B)'],
    ['niobium', 'Niobium (Nb)'],
    ['aluminum', 'Aluminum (Al)'],
    ['tungsten', 'Tungsten (W)'],
    ['other_elements', 'Other elements'],
    ['tensile_strength', 'Tensile strength'],
    ['yield_strength', 'Yield strength'],
    ['elongation', 'Elongation'],
    ['hardness', 'Hardness'],
    ['heat_treatment', 'Heat treatment'],
];

const CHEMICAL_ELEMENT_FIELDS = [
    'c' => 'carbon', 'si' => 'silicon', 'mn' => 'manganese', 'cr' => 'chromium', 'ni' => 'nickel',
    'mo' => 'molybdenum', 'p' => 'phosphorus', 's' => 'sulfur', 'cu' => 'copper', 'n' => 'nitrogen',
    'v' => 'vanadium', 'b' => 'boron', 'nb' => 'niobium', 'al' => 'aluminum', 'w' => 'tungsten',
];

const MECHANICAL_SIMILARITY_FIELDS = [
    ['tensile_strength', 'Tensile strength'],
    ['yield_strength', 'Yield strength'],
    ['elongation', 'Elongation'],
];

const MATERIAL_INSERT_FIELDS = [
    'material_code', 'material_name', 'standard', 'material_type', 'description',
    'carbon', 'silicon', 'manganese', 'chromium', 'nickel', 'molybdenum', 'phosphorus', 'sulfur',
    'copper', 'nitrogen', 'vanadium', 'boron', 'niobium', 'aluminum', 'tungsten', 'other_elements',
    'tensile_strength', 'yield_strength', 'elongation', 'heat_treatment', 'hardness',
    'test_results', 'source_note',
];

const NUM = '[-+]?(?:\d+(?:\.\d*)?|\.\d+)';
const DASHES = '[–—-]';

function property_range_fields()
{
    return array_values(array_filter(PROPERTY_FILTER_FIELDS, function ($item) {
        return !in_array($item[0], ['other_elements', 'heat_treatment'], true);
    }));
}

function property_range_field_names()
{
    return array_map(function ($item) {
        return $item[0];
    }, property_range_fields());
}

function property_filter_field_names()
{
    return array_map(function ($item) {
        return $item[0];
    }, PROPERTY_FILTER_FIELDS);
}

function comparison_sections()
{
    return [
        ['ข้อมูลทั่วไป', [
            ['material_code', 'รหัสวัสดุ'],
            ['material_name', 'ชื่อวัสดุ'],
            ['standard', 'มาตรฐาน'],
            ['material_type', 'ประเภท'],
            ['description', 'รายละเอียด'],
        ]],
        ['องค์ประกอบทางเคมี', array_slice(PROPERTY_FILTER_FIELDS, 0, 16)],
        ['คุณสมบัติเชิงกล', array_slice(PROPERTY_FILTER_FIELDS, 16, 5)],
        ['MTC / แหล่งอ้างอิง', [
            ['test_results', 'ผลทดสอบจาก MTC'],
            ['source_note', 'หมายเหตุ / แหล่งอ้างอิง'],
        ]],
    ];
}

// ---------------------------------------------------------------- small Python equivalents

// str(value or "")
function py_str($value)
{
    if ($value === null || $value === false || $value === '') {
        return '';
    }
    if (is_float($value)) {
        return rtrim(rtrim(sprintf('%.15F', $value), '0'), '.');
    }
    return (string) $value;
}

// str.strip() (Unicode-aware)
function py_strip($text)
{
    return preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', (string) $text);
}

// re.fullmatch
function full_match($pattern, $text, &$m = null)
{
    return preg_match('/^(?:' . $pattern . ')\z/u', (string) $text, $m) === 1;
}

function group($m, $index)
{
    return (isset($m[$index]) && $m[$index] !== '') ? $m[$index] : null;
}

function row_value($row, $field)
{
    return isset($row[$field]) ? $row[$field] : null;
}

// ---------------------------------------------------------------- numeric parsing

function get_numeric_limits($value, $field = null)
{
    $fullText = py_strip(py_str($value));
    $num = NUM;
    $dash = DASHES;
    if ($field === 'tensile_strength' || $field === 'yield_strength') {
        if (preg_match("/($num)\\s*$dash\\s*($num)\\s*MPa/iu", $fullText, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }
        if (preg_match("/($num)\\s*MPa(?:\\s*(min|max)\\b)?/iu", $fullText, $m)) {
            $number = (float) $m[1];
            $qualifier = strtolower((string) group($m, 2));
            if ($qualifier === 'min') {
                return [$number, INF];
            }
            if ($qualifier === 'max') {
                return [0.0, $number];
            }
            return [$number, $number];
        }
    }

    $parts = explode('(', $fullText, 2);
    $text = py_strip($parts[0]);
    $text = preg_replace("/$num\\s*[×x*]\\s*C\\s*%?\\s*min/iu", '', $text);

    $optionalUnit = '(?:[A-Za-z%]+\s*)?';
    $hasMin = preg_match("/($num)\\s*{$optionalUnit}min\\b/iu", $text, $minimum);
    $hasMax = preg_match("/($num)\\s*{$optionalUnit}max\\b/iu", $text, $maximum);
    if ($hasMin || $hasMax) {
        $lower = $hasMin ? (float) $minimum[1] : 0.0;
        $upper = $hasMax ? (float) $maximum[1] : INF;
    } elseif (preg_match("/($num)\\s*$dash\\s*($num)/u", $text, $range)) {
        $lower = (float) $range[1];
        $upper = (float) $range[2];
    } elseif (preg_match("/$num/u", $text, $number)) {
        $lower = $upper = (float) $number[0];
    } else {
        return null;
    }

    if (($field === 'tensile_strength' || $field === 'yield_strength') && strpos(strtolower($text), 'ksi') !== false) {
        $mpaIndex = strpos(strtolower($text), 'mpa');
        $ksiIndex = strpos(strtolower($text), 'ksi');
        if ($mpaIndex === false || $ksiIndex < $mpaIndex) {
            $lower *= 6.89476;
            $upper *= 6.89476;
        }
    }
    return [$lower, $upper];
}

function get_representative_value($value, $field)
{
    $limits = get_numeric_limits($value, $field);
    if ($limits === null) {
        return null;
    }
    list($lower, $upper) = $limits;
    if (is_finite($lower) && is_finite($upper)) {
        return ($lower + $upper) / 2;
    }
    if (is_finite($lower)) {
        return $lower;
    }
    if (is_finite($upper)) {
        return $upper;
    }
    return null;
}

function parse_requested_range($value)
{
    $num = NUM;
    $dash = DASHES;
    $text = py_str($value);
    if (full_match("\\s*(>=|>|<=|<)\\s*($num)\\s*", $text, $m)) {
        $number = (float) $m[2];
        if ($m[1] === '>' || $m[1] === '>=') {
            return [$number, INF];
        }
        return [-INF, $number];
    }
    if (!full_match("\\s*($num)(?:\\s*$dash\\s*($num))?\\s*", $text, $m)) {
        return null;
    }
    $lower = (float) $m[1];
    $upper = group($m, 2) !== null ? (float) $m[2] : $lower;
    if ($lower > $upper) {
        return null;
    }
    return [$lower, $upper];
}

function get_range_tolerance($value)
{
    $num = NUM;
    $dash = DASHES;
    $text = py_strip(py_str($value));
    if (!full_match("\\s*(?:>=|>|<=|<)?\\s*($num)(?:\\s*$dash\\s*($num))?\\s*", $text, $m)) {
        return 0.0;
    }
    $upperText = group($m, 2) !== null ? $m[2] : $m[1];
    $dot = strpos($upperText, '.');
    $decimalPart = $dot === false ? '' : substr($upperText, $dot + 1);
    return $decimalPart !== '' ? pow(10, -strlen($decimalPart)) : 1.0;
}

function has_explicit_numeric_range($value)
{
    $num = NUM;
    $dash = DASHES;
    $parts = explode('(', py_strip(py_str($value)), 2);
    $text = $parts[0];
    $hasRange = preg_match("/$num\\s*$dash\\s*$num/u", $text);
    $hasBothBounds = preg_match("/$num\\s*(?:[A-Za-z%]+\\s*)?min\\b/iu", $text)
        && preg_match("/$num\\s*(?:[A-Za-z%]+\\s*)?max\\b/iu", $text);
    return (bool) ($hasRange || $hasBothBounds);
}

function parse_chemical_analyses($testResults)
{
    $num = NUM;
    $analyses = ['cast' => [], 'product' => []];
    $sectionPattern = '/\b(Cast|Product)\s+analysis(?:\s*\([^)]*\))?\s*:\s*(.*?)'
        . '(?=\s*(?:Cast|Product)\s+analysis\b|\s*(?:Lot\s|Longitudinal tensile\b)|$)/iu';
    $pairPattern = "([A-Za-z]+(?:\\([^)]*\\))?)\\s*($num)";
    if (!preg_match_all($sectionPattern, py_str($testResults), $sections, PREG_SET_ORDER)) {
        return $analyses;
    }
    foreach ($sections as $section) {
        $analysisType = strtolower($section[1]);
        foreach (explode(',', $section[2]) as $pair) {
            $candidate = rtrim(py_strip($pair), '.;');
            if (!full_match($pairPattern, $candidate, $match)) {
                continue;
            }
            $element = mb_strtolower(preg_replace('/\([^)]*\)/u', '', $match[1]));
            if (isset(CHEMICAL_ELEMENT_FIELDS[$element])) {
                $analyses[$analysisType][CHEMICAL_ELEMENT_FIELDS[$element]] = $match[2];
            }
        }
    }
    return $analyses;
}

// ---------------------------------------------------------------- similarity & filtering

function rank_similar_materials($source, $candidates, $limit = 10)
{
    $ranked = [];
    foreach ($candidates as $candidate) {
        if ((string) row_value($candidate, 'id') === (string) row_value($source, 'id')) {
            continue;
        }
        $differences = [];
        foreach (MECHANICAL_SIMILARITY_FIELDS as $item) {
            list($field, $label) = $item;
            $sourceValue = get_representative_value(row_value($source, $field), $field);
            $candidateValue = get_representative_value(row_value($candidate, $field), $field);
            if ($sourceValue === null || $candidateValue === null) {
                continue;
            }
            $difference = abs($sourceValue - $candidateValue);
            $denominator = max(abs($sourceValue), abs($candidateValue), 1.0);
            $differences[] = [
                'field' => $field,
                'label' => $label,
                'source_value' => row_value($source, $field),
                'candidate_value' => row_value($candidate, $field),
                'difference_percent' => $difference / $denominator * 100,
            ];
        }
        if (count($differences) < 2) {
            continue;
        }
        $average = array_sum(array_column($differences, 'difference_percent')) / count($differences);
        $sourceType = row_value($source, 'material_type');
        $sameType = py_str($sourceType) !== ''
            && mb_strtolower(py_str($sourceType)) === mb_strtolower(py_str(row_value($candidate, 'material_type')));
        $ranked[] = [
            'material' => $candidate,
            'property_differences' => $differences,
            'average_difference' => $average,
            'same_type' => $sameType,
        ];
    }

    stable_usort($ranked, function ($a, $b) {
        if ($a['average_difference'] != $b['average_difference']) {
            return $a['average_difference'] < $b['average_difference'] ? -1 : 1;
        }
        $countCompare = count($b['property_differences']) - count($a['property_differences']);
        if ($countCompare !== 0) {
            return $countCompare;
        }
        if ($a['same_type'] !== $b['same_type']) {
            return $a['same_type'] ? -1 : 1;
        }
        return strcmp(
            mb_strtolower(py_str(row_value($a['material'], 'material_code'))),
            mb_strtolower(py_str(row_value($b['material'], 'material_code')))
        );
    });
    return array_slice($ranked, 0, $limit);
}

function matches_numeric_limits($limits, $sourceValue, $requestedMin, $requestedMax, $tolerance)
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

function matches_property_ranges($row, $propertyRanges)
{
    $analyses = parse_chemical_analyses(row_value($row, 'test_results'));
    $rangeNames = property_range_field_names();
    foreach ((array) $propertyRanges as $field => $bounds) {
        if (!in_array($field, $rangeNames, true)) {
            continue;
        }
        $requestedMin = $bounds[0];
        $requestedMax = $bounds[1];
        $tolerance = count($bounds) > 2 ? $bounds[2] : 0.0;
        $standardValue = row_value($row, $field);
        $standardMatches = matches_numeric_limits(
            get_numeric_limits($standardValue, $field),
            $standardValue,
            $requestedMin,
            $requestedMax,
            $tolerance
        );
        $analysisMatches = false;
        foreach ([$analyses['cast'], $analyses['product']] as $analysis) {
            if (!isset($analysis[$field])) {
                continue;
            }
            if (matches_numeric_limits(get_numeric_limits($analysis[$field], $field), $analysis[$field], $requestedMin, $requestedMax, $tolerance)) {
                $analysisMatches = true;
                break;
            }
        }
        if (!$standardMatches && !$analysisMatches) {
            return false;
        }
    }
    return true;
}

function stable_usort(array &$items, callable $compare)
{
    $index = 0;
    foreach ($items as &$item) {
        $item = [$index++, $item];
    }
    unset($item);
    usort($items, function ($a, $b) use ($compare) {
        $result = $compare($a[1], $b[1]);
        return $result !== 0 ? $result : $a[0] - $b[0];
    });
    foreach ($items as &$item) {
        $item = $item[1];
    }
    unset($item);
}

// SQLite "ORDER BY material_code COLLATE NOCASE": ASCII case-insensitive, then byte order.
function sort_by_material_code(array &$rows)
{
    stable_usort($rows, function ($a, $b) {
        return strcmp(strtolower(py_str(row_value($a, 'material_code'))), strtolower(py_str(row_value($b, 'material_code'))));
    });
}

function normalize_row(array $row)
{
    if (isset($row['id'])) {
        $row['id'] = (int) $row['id'];
    }
    return $row;
}

// ---------------------------------------------------------------- database access

function fetch_materials($query = '', $standard = '', $materialType = '', $propertyFilters = [], $propertyRanges = [])
{
    $filters = [];
    $values = [];
    $col = function ($name) {
        return quote_ident($name);
    };
    if ($query !== '') {
        $like = '%' . $query . '%';
        $searchFields = array_merge(['material_code', 'material_name', 'standard', 'description', 'test_results'], CHEMICAL_FIELDS);
        $conditions = [];
        foreach ($searchFields as $field) {
            $conditions[] = $col($field) . ' LIKE ?';
            $values[] = $like;
        }
        $filters[] = '(' . implode(' OR ', $conditions) . ')';
    }
    if ($standard !== '') {
        $filters[] = $col('standard') . ' LIKE ?';
        $values[] = '%' . $standard . '%';
    }
    if ($materialType !== '') {
        $filters[] = $col('material_type') . ' = ?';
        $values[] = $materialType;
    }
    $allowed = property_filter_field_names();
    foreach ((array) $propertyFilters as $field => $value) {
        if (in_array($field, $allowed, true) && $value !== '' && $value !== null) {
            $filters[] = $col($field) . ' LIKE ?';
            $values[] = '%' . $value . '%';
        }
    }

    $sql = 'SELECT * FROM ' . quote_ident(table_name());
    if ($filters) {
        $sql .= ' WHERE ' . implode(' AND ', $filters);
    }
    $sql .= ' ORDER BY ' . $col('material_code');
    $statement = db()->prepare($sql);
    $statement->execute($values);

    $rows = [];
    foreach ($statement->fetchAll() as $row) {
        $row = normalize_row($row);
        if (matches_property_ranges($row, $propertyRanges)) {
            $rows[] = $row;
        }
    }
    sort_by_material_code($rows);
    return $rows;
}

function fetch_materials_by_ids(array $materialIds)
{
    if (!$materialIds) {
        return [];
    }
    $placeholders = implode(', ', array_fill(0, count($materialIds), '?'));
    $statement = db()->prepare('SELECT * FROM ' . quote_ident(table_name()) . ' WHERE ' . quote_ident('id') . " IN ($placeholders)");
    $statement->execute(array_values($materialIds));
    $byId = [];
    foreach ($statement->fetchAll() as $row) {
        $row = normalize_row($row);
        $byId[$row['id']] = $row;
    }
    $ordered = [];
    foreach ($materialIds as $id) {
        if (isset($byId[$id])) {
            $ordered[] = $byId[$id];
        }
    }
    return $ordered;
}

function fetch_standards()
{
    $statement = db()->query(
        'SELECT ' . quote_ident('standard') . ' FROM ' . quote_ident(table_name())
        . ' WHERE ' . quote_ident('standard') . " IS NOT NULL AND " . quote_ident('standard') . " != ''"
    );
    $standards = array_values(array_unique(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN))));
    usort($standards, 'strcmp');
    return $standards;
}

function insert_material(array $data)
{
    $columns = implode(', ', array_map('quote_ident', MATERIAL_INSERT_FIELDS));
    $placeholders = implode(', ', array_fill(0, count(MATERIAL_INSERT_FIELDS), '?'));
    $values = [];
    foreach (MATERIAL_INSERT_FIELDS as $field) {
        $values[] = $data[$field];
    }
    $statement = db()->prepare('INSERT INTO ' . quote_ident(table_name()) . " ($columns) VALUES ($placeholders)");
    $statement->execute($values);
}

function delete_material_record($materialId)
{
    $statement = db()->prepare('DELETE FROM ' . quote_ident(table_name()) . ' WHERE ' . quote_ident('id') . ' = ?');
    $statement->execute([$materialId]);
    return $statement->rowCount() > 0;
}

function existing_columns()
{
    if (db_is_sqlite()) {
        $rows = db()->query('PRAGMA table_info(' . quote_ident(table_name()) . ')')->fetchAll();
        return array_column($rows, 'name');
    }
    $rows = db()->query('SHOW COLUMNS FROM ' . quote_ident(table_name()))->fetchAll();
    return array_column($rows, 'Field');
}

// Programmatically add a column if it does not exist. Throws InvalidArgumentException like Python's ValueError.
function ensure_extra_column($columnName, $columnType = 'TEXT')
{
    $columnType = strtoupper($columnType);
    $mysqlTypes = ['TEXT' => 'TEXT NULL', 'INTEGER' => 'INT NULL', 'REAL' => 'DOUBLE NULL', 'NUMERIC' => 'DOUBLE NULL'];
    if (!isset($mysqlTypes[$columnType])) {
        throw new InvalidArgumentException('Unsupported column type');
    }
    if (!preg_match('/^[\p{L}\p{N}]+$/u', str_replace('_', '', $columnName))) {
        throw new InvalidArgumentException('Invalid column name');
    }
    if (!in_array($columnName, existing_columns(), true)) {
        $definition = db_is_sqlite() ? $columnType : $mysqlTypes[$columnType];
        db()->exec('ALTER TABLE ' . quote_ident(table_name()) . ' ADD COLUMN ' . quote_ident($columnName) . ' ' . $definition);
    }
}

// ---------------------------------------------------------------- search page context

// Python float(text) for user-typed min/max. Returns [ok, value].
function parse_py_float($text)
{
    $clean = str_replace('_', '', py_strip($text));
    if (preg_match('/^[+-]?(inf|infinity)$/i', $clean)) {
        return [true, $clean[0] === '-' ? -INF : INF];
    }
    if (preg_match('/^[+-]?nan$/i', $clean)) {
        return [true, NAN];
    }
    if (preg_match('/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:e[+-]?\d+)?$/i', $clean)) {
        return [true, (float) $clean];
    }
    return [false, null];
}

function get_search_context()
{
    $q = get_arg('q');
    $standard = get_arg('standard');
    $materialType = get_arg('material_type');
    $propertyFilters = [];
    $propertyInputValues = [];
    $propertyRanges = [];
    $propertyRangeValues = [];
    $rangeFieldNames = property_range_field_names();
    $rangeErrors = [];

    foreach (PROPERTY_FILTER_FIELDS as $item) {
        $field = $item[0];
        $value = get_arg($field);
        $legacyRangeText = get_arg($field . '_range');
        $minimumText = get_arg($field . '_min');
        $maximumText = get_arg($field . '_max');
        $hasLegacyBounds = $minimumText !== '' || $maximumText !== '';

        if (in_array($field, $rangeFieldNames, true) && !$hasLegacyBounds) {
            $rangeText = $legacyRangeText !== '' ? $legacyRangeText : $value;
            if ($rangeText !== '') {
                $requested = parse_requested_range($rangeText);
                if ($requested !== null) {
                    $propertyRanges[$field] = [$requested[0], $requested[1], get_range_tolerance($rangeText)];
                    $propertyRangeValues[$field] = $rangeText;
                    $propertyInputValues[$field] = $rangeText;
                    if ($legacyRangeText !== '' && $value !== '' && $value !== $legacyRangeText) {
                        $propertyFilters[$field] = $value;
                    }
                    continue;
                }
                if ($legacyRangeText !== '') {
                    $rangeErrors[] = "$field: กรุณากรอกช่วงค่า เช่น 0.06-0.14 หรือค่าเดี่ยว";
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

    $propertyField = get_arg('property_field');
    $propertyValue = get_arg('property_value');
    if ($propertyValue !== '') {
        if (!in_array($propertyField, property_filter_field_names(), true)) {
            flash('กรุณาเลือกคุณสมบัติวัสดุที่ต้องการค้นหา', 'error');
        } else {
            $propertyFilters[$propertyField] = $propertyValue;
            $propertyInputValues[$propertyField] = $propertyValue;
        }
    }

    foreach (property_range_fields() as $item) {
        $field = $item[0];
        if (isset($propertyRanges[$field])) {
            continue;
        }
        $minimumText = get_arg($field . '_min');
        $maximumText = get_arg($field . '_max');
        $minimum = -INF;
        $maximum = INF;
        if ($minimumText !== '') {
            list($ok, $parsed) = parse_py_float($minimumText);
            if (!$ok) {
                $rangeErrors[] = "$field: กรุณากรอก min/max เป็นตัวเลข";
                continue;
            }
            $minimum = $parsed;
        }
        if ($maximumText !== '') {
            list($ok, $parsed) = parse_py_float($maximumText);
            if (!$ok) {
                $rangeErrors[] = "$field: กรุณากรอก min/max เป็นตัวเลข";
                continue;
            }
            $maximum = $parsed;
        }
        if (($minimumText !== '' && !is_finite($minimum)) || ($maximumText !== '' && !is_finite($maximum))) {
            $rangeErrors[] = "$field: min/max ต้องเป็นค่าตัวเลขที่ถูกต้อง";
            continue;
        }
        if ($minimum > $maximum) {
            $rangeErrors[] = "$field: ค่า min ต้องไม่มากกว่า max";
            continue;
        }
        if ($minimumText !== '' || $maximumText !== '') {
            $precisionValue = $maximumText !== '' ? $maximumText : $minimumText;
            $propertyRanges[$field] = [$minimum, $maximum, get_range_tolerance($precisionValue)];
            if ($minimumText !== '' && $maximumText !== '') {
                $propertyRangeValues[$field] = "$minimumText-$maximumText";
            } elseif ($minimumText !== '') {
                $propertyRangeValues[$field] = ">=$minimumText";
            } else {
                $propertyRangeValues[$field] = "<=$maximumText";
            }
            if (!isset($propertyInputValues[$field])) {
                $propertyInputValues[$field] = $propertyRangeValues[$field];
            }
        }
    }
    foreach ($rangeErrors as $message) {
        flash($message, 'error');
    }

    $filteredRows = fetch_materials($q, $standard, $materialType, $propertyFilters, $propertyRanges);
    $standards = fetch_standards();

    $totalMaterials = count($filteredRows);
    $totalPages = max(1, intdiv($totalMaterials + MATERIALS_PER_PAGE - 1, MATERIALS_PER_PAGE));
    $page = int_arg($_GET, 'page');
    $page = $page ? $page : 1;
    $page = min(max($page, 1), $totalPages);
    $start = ($page - 1) * MATERIALS_PER_PAGE;
    $rows = array_slice($filteredRows, $start, MATERIALS_PER_PAGE);

    $selectedId = int_arg($_GET, 'selected');
    $selected = $rows ? $rows[0] : null;
    if ($selectedId !== null) {
        foreach ($rows as $row) {
            if ($row['id'] === $selectedId) {
                $selected = $row;
                break;
            }
        }
    }

    $searchFilters = $propertyInputValues;
    foreach (property_range_fields() as $item) {
        foreach (['min', 'max'] as $bound) {
            $key = $item[0] . '_' . $bound;
            if (get_arg($key) !== '') {
                $searchFilters[$key] = get_arg($key);
            }
        }
    }

    return [
        'materials' => $rows,
        'total_materials' => $totalMaterials,
        'page' => $page,
        'total_pages' => $totalPages,
        'first_result' => $totalMaterials ? $start + 1 : 0,
        'last_result' => $start + count($rows),
        'selected' => $selected,
        'q' => $q,
        'standards' => $standards,
        'chosen_standard' => $standard,
        'chosen_type' => $materialType,
        'property_filters' => $propertyFilters,
        'property_input_values' => $propertyInputValues,
        'property_ranges' => $propertyRanges,
        'property_range_values' => $propertyRangeValues,
        'search_filters' => $searchFilters,
        'property_filter_fields' => PROPERTY_FILTER_FIELDS,
        'property_range_fields' => property_range_fields(),
        'property_range_field_names' => property_range_field_names(),
        'analysis_values' => parse_chemical_analyses($selected ? row_value($selected, 'test_results') : ''),
    ];
}
