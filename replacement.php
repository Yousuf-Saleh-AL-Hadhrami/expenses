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
    echo "<p class='alert alert-danger'>يجب تمرير رقم السلفة والسند السنة المالية.</p>";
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

// دالة لتحديث حالة السلفة إلى مكتمل إذا كان مجموع الإستعاضات يساوي مبلغ السلفة
function updateLoanStatusIfCompleted($pdo, $loanId, $fyear) {
    // جمع مجموع الإستعاضات
    $stmt = $pdo->prepare("SELECT SUM(replacement_amount) AS total FROM replacements WHERE loan_id = ? AND fyear = ?");
    $stmt->execute([$loanId, $fyear]);
    $row = $stmt->fetch();
    $totalReplaced = $row['total'] !== null ? floatval($row['total']) : 0.0;

    // الحصول على مبلغ السلفة
    $stmt2 = $pdo->prepare("SELECT money_lent FROM loans WHERE id=? AND fyear=?");
    $stmt2->execute([$loanId, $fyear]);
    $loanRow = $stmt2->fetch();
    $moneyLent = $loanRow ? floatval($loanRow['money_lent']) : 0.0;

    // تحديث حالة السلفة إذا لزم
    if ($totalReplaced >= $moneyLent && $moneyLent > 0) {
        $stmt3 = $pdo->prepare("UPDATE loans SET loan_status = 'مكتمل' WHERE id=? AND fyear=?");
        $stmt3->execute([$loanId, $fyear]);
    }
}

// handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do2 = isset($_POST['do_2']);
    $do3 = isset($_POST['do_3']);

    if (!($do2 || $do3)) {
        $fieldErrors['do'] = 'يجب إختيار نوع واحد على الأقل طريقة إستعاضة السلفه.';
    }

    // تحقق من وجود سند محجوز
    $sql = "SELECT * FROM expenses WHERE fyear = ? AND created_at IS NULL AND booked_by = ? AND is_booked = 1 ORDER BY id ASC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$fyear, $_SESSION['username']]);

    if ($do2 && $stmt->rowCount() != 1) {
        $fieldErrors['do'] = 'لا يمكن إجراء إستعاضة لسلفه بسند في حال عدم وجود سند محجوز.';
    }

    $collect = function ($suffix) use (&$fieldErrors) {
        $date = $_POST['replacement_date_' . $suffix] ?? null;
        $amount = $_POST['replacement_amount_' . $suffix] ?? null;
        $expense = $_POST['expense_id_' . $suffix] ?? null;

        if (empty($date)) {
            $fieldErrors['replacement_date_' . $suffix] = "تاريخ الإستعاضة مطلوب للطريقة {$suffix}";
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $date);
            $dtErrors = DateTime::getLastErrors();
            if (!$d || $dtErrors['warning_count'] > 0 || $dtErrors['error_count'] > 0) {
                $fieldErrors['replacement_date_' . $suffix] = "تاريخ الإستعاضة غير صالح للطريقة {$suffix} (YYYY-MM-DD)";
            }
        }

        if ($amount === null || $amount === '') {
            $fieldErrors['replacement_amount_' . $suffix] = "مبلغ الإستعاضة مطلوب للطريقة {$suffix}";
        } elseif (!is_numeric($amount) || floatval($amount) < 0) {
            $fieldErrors['replacement_amount_' . $suffix] = "مبلغ الإستعاضة غير صالح للطريقة {$suffix}";
        }

        return ['replacement_date' => $date, 'replacement_amount' => $amount, 'expense_id' => $expense];
    };

    $toInsert = [];
    if ($do2) $toInsert[2] = ['method' => 'سلفه بسند', 'data' => $collect(2)];
    if ($do3) $toInsert[3] = ['method' => 'إيداع', 'data' => $collect(3)];

    $newTotal = 0.0;
    foreach ($toInsert as $suffix => $entry) {
        $amt = $entry['data']['replacement_amount'];
        if (is_numeric($amt)) $newTotal += floatval($amt);
    }

    $loanAmount = floatval($loan['money_lent']);

    $existingTotal = 0.0;
    $stmtExist = $pdo->prepare("SELECT SUM(replacement_amount) AS s FROM replacements WHERE loan_id = ? AND fyear = ?");
    $stmtExist->execute([$id, $fyear]);
    $rowExist = $stmtExist->fetch();
    if ($rowExist && $rowExist['s'] !== null) $existingTotal = floatval($rowExist['s']);

    if (($existingTotal + $newTotal) > $loanAmount) {
        foreach ($toInsert as $suffix => $entry) {
            $fieldErrors['replacement_amount_' . $suffix] = 'مجموع مبالغ الإستعاضة أكبر من مبلغ السلفة (بما في ذلك الإستعاضات السابقة)';
        }
    }

    if (empty($fieldErrors) && empty($errors)) {
        try {
            $pdo->beginTransaction();

            $draftExpenseId = null;
            if ($do2) {
                $stmtExp = $pdo->prepare("SELECT id, fyear FROM expenses WHERE fyear = ? AND created_at IS NULL AND booked_by = ? ORDER BY id ASC LIMIT 1");
                $stmtExp->execute([date('Y'), $_SESSION['username']]);
                $expRow = $stmtExp->fetch();
                $draftExpenseId = $expRow ? $expRow['id'] : null;
            }

            $stmtIns = $pdo->prepare("INSERT INTO replacements (loan_id,fyear,method,replacement_date,replacement_amount,expense_id) VALUES (?,?,?,?,?,?)");
            foreach ($toInsert as $suffix => $entry) {
                $methodName = $entry['method'];
                $data = $entry['data'];

                $expenseId = ($suffix === 2 && $draftExpenseId !== null) ? $draftExpenseId : ($data['expense_id'] ?: null);
                $replacementAmount = is_numeric($data['replacement_amount']) ? $data['replacement_amount'] : null;

                $stmtIns->execute([$id, $fyear, $methodName, $data['replacement_date'], $replacementAmount, $expenseId]);
            }

            // **هنا نضيف استدعاء الدالة لتحديث حالة السلفة**
            updateLoanStatusIfCompleted($pdo, $id, $fyear);

            $pdo->commit();

            $_SESSION['flash'] = 'تم إجراء الإستعاضات بنجاح';

            if ($do2) {
                $stmtFinal = $pdo->prepare("SELECT * FROM expenses WHERE fyear = ? AND created_at IS NULL AND booked_by = ? ORDER BY id,fyear ASC LIMIT 1");
                $stmtFinal->execute([date('Y'), $_SESSION['username']]);
                $finalRow = $stmtFinal->fetch();
                $finalDraftId = $finalRow ? $finalRow['id'] : $draftExpenseId;
                $finalFyear = $finalRow ? $finalRow['fyear'] : date('Y');

                $amountParam = number_format((float)$newTotal, 3, '.', '');
                $noteParam = rawurlencode('إعادة سلفه لحساب 15%:');

                $url = 'expenses.php?do=Expense';
                if (!empty($finalDraftId)) {
                    $url .= '&id=' . urlencode($finalDraftId) . '&fyear=' . urlencode($finalFyear);
                }
                $url .= '&amount=' . urlencode($amountParam) . '&note=' . $noteParam;

                header('Location: ' . $url);
                exit;
            }

            header('Location: loans.php?do=Manage');
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// إعداد القيم القديمة للفورم
$do2_checked = isset($_POST['do_2']) || ($_SERVER['REQUEST_METHOD'] !== 'POST' && $loan['claim_type'] === 'سلفه بسند');
$do3_checked = isset($_POST['do_3']) || ($_SERVER['REQUEST_METHOD'] !== 'POST' && $loan['claim_type'] === 'سلفه بغير سند');

$rd2 = $_POST['replacement_date_2'] ?? '';
$ra2 = $_POST['replacement_amount_2'] ?? '';
$ex2 = $_POST['expense_id_2'] ?? '';

$rd3 = $_POST['replacement_date_3'] ?? '';
$ra3 = $_POST['replacement_amount_3'] ?? '';
$ex3 = $_POST['expense_id_3'] ?? '';
?>

<div class="container">
    <h2>إجراء الإستعاضة للسلفة #<?= htmlspecialchars($loan['id']) ?>/<?= htmlspecialchars($loan['fyear']) ?></h2>

    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($fieldErrors['do'])): ?>
        <div class="alert alert-danger mb-2"><?= htmlspecialchars($fieldErrors['do']) ?></div>
    <?php endif; ?>

    <form method="POST" class="replacement-form mt-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white">نوع السلفة الحالية</div>
            <div class="card-body">
                <p>نوع السلفة الحالية: <strong><?= htmlspecialchars($loan['claim_type']) ?></strong></p>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">اختر طرق الإستعاضة (يمكن اختيار أكثر من طريقة)</div>
            <div class="card-body">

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

        <div class="text-center mt-4">
            <button type="submit" class="btn btn-lg btn-primary px-5">✅ تنفيذ الإستعاضات</button>
            <a href="loans.php?do=Manage" class="btn btn-lg btn-secondary px-5 ms-2">🔙 رجوع إلى قائمة السلف</a>
        </div>
    </form>

     <script>
            window.addEventListener('load', function() {
                try {
                    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.datetimepicker === 'function') {
                        jQuery(function($) {
                            $('#replacement_date_2, #replacement_date_3').datetimepicker({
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
                                    $('#replacement_date_2, #replacement_date_3').datetimepicker({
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


    <?php require './includes/footer.php'; ?>
