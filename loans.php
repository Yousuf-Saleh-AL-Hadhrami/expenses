<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("location:logout.php");
    exit;
}

require './includes/dbconnect.php';
require './includes/header.php';
require './includes/navbar.php';
require './includes/functions.php';

date_default_timezone_set('Asia/Muscat');


$do = $_GET['do'] ?? 'Manage';
$id = $_GET['id'] ?? null;


$errors = [];

echo "<div style='width:95%; margin:auto;'>";

// ===================== Manage =====================
if ($do == 'Manage') {
    // Get current page and filters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = 100;
    $offset = ($page - 1) * $perPage;

    // Get filter values
    $filter_money = isset($_GET['money']) ? trim($_GET['money']) : '';
    $filter_fyear = isset($_GET['fyear']) ? trim($_GET['fyear']) : '';
    $filter_month = isset($_GET['month']) ? trim($_GET['month']) : '';
    $filter_reason = isset($_GET['reason']) ? trim($_GET['reason']) : '';
    $filter_received = isset($_GET['flag']) ? trim($_GET['flag']) : 'لم تستلم';
    $filter_applicant_name = isset($_GET['applicant_name']) ? trim($_GET['applicant_name']) : '';


$filter_money = normalizeDigits($filter_money);
$filter_fyear = normalizeDigits($filter_fyear);
$filter_month = normalizeDigits($filter_month);


    // Build WHERE clause for filters
    $where = [];
    $params = [];

    if ($filter_money !== '') {
        $where[] = "loans.money_lent = ?";
        $params[] = $filter_money;
    }
    if ($filter_fyear !== '') {
        $where[] = "YEAR(loans.date_taken) = ?";
        $params[] = $filter_fyear;
    }
    if ($filter_month !== '') {
        $where[] = "MONTH(loans.date_taken) = ?";
        $params[] = $filter_month;
    }
    if ($filter_reason !== '') {
        $where[] = "loans.reason LIKE ?";
        $params[] = "%$filter_reason%";
    }

    if ($filter_applicant_name !== '') {
        $where[] = "applicants.applicant_name LIKE ?";
        $params[] = "%$filter_applicant_name%";
    }

    if ($filter_received == '0') {
        $where[] = "loans.flag = 'لم تستلم'";
    }



    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

    // Get total count for pagination
    
$countQuery = "
    SELECT COUNT(*) 
    FROM loans
    LEFT JOIN applicant_types ON applicant_types.id = loans.applicant_type_id
    LEFT JOIN applicants ON applicants.id = loans.applicant_id
    $whereClause
";

    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalRecords = $stmt->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);

    // Main query with filters and pagination
    $query = "
        SELECT loans.*, applicant_types.applicant_name as applicant_type, applicants.applicant_name as applicant_name
        FROM loans
        LEFT JOIN applicant_types ON applicant_types.id = loans.applicant_type_id
        LEFT JOIN applicants ON applicants.id = loans.applicant_id
        $whereClause
        LIMIT $perPage OFFSET $offset
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $loans = $stmt->fetchAll();
    $count = $stmt->rowCount();

    // load all replacements and group by loan_id + fyear so we can show multiple replacements per loan
    $replacements_by_loan = [];
    try {
        $allRepl = $pdo->query("SELECT * FROM replacements ORDER BY loan_id DESC, fyear DESC, id ASC")->fetchAll();
        foreach ($allRepl as $r) {
            $k = $r['loan_id'] . '_' . $r['fyear'];
            if (!isset($replacements_by_loan[$k])) $replacements_by_loan[$k] = [];
            $replacements_by_loan[$k][] = $r;
        }
    } catch (Exception $e) {
        // replacements table may not exist yet; ignore silently
        $replacements_by_loan = [];
    }
?>
    <?php
    echo '<div class="card shadow-sm mb-4 mt-2">';
    echo '<div class="card-body">';
    echo '<div class="d-flex justify-content-between align-items-center">';
    echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-hand-holding-dollar me-2"></i>السلف المالية</h3>';
    echo '<div class="d-flex align-items-center">';
    echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
    echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';


    $alertTypes = ['flash' => 'success', 'success' => 'success', 'warning' => 'warning', 'danger' => 'danger'];

    foreach ($alertTypes as $key => $class) {
        if (isset($_SESSION[$key])) {
            echo "<div class='alert alert-$class'>" . htmlspecialchars($_SESSION[$key]) . "</div>";
            unset($_SESSION[$key]);
        }
    }
    ?>

    <!-- Filter Card -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            <i class="fa-solid fa-filter me-2"></i>فلترة البحث
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">

                <div class="col-md-2">
                    <label class="form-label fw-bold">السنة المالية</label>
                    <select name="fyear" class="form-select" id="fyear">
                        <?php
                        $selectedYear = $_POST['fyear'] ?? $_GET['fyear'] ?? $loan['fyear'] ?? date("Y");
                        $currentYear = date("Y");
                        $years = [$currentYear - 2, $currentYear - 1, $currentYear, $currentYear + 1];

                        foreach ($years as $year) {
                            echo "<option value=\"$year\"";
                            if ($selectedYear == $year) echo " selected";
                            echo ">$year</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">الشهر</label>
                    <select name="month" class="form-select">
                        <option value="" selected>الكل</option>

                        <?php
                        $months = [
                            1 => 'يناير',
                            2 => 'فبراير',
                            3 => 'مارس',
                            4 => 'أبريل',
                            5 => 'مايو',
                            6 => 'يونيو',
                            7 => 'يوليو',
                            8 => 'أغسطس',
                            9 => 'سبتمبر',
                            10 => 'أكتوبر',
                            11 => 'نوفمبر',
                            12 => 'ديسمبر'
                        ];
                        // $selectedMonth = $_POST['month'] ?? $_GET['month'] ?? date("n");

                        // foreach ($months as $num => $name) {
                        //     echo "<option value=\"$num\"";
                        //     if ($selectedMonth == $num) echo " selected";
                        //     echo ">$name</option>";
                        // }

                        foreach ($months as $key => $name) {
                            echo "<option value=\"$key\"";
                            echo ">$name</option>";
                        }
                        ?>
                    </select>
                </div>


                <div class="col-md-2">
                    <label class="form-label fw-bold">المبلغ</label>
                    <input type="number" name="money" class="form-control" value="<?= htmlspecialchars($filter_money) ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">الجهة الطالبة</label>
                    <input type="text" name="applicant_name" class="form-control" value="<?= htmlspecialchars($filter_applicant_name) ?>">
                </div>


                <div class="col-md-3">
                    <label class="form-label  fw-bold">البيان</label>
                    <input type="text" name="reason" class="form-control" value="<?= htmlspecialchars($filter_reason) ?>">
                </div>

                <div class="col-md-1 d-flex align-items-end">
                    <div>
                        <button type="submit" class="btn btn-primary">بحث</button>
                    </div>
                </div>
            </form>


            <div class="row mb-4 mt-3">
                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-body text-white" style="background-color:#6c5ce7;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="card-title mb-2"><i class="fa-solid fa-calculator me-2"></i>إجمالي السلف</h6>
                                    <h4 class="mb-0">
                                        <?php
                                        $sql = " SELECT COUNT(*) as c From loans WHERE fyear = year(curdate())";
                                        $stmt = $pdo->prepare($sql);
                                        $stmt->execute();
                                        $rows = $stmt->fetch();
                                        if ($_SESSION['role'] == 1) {
                                            echo "<a href='#' class='text-white'>" . $rows['c'] . "</a>";
                                        } else {
                                            echo $rows['c'];
                                        }
                                        ?>
                                    </h4>
                                </div>
                                <i class="fa-solid fa-chart-line fa-2x text-white-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-body text-white" style="background-color: #ff7675;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="card-title mb-2"><i class="fa-solid fa-hand-holding-dollar me-2"></i>إجمالي الدعم</h6>
                                    <h4 class="mb-0">
                                        <?php
                                        $sql = " SELECT SUM(money_lent) AS sum FROM loans WHERE fyear = year(curdate()) AND claim_type = 'دعم'";
                                        $stmt = $pdo->prepare($sql);
                                        $stmt->execute();
                                        $rows = $stmt->fetch();
                                        echo $rows['sum'] ?? '0';
                                        ?>
                                    </h4>
                                </div>
                                <i class="fa-solid fa-coins fa-2x text-white-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-body text-white" style="background-color: #e84393;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="card-title mb-2"><i class="fa-solid fa-file-invoice me-2"></i>مؤيدات الصرف</h6>
                                    <h4 class="mb-0">
                                        <?php
                                        $sql = "SELECT * FROM loans 
                                   WHERE flag = 'لم تستلم'
                                   AND date_taken <= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                                        $stmt = $pdo->prepare($sql);
                                        $stmt->execute();
                                        $count2 = $stmt->rowCount();
                                        echo "<a href='loans.php?do=Manage&flag=0' class='text-white'>" . $count2 . "</a>";
                                        ?>
                                    </h4>
                                </div>
                                <i class="fa-solid fa-clock fa-2x text-white-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php

            if ($count == 0):

                echo "<p class='alert alert-danger mt-3'>لا توجد سلف مالية</p>";
            else:
            ?>

                <?php

                // تقوم الشيفرة التالية بتحديث حالة السلفة إلى مكتمل في حال كانت مجموع الإستعاضات لهذه السلفه تساوي المبلغ المأخوذ
                try {
                    $query = "
        UPDATE loans
        SET loan_status = 'مكتمل'
        WHERE EXISTS (
            SELECT 1
            FROM (
                SELECT loan_id, fyear, SUM(replacement_amount) AS total_replacement
                FROM replacements
                GROUP BY loan_id, fyear
            ) AS rep
            WHERE rep.loan_id = loans.id
              AND rep.fyear = loans.fyear
              AND rep.total_replacement = loans.money_lent
        );
    ";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute();
                } catch (PDOException $e) {
                }
                ?>

        </div>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php
                    // Previous page link
                    $prevPage = $page - 1;
                    $prevDisabled = $page <= 1 ? 'disabled' : '';
                    $prevLink = "loans.php?do=Manage&page=$prevPage";
                    if ($filter_id) $prevLink .= "&loan_id=" . urlencode($filter_id);
                    if ($filter_fyear) $prevLink .= "&fyear=" . urlencode($filter_fyear);
                    if ($filter_reason) $prevLink .= "&reason=" . urlencode($filter_reason);
                    ?>
                    <li class="page-item <?= $prevDisabled ?>">
                        <a class="page-link" href="<?= $prevLink ?>" <?= $prevDisabled ? 'tabindex="-1"' : '' ?>>السابق</a>
                    </li>

                    <?php
                    // Page numbers
                    for ($i = 1; $i <= $totalPages; $i++) {
                        $active = $i == $page ? 'active' : '';
                        $link = "loans.php?do=Manage&page=$i";
                        if ($filter_id) $link .= "&loan_id=" . urlencode($filter_id);
                        if ($filter_fyear) $link .= "&fyear=" . urlencode($filter_fyear);
                        if ($filter_reason) $link .= "&reason=" . urlencode($filter_reason);
                    ?>
                        <li class="page-item <?= $active ?>">
                            <a class="page-link" href="<?= $link ?>"><?= $i ?></a>
                        </li>
                    <?php } ?>

                    <?php
                    // Next page link
                    $nextPage = $page + 1;
                    $nextDisabled = $page >= $totalPages ? 'disabled' : '';
                    $nextLink = "loans.php?do=Manage&page=$nextPage";
                    if ($filter_id) $nextLink .= "&loan_id=" . urlencode($filter_id);
                    if ($filter_fyear) $nextLink .= "&fyear=" . urlencode($filter_fyear);
                    if ($filter_reason) $nextLink .= "&reason=" . urlencode($filter_reason);
                    ?>
                    <li class="page-item <?= $nextDisabled ?>">
                        <a class="page-link" href="<?= $nextLink ?>" <?= $nextDisabled ? 'tabindex="-1"' : '' ?>>التالي</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

        <div style="width:95%; margin:10px auto;">
            <div class="mb-3">
                <button type="button" id="button1" onclick="exportLoans();" class="btn btn-success btn-sm">
                    <i class="fa-solid fa-file-excel me-1"></i> تصدير لملف إكسل
                </button>
                <a href="loans.php?do=Add" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-plus me-1"></i> إضافة سلفه
                </a>
                <a href="loans.php?do=ReplaceMultipleLoans" class="btn btn-warning btn-sm">
                    <i class="fa-solid fa-exchange-alt me-1"></i> إستعاضة مجموعة سلف بسند
                </a>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fa-solid fa-table me-2"></i>قائمة السلف المالية
                        </div>

                    </div>
                </div>

                <?php
                if (isset($_SESSION['flash'])) {
                    echo "<p class='alert-alert-danger'> $_SESSION[flash] </p>";
                    unset($_SESSION['flash']);
                }
                ?>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 text-center align-middle" id="loans">
                            <thead class="bg-light">
                                <tr>
                                    <th class="py-3">م</th>
                                    <th class="py-3">Ref No</th>
                                    <th class="py-3">رقم السلفة</th>
                                    <th class="py-3">تاريخ السلفه</th>
                                    <th class="py-3">البيان</th>
                                    <th class="py-3">المبلغ</th>
                                    <th class="py-3">المستلم</th>
                                    <th class="py-3">الهاتف</th>
                                    <th class="py-3">الجهة الطالبة</th>
                                    <th class="py-3">نوع المطالبة</th>
                                    <th class="py-3">تاريخ الإستعاضة</th>
                                    <th class="py-3">مبلغ الإستعاضة</th>
                                    <th class="py-3">رقم السند</th>
                                    <th class="py-3">مؤيدات الصرف</th>
                                    <th class="py-3">حالة السلفة</th>
                                    <th class="py-3">الإيداع من وزارة المالية</th>
                                    <th class="py-3">العملية</th>
                                </tr>
                            </thead>
                            <tbody class="align-middle">
                                <?php

                                $i = 1;

                                if ($loans): foreach ($loans as $loan):

                                        $date_taken = explode('-', $loan['date_taken']);
                                        $year = $date_taken[0];
                                ?>

                                        <tr <?php if ($loan['loan_status'] === 'مكتمل') echo 'class="completed-row"'; ?>>

                                            <td><?= $i ?></td>
                                            <td><?= htmlspecialchars($loan['ref_no'])  ?></td>
                                            <td><?= $loan['id'] . '/' . $loan['fyear'] ?></td>
                                            <td><?= orderDate(htmlspecialchars($loan['date_taken'])) ?></td>
                                            <td><?= htmlspecialchars($loan['reason']) ?></td>
                                            <td><?= htmlspecialchars($loan['money_lent']) ?></td>
                                            <td><?= htmlspecialchars($loan['receiver_name']) ?></td>
                                            <td><?= htmlspecialchars($loan['phone']) ?></td>
                                            <td><?= htmlspecialchars($loan['applicant_name']) ?></td>
                                            <td><?= htmlspecialchars($loan['claim_type']) ?></td>
                                            <?php
                                            $key = $loan['id'] . '_' . $loan['fyear'];
                                            $repls = $replacements_by_loan[$key] ?? [];
                                            ?>
                                            <td>
                                                <?php if (!empty($repls)): ?>
                                                    <?php foreach ($repls as $r): ?>
                                                        <div><?= htmlspecialchars($r['replacement_date']) ?> <small class="text-muted">(<?= htmlspecialchars($r['method']) ?>)</small></div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($loan['replacement_date']) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($repls)): ?>
                                                    <?php foreach ($repls as $r): ?>
                                                        <div><?= htmlspecialchars($r['replacement_amount']) ?></div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($loan['replacement_amount']) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($repls)): ?>
                                                    <?php foreach ($repls as $r): ?>
                                                        <?php if (!empty($r['expense_id'])): ?>
                                                            <div><a href="expenses.php?do=ViewExpense&id=<?= urlencode($r['expense_id']) ?>&fyear=<?= urlencode($r['fyear']) ?>">#<?= htmlspecialchars($r['expense_id']) ?></a></div>
                                                        <?php else: ?>
                                                            <div>-</div>
                                                        <?php endif; ?>
                                                    <?php
                                                    endforeach;

                                                    ?>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?php
                                                $dateTaken = DateTime::createFromFormat('Y-m-d', $loan['date_taken']);
                                                $now = new DateTime();
                                                $interval = $dateTaken ? $dateTaken->diff($now) : null;

                                                if ($interval && $interval->m >= 1 || $interval->d >= 30 || $loan['flag'] === 'أستلمت') {
                                                    if ($loan['flag'] === 'أستلمت') {
                                                        echo "<span class='badge bg-success'>أستلمت</span>";
                                                    } else {
                                                        echo "<span class='badge bg-danger'>لم تستلم</span>";
                                                    }
                                                }
                                                ?>
                                            </td>


                                            <td>


                                                <?php
                                                if ($loan['loan_status'] === 'مكتمل') {
                                                    if ($loan['loan_status'] === 'مكتمل') {
                                                        echo "<span class='badge bg-success'>مكتمل</span>";
                                                    } else {
                                                        echo "<span class='badge bg-danger'>غير مكتمل</span>";
                                                    }
                                                } else {
                                                    echo "-";
                                                }

                                                ?>
                                            </td>

                                            <td>
                                                <?php
                                                if ($loan['claim_type'] === 'سلفه بسند') {
                                                    if ($loan['credited'] === 'تم الإيداع') {
                                                        echo "<span class='badge bg-success'>تم الإيداع</span>";
                                                    } else {
                                                        echo "<span class='badge bg-danger'>لم يتم الإيداع</span>";
                                                    }
                                                } else {
                                                    echo "-";
                                                }
                                                ?>
                                            </td>



                                            <td>
                                                <a href="loans.php?do=Edit&id=<?= $loan['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-pen me-1" title='تعديل'></i></a>
                                                <a href="loans.php?do=Delete&id=<?= $loan['id'] ?>&fyear=<?= $loan['fyear'] ?>" class="btn btn-outline-danger btn-sm" title='تفريغ بيانات السلفة' onclick="return confirm('هل أنت متأكد من تفريغ بيانات هذه السلفة؟')"><i class="fa-solid fa-trash me-1"></i></a>
                                                <a href="generate_receipt.php?id=<?= $loan['id'] ?>&fyear=<?= $loan['fyear'] ?>" class="btn btn-outline-success btn-sm" title="طباعة الإيصال">
                                                    <i class="fa-solid fa-print me-1"></i>
                                                </a>
                                                </a>
                                                <?php
                                                // recompute existing replacements total for this loan to decide if replacement link should show
                                                $existingTotalForAction = 0.0;
                                                if (!empty($repls)) {
                                                    foreach ($repls as $rr) {
                                                        $existingTotalForAction += floatval($rr['replacement_amount'] ?? 0);
                                                    }
                                                }
                                                $loanAmountForAction = isset($loan['money_lent']) ? floatval($loan['money_lent']) : 0.0;
                                                if ($existingTotalForAction < $loanAmountForAction) {
                                                    echo '<a href="replacement.php?id=' . $loan['id'] . '&fyear=' . $loan['fyear'] . '" class="btn btn-outline-warning btn-sm" title="إجراء الإستعاضة"><i class="fa-solid fa-exchange-alt me-1"></i></a>';
                                                }
                                                ?>
                                                <a href="loans.php?do=ShowLoan&id=<?= $loan['id'] ?>&fyear=<?= $loan['fyear'] ?>" class="btn btn-outline-info btn-sm" title="عرض التفاصيل"><i class="fa-solid fa-eye me-1"></i>
                                            </td>
                                        </tr>

                                    <?php

                                        $i++;

                                    endforeach;
                                else: ?>

                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>


            <?php
        }

        // ===================== Add =====================
        elseif ($do == 'Add') {

            $loan = [];
            $applicant_types = $pdo->query("SELECT * FROM applicant_types")->fetchAll();

            if ($_SERVER['REQUEST_METHOD'] === "POST") {

                $today = date('Y-m-d');
                $fyear = date('Y');
                $errors = [];

                // التحقق من المدخلات
                $date_taken        = $_POST['date_taken']        ?? null;
                $applicant_type_id = $_POST['applicant_type_id'] ?? null;
                $applicant_id      = $_POST['applicant_id']      ?? null;
                $money_lent        = $_POST['money_lent']        ?? null;
                $receiver_name     = $_POST['receiver_name']     ?? null;
                $claim_type        = $_POST['claim_type']        ?? null;
                $reason            = $_POST['reason']            ?? null;
                $phone             = $_POST['phone']             ?? null;
                $ref_no            = $_POST['ref_no']            ?? null;

                if (empty($date_taken))        $errors['date_taken'] = "تاريخ السلفة مطلوب";
                if (empty($applicant_type_id)) $errors['applicant_type_id'] = "نوع الجهة الطالبة مطلوب";
                if (empty($applicant_id))      $errors['applicant_id'] = "الجهة الطالبة مطلوبة";
                if (empty($money_lent))        $errors['money_lent'] = "المبلغ مطلوب";
                if (empty($receiver_name))     $errors['receiver_name'] = "اسم المستلم مطلوب";
                if (empty($claim_type))        $errors['claim_type'] = "نوع المطالبة مطلوب";
                if (empty($reason))            $errors['reason'] = "بيان السلفة مطلوب";
                if (empty($phone))             $errors['phone'] = "رقم الهاتف مطلوب";

                if (empty($errors)) {
                    try {
                        // بدء المعاملة
                        $pdo->beginTransaction();

                        // حساب رقم السلفة الجديد
                        $stmt = $pdo->prepare("SELECT MAX(id) FROM loans WHERE fyear = ?");
                        $stmt->execute([$fyear]);
                        $maxId = $stmt->fetchColumn();
                        $newId = $maxId ? $maxId + 1 : 1;

                        // إدخال السلفة
                        $stmt = $pdo->prepare("INSERT INTO loans (
                id, fyear, ref_no, date_taken, reason, money_lent, receiver_name, phone,
                applicant_type_id, applicant_id, claim_type
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                        $stmt->execute([
                            $newId,
                            $fyear,
                            $ref_no,
                            $date_taken,
                            $reason,
                            $money_lent,
                            $receiver_name,
                            $phone,
                            $applicant_type_id,
                            $applicant_id,
                            $claim_type
                        ]);

                        // إذا كانت المطالبة "دعم"
                        if ($claim_type === 'دعم') {
                            // إدخال في جدول التعويضات
                            $stmt = $pdo->prepare("INSERT INTO replacements (
                    loan_id, fyear, method, replacement_date, replacement_amount, created_at
                ) VALUES (?, ?, ?, ?, ?, ?)");

                            $stmt->execute([
                                $newId,
                                $fyear,
                                $claim_type,
                                $date_taken,
                                $money_lent,
                                $today
                            ]);

                            // تحديث حالة السلفة
                            $stmt = $pdo->prepare("UPDATE loans SET loan_status = 'مكتمل' WHERE id = ? AND fyear = ?");
                            $stmt->execute([$newId, $fyear]);
                        }

                        // إنهاء المعاملة
                        $pdo->commit();

                        $_SESSION['flash'] = "تم إضافة السلفة برقم: $newId للسنة المالية: $fyear";
                        header("Location: loans.php?do=Manage");
                        exit;
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $errors['db'] = "حدث خطأ أثناء حفظ البيانات: " . $e->getMessage();
                    }
                }
            }

            ?>
                <h2 class="text-center">إضافة سلفه</h2>

                <form method="POST" class="mt-4">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">بيانات السلفة الأساسية</div>
                        <div class="card-body row g-3">
                            <div class="col-md-4">
                                <label>رقم المرجع (اختياري)</label>
                                <input type="text" name="ref_no" class="form-control" value="<?= htmlspecialchars($_POST['ref_no'] ?? $loan['ref_no'] ?? '') ?>">
                                <?php if (isset($errors['ref_no'])) echo "<small class='text-danger'>{$errors['ref_no']}</small>"; ?>
                            </div>

                            <div class="col-md-4">
                                <label>تاريخ السلفة</label>
                                <input type="text" name="date_taken" id="date_taken" class="form-control" placeholder="اختر التاريخ" value="<?= htmlspecialchars($_POST['date_taken'] ?? $loan['date_taken'] ?? '') ?>">
                                <?php if (isset($errors['date_taken'])) echo "<small class='text-danger'>{$errors['date_taken']}</small>"; ?>
                            </div>

                            <div class="col-md-4">
                                <label>نوع الجهة الطالبة</label>
                                <select name="applicant_type_id" id="applicant_type_id" class="form-select">
                                    <option value="">اختر...</option>
                                    <?php foreach ($applicant_types as $type): ?>
                                        <option value="<?= $type['id'] ?>" <?= ($_POST['applicant_type_id'] ?? $loan['applicant_type_id'] ?? '') == $type['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($type['applicant_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['applicant_type_id'])) echo "<small class='text-danger'>{$errors['applicant_type_id']}</small>"; ?>
                            </div>

                            <div class="col-md-4">
                                <label>الجهة الطالبة</label>
                                <select name="applicant_id" id="applicant_id" class="form-select">
                                    <option value="">اختر الجهة الطالبة</option>
                                </select>
                                <?php if (isset($errors['applicant_id'])) echo "<small class='text-danger'>{$errors['applicant_id']}</small>"; ?>
                            </div>

                            <div class="col-md-4">
                                <label>اسم المستلم</label>
                                <input type="text" name="receiver_name" class="form-control" value="<?= htmlspecialchars($_POST['receiver_name'] ?? $loan['receiver_name'] ?? '') ?>">
                                <?php if (isset($errors['receiver_name'])) echo "<small class='text-danger'>{$errors['receiver_name']}</small>"; ?>
                            </div>

                            <div class="col-md-4">
                                <label>الهاتف</label>
                                <input type="text" name="phone" class="form-control" pattern="\d{8}" maxlength="8" minlength="8" title="يرجى إدخال 8 أرقام فقط" value="<?= htmlspecialchars($_POST['phone'] ?? $loan['phone'] ?? '') ?>">
                                <?php if (isset($errors['phone'])) echo "<small class='text-danger'>{$errors['phone']}</small>"; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-success text-white">تفاصيل المطالبة</div>
                        <div class="card-body row g-3">
                            <div class="col-md-4">
                                <label>المبلغ</label>
                                <input type="number" step="0.001" name="money_lent" class="form-control" value="<?= htmlspecialchars($_POST['money_lent'] ?? $loan['money_lent'] ?? '') ?>">
                                <?php if (isset($errors['money_lent'])) echo "<small class='text-danger'>{$errors['money_lent']}</small>"; ?>
                            </div>

                            <div class="col-md-4">
                                <label>نوع المطالبة</label>
                                <select class="form-select" name="claim_type" id="claim_type">
                                    <option value=""><----- إختر نوع المطالبة -----></option>
                                    <?php foreach ([1 => 'دعم', 2 => 'سلفه بسند', 3 => 'سلفه بغير سند'] as $key => $value): ?>
                                        <option value="<?= htmlspecialchars($value) ?>" <?= (($_POST['claim_type'] ?? $loan['claim_type'] ?? '') == $value) ? 'selected' : '' ?>>
                                            <?= $value ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['claim_type'])) echo "<small class='text-danger'>{$errors['claim_type']}</small>"; ?>
                            </div>

                            <div class="col-md-4">
                                <label>البيان</label>
                                <textarea name="reason" class="form-control"><?= htmlspecialchars($_POST['reason'] ?? $loan['reason'] ?? '') ?></textarea>
                                <?php if (isset($errors['reason'])) echo "<small class='text-danger'>{$errors['reason']}</small>"; ?>
                            </div>
                        </div>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-lg btn-primary px-5">💾 حفظ السلفة</button>
                    </div>
                </form>

                <?php
            } elseif ($do == 'ShowLoan') {
                // استلام معرف السلفة والسنة المالية من الرابط
                $loan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
                $fyear = isset($_GET['fyear']) ? trim($_GET['fyear']) : '';

                // جلب بيانات السلفة
                $stmt = $pdo->prepare("
        SELECT loans.*, 
               applicant_types.applicant_name AS applicant_type, 
               applicants.applicant_name AS applicant_name
        FROM loans
        LEFT JOIN applicant_types ON applicant_types.id = loans.applicant_type_id
        LEFT JOIN applicants ON applicants.id = loans.applicant_id
        WHERE loans.id = ? AND loans.fyear = ?
        LIMIT 1
    ");
                $stmt->execute([$loan_id, $fyear]);
                $loan = $stmt->fetch();

                // جلب بيانات الاستعاضة
                $stmt2 = $pdo->prepare("SELECT * FROM replacements WHERE loan_id = ? AND fyear = ? ORDER BY id ASC");
                $stmt2->execute([$loan_id, $fyear]);
                $replacements = $stmt2->fetchAll();

                if (!$loan) {
                    echo "<div class='alert alert-danger'>السلفة غير موجودة.</div>";
                } else {
                ?>
                    <h2 class="text-center my-4">تفاصيل السلفة رقم <?= htmlspecialchars($loan['id']) ?>/<?= htmlspecialchars($loan['fyear']) ?></h2>

                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">بيانات السلفة</div>
                        <div class="card-body">
                            <div class="row mb-2">
                                <div class="col-md-6"><strong>رقم المرجع:</strong> <?= htmlspecialchars($loan['ref_no']) ?></div>
                                <div class="col-md-6"><strong>تاريخ السلفة:</strong> <?= htmlspecialchars($loan['date_taken']) ?></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-md-6"><strong>البيان:</strong> <?= htmlspecialchars($loan['reason']) ?></div>
                                <div class="col-md-6"><strong>المبلغ:</strong> <?= htmlspecialchars($loan['money_lent']) ?></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-md-6"><strong>المستلم:</strong> <?= htmlspecialchars($loan['receiver_name']) ?></div>
                                <div class="col-md-6"><strong>الهاتف:</strong> <?= htmlspecialchars($loan['phone']) ?></div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-md-6"><strong>الجهة الطالبة:</strong> <?= htmlspecialchars($loan['applicant_name']) ?></div>
                                <div class="col-md-6"><strong>نوع المطالبة:</strong> <?= htmlspecialchars($loan['claim_type']) ?></div>
                            </div>

                            <div class="row mb-2">
                                <div class="col-md-6"><strong>آخر تعديل:</strong> <?= htmlspecialchars($loan['updated_at']) ?></div>
                                <div class="col-md-6"><strong>قام بالتعديل:</strong> <?= staff_name($pdo, $loan['updated_by'], 'updated') ?></div>
                            </div>


                            <div class="row mb-2">
                                <div class="col-md-6"><strong>الحالة:</strong>
                                    <?php
                                    if ($loan['flag'] === 'أستلمت') {
                                        echo "<span class='badge bg-success'>أستلمت</span>";
                                    } else {
                                        echo "<span class='badge bg-danger'>لم تستلم</span>";
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-success text-white">بيانات الإستعاضة</div>
                        <div class="card-body">
                            <?php if (empty($replacements)): ?>
                                <p class="text-muted">لا توجد بيانات استعاضة.</p>
                            <?php else: ?>
                                <table class="table table-bordered text-center">
                                    <thead style="background-color:#5e707c; color:white;">
                                        <tr>
                                            <th>التاريخ</th>
                                            <th>المبلغ</th>
                                            <th>رقم السند</th>
                                            <th>طريقة الصرف</th>
                                            <th>آخر تعديل</th>
                                            <th>الموظف المعدل</th>
                                            <th>العملية</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($replacements as $r): ?>
                                            <tr>
                                                <td><?= orderDate((htmlspecialchars($r['replacement_date']))) ?></td>
                                                <td><?= htmlspecialchars($r['replacement_amount']) ?></td>
                                                <td>
                                                    <?php if (!empty($r['expense_id'])): ?>
                                                        <a href="expenses.php?do=ViewExpense&id=<?= urlencode($r['expense_id']) ?>&fyear=<?= urlencode($r['fyear']) ?>">
                                                            #<?= htmlspecialchars($r['expense_id']) ?>
                                                        </a>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>

                                                <td><?= htmlspecialchars($r['method']) ?></td>
                                                <td><?= htmlspecialchars($r['updated_at']) ?></td>
                                                <td><?= staff_name($pdo,  $r['updated_by'], 'updated') ?></td>

                                                <td>
                                                    <a href="loans.php?do=EditReplacement&id=<?= $r['id'] ?>" class="btn btn-primary btn-sm" title="تعديل">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    <!-- <?php if ($loan['claim_type'] === 'سلفه بسند'): ?>
                                                        <a href="loans.php?do=DeleteReplacement&id=<?= $r['id'] ?>&loan_id=<?= $loan['id'] ?>&fyear=<?= $loan['fyear'] ?>"
                                                            class="btn btn-outline-danger btn-sm"
                                                            title="حذف الإستعاضة"
                                                            onclick="return confirm('هل أنت متأكد من حذف هذه الإستعاضة؟');">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                    <?php endif; ?> -->
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php
                }
            }


            // ===================== Edit =====================
            elseif ($do == 'Edit') {
                if (!$id) {
                    echo "<p class='alert alert-danger'>السلفه غير موجود</p>";
                    exit;
                }

                $stmt = $pdo->prepare("SELECT * FROM loans WHERE id=?");
                $stmt->execute([$id]);
                $loan = $stmt->fetch();
                if (!$loan) {
                    echo "<p class='alert alert-danger'>السلفه غير موجود</p>";
                    exit;
                }

                $applicant_types = $pdo->query("SELECT * FROM applicant_types")->fetchAll();

                // جلب الجهات الطالبة المرتبطة بنوع الجهة
                $applicants = [];
                if (!empty($loan['applicant_type_id'])) {
                    $stmt = $pdo->prepare("SELECT id, applicant_name FROM applicants WHERE applicant_type_id = ?");
                    $stmt->execute([$loan['applicant_type_id']]);
                    $applicants = $stmt->fetchAll();
                }

                if ($_SERVER['REQUEST_METHOD'] == "POST") {
                    if (empty($_POST['date_taken'])) {
                        $errors['date_taken'] = "تاريخ السلفه مطلوب";
                    } else {
                        $d = DateTime::createFromFormat('Y-m-d', $_POST['date_taken']);
                        $validDate = $d && $d->format('Y-m-d') === $_POST['date_taken'];
                        if (!$validDate) $errors['date_taken'] = "صيغة التاريخ غير صحيحة، يجب أن تكون YYYY-MM-DD";
                    }

                    if (empty($_POST['applicant_type_id'])) $errors['applicant_type_id'] = "نوع الجهة الطالبة مطلوب";
                    if (empty($_POST['applicant_id'])) $errors['applicant_id'] = "الجهة الطالبة مطلوب";
                    if (empty($_POST['money_lent'])) $errors['money_lent'] = "المبلغ مطلوب";
                    if (empty($_POST['receiver_name'])) $errors['receiver_name'] = "اسم المستلم مطلوب";
                    if (empty($_POST['claim_type'])) $errors['claim_type'] = "نوع المطالبة مطلوب";
                    if (empty($_POST['reason'])) $errors['reason'] = "بيان السلفه مطلوب";
                    if (empty($_POST['phone'])) $errors['phone'] = "رقم الهاتف مطلوب";
                    if (empty($_POST['credited'])) $errors['credited'] = "حقل الإيداع مطلوب";

                    $_POST['updated_by'] = $_SESSION['username'] ?? null;



                    if (empty($errors)) {
                        $allowed = ['ref_no', 'date_taken', 'reason', 'money_lent', 'receiver_name', 'phone', 'applicant_type_id', 'applicant_id', 'claim_type', 'flag', 'credited', 'updated_by'];
                        $updates = [];
                        $params = [];
                        foreach ($allowed as $col) {
                            if (array_key_exists($col, $_POST)) {
                                $updates[] = "$col = ?";
                                $params[] = ($_POST[$col] === "" ? null : $_POST[$col]);
                            }
                        }

                        if (!empty($updates)) {
                            try {
                                $cols = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='loans'")->fetchAll(PDO::FETCH_COLUMN);
                                $realUpdates = [];
                                $realParams = [];
                                foreach ($updates as $i => $u) {
                                    $colname = explode(' =', $u)[0];
                                    if (in_array($colname, $cols)) {
                                        $realUpdates[] = $u;
                                        $realParams[] = $params[$i];
                                    }
                                }

                                if (!empty($realUpdates)) {

                                    $sql = "UPDATE loans SET " . implode(', ', $realUpdates) . " WHERE id = ?";
                                    $realParams[] = $id;
                                    $stmt = $pdo->prepare($sql);
                                    $stmt->execute($realParams);
                                }

                                $_SESSION['flash'] = 'تم تعديل السلفه رقم '  . $id . '/' . $loan['fyear'];
                                header("Location: loans.php?do=Manage");
                                exit;
                            } catch (Exception $e) {
                                $errors[] = "DB Error: " . $e->getMessage();
                            }
                        } else {
                            $_SESSION['flash'] = 'لم يتم تغيير أي بيانات';
                            header("Location: loans.php?do=Manage");
                            exit;
                        }
                    }
                }
                ?>
                <h2 class="text-center">تعديل السلفه</h2>

                <form method="POST" class="mt-4">
                    <!-- بطاقة البيانات الأساسية -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">بيانات السلفة الأساسية</div>
                        <div class="card-body row g-3">
                            <!-- رقم المرجع -->
                            <div class="col-md-4">
                                <label>رقم المرجع (اختياري)</label>
                                <input type="text" name="ref_no" class="form-control"
                                    value="<?= htmlspecialchars($_POST['ref_no'] ?? $loan['ref_no'] ?? '') ?>">
                                <?php if (isset($errors['ref_no'])) echo "<small class='text-danger'>{$errors['ref_no']}</small>"; ?>
                            </div>

                            <!-- تاريخ السلفة -->
                            <div class="col-md-4">
                                <label>تاريخ السلفة</label>
                                <input type="text" id="date_taken" name="date_taken" class="form-control" placeholder="اختر التاريخ"
                                    value="<?= htmlspecialchars($_POST['date_taken'] ?? $loan['date_taken'] ?? '') ?>">
                                <?php if (isset($errors['date_taken'])) echo "<small class='text-danger'>{$errors['date_taken']}</small>"; ?>
                            </div>

                            <!-- نوع الجهة الطالبة -->
                            <div class="col-md-4">
                                <label>نوع الجهة الطالبة</label>
                                <select name="applicant_type_id" id="applicant_type_id" class="form-select">
                                    <option value="">اختر...</option>
                                    <?php foreach ($applicant_types as $type): ?>
                                        <option value="<?= $type['id'] ?>"
                                            <?= ($_POST['applicant_type_id'] ?? $loan['applicant_type_id'] ?? '') == $type['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($type['applicant_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['applicant_type_id'])) echo "<small class='text-danger'>{$errors['applicant_type_id']}</small>"; ?>
                            </div>

                            <!-- الجهة الطالبة -->
                            <div class="col-md-4">
                                <label>الجهة الطالبة</label>
                                <select name="applicant_id" id="applicant_id" class="form-select">
                                    <option value="">اختر الجهة الطالبة</option>
                                    <?php foreach ($applicants as $app): ?>
                                        <option value="<?= $app['id'] ?>"
                                            <?= ($_POST['applicant_id'] ?? $loan['applicant_id'] ?? '') == $app['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($app['applicant_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['applicant_id'])) echo "<small class='text-danger'>{$errors['applicant_id']}</small>"; ?>
                            </div>

                            <!-- اسم المستلم -->
                            <div class="col-md-4">
                                <label>اسم المستلم</label>
                                <input type="text" name="receiver_name" class="form-control"
                                    value="<?= htmlspecialchars($_POST['receiver_name'] ?? $loan['receiver_name'] ?? '') ?>">
                                <?php if (isset($errors['receiver_name'])) echo "<small class='text-danger'>{$errors['receiver_name']}</small>"; ?>
                            </div>

                            <!-- الهاتف -->
                            <div class="col-md-4">
                                <label>الهاتف</label>
                                <input type="text" name="phone" class="form-control" pattern="\d{8}" maxlength="8" minlength="8"
                                    title="يرجى إدخال 8 أرقام فقط"
                                    value="<?= htmlspecialchars($_POST['phone'] ?? $loan['phone'] ?? '') ?>">
                                <?php if (isset($errors['phone'])) echo "<small class='text-danger'>{$errors['phone']}</small>"; ?>
                            </div>
                        </div>
                    </div>

                    <!-- بطاقة تفاصيل المطالبة -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-success text-white">تفاصيل المطالبة</div>
                        <div class="card-body row g-3">
                            <!-- المبلغ -->
                            <div class="col-md-4">
                                <label>المبلغ</label>
                                <input type="number" step="0.001" name="money_lent" class="form-control"
                                    value="<?= htmlspecialchars($_POST['money_lent'] ?? $loan['money_lent'] ?? '') ?>">
                                <?php if (isset($errors['money_lent'])) echo "<small class='text-danger'>{$errors['money_lent']}</small>"; ?>
                            </div>

                            <!-- نوع المطالبة -->
                            <div class="col-md-4">
                                <label>نوع المطالبة</label>
                                <select class="form-select" name="claim_type" id="claim_type">

                                    <?php
                                    $claims = [1 => 'دعم', 2 => 'سلفه بسند', 3 => 'سلفه بغير سند'];
                                    foreach ($claims as $key => $value): ?>
                                        <option value="<?= htmlspecialchars($value) ?>"
                                            <?= (($_POST['claim_type'] ?? $loan['claim_type'] ?? '') == $value) ? 'selected' : '' ?>>
                                            <?= $value ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['claim_type'])) echo "<small class='text-danger'>{$errors['claim_type']}</small>"; ?>
                            </div>

                            <!-- البيان -->
                            <div class="col-md-4">
                                <label>البيان</label>
                                <textarea name="reason" class="form-control"><?= htmlspecialchars($_POST['reason'] ?? $loan['reason'] ?? '') ?></textarea>
                                <?php if (isset($errors['reason'])) echo "<small class='text-danger'>{$errors['reason']}</small>"; ?>
                            </div>

                            <!-- مؤيدات الصرف -->
                            <div class="col-md-4">
                                <label>مؤيدات الصرف</label><br>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="flag" id="flag1" value="لم تستلم"
                                        <?= (($_POST['flag'] ?? $loan['flag'] ?? '') == 'لم تستلم') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="flag1">لم تستلم</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="flag" id="flag2" value="أستلمت"
                                        <?= (($_POST['flag'] ?? $loan['flag'] ?? '') == 'أستلمت') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="flag2">أستلمت</label>
                                </div>
                            </div>

                            <!-- الإيداع من وزارة المالية -->
                            <div class="col-md-4">
                                <label>الإيداع من وزارة المالية</label><br>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="credited" id="credited1" value="لم يتم الإيداع"
                                        <?= (($_POST['credited'] ?? $loan['credited'] ?? '') == 'لم يتم الإيداع') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="credited1">لم يتم الإيداع</label>
                                </div>
                                <div class="form-check form-chek-inline">
                                    <input class="form-check-input" type="radio" name="credited" id="credited2" value="تم الإيداع"
                                        <?= (($_POST['credited'] ?? $loan['credited'] ?? '') == 'تم الإيداع') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="credited2">تم الإيداع</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- زر الحفظ والرجوع -->
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-lg btn-primary px-5">✏️ تعديل السلفة</button>
                        <a href="loans.php?do=Manage">
                    </div>
                </form>

                <?php

            } elseif ($do == 'Delete') {
                // Check if both id and fyear are provided
                if (!isset($_GET['id']) || !isset($_GET['fyear'])) {
                    $_SESSION['warning'] = "بيانات غير مكتملة";
                    header("Location: loans.php?do=Manage");
                    exit;
                }

                $id = (int)$_GET['id'];
                $fyear = $_GET['fyear'];

                try {
                    $pdo->beginTransaction();

                    // First check if the loan exists
                    $stmt = $pdo->prepare("SELECT * FROM loans WHERE id = ? AND fyear = ?");
                    $stmt->execute([$id, $fyear]);
                    $loan = $stmt->fetch();

                    if (!$loan) {
                        $_SESSION['warning'] = 'السلفة غير موجودة';
                        header("Location: loans.php?do=Manage");
                        exit;
                    }

                    // Check for related records in replacements table using composite FK
                    $checkRepl = $pdo->prepare("
                        SELECT COUNT(*) as count 
                        FROM replacements 
                        WHERE loan_id = ? AND fyear = ?
                    ");

                    $checkRepl->execute([$id, $fyear]);
                    $replCount = $checkRepl->fetch(PDO::FETCH_ASSOC)['count'];

                    if ($replCount > 0) {
                        $_SESSION['danger'] = 'لا يمكن حذف أو تفريغ بيانات السلفة وذلك لوجود إستعاضات تابعه لهذه السلفة';
                        header("Location: loans.php?do=Manage");
                        exit;
                    }

                    // No replacements found - set fields to null/default values
                    $updateFields = [
                        'ref_no' => null,
                        'date_taken' => null,
                        'reason' => null,
                        'money_lent' => null,
                        'receiver_name' => null,
                        'phone' => null,
                        'applicant_type_id' => null,
                        'applicant_id' => null,
                        'expense_id' => null,
                        'flag' => 'لم تستلم',
                        'credited' => 'لم يتم الإيداع',
                        'loan_status' => 'غير مكتمل',
                        'claim_type' => null,
                        'updated_by' => $_SESSION['username'],
                        'updated_at' => date('Y-m-d H:i:s')
                    ];

                    // Build UPDATE query with both parts of composite PK
                    $updates = [];
                    $params = [];
                    foreach ($updateFields as $field => $value) {
                        $updates[] = "$field = ?";
                        $params[] = $value;
                    }

                    // Add id and fyear to WHERE clause
                    $sql = "UPDATE loans SET " . implode(', ', $updates) . " WHERE id = ? AND fyear = ?";
                    $params[] = $id;
                    $params[] = $fyear;

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);

                    if ($stmt->rowCount() > 0) {
                        $pdo->commit();
                        $_SESSION['flash'] = "تم تفريغ بيانات السلفة رقم $id/$fyear بنجاح";
                    } else {
                        $pdo->rollBack();
                        $_SESSION['warning'] = "لم يتم العثور على السلفة المحددة";
                    }

                    header("Location: loans.php?do=Manage");
                    exit;
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $_SESSION['danger'] = 'خطأ في قاعدة البيانات: ' . $e->getMessage();
                    header("Location: loans.php?do=Manage");
                    exit;
                }
            } elseif ($do == "EditReplacement") {

                if (isset($_GET['id']) && is_numeric($_GET['id'])) {

                    $id = intval($_GET['id']);

                    // جلب بيانات الاستعاضة
                    $stmt = $pdo->prepare("SELECT * FROM replacements WHERE id = ?");
                    $stmt->execute([$id]);
                    $replacement = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($replacement) {

                        $errors = [];

                        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

                            $replacement_date   = trim($_POST['replacement_date']);
                            $replacement_amount = trim($_POST['replacement_amount']);
                            $method             = trim($_POST['method']);
                            $expense_id         = isset($_POST['expense_id']) && $_POST['expense_id'] !== '' ? trim($_POST['expense_id']) : null;

                            // التحقق من الحقول
                            if (empty($replacement_date)) {
                                $errors['replacement_date'] = "يرجى إدخال تاريخ الإستعاضة.";
                            }

                            if (empty($replacement_amount)) {
                                $errors['replacement_amount'] = "يرجى إدخال مبلغ الإستعاضة.";
                            } elseif (!is_numeric($replacement_amount) || $replacement_amount <= 0) {
                                $errors['replacement_amount'] = "يرجى إدخال رقم صحيح للمبلغ.";
                            }

                            if (empty($method)) {
                                $errors['method'] = "يرجى إدخال طريقة الإستعاضة.";
                            }

                            if (!is_null($expense_id) && !is_numeric($expense_id)) {
                                $errors['expense_id'] = "رقم السند يجب أن يكون رقماً صحيحاً أو يترك فارغاً.";
                            }

                            if (empty($errors)) {

                                $loan_id = $replacement['loan_id'];
                                $fyear   = $replacement['fyear'];

                                // جلب مبلغ السلفة الأصلي
                                $loanStmt = $pdo->prepare("SELECT money_lent FROM loans WHERE id = ? AND fyear = ?");
                                $loanStmt->execute([$loan_id, $fyear]);
                                $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);

                                if ($loan) {
                                    $money_lent = (float)$loan['money_lent'];

                                    // حساب مجموع الاستعاضات باستثناء الحالية
                                    $sumStmt = $pdo->prepare("
                            SELECT COALESCE(SUM(replacement_amount), 0) AS total_replacements
                            FROM replacements
                            WHERE loan_id = ? AND fyear = ? AND id != ?
                        ");
                                    $sumStmt->execute([$loan_id, $fyear, $id]);
                                    $sumResult = $sumStmt->fetch(PDO::FETCH_ASSOC);
                                    $current_total = (float)$sumResult['total_replacements'];

                                    $new_total = $current_total + (float)$replacement_amount;

                                    if ($new_total > $money_lent) {
                                        $remaining = $money_lent - $current_total;
                                        $errors['replacement_amount'] =
                                            "❌ المبلغ المدخل يتجاوز المبلغ المسموح به. 
                                المتبقي: " . number_format($remaining, 3) .
                                            " من أصل " . number_format($money_lent, 3) . ".";
                                    } else {
                                        // ✅ تحديث جدول replacements
                                        $updateStmt = $pdo->prepare("
                                UPDATE replacements 
                                SET replacement_date = ?, 
                                    replacement_amount = ?, 
                                    method = ?, 
                                    expense_id = ?, 
                                    updated_by = ?
                                WHERE id = ?
                            ");

                                        $success = $updateStmt->execute([
                                            $replacement_date,
                                            $replacement_amount,
                                            $method,
                                            $expense_id,
                                            $_SESSION['username'],
                                            $id
                                        ]);

                                        if ($success && $updateStmt->rowCount() > 0) {

                                            // ✅ تحديث حقل updated_at
                                            $pdo->prepare("UPDATE replacements SET updated_at = NOW() WHERE id = ?")
                                                ->execute([$id]);

                                            // ✅ تحديث expense_id في جدول loans
                                            $updateLoanStmt = $pdo->prepare("
                                    UPDATE loans 
                                    SET expense_id = ? 
                                    WHERE id = ? AND fyear = ?
                                ");
                                            $updateLoanStmt->execute([$expense_id, $loan_id, $fyear]);

                                            $_SESSION['flash'] = '✅ تم تعديل بيانات الإستعاضة للسلفة رقم ' . $id . '/' . $fyear;
                                            header("Location: loans.php?do=Manage");
                                            exit;
                                        } else {
                                            $_SESSION['warning'] = "لم يتم تعديل أي بيانات.";
                                            header("Location: loans.php?do=Manage");
                                            exit;
                                        }
                                    }
                                } else {
                                    $errors['general'] = "تعذر العثور على بيانات السلفة المرتبطة.";
                                }
                            }
                        } else {
                            // عند تحميل الصفحة أول مرة
                            $replacement_date   = $replacement['replacement_date'];
                            $replacement_amount = $replacement['replacement_amount'];
                            $expense_id         = $replacement['expense_id'];
                            $method             = $replacement['method'];
                        }
                ?>

                        <!-- ✅ نموذج التعديل -->
                        <div class="container mt-5 mb-5" style="max-width: 700px;">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h3 class="mb-4 text-center text-primary">تعديل الإستعاضة</h3>

                                    <?php if (!empty($errors['general'])): ?>
                                        <div class="alert alert-danger"><?= $errors['general'] ?></div>
                                    <?php endif; ?>

                                    <form action="" method="POST" novalidate>
                                        <!-- تاريخ الإستعاضة -->
                                        <div class="mb-3">
                                            <label for="replacement_date" class="form-label">تاريخ الإستعاضة</label>
                                            <input type="date" name="replacement_date" id="replacement_date"
                                                class="form-control <?= isset($errors['replacement_date']) ? 'is-invalid' : '' ?>"
                                                value="<?= htmlspecialchars($replacement_date) ?>">
                                            <?php if (isset($errors['replacement_date'])): ?>
                                                <div class="invalid-feedback"><?= $errors['replacement_date'] ?></div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- مبلغ الإستعاضة -->
                                        <div class="mb-3">
                                            <label for="replacement_amount" class="form-label">مبلغ الإستعاضة</label>
                                            <input type="number" step="0.001" name="replacement_amount" id="replacement_amount"
                                                class="form-control <?= isset($errors['replacement_amount']) ? 'is-invalid' : '' ?>"
                                                value="<?= htmlspecialchars($replacement_amount) ?>">
                                            <?php if (isset($errors['replacement_amount'])): ?>
                                                <div class="invalid-feedback"><?= $errors['replacement_amount'] ?></div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- رقم السند -->
                                        <div class="mb-3">
                                            <label for="expense_id" class="form-label">رقم السند</label>
                                            <input type="number" name="expense_id" id="expense_id"
                                                class="form-control <?= isset($errors['expense_id']) ? 'is-invalid' : '' ?>"
                                                value="<?= htmlspecialchars($expense_id) ?>">
                                            <?php if (isset($errors['expense_id'])): ?>
                                                <div class="invalid-feedback"><?= $errors['expense_id'] ?></div>
                                            <?php else: ?>
                                                <div class="form-text">يمكن تركه فارغًا إذا لم يكن هناك سند مرتبط.</div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- طريقة الإستعاضة -->
                                        <div class="mb-3">
                                            <label for="method" class="form-label">طريقة الإستعاضة</label>
                                            <input type="text" name="method" id="method"
                                                class="form-control <?= isset($errors['method']) ? 'is-invalid' : '' ?>"
                                                value="<?= htmlspecialchars($method) ?>">
                                            <?php if (isset($errors['method'])): ?>
                                                <div class="invalid-feedback"><?= $errors['method'] ?></div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- الأزرار -->
                                        <div class="d-flex justify-content-between mt-4">
                                            <button type="submit" class="btn btn-success px-4">تحديث</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                <?php

                    } else {
                        echo "<div class='alert alert-danger'>⚠️ لا يوجد استعاضة بهذا الرقم.</div>";
                    }
                } else {
                    echo "<div class='alert alert-danger'>⚠️ رقم غير صالح.</div>";
                }
            } elseif ($do == 'ReplaceMultipleLoans') {
                // Get current page and filters
                $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                $perPage = 100;
                $offset = ($page - 1) * $perPage;

                // Get filter values
                $filter_id = isset($_GET['loan_id']) ? trim($_GET['loan_id']) : '';
                $filter_fyear = isset($_GET['fyear']) ? trim($_GET['fyear']) : '';
                $filter_month = isset($_GET['month']) ? trim($_GET['month']) : '';
                $filter_reason = isset($_GET['reason']) ? trim($_GET['reason']) : '';


                // Build WHERE clause for filters
                $where = [];
                $params = [];


                if ($filter_id !== '') {
                    $where[] = "loans.id = ?";
                    $params[] = $filter_id;
                }
                if ($filter_fyear !== '') {
                    $where[] = "YEAR(loans.date_taken) = ?";
                    $params[] = $filter_fyear;
                }
                if ($filter_month !== '') {
                    $where[] = "MONTH(loans.date_taken) = ?";
                    $params[] = $filter_month;
                }
                if ($filter_reason !== '') {
                    $where[] = "loans.reason LIKE ?";
                    $params[] = "%$filter_reason%";
                }

                if ($filter_received == '0') {
                    $where[] = "loans.flag = 'لم تستلم'";
                }


                $where[] = "loans.claim_type = 'سلفه بسند'";
                $where[] = "loans.loan_status = 'غير مكتمل'";



                $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";



                // Get total count for pagination
                $countQuery = "SELECT COUNT(*) FROM loans $whereClause";
                $stmt = $pdo->prepare($countQuery);
                $stmt->execute($params);
                $totalRecords = $stmt->fetchColumn();
                $totalPages = ceil($totalRecords / $perPage);

                // Main query with filters and pagination
                $query = "
        SELECT loans.*, applicant_types.applicant_name as applicant_type, applicants.applicant_name as applicant_name
        FROM loans
        LEFT JOIN applicant_types ON applicant_types.id = loans.applicant_type_id
        LEFT JOIN applicants ON applicants.id = loans.applicant_id
        $whereClause 
        LIMIT $perPage OFFSET $offset
    ";

                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $loans = $stmt->fetchAll();
                $count = $stmt->rowCount();

                // load all replacements and group by loan_id + fyear so we can show multiple replacements per loan
                $replacements_by_loan = [];
                try {
                    $allRepl = $pdo->query("SELECT * FROM replacements ORDER BY loan_id DESC, fyear DESC, id ASC")->fetchAll();
                    foreach ($allRepl as $r) {
                        $k = $r['loan_id'] . '_' . $r['fyear'];
                        if (!isset($replacements_by_loan[$k])) $replacements_by_loan[$k] = [];
                        $replacements_by_loan[$k][] = $r;
                    }
                } catch (Exception $e) {
                    // replacements table may not exist yet; ignore silently
                    $replacements_by_loan = [];
                }
                ?>
                <h2 class='text-center' style="margin:20px 0;">إستعاضة مجموعة سلف بسند</h2>
                <style>
                    /* blinking badge animation */
                    @keyframes blink {
                        0% {
                            opacity: 1;
                        }

                        50% {
                            opacity: 0.2;
                        }

                        100% {
                            opacity: 1;
                        }
                    }

                    .blink {
                        animation: blink 1s linear infinite;
                    }
                </style>
                <?php
                if (!empty($_SESSION['flash'])) {
                    echo "<div class='alert alert-success'>" . htmlspecialchars($_SESSION['flash']) . "</div>";
                    unset($_SESSION['flash']);
                }

                if (!empty($_SESSION['warning'])) {
                    echo "<div class='alert alert-warning'>" . htmlspecialchars($_SESSION['warning']) . "</div>";
                    unset($_SESSION['warning']);
                }

                if (!empty($_SESSION['danger'])) {
                    echo "<div class='alert alert-danger'>" . htmlspecialchars($_SESSION['danger']) . "</div>";
                    unset($_SESSION['danger']);
                }
                ?>


                <?php

                if ($count == 0):

                    echo "<p class='alert alert-danger mt-3'>لا توجد سلف مالية</p>";
                else:
                ?>

                    <?php

                    // تقوم الشيفرة التالية بتحديث حالة السلفة إلى مكتمل في حال كانت مجموع الإستعاضات لهذه السلفه تساوي المبلغ المأخوذ
                    try {
                        $query = "
        UPDATE loans
        SET loan_status = 'مكتمل'
        WHERE EXISTS (
            SELECT 1
            FROM (
                SELECT loan_id, fyear, SUM(replacement_amount) AS total_replacement
                FROM replacements
                GROUP BY loan_id, fyear
            ) AS rep
            WHERE rep.loan_id = loans.id
              AND rep.fyear = loans.fyear
              AND rep.total_replacement = loans.money_lent
        );
    ";
                        $stmt = $pdo->prepare($query);
                        $stmt->execute();
                    } catch (PDOException $e) {
                    }
                    ?>

                </div>

                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php
                            // Previous page link
                            $prevPage = $page - 1;
                            $prevDisabled = $page <= 1 ? 'disabled' : '';
                            $prevLink = "loans.php?do=Manage&page=$prevPage";
                            if ($filter_id) $prevLink .= "&loan_id=" . urlencode($filter_id);
                            if ($filter_fyear) $prevLink .= "&fyear=" . urlencode($filter_fyear);
                            if ($filter_reason) $prevLink .= "&reason=" . urlencode($filter_reason);
                            ?>
                            <li class="page-item <?= $prevDisabled ?>">
                                <a class="page-link" href="<?= $prevLink ?>" <?= $prevDisabled ? 'tabindex="-1"' : '' ?>>السابق</a>
                            </li>

                            <?php
                            // Page numbers
                            for ($i = 1; $i <= $totalPages; $i++) {
                                $active = $i == $page ? 'active' : '';
                                $link = "loans.php?do=Manage&page=$i";
                                if ($filter_id) $link .= "&loan_id=" . urlencode($filter_id);
                                if ($filter_fyear) $link .= "&fyear=" . urlencode($filter_fyear);
                                if ($filter_reason) $link .= "&reason=" . urlencode($filter_reason);
                            ?>
                                <li class="page-item <?= $active ?>">
                                    <a class="page-link" href="<?= $link ?>"><?= $i ?></a>
                                </li>
                            <?php } ?>

                            <?php
                            // Next page link
                            $nextPage = $page + 1;
                            $nextDisabled = $page >= $totalPages ? 'disabled' : '';
                            $nextLink = "loans.php?do=Manage&page=$nextPage";
                            if ($filter_id) $nextLink .= "&loan_id=" . urlencode($filter_id);
                            if ($filter_fyear) $nextLink .= "&fyear=" . urlencode($filter_fyear);
                            if ($filter_reason) $nextLink .= "&reason=" . urlencode($filter_reason);
                            ?>
                            <li class="page-item <?= $nextDisabled ?>">
                                <a class="page-link" href="<?= $nextLink ?>" <?= $nextDisabled ? 'tabindex="-1"' : '' ?>>التالي</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

                <div style="width:95%; margin:10px auto;">

                    <?php
                    // Handle form submission
                    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                        $fieldErrors = [];
                        $selected_loans = [];
                        $total_amount = 0;

                        // Check for reserved expense record
                        $fyear = date('Y');
                        $stmt = $pdo->prepare("SELECT * FROM expenses WHERE fyear = ? AND created_at IS NULL AND booked_by = ? AND is_booked = 1 ORDER BY id ASC LIMIT 1");
                        $stmt->execute([$fyear, $_SESSION['username']]);

                        if ($stmt->rowCount() != 1) {
                            $_SESSION['flash'] = 'لا يمكن إجراء إستعاضة لسلفه بسند في حال عدم وجود سند محجوز.';
                            header('Location: ' . $_SERVER['PHP_SELF'] . '?do=ReplaceMultipleLoans');
                            exit;
                        }

                        $expense_record = $stmt->fetch();

                        // Validate selected loans
                        if (!isset($_POST['loan_ids']) || empty($_POST['loan_ids'])) {
                            $fieldErrors[] = 'يجب إختيار سلفة واحدة على الأقل.';
                        } else {
                            foreach ($_POST['loan_ids'] as $loan_id) {
                                $date = $_POST['replacement_date'][$loan_id] ?? '';
                                $amount = $_POST['replacement_amount'][$loan_id] ?? '';

                                if (empty($date)) {
                                    $fieldErrors[] = "تاريخ الإستعاضة مطلوب للسلفة رقم $loan_id";
                                } else {
                                    // Validate date format
                                    $d = DateTime::createFromFormat('Y-m-d', $date);
                                    if (!$d || $d->format('Y-m-d') !== $date) {
                                        $fieldErrors[] = "تاريخ الإستعاضة غير صالح للسلفة رقم $loan_id";
                                    }
                                }

                                if (empty($amount)) {
                                    $fieldErrors[] = "مبلغ الإستعاضة مطلوب للسلفة رقم $loan_id";
                                } else if (!is_numeric($amount) || $amount <= 0) {
                                    $fieldErrors[] = "مبلغ الإستعاضة غير صالح للسلفة رقم $loan_id";
                                } else {
                                    // Validate amount doesn't exceed loan amount
                                    $stmt = $pdo->prepare("SELECT money_lent FROM loans WHERE id = ? AND fyear = ?");
                                    $stmt->execute([$loan_id, $_POST['fyears'][$loan_id]]);
                                    $loan = $stmt->fetch();

                                    if ($amount > $loan['money_lent']) {
                                        $fieldErrors[] = "مبلغ الإستعاضة يتجاوز مبلغ السلفة رقم $loan_id";
                                    }

                                    $total_amount += floatval($amount);
                                }

                                $selected_loans[] = [
                                    'id' => $loan_id,
                                    'fyear' => $_POST['fyears'][$loan_id],
                                    'replacement_date' => $date,
                                    'replacement_amount' => $amount
                                ];
                            }
                        }

                        if (empty($fieldErrors)) {
                            try {
                                $pdo->beginTransaction();

                                // Insert replacement records
                                $stmt = $pdo->prepare("INSERT INTO replacements (loan_id, fyear, method, replacement_date, replacement_amount, expense_id) VALUES (?, ?, ?, ?, ?, ?)");

                                foreach ($selected_loans as $loan) {
                                    $stmt->execute([
                                        $loan['id'],
                                        $loan['fyear'],
                                        'سلفه بسند',
                                        $loan['replacement_date'],
                                        $loan['replacement_amount'],
                                        $expense_record['id']
                                    ]);
                                }

                                $pdo->commit();

                                // Redirect to expenses.php with parameters
                                $amount = number_format($total_amount, 3, '.', '');
                                $note = urlencode('إعادة سلفه لحساب 15%:');
                                header("Location: expenses.php?do=Expense&id={$expense_record['id']}&fyear={$expense_record['fyear']}&amount={$amount}&note={$note}");
                                exit;
                            } catch (Exception $e) {
                                $pdo->rollBack();
                                $fieldErrors[] = 'حدث خطأ أثناء حفظ البيانات: ' . $e->getMessage();
                            }
                        }

                        if (!empty($fieldErrors)) {
                            echo '<div class="alert alert-danger"><ul class="mb-0">';
                            foreach ($fieldErrors as $error) {
                                echo "<li>$error</li>";
                            }
                            echo '</ul></div>';
                        }
                    }
                    ?>

                    <form method="POST" id="replacementForm" class="needs-validation" novalidate>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover text-center align-middle" id="loans">
                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th style="width: 50px;">م</th>
                                        <th>رقم السلفة</th>
                                        <th>تاريخ السلفه</th>
                                        <th>البيان</th>
                                        <th>المبلغ</th>
                                        <th>المستلم</th>
                                        <th>حالة السلفة</th>
                                        <th>تفاصيل الإستعاضة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $i = 1;
                                    if ($loans):
                                        foreach ($loans as $loan):
                                            $key = $loan['id'] . '_' . $loan['fyear'];
                                            $repls = $replacements_by_loan[$key] ?? [];

                                            // Calculate remaining amount
                                            $total_replaced = 0;
                                            foreach ($repls as $r) {
                                                $total_replaced += floatval($r['replacement_amount']);
                                            }
                                            $remaining = floatval($loan['money_lent']) - $total_replaced;
                                    ?>
                                            <tr>
                                                <td><?= $i ?></td>
                                                <td><?= $loan['id'] . '/' . $loan['fyear'] ?></td>
                                                <td><?= orderDate(htmlspecialchars($loan['date_taken'])) ?></td>
                                                <td><?= htmlspecialchars($loan['reason']) ?></td>
                                                <td>
                                                    المبلغ الأصلي: <?= number_format($loan['money_lent'], 3) ?><br>
                                                    المتبقي: <?= number_format($remaining, 3) ?>
                                                </td>
                                                <td><?= htmlspecialchars($loan['receiver_name']) ?></td>
                                                <td>
                                                    <?php if ($loan['loan_status'] === 'مكتمل'): ?>
                                                        <span class="badge bg-success">مكتمل</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">غير مكتمل</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <div class="form-check d-inline-block mb-2">
                                                        <input type="checkbox" class="form-check-input loan-checkbox"
                                                            name="loan_ids[]"
                                                            value="<?= $loan['id'] ?>"
                                                            id="loan_<?= $loan['id'] ?>"
                                                            <?= isset($_POST['loan_ids']) && in_array($loan['id'], $_POST['loan_ids']) ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="loan_<?= $loan['id'] ?>">إختيار</label>
                                                    </div>
                                                    <div class="replacement-fields" style="display: <?= isset($_POST['loan_ids']) && in_array($loan['id'], $_POST['loan_ids']) ? 'block' : 'none' ?>;">
                                                        <input type="text"
                                                            name="replacement_date[<?= $loan['id'] ?>]"
                                                            class="form-control mb-2 replacement_date_multiple"
                                                            placeholder="تاريخ الإستعاضة"
                                                            value="<?= $_POST['replacement_date'][$loan['id']] ?? '' ?>">
                                                        <input type="number"
                                                            name="replacement_amount[<?= $loan['id'] ?>]"
                                                            class="form-control"
                                                            placeholder="مبلغ الإستعاضة"
                                                            step="0.001"
                                                            min="0.001"
                                                            max="<?= $remaining ?>"
                                                            value="<?= $_POST['replacement_amount'][$loan['id']] ?? '' ?>">
                                                        <input type="hidden" name="fyears[<?= $loan['id'] ?>]" value="<?= $loan['fyear'] ?>">
                                                        <div class="text-muted small mt-1">الحد الأقصى: <?= number_format($remaining, 3) ?></div>
                                                    </div>
                                                </td>
                                            </tr>
                                    <?php
                                            $i++;
                                        endforeach;
                                    endif;
                                    ?>
                                </tbody>
                            </table>

                            <div class="text-center mt-3">
                                <button type="submit" class="btn btn-success btn-md">متابعة إلى صفحة المصروفات</button>
                            </div>
                    </form>
                </div>

                <!-- JavaScript -->
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const checkboxes = document.querySelectorAll('.loan-checkbox');
                        checkboxes.forEach(chk => {
                            chk.addEventListener('change', function() {
                                const fields = this.closest('td').querySelector('.replacement-fields');
                                if (this.checked) {
                                    fields.style.display = 'block';
                                } else {
                                    fields.style.display = 'none';
                                    // امسح القيم عند إلغاء التحديد
                                    fields.querySelectorAll('input').forEach(input => {
                                        if (input.type !== 'hidden') input.value = '';
                                    });
                                }
                            });
                        });
                    });
                </script>

            <?php endif; ?>


        <?php
                //} elseif (isset($_GET['do']) && $_GET['do'] === 'DeleteReplacement') {
                //         if (!isset($_GET['id']) || !isset($_GET['loan_id']) || !isset($_GET['fyear'])) {
                //             $_SESSION['warning'] = "بيانات غير مكتملة لحذف الإستعاضة";
                //             header("Location: loans.php?do=Manage");
                //             exit;
                //         }

                //         $id = (int) $_GET['id'];
                //         $loan_id = (int) $_GET['loan_id'];
                //         $fyear = $_GET['fyear'];

                //         try {
                //             // ✅ التحقق من نوع السلفة
                //             $stmt = $pdo->prepare("SELECT claim_type FROM loans WHERE id = ? AND fyear = ?");
                //             $stmt->execute([$loan_id, $fyear]);
                //             $loan = $stmt->fetch();

                //             if (!$loan || $loan['claim_type'] !== 'سلفه بسند') {
                //                 $_SESSION['warning'] = "لا يمكن حذف الإستعاضة - السلفة ليست من نوع سلفه بسند";
                //                 header("Location: loans.php?do=ShowLoan&id={$loan_id}&fyear={$fyear}");
                //                 exit;
                //             }

                //             // ✅ جلب بيانات الاستعاضة لمعرفة السند المرتبط
                //             $stmt = $pdo->prepare("SELECT expense_id FROM replacements WHERE id = :id");
                //             $stmt->execute([':id' => $id]);
                //             $replacement = $stmt->fetch(PDO::FETCH_ASSOC);

                //             if (!$replacement) {
                //                 $_SESSION['warning'] = "لم يتم العثور على بيانات الإستعاضة المحددة.";
                //                 header("Location: loans.php?do=Manage");
                //                 exit;
                //             }

                //             $expense_id = (int)$replacement['expense_id'];

                //             // ✅ بدء المعاملة
                //             $pdo->beginTransaction();

                //             // 1️⃣ حذف الطلبات المرتبطة بالسند (requests)
                //             if ($expense_id) {
                //                 $delReq = $pdo->prepare("DELETE FROM requests WHERE expenses_id = :expense_id AND fyear = :fyear");
                //                 $delReq->execute([
                //                     ':expense_id' => $expense_id,
                //                     ':fyear' => $fyear
                //                 ]);
                //             }

                //             // 2️⃣ تفريغ السند (expenses) مع إبقاء الحجز كما هو
                //             if ($expense_id) {
                //                 $null = NULL;
                //                 //$booked = 1; // ✅ يبقى محجوز
                //                 $completed = 0;
                //                // $booked_by = $_SESSION['username'] ?? NULL;

                //         $sql = "UPDATE expenses SET
                //         fmonth = :null,
                //         beneficiary_type = :null,
                //         itemid = :null,
                //         beneficiary_id = :null,
                //         money_expensed = :null,
                //         computer_id = :null,
                //         sday = :null,
                //         smonth = :null,
                //         syear = :null,
                //         eday = :null,
                //         emonth = :null,
                //         eyear = :null,
                //         reason = :null,
                //         note = :null,
                //         created_at = :null,
                //         created_by = :null,
                //         updated_at = :null,
                //         updated_by = :null,
                //         is_completed = :completed
                //         -- is_booked = :booked,
                //         -- booked_by = :booked_by
                //         WHERE id = :id AND fyear = :fyear";

                //                 $stmt = $pdo->prepare($sql);
                //                 $stmt->execute([
                //                     ':null' => $null,
                //                     ':completed' => $completed,
                //                     // ':booked' => $booked,
                //                     // ':booked_by' => $booked_by,
                //                     ':id' => $expense_id,
                //                     ':fyear' => $fyear
                //                 ]);
                //             }

                //             // 3️⃣ حذف الاستعاضة من replacements
                //             $stmt = $pdo->prepare("DELETE FROM replacements WHERE id = :id");
                //             $stmt->execute([':id' => $id]);

                //             // 4️⃣ تحديث السلفة المرتبطة وتفريغ حقل expense_id
                //             $stmt = $pdo->prepare("
                //     UPDATE loans
                //     SET flag = 'لم تستلم',
                //         credited = 'لم يتم الإيداع',
                //         loan_status = 'غير مكتمل',
                //         expense_id = NULL
                //     WHERE id = :loan_id AND fyear = :fyear
                // ");
                //             $stmt->execute([
                //                 ':loan_id' => $loan_id,
                //                 ':fyear' => $fyear
                //             ]);

                //             // 5️⃣ إنهاء المعاملة
                //             $pdo->commit();

                //             $_SESSION['flash'] = "✅ تم حذف الإستعاضة وتحديث السلفة وتفريغ السند (مع بقاء الحجز) وحذف الطلبات بنجاح.";
                //         } catch (PDOException $e) {
                //             if ($pdo->inTransaction()) {
                //                 $pdo->rollBack();
                //             }
                //             error_log("DeleteReplacement Error: " . $e->getMessage());
                //             $_SESSION['warning'] = "حدث خطأ أثناء عملية الحذف أو تحديث البيانات.";
                //         }

                //         header("Location: loans.php?do=Manage");
                //         exit;
                //     }


            }
            require_once "./includes/footer.php";
        ?>