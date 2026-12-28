<?php

/**
 * Generic system settings helpers.
 * Backed by the `settings` key/value table created in config/db.php.
 */

$GLOBALS['SETTINGS_CACHE'] = null;

function getSystemSettings() {
    global $conn, $SETTINGS_CACHE;
    if (is_array($SETTINGS_CACHE)) {
        return $SETTINGS_CACHE;
    }
    $SETTINGS_CACHE = [];
    if (!empty($conn)) {
        $res = $conn->query("SELECT setting_key, setting_value FROM settings");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $SETTINGS_CACHE[$row['setting_key']] = $row['setting_value'];
            }
        }
    }
    return $SETTINGS_CACHE;
}

function getSetting($key, $default = null) {
    $all = getSystemSettings();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function saveSetting($conn, $key, $value) {
    global $SETTINGS_CACHE;
    $SETTINGS_CACHE = null;
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    if ($stmt) {
        $stmt->bind_param("ss", $key, $value);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Brand (multi-tenant) helpers.
 */
function getCurrentBrandId() {
    if (isParishUser()) return 0;
    return isset($_SESSION['brand_id']) ? (int)$_SESSION['brand_id'] : 0;
}

function setCurrentBrandId($brand_id) {
    if (isParishUser()) return;
    $_SESSION['brand_id'] = (int)$brand_id;
}

function getInsertBrandId($conn) {
    $brand_id = getCurrentBrandId();
    if ($brand_id > 0) return $brand_id;
    $res = $conn->query("SELECT id FROM brands ORDER BY id ASC LIMIT 1");
    return ($res && ($row = $res->fetch_assoc())) ? (int)$row['id'] : 0;
}

function ensureCurrentBrand($conn) {
    if (isParishUser()) return 0;
    $brand_id = getCurrentBrandId();
    if ($brand_id > 0) {
        $stmt = $conn->prepare("SELECT id FROM brands WHERE id = ?");
        $stmt->bind_param("i", $brand_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $stmt->close();
        if ($res && $res->num_rows > 0) return $brand_id;
    }
    $res = $conn->query("SELECT id FROM brands ORDER BY id ASC LIMIT 1");
    if ($res && $row = $res->fetch_assoc()) {
        setCurrentBrandId((int)$row['id']);
        return (int)$row['id'];
    }
    $name = systemName();
    $tag = systemTagline();
    $color = getSetting('primary_color', '#008000');
    $logo = getSetting('logo_path', 'images/logo.png');
    $stmt = $conn->prepare("INSERT INTO brands (name, tagline, primary_color, logo_path) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $tag, $color, $logo);
    $stmt->execute();
    $new_id = $conn->insert_id;
    $stmt->close();
    setCurrentBrandId($new_id);
    return $new_id;
}

function getBrandById($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM brands WHERE id = ?");
    if (!$stmt) return null;
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $stmt->close();
    return ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
}

function getAllBrands($conn) {
    $res = $conn->query("SELECT * FROM brands ORDER BY name ASC");
    $brands = [];
    if ($res) { while ($row = $res->fetch_assoc()) $brands[] = $row; }
    return $brands;
}

function createBrand($conn, $name, $tagline = '', $color = '#008000', $logo = 'images/logo.png') {
    $stmt = $conn->prepare("INSERT INTO brands (name, tagline, primary_color, logo_path) VALUES (?, ?, ?, ?)");
    if (!$stmt) return 0;
    $stmt->bind_param("ssss", $name, $tagline, $color, $logo);
    $stmt->execute();
    $id = $conn->insert_id;
    $stmt->close();
    return $id;
}

function updateBrand($conn, $id, $name, $tagline = '', $color = '#008000', $logo = 'images/logo.png') {
    $stmt = $conn->prepare("UPDATE brands SET name=?, tagline=?, primary_color=?, logo_path=? WHERE id=?");
    if (!$stmt) return false;
    $stmt->bind_param("ssssi", $name, $tagline, $color, $logo, $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function deleteBrand($conn, $id) {
    $id = (int)$id;
    $conn->query("UPDATE scholars SET brand_id = NULL WHERE brand_id = $id");
    $conn->query("UPDATE renewals SET brand_id = NULL WHERE brand_id = $id");
    $conn->query("UPDATE monitoring SET brand_id = NULL WHERE brand_id = $id");
    $conn->query("UPDATE tuitions SET brand_id = NULL WHERE brand_id = $id");
    $conn->query("UPDATE scholar_types SET brand_id = NULL WHERE brand_id = $id");
    $stmt = $conn->prepare("DELETE FROM brands WHERE id = ?");
    if (!$stmt) return false;
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getBrandSettings($conn = null) {
    global $conn;
    if (!$conn) $conn = $GLOBALS['conn'] ?? null;
    $brand_id = getCurrentBrandId();
    if ($brand_id > 0 && $conn) {
        $brand = getBrandById($conn, $brand_id);
        if ($brand) return $brand;
    }
    return null;
}

function isParishUser() {
    return (($_SESSION['user_type'] ?? '') === 'parish');
}

function getParishBrand($conn) {
    $res = $conn->query("SELECT * FROM brands ORDER BY id ASC LIMIT 1");
    return ($res && ($brand = $res->fetch_assoc())) ? $brand : null;
}

function systemName() {
    global $conn;
    if (isParishUser()) {
        $brand = getParishBrand($conn);
        return $brand ? $brand['name'] : getSetting('system_name', 'Providence');
    }
    $brand = getBrandSettings($conn);
    return $brand ? $brand['name'] : getSetting('system_name', 'Providence');
}

function systemTagline() {
    global $conn;
    if (isParishUser()) {
        $brand = getParishBrand($conn);
        return $brand ? $brand['tagline'] : getSetting('system_tagline', 'Scholarship System');
    }
    $brand = getBrandSettings($conn);
    return $brand ? $brand['tagline'] : getSetting('system_tagline', 'Scholarship System');
}

function systemFullName() {
    $name = systemName();
    $tag = systemTagline();
    return $tag !== '' ? trim($name . ' ' . $tag) : $name;
}

function systemLogoPath() {
    global $conn;
    if (isParishUser()) {
        $brand = getParishBrand($conn);
        return $brand ? $brand['logo_path'] : getSetting('logo_path', 'images/logo.png');
    }
    $brand = getBrandSettings($conn);
    return $brand ? $brand['logo_path'] : getSetting('logo_path', 'images/logo.png');
}

function systemLogoAlt() {
    return systemName() . ' Logo';
}

function currentUserAvatarPath() {
    global $conn;
    $fallback = systemLogoPath();
    $uname = isset($_SESSION['username']) ? trim((string)$_SESSION['username']) : '';
    if ($conn && $uname !== '') {
        $table = (function_exists('isParishUser') && isParishUser()) ? 'parish_users' : 'program_officers';
        $stmt = $conn->prepare("SELECT profile_pic FROM {$table} WHERE username = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $uname);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            if ($row && !empty($row['profile_pic'])) {
                return $row['profile_pic'];
            }
        }
    }
    return $fallback;
}

function systemFooter() {
    $footer = getSetting('footer_text', '');
    if (trim($footer) !== '') {
        return $footer;
    }
    return '&copy; ' . date('Y') . ' ' . htmlspecialchars(systemFullName());
}

function systemThemeColor() {
    global $conn;
    if (isParishUser()) {
        $brand = getParishBrand($conn);
        return $brand ? $brand['primary_color'] : getSetting('primary_color', '#1b5e20');
    }
    $brand = getBrandSettings($conn);
    return $brand ? $brand['primary_color'] : getSetting('primary_color', '#1b5e20');
}

function hexToRgba($hex, $alpha) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return $hex;
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return sprintf('rgba(%d, %d, %d, %s)', $r, $g, $b, $alpha);
}

function shadeColor($hex, $percent) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return $hex;
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $amt = abs($percent) / 100;
    if ($percent >= 0) {
        $r = (int)round($r + (255 - $r) * $amt);
        $g = (int)round($g + (255 - $g) * $amt);
        $b = (int)round($b + (255 - $b) * $amt);
    } else {
        $r = (int)round($r * (1 - $amt));
        $g = (int)round($g * (1 - $amt));
        $b = (int)round($b * (1 - $amt));
    }
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

function hexToHsl($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return [125, 50, 30];
    }
    $r = hexdec(substr($hex, 0, 2)) / 255;
    $g = hexdec(substr($hex, 2, 2)) / 255;
    $b = hexdec(substr($hex, 4, 2)) / 255;
    $max = max($r, $g, $b);
    $min = min($r, $g, $b);
    $l = ($max + $min) / 2;
    if ($max == $min) {
        $h = 0;
        $s = 0;
    } else {
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        if ($max == $r) {
            $h = (($g - $b) / $d) + ($g < $b ? 6 : 0);
        } elseif ($max == $g) {
            $h = (($b - $r) / $d) + 2;
        } else {
            $h = (($r - $g) / $d) + 4;
        }
        $h /= 6;
    }
    return [$h * 360, $s * 100, $l * 100];
}

function hslToHex($h, $s, $l) {
    $h = fmod($h, 360);
    if ($h < 0) $h += 360;
    $s /= 100;
    $l /= 100;
    $c = (1 - abs(2 * $l - 1)) * $s;
    $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
    $m = $l - $c / 2;
    if ($h < 60) { $r = $c; $g = $x; $b = 0; }
    elseif ($h < 120) { $r = $x; $g = $c; $b = 0; }
    elseif ($h < 180) { $r = 0; $g = $c; $b = $x; }
    elseif ($h < 240) { $r = 0; $g = $x; $b = $c; }
    elseif ($h < 300) { $r = $x; $g = 0; $b = $c; }
    else { $r = $c; $g = 0; $b = $x; }
    return sprintf('#%02x%02x%02x', (int)round(($r + $m) * 255), (int)round(($g + $m) * 255), (int)round(($b + $m) * 255));
}

function shadeLightness($hex, $delta) {
    list($h, $s, $l) = hexToHsl($hex);
    $l = max(0, min(100, $l + $delta));
    return hslToHex($h, $s, $l);
}

function systemThemeCss() {
    $p = systemThemeColor();
    $accent = shadeLightness($p, 15);
    return '<style>:root{'
        . '--primary:' . $p . ';'
        . '--primary-dark:' . shadeLightness($p, -12) . ';'
        . '--primary-darker:' . shadeLightness($p, -22) . ';'
        . '--primary-light:' . shadeLightness($p, 8) . ';'
        . '--primary-lighter:' . shadeLightness($p, 16) . ';'
        . '--accent:' . $accent . ';'
        . '--accent-dark:' . shadeLightness($accent, -8) . ';'
        . '--sidebar-border:' . hexToRgba($p, 0.4) . ';'
        . '--login-border:' . hexToRgba($accent, 0.55) . ';'
        . '--accent-soft:' . hexToRgba($accent, 0.22) . ';'
        . '--accent-glow:' . hexToRgba($accent, 0.3) . ';'
        . '}</style>';
}

/**
 * Default parish list, used to seed the `parishes` table and as a fallback.
 */
function getDefaultParishes() {
    return [
        'Santo Niño Shrine - Kabankalan',
        'Sacred Heart of Jesus - Sipalay',
        'Our Lady of Most Holy Rosary - Aguisan',
        'Our Lady of Lourdes - Candoni',
        'St. Paul Apostle - Cauayan',
        'San Fabian - Guilungan',
        'Immaculate Concepcion - Dancalan',
        'St. Michael Archangel - Hinoba-an',
        'St. Joseph Husband of Mary - Inayauan',
        'Immaculate Concepcion - Narra',
        'San Isidro Labrador - Magallon',
        'Our Lady of Salvacion - Cabacungan',
        'San Nicolas de Tolentino Parish - Isabela',
        'San Blas Parish - Payao',
        'St. John the Baptist - Ilog',
        'St Joseph the Worker - Mina',
        'Our Lady of Candles - Oringao',
        'St. John the Baptist - Sonedco',
        'San Ramon Nonato - Su-ay',
        'St. Joseph Husband of Mary Chaplainch - Tabugon',
        'San Antonio Abad - Bantayan',
        'St. Vincent Ferrer Parish - Binicuil',
        'San Isidro Labrador - Salong',
        'St. Therese of Child Jesus',
        'San Lorenzo Ruiz - Tapi',
        'San Isidro Labrador - Binalbagan',
        'Our Lady of Snows - Himamaylan',
        'Shrine of St. Vincent Ferrer - La castellana',
        'Our Lady of Sorrows - Bacuyangan',
        'St. Francis Borgia - Isio',
        'Our Lady of Candles Chaplaincy - Culipapa',
        'St. Joseph Husband of Mary - Tinongan',
        'Christ the King - Magballo',
    ];
}

/**
 * Parish options for dropdowns: from the `parishes` table (managed via
 * Parish Management), falling back to the default list when empty.
 */
function getParishOptions($conn) {
    $list = [];
    $res = $conn->query("SELECT name FROM parishes WHERE TRIM(name) != '' ORDER BY name ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $list[] = $row['name'];
        }
    }
    $res2 = $conn->query("SELECT DISTINCT parish_name AS name FROM parish_users WHERE TRIM(parish_name) != '' AND parish_name NOT IN (SELECT name FROM parishes) ORDER BY parish_name ASC");
    if ($res2) {
        while ($row = $res2->fetch_assoc()) {
            $list[] = $row['name'];
        }
    }
    sort($list, SORT_STRING);
    if (empty($list)) {
        $list = getDefaultParishes();
    }
    return $list;
}

/**
 * Parish-level participation values for the monitoring Formation and Meeting
 * fields. Returns the options plus the badge class used to render them.
 */
function getMonitoringParticipationOptions() {
    return [
        'Attended' => 'status-active',
        'Excused' => 'status-planned',
        'Absent' => 'status-dropped',
    ];
}

/**
 * Returns [minYear, maxYear] covering the data present plus a small buffer,
 * so year selectors never rely on hardcoded ranges.
 */
function getScholarYearRange($conn) {
    $min = null;
    $max = null;
    $brand_id = getCurrentBrandId();

    $sql = "SELECT MIN(year) AS mn, MAX(year) AS mx FROM scholars";
    if ($brand_id > 0) $sql .= " WHERE brand_id = $brand_id";
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        if (!empty($row['mn'])) $min = (int)$row['mn'];
        if (!empty($row['mx'])) $max = (int)$row['mx'];
    }

    $sql2 = "SELECT MIN(year) AS mn, MAX(year) AS mx FROM scholar_types";
    if ($brand_id > 0) $sql2 .= " WHERE brand_id = $brand_id";
    $res = $conn->query($sql2);
    if ($res && $row = $res->fetch_assoc()) {
        if ($min === null && !empty($row['mn'])) $min = (int)$row['mn'];
        if ($max === null && !empty($row['mx'])) $max = (int)$row['mx'];
        if ($min !== null && !empty($row['mn']) && (int)$row['mn'] < $min) $min = (int)$row['mn'];
        if ($max !== null && !empty($row['mx']) && (int)$row['mx'] > $max) $max = (int)$row['mx'];
    }
    $cur = (int)date('Y');
    if ($min === null) $min = $cur - 1;
    if ($max === null) $max = $cur + 1;
    if ($max < $min) $max = $min;
    return [$min, $max];
}

/**
 * Academic year range for every year selector. Configurable from
 * System Settings via `academic_year_start` / `academic_year_end`.
 * When unset, it is derived from the years present in the data with a
 * small buffer so a fresh install still shows a usable dropdown.
 */
function getAcademicYearRange() {
    global $conn;
    $start = (int)getSetting('academic_year_start', 0);
    $end   = (int)getSetting('academic_year_end', 0);
    $cur   = (int)date('Y');

    if ($start > 0 && $end > 0 && $end >= $start) {
        return range($start, $end);
    }

    list($dataMin, $dataMax) = getScholarYearRange($conn);
    if ($start <= 0) $start = min($dataMin, $cur - 1);
    if ($end <= 0)   $end   = max($dataMax, $cur + 4);
    if ($end < $start) $end = $start;
    return range($start, $end);
}

/**
 * Scholar-type colors are no longer hardcoded per program name; a stable
 * color is assigned from this palette based on the (sorted) list of names.
 */
function getScholarTypeColorPalette() {
    return ['#8b5cf6', '#ec4899', '#14b8a6', '#f59e0b', '#3b82f6', '#ef4444', '#10b981', '#6366f1', '#f97316', '#0ea5e9'];
}

function getScholarTypeColorMap(array $names) {
    $palette = getScholarTypeColorPalette();
    $count = count($palette);
    $sorted = array_values($names);
    sort($sorted, SORT_STRING);
    $map = [];
    foreach ($sorted as $i => $name) {
        $map[$name] = $palette[$i % $count];
    }
    return $map;
}

/**
 * Colors for the scholars-by-status chart. Well-known lifecycle statuses keep
 * their customary colors; anything else gets a stable palette color so custom
 * statuses work without code changes.
 */
function getStatusColorMap(array $statuses) {
    $known = [
        'Active'    => '#22c55e',
        'New'       => '#0ea5e9',
        'Inactive'  => '#f59e0b',
        'Graduated' => '#3b82f6',
        'Dropped'   => '#ef4444',
    ];
    $palette = getScholarTypeColorPalette();
    $count = count($palette);
    $sorted = array_values($statuses);
    sort($sorted, SORT_STRING);
    $map = [];
    $i = 0;
    foreach ($sorted as $name) {
        if (isset($known[$name])) { $map[$name] = $known[$name]; continue; }
        $map[$name] = $palette[$i % $count];
        $i++;
    }
    return $map;
}


