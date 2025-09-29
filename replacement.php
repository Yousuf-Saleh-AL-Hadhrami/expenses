<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: logout.php');
    exit;
}

require './includes/dbconnect.php';
require './includes/header.php';
require './includes/navbar.php';

$id = $_GET['id'] ?? null;
$fyear = $_GET['fyear'] ?? null;
if (!$id || !$fyear) {
    echo "<p class='alert alert-danger'>Missing loan id or financial year.</p>";
    exit;
}

// load loan
$stmt = $pdo->prepare("SELECT * FROM loans WHERE id=? AND fyear=?");
$stmt->execute([$id, $fyear]);
$loan = $stmt->fetch();
if (!$loan) {
    echo "<p class='alert alert-danger'>Loan not found.</p>";
    exit;
}

$errors = [];
$fieldErrors = []; // per-field validation messages

// handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // support submitting all three replacement methods at once
    // methods: 1 => 'دعم', 2 => 'سلفه بسند', 3 => 'إيداع'
    $submitted = [];
    // read checkboxes
    $do1 = isset($_POST['do_1']);
    $do2 = isset($_POST['do_2']);
    $do3 = isset($_POST['do_3']);

    if (!($do1 || $do2 || $do3)) {
        $fieldErrors['do'] = 'يجب إختيار نوع واحد على الأقل طريقة إستعاضة السلفه.';
    }
    
    // تنفيذ الاستعلام للتحقق من وجود سند محجوز
$sql = "SELECT * FROM expenses WHERE fyear = ? AND created_at IS NULL AND booked_by = ? AND is_booked = 1 ORDER BY id ASC LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([$fyear, $_SESSION['username']]);

// التحقق من نتيجة الاستعلام
if ($do2 && $stmt->rowCount() != 1) {
    $fieldErrors['do'] = 'لا يمكن إجراء إستعاضة لسلفه بسند في حال عدم وجود سند محجوز.';
}

    // helper to collect a replacement from suffix
    $collect = function ($suffix) use (&$fieldErrors) {
        $date = isset($_POST['replacement_date_' . $suffix]) ? trim($_POST['replacement_date_' . $suffix]) : null;
        $amount = isset($_POST['replacement_amount_' . $suffix]) ? $_POST['replacement_amount_' . $suffix] : null;
        $expense = isset($_POST['expense_id_' . $suffix]) ? trim($_POST['expense_id_' . $suffix]) : null;
        // require date and amount when checked
        if (empty($date)) {
            $fieldErrors['replacement_date_' . $suffix] = "تاريخ الإستعاضة مطلوب للطريقة {$suffix}";
        } else {
            // validate format YYYY-MM-DD
            $d = DateTime::createFromFormat('Y-m-d', $date);
            $dtErrors = DateTime::getLastErrors();
            if (!$d || $dtErrors['warning_count'] > 0 || $dtErrors['error_count'] > 0) {
                $fieldErrors['replacement_date_' . $suffix] = "تاريخ الإستعاضة غير صالح للطريقة {$suffix} (يجب أن يكون YYYY-MM-DD)";
            }
        }

        if ($amount === null || $amount === '') {
            $fieldErrors['replacement_amount_' . $suffix] = "مبلغ الإستعاضة مطلوب للطريقة {$suffix}";
        } elseif (!is_numeric($amount)) {
            $fieldErrors['replacement_amount_' . $suffix] = "مبلغ الإستعاضة غير صالح للطريقة {$suffix}";
        } else {
            if (floatval($amount) < 0) {
                $fieldErrors['replacement_amount_' . $suffix] = "مبلغ الإستعاضة لا يمكن أن يكون أقل من صفر للطريقة {$suffix}";
            }
        }

        return ['replacement_date' => $date, 'replacement_amount' => $amount, 'expense_id' => $expense];
    };

    $toInsert = [];
    if ($do1) $toInsert[1] = ['method' => 'دعم', 'data' => $collect(1)];
    if ($do2) $toInsert[2] = ['method' => 'سلفه بسند', 'data' => $collect(2)];
    if ($do3) $toInsert[3] = ['method' => 'إيداع', 'data' => $collect(3)];

    // compute new selected total
    $newTotal = 0.0;
    foreach ($toInsert as $suffix => $entry) {
        $amt = $entry['data']['replacement_amount'];
        if (is_numeric($amt)) {
            $newTotal += floatval($amt);
        }
    }

    $loanAmount = isset($loan['money_lent']) ? floatval($loan['money_lent']) : 0.0;

    // compute existing replacements total for this loan from DB
    $existingTotal = 0.0;
    try {
        $stmtExist = $pdo->prepare("SELECT SUM(replacement_amount) AS s FROM replacements WHERE loan_id = ? AND fyear = ?");
        $stmtExist->execute([$id, $fyear]);
        $rowExist = $stmtExist->fetch();
        if ($rowExist && $rowExist['s'] !== null) $existingTotal = floatval($rowExist['s']);
    } catch (PDOException $e) {
        // table might not exist yet, treat existing as zero
        $existingTotal = 0.0;
    }

    if (($existingTotal + $newTotal) > $loanAmount) {
        foreach ($toInsert as $suffix => $entry) {
            $fieldErrors['replacement_amount_' . $suffix] = 'مجموع مبالغ الإستعاضة أكبر من مبلغ السلفة (بما في ذلك الإستعاضات السابقة)';
        }
    }

    // merge top-level errors (if any) into fieldErrors so we can check a single set later
    if (empty($fieldErrors) && empty($errors)) {
        try {
            // ensure replacements table exists with proper foreign keys (ok if already exists)
            // $pdo->exec("CREATE TABLE IF NOT EXISTS replacements (
            //     id INT AUTO_INCREMENT PRIMARY KEY,
            //     loan_id INT NOT NULL,
            //     fyear YEAR NOT NULL,
            //     method VARCHAR(64) NOT NULL,
            //     replacement_date DATE DEFAULT NULL,
            //     replacement_amount DECIMAL(15,3) DEFAULT NULL,
            //     expense_id INT DEFAULT NULL,
            //     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            //     INDEX idx_loan (loan_id, fyear),
            //     INDEX idx_expense (expense_id),
            //     CONSTRAINT fk_replacements_loans FOREIGN KEY (loan_id, fyear) REFERENCES loans(id, fyear) ON DELETE CASCADE ON UPDATE CASCADE,
            //     CONSTRAINT fk_replacements_expense FOREIGN KEY (expense_id) REFERENCES expenses(id)
            // ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            // if do_2 is checked, try to find the user's draft expense (created_at IS NULL) for current year
            // Note: we look up by booked_by so it matches the bonds/booked logic used elsewhere
            $draftExpenseId = null;
            if (!empty($do2)) {
                $currentYear = date('Y');
                try {
                    $stmtExp = $pdo->prepare("SELECT id, fyear FROM expenses WHERE fyear = ? AND created_at IS NULL AND booked_by = ? ORDER BY id ASC LIMIT 1");
                    $stmtExp->execute([$currentYear, $_SESSION['username']]);
                    $expRow = $stmtExp->fetch();
                    $draftExpenseId = $expRow ? $expRow['id'] : null;
                } catch (PDOException $e) {
                    $draftExpenseId = null;
                }
            }

            // perform inserts in a transaction so partial inserts are not left behind
            $pdo->beginTransaction();

            // If method 2 is requested but we couldn't find a draft expense earlier,
            // create a new draft expense row for the current year and user inside
            // the same transaction so everything is atomic.
            // if (!empty($do2) && $draftExpenseId === null) {
            //     try {
            //         // determine next id for this financial year
            //         $stmtMax = $pdo->prepare("SELECT MAX(id) AS maxid FROM expenses WHERE fyear = ?");
            //         $stmtMax->execute([$currentYear]);
            //         $rmax = $stmtMax->fetch();
            //         //$nextId = ($rmax && $rmax['maxid'] !== null) ? intval($rmax['maxid']) + 1 : 1;

            //         // insert a minimal draft expense (created_at NULL so it counts as draft)
            //         // set booked_by so the bonds/expenses lookup by booked_by can find this draft
            //         // $stmtCreate = $pdo->prepare("INSERT INTO expenses (id, fyear, created_at, booked_by, created_by, updated_at) VALUES (:id, :fyear, NULL, :booked_by, :created_by, NULL)");
            //         // $stmtCreate->execute([
            //         //     ':id' => $nextId,
            //         //     ':fyear' => $currentYear,
            //         //     ':booked_by' => $_SESSION['username'],
            //         //     ':created_by' => $_SESSION['username']
            //         // ]);

            //         // if insert succeeded, use this id
            //         if ($stmtCreate->rowCount() > 0) {
            //             $draftExpenseId = $nextId;
            //         } else {
            //             // couldn't create a draft; leave as null and continue
            //             $draftExpenseId = null;
            //         }
            //     } catch (PDOException $e) {
            //         // creation failed; set to null and continue so transaction may still try inserts
            //         $draftExpenseId = null;
            //     }
            // }
            $stmtIns = $pdo->prepare("INSERT INTO replacements (loan_id,fyear,method,replacement_date,replacement_amount,expense_id) VALUES (?,?,?,?,?,?)");
            $anyInserted = false;
            $setLoanClaimTo = null;
            // track values to update loans table
            $latestDate = null;
            $lastExpenseId = null;
            foreach ($toInsert as $suffix => $entry) {
                $methodName = $entry['method'];
                $data = $entry['data'];

                // determine expense_id to insert
                // For method 2 (سلفه بسند) use the user's draft expense id if available
                $expenseId = null;
                if ($suffix === 2) {
                    if ($draftExpenseId !== null) {
                        $expenseId = (int)$draftExpenseId;
                    }
                } else {
                    if (isset($data['expense_id']) && $data['expense_id'] !== '' && $data['expense_id'] !== null) {
                        $expenseId = (int)$data['expense_id'];
                    }
                }

                $replacementAmount = is_numeric($data['replacement_amount']) ? $data['replacement_amount'] : null;

                $stmtIns->execute([$id, $fyear, $methodName, $data['replacement_date'], $replacementAmount, $expenseId]);
                $anyInserted = true;

                // determine latest replacement date among newly inserted rows
                if (!empty($data['replacement_date'])) {
                    try {
                        $d = new DateTime($data['replacement_date']);
                        if ($latestDate === null || $d > $latestDate) $latestDate = $d;
                    } catch (Exception $e) {
                        // ignore
                    }
                }
                if ($expenseId !== null) $lastExpenseId = $expenseId;

                // if method is إيداع, prefer to set loan claim_type to إيداع
                if ($methodName === 'إيداع') $setLoanClaimTo = 'إيداع';
            }

            if ($anyInserted) {
                // recompute cumulative replaced amount
                $cumulative = $existingTotal + $newTotal;

                // prepare update fields as associative array so we can filter by existing columns
                $updates = [];
                $updates['replacement_amount'] = $cumulative;
                if ($latestDate !== null) $updates['replacement_date'] = $latestDate->format('Y-m-d');
                if ($lastExpenseId !== null) $updates['expense_id'] = $lastExpenseId;
                if ($setLoanClaimTo) $updates['claim_type'] = $setLoanClaimTo;

                if (!empty($updates)) {
                    // determine which of these columns actually exist in the loans table
                    $placeholders = implode(',', array_fill(0, count($updates), '?'));
                    $colsStmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'loans' AND COLUMN_NAME IN ($placeholders)");
                    $colsStmt->execute(array_keys($updates));
                    $existingCols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);

                    $filtered = [];
                    $params = [];
                    foreach ($updates as $col => $val) {
                        if (in_array($col, $existingCols)) {
                            $filtered[] = "$col = ?";
                            $params[] = $val;
                        }
                    }

                    if (!empty($filtered)) {
                        // append identifiers
                        $params[] = $id;
                        $params[] = $fyear;
                        $sql = 'UPDATE loans SET ' . implode(', ', $filtered) . ' WHERE id = ? AND fyear = ?';
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                    }
                }
            }

            $pdo->commit();
            $_SESSION['flash'] = 'تم إجراء الإستعاضات بنجاح';

            // If method 2 was used, perform a single redirect to the draft expense page.
            // Ensure we fetch the draft id/fyear using the booked_by + created_at IS NULL query so
            // expenses.php?do=Expense receives a valid id and fyear.
            if (!empty($do2)) {
                // final attempt to fetch the draft expense (outside transaction)
                try {
                    $stmtFinal = $pdo->prepare("SELECT * FROM expenses WHERE fyear = ? AND created_at IS NULL and booked_by = ? order by id,fyear ASC limit 1;");
                    $stmtFinal->execute([$currentYear, $_SESSION['username']]);
                    $finalRow = $stmtFinal->fetch();
                    $finalDraftId = $finalRow ? $finalRow['id'] : null;
                    $finalFyear = $finalRow ? $finalRow['fyear'] : $currentYear;
                } catch (PDOException $e) {
                    $finalDraftId = $draftExpenseId;
                    $finalFyear = $currentYear;
                }

                // ensure amount is a simple decimal string
                $amountParam = number_format((float)$newTotal, 3, '.', ''); // keep 3 decimals consistent with DB
                $noteParam = rawurlencode('إعادة سلفه لحساب 15%:');

                // build redirect URL including id & fyear when available
                $url = 'expenses.php?do=Expense&fyear=' . urlencode($finalFyear) . '&amount=' . urlencode($amountParam) . '&note=' . $noteParam;
                if (!empty($finalDraftId)) {
                    $url = 'expenses.php?do=Expense&id=' . urlencode($finalDraftId) . '&fyear=' . urlencode($finalFyear) . '&amount=' . urlencode($amountParam) . '&note=' . $noteParam;
                }

                header('Location: ' . $url);
                exit;
            }

            header('Location: loans.php?do=Manage');
            exit;
        } catch (PDOException $e) {
            // rollback and surface the DB error so user/developer can see what went wrong
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}


?>
<?php
// prepare old values and checked states so the form can persist inputs after validation
$do1_checked = isset($_POST['do_1']) || ($_SERVER['REQUEST_METHOD'] !== 'POST' && $loan['claim_type'] === 'دعم');
$do2_checked = isset($_POST['do_2']) || ($_SERVER['REQUEST_METHOD'] !== 'POST' && $loan['claim_type'] === 'سلفه بسند');
$do3_checked = isset($_POST['do_3']) || ($_SERVER['REQUEST_METHOD'] !== 'POST' && $loan['claim_type'] === 'سلفه بغير سند');

$rd1 = $_POST['replacement_date_1'] ?? '';
$ra1 = $_POST['replacement_amount_1'] ?? '';
$ex1 = $_POST['expense_id_1'] ?? '';

$rd2 = $_POST['replacement_date_2'] ?? '';
$ra2 = $_POST['replacement_amount_2'] ?? '';
$ex2 = $_POST['expense_id_2'] ?? '';

$rd3 = $_POST['replacement_date_3'] ?? '';
$ra3 = $_POST['replacement_amount_3'] ?? '';
$ex3 = $_POST['expense_id_3'] ?? '';
?>
<div class="container">
    <h2>إجراء الإستعاضة للسلفة #<?= htmlspecialchars($loan['id']) ?>/<?= htmlspecialchars($loan['fyear']) ?></h2>

    <!-- show DB / form errors -->
    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- show form-level error near the methods label -->
    <?php if (!empty($fieldErrors['do'])): ?>
        <div class="alert alert-danger mb-2"><?= htmlspecialchars($fieldErrors['do']) ?></div>
    <?php endif; ?>




   <form method="POST" class="replacement-form mt-4">
    <!-- بطاقة نوع السلفة -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-info text-white">نوع السلفة الحالية</div>
        <div class="card-body">
            <p>نوع السلفة الحالية: <strong><?= htmlspecialchars($loan['claim_type']) ?></strong></p>
        </div>
    </div>

    <!-- بطاقة طرق الاستعاضة -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-success text-white">اختر طرق الإستعاضة (يمكن اختيار أكثر من طريقة)</div>
        <div class="card-body">

            <!-- طريقة 1: دعم -->
            <div class="border rounded p-3 mb-3">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="do_1" id="do_1" <?= $do1_checked ? 'checked' : '' ?>>
                    <label class="form-check-label" for="do_1">دعم</label>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="replacement_date_1" id="replacement_date_1" class="form-control" placeholder="تاريخ الإستعاضة" value="<?= htmlspecialchars($rd1) ?>">
                        <?php if (!empty($fieldErrors['replacement_date_1'])): ?>
                            <div class="text-danger small mt-1"><?= htmlspecialchars($fieldErrors['replacement_date_1']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <input type="number" step="0.001" name="replacement_amount_1" class="form-control" placeholder="مبلغ الإستعاضة" value="<?= htmlspecialchars($ra1) ?>">
                        <?php if (!empty($fieldErrors['replacement_amount_1'])): ?>
                            <div class="text-danger small mt-1"><?= htmlspecialchars($fieldErrors['replacement_amount_1']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- طريقة 2: سلفه بسند -->
            <div class="border rounded p-3 mb-3">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="do_2" id="do_2" <?= $do2_checked ? 'checked' : '' ?>>
                    <label class="form-check-label" for="do_2">سلفه بسند</label>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="replacement_date_2" id="replacement_date_2" class="form-control" placeholder="تاريخ الإستعاضة" value="<?= htmlspecialchars($rd2) ?>">
                        <?php if (!empty($fieldErrors['replacement_date_2'])): ?>
                            <div class="text-danger small mt-1"><?= htmlspecialchars($fieldErrors['replacement_date_2']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <input type="number" step="0.001" name="replacement_amount_2" class="form-control" placeholder="مبلغ الإستعاضة" value="<?= htmlspecialchars($ra2) ?>">
                        <?php if (!empty($fieldErrors['replacement_amount_2'])): ?>
                            <div class="text-danger small mt-1"><?= htmlspecialchars($fieldErrors['replacement_amount_2']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- طريقة 3: إيداع -->
            <div class="border rounded p-3 mb-3">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="do_3" id="do_3" <?= $do3_checked ? 'checked' : '' ?>>
                    <label class="form-check-label" for="do_3">إيداع</label>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="replacement_date_3" id="replacement_date_3" class="form-control" placeholder="تاريخ الإستعاضة" value="<?= htmlspecialchars($rd3) ?>">
                        <?php if (!empty($fieldErrors['replacement_date_3'])): ?>
                            <div class="text-danger small mt-1"><?= htmlspecialchars($fieldErrors['replacement_date_3']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <input type="number" step="0.001" name="replacement_amount_3" class="form-control" placeholder="مبلغ الإستعاضة" value="<?= htmlspecialchars($ra3) ?>">
                        <?php if (!empty($fieldErrors['replacement_amount_3'])): ?>
                            <div class="text-danger small mt-1"><?= htmlspecialchars($fieldErrors['replacement_amount_3']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>

<!-- زر التنفيذ والرجوع -->
    <div class="text-center mt-4">
        <button type="submit" class="btn btn-lg btn-primary px-5">✅ تنفيذ الإستعاضات</button>
        <a href="loans.php?do=Manage" class="btn btn-lg btn-secondary px-5 ms-2">🔙 رجوع إلى قائمة السلف</a>
</div>

<?php
?>

<!-- initialize datetimepicker for replacement date fields after all scripts load -->
<script>
    window.addEventListener('load', function() {
        try {
            if (typeof jQuery !== 'undefined' && typeof jQuery.fn.datetimepicker === 'function') {
                jQuery(function($) {
                    $('#replacement_date_1, #replacement_date_2, #replacement_date_3').datetimepicker({
                        format: 'Y-m-d',
                        timepicker: false,
                        scrollInput: false,
                        mask: true
                    });
                });
            } else {
                // if plugin not yet ready, try a short retry after DOM ready
                var tries = 0;
                var id = setInterval(function() {
                    tries++;
                    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.datetimepicker === 'function') {
                        clearInterval(id);
                        jQuery(function($) {
                            $('#replacement_date_1, #replacement_date_2, #replacement_date_3').datetimepicker({
                                format: 'Y-m-d',
                                timepicker: false,
                                scrollInput: false,
                                mask: true
                            });
                        });
                    } else if (tries > 20) {
                        clearInterval(id);
                    }
                }, 200);
            }
        } catch (e) {
            console && console.warn && console.warn('Datetimepicker init failed', e);
        }
    });
</script>

<?php
require './includes/footer.php';
