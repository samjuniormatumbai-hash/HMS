<?php
/**
 * =====================================================================
 * AFYASMART INTEGRATED HOSPITAL MANAGEMENT SYSTEM (IHMS)
 * Shared Real-Time MySQL Synchronization Helper
 * File: sync_helper.php (Save to C:\xampp\htdocs\HMS\sync_helper.php)
 * Ensures all staff roles (Registration, Triage, Doctor, Lab, Pharmacy,
 * Billing, Admin) share the exact same live patient queue in real time,
 * across browser tabs, across devices, and after logout/login.
 * =====================================================================
 */

if (!function_exists('ihms_get_pdo')) {
    function ihms_get_pdo(): ?PDO {
        static $cached = false;
        static $pdoInst = null;
        if ($cached) {
            return $pdoInst;
        }
        $cached = true;
        $dbName = 'ihms_db';
        $dbUser = 'root';
        $dbPass = '';
        $hosts = [
            ['host' => '127.0.0.1', 'port' => 3306],
            ['host' => 'localhost', 'port' => 3306],
            ['host' => '127.0.0.1', 'port' => 3307],
            ['host' => '127.0.0.1', 'port' => 3308],
        ];
        foreach ($hosts as $cfg) {
            try {
                $pdo = new PDO(
                    "mysql:host={$cfg['host']};port={$cfg['port']};charset=utf8mb4",
                    $dbUser,
                    $dbPass,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 2,
                    ]
                );
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$dbName}`");
                $pdoInst = $pdo;
                return $pdoInst;
            } catch (\Throwable $e) {
                continue;
            }
        }
        return null;
    }
}

if (!function_exists('ihms_ensure_live_tables')) {
    function ihms_ensure_live_tables(?PDO $pdo): void {
        if (!$pdo) return;
        static $done = false;
        if ($done) return;
        $done = true;

        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS live_patients (
                    patient_id INT AUTO_INCREMENT PRIMARY KEY,
                    opd_number VARCHAR(30) NOT NULL UNIQUE,
                    full_name VARCHAR(120) NOT NULL,
                    gender VARCHAR(20) NOT NULL DEFAULT 'Male',
                    phone VARCHAR(30) NOT NULL DEFAULT '+254 700 000 000',
                    payment_scheme VARCHAR(60) NOT NULL DEFAULT 'Cash',
                    current_status VARCHAR(40) NOT NULL DEFAULT 'Registered',
                    bp_reading VARCHAR(30) DEFAULT '120/80 mmHg',
                    temperature VARCHAR(20) DEFAULT '36.8',
                    diagnosis TEXT NULL,
                    prescription TEXT NULL,
                    lab_notes TEXT NULL,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS live_pharmacy_stock (
                    item_code VARCHAR(30) PRIMARY KEY,
                    item_name VARCHAR(140) NOT NULL,
                    category VARCHAR(60) NOT NULL DEFAULT 'General',
                    stock_qty INT NOT NULL DEFAULT 100,
                    unit_price DECIMAL(10,2) NOT NULL DEFAULT 20.00,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS live_revenue_ledger (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    receipt_no VARCHAR(40) NOT NULL UNIQUE,
                    patient_id INT NOT NULL,
                    patient_name VARCHAR(120) NOT NULL,
                    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    payment_mode VARCHAR(40) NOT NULL DEFAULT 'M-Pesa STK',
                    settled_at VARCHAR(30) NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");

            // Seed default patients ONLY if live_patients table is empty
            $cnt = (int)$pdo->query("SELECT COUNT(*) FROM live_patients")->fetchColumn();
            if ($cnt === 0) {
                $seedPatients = [
                    [23, 'OPD-2025-023', 'Matty Jeff',     'Female', '+254 712 998 877', 'SHA',               'Discharged',       '118/76 mmHg', '36.6', 'Recovered - Malaria Resolved', 'Coartem completed'],
                    [22, 'OPD-2025-022', 'Kevin Otieno',   'Male',   '+254 745 112 233', 'Cash',              'Billing_Pending',  '122/80 mmHg', '37.0', 'Acute Tonsillitis',            'Amoxicillin 500mg, Paracetamol'],
                    [21, 'OPD-2025-021', 'John Kiprono',   'Male',   '+254 711 234 567', 'SHA',               'Pharmacy_Pending', '128/84 mmHg', '38.1', 'Plasmodium falciparum Malaria','Coartem 20/120mg, Paracetamol 500mg'],
                    [20, 'OPD-2025-020', 'Grace Nyambura', 'Female', '+254 722 345 678', 'Private Insurance', 'Lab_Pending',      '135/88 mmHg', '37.9', 'Suspected Typhoid / Malaria',  'Pending lab confirmation'],
                    [19, 'OPD-2025-019', 'Samuel Mwangi',  'Male',   '+254 712 345 678', 'Cash',              'Triaged',          '142/90 mmHg', '38.4', 'High fever & headache',        ''],
                    [18, 'OPD-2025-018', 'Mary Wambui',    'Female', '+254 722 987 654', 'SHA',               'In_Consultation',  '126/82 mmHg', '37.5', 'Acute Upper Respiratory Tract Infection', ''],
                    [17, 'OPD-2025-017', 'John Ouma',      'Male',   '+254 733 456 789', 'Cash',              'Registered',       '120/80 mmHg', '36.8', '',                             ''],
                ];
                $ins = $pdo->prepare("INSERT IGNORE INTO live_patients (patient_id, opd_number, full_name, gender, phone, payment_scheme, current_status, bp_reading, temperature, diagnosis, prescription) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                foreach ($seedPatients as $sp) {
                    $ins->execute($sp);
                }
            }

            // Seed default pharmacy stock ONLY if empty
            $medCnt = (int)$pdo->query("SELECT COUNT(*) FROM live_pharmacy_stock")->fetchColumn();
            if ($medCnt === 0) {
                $seedMeds = [
                    ['MED-001', 'Amoxicillin 500mg Caps',           'Antibiotic',       120, 20.00],
                    ['MED-002', 'Paracetamol 500mg Tabs',           'Analgesic',        350, 10.00],
                    ['MED-003', 'Artemether/Lumefantrine 20/120mg', 'Antimalarial',     95,  25.00],
                    ['MED-004', 'Metformin 500mg Tabs',             'Antidiabetic',     80,  15.00],
                    ['MED-005', 'Amlodipine 5mg Tabs',              'Antihypertensive', 70,  18.00],
                    ['MED-006', 'Cetirizine 10mg Tabs',             'Antihistamine',    140, 12.00],
                    ['MED-007', 'Omeprazole 20mg Caps',             'Gastrointestinal', 110, 22.00],
                    ['MED-008', 'Oral Rehydration Salts (ORS)',     'Supplements',      200, 30.00],
                ];
                $insM = $pdo->prepare("INSERT IGNORE INTO live_pharmacy_stock (item_code, item_name, category, stock_qty, unit_price) VALUES (?, ?, ?, ?, ?)");
                foreach ($seedMeds as $sm) {
                    $insM->execute($sm);
                }
            }

            // Seed default revenue ledger ONLY if empty
            $revCnt = (int)$pdo->query("SELECT COUNT(*) FROM live_revenue_ledger")->fetchColumn();
            if ($revCnt === 0) {
                $seedRev = [
                    ['REC-71958', 10, 'Faith Muthoni',   3250.00, 'M-Pesa STK', '07:30:00'],
                    ['REC-71960', 12, 'Dennis Kipchoge', 3250.00, 'Cash',       '08:15:00'],
                    ['REC-71967', 23, 'Matty Jeff',      3250.00, 'M-Pesa STK', '09:40:00'],
                ];
                $insR = $pdo->prepare("INSERT IGNORE INTO live_revenue_ledger (receipt_no, patient_id, patient_name, amount, payment_mode, settled_at) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($seedRev as $sr) {
                    $insR->execute($sr);
                }
            }
        } catch (\Throwable $e) {
            // Silent resilience
        }
    }
}

if (!function_exists('ihms_load_live_state')) {
    function ihms_load_live_state(?PDO $pdo): void {
        if ($pdo) {
            ihms_ensure_live_tables($pdo);
            try {
                $rows = $pdo->query("SELECT patient_id, opd_number, full_name, gender, phone, payment_scheme, current_status, bp_reading, temperature, diagnosis, prescription, lab_notes, updated_at FROM live_patients ORDER BY updated_at DESC, patient_id DESC")->fetchAll();
                if (is_array($rows) && count($rows) > 0) {
                    foreach ($rows as &$r) {
                        $r['patient_id'] = (int)$r['patient_id'];
                    }
                    unset($r);
                    $_SESSION['patients'] = $rows;
                }

                $medRows = $pdo->query("SELECT item_code, item_name, category, stock_qty, unit_price FROM live_pharmacy_stock ORDER BY item_code ASC")->fetchAll();
                if (is_array($medRows) && count($medRows) > 0) {
                    foreach ($medRows as &$m) {
                        $m['stock_qty'] = (int)$m['stock_qty'];
                        $m['unit_price'] = (float)$m['unit_price'];
                    }
                    unset($m);
                    $_SESSION['pharmacy_inventory'] = $medRows;
                }

                $revRows = $pdo->query("SELECT receipt_no, patient_id, patient_name, amount, payment_mode, settled_at FROM live_revenue_ledger ORDER BY id DESC")->fetchAll();
                if (is_array($revRows) && count($revRows) > 0) {
                    foreach ($revRows as &$rv) {
                        $rv['patient_id'] = (int)$rv['patient_id'];
                        $rv['amount'] = (float)$rv['amount'];
                    }
                    unset($rv);
                    $_SESSION['revenue_ledger'] = $revRows;
                }
            } catch (\Throwable $e) {
                // Fall back to session
            }
        }
    }
}

if (!function_exists('ihms_add_patient')) {
    function ihms_add_patient(?PDO $pdo, string $fullName, string $gender, string $phone, string $scheme, string $status = 'Registered'): int {
        $newId = 0;
        $opd = 'OPD-' . date('Y') . '-' . str_pad((string)rand(100, 999), 3, '0', STR_PAD_LEFT);
        if ($pdo) {
            ihms_ensure_live_tables($pdo);
            try {
                $maxId = (int)$pdo->query("SELECT COALESCE(MAX(patient_id), 23) FROM live_patients")->fetchColumn();
                $nextNum = $maxId + 1;
                $opd = 'OPD-' . date('Y') . '-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
                $stmt = $pdo->prepare("INSERT INTO live_patients (opd_number, full_name, gender, phone, payment_scheme, current_status) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$opd, $fullName, $gender, $phone, $scheme, $status])) {
                    $newId = (int)$pdo->lastInsertId();
                }
            } catch (\Throwable $e) {
                $newId = 0;
            }
        }
        if ($newId <= 0) {
            $existingIds = array_column($_SESSION['patients'] ?? [], 'patient_id');
            $newId = (!empty($existingIds) ? max($existingIds) : 23) + 1;
            $opd = 'OPD-' . date('Y') . '-' . str_pad((string)$newId, 3, '0', STR_PAD_LEFT);
        }
        if (!isset($_SESSION['patients'])) {
            $_SESSION['patients'] = [];
        }
        array_unshift($_SESSION['patients'], [
            'patient_id'     => $newId,
            'opd_number'     => $opd,
            'full_name'      => $fullName,
            'gender'         => $gender,
            'phone'          => $phone,
            'payment_scheme' => $scheme,
            'current_status' => $status,
            'bp_reading'     => '120/80 mmHg',
            'temperature'    => '36.8',
            'diagnosis'      => '',
            'prescription'   => '',
            'lab_notes'      => '',
        ]);
        return $newId;
    }
}

if (!function_exists('ihms_update_patient')) {
    function ihms_update_patient(?PDO $pdo, int $pid, array $updates): void {
        if ($pid <= 0) return;
        $allowedCols = ['current_status', 'bp_reading', 'temperature', 'diagnosis', 'prescription', 'lab_notes'];
        $clean = [];
        foreach ($updates as $k => $v) {
            if (in_array($k, $allowedCols, true)) {
                $clean[$k] = $v;
            }
        }
        if (empty($clean)) return;

        if ($pdo) {
            ihms_ensure_live_tables($pdo);
            try {
                $sets = [];
                $vals = [];
                foreach ($clean as $col => $val) {
                    $sets[] = "`{$col}` = ?";
                    $vals[] = $val;
                }
                $vals[] = $pid;
                $sql = "UPDATE live_patients SET " . implode(', ', $sets) . ", updated_at = CURRENT_TIMESTAMP WHERE patient_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($vals);
            } catch (\Throwable $e) {
                // Silent fallback to session
            }
        }

        if (!empty($_SESSION['patients'])) {
            foreach ($_SESSION['patients'] as &$p) {
                if ((int)$p['patient_id'] === $pid) {
                    foreach ($clean as $k => $v) {
                        $p[$k] = $v;
                    }
                    break;
                }
            }
            unset($p);
        }
    }
}

if (!function_exists('ihms_deduct_pharmacy_stock')) {
    function ihms_deduct_pharmacy_stock(?PDO $pdo, int $units = 2): void {
        if ($pdo) {
            ihms_ensure_live_tables($pdo);
            try {
                $stmt = $pdo->prepare("UPDATE live_pharmacy_stock SET stock_qty = GREATEST(0, stock_qty - ?) WHERE stock_qty > 5");
                $stmt->execute([$units]);
            } catch (\Throwable $e) {}
        }
        if (!empty($_SESSION['pharmacy_inventory'])) {
            foreach ($_SESSION['pharmacy_inventory'] as &$med) {
                if ($med['stock_qty'] > 5) {
                    $med['stock_qty'] = max(0, (int)$med['stock_qty'] - $units);
                }
            }
            unset($med);
        }
    }
}

if (!function_exists('ihms_add_revenue')) {
    function ihms_add_revenue(?PDO $pdo, int $pid, string $patName, float $amount, string $mode = 'M-Pesa STK'): string {
        $recNo = 'REC-' . rand(71970, 99999);
        $timeNow = date('H:i:s');
        if ($pdo) {
            ihms_ensure_live_tables($pdo);
            try {
                $stmt = $pdo->prepare("INSERT INTO live_revenue_ledger (receipt_no, patient_id, patient_name, amount, payment_mode, settled_at) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$recNo, $pid, $patName, $amount, $mode, $timeNow]);
            } catch (\Throwable $e) {}
        }
        if (!isset($_SESSION['revenue_ledger'])) {
            $_SESSION['revenue_ledger'] = [];
        }
        array_unshift($_SESSION['revenue_ledger'], [
            'receipt_no'   => $recNo,
            'patient_id'   => $pid,
            'patient_name' => $patName,
            'amount'       => $amount,
            'payment_mode' => $mode,
            'settled_at'   => $timeNow,
        ]);
        return $recNo;
    }
}

if (!function_exists('ihms_live_version')) {
    function ihms_live_version(?PDO $pdo): string {
        if ($pdo) {
            try {
                $row = $pdo->query("SELECT COUNT(*) AS c, COALESCE(MAX(updated_at), '') AS m, GROUP_CONCAT(CONCAT(patient_id, ':', current_status) ORDER BY patient_id SEPARATOR '|') AS s FROM live_patients")->fetch();
                $rev = (int)$pdo->query("SELECT COUNT(*) FROM live_revenue_ledger")->fetchColumn();
                if ($row) {
                    return md5(($row['c'] ?? '') . '|' . ($row['m'] ?? '') . '|' . ($row['s'] ?? '') . '|' . $rev);
                }
            } catch (\Throwable $e) {}
        }
        $parts = [];
        foreach ($_SESSION['patients'] ?? [] as $p) {
            $parts[] = ($p['patient_id'] ?? '') . ':' . ($p['current_status'] ?? '');
        }
        return md5(implode('|', $parts) . '|' . count($_SESSION['revenue_ledger'] ?? []));
    }
}
