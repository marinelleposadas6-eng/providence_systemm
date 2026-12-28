<?php
// 127.0.0.1, not "localhost": MariaDB listens on IPv4 only and this machine's
// resolver stalls ~2s on "localhost" (tries ::1 first, hosts entry is commented out).
$host = "127.0.0.1";
$user = "root";
$pass = "";
$db   = "providence_system";

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->query("CREATE DATABASE IF NOT EXISTS `$db`");
$conn->select_db($db);
$conn->set_charset('utf8mb4');

require_once __DIR__ . '/settings_functions.php';

$conn->query("SET FOREIGN_KEY_CHECKS = 0");

try {
$fix_scholars = false;
$res = $conn->query("SHOW TABLES LIKE 'scholars'");
if (!$res || $res->num_rows == 0) { $fix_scholars = true; }
else { $col = $conn->query("SHOW COLUMNS FROM scholars LIKE 'birthday'"); if (!$col || $col->num_rows == 0) $fix_scholars = true; }
if ($fix_scholars) {
    $conn->query("DROP TABLE IF EXISTS scholars");
    $conn->query("CREATE TABLE scholars (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        age INT NOT NULL,
        gender ENUM('Male','Female','Other') NOT NULL,
        contact VARCHAR(50),
        address TEXT,
        school VARCHAR(150) NOT NULL,
        program VARCHAR(150),
        scholar_type VARCHAR(100),
        year_level VARCHAR(50) NOT NULL,
    gpa DECIMAL(4,2),
    status VARCHAR(50) NOT NULL DEFAULT 'Active',
    parish VARCHAR(150),
    birthday DATE,
    guardian_name VARCHAR(150),
    email VARCHAR(150),
    remarks TEXT,
    photo VARCHAR(500),
    year INT NOT NULL,
    semester VARCHAR(50) DEFAULT '1st Semester',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    $col = $conn->query("SHOW COLUMNS FROM scholars LIKE 'scholar_type'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE scholars ADD COLUMN scholar_type VARCHAR(100) AFTER program");
        $conn->query("UPDATE scholars SET scholar_type = status WHERE status IN ('AY Foundation','Individual','Providence')");
    }
    $col = $conn->query("SHOW COLUMNS FROM scholars LIKE 'semester'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE scholars ADD COLUMN semester VARCHAR(50) DEFAULT '1st Semester'");
    }
}

// Programs are data-driven (scholar_types). The old `status` ENUM baked three
// program names into the schema, so convert it to a plain VARCHAR. Existing
// rows keep their values and the legacy program values were already copied to
// `scholar_type` above.
$st_col = $conn->query("SHOW COLUMNS FROM scholars LIKE 'status'");
if ($st_col && ($st_row = $st_col->fetch_assoc())) {
    if (stripos($st_row['Type'], 'enum') !== false) {
        $conn->query("ALTER TABLE scholars MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'Active'");
    }
}

$fix_ren = false;
$res = $conn->query("SHOW TABLES LIKE 'renewals'");
if (!$res || $res->num_rows == 0) { $fix_ren = true; }
else { $col = $conn->query("SHOW COLUMNS FROM renewals LIKE 'scholar_id'"); if (!$col || $col->num_rows == 0) $fix_ren = true; }
if ($fix_ren) {
    $conn->query("DROP TABLE IF EXISTS renewals");
    $conn->query("CREATE TABLE renewals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scholar_id INT NOT NULL,
        scholar_type VARCHAR(150) DEFAULT NULL,
        school_year_from VARCHAR(50) NOT NULL,
        school_year_to VARCHAR(50) NOT NULL,
        status ENUM('Complete','Incomplete') NOT NULL DEFAULT 'Incomplete',
        remarks TEXT,
        requirements TEXT DEFAULT NULL,
        year INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    $col = $conn->query("SHOW COLUMNS FROM renewals LIKE 'scholar_type'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE renewals ADD COLUMN scholar_type VARCHAR(150) DEFAULT NULL AFTER scholar_id");
    }
    $col = $conn->query("SHOW COLUMNS FROM renewals LIKE 'requirements'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE renewals ADD COLUMN requirements TEXT DEFAULT NULL AFTER remarks");
    }
    $st_col = $conn->query("SHOW COLUMNS FROM renewals LIKE 'status'");
    if ($st_col && ($st_row = $st_col->fetch_assoc())) {
        if (stripos($st_row['Type'], 'pending') !== false || stripos($st_row['Type'], 'rejected') !== false) {
            $conn->query("UPDATE renewals SET status='Incomplete' WHERE status IN ('Pending')");
            $conn->query("UPDATE renewals SET status='Complete' WHERE status='Approved'");
            $conn->query("ALTER TABLE renewals MODIFY COLUMN status ENUM('Complete','Incomplete') NOT NULL DEFAULT 'Incomplete'");
        }
    }
}

$fix_mon = false;
$res = $conn->query("SHOW TABLES LIKE 'monitoring'");
if (!$res || $res->num_rows == 0) { $fix_mon = true; }
else { $col = $conn->query("SHOW COLUMNS FROM monitoring LIKE 'time_in'"); if (!$col || $col->num_rows == 0) $fix_mon = true; }
if ($fix_mon) {
    $conn->query("DROP TABLE IF EXISTS monitoring");
    $conn->query("CREATE TABLE monitoring (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scholar_id INT DEFAULT NULL,
        scholar_name VARCHAR(100) NOT NULL,
        parish VARCHAR(150),
        social_form VARCHAR(100),
        social_apostolate VARCHAR(100),
        formation VARCHAR(50),
        meeting VARCHAR(50),
        social_apostolate_time_in TIME,
        social_apostolate_time_out TIME,
        formation_time_in TIME,
        formation_time_out TIME,
        meeting_time_in TIME,
        meeting_time_out TIME,
        time_in TIME,
        time_out TIME,
        follow_up_date DATE,
        remarks TEXT,
        status VARCHAR(50) DEFAULT 'Active',
        year INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    $col = $conn->query("SHOW COLUMNS FROM monitoring LIKE 'social_apostolate'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE monitoring ADD COLUMN social_apostolate VARCHAR(100) AFTER social_form");
    }
    $col = $conn->query("SHOW COLUMNS FROM monitoring LIKE 'formation'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE monitoring ADD COLUMN formation VARCHAR(50) DEFAULT NULL AFTER social_apostolate");
    }
    $col = $conn->query("SHOW COLUMNS FROM monitoring LIKE 'meeting'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE monitoring ADD COLUMN meeting VARCHAR(50) DEFAULT NULL AFTER formation");
    }
    foreach ([
        'social_apostolate_time_in' => 'social_apostolate',
        'social_apostolate_time_out' => 'social_apostolate_time_in',
        'formation_time_in' => 'formation',
        'formation_time_out' => 'formation_time_in',
        'meeting_time_in' => 'meeting',
        'meeting_time_out' => 'meeting_time_in',
    ] as $mon_col => $after_col) {
        $col = $conn->query("SHOW COLUMNS FROM monitoring LIKE '$mon_col'");
        if (!$col || $col->num_rows == 0) {
            $conn->query("ALTER TABLE monitoring ADD COLUMN $mon_col TIME DEFAULT NULL AFTER $after_col");
        }
    }
}

$fix_tui = false;
$res = $conn->query("SHOW TABLES LIKE 'tuitions'");
if (!$res || $res->num_rows == 0) { $fix_tui = true; }
else { $col = $conn->query("SHOW COLUMNS FROM tuitions LIKE 'scholar_id'"); if (!$col || $col->num_rows == 0) $fix_tui = true; }
if ($fix_tui) {
    $conn->query("DROP TABLE IF EXISTS tuitions");
    $conn->query("CREATE TABLE tuitions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scholar_id INT NOT NULL,
        school_year VARCHAR(50) NOT NULL,
        semester VARCHAR(50) NOT NULL,
        tuition_fee DECIMAL(10,2) DEFAULT 0,
        miscellaneous_fee DECIMAL(10,2) DEFAULT 0,
        total_fee DECIMAL(10,2) DEFAULT 0,
        amount_paid DECIMAL(10,2) DEFAULT 0,
        balance DECIMAL(10,2) DEFAULT 0,
        payment_status ENUM('Unpaid','Partial','Paid') DEFAULT 'Unpaid',
        date_paid DATE,
        remarks TEXT,
        year INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$cb_col = $conn->query("SHOW COLUMNS FROM tuitions LIKE 'created_by'");
if (!$cb_col || $cb_col->num_rows == 0) {
    $conn->query("ALTER TABLE tuitions ADD COLUMN created_by VARCHAR(50) DEFAULT NULL AFTER year");
    $conn->query("ALTER TABLE tuitions ADD COLUMN updated_by VARCHAR(50) DEFAULT NULL AFTER created_by");
}

$pm_col = $conn->query("SHOW COLUMNS FROM tuitions LIKE 'payment_method'");
if (!$pm_col || $pm_col->num_rows == 0) {
    $conn->query("ALTER TABLE tuitions ADD COLUMN payment_method VARCHAR(20) DEFAULT 'Cash' AFTER remarks");
    $conn->query("ALTER TABLE tuitions ADD COLUMN or_number VARCHAR(50) DEFAULT NULL AFTER payment_method");
    $conn->query("ALTER TABLE tuitions ADD COLUMN check_number VARCHAR(50) DEFAULT NULL AFTER or_number");
    $conn->query("ALTER TABLE tuitions ADD COLUMN check_image VARCHAR(255) DEFAULT NULL AFTER check_number");
    $conn->query("ALTER TABLE tuitions ADD COLUMN cash_receipt_image VARCHAR(255) DEFAULT NULL AFTER check_image");
}

$res = $conn->query("SHOW TABLES LIKE 'activity_log'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        brand_id INT DEFAULT NULL,
        actor VARCHAR(50) DEFAULT NULL,
        actor_role VARCHAR(20) DEFAULT 'program_officer',
        module VARCHAR(50) NOT NULL,
        action VARCHAR(50) NOT NULL,
        details VARCHAR(255) DEFAULT NULL,
        year INT DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_brand (brand_id),
        INDEX idx_module (module),
        INDEX idx_actor (actor),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    $col = $conn->query("SHOW COLUMNS FROM activity_log LIKE 'brand_id'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE activity_log ADD COLUMN brand_id INT DEFAULT NULL AFTER id");
        $conn->query("ALTER TABLE activity_log ADD INDEX idx_brand (brand_id)");
    }
    $col = $conn->query("SHOW COLUMNS FROM activity_log LIKE 'ip_address'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE activity_log ADD COLUMN ip_address VARCHAR(45) DEFAULT NULL AFTER year");
    }
}

// Recycle bin for accidental scholar deletions. The full row plus its child
// records is stored so a deletion can be undone without restoring a whole dump.
$res = $conn->query("SHOW TABLES LIKE 'deleted_scholars'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE deleted_scholars (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scholar_id INT NOT NULL,
        brand_id INT DEFAULT NULL,
        scholar_name VARCHAR(150) NOT NULL,
        parish VARCHAR(150) DEFAULT NULL,
        deleted_by VARCHAR(50) DEFAULT NULL,
        deleted_role VARCHAR(20) DEFAULT NULL,
        deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        restored_at DATETIME DEFAULT NULL,
        restored_by VARCHAR(50) DEFAULT NULL,
        payload LONGTEXT NOT NULL,
        photo_backup VARCHAR(500) DEFAULT NULL,
        photo_original VARCHAR(500) DEFAULT NULL,
        year INT DEFAULT NULL,
        KEY idx_scholar (scholar_id),
        KEY idx_restored (restored_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function logActivity($conn, $module, $action, $details = null, $year = null, $brand_id = null) {
    $actor = isset($_SESSION['username']) ? $_SESSION['username'] : null;
    $actor_role = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : 'unknown';

    if ($brand_id === null) {
        $brand_id = getInsertBrandId($conn);
    }
    $brand_id = (int)$brand_id > 0 ? (int)$brand_id : null;

    $ip = isset($_SERVER['REMOTE_ADDR']) ? substr((string)$_SERVER['REMOTE_ADDR'], 0, 45) : null;

    $stmt = $conn->prepare("INSERT INTO activity_log (brand_id, actor, actor_role, module, action, details, year, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isssssis", $brand_id, $actor, $actor_role, $module, $action, $details, $year, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

$photoDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'scholars';
if (!is_dir($photoDir)) {
    mkdir($photoDir, 0777, true);
}

$monDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'monitoring';
if (!is_dir($monDir)) {
    mkdir($monDir, 0777, true);
}

// Program officers table
$res = $conn->query("SHOW TABLES LIKE 'program_officers'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE program_officers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) DEFAULT NULL,
        profile_pic VARCHAR(500) DEFAULT NULL,
        role ENUM('admin','officer','finance') DEFAULT 'officer',
        brand_id INT DEFAULT NULL,
        login_email VARCHAR(254) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    $conn->query("ALTER TABLE program_officers MODIFY COLUMN password VARCHAR(255) NOT NULL");
    $col = $conn->query("SHOW COLUMNS FROM program_officers LIKE 'full_name'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE program_officers ADD full_name VARCHAR(100) DEFAULT NULL");
    }
    $col = $conn->query("SHOW COLUMNS FROM program_officers LIKE 'role'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE program_officers ADD COLUMN role ENUM('admin','officer','finance') DEFAULT 'officer'");
    } else {
        $role_row = $col->fetch_assoc();
        if (stripos($role_row['Type'], 'finance') === false) {
            $conn->query("ALTER TABLE program_officers MODIFY COLUMN role ENUM('admin','officer','finance') DEFAULT 'officer'");
        }
    }
    $col = $conn->query("SHOW COLUMNS FROM program_officers LIKE 'brand_id'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE program_officers ADD COLUMN brand_id INT DEFAULT NULL");
    }
    $col = $conn->query("SHOW COLUMNS FROM program_officers LIKE 'profile_pic'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE program_officers ADD COLUMN profile_pic VARCHAR(500) DEFAULT NULL");
    }
    $col = $conn->query("SHOW COLUMNS FROM program_officers LIKE 'login_email'");
    if (!$col || $col->num_rows == 0) {
        if (!$conn->query("ALTER TABLE program_officers ADD COLUMN login_email VARCHAR(254) DEFAULT NULL")) {
            die("Unable to add program officer login email addresses.");
        }
    }
}


// Seed default accounts only if no users exist (first run)
$check = $conn->query("SELECT COUNT(*) as cnt FROM program_officers");
$needs_seed = $check && $check->fetch_assoc()['cnt'] == 0;
if ($needs_seed) {
    $hashed = password_hash('Providence123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO program_officers (username, password, full_name) VALUES ('Program Officer', ?, 'Program Officer')");
    $stmt->bind_param("s", $hashed);
    $stmt->execute();
}

// Parish users table
$res = $conn->query("SHOW TABLES LIKE 'parish_users'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE parish_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        parish_name VARCHAR(150) NOT NULL,
        full_name VARCHAR(100) DEFAULT NULL,
        profile_pic VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    $col = $conn->query("SHOW COLUMNS FROM parish_users LIKE 'full_name'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE parish_users ADD full_name VARCHAR(100) DEFAULT NULL");
    }
    $col = $conn->query("SHOW COLUMNS FROM parish_users LIKE 'profile_pic'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE parish_users ADD profile_pic VARCHAR(500) DEFAULT NULL");
    }
}

if ($needs_seed) {
    $hashed = password_hash('parish123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO parish_users (username, password, parish_name) VALUES (?, ?, ?)");
    $default_parish_users = [
        ['parish1', 'St. Francis Borgia Parish - Isio'],
        ['parish2', 'Immaculate Conception-Narra'],
        ['parish3', 'St. Paul Apostle - Cauayan'],
    ];
    foreach ($default_parish_users as $pu) {
        $uname = $pu[0];
        $parish = $pu[1];
        $pwhash = $hashed;
        $stmt->bind_param("sss", $uname, $pwhash, $parish);
        $stmt->execute();
    }
    $stmt->close();
}

$res = $conn->query("SHOW TABLES LIKE 'parishes'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE parishes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL UNIQUE,
        address TEXT,
        contact VARCHAR(50),
        coordinator VARCHAR(150) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} else {
    $col = $conn->query("SHOW COLUMNS FROM parishes LIKE 'coordinator'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE parishes ADD COLUMN coordinator VARCHAR(150) DEFAULT NULL AFTER contact");
    }
}

// Scholar types table
// Parish approval queue (used by config/pending_approvals.php)
$res = $conn->query("SHOW TABLES LIKE 'pending_changes'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE pending_changes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        parish VARCHAR(255) NOT NULL DEFAULT '',
        action VARCHAR(20) NOT NULL DEFAULT 'add',
        scholar_id INT DEFAULT NULL,
        data TEXT DEFAULT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        resolved_at DATETIME DEFAULT NULL,
        KEY idx_parish (parish),
        KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Scholar types table
$res = $conn->query("SHOW TABLES LIKE 'scholar_types'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE scholar_types (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        description TEXT,
        grant_type VARCHAR(100),
        grant_amount DECIMAL(12,2) DEFAULT 0,
        year INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$res = $conn->query("SHOW TABLES LIKE 'scholar_type_requirements'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE scholar_type_requirements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scholar_type_id INT NOT NULL,
        requirement VARCHAR(255) NOT NULL,
        category VARCHAR(100),
        FOREIGN KEY (scholar_type_id) REFERENCES scholar_types(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Scholar requirement submissions (tracks which docs each scholar submitted)
$res = $conn->query("SHOW TABLES LIKE 'scholar_requirement_submissions'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE scholar_requirement_submissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scholar_id INT NOT NULL,
        requirement VARCHAR(255) NOT NULL,
        submitted TINYINT(1) DEFAULT 0,
        submitted_at DATETIME DEFAULT NULL,
        FOREIGN KEY (scholar_id) REFERENCES scholars(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// System settings table (key/value)
$res = $conn->query("SHOW TABLES LIKE 'settings'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE settings (
        setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
        setting_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Brands table
$res = $conn->query("SHOW TABLES LIKE 'brands'");
if (!$res || $res->num_rows == 0) {
    $conn->query("CREATE TABLE brands (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        tagline VARCHAR(255) DEFAULT '',
        primary_color VARCHAR(7) DEFAULT '#1b5e20',
        logo_path VARCHAR(500) DEFAULT 'images/logo.png',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Add brand_id to data tables if missing
foreach (['scholars', 'renewals', 'monitoring', 'tuitions', 'scholar_types'] as $tbl) {
    $col = $conn->query("SHOW COLUMNS FROM $tbl LIKE 'brand_id'");
    if (!$col || $col->num_rows == 0) {
        $conn->query("ALTER TABLE $tbl ADD COLUMN brand_id INT DEFAULT NULL AFTER id");
    }
}

// Scholarship type names are unique per brand, not globally
$old_idx = $conn->query("SHOW INDEX FROM scholar_types WHERE Key_name = 'uq_type_name_year'");
if ($old_idx && $old_idx->num_rows > 0) {
    $conn->query("ALTER TABLE scholar_types DROP INDEX uq_type_name_year");
}
$idx_brand = $conn->query("SHOW INDEX FROM scholar_types WHERE Key_name = 'uq_type_name_year_brand'");
if (!$idx_brand || $idx_brand->num_rows == 0) {
    $conn->query("ALTER TABLE scholar_types ADD UNIQUE INDEX uq_type_name_year_brand (name, year, brand_id)");
}

$settings_defaults = [
    'system_name' => 'Providence',
    'system_tagline' => 'Scholarship System',
    'footer_text' => '',
    'primary_color' => '#1b5e20',
    'logo_path' => 'images/logo.png',
];
$s_stmt = $conn->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
if ($s_stmt) {
    foreach ($settings_defaults as $sk => $sv) {
        $s_stmt->bind_param("ss", $sk, $sv);
        $s_stmt->execute();
    }
    $s_stmt->close();
}

// Seed the parishes table with the default list only when empty
$res = $conn->query("SELECT COUNT(*) AS cnt FROM parishes");
$needs_parish_seed = $res && (int)$res->fetch_assoc()['cnt'] == 0;
if ($needs_parish_seed) {
    $p_stmt = $conn->prepare("INSERT IGNORE INTO parishes (name) VALUES (?)");
    if ($p_stmt) {
        foreach (getDefaultParishes() as $pn) {
            $p_stmt->bind_param("s", $pn);
            $p_stmt->execute();
        }
        $p_stmt->close();
    }
}

} finally {
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
}

// Ensure current brand is set in session
$current_brand = ensureCurrentBrand($conn);

// Migrate existing unlinked records to the current brand
$migrate_brand_id = (int)$current_brand;
if ($migrate_brand_id > 0) {
    foreach (['scholars', 'renewals', 'monitoring', 'tuitions', 'scholar_types', 'activity_log'] as $tbl) {
        $conn->query("UPDATE $tbl SET brand_id = $migrate_brand_id WHERE brand_id IS NULL");
    }
}

// Maintain a regular database backup automatically. The scheduler checks the
// configured interval and creates a dump at most once per interval.
require_once __DIR__ . '/backup_functions.php';
maybeRunScheduledBackup($conn, $db);
