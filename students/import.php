<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Download Sample Template
if (isset($_GET['action']) && $_GET['action'] === 'template') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="students_import_template.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
    fputcsv($out, ['reg_number', 'full_name', 'department', 'level', 'gender']);
    fputcsv($out, ['KPT/CS/23/101', 'Aisha Mohammed Lawal', 'Computer Science', 'ND1', 'Female']);
    fputcsv($out, ['KPT/CS/23/102', 'Samuel Babatunde Alabi', 'Computer Science', 'ND1', 'Male']);
    fputcsv($out, ['KPT/CS/23/103', 'Chidi Augustine Nwosu', 'Computer Science', 'ND2', 'Male']);
    fclose($out);
    exit;
}

$pageTitle = 'Import Students';
$currentPage = 'students';

$errors = [];
$importResults = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirect('import.php');
    }

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please select a valid CSV file to upload.';
    } else {
        $fileName = $_FILES['csv_file']['name'];
        $fileTmp = $_FILES['csv_file']['tmp_name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($ext !== 'csv') {
            $errors[] = 'Only .csv files are supported.';
        } else {
            $handle = fopen($fileTmp, 'r');
            if ($handle === false) {
                $errors[] = 'Unable to read the uploaded CSV file.';
            } else {
                // Read and check header
                $header = fgetcsv($handle, 1000, ',');
                
                $validLevels = ['ND1', 'ND2', 'HND1', 'HND2'];
                $validGenders = ['Male', 'Female'];

                $rowNum = 1;
                $imported = 0;
                $skipped = [];
                $validRows = [];
                $seenRegs = [];

                // Preload existing reg numbers for fast duplicate checking
                $existingRegs = $pdo->query("SELECT reg_number FROM students")->fetchAll(PDO::FETCH_COLUMN);
                $existingRegsMap = array_fill_keys(array_map('strtoupper', $existingRegs), true);

                while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                    $rowNum++;

                    // Skip empty lines
                    if (empty(array_filter($data))) {
                        continue;
                    }

                    if (count($data) < 5) {
                        $skipped[] = "Row #{$rowNum}: Insufficient columns.";
                        continue;
                    }

                    $regNumber = trim($data[0]);
                    $fullName = trim($data[1]);
                    $department = trim($data[2]);
                    $level = strtoupper(trim($data[3]));
                    $gender = ucfirst(strtolower(trim($data[4])));

                    if (empty($regNumber) || empty($fullName) || empty($department)) {
                        $skipped[] = "Row #{$rowNum}: Missing required fields (reg number, name, or department).";
                        continue;
                    }

                    $regUpper = strtoupper($regNumber);

                    if (isset($existingRegsMap[$regUpper])) {
                        $skipped[] = "Row #{$rowNum}: Reg Number '{$regNumber}' already exists in database.";
                        continue;
                    }

                    if (isset($seenRegs[$regUpper])) {
                        $skipped[] = "Row #{$rowNum}: Duplicate Reg Number '{$regNumber}' within the same CSV.";
                        continue;
                    }

                    if (!in_array($level, $validLevels, true)) {
                        $skipped[] = "Row #{$rowNum}: Invalid level '{$level}' (Must be ND1, ND2, HND1, or HND2).";
                        continue;
                    }

                    if (!in_array($gender, $validGenders, true)) {
                        $skipped[] = "Row #{$rowNum}: Invalid gender '{$gender}' (Must be Male or Female).";
                        continue;
                    }

                    $seenRegs[$regUpper] = true;
                    $validRows[] = [
                        'reg_number' => $regNumber,
                        'full_name' => $fullName,
                        'department' => $department,
                        'level' => $level,
                        'gender' => $gender
                    ];
                }

                fclose($handle);

                // Insert valid rows in a transaction
                if (!empty($validRows)) {
                    try {
                        $pdo->beginTransaction();
                        $insertStmt = $pdo->prepare("
                            INSERT INTO students (reg_number, full_name, department, level, gender)
                            VALUES (?, ?, ?, ?, ?)
                        ");

                        foreach ($validRows as $r) {
                            $insertStmt->execute([
                                $r['reg_number'],
                                $r['full_name'],
                                $r['department'],
                                $r['level'],
                                $r['gender']
                            ]);
                            $imported++;
                        }

                        $pdo->commit();
                    } catch (PDOException $e) {
                        $pdo->rollBack();
                        error_log($e->getMessage());
                        $errors[] = 'Database transaction failed during bulk insert.';
                    }
                }

                $importResults = [
                    'imported' => $imported,
                    'skipped' => $skipped
                ];

                if ($imported > 0 && empty($skipped) && empty($errors)) {
                    setFlash('success', "Successfully imported all {$imported} students.");
                    redirect('index.php');
                }
            }
        }
    }
}

$flash = getFlash();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> alert-auto-dismiss" role="alert">
        <?php echo htmlspecialchars($flash['message']); ?>
    </div>
<?php endif; ?>

<div class="mb-4 d-flex justify-content-between align-items-end flex-wrap gap-2">
    <div>
        <a href="index.php" class="back-link">
            <i class="bi bi-chevron-left" aria-hidden="true"></i> Back to students
        </a>
        <h1 class="page-title mt-1">Import students</h1>
    </div>
    <a href="import.php?action=template" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" aria-label="Download sample CSV template">
        <i class="bi bi-download" aria-hidden="true"></i> Download Template (.CSV)
    </a>
</div>

<div class="form-card-container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($importResults): ?>
        <div class="alert alert-info" role="alert">
            <strong>Import Summary:</strong>
            <div>Successfully imported: <span class="badge bg-success"><?php echo $importResults['imported']; ?></span> students.</div>
            <?php if (!empty($importResults['skipped'])): ?>
                <div class="mt-2 text-danger">Skipped rows: <span class="badge bg-warning text-dark"><?php echo count($importResults['skipped']); ?></span></div>
                <ul class="small mt-1 mb-0 ps-3">
                    <?php foreach (array_slice($importResults['skipped'], 0, 10) as $skipMsg): ?>
                        <li><?php echo htmlspecialchars($skipMsg); ?></li>
                    <?php endforeach; ?>
                    <?php if (count($importResults['skipped']) > 10): ?>
                        <li>...and <?php echo count($importResults['skipped']) - 10; ?> more rows.</li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

        <div class="mb-4">
            <label for="csv_file" class="form-label fw-semibold">Select CSV file <span class="text-danger">*</span></label>
            <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required autofocus>
            <div class="form-text mt-2 text-muted small">
                Required column headers: <code>reg_number, full_name, department, level, gender</code>
            </div>
        </div>

        <div class="p-3 bg-light rounded border mb-4 small text-muted">
            <strong class="text-dark">CSV Format Guidelines:</strong>
            <ul class="mb-0 mt-1 ps-3">
                <li><strong>Level:</strong> Must be one of <code>ND1</code>, <code>ND2</code>, <code>HND1</code>, <code>HND2</code>.</li>
                <li><strong>Gender:</strong> Must be <code>Male</code> or <code>Female</code>.</li>
                <li><strong>Registration Number:</strong> Must be unique (existing records are skipped).</li>
            </ul>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1">
                <i class="bi bi-upload" aria-hidden="true"></i> Upload & Import
            </button>
        </div>
    </form>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
?>
