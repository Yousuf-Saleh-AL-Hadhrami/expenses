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

    // -------- إعداد الفلاتر والقيم الافتراضية --------
    $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

    // فلاتر من الـ GET
    $filter_money = isset($_GET['money']) ? trim($_GET['money']) : '';
    $filter_fyear = isset($_GET['fyear']) ? trim($_GET['fyear']) : date("Y");
    $filter_month = isset($_GET['month']) ? trim($_GET['month']) : '';
    $filter_reason = isset($_GET['reason']) ? trim($_GET['reason']) : '';
    $filter_loan_number = isset($_GET['loan_number']) ? trim($_GET['loan_number']) : '';
    $filter_applicant_name = isset($_GET['applicant_name']) ? trim($_GET['applicant_name']) : '';
    $filter_received = isset($_GET['flag']) ? trim($_GET['flag']) : ''; // توافق مع flag=0

    // تطبيع الأرقام العربية/الهندية إن توفرت الدالة
    if (function_exists('normalizeDigits')) {
        $filter_money = normalizeDigits($filter_money);
        $filter_fyear = normalizeDigits($filter_fyear);
        $filter_month = normalizeDigits($filter_month);
    }

    // -------- بناء شروط WHERE ومعاملات PDO --------
    $perPage = 100;
    $offset = ($page - 1) * $perPage;
    $where = ["loans.fyear = :fyear"];
    $params = [':fyear' => (int) $filter_fyear];

    if ($filter_month !== '' && ctype_digit($filter_month)) {
        $where[] = "MONTH(loans.date_taken) = :month";
        $params[':month'] = (int) $filter_month;
    }

    if ($filter_money !== '') {
        // بحث دقيق بالمبلغ
        $where[] = "loans.money_lent = :money_lent";
        $params[':money_lent'] = $filter_money;
    }

    if ($filter_reason !== '') {
        // بحث جزئي بالبيان
        $where[] = "loans.reason LIKE :reason";
        $params[':reason'] = "%{$filter_reason}%";
    }

    if ($filter_loan_number !== '') {
        // بحث دقيق برقم السلفة (id/fyear)
        $parts = explode('/', $filter_loan_number);
        if (count($parts) == 2 && ctype_digit($parts[0]) && ctype_digit($parts[1])) {
            $where[] = "loans.id = :loan_id AND loans.fyear = :loan_fyear";
            $params[':loan_id'] = (int) $parts[0];
            $params[':loan_fyear'] = (int) $parts[1];
        } elseif (count($parts) == 1 && ctype_digit($parts[0])) {
            // إذا أدخل المستخدم رقم السلفة فقط بدون السنة المالية
            $where[] = "loans.id = :loan_id_only";
            $params[':loan_id_only'] = (int) $parts[0];
        }
    }

    if ($filter_applicant_name !== '') {
        // بحث جزئي باسم الجهة الطالبة
        $where[] = "applicants.applicant_name LIKE :applicant_name";
        $params[':applicant_name'] = "%{$filter_applicant_name}%";
    }

    if ($filter_received === '0') {
        // flag=0 => لم تستلم
        $where[] = "loans.flag = 'لم تستلم'";
    }

    $whereSql = implode(' AND ', $where);

    // -------- العدّ الكلي للنتائج المفلترة --------
    $countSql = "
        SELECT COUNT(*) AS c
        FROM loans
        LEFT JOIN applicants ON applicants.id = loans.applicant_id
        WHERE {$whereSql}";
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $k => $v) {
        $type = is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $countStmt->bindValue($k, $v, $type);
    }
    $countStmt->execute();
    $totalCount = (int) $countStmt->fetchColumn();

    // -------- جلب بيانات الصفحة الحالية --------
    $dataSql = "
    SELECT 
        loans.*,
        applicant_types.applicant_name AS applicant_type,
        applicants.applicant_name      AS applicant_name,
        expenses.id                    AS expense_id_from_expenses,
        (
            SELECT MAX(r.expense_id)
            FROM replacements r
            WHERE r.loan_id = loans.id
              AND r.fyear   = loans.fyear
        ) AS expense_id_from_replacement
    FROM loans
    LEFT JOIN applicant_types ON applicant_types.id = loans.applicant_type_id
    LEFT JOIN applicants      ON applicants.id = loans.applicant_id
    LEFT JOIN expenses        ON expenses.id   = loans.expense_id AND expenses.fyear = loans.fyear
    WHERE {$whereSql}
    ORDER BY loans.id ASC
    LIMIT :limit OFFSET :offset";

    $dataStmt = $pdo->prepare($dataSql);
    foreach ($params as $k => $v) {
        $type = is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $dataStmt->bindValue($k, $v, $type);
    }
    $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $dataStmt->execute();
    $loans = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    // -------- المجاميع (حسب الفلاتر الحالية) --------
    $totalsSql = "
        SELECT 
            COUNT(*) AS total_loans,
            COALESCE(SUM(CASE WHEN claim_type = 'دعم' THEN money_lent ELSE 0 END), 0) AS total_support,
            SUM(CASE WHEN flag = 'لم تستلم' THEN 1 ELSE 0 END) AS pending_receipts
        FROM loans
        LEFT JOIN applicants ON applicants.id = loans.applicant_id
        WHERE {$whereSql}";
    $totalsStmt = $pdo->prepare($totalsSql);
    foreach ($params as $k => $v) {
        $type = is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $totalsStmt->bindValue($k, $v, $type);
    }
    $totalsStmt->execute();
    $totals = $totalsStmt->fetch(PDO::FETCH_ASSOC);

    // -------- مُساعد لبناء رابط ترقيم يحافظ على الفلاتر --------
    function buildPageUrl(array $extra = [])
    {
        $base = [
            'do' => 'Manage',
            'fyear' => $_GET['fyear'] ?? date('Y'),
            'month' => $_GET['month'] ?? '',
            'money' => $_GET['money'] ?? '',
            'applicant_name' => $_GET['applicant_name'] ?? '',
            'reason' => $_GET['reason'] ?? '',
            'flag' => $_GET['flag'] ?? '',
        ];
        $q = array_merge($base, $extra);
        return 'loans.php?' . http_build_query($q);
    }

    // =====================================================================
    // NEW: تحميل كل الإستعاضات لنتائج الصفحة الحالية دفعة واحدة (لأعمدة الجدول)
    // =====================================================================
    $replacementsMap = []; // loan_id => array of replacements rows
    if (!empty($loans)) {
        $loanIds = array_column($loans, 'id');

        // بناء placeholders ديناميكي لـ IN
        $placeholders = implode(',', array_fill(0, count($loanIds), '?'));

        $sqlRepl = "
            SELECT 
                loan_id,
                replacement_amount,
                replacement_date,
                method,
                expense_id
            FROM replacements
            WHERE fyear = ? AND loan_id IN ($placeholders)
            ORDER BY replacement_date ASC, id ASC
        ";

        $stmtRepl = $pdo->prepare($sqlRepl);

        // bind: أولاً fyear ثم قائمة loan_ids
        $bindParams = array_merge([(int) $filter_fyear], array_map('intval', $loanIds));
        $stmtRepl->execute($bindParams);

        while ($r = $stmtRepl->fetch(PDO::FETCH_ASSOC)) {
            $lid = (int) $r['loan_id'];
            if (!isset($replacementsMap[$lid])) {
                $replacementsMap[$lid] = [];
            }
            $replacementsMap[$lid][] = $r;
        }
    }
    ?>
    <!-- تنسيقات جمالية للصف المكتمل وبادج "مكتملة" -->

    <div class="card shadow-sm mb-4 mt-2">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="mb-0 text-primary">
                    <i class="fa-solid fa-hand-holding-dollar me-2"></i>السلف المالية
                </h3>
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-user text-secondary me-2"></i>
                    <span class="fw-bold"><?= htmlspecialchars($_SESSION['username'] ?? '') ?></span>
                </div>
            </div>
        </div>
    </div>

    <?php
    // رسائل التنبيه من السيشن
    $alertTypes = ['flash' => 'success', 'success' => 'success', 'warning' => 'warning', 'danger' => 'danger'];
    foreach ($alertTypes as $key => $class) {
        if (isset($_SESSION[$key])) {
            echo "<div class='alert alert-{$class}'>" . htmlspecialchars($_SESSION[$key]) . "</div>";
            unset($_SESSION[$key]);
        }
    }
    ?>

    <!-- بطاقة الفلاتر -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            <i class="fa-solid fa-filter me-2"></i>فلترة البحث
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3" id="filtersForm">
                <input type="hidden" name="do" value="Manage">

                <div class="col-md-2">
                    <label class="form-label fw-bold">السنة المالية</label>
                    <select name="fyear" class="form-select" id="fyear">
                        <?php
                        $startYear = 2024;
                        $currentYear = (int) date("Y");
                        $selectedYear = $_GET['fyear'] ?? $currentYear;
                        for ($year = $startYear; $year <= $currentYear; $year++) {
                            $sel = ($selectedYear == $year) ? "selected" : "";
                            echo "<option value=\"{$year}\" {$sel}>{$year}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">الشهر</label>
                    <select name="month" class="form-select" id="month">
                        <option value="" <?= $filter_month === '' ? 'selected' : '' ?>>الكل</option>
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
                        foreach ($months as $num => $name) {
                            $sel = ($filter_month == (string) $num) ? "selected" : "";
                            echo "<option value=\"{$num}\" {$sel}>{$name}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">المبلغ</label>
                    <input type="text" name="money" class="form-control" value="<?= htmlspecialchars($filter_money) ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">الجهة الطالبة</label>
                    <input type="text" name="applicant_name" class="form-control"
                        value="<?= htmlspecialchars($filter_applicant_name) ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">رقم السلفه</label>
                    <input type="text" name="loan_number" class="form-control"
                        value="<?= htmlspecialchars($filter_loan_number) ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold">البيان</label>
                    <input type="text" name="reason" class="form-control" value="<?= htmlspecialchars($filter_reason) ?>">
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> بحث
                    </button>
                </div>
            </form>

            <!-- البطاقات الثلاث (مجاميع حسب الفلاتر الحالية) -->
            <div class="row mb-4 mt-3">
                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-body text-white" style="background-color:#6c5ce7;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="card-title mb-2"><i class="fa-solid fa-calculator me-2"></i>إجمالي السلف</h6>
                                    <h4 class="mb-0"> <?= (int) ($totals['total_loans'] ?? 0) ?> </a></h4>
                                </div>
                                <i class="fa-solid fa-chart-line fa-2x text-white-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-body text-white" style="background-color:#ff7675;">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="card-title mb-2"><i class="fa-solid fa-hand-holding-dollar me-2"></i>إجمالي
                                        الدعم</h6>
                                    <h4 class="mb-0"><?= number_format((float) ($totals['total_support'] ?? 0), 2) ?></h4>
                                </div>
                                <i class="fa-solid fa-coins fa-2x text-white-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
<div class="col-lg-4">
    <div class="card shadow-sm">
        <div class="card-body text-white" style="background-color:#e84393;">
            <div class="d-flex justify-content-between align-items-start">

                <div>
                    <h6 class="card-title mb-2">
                        <i class="fa-solid fa-file-invoice me-2"></i>
                        مؤيدات الصرف (غير المستلمة)
                    </h6>

                    <h4 class="mb-0">
                        <a href="<?= buildPageUrl(['flag' => '0', 'page' => 1]) ?>"
                           class="text-white text-decoration-none">
                            <?= (int)($totals['pending_receipts'] ?? 0) ?>
                        </a>
                    </h4>
                </div>

                <i class="fa-solid fa-clock fa-2x text-white-50"></i>

            </div>
        </div>
    </div>
</div>
            <!-- أزرار العمليات -->
            <div class="my-2 d-flex gap-2">
                <!-- تصدير مع المحافظة على الفلاتر الحالية -->
                <button onclick="exportExpenses();" class="btn btn-success btn-sm">
                    <i class="fa-solid fa-file-csv me-1"></i> تصدير ملف إكسل
                </button>

                <a href="loans.php?do=Add" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-plus me-1"></i> إضافة سلفه
                </a>

                <a href="loans.php?do=ReplaceMultipleLoans" class="btn btn-warning btn-sm">
                    <i class="fa-solid fa-exchange-alt me-1"></i> إستعاضة مجموعة سلف بسند
                </a>
            </div>

            <!-- جدول النتائج -->
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">
                    <div class="d-flex justify-content-between align-items-center">
                        <div><i class="fa-solid fa-table me-2"></i>قائمة السلف المالية</div>
                    </div>
                </div>

                <style>
                    /* الصف المكتمل – أخضر Bootstrap 5 */
                    .table-striped tbody tr.row-complete>td {
                        background-color: #d1e7dd;
                        /* success-bg-subtle */
                        color: #0f5132;
                        /* success-text */
                        border-color: #badbcc;
                        transition: background-color 0.2s ease-in-out;
                    }

                    /* hover للصف المكتمل */
                    .table-hover tbody tr.row-complete:hover>td {
                        background-color: #bcd0c7 !important;
                    }

                    /* بادج مكتمل */
                    .badge-success-soft {
                        background-color: #198754;
                        /* success */
                        color: #fff;
                        padding: 0.35em 0.65em;
                        border-radius: 3px;
                        font-size: 0.85em;
                        font-weight: 600;
                    }
                </style>

                <div class="card-body p-0">
                    <?php if ($totalCount > 0): ?>

                        <!-- ترقيم الصفحات -->
                        <?php
                        $totalPages = max(1, (int) ceil($totalCount / $perPage));
                        if ($totalPages > 1):
                            ?>
                            <nav aria-label="Page navigation" class="my-3">
    <ul class="pagination justify-content-center">

        <?php
        $prevPage = max(1, $page - 1);
        $nextPage = min($totalPages, $page + 1);
        ?>

        <!-- Previous -->
        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= buildPageUrl(['page' => $prevPage]) ?>">«</a>
        </li>

        <!-- Pages -->
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <li class="page-item <?= ($p == $page) ? 'active' : '' ?>">
                <a class="page-link" href="<?= buildPageUrl(['page' => $p]) ?>">
                    <?= $p ?>
                </a>
            </li>
        <?php endfor; ?>

        <!-- Next -->
        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= buildPageUrl(['page' => $nextPage]) ?>">»</a>
        </li>

    </ul>
</nav>
                        <?php endif; ?>

                        <div class="table-responsive" id="tableContainer">

                            <table class="table table-hover table-striped mb-0 text-center align-middle" id="table1">
                                <thead class="bg-light"
                                    style="vertical-align:middle !important; background-color:#5c5974 !important; color:white;">
                                    <tr>
                                        <th>م</th>
                                        <th>Ref No</th>
                                        <th>رقم السلفة</th>
                                        <th>تاريخ السلفة</th>
                                        <th>البيان</th>
                                        <th>المبلغ</th>
                                        <th>المستلم</th>
                                        <th>الهاتف</th>
                                        <th>الجهة الطالبة</th>
                                        <th>نوع المطالبة</th>
                                        <th>تاريخ الإستعاضة</th>
                                        <th>مبلغ الإستعاضة</th>
                                        <th>رقم سند الإستعاضة</th>
                                        <th>مؤيدات الصرف</th>
                                        <th>حالة السلفة</th>
                                        <th>الإيداع من وزارة المالية</th>
                                        <th>العملية</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php
                                    $counter = $offset + 1;

                                    foreach ($loans as $loan):

                                        $idVal = (int) $loan['id'];
                                        $fyearRaw = (string) $loan['fyear'];
                                        $loanLabel = $idVal . '/' . $fyearRaw;

                                        $refNo = htmlspecialchars($loan['ref_no'] ?? '');
                                        $dateTaken = htmlspecialchars($loan['date_taken'] ?? '');
                                        $reasonTxt = htmlspecialchars($loan['reason'] ?? '');
                                        $moneyLent = number_format((float) ($loan['money_lent'] ?? 0), 2);
                                        $receiver = htmlspecialchars($loan['recipient_name'] ?? ($loan['receiver_name'] ?? ''));
                                        $phone = htmlspecialchars($loan['phone'] ?? '');
                                        $appName = htmlspecialchars($loan['applicant_name'] ?? '');
                                        $claimType = htmlspecialchars($loan['claim_type'] ?? '');

                                        // ===== حالة السلفة =====
                                        $loanStatusRaw = trim((string) ($loan['loan_status'] ?? ''));
                                        $isCompleted = ($loanStatusRaw === 'مكتمل');
                                        $rowClass = $isCompleted ? 'row-complete' : '';

                                        $loanStatusDisplay = $isCompleted
                                            ? "<span class='badge bg-success'>مكتمل</span>"
                                            : htmlspecialchars($loanStatusRaw);

                                        // ===== مؤيدات الصرف =====
                                        $flagRaw = trim((string) ($loan['flag'] ?? ''));
                                        $voucherBadge = ($flagRaw === 'أستلمت')
                                            ? "<span class='badge bg-success'>أستلمت</span>"
                                            : "<span class='badge bg-danger'>لم تستلم</span>";

                                        // ===== الإيداع =====
                                        $creditedRaw = trim((string) ($loan['credited'] ?? ''));
                                        if ($claimType === 'سلفه بسند') {
                                            $ministryDepositBadge = ($creditedRaw === 'تم الإيداع')
                                                ? "<span class='badge bg-success'>تم الإيداع</span>"
                                                : "<span class='badge bg-danger'>لم يتم الإيداع</span>";
                                        } else {
                                            $ministryDepositBadge = '-';
                                        }

                                        // ===== الاستعاضات =====
                                        $replsForLoan = $replacementsMap[$idVal] ?? [];
                                        $datesHtml = $amountsHtml = '—';

                                        if (!empty($replsForLoan)) {

                                            // ===== تاريخ الإستعاضة + نوعها =====
                                            ob_start();
                                            echo '<ul class="mb-0 ps-3 text-start">';
                                            foreach ($replsForLoan as $r) {

                                                $dt = !empty($r['replacement_date'])
                                                    ? htmlspecialchars((new DateTime($r['replacement_date']))->format('Y-m-d'))
                                                    : '—';

                                                $method = !empty($r['method'])
                                                    ? htmlspecialchars($r['method'])
                                                    : '';

                                                echo "<li>
                                                    {$dt}
                                                    " . ($method ? "<br><small class='text-muted'>({$method})</small>" : '') . "
                                                </li>";
                                            }
                                            echo '</ul>';
                                            $datesHtml = ob_get_clean();

                                            // ===== مبلغ الإستعاضة + (method) =====
                                            ob_start();
                                            echo '<ul class="mb-0 ps-3 text-start">';
                                            foreach ($replsForLoan as $r) {

                                                $amt = isset($r['replacement_amount']) && is_numeric($r['replacement_amount'])
                                                    ? number_format((float) $r['replacement_amount'], 3)
                                                    : '—';

                                                $method = !empty($r['method'])
                                                    ? htmlspecialchars($r['method'])
                                                    : '';

                                                echo "<li>{$amt}" . ($method ? " <small class='text-muted'>({$method})</small>" : '') . "</li>";
                                            }
                                            echo '</ul>';
                                            $amountsHtml = ob_get_clean();
                                        }

                                        // ==========================================================
                                        // ✅ رقم السند:
                                        // يعرض expense_id من جدول loans
                                        // ويعرض expense_id من جدول replacements
                                        // مع منع التكرار
                                        // ==========================================================
                                        $expenseLinks = [];

                                        // 1) رقم السند المباشر الموجود في جدول loans
                                        if (!empty($loan['expense_id'])) {
                                            $expenseLinks[] = $loan['expense_id'];
                                        }

                                        // 2) أرقام السندات الموجودة في جدول replacements
                                        foreach ($replsForLoan as $r) {
                                            if (!empty($r['expense_id'])) {
                                                $expenseLinks[] = $r['expense_id'];
                                            }
                                        }

                                        // إزالة التكرار
                                        $expenseLinks = array_values(array_unique($expenseLinks));

                                        ?>
                                        <tr class="<?= $rowClass ?>">
                                            <td><?= $counter ?></td>
                                            <td><?= $refNo ?></td>
                                            <td><?= htmlspecialchars($loanLabel) ?></td>
                                            <td><?= printGoodDate($dateTaken) ?></td>
                                            <td class="text-start"><?= $reasonTxt ?></td>
                                            <td><?= $moneyLent ?></td>
                                            <td><?= $receiver ?></td>
                                            <td><?= $phone ?></td>
                                            <td><?= $appName ?></td>
                                            <td><?= $claimType ?></td>
                                            <td><?= $datesHtml ?></td>
                                            <td><?= $amountsHtml ?></td>

                                            <td>
                                                <?php if (!empty($expenseLinks)): ?>

                                                    <?php if (count($expenseLinks) == 1): ?>

                                                        <a
                                                            href="expenses.php?do=ViewExpense&id=<?= htmlspecialchars($expenseLinks[0]) ?>&fyear=<?= htmlspecialchars($fyearRaw) ?>">
                                                            <?= htmlspecialchars($expenseLinks[0]) ?>
                                                        </a>

                                                    <?php else: ?>

                                                        <ul class="mb-0 ps-3 text-start">
                                                            <?php foreach ($expenseLinks as $expId): ?>
                                                                <li>
                                                                    <a
                                                                        href="expenses.php?do=ViewExpense&id=<?= htmlspecialchars($expId) ?>&fyear=<?= htmlspecialchars($fyearRaw) ?>">
                                                                        <?= htmlspecialchars($expId) ?>
                                                                    </a>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>

                                                    <?php endif; ?>

                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>

                                            <td><?= $voucherBadge ?></td>
                                            <td><?= $loanStatusDisplay ?></td>
                                            <td><?= $ministryDepositBadge ?></td>
<td>
    <div class="d-inline-flex gap-1">

        <a href="loans.php?do=Edit&id=<?= $idVal ?>&fyear=<?= $fyearRaw ?>"
           class="btn btn-outline-primary btn-sm">
            <i class="fa-solid fa-pen"></i>
        </a>

        <a href="loans.php?do=Delete&id=<?= $idVal ?>&fyear=<?= $fyearRaw ?>"
           class="btn btn-outline-danger btn-sm"
           onclick="return confirm('هل أنت متأكد؟')">
            <i class="fa-solid fa-trash"></i>
        </a>

        <a href="generate_receipt.php?id=<?= $idVal ?>&fyear=<?= $fyearRaw ?>"
           class="btn btn-outline-success btn-sm">
            <i class="fa-solid fa-print"></i>
        </a>

        <?php
        $existingTotal = 0;
        foreach ($replsForLoan as $rr) {
            $existingTotal += (float)($rr['replacement_amount'] ?? 0);
        }

        if (!$isCompleted && $existingTotal < (float)$loan['money_lent']) {
            echo '<a href="loans.php?do=ReplaceSingleLoan&id=' . $idVal . '&fyear=' . $fyearRaw . '" class="btn btn-outline-warning btn-sm">
                    <i class="fa-solid fa-exchange-alt"></i>
                  </a>';
        }
        ?>

        <a href="loans.php?do=ShowLoan&id=<?= $idVal ?>&fyear=<?= $fyearRaw ?>"
           class="btn btn-outline-info btn-sm">
            <i class="fa-solid fa-eye"></i>
        </a>

    </div>
</td>
                                        </tr>
                                        <?php
                                        $counter++;
                                    endforeach;
                                    ?>
                                </tbody>
                            </table>

                        </div>

                    <?php else: ?>
                        <div id="noResultsContainer" class="p-3">
                            <p class="alert alert-danger mt-3 mb-0">لا توجد نتائج تطابق بحثك</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
<?php  // end if ($do == 'Manage')
}


// ===================== Add =====================
elseif ($do == 'Add') {

    $loan = [];
    $applicant_types = $pdo->query("SELECT * FROM applicant_types")->fetchAll();

    /* ================= السنة المالية ================= */
    $currentYear = date('Y');
    $previousYear = $currentYear - 1;
    $currentMonth = date('m');

    if ($currentMonth === '01') {
        $years = [$previousYear, $currentYear];
    } else {
        $years = [$currentYear];
    }
    /* ================================================= */

    if ($_SERVER['REQUEST_METHOD'] === "POST") {

        $today = date('Y-m-d');
        $errors = [];

        // المدخلات
        $fyear = (int)($_POST['fyear'] ?? $currentYear);
        $date_taken = $_POST['date_taken'] ?? null;
        $applicant_type_id = $_POST['applicant_type_id'] ?? null;
        $applicant_id = $_POST['applicant_id'] ?? null;
        $money_lent = $_POST['money_lent'] ?? null;
        $receiver_name = $_POST['receiver_name'] ?? null;
        $claim_type = $_POST['claim_type'] ?? null;
        $reason = $_POST['reason'] ?? null;
        $phone = $_POST['phone'] ?? null;
        $ref_no = $_POST['ref_no'] ?? null;

        // ============= التحقق من جميع المدخلات =============

        // 1️⃣ السنة المالية
        if (!in_array($fyear, $years)) {
            $errors['fyear'] = "السنة المالية غير مسموحة";
        }

        // 2️⃣ التاريخ - التحقق من الصيغة
        if (empty($date_taken)) {
            $errors['date_taken'] = "تاريخ السلفة مطلوب";
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $date_taken);
            if (!$d || $d->format('Y-m-d') !== $date_taken) {
                $errors['date_taken'] = "صيغة التاريخ غير صحيحة (يجب أن تكون YYYY-MM-DD)";
            }
        }

        // 3️⃣ نوع الجهة الطالبة
        if (empty($applicant_type_id)) {
            $errors['applicant_type_id'] = "نوع الجهة الطالبة مطلوب";
        } else {
            $applicant_type_id = (int) $applicant_type_id;
        }

        // 4️⃣ الجهة الطالبة
        if (empty($applicant_id)) {
            $errors['applicant_id'] = "الجهة الطالبة مطلوبة";
        } else {
            $applicant_id = (int) $applicant_id;
            // تحقق أن applicant_id يتبع applicant_type_id
            if (empty($errors['applicant_type_id'])) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM applicants 
                                       WHERE id = ? AND applicant_type_id = ?");
                $stmt->execute([$applicant_id, $applicant_type_id]);
                if ($stmt->fetchColumn() == 0) {
                    $errors['applicant_id'] = "الجهة الطالبة لا تتوافق مع نوع الجهة المحدد";
                }
            }
        }

        // 5️⃣ المبلغ - التحقق من أنه رقم موجب
        if (empty($money_lent)) {
            $errors['money_lent'] = "المبلغ مطلوب";
        } else {
            if (!is_numeric($money_lent)) {
                $errors['money_lent'] = "المبلغ يجب أن يكون رقماً صالحاً";
            } elseif ((float)$money_lent <= 0) {
                $errors['money_lent'] = "المبلغ يجب أن يكون موجباً";
            }
        }

        // 6️⃣ اسم المستلم
        if (empty($receiver_name)) {
            $errors['receiver_name'] = "اسم المستلم مطلوب";
        }

        // 7️⃣ نوع المطالبة
        $allowedClaimTypes = ['دعم', 'سلفه بسند', 'سلفه بغير سند'];
        if (empty($claim_type)) {
            $errors['claim_type'] = "نوع المطالبة مطلوب";
        } elseif (!in_array($claim_type, $allowedClaimTypes, true)) {
            $errors['claim_type'] = "نوع المطالبة غير مسموح";
        }

        // 8️⃣ البيان
        if (empty($reason)) {
            $errors['reason'] = "بيان السلفة مطلوب";
        }

        // 9️⃣ الهاتف - التحقق من 8 أرقام فقط
        if (empty($phone)) {
            $errors['phone'] = "رقم الهاتف مطلوب";
        } else {
            $phone_clean = preg_replace('/\D+/', '', $phone);
            if (strlen($phone_clean) !== 8) {
                $errors['phone'] = "رقم الهاتف يجب أن يكون 8 أرقام فقط";
            } else {
                $phone = $phone_clean;
            }
        }

        // =============== إذا لم تكن هناك أخطاء: حفظ ===============
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                // حساب رقم السلفة حسب السنة المالية
                $stmt = $pdo->prepare("SELECT MAX(id) FROM loans WHERE fyear = ?");
                $stmt->execute([$fyear]);
                $maxId = $stmt->fetchColumn();
                $newId = $maxId ? $maxId + 1 : 1;

                // ✅ إدخال السلفة مع loan_status 
                $stmt = $pdo->prepare("INSERT INTO loans (
                    id, fyear, ref_no, date_taken, reason, money_lent,
                    receiver_name, phone, applicant_type_id, applicant_id, 
                    claim_type, loan_status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                $stmt->execute([
                    (int) $newId,
                    (int) $fyear,
                    $ref_no ?: null,
                    $date_taken,
                    $reason,
                    (float) $money_lent,
                    $receiver_name,
                    $phone,
                    (int) $applicant_type_id,
                    (int) $applicant_id,
                    $claim_type,
                    'غير مكتمل'  // ✅ الحالة الافتراضية لأي سلفة جديدة
                ]);

                // ✅ إذا كانت المطالبة "دعم" - أدرج استعاضة بالمبلغ الكامل
                // if ($claim_type === 'دعم') {
                //     $stmt = $pdo->prepare("INSERT INTO replacements (
                //         loan_id, fyear, method, replacement_date,
                //         replacement_amount
                //     ) VALUES (?, ?, ?, ?, ?)");

                //     $stmt->execute([
                //         (int) $newId,
                //         (int) $fyear,
                //         'دعم',              // نوع المطالبة
                //         $date_taken,        // تاريخ أخذ السلفة
                //         (float) $money_lent  // المبلغ الكامل
                //     ]);

                //     // ✅ حدّث حالة السلفة إلى "مكتمل" (لأن الدعم يُسدد بالكامل فوراً)
                //     $stmt = $pdo->prepare(
                //         "UPDATE loans SET loan_status = 'مكتمل'
                //          WHERE id = ? AND fyear = ?"
                //     );
                //     $stmt->execute([(int) $newId, (int) $fyear]);
                // }

                if ($claim_type === 'دعم') {

    $updated_by = (int)$_SESSION['username'];

    // إضافة الاستعاضة بالمبلغ الكامل
    $stmt = $pdo->prepare("
        INSERT INTO replacements (
            loan_id,
            fyear,
            method,
            replacement_date,
            replacement_amount,
            updated_by
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        (int)$newId,
        (int)$fyear,
        'دعم',
        $date_taken,
        (float)$money_lent,
        $updated_by
    ]);

    // تحديث حالة السلفة إلى مكتمل
    $stmt = $pdo->prepare("
        UPDATE loans
        SET loan_status = 'مكتمل',
            updated_by = ?
        WHERE id = ? AND fyear = ?
    ");

    $stmt->execute([
        $updated_by,
        (int)$newId,
        (int)$fyear
    ]);
}


                $pdo->commit();

                $_SESSION['flash'] = "تم إضافة السلفة برقم: $newId للسنة المالية: $fyear بنجاح";

                header("Location: loans.php?do=Manage");
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $errors['db'] = "حدث خطأ أثناء حفظ البيانات: " . $e->getMessage();
            }
        }
    }
    ?>

    <h2 class="text-center">إضافة سلفة</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>⚠️ خطأ في البيانات:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $msg): ?>
                    <li><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form method="POST" class="mt-4" novalidate>

        <!-- بيانات السلفة الأساسية -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                بيانات السلفة الأساسية
            </div>

            <div class="card-body row g-3">

                <div class="col-md-4">
                    <label>السنة المالية</label>
                    <select name="fyear" class="form-select">
                        <?php foreach ($years as $year): ?>
                            <option value="<?= $year ?>" <?= (($_POST['fyear'] ?? $currentYear) == $year) ? 'selected' : '' ?>>
                                <?= $year ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['fyear']))
                        echo "<small class='text-danger'>{$errors['fyear']}</small>"; ?>
                </div>

                <div class="col-md-4">
                    <label>رقم المرجع (اختياري)</label>
                    <input type="text" name="ref_no" class="form-control"
                        value="<?= htmlspecialchars($_POST['ref_no'] ?? '') ?>">
                </div>

                <div class="col-md-4">
                    <label>تاريخ السلفة</label>
                    <input type="text" name="date_taken" id="date_taken" autocomplete="off" class="form-control"
                        value="<?= htmlspecialchars($_POST['date_taken'] ?? '') ?>">
                    <?php if (isset($errors['date_taken']))
                        echo "<small class='text-danger'>{$errors['date_taken']}</small>"; ?>
                </div>

                <div class="col-md-4">
                    <label>نوع الجهة الطالبة</label>
                    <select name="applicant_type_id" id="applicant_type_id" class="form-select">
                        <option value="">اختر...</option>
                        <?php foreach ($applicant_types as $type): ?>
                            <option value="<?= $type['id'] ?>" <?= (($_POST['applicant_type_id'] ?? '') == $type['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type['applicant_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['applicant_type_id']))
                        echo "<small class='text-danger'>{$errors['applicant_type_id']}</small>"; ?>
                </div>

                <div class="col-md-4">
                    <label>الجهة الطالبة</label>
                    <select name="applicant_id" id="applicant_id" class="form-select">
                        <option value="">اختر الجهة الطالبة</option>
                    </select>
                    <?php if (isset($errors['applicant_id']))
                        echo "<small class='text-danger'>{$errors['applicant_id']}</small>"; ?>
                </div>

                <div class="col-md-4">
                    <label>اسم المستلم</label>
                    <input type="text" name="receiver_name" class="form-control"
                        value="<?= htmlspecialchars($_POST['receiver_name'] ?? '') ?>">
                    <?php if (isset($errors['receiver_name']))
                        echo "<small class='text-danger'>{$errors['receiver_name']}</small>"; ?>
                </div>

                <div class="col-md-4">
                    <label>الهاتف</label>
                    <input type="text" name="phone" class="form-control" maxlength="8"
                        value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                    <?php if (isset($errors['phone']))
                        echo "<small class='text-danger'>{$errors['phone']}</small>"; ?>
                </div>

            </div>
        </div>

        <!-- تفاصيل المطالبة -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">
                تفاصيل المطالبة
            </div>

            <div class="card-body row g-3">

                <div class="col-md-4">
                    <label>المبلغ</label>
                    <input type="number" step="0.001" name="money_lent" class="form-control"
                        value="<?= htmlspecialchars($_POST['money_lent'] ?? '') ?>">
                    <?php if (isset($errors['money_lent']))
                        echo "<small class='text-danger'>{$errors['money_lent']}</small>"; ?>
                </div>

                <div class="col-md-4">
                    <label>نوع المطالبة</label>
                    <select name="claim_type" class="form-select">
                        <option value="">اختر نوع المطالبة</option>
                        <?php foreach (['دعم', 'سلفه بسند', 'سلفه بغير سند'] as $type): ?>
                            <option value="<?= $type ?>" <?= (($_POST['claim_type'] ?? '') == $type) ? 'selected' : '' ?>>
                                <?= $type ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['claim_type']))
                        echo "<small class='text-danger'>{$errors['claim_type']}</small>"; ?>
                </div>

                <div class="col-md-4">
                    <label>البيان</label>
                    <textarea name="reason" class="form-control"><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
                    <?php if (isset($errors['reason']))
                        echo "<small class='text-danger'>{$errors['reason']}</small>"; ?>
                </div>

            </div>
        </div>

        <div class="text-center">
            <button type="submit" class="btn btn-lg btn-primary px-5">
                💾 حفظ السلفة
            </button>
        </div>

    </form>
<?php } elseif ($do == 'ShowLoan') {
    // استلام معرف السلفة والسنة المالية من الرابط
    $loan_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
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
        <h2 class="text-center my-4">تفاصيل السلفة رقم
            <?= htmlspecialchars($loan['id']) ?>/<?= htmlspecialchars($loan['fyear']) ?></h2>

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
                    <div class="col-md-6"><strong>قام بالتعديل:</strong> <?= staff_name($pdo, $loan['updated_by'], 'updated') ?>
                    </div>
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
                                            <a
                                                href="expenses.php?do=ViewExpense&id=<?= urlencode($r['expense_id']) ?>&fyear=<?= urlencode($r['fyear']) ?>">
                                                #<?= htmlspecialchars($r['expense_id']) ?>
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>

                                    <td><?= htmlspecialchars($r['method']) ?></td>
                                    <td><?= htmlspecialchars($r['updated_at']) ?></td>
                                    <td><?= staff_name($pdo, $r['updated_by'], 'updated') ?></td>

                                    <td>
                                        <a href="loans.php?do=EditReplacement&id=<?= $r['id'] ?>" class="btn btn-primary btn-sm"
                                            title="تعديل">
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

// تأكد أن الجلسة بدأت لاستخدام $_SESSION
if (session_status() === PHP_SESSION_NONE) {
}
if ($do == 'Edit') {
    // ================================
    // 1) التقاط id و fyear من الرابط
    // ================================
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $fyear = filter_input(INPUT_GET, 'fyear', FILTER_VALIDATE_INT);

    if (!$id || !$fyear) {
        echo "<p class='alert alert-danger'>المعرف أو السنة المالية غير صحيحين</p>";
        exit;
    }

    // وضع نمط الجلب الافتراضي على associative
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // ================================
    // 2) جلب السلفة بمفتاح مركب (id + fyear)
    // ================================
    $stmt = $pdo->prepare("SELECT * FROM loans WHERE id = ? AND fyear = ?");
    $stmt->execute([$id, $fyear]);
    $loan = $stmt->fetch();

    if (!$loan) {
        echo "<p class='alert alert-danger'>السلفة غير موجودة للسنة المالية المحددة ($fyear)</p>";
        exit;
    }

    // ================================
    // 3) بيانات ثوابت/مساعدة
    // ================================
    $allowedClaimTypes = ['دعم', 'سلفه بسند', 'سلفه بغير سند'];

    // CSRF
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    // جلب أنواع الجهات الطالبة
    $applicant_types = $pdo->query("SELECT id, applicant_name FROM applicant_types ORDER BY applicant_name ASC")->fetchAll();

    // اختيار نوع الجهة لملء قائمة الجهات ديناميكيًا (يدعم POST/GET)
    $selectedApplicantTypeId = (string) ($_POST['applicant_type_id'] ?? $loan['applicant_type_id'] ?? '');
    $applicants = [];
    if ($selectedApplicantTypeId !== '') {
        $stmt = $pdo->prepare("SELECT id, applicant_name FROM applicants WHERE applicant_type_id = ? ORDER BY applicant_name ASC");
        $stmt->execute([(int) $selectedApplicantTypeId]);
        $applicants = $stmt->fetchAll();
    }

    // مصفوفة الأخطاء
    $errors = [];

    // ================================
    // 4) معالجة الحفظ (POST)
    // ================================
    if ($_SERVER['REQUEST_METHOD'] === "POST") {

        // التحقق من CSRF
        if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $errors['csrf'] = "انتهت صلاحية الجلسة، يرجى إعادة المحاولة.";
        }

        // (اختياري) تطبيع الأرقام العربية/الهندية إن توفرت الدالة
        if (function_exists('normalizeDigits')) {
            foreach (['phone', 'money_lent'] as $nf) {
                if (isset($_POST[$nf]))
                    $_POST[$nf] = normalizeDigits($_POST[$nf]);
            }
            if (isset($_POST['date_taken']))
                $_POST['date_taken'] = normalizeDigits($_POST['date_taken']);
        }

        // التاريخ
        if (empty($_POST['date_taken'])) {
            $errors['date_taken'] = "تاريخ السلفة مطلوب";
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $_POST['date_taken']);
            $validDate = $d && $d->format('Y-m-d') === $_POST['date_taken'];
            if (!$validDate) {
                $errors['date_taken'] = "صيغة التاريخ غير صحيحة، يجب أن تكون YYYY-MM-DD";
            }
        }

        // نوع الجهة
        if (empty($_POST['applicant_type_id'])) {
            $errors['applicant_type_id'] = "نوع الجهة الطالبة مطلوب";
        } else {
            $_POST['applicant_type_id'] = (int) $_POST['applicant_type_id'];
        }

        // الجهة الطالبة
        if (empty($_POST['applicant_id'])) {
            $errors['applicant_id'] = "الجهة الطالبة مطلوبة";
        } else {
            $_POST['applicant_id'] = (int) $_POST['applicant_id'];
        }

        // تحقق أن applicant_id يتبع نوع الجهة المحدد
        if (empty($errors['applicant_type_id']) && empty($errors['applicant_id'])) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM applicants WHERE id = ? AND applicant_type_id = ?");
            $stmt->execute([$_POST['applicant_id'], $_POST['applicant_type_id']]);
            if ($stmt->fetchColumn() == 0) {
                $errors['applicant_id'] = "الجهة الطالبة لا تتوافق مع نوع الجهة المحدد";
            }
        }

        // المبلغ
        if (empty($_POST['money_lent']) && $_POST['money_lent'] !== '0') {
            $errors['money_lent'] = "المبلغ مطلوب";
        } else {
            if (!is_numeric($_POST['money_lent'])) {
                $errors['money_lent'] = "يجب أن يكون المبلغ رقمًا صالحًا";
            } elseif ((float) $_POST['money_lent'] < 0) {
                $errors['money_lent'] = "يجب أن يكون المبلغ موجبًا";
            }
        }

        // اسم المستلم
        if (empty($_POST['receiver_name'])) {
            $errors['receiver_name'] = "اسم المستلم مطلوب";
        }

        // نوع المطالبة
        if (empty($_POST['claim_type'])) {
            $errors['claim_type'] = "نوع المطالبة مطلوب";
        } else {
            if (!in_array($_POST['claim_type'], $allowedClaimTypes, true)) {
                $errors['claim_type'] = "نوع المطالبة غير مسموح";
            }
        }

        // البيان
        if (empty($_POST['reason'])) {
            $errors['reason'] = "بيان السلفة مطلوب";
        }

        // الهاتف (8 أرقام)
        if (empty($_POST['phone'])) {
            $errors['phone'] = "رقم الهاتف مطلوب";
        } else {
            $phone = preg_replace('/\D+/', '', $_POST['phone']);
            if (strlen($phone) !== 8) {
                $errors['phone'] = "يرجى إدخال 8 أرقام فقط";
            } else {
                $_POST['phone'] = $phone;
            }
        }

        // مؤيدات الصرف (flag)
        if (isset($_POST['flag']) && $_POST['flag'] !== '') {
            $allowedFlags = ['لم تستلم', 'أستلمت'];
            if (!in_array($_POST['flag'], $allowedFlags, true)) {
                $errors['flag'] = "قيمة مؤيدات الصرف غير صحيحة";
            }
        }

        // الإيداع من وزارة المالية
        if (empty($_POST['credited'])) {
            $errors['credited'] = "حقل الإيداع مطلوب";
        } else {
            $allowedCredited = ['لم يتم الإيداع', 'تم الإيداع'];
            if (!in_array($_POST['credited'], $allowedCredited, true)) {
                $errors['credited'] = "قيمة الإيداع غير صحيحة";
            }
        }

        // منع تغيير السنة المالية عبر POST (حماية إضافية)
        $postFyear = isset($_POST['fyear']) ? (int) $_POST['fyear'] : (int) $loan['fyear'];
        if ($postFyear !== (int) $loan['fyear']) {
            $errors['fyear'] = "لا يمكن تغيير السنة المالية لهذا السجل";
        }

        // اسم المُحدِّث
        $_POST['updated_by'] = $_SESSION['username'] ?? null;

        // في حال وجود أخطاء تحقق، نعيد ملء قائمة الجهات بناءً على قيمة POST
        if (!empty($errors)) {
            $selectedApplicantTypeId = (string) ($_POST['applicant_type_id'] ?? $loan['applicant_type_id'] ?? '');
            $applicants = [];
            if ($selectedApplicantTypeId !== '') {
                $stmt = $pdo->prepare("SELECT id, applicant_name FROM applicants WHERE applicant_type_id = ? ORDER BY applicant_name ASC");
                $stmt->execute([(int) $selectedApplicantTypeId]);
                $applicants = $stmt->fetchAll();
            }
        }

        // تنفيذ التحديث
        if (empty($errors)) {
            // الأعمدة المسموح تعديلها
            $allowedCols = [
                'ref_no',
                'date_taken',
                'reason',
                'money_lent',
                'receiver_name',
                'phone',
                'applicant_type_id',
                'applicant_id',
                'claim_type',
                'flag',
                'credited',
                'updated_by'
            ];

            $updates = [];
            $params = [];

            foreach ($allowedCols as $col) {
                if (array_key_exists($col, $_POST)) {
                    $updates[] = "$col = ?";
                    $params[] = ($_POST[$col] === "" ? null : $_POST[$col]);
                }
            }

            if (!empty($updates)) {
                try {
                    // (اختياري) تأكيد أن الأعمدة موجودة فعلاً
                    $colsStmt = $pdo->query("
                        SELECT COLUMN_NAME
                        FROM INFORMATION_SCHEMA.COLUMNS
                        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'loans'
                    ");
                    $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);

                    $realUpdates = [];
                    $realParams = [];

                    foreach ($updates as $i => $u) {
                        $colname = explode(' =', $u)[0];
                        if (in_array($colname, $cols, true)) {
                            $realUpdates[] = $u;
                            $realParams[] = $params[$i];
                        }
                    }

                    if (!empty($realUpdates)) {
                        // ✅ تحديث بمفتاح مركب (id + fyear)
                        $sql = "UPDATE loans SET " . implode(', ', $realUpdates) . " WHERE id = ? AND fyear = ?";
                        $realParams[] = $id;
                        $realParams[] = (int) $loan['fyear'];

                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($realParams);
                    }

                    $_SESSION['flash'] = 'تم تعديل السلفة رقم ' . $id . '/' . $loan['fyear'];
                    // إعادة توليد CSRF token بعد نجاح العملية
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    // إعادة التوجيه مع الحفاظ على السنة ورقم السلفة
                    header("Location: loans.php?do=Manage&fyear=" . (int) $loan['fyear'] . "&loan_number=" . $id . "/" . (int) $loan['fyear']);
                    exit;
                } catch (Exception $e) {
                    $errors['db'] = "حدث خطأ في قاعدة البيانات: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                }
            } else {
                $_SESSION['flash'] = 'لم يتم تغيير أي بيانات';
                header("Location: loans.php?do=Manage&fyear=" . (int) $loan['fyear']);
                exit;
            }
        }
    }
    ?>

    <h2 class="text-center">تعديل السلفة</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $msg): ?>
                    <li><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="mt-4" novalidate>
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <!-- نحفظ السنة المالية (للتوافق ومنع تغييرها) -->
        <input type="hidden" name="fyear" value="<?= (int) $loan['fyear'] ?>">

        <!-- بطاقة البيانات الأساسية -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">بيانات السلفة الأساسية</div>
            <div class="card-body row g-3">
                <!-- رقم المرجع (اختياري) -->
                <div class="col-md-4">
                    <label class="form-label">رقم المرجع (اختياري)</label>
                    <input type="text" name="ref_no" class="form-control"
                        value="<?= htmlspecialchars($_POST['ref_no'] ?? $loan['ref_no'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['ref_no']))
                        echo "<small class='text-danger'>{$errors['ref_no']}</small>"; ?>
                </div>

                <!-- تاريخ السلفة -->
                <div class="col-md-4">
                    <label class="form-label">تاريخ السلفة</label>
                    <input type="text" id="date_taken" name="date_taken" class="form-control" placeholder="YYYY-MM-DD"
                        value="<?= htmlspecialchars($_POST['date_taken'] ?? $loan['date_taken'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['date_taken']))
                        echo "<small class='text-danger'>{$errors['date_taken']}</small>"; ?>
                </div>

                <!-- نوع الجهة الطالبة -->
                <div class="col-md-4">
                    <label class="form-label">نوع الجهة الطالبة</label>
                    <select name="applicant_type_id" id="applicant_type_id" class="form-select">
                        <option value="">اختر...</option>
                        <?php foreach ($applicant_types as $type): ?>
                            <option value="<?= (int) $type['id'] ?>" <?= ((string) $selectedApplicantTypeId === (string) $type['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type['applicant_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['applicant_type_id']))
                        echo "<small class='text-danger'>{$errors['applicant_type_id']}</small>"; ?>
                </div>

                <!-- الجهة الطالبة -->
                <div class="col-md-4">
                    <label class="form-label">الجهة الطالبة</label>
                    <select name="applicant_id" id="applicant_id" class="form-select">
                        <option value="">اختر الجهة الطالبة</option>
                        <?php foreach ($applicants as $app): ?>
                            <option value="<?= (int) $app['id'] ?>" <?= ((string) ($_POST['applicant_id'] ?? $loan['applicant_id'] ?? '') === (string) $app['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($app['applicant_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['applicant_id']))
                        echo "<small class='text-danger'>{$errors['applicant_id']}</small>"; ?>
                </div>

                <!-- اسم المستلم -->
                <div class="col-md-4">
                    <label class="form-label">اسم المستلم</label>
                    <input type="text" name="receiver_name" class="form-control"
                        value="<?= htmlspecialchars($_POST['receiver_name'] ?? $loan['receiver_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['receiver_name']))
                        echo "<small class='text-danger'>{$errors['receiver_name']}</small>"; ?>
                </div>

                <!-- الهاتف -->
                <div class="col-md-4">
                    <label class="form-label">الهاتف</label>
                    <input type="text" name="phone" class="form-control" pattern="\d{8}" maxlength="8" minlength="8"
                        title="يرجى إدخال 8 أرقام فقط"
                        value="<?= htmlspecialchars($_POST['phone'] ?? $loan['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['phone']))
                        echo "<small class='text-danger'>{$errors['phone']}</small>"; ?>
                </div>
            </div>
        </div>

        <!-- بطاقة تفاصيل المطالبة -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">تفاصيل المطالبة</div>
            <div class="card-body row g-3">
                <!-- المبلغ -->
                <div class="col-md-4">
                    <label class="form-label">المبلغ</label>
                    <input type="number" step="0.001" name="money_lent" class="form-control"
                        value="<?= htmlspecialchars($_POST['money_lent'] ?? $loan['money_lent'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['money_lent']))
                        echo "<small class='text-danger'>{$errors['money_lent']}</small>"; ?>
                </div>

                <!-- نوع المطالبة -->
                <div class="col-md-4">
                    <label class="form-label">نوع المطالبة</label>
                    <select class="form-select" name="claim_type" id="claim_type">
                        <?php foreach ($allowedClaimTypes as $value): ?>
                            <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                <?= ((string) ($_POST['claim_type'] ?? $loan['claim_type'] ?? '') === $value) ? 'selected' : '' ?>>
                                <?= $value ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['claim_type']))
                        echo "<small class='text-danger'>{$errors['claim_type']}</small>"; ?>
                </div>

                <!-- البيان -->
                <div class="col-md-4">
                    <label class="form-label">البيان</label>
                    <textarea name="reason" class="form-control"
                        rows="2"><?= htmlspecialchars($_POST['reason'] ?? $loan['reason'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?php if (isset($errors['reason']))
                        echo "<small class='text-danger'>{$errors['reason']}</small>"; ?>
                </div>

                <!-- مؤيدات الصرف -->
                <div class="col-md-4">
                    <label class="form-label d-block">مؤيدات الصرف</label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="flag" id="flag1" value="لم تستلم"
                            <?= (($_POST['flag'] ?? $loan['flag'] ?? '') === 'لم تستلم') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="flag1">لم تستلم</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="flag" id="flag2" value="أستلمت"
                            <?= (($_POST['flag'] ?? $loan['flag'] ?? '') === 'أستلمت') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="flag2">أستلمت</label>
                    </div>
                    <?php if (isset($errors['flag']))
                        echo "<small class='text-danger d-block'>{$errors['flag']}</small>"; ?>
                </div>

                <!-- الإيداع من وزارة المالية -->
                <div class="col-md-4">
                    <label class="form-label d-block">الإيداع من وزارة المالية</label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="credited" id="credited1" value="لم يتم الإيداع"
                            <?= (($_POST['credited'] ?? $loan['credited'] ?? '') === 'لم يتم الإيداع') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="credited1">لم يتم الإيداع</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="credited" id="credited2" value="تم الإيداع"
                            <?= (($_POST['credited'] ?? $loan['credited'] ?? '') === 'تم الإيداع') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="credited2">تم الإيداع</label>
                    </div>
                    <?php if (isset($errors['credited']))
                        echo "<small class='text-danger d-block'>{$errors['credited']}</small>"; ?>
                </div>
            </div>
        </div>

        <!-- زر الحفظ والرجوع -->
        <div class="text-center mt-4">
            <button type="submit" class="btn btn-lg btn-primary px-5">✏️ تعديل السلفة</button>
            <a href="loans.php?do=Manage&fyear=<?= (int) $loan['fyear'] ?>" class="btn btn-lg btn-outline-secondary ms-2">↩️
                رجوع</a>
        </div>
    </form>

<?php } // end if ($do == 'Edit') 
// نهاية if ($do == 'Edit')
elseif ($do == 'Delete') {
    // Check if both id and fyear are provided
    if (!isset($_GET['id']) || !isset($_GET['fyear'])) {
        $_SESSION['warning'] = "بيانات غير مكتملة";
        header("Location: loans.php?do=Manage");
        exit;
    }

    $id = (int) $_GET['id'];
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
            'claim_type' => null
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

                $replacement_date = trim($_POST['replacement_date']);
                $replacement_amount = trim($_POST['replacement_amount']);
                $method = trim($_POST['method']);
                $expense_id = isset($_POST['expense_id']) && $_POST['expense_id'] !== '' ? trim($_POST['expense_id']) : null;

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
                    $fyear = $replacement['fyear'];

                    // جلب مبلغ السلفة الأصلي
                    $loanStmt = $pdo->prepare("SELECT money_lent FROM loans WHERE id = ? AND fyear = ?");
                    $loanStmt->execute([$loan_id, $fyear]);
                    $loan = $loanStmt->fetch(PDO::FETCH_ASSOC);

                    if ($loan) {
                        $money_lent = (float) $loan['money_lent'];

                        // حساب مجموع الاستعاضات باستثناء الحالية
                        $sumStmt = $pdo->prepare("
                            SELECT COALESCE(SUM(replacement_amount), 0) AS total_replacements
                            FROM replacements
                            WHERE loan_id = ? AND fyear = ? AND id != ?
                        ");
                        $sumStmt->execute([$loan_id, $fyear, $id]);
                        $sumResult = $sumStmt->fetch(PDO::FETCH_ASSOC);
                        $current_total = (float) $sumResult['total_replacements'];

                        $new_total = $current_total + (float) $replacement_amount;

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
                $replacement_date = $replacement['replacement_date'];
                $replacement_amount = $replacement['replacement_amount'];
                $expense_id = $replacement['expense_id'];
                $method = $replacement['method'];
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
}
// ======================================================
//  ReplaceMultipleLoans - استعاضة عدة سلف بسند واحد
// ======================================================
elseif ($do == 'ReplaceMultipleLoans') {

    // ============================================================
    // استعاضة مجموعة سلف بسند واحد
    //
    // كل سلفة يمكن أن يكون لها مبلغ استعاضة مختلف.
    // يتم استخدام سند واحد لجميع السلف المحددة.
    //
    // updated_by:
    //   1) يتم تسجيله في replacements
    //   2) يتم تحديثه في loans
    // ============================================================


    // ============================================================
    // المستخدم الحالي
    // username يحتوي رقم المستخدم
    // ============================================================

    $updatedBy = isset($_SESSION['username'])
        ? (int) $_SESSION['username']
        : 0;

    // ============================================================
    // دالة تحديث حالة السلفة
    // ============================================================

    if (!function_exists('updateLoanStatus')) {

        function updateLoanStatus(
            PDO $pdo,
            int $loan_id,
            int $fyear
        ): void {

            $stmt = $pdo->prepare("
                UPDATE loans
                SET
                    loan_status = CASE
                        WHEN (
                            SELECT COALESCE(
                                SUM(r.replacement_amount),
                                0
                            )
                            FROM replacements r
                            WHERE r.loan_id = loans.id
                              AND r.fyear = loans.fyear
                        ) >= loans.money_lent
                        THEN 'مكتمل'
                        ELSE 'غير مكتمل'
                    END,
                    updated_at = NOW()
                WHERE id = ?
                  AND fyear = ?
            ");

            $stmt->execute([
                $loan_id,
                $fyear
            ]);
        }
    }

    // ============================================================
    // الإعدادات العامة
    // ============================================================

    $page = isset($_GET['page'])
        ? (int) $_GET['page']
        : 1;

    if ($page < 1) {
        $page = 1;
    }

    $perPage = 100;

    $offset = ($page - 1) * $perPage;

    // ============================================================
    // فلاتر البحث
    // ============================================================

    $filter_id = isset($_GET['loan_id'])
        ? trim($_GET['loan_id'])
        : '';

    $filter_fyear = isset($_GET['fyear'])
        ? trim($_GET['fyear'])
        : '';

    $filter_month = isset($_GET['month'])
        ? trim($_GET['month'])
        : '';

    $filter_reason = isset($_GET['reason'])
        ? trim($_GET['reason'])
        : '';

    $filter_received = isset($_GET['received'])
        ? trim($_GET['received'])
        : '';

    // ============================================================
    // سنة السندات
    // ============================================================

    $exp_fyear = isset($_GET['exp_fyear'])
        ? trim($_GET['exp_fyear'])
        : '';

    // ============================================================
    // بناء WHERE للسلف
    // ============================================================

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

    if ($filter_received === '0') {

        $where[] = "loans.flag = 'لم تستلم'";
    }

    // ============================================================
    // عرض السلف التي:
    // 1) نوعها سلفه بسند
    // 2) غير مكتملة
    // ============================================================

    $where[] = "loans.claim_type = 'سلفه بسند'";
    $where[] = "loans.loan_status = 'غير مكتمل'";

    $whereClause = !empty($where)
        ? "WHERE " . implode(" AND ", $where)
        : "";

    // ============================================================
    // إجمالي السجلات
    // ============================================================

    $countQuery = "
        SELECT COUNT(*)
        FROM loans
        $whereClause
    ";

    $stmt = $pdo->prepare($countQuery);

    $stmt->execute($params);

    $totalRecords = (int) $stmt->fetchColumn();

    $totalPages = max(
        1,
        (int) ceil($totalRecords / $perPage)
    );

    // ============================================================
    // جلب السلف
    // ============================================================

    $query = "
        SELECT
            loans.*,
            applicant_types.applicant_name AS applicant_type,
            applicants.applicant_name AS applicant_name

        FROM loans

        LEFT JOIN applicant_types
            ON applicant_types.id =
               loans.applicant_type_id

        LEFT JOIN applicants
            ON applicants.id =
               loans.applicant_id

        $whereClause

        ORDER BY loans.id DESC

        LIMIT $perPage
        OFFSET $offset
    ";

    $stmt = $pdo->prepare($query);

    $stmt->execute($params);

    $loans = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

    $count = count($loans);

    // ============================================================
    // تجميع مجموع الاستعاضات
    // لكل loan_id + fyear
    // ============================================================

    $replacements_by_loan_fyear = [];

    try {

        $allRepl = $pdo->query("
            SELECT
                loan_id,
                fyear,
                replacement_amount

            FROM replacements

            ORDER BY
                loan_id DESC,
                fyear DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($allRepl as $r) {

            $k =
                $r['loan_id']
                . '_'
                . $r['fyear'];

            if (
                !isset(
                    $replacements_by_loan_fyear[$k]
                )
            ) {

                $replacements_by_loan_fyear[$k] = 0.0;
            }

            $replacements_by_loan_fyear[$k]
                += (float) $r['replacement_amount'];
        }

    } catch (Exception $e) {

        $replacements_by_loan_fyear = [];
    }

    // ============================================================
    // جلب سنوات السندات المحجوزة
    // للمستخدم الحالي
    // ============================================================

    $reservedYears = [];

    try {

        $ys = $pdo->prepare("
            SELECT DISTINCT
                fyear

            FROM expenses

            WHERE created_at IS NULL
              AND booked_by = ?
              AND is_booked = 1

            ORDER BY fyear DESC
        ");

        $ys->execute([
            $_SESSION['username'] ?? ''
        ]);

        $reservedYears =
            $ys->fetchAll(PDO::FETCH_COLUMN);

    } catch (Exception $e) {

        $reservedYears = [];
    }

    // ============================================================
    // جلب سندات السنة المختارة
    // ============================================================

    $reservedVouchers = [];

    if ($exp_fyear !== '') {

        try {

            $vs = $pdo->prepare("
                SELECT
                    id,
                    fyear

                FROM expenses

                WHERE created_at IS NULL
                  AND booked_by = ?
                  AND is_booked = 1
                  AND fyear = ?

                ORDER BY id ASC
            ");

            $vs->execute([
                $_SESSION['username'] ?? '',
                (int) $exp_fyear
            ]);

            $reservedVouchers =
                $vs->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {

            $reservedVouchers = [];
        }
    }

    ?>

    <h2 class="text-center my-3">
        استعاضة مجموعة سلف بسند
    </h2>

    <style>

        @keyframes blink {

            0% {
                opacity: 1;
            }

            50% {
                opacity: .2;
            }

            100% {
                opacity: 1;
            }
        }

        .blink {
            animation:
                blink 1s linear infinite;
        }

    </style>

    <?php

    // ============================================================
    // رسائل الجلسة
    // ============================================================

    foreach (
        [
            'flash' => 'danger',
            'warning' => 'warning',
            'danger' => 'danger',
            'success' => 'success'
        ]
        as $key => $cls
    ) {

        if (!empty($_SESSION[$key])) {

            echo "<div class='alert alert-$cls'>"
                . htmlspecialchars(
                    $_SESSION[$key],
                    ENT_QUOTES,
                    'UTF-8'
                )
                . "</div>";

            unset($_SESSION[$key]);
        }
    }

    // ============================================================
    // معالجة POST
    // ============================================================

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $fieldErrors = [];

        $selected_loans = [];

        $total_amount = 0.0;

        $expense_record = null;

        // ========================================================
        // التحقق من المستخدم الحالي
        // ========================================================

        if ($updatedBy <= 0) {

            $fieldErrors[] =
                'تعذر تحديد المستخدم الحالي.';
        }

        // ========================================================
        // رقم السند
        // ========================================================

        $expense_id = isset($_POST['expense_id'])
            ? (int) $_POST['expense_id']
            : 0;

        // ========================================================
        // التحقق من السند
        // ========================================================

        if ($expense_id <= 0) {

            $fieldErrors[] =
                'يرجى اختيار سند محجوز لاستخدامه في الاستعاضة.';

        } else {

            $stmt = $pdo->prepare("
                SELECT
                    id,
                    fyear

                FROM expenses

                WHERE id = ?
                  AND created_at IS NULL
                  AND booked_by = ?
                  AND is_booked = 1

                LIMIT 1
            ");

            $stmt->execute([
                $expense_id,
                $_SESSION['username'] ?? ''
            ]);

            $expense_record =
                $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$expense_record) {

                $fieldErrors[] =
                    'السند المختار غير صالح أو لا يخص المستخدم الحالي.';
            }
        }

        // ========================================================
        // التحقق من اختيار السلف
        // ========================================================

        if (
            empty($_POST['loan_ids'])
            || !is_array($_POST['loan_ids'])
        ) {

            $fieldErrors[] =
                'يجب اختيار سلفة واحدة على الأقل.';

        } else {

            foreach (
                $_POST['loan_ids']
                as $loan_id_raw
            ) {

                $loan_id =
                    (int) $loan_id_raw;

                $date =
                    isset(
                        $_POST['replacement_date'][$loan_id]
                    )
                        ? trim(
                            $_POST['replacement_date'][$loan_id]
                        )
                        : '';

                $amountRaw =
                    isset(
                        $_POST['replacement_amount'][$loan_id]
                    )
                        ? trim(
                            $_POST['replacement_amount'][$loan_id]
                        )
                        : '';

                $loan_fyr =
                    isset(
                        $_POST['fyears'][$loan_id]
                    )
                        ? (int)
                            $_POST['fyears'][$loan_id]
                        : 0;

                // =================================================
                // التحقق من رقم السلفة والسنة
                // =================================================

                if (
                    $loan_id <= 0
                    || $loan_fyr <= 0
                ) {

                    $fieldErrors[] =
                        'بيانات إحدى السلف غير صالحة.';

                    continue;
                }

                // =================================================
                // التحقق من التاريخ
                // =================================================

                if ($date === '') {

                    $fieldErrors[] =
                        "تاريخ الاستعاضة مطلوب للسلفة رقم $loan_id";

                } else {

                    $d =
                        DateTime::createFromFormat(
                            'Y-m-d',
                            $date
                        );

                    if (
                        !$d
                        || $d->format('Y-m-d')
                            !== $date
                    ) {

                        $fieldErrors[] =
                            "تاريخ الاستعاضة غير صالح للسلفة رقم $loan_id";
                    }
                }

                // =================================================
                // التحقق من المبلغ
                // =================================================

                if (
                    $amountRaw === ''
                    || $amountRaw === null
                ) {

                    $fieldErrors[] =
                        "مبلغ الاستعاضة مطلوب للسلفة رقم $loan_id";

                } elseif (
                    !is_numeric($amountRaw)
                    || (float)$amountRaw <= 0
                ) {

                    $fieldErrors[] =
                        "مبلغ الاستعاضة غير صالح للسلفة رقم $loan_id";

                } else {

                    $amount =
                        (float) $amountRaw;

                    // =============================================
                    // جلب بيانات السلفة
                    // =============================================

                    $q = $pdo->prepare("
                        SELECT
                            id,
                            money_lent,
                            fyear,
                            loan_status

                        FROM loans

                        WHERE id = ?
                          AND fyear = ?

                        LIMIT 1
                    ");

                    $q->execute([
                        $loan_id,
                        $loan_fyr
                    ]);

                    $loanRow =
                        $q->fetch(PDO::FETCH_ASSOC);

                    if (!$loanRow) {

                        $fieldErrors[] =
                            "السلفة رقم $loan_id / السنة $loan_fyr غير موجودة.";

                    } else {

                        // =========================================
                        // المبلغ الأصلي
                        // =========================================

                        $original =
                            (float)$loanRow['money_lent'];

                        // =========================================
                        // مجموع الاستعاضات الحالية
                        // =========================================

                        $sumStmt = $pdo->prepare("
                            SELECT
                                COALESCE(
                                    SUM(replacement_amount),
                                    0
                                )

                            FROM replacements

                            WHERE loan_id = ?
                              AND fyear = ?
                        ");

                        $sumStmt->execute([
                            $loan_id,
                            $loan_fyr
                        ]);

                        $currentSum =
                            (float)$sumStmt->fetchColumn();

                        // =========================================
                        // المتبقي
                        // =========================================

                        $remaining =
                            $original - $currentSum;

                        if ($remaining < 0) {
                            $remaining = 0;
                        }

                        // =========================================
                        // التحقق من الاكتمال
                        // =========================================

                        if ($remaining <= 0) {

                            $fieldErrors[] =
                                "السلفة رقم $loan_id مكتملة بالفعل ولا يوجد مبلغ متبقٍ.";

                        } elseif (
                            $amount >
                            $remaining + 0.000001
                        ) {

                            $fieldErrors[] =
                                "مبلغ الاستعاضة أكبر من المتبقي للسلفة رقم $loan_id. "
                                . "المتبقي: "
                                . number_format(
                                    $remaining,
                                    3
                                );

                        } else {

                            // =====================================
                            // جمع الإجمالي
                            // =====================================

                            $total_amount += $amount;
                        }
                    }
                }

                // =================================================
                // حفظ اختيارات المستخدم لإعادة تعبئة النموذج
                // =================================================

                $selected_loans[] = [
                    'id' =>
                        $loan_id,

                    'fyear' =>
                        $loan_fyr,

                    'replacement_date' =>
                        $date,

                    'replacement_amount' =>
                        (string)$amountRaw
                ];
            }
        }

        // ========================================================
        // الحفظ
        // ========================================================

        if (empty($fieldErrors)) {

            try {

                $pdo->beginTransaction();

                // =================================================
                // ملاحظة مهمة:
                //
                // سيتم إعادة فحص كل سلفة داخل Transaction
                // قبل إدخالها، حتى لا نعتمد فقط على الفحص
                // الذي تم قبل بدء المعاملة.
                // =================================================

                // =================================================
                // INSERT replacements
                //
                // أضفنا updated_by هنا لحل الخطأ:
                //
                // Field 'updated_by' doesn't have a default value
                // =================================================

                $stmtIns = $pdo->prepare("
                    INSERT INTO replacements (
                        loan_id,
                        fyear,
                        method,
                        replacement_date,
                        replacement_amount,
                        expense_id,
                        updated_by
                    )
                    VALUES (
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?
                    )
                ");

                // =================================================
                // UPDATE loans
                // =================================================

                $updLoan = $pdo->prepare("
                    UPDATE loans
                    SET
                        updated_by = ?,
                        updated_at = NOW()
                    WHERE id = ?
                      AND fyear = ?
                ");

                // =================================================
                // معالجة كل سلفة
                // =================================================

                foreach (
                    $selected_loans
                    as $loan
                ) {

                    $loanId =
                        (int)$loan['id'];

                    $loanFyear =
                        (int)$loan['fyear'];

                    $amount =
                        (float)$loan['replacement_amount'];

                    // =================================================
                    // جلب السلفة مرة أخرى داخل Transaction
                    // =================================================

                    $loanCheck = $pdo->prepare("
                        SELECT
                            id,
                            money_lent,
                            fyear

                        FROM loans

                        WHERE id = ?
                          AND fyear = ?

                        LIMIT 1
                    ");

                    $loanCheck->execute([
                        $loanId,
                        $loanFyear
                    ]);

                    $loanRow =
                        $loanCheck->fetch(
                            PDO::FETCH_ASSOC
                        );

                    if (!$loanRow) {

                        throw new Exception(
                            "السلفة رقم {$loanId}/{$loanFyear} غير موجودة."
                        );
                    }

                    // =================================================
                    // إعادة حساب مجموع الاستعاضات
                    // داخل Transaction
                    // =================================================

                    $sumCheck = $pdo->prepare("
                        SELECT
                            COALESCE(
                                SUM(replacement_amount),
                                0
                            )

                        FROM replacements

                        WHERE loan_id = ?
                          AND fyear = ?
                    ");

                    $sumCheck->execute([
                        $loanId,
                        $loanFyear
                    ]);

                    $currentSum =
                        (float)$sumCheck->fetchColumn();

                    // =================================================
                    // حساب المتبقي
                    // =================================================

                    $original =
                        (float)$loanRow['money_lent'];

                    $remaining =
                        $original - $currentSum;

                    if ($remaining < 0) {
                        $remaining = 0;
                    }

                    // =================================================
                    // حماية نهائية
                    // =================================================

                    if ($amount <= 0) {

                        throw new Exception(
                            "مبلغ الاستعاضة للسلفة رقم {$loanId} غير صالح."
                        );
                    }

                    if ($remaining <= 0) {

                        throw new Exception(
                            "السلفة رقم {$loanId} مكتملة بالفعل."
                        );
                    }

                    if (
                        $amount >
                        $remaining + 0.000001
                    ) {

                        throw new Exception(
                            "مبلغ الاستعاضة للسلفة رقم {$loanId} يتجاوز المتبقي. "
                            . "المتبقي: "
                            . number_format(
                                $remaining,
                                3
                            )
                        );
                    }

                    // =================================================
                    // إدخال الاستعاضة
                    // =================================================

                    $stmtIns->execute([
                        $loanId,
                        $loanFyear,
                        'سلفه بسند',
                        $loan['replacement_date'],
                        $amount,
                        $expense_id,
                        $updatedBy
                    ]);

                    // =================================================
                    // تحديث حالة السلفة
                    // =================================================

                    updateLoanStatus(
                        $pdo,
                        $loanId,
                        $loanFyear
                    );

                    // =================================================
                    // تحديث المستخدم الأخير للسلفة
                    // =================================================

                    $updLoan->execute([
                        $updatedBy,
                        $loanId,
                        $loanFyear
                    ]);
                }

                // =================================================
                // التأكد أن إجمالي المبالغ صالح
                // =================================================

                if ($total_amount <= 0) {

                    throw new Exception(
                        'إجمالي مبلغ الاستعاضة غير صالح.'
                    );
                }

                // =================================================
                // تثبيت العملية
                // =================================================

                $pdo->commit();

                // =================================================
                // الانتقال إلى صفحة المصروفات
                //
                // نرسل:
                // رقم السند
                // سنة السند
                // إجمالي مبالغ الاستعاضات
                // =================================================

                $amountParam =
                    number_format(
                        $total_amount,
                        3,
                        '.',
                        ''
                    );

                $noteParam =
                    rawurlencode(
                        'إعادة سلفه لحساب 15%:'
                    );

                // =================================================
                // سنة السند تؤخذ من expense_record
                // وليس من سنة السلف
                // =================================================

                $expId =
                    (string)
                    $expense_record['id'];

                $expFyear =
                    (string)
                    $expense_record['fyear'];

                // =================================================
                // رابط صفحة المصروفات
                // =================================================

                $redir =
                    "expenses.php?do=Expense"
                    . "&id="
                    . urlencode($expId)
                    . "&fyear="
                    . urlencode($expFyear)
                    . "&amount="
                    . urlencode($amountParam)
                    . "&note="
                    . $noteParam;

                header(
                    "Location: $redir"
                );

                exit;

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {

                    $pdo->rollBack();
                }

                $fieldErrors[] =
                    'حدث خطأ أثناء حفظ البيانات: '
                    . $e->getMessage();
            }
        }

        // ========================================================
        // عرض الأخطاء
        // ========================================================

        if (!empty($fieldErrors)) {

            echo '<div class="alert alert-danger">';
            echo '<ul class="mb-0">';

            foreach (
                $fieldErrors
                as $error
            ) {

                echo '<li>'
                    . htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    )
                    . '</li>';
            }

            echo '</ul>';
            echo '</div>';
        }
    }

    // ============================================================
    // ترقيم الصفحات
    // ============================================================

    if ($totalPages > 1):

        ?>

        <nav
            aria-label="Page navigation"
            class="mt-4">

            <ul class="pagination justify-content-center">

                <?php

                // =================================================
                // السابق
                // =================================================

                $prevPage =
                    $page - 1;

                $prevDisabled =
                    $page <= 1
                        ? 'disabled'
                        : '';

                $prevLink =
                    "loans.php?do=ReplaceMultipleLoans"
                    . "&page="
                    . $prevPage;

                if ($filter_id) {

                    $prevLink .=
                        "&loan_id="
                        . urlencode($filter_id);
                }

                if ($filter_fyear) {

                    $prevLink .=
                        "&fyear="
                        . urlencode($filter_fyear);
                }

                if ($filter_month) {

                    $prevLink .=
                        "&month="
                        . urlencode($filter_month);
                }

                if ($filter_reason) {

                    $prevLink .=
                        "&reason="
                        . urlencode($filter_reason);
                }

                if ($filter_received) {

                    $prevLink .=
                        "&received="
                        . urlencode($filter_received);
                }

                if ($exp_fyear) {

                    $prevLink .=
                        "&exp_fyear="
                        . urlencode($exp_fyear);
                }

                ?>

                <li
                    class="page-item
                    <?= $prevDisabled ?>">

                    <a
                        class="page-link"
                        href="<?= htmlspecialchars(
                            $prevLink,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        <?= $prevDisabled
                            ? 'tabindex="-1" aria-disabled="true"'
                            : '' ?>>

                        السابق

                    </a>

                </li>

                <?php

                // =================================================
                // أرقام الصفحات
                // =================================================

                for (
                    $i = 1;
                    $i <= $totalPages;
                    $i++
                ):

                    $active =
                        $i == $page
                            ? 'active'
                            : '';

                    $link =
                        "loans.php?do=ReplaceMultipleLoans"
                        . "&page="
                        . $i;

                    if ($filter_id) {

                        $link .=
                            "&loan_id="
                            . urlencode($filter_id);
                    }

                    if ($filter_fyear) {

                        $link .=
                            "&fyear="
                            . urlencode($filter_fyear);
                    }

                    if ($filter_month) {

                        $link .=
                            "&month="
                            . urlencode($filter_month);
                    }

                    if ($filter_reason) {

                        $link .=
                            "&reason="
                            . urlencode($filter_reason);
                    }

                    if ($filter_received) {

                        $link .=
                            "&received="
                            . urlencode($filter_received);
                    }

                    if ($exp_fyear) {

                        $link .=
                            "&exp_fyear="
                            . urlencode($exp_fyear);
                    }

                    ?>

                    <li
                        class="page-item
                        <?= $active ?>">

                        <a
                            class="page-link"
                            href="<?= htmlspecialchars(
                                $link,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">

                            <?= $i ?>

                        </a>

                    </li>

                <?php endfor; ?>

                <?php

                // =================================================
                // التالي
                // =================================================

                $nextPage =
                    $page + 1;

                $nextDisabled =
                    $page >= $totalPages
                        ? 'disabled'
                        : '';

                $nextLink =
                    "loans.php?do=ReplaceMultipleLoans"
                    . "&page="
                    . $nextPage;

                if ($filter_id) {

                    $nextLink .=
                        "&loan_id="
                        . urlencode($filter_id);
                }

                if ($filter_fyear) {

                    $nextLink .=
                        "&fyear="
                        . urlencode($filter_fyear);
                }

                if ($filter_month) {

                    $nextLink .=
                        "&month="
                        . urlencode($filter_month);
                }

                if ($filter_reason) {

                    $nextLink .=
                        "&reason="
                        . urlencode($filter_reason);
                }

                if ($filter_received) {

                    $nextLink .=
                        "&received="
                        . urlencode($filter_received);
                }

                if ($exp_fyear) {

                    $nextLink .=
                        "&exp_fyear="
                        . urlencode($exp_fyear);
                }

                ?>

                <li
                    class="page-item
                    <?= $nextDisabled ?>">

                    <a
                        class="page-link"
                        href="<?= $nextDisabled
                            ? '#'
                            : htmlspecialchars(
                                $nextLink,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        <?= $nextDisabled
                            ? 'tabindex="-1" aria-disabled="true"'
                            : '' ?>>

                        التالي

                    </a>

                </li>

            </ul>

        </nav>

    <?php endif; ?>

    <!-- =========================================================
         اختيار سنة السندات المحجوزة
         ========================================================= -->

    <div
        class="card my-3"
        style="width:95%; margin:0 auto;">

        <div class="card-body">

            <form
                method="GET"
                class="row g-2">

                <input
                    type="hidden"
                    name="do"
                    value="ReplaceMultipleLoans">

                <div class="col-md-4">

                    <label class="form-label">
                        اختر سنة السندات المحجوزة
                    </label>

                    <select
                        name="exp_fyear"
                        class="form-select">

                        <option value="">
                            <--- اختر السنة المالية --->
                        </option>

                        <?php
                        foreach (
                            $reservedYears
                            as $y
                        ):
                        ?>

                            <option
                                value="<?= htmlspecialchars(
                                    (string)$y,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                <?= (
                                    $exp_fyear
                                    === (string)$y
                                )
                                    ? 'selected'
                                    : '' ?>>

                                <?= htmlspecialchars(
                                    (string)$y,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div
                    class="col-md-3 d-flex align-items-end">

                    <button
                        type="submit"
                        class="btn btn-primary">

                        عرض السندات

                    </button>

                </div>

            </form>

            <?php if ($exp_fyear !== ''): ?>

                <div
                    class="alert alert-info mt-3 mb-0">

                    <?= empty($reservedVouchers)

                        ? "لا توجد سندات محجوزة في سنة "
                            . htmlspecialchars(
                                $exp_fyear,
                                ENT_QUOTES,
                                'UTF-8'
                            )
                            . "."

                        : "اختر السند الموحّد الذي سيُستخدم لكل عمليات الاستعاضة في هذه الدفعة."
                    ?>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <!-- =========================================================
         نموذج الاستعاضة
         ========================================================= -->

    <form
        method="POST"
        id="replacementForm"
        class="needs-validation"
        novalidate
        style="width:95%; margin:10px auto;">

        <!-- =====================================================
             السندات المحجوزة
             ===================================================== -->

        <?php if (!empty($reservedVouchers)): ?>

            <div class="card mb-3">

                <div class="card-header">

                    السندات المحجوزة في سنة
                    <?= htmlspecialchars(
                        $exp_fyear,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

                <div class="card-body">

                    <?php
                    foreach (
                        $reservedVouchers
                        as $v
                    ):
                    ?>

                        <div
                            class="form-check form-check-inline">

                            <input
                                class="form-check-input"
                                type="radio"
                                name="expense_id"
                                id="exp_<?= (int)$v['id'] ?>"
                                value="<?= (int)$v['id'] ?>"
                                <?= (
                                    isset(
                                        $_POST['expense_id']
                                    )
                                    && (int)
                                        $_POST['expense_id']
                                        === (int)$v['id']
                                )
                                    ? 'checked'
                                    : '' ?>>

                            <label
                                class="form-check-label"
                                for="exp_<?= (int)$v['id'] ?>">

                                سند
                                <?= (int)$v['id'] ?>
                                /
                                <?= htmlspecialchars(
                                    (string)$v['fyear'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </label>

                        </div>

                    <?php endforeach; ?>

                    <div
                        class="form-text mt-2">

                        سيتم استخدام السند المختار
                        لكل السلف المحددة أدناه
                        بغض النظر عن سنة السلفة.

                    </div>

                </div>

            </div>

        <?php else: ?>

            <div
                class="alert alert-warning">

                يرجى اختيار سنة بها سندات محجوزة أولاً،
                ثم اختر سندًا قبل الاستعاضة.

            </div>

        <?php endif; ?>

        <!-- =====================================================
             جدول السلف
             ===================================================== -->

        <div class="table-responsive">

            <table
                class="table table-bordered table-hover text-center align-middle"
                id="loans">

                <thead
                    class="bg-primary text-white">

                    <tr>

                        <th style="width:50px;">
                            م
                        </th>

                        <th>
                            رقم السلفة
                        </th>

                        <th>
                            تاريخ السلفة
                        </th>

                        <th>
                            البيان
                        </th>

                        <th>
                            المبلغ
                        </th>

                        <th>
                            المستلم
                        </th>

                        <th>
                            حالة السلفة
                        </th>

                        <th>
                            تفاصيل الاستعاضة
                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php

                    if ($count == 0):

                    ?>

                        <tr>

                            <td colspan="8">

                                <div
                                    class="alert alert-danger mt-3">

                                    لا توجد سلف مالية

                                </div>

                            </td>

                        </tr>

                    <?php

                    else:

                        $i = 1;

                        foreach (
                            $loans
                            as $loan
                        ):

                            $key =
                                $loan['id']
                                . '_'
                                . $loan['fyear'];

                            $total_replaced =
                                isset(
                                    $replacements_by_loan_fyear[
                                        $key
                                    ]
                                )
                                    ? (float)
                                        $replacements_by_loan_fyear[
                                            $key
                                        ]
                                    : 0.0;

                            $remaining =
                                (float)$loan['money_lent']
                                - $total_replaced;

                            if ($remaining < 0) {
                                $remaining = 0;
                            }

                            $isSelected =
                                isset(
                                    $_POST['loan_ids']
                                )
                                && in_array(
                                    $loan['id'],
                                    array_map(
                                        'intval',
                                        (array)
                                            $_POST['loan_ids']
                                    ),
                                    true
                                );

                            ?>

                            <tr>

                                <td>
                                    <?= $i ?>
                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $loan['id']
                                        . '/'
                                        . $loan['fyear'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </td>

                                <td>

                                    <?= orderDate(
                                        htmlspecialchars(
                                            $loan['date_taken'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $loan['reason'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </td>

                                <td>

                                    المبلغ الأصلي:
                                    <?= number_format(
                                        (float)$loan['money_lent'],
                                        3
                                    ) ?>

                                    <br>

                                    المتبقي:

                                    <strong>

                                        <?= number_format(
                                            $remaining,
                                            3
                                        ) ?>

                                    </strong>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $loan['receiver_name'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </td>

                                <td>

                                    <?php
                                    if (
                                        $loan['loan_status']
                                        === 'مكتمل'
                                    ):
                                    ?>

                                        <span
                                            class="badge bg-success">

                                            مكتمل

                                        </span>

                                    <?php else: ?>

                                        <span
                                            class="badge bg-warning text-dark">

                                            غير مكتمل

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td
                                    class="text-center">

                                    <!-- =================================
                                         اختيار السلفة
                                         ================================= -->

                                    <div
                                        class="form-check d-inline-block mb-2">

                                        <input
                                            type="checkbox"
                                            class="form-check-input loan-checkbox"
                                            name="loan_ids[]"
                                            value="<?= (int)$loan['id'] ?>"
                                            id="loan_<?= (int)$loan['id'] ?>"
                                            <?= $isSelected
                                                ? 'checked'
                                                : '' ?>>

                                        <label
                                            class="form-check-label"
                                            for="loan_<?= (int)$loan['id'] ?>">

                                            اختيار

                                        </label>

                                    </div>

                                    <!-- =================================
                                         حقول الاستعاضة
                                         ================================= -->

                                    <div
                                        class="replacement-fields"
                                        style="
                                            display:
                                            <?= $isSelected
                                                ? 'block'
                                                : 'none' ?>;
                                        ">

                                        <input
                                            type="date"
                                            name="replacement_date[<?= (int)$loan['id'] ?>]"
                                            class="form-control mb-2 replacement_date_multiple"
                                            placeholder="تاريخ الاستعاضة"
                                            value="<?= htmlspecialchars(
                                                $_POST[
                                                    'replacement_date'
                                                ][$loan['id']]
                                                ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">

                                        <input
                                            type="number"
                                            name="replacement_amount[<?= (int)$loan['id'] ?>]"
                                            class="form-control"
                                            placeholder="مبلغ الاستعاضة"
                                            step="0.001"
                                            min="0.001"
                                            max="<?= number_format(
                                                $remaining,
                                                3,
                                                '.',
                                                ''
                                            ) ?>"
                                            value="<?= htmlspecialchars(
                                                $_POST[
                                                    'replacement_amount'
                                                ][$loan['id']]
                                                ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">

                                        <input
                                            type="hidden"
                                            name="fyears[<?= (int)$loan['id'] ?>]"
                                            value="<?= (int)$loan['fyear'] ?>">

                                        <div
                                            class="text-muted small mt-1">

                                            الحد الأقصى:

                                            <?= number_format(
                                                $remaining,
                                                3
                                            ) ?>

                                        </div>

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

        </div>

        <!-- =====================================================
             زر المتابعة
             ===================================================== -->

        <div
            class="text-center mt-3">

            <button
                type="submit"
                class="btn btn-success btn-md">

                متابعة إلى صفحة المصروفات

            </button>

        </div>

    </form>

    <!-- =========================================================
         JavaScript
         إظهار وإخفاء حقول الاستعاضة
         ========================================================= -->

    <script>

        document.addEventListener(
            'DOMContentLoaded',
            function () {

                const checkboxes =
                    document.querySelectorAll(
                        '.loan-checkbox'
                    );

                checkboxes.forEach(
                    function (chk) {

                        chk.addEventListener(
                            'change',
                            function () {

                                const td =
                                    this.closest('td');

                                const fields =
                                    td
                                        ? td.querySelector(
                                            '.replacement-fields'
                                        )
                                        : null;

                                if (!fields) {
                                    return;
                                }

                                if (this.checked) {

                                    fields.style.display =
                                        'block';

                                } else {

                                    fields.style.display =
                                        'none';

                                    fields
                                        .querySelectorAll(
                                            'input'
                                        )
                                        .forEach(
                                            function (
                                                input
                                            ) {

                                                if (
                                                    input.type
                                                    !== 'hidden'
                                                ) {

                                                    input.value =
                                                        '';
                                                }
                                            }
                                        );
                                }
                            }
                        );
                    }
                );

            }
        );

    </script>

    <?php
}


// ======================================================
//  ReplaceSingleLoan - استعاضة سلفة واحدة بسند
// ======================================================
elseif ($do == 'ReplaceSingleLoan') {

    // ============================================================
    // استعاضة سلفة واحدة
    //
    // سلفه بسند:
    //   1) سند
    //   2) إيداع
    //
    // سلفه بغير سند:
    //   استعاضة مباشرة
    //
    // يمكن أن يكون للسلفة عدة استعاضات.
    // تصبح السلفة "مكتمل" عندما:
    //
    // SUM(replacements.replacement_amount)
    //        >=
    // loans.money_lent
    //
    // مع منع إدخال مبلغ أكبر من المتبقي.
    // ============================================================

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // ============================================================
    // المستخدم الحالي
    // username عندك يحتوي رقم المستخدم
    // ============================================================

    $updatedBy = isset($_SESSION['username'])
        ? (int) $_SESSION['username']
        : 0;

    // ============================================================
    // دالة تحديث حالة السلفة
    // ============================================================

    if (!function_exists('updateLoanStatus')) {
        function updateLoanStatus(PDO $pdo, int $loan_id, int $fyear): void
        {
            $stmt = $pdo->prepare("
                UPDATE loans
                SET
                    loan_status = CASE
                        WHEN (
                            SELECT COALESCE(SUM(r.replacement_amount), 0)
                            FROM replacements r
                            WHERE r.loan_id = loans.id
                              AND r.fyear = loans.fyear
                        ) >= loans.money_lent
                        THEN 'مكتمل'
                        ELSE 'غير مكتمل'
                    END,
                    updated_at = NOW()
                WHERE id = ?
                  AND fyear = ?
            ");

            $stmt->execute([
                $loan_id,
                $fyear
            ]);
        }
    }

    // ============================================================
    // جلب رقم السلفة والسنة
    // ============================================================

    $loan_id_get = isset($_GET['id'])
        ? (int) $_GET['id']
        : 0;

    $loan_fyear_get = isset($_GET['fyear'])
        ? (int) $_GET['fyear']
        : 0;

    // سنة السندات - اختيارية
    $exp_fyear = isset($_GET['exp_fyear'])
        ? trim($_GET['exp_fyear'])
        : '';

    if ($loan_id_get <= 0 || $loan_fyear_get <= 0) {
        echo '<div class="alert alert-danger">
                معرّف السلفة أو السنة المالية غير صحيح.
              </div>';
        return;
    }

    // ============================================================
    // جلب السلفة
    // ============================================================

    $loadedLoan = null;

    try {

        $q = $pdo->prepare("
            SELECT *
            FROM loans
            WHERE id = ?
              AND fyear = ?
            LIMIT 1
        ");

        $q->execute([
            $loan_id_get,
            $loan_fyear_get
        ]);

        $loadedLoan = $q->fetch(PDO::FETCH_ASSOC);

        if (!$loadedLoan) {
            echo '<div class="alert alert-danger">
                    لم يتم العثور على السلفة المطلوبة.
                  </div>';
            return;
        }

    } catch (Exception $e) {

        echo '<div class="alert alert-danger">
                خطأ في جلب بيانات السلفة:
                ' . htmlspecialchars(
                    $e->getMessage(),
                    ENT_QUOTES,
                    'UTF-8'
                ) . '
              </div>';

        return;
    }

    // ============================================================
    // حساب مجموع الاستعاضات والمتبقي
    // ============================================================

    function getLoanReplacementInfo(
        PDO $pdo,
        int $loan_id,
        int $fyear,
        float $money_lent
    ): array {

        $stmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(replacement_amount), 0) AS total_replaced
            FROM replacements
            WHERE loan_id = ?
              AND fyear = ?
        ");

        $stmt->execute([
            $loan_id,
            $fyear
        ]);

        $totalReplaced = (float) $stmt->fetchColumn();

        $remaining = $money_lent - $totalReplaced;

        // حماية من ظهور قيمة سالبة بسبب بيانات قديمة
        if ($remaining < 0) {
            $remaining = 0;
        }

        return [
            'total' => $totalReplaced,
            'remaining' => $remaining
        ];
    }

    $moneyLent = (float) $loadedLoan['money_lent'];

    $replacementInfo = getLoanReplacementInfo(
        $pdo,
        $loan_id_get,
        $loan_fyear_get,
        $moneyLent
    );

    $already = $replacementInfo['total'];
    $remainingForLoaded = $replacementInfo['remaining'];

    // ============================================================
    // تحديد نوع المطالبة
    // ============================================================

    $claimType = trim(
        (string) $loadedLoan['claim_type']
    );

    $normClaim = preg_replace(
        '/\s+/u',
        '',
        $claimType
    );

    $isWithVoucher =
        ($normClaim === 'سلفهبسند');

    $isWithoutVoucher =
        ($normClaim === 'سلفهبغيرسند');

    // ============================================================
    // جلب السندات المحجوزة للمستخدم الحالي
    // فقط عند اختيار سند
    // ============================================================

    $reservedVouchers = [];

    $voucherScopeLabel = '';

    $currentYear = (int) date('Y');
    $prevYear = $currentYear - 1;

    if ($isWithVoucher) {

        try {

            if (
                $exp_fyear !== ''
                && ctype_digit($exp_fyear)
            ) {

                $sql = "
                    SELECT
                        id,
                        fyear
                    FROM expenses
                    WHERE created_at IS NULL
                      AND booked_by = ?
                      AND is_booked = 1
                      AND fyear = ?
                    ORDER BY id ASC
                ";

                $vs = $pdo->prepare($sql);

                $vs->execute([
                    $_SESSION['username'] ?? '',
                    (int) $exp_fyear
                ]);

                $reservedVouchers =
                    $vs->fetchAll(PDO::FETCH_ASSOC);

                $voucherScopeLabel =
                    'السنة المالية: '
                    . htmlspecialchars(
                        $exp_fyear,
                        ENT_QUOTES,
                        'UTF-8'
                    );

            } else {

                $sql = "
                    SELECT
                        id,
                        fyear
                    FROM expenses
                    WHERE created_at IS NULL
                      AND booked_by = ?
                      AND is_booked = 1
                      AND fyear IN (?, ?)
                    ORDER BY fyear DESC, id ASC
                ";

                $vs = $pdo->prepare($sql);

                $vs->execute([
                    $_SESSION['username'] ?? '',
                    $prevYear,
                    $currentYear
                ]);

                $reservedVouchers =
                    $vs->fetchAll(PDO::FETCH_ASSOC);

                $voucherScopeLabel =
                    'السنتان: '
                    . htmlspecialchars(
                        (string) $currentYear,
                        ENT_QUOTES,
                        'UTF-8'
                    )
                    . ' و '
                    . htmlspecialchars(
                        (string) $prevYear,
                        ENT_QUOTES,
                        'UTF-8'
                    );
            }

        } catch (Exception $e) {

            $reservedVouchers = [];

            $voucherScopeLabel =
                'حدث خطأ أثناء جلب السندات: '
                . htmlspecialchars(
                    $e->getMessage(),
                    ENT_QUOTES,
                    'UTF-8'
                );
        }
    }

    // ============================================================
    // رسائل الجلسة
    // ============================================================

    foreach (
        [
            'flash' => 'danger',
            'warning' => 'warning',
            'danger' => 'danger',
            'success' => 'success'
        ]
        as $key => $cls
    ) {

        if (!empty($_SESSION[$key])) {

            echo "<div class='alert alert-$cls'>"
                . htmlspecialchars(
                    $_SESSION[$key],
                    ENT_QUOTES,
                    'UTF-8'
                )
                . "</div>";

            unset($_SESSION[$key]);
        }
    }

    // ============================================================
    // معالجة POST
    // ============================================================

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // ========================================================
        // حماية المستخدم
        // ========================================================

        if ($updatedBy <= 0) {

            echo '<div class="alert alert-danger">
                    تعذر تحديد المستخدم الحالي.
                  </div>';

        } else {

            // ====================================================
            // سلفه بسند
            // ====================================================

            if ($isWithVoucher) {

                $fieldErrors = [];

                $formExpenseId = isset($_POST['expense_id'])
                    ? (int) $_POST['expense_id']
                    : 0;

                $formLoanId = isset($_POST['loan_id'])
                    ? (int) $_POST['loan_id']
                    : 0;

                $formLoanFyear = isset($_POST['loan_fyear'])
                    ? (int) $_POST['loan_fyear']
                    : 0;

                $formDate = trim(
                    $_POST['replacement_date'] ?? ''
                );

                $formAmountRaw = trim(
                    $_POST['replacement_amount'] ?? ''
                );

                $replacementMethod =
                    trim(
                        $_POST['replacement_method'] ?? ''
                    );

                // ================================================
                // التحقق من طريقة الاستعاضة
                // ================================================

                if (
                    !in_array(
                        $replacementMethod,
                        ['سند', 'إيداع'],
                        true
                    )
                ) {

                    $fieldErrors[] =
                        'يرجى اختيار طريقة الاستعاضة: سند أو إيداع.';
                }

                // ================================================
                // التحقق من السلفة
                // ================================================

                if (
                    $formLoanId <= 0
                    || $formLoanFyear <= 0
                ) {

                    $fieldErrors[] =
                        'بيانات السلفة غير صالحة.';

                } else {

                    $q = $pdo->prepare("
                        SELECT
                            id,
                            fyear,
                            money_lent,
                            loan_status
                        FROM loans
                        WHERE id = ?
                          AND fyear = ?
                        LIMIT 1
                    ");

                    $q->execute([
                        $formLoanId,
                        $formLoanFyear
                    ]);

                    $loanRow =
                        $q->fetch(PDO::FETCH_ASSOC);

                    if (!$loanRow) {

                        $fieldErrors[] =
                            "السلفة رقم {$formLoanId} / السنة {$formLoanFyear} غير موجودة.";

                    } else {

                        // ========================================
                        // التحقق من التاريخ
                        // ========================================

                        if ($formDate === '') {

                            $fieldErrors[] =
                                'تاريخ الاستعاضة مطلوب.';

                        } else {

                            $d = DateTime::createFromFormat(
                                'Y-m-d',
                                $formDate
                            );

                            if (
                                !$d
                                || $d->format('Y-m-d')
                                    !== $formDate
                            ) {

                                $fieldErrors[] =
                                    'تاريخ الاستعاضة غير صالح.';
                            }
                        }

                        // ========================================
                        // التحقق من المبلغ
                        // ========================================

                        if (
                            $formAmountRaw === ''
                            || !is_numeric($formAmountRaw)
                        ) {

                            $fieldErrors[] =
                                'مبلغ الاستعاضة مطلوب ويجب أن يكون رقمًا صالحًا.';

                        } else {

                            $amount =
                                (float) $formAmountRaw;

                            if ($amount <= 0) {

                                $fieldErrors[] =
                                    'مبلغ الاستعاضة يجب أن يكون أكبر من صفر.';
                            }
                        }

                        // ========================================
                        // إعادة حساب المتبقي
                        // ========================================

                        if (empty($fieldErrors)) {

                            $sumStmt = $pdo->prepare("
                                SELECT
                                    COALESCE(
                                        SUM(replacement_amount),
                                        0
                                    )
                                FROM replacements
                                WHERE loan_id = ?
                                  AND fyear = ?
                            ");

                            $sumStmt->execute([
                                $formLoanId,
                                $formLoanFyear
                            ]);

                            $currentSum =
                                (float) $sumStmt->fetchColumn();

                            $loanAmount =
                                (float) $loanRow['money_lent'];

                            $remaining =
                                $loanAmount - $currentSum;

                            if ($remaining < 0) {
                                $remaining = 0;
                            }

                            // ====================================
                            // منع الاستعاضة إذا اكتملت السلفة
                            // ====================================

                            if ($remaining <= 0) {

                                $fieldErrors[] =
                                    'هذه السلفة مكتملة بالفعل ولا يوجد مبلغ متبقٍ للاستعاضة.';

                            } elseif (
                                $amount > $remaining + 0.000001
                            ) {

                                $fieldErrors[] =
                                    'مبلغ الاستعاضة أكبر من المتبقي. '
                                    . 'المتبقي: '
                                    . number_format(
                                        $remaining,
                                        3
                                    );
                            }
                        }
                    }
                }

                // ================================================
                // إذا كانت الطريقة "سند"
                // ================================================

                $expenseRecord = null;

                if (
                    empty($fieldErrors)
                    && $replacementMethod === 'سند'
                ) {

                    if ($formExpenseId <= 0) {

                        $fieldErrors[] =
                            'يرجى اختيار السند المحجوز.';
                    } else {

                        $stmt = $pdo->prepare("
                            SELECT
                                id,
                                fyear
                            FROM expenses
                            WHERE id = ?
                              AND created_at IS NULL
                              AND booked_by = ?
                              AND is_booked = 1
                            LIMIT 1
                        ");

                        $stmt->execute([
                            $formExpenseId,
                            $_SESSION['username'] ?? ''
                        ]);

                        $expenseRecord =
                            $stmt->fetch(PDO::FETCH_ASSOC);

                        if (!$expenseRecord) {

                            $fieldErrors[] =
                                'السند المختار غير صالح أو لا يخص المستخدم الحالي.';
                        }
                    }

                } elseif (
                    $replacementMethod === 'إيداع'
                ) {

                    // الإيداع لا يحتاج expense_id
                    $formExpenseId = 0;
                    $expenseRecord = null;
                }

                // ================================================
                // الحفظ
                // ================================================

                if (empty($fieldErrors)) {

                    try {

                        $pdo->beginTransaction();

                        // إعادة الحساب داخل Transaction
                        $sumStmt = $pdo->prepare("
                            SELECT
                                COALESCE(
                                    SUM(replacement_amount),
                                    0
                                )
                            FROM replacements
                            WHERE loan_id = ?
                              AND fyear = ?
                        ");

                        $sumStmt->execute([
                            $formLoanId,
                            $formLoanFyear
                        ]);

                        $currentSum =
                            (float) $sumStmt->fetchColumn();

                        $loanAmount =
                            (float) $loanRow['money_lent'];

                        $remaining =
                            $loanAmount - $currentSum;

                        if ($remaining < 0) {
                            $remaining = 0;
                        }

                        $amount =
                            (float) $formAmountRaw;

                        // حماية أخيرة
                        if ($amount <= 0) {
                            throw new Exception(
                                'مبلغ الاستعاضة غير صالح.'
                            );
                        }

                        if (
                            $amount >
                            $remaining + 0.000001
                        ) {

                            throw new Exception(
                                'مبلغ الاستعاضة يتجاوز المتبقي.'
                            );
                        }

                        // ========================================
                        // تحديد expense_id
                        // ========================================

                        $expenseId =
                            ($replacementMethod === 'سند')
                            ? $formExpenseId
                            : null;

                        // ========================================
                        // إدخال الاستعاضة
                        // ========================================

                        $stmtIns = $pdo->prepare("
                            INSERT INTO replacements (
                                loan_id,
                                fyear,
                                method,
                                replacement_date,
                                replacement_amount,
                                expense_id,
                                updated_by
                            )
                            VALUES (
                                ?,
                                ?,
                                ?,
                                ?,
                                ?,
                                ?,
                                ?
                            )
                        ");

                        $stmtIns->execute([
                            $formLoanId,
                            $formLoanFyear,
                            $replacementMethod,
                            $formDate,
                            $amount,
                            $expenseId,
                            $updatedBy
                        ]);

                        // ========================================
                        // تحديث حالة السلفة
                        // ========================================

                        updateLoanStatus(
                            $pdo,
                            $formLoanId,
                            $formLoanFyear
                        );

                        // ========================================
                        // إذا كانت الطريقة سند
                        // ربط السلفة بالسند
                        // ========================================

                        if (
                            $replacementMethod === 'سند'
                            && $formExpenseId > 0
                        ) {

                            $upd = $pdo->prepare("
                                UPDATE loans
                                SET
                                    expense_id = :exp_id,
                                    updated_by = :updated_by,
                                    updated_at = NOW()
                                WHERE id = :loan_id
                                  AND fyear = :fyear
                                  AND (
                                      expense_id IS NULL
                                      OR expense_id = 0
                                      OR expense_id = :exp_id
                                  )
                            ");

                            $upd->execute([
                                ':exp_id' => $formExpenseId,
                                ':updated_by' => $updatedBy,
                                ':loan_id' => $formLoanId,
                                ':fyear' => $formLoanFyear
                            ]);

                        } else {

                            // إيداع
                            $upd = $pdo->prepare("
                                UPDATE loans
                                SET
                                    updated_by = :updated_by,
                                    updated_at = NOW()
                                WHERE id = :loan_id
                                  AND fyear = :fyear
                            ");

                            $upd->execute([
                                ':updated_by' => $updatedBy,
                                ':loan_id' => $formLoanId,
                                ':fyear' => $formLoanFyear
                            ]);
                        }

                        $pdo->commit();

                        // ========================================
                        // إذا كان سند:
                        // الانتقال إلى صفحة المصروفات
                        // ========================================

                        if (
                            $replacementMethod === 'سند'
                            && $expenseRecord
                        ) {

                            $amountParam =
                                number_format(
                                    $amount,
                                    3,
                                    '.',
                                    ''
                                );

                            $noteParam =
                                rawurlencode(
                                    'إعادة سلفه لحساب 15%:'
                                );

                            $expId =
                                (string) $expenseRecord['id'];

                            $expFyear =
                                (string) $expenseRecord['fyear'];

                            $redir =
                                "expenses.php?do=Expense"
                                . "&id="
                                . urlencode($expId)
                                . "&fyear="
                                . urlencode($expFyear)
                                . "&amount="
                                . urlencode($amountParam)
                                . "&note="
                                . $noteParam;

                            header(
                                "Location: $redir"
                            );

                            exit;
                        }

                        // ========================================
                        // الإيداع:
                        // البقاء في نفس الصفحة
                        // ========================================

                        $_SESSION['success'] =
                            'تم تسجيل الاستعاضة عن طريق الإيداع بنجاح.';

                        header(
                            "Location: ?do=ReplaceSingleLoan"
                            . "&id="
                            . urlencode(
                                (string) $loan_id_get
                            )
                            . "&fyear="
                            . urlencode(
                                (string) $loan_fyear_get
                            )
                        );

                        exit;

                    } catch (Exception $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        $fieldErrors[] =
                            'حدث خطأ أثناء حفظ البيانات: '
                            . $e->getMessage();
                    }
                }

                // ================================================
                // عرض الأخطاء
                // ================================================

                if (!empty($fieldErrors)) {

                    echo '<div class="alert alert-danger">';
                    echo '<ul class="mb-0">';

                    foreach ($fieldErrors as $err) {

                        echo '<li>'
                            . htmlspecialchars(
                                $err,
                                ENT_QUOTES,
                                'UTF-8'
                            )
                            . '</li>';
                    }

                    echo '</ul>';
                    echo '</div>';
                }

            // ====================================================
            // سلفه بغير سند
            // ====================================================

            } elseif ($isWithoutVoucher) {

                $errors = [];
                $successMsg = '';

                $replaceDate =
                    isset($_POST['replacement_date'])
                    ? trim($_POST['replacement_date'])
                    : '';

                $replaceAmountRaw =
                    isset($_POST['replacement_amount'])
                    ? trim($_POST['replacement_amount'])
                    : '';

                // ================================================
                // التاريخ
                // ================================================

                if ($replaceDate === '') {

                    $errors[] =
                        'الرجاء إدخال تاريخ الاستعاضة.';

                } else {

                    $d = DateTime::createFromFormat(
                        'Y-m-d',
                        $replaceDate
                    );

                    if (
                        !$d
                        || $d->format('Y-m-d')
                            !== $replaceDate
                    ) {

                        $errors[] =
                            'تاريخ الاستعاضة غير صالح.';
                    }
                }

                // ================================================
                // المبلغ
                // ================================================

                if (
                    $replaceAmountRaw === ''
                    || !is_numeric($replaceAmountRaw)
                ) {

                    $errors[] =
                        'مبلغ الاستعاضة مطلوب ويجب أن يكون رقمًا صالحًا.';

                } else {

                    $replaceAmount =
                        (float) $replaceAmountRaw;

                    if ($replaceAmount <= 0) {

                        $errors[] =
                            'مبلغ الاستعاضة يجب أن يكون أكبر من صفر.';
                    }
                }

                // ================================================
                // إعادة حساب المتبقي
                // ================================================

                if (empty($errors)) {

                    $qSum2 = $pdo->prepare("
                        SELECT
                            COALESCE(
                                SUM(replacement_amount),
                                0
                            )
                        FROM replacements
                        WHERE loan_id = ?
                          AND fyear = ?
                    ");

                    $qSum2->execute([
                        $loan_id_get,
                        $loan_fyear_get
                    ]);

                    $totalReplacedNow =
                        (float) $qSum2->fetchColumn();

                    $remainingNow =
                        $moneyLent - $totalReplacedNow;

                    if ($remainingNow < 0) {
                        $remainingNow = 0;
                    }

                    if ($remainingNow <= 0) {

                        $errors[] =
                            'هذه السلفة مكتملة بالفعل ولا يوجد مبلغ متبقٍ.';

                    } elseif (
                        $replaceAmount >
                        $remainingNow + 0.000001
                    ) {

                        $errors[] =
                            'مبلغ الاستعاضة يتجاوز المتبقي من السلفة. '
                            . 'المتبقي: '
                            . number_format(
                                $remainingNow,
                                3
                            );
                    }
                }

                // ================================================
                // الحفظ
                // ================================================

                if (empty($errors)) {

                    try {

                        $pdo->beginTransaction();

                        // إعادة الحساب داخل Transaction
                        $qSum2 = $pdo->prepare("
                            SELECT
                                COALESCE(
                                    SUM(replacement_amount),
                                    0
                                )
                            FROM replacements
                            WHERE loan_id = ?
                              AND fyear = ?
                        ");

                        $qSum2->execute([
                            $loan_id_get,
                            $loan_fyear_get
                        ]);

                        $totalReplacedNow =
                            (float) $qSum2->fetchColumn();

                        $remainingNow =
                            $moneyLent - $totalReplacedNow;

                        if ($remainingNow < 0) {
                            $remainingNow = 0;
                        }

                        $replaceAmount =
                            (float) $replaceAmountRaw;

                        if (
                            $replaceAmount >
                            $remainingNow + 0.000001
                        ) {

                            throw new Exception(
                                'مبلغ الاستعاضة يتجاوز المتبقي.'
                            );
                        }

                        // ========================================
                        // إدخال الاستعاضة
                        // ========================================

                        $ins = $pdo->prepare("
                            INSERT INTO replacements (
                                loan_id,
                                fyear,
                                method,
                                replacement_date,
                                replacement_amount,
                                expense_id,
                                updated_by
                            )
                            VALUES (
                                ?,
                                ?,
                                ?,
                                ?,
                                ?,
                                NULL,
                                ?
                            )
                        ");

                        $ins->execute([
                            $loan_id_get,
                            $loan_fyear_get,
                            'سلفه بغير سند',
                            $replaceDate,
                            $replaceAmount,
                            $updatedBy
                        ]);

                        // ========================================
                        // تحديث حالة السلفة
                        // ========================================

                        updateLoanStatus(
                            $pdo,
                            $loan_id_get,
                            $loan_fyear_get
                        );

                        // تسجيل آخر مستخدم
                        $upd = $pdo->prepare("
                            UPDATE loans
                            SET
                                updated_by = ?,
                                updated_at = NOW()
                            WHERE id = ?
                              AND fyear = ?
                        ");

                        $upd->execute([
                            $updatedBy,
                            $loan_id_get,
                            $loan_fyear_get
                        ]);

                        $pdo->commit();

                        $_SESSION['success'] =
                            'تمت عملية استعاضة السلفة بنجاح.';

                        header(
                            "Location: ?do=ReplaceSingleLoan"
                            . "&id="
                            . urlencode(
                                (string) $loan_id_get
                            )
                            . "&fyear="
                            . urlencode(
                                (string) $loan_fyear_get
                            )
                        );

                        exit;

                    } catch (Exception $e) {

                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        $errors[] =
                            'حدث خطأ أثناء تنفيذ العملية: '
                            . $e->getMessage();
                    }
                }

                // ================================================
                // عرض الأخطاء
                // ================================================

                if (!empty($errors)) {

                    echo '<div class="alert alert-danger">';
                    echo '<ul class="mb-0">';

                    foreach ($errors as $er) {

                        echo '<li>'
                            . htmlspecialchars(
                                $er,
                                ENT_QUOTES,
                                'UTF-8'
                            )
                            . '</li>';
                    }

                    echo '</ul>';
                    echo '</div>';
                }

                if (!empty($successMsg)) {

                    echo '<div class="alert alert-success">'
                        . htmlspecialchars(
                            $successMsg,
                            ENT_QUOTES,
                            'UTF-8'
                        )
                        . '</div>';
                }
            }
        }
    }

    // ============================================================
    // إعادة حساب البيانات بعد أي عملية
    // ============================================================

    $replacementInfo = getLoanReplacementInfo(
        $pdo,
        $loan_id_get,
        $loan_fyear_get,
        $moneyLent
    );

    $already =
        $replacementInfo['total'];

    $remainingForLoaded =
        $replacementInfo['remaining'];

    // ============================================================
    // تحديد الحالة الحالية من قاعدة البيانات
    // ============================================================

    $statusStmt = $pdo->prepare("
        SELECT loan_status
        FROM loans
        WHERE id = ?
          AND fyear = ?
        LIMIT 1
    ");

    $statusStmt->execute([
        $loan_id_get,
        $loan_fyear_get
    ]);

    $currentLoanStatus =
        (string) $statusStmt->fetchColumn();

    // ============================================================
    // واجهة العرض
    // ============================================================
    ?>

    <h2 class="text-center my-3">
        استعاضة سلفة واحدة
    </h2>

    <div class="card mb-3"
        style="width:95%; margin:0 auto;">

        <div class="card-header">
            تفاصيل السلفة
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-3">
                    <strong>رقم/سنة السلفة:</strong>
                    <?= (int)$loadedLoan['id'] ?>/<?= htmlspecialchars(
                        (string)$loadedLoan['fyear'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <div class="col-md-3">
                    <strong>نوع المطالبة:</strong>
                    <?= htmlspecialchars(
                        (string)$loadedLoan['claim_type'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <div class="col-md-3">
                    <strong>حالة السلفة:</strong>

                    <?php if ($currentLoanStatus === 'مكتمل'): ?>

                        <span class="badge bg-success">
                            مكتمل
                        </span>

                    <?php else: ?>

                        <span class="badge bg-warning text-dark">
                            غير مكتمل
                        </span>

                    <?php endif; ?>

                </div>

                <div class="col-md-3">
                    <strong>المبلغ الأصلي:</strong>
                    <?= number_format(
                        $moneyLent,
                        3
                    ) ?>
                </div>

                <div class="col-md-3">
                    <strong>المستعاض حتى الآن:</strong>
                    <?= number_format(
                        $already,
                        3
                    ) ?>
                </div>

                <div class="col-md-3">
                    <strong>المتبقي:</strong>

                    <span class="<?= $remainingForLoaded > 0
                        ? 'text-danger'
                        : 'text-success' ?>">

                        <?= number_format(
                            $remainingForLoaded,
                            3
                        ) ?>

                    </span>
                </div>

                <div class="col-md-3">
                    <strong>الرقم المرجعي:</strong>
                    <?= htmlspecialchars(
                        (string)($loadedLoan['ref_no'] ?? ''),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <div class="col-md-3">
                    <strong>تاريخ أخذ السلفة:</strong>
                    <?= htmlspecialchars(
                        (string)($loadedLoan['date_taken'] ?? ''),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <div class="col-md-3">
                    <strong>المستلم:</strong>
                    <?= htmlspecialchars(
                        (string)($loadedLoan['receiver_name'] ?? ''),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <div class="col-md-3">
                    <strong>الهاتف:</strong>
                    <?= htmlspecialchars(
                        (string)($loadedLoan['phone'] ?? ''),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <div class="col-md-12">
                    <strong>السبب:</strong>
                    <?= nl2br(
                        htmlspecialchars(
                            (string)($loadedLoan['reason'] ?? ''),
                            ENT_QUOTES,
                            'UTF-8'
                        )
                    ) ?>
                </div>

            </div>

        </div>
    </div>

    <!-- =========================================================
         سجل الاستعاضات
         ========================================================= -->

    <div class="card mb-3"
        style="width:95%; margin:0 auto;">

        <div class="card-header">
            سجلات الاستعاضة
        </div>

        <div class="card-body table-responsive">

            <table class="table table-sm table-bordered align-middle text-center">

                <thead class="table-light">

                    <tr>
                        <th>#</th>
                        <th>التاريخ</th>
                        <th>المبلغ</th>
                        <th>طريقة الاستعاضة</th>
                        <th>رقم السند</th>
                        <th>المستخدم</th>
                        <th>أضيفت في</th>
                    </tr>

                </thead>

                <tbody>

                    <?php

                    try {

                        $qRep = $pdo->prepare("
                            SELECT
                                id,
                                replacement_date,
                                replacement_amount,
                                method,
                                expense_id,
                                updated_by,
                                created_at
                            FROM replacements
                            WHERE loan_id = ?
                              AND fyear = ?
                            ORDER BY id DESC
                        ");

                        $qRep->execute([
                            $loan_id_get,
                            $loan_fyear_get
                        ]);

                        $rows =
                            $qRep->fetchAll(
                                PDO::FETCH_ASSOC
                            );

                    } catch (Exception $e) {

                        $rows = [];

                        echo '<tr>
                                <td colspan="7"
                                    class="text-danger">
                                    تعذر جلب الاستعاضات:
                                    '
                            . htmlspecialchars(
                                $e->getMessage(),
                                ENT_QUOTES,
                                'UTF-8'
                            )
                            . '
                                </td>
                              </tr>';
                    }

                    if (!empty($rows)) {

                        foreach ($rows as $r) {

                            echo '<tr>';

                            echo '<td>'
                                . (int)$r['id']
                                . '</td>';

                            echo '<td>'
                                . htmlspecialchars(
                                    (string)(
                                        $r['replacement_date']
                                        ?? ''
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                )
                                . '</td>';

                            echo '<td>'
                                . number_format(
                                    (float)(
                                        $r['replacement_amount']
                                        ?? 0
                                    ),
                                    3
                                )
                                . '</td>';

                            echo '<td>';

                            if (
                                ($r['method'] ?? '')
                                === 'سند'
                            ) {

                                echo '<span class="badge bg-primary">
                                        سند
                                      </span>';

                            } elseif (
                                ($r['method'] ?? '')
                                === 'إيداع'
                            ) {

                                echo '<span class="badge bg-success">
                                        إيداع
                                      </span>';

                            } else {

                                echo '<span class="badge bg-secondary">'
                                    . htmlspecialchars(
                                        (string)(
                                            $r['method']
                                            ?? ''
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    )
                                    . '</span>';
                            }

                            echo '</td>';

                            echo '<td>'
                                . (
                                    !empty($r['expense_id'])
                                    ? (int)$r['expense_id']
                                    : '-'
                                )
                                . '</td>';

                            echo '<td>'
                                . (
                                    !empty($r['updated_by'])
                                    ? staff_name($pdo, (int)$r['updated_by'])
                                    : '-'
                                )
                                . '</td>';

                            echo '<td>'
                                . htmlspecialchars(
                                    (string)(
                                        $r['created_at']
                                        ?? ''
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                )
                                . '</td>';

                            echo '</tr>';
                        }

                    } else {

                        echo '<tr>
                                <td colspan="7"
                                    class="text-center text-muted">
                                    لا توجد استعاضات مسجلة بعد.
                                </td>
                              </tr>';
                    }

                    ?>

                </tbody>

            </table>

        </div>
    </div>

    <!-- =========================================================
         سلفه بسند
         ========================================================= -->

    <?php if ($isWithVoucher): ?>

        <form method="GET"
            class="card mb-3"
            style="width:95%; margin:10px auto;">

            <input type="hidden"
                name="do"
                value="ReplaceSingleLoan">

            <input type="hidden"
                name="id"
                value="<?= (int)$loan_id_get ?>">

            <input type="hidden"
                name="fyear"
                value="<?= (int)$loan_fyear_get ?>">

            <div class="card-body">

                <div class="row g-2">

                    <div class="col-md-4">

                        <label class="form-label">
                            فلترة سنة السندات
                        </label>

                        <select name="exp_fyear"
                            class="form-select">

                            <option value="">
                                — السنة الحالية والماضية —
                            </option>

                            <option
                                value="<?= $currentYear ?>"
                                <?= $exp_fyear === (string)$currentYear
                                    ? 'selected'
                                    : '' ?>>

                                <?= $currentYear ?>

                            </option>

                            <option
                                value="<?= $prevYear ?>"
                                <?= $exp_fyear === (string)$prevYear
                                    ? 'selected'
                                    : '' ?>>

                                <?= $prevYear ?>

                            </option>

                        </select>

                    </div>

                    <div class="col-md-3 d-flex align-items-end">

                        <button type="submit"
                            class="btn btn-primary">

                            تطبيق الفلترة

                        </button>

                    </div>

                    <div class="col-md-12">

                        <div class="alert alert-info mb-0">

                            النطاق المعروض:
                            <strong>
                                <?= $voucherScopeLabel ?>
                            </strong>

                        </div>

                    </div>

                </div>

            </div>

        </form>


        <!-- =====================================================
             نموذج الاستعاضة
             ===================================================== -->

        <?php if ($remainingForLoaded > 0): ?>

            <form method="POST"
                class="card card-body"
                style="width:95%; margin:10px auto;">

                <input type="hidden"
                    name="loan_id"
                    value="<?= (int)$loadedLoan['id'] ?>">

                <input type="hidden"
                    name="loan_fyear"
                    value="<?= (int)$loadedLoan['fyear'] ?>">

                <div class="row g-3">

                    <!-- طريقة الاستعاضة -->

                    <div class="col-md-4">

                        <label class="form-label">
                            طريقة الاستعاضة
                        </label>

                        <select
                            name="replacement_method"
                            id="replacement_method"
                            class="form-select"
                            required>

                            <option value="">
                                اختر طريقة الاستعاضة
                            </option>

                            <option value="سند"
                                <?= (
                                    ($_POST['replacement_method'] ?? '')
                                    === 'سند'
                                )
                                    ? 'selected'
                                    : '' ?>>

                                سند

                            </option>

                            <option value="إيداع"
                                <?= (
                                    ($_POST['replacement_method'] ?? '')
                                    === 'إيداع'
                                )
                                    ? 'selected'
                                    : '' ?>>

                                إيداع

                            </option>

                        </select>

                    </div>

                    <!-- التاريخ -->

                    <div class="col-md-4">

                        <label class="form-label">
                            تاريخ الاستعاضة
                        </label>

                        <input type="date"
                            name="replacement_date"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                $_POST['replacement_date']
                                ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            required>

                    </div>

                    <!-- المبلغ -->

                    <div class="col-md-4">

                        <label class="form-label">
                            مبلغ الاستعاضة
                        </label>

                        <input type="number"
                            step="0.001"
                            min="0.001"
                            max="<?= htmlspecialchars(
                                number_format(
                                    $remainingForLoaded,
                                    3,
                                    '.',
                                    ''
                                ),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            name="replacement_amount"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                $_POST['replacement_amount']
                                ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            placeholder="0.000"
                            required>

                        <div class="form-text">

                            المتبقي:
                            <strong>
                                <?= number_format(
                                    $remainingForLoaded,
                                    3
                                ) ?>
                            </strong>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     قسم السند
                     ================================================= -->

                <div id="voucherSection"
                    class="mt-3"
                    style="display:none;">

                    <?php if (!empty($reservedVouchers)): ?>

                        <div class="card">

                            <div class="card-header bg-primary text-white">

                                اختر السند

                            </div>

                            <div class="card-body">

                                <?php

                                $byYear = [];

                                foreach (
                                    $reservedVouchers
                                    as $v
                                ) {

                                    $y =
                                        (string)$v['fyear'];

                                    if (
                                        !isset(
                                            $byYear[$y]
                                        )
                                    ) {

                                        $byYear[$y] = [];
                                    }

                                    $byYear[$y][] = $v;
                                }

                                krsort(
                                    $byYear,
                                    SORT_NUMERIC
                                );

                                foreach (
                                    $byYear
                                    as $yearKey => $rows
                                ) {

                                    echo '<div class="mb-2">
                                            <span class="badge bg-secondary">'
                                        . htmlspecialchars(
                                            $yearKey,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )
                                        . '</span>
                                          </div>';

                                    echo '<div class="d-flex flex-wrap gap-3 mb-3">';

                                    foreach (
                                        $rows
                                        as $v
                                    ) {

                                        $vid =
                                            (int)$v['id'];

                                        $checked =
                                            (
                                                (int)(
                                                    $_POST['expense_id']
                                                    ?? 0
                                                )
                                                === $vid
                                            )
                                                ? 'checked'
                                                : '';

                                        echo '<div class="form-check">';

                                        echo '<input
                                                class="form-check-input"
                                                type="radio"
                                                name="expense_id"
                                                id="exp_'
                                            . $vid
                                            . '"
                                                value="'
                                            . $vid
                                            . '"
                                                '
                                            . $checked
                                            . '>';

                                        echo '<label
                                                class="form-check-label"
                                                for="exp_'
                                            . $vid
                                            . '">

                                                سند '
                                            . $vid
                                            . '/'
                                            . htmlspecialchars(
                                                $yearKey,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            )
                                            . '

                                              </label>';

                                        echo '</div>';
                                    }

                                    echo '</div>';
                                }

                                ?>

                            </div>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-warning">

                            لا توجد سندات محجوزة ضمن النطاق المحدد.

                        </div>

                    <?php endif; ?>

                </div>


                <!-- =================================================
                     زر الحفظ
                     ================================================= -->

                <div class="text-center mt-4">

                    <button type="submit"
                        class="btn btn-success px-5">

                        💾 حفظ الاستعاضة

                    </button>

                </div>

            </form>

        <?php else: ?>

            <div class="alert alert-success"
                style="width:95%; margin:10px auto;">

                هذه السلفة مكتملة بالكامل، ولا يوجد مبلغ متبقٍ للاستعاضة.

            </div>

        <?php endif; ?>


    <!-- =========================================================
         سلفه بغير سند
         ========================================================= -->

    <?php elseif ($isWithoutVoucher): ?>

        <?php if ($remainingForLoaded > 0): ?>

            <form method="POST"
                class="card card-body"
                style="width:95%; margin:10px auto;">

                <div class="row g-3">

                    <div class="col-md-4">

                        <label class="form-label">
                            تاريخ الاستعاضة
                        </label>

                        <input type="date"
                            name="replacement_date"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                $_POST['replacement_date']
                                ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            required>

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            مبلغ الاستعاضة
                        </label>

                        <input type="number"
                            step="0.001"
                            min="0.001"
                            max="<?= number_format(
                                $remainingForLoaded,
                                3,
                                '.',
                                ''
                            ) ?>"
                            name="replacement_amount"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                $_POST['replacement_amount']
                                ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            placeholder="0.000"
                            required>

                        <div class="form-text">

                            المتبقي:
                            <strong>
                                <?= number_format(
                                    $remainingForLoaded,
                                    3
                                ) ?>
                            </strong>

                        </div>

                    </div>

                    <div class="col-md-4 d-flex align-items-end">

                        <button
                            class="btn btn-primary w-100"
                            type="submit">

                            حفظ الاستعاضة

                        </button>

                    </div>

                </div>

            </form>

        <?php else: ?>

            <div class="alert alert-success"
                style="width:95%; margin:10px auto;">

                هذه السلفة مكتملة بالكامل.

            </div>

        <?php endif; ?>


    <?php else: ?>

        <div class="alert alert-warning"
            style="width:95%; margin:10px auto;">

            نوع المطالبة غير معروف:
            <?= htmlspecialchars(
                $claimType,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>


    <!-- =========================================================
         JavaScript
         إظهار السندات فقط عند اختيار "سند"
         ========================================================= -->

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const methodSelect =
                document.getElementById('replacement_method');

            const voucherSection =
                document.getElementById('voucherSection');

            if (!methodSelect || !voucherSection) {
                return;
            }

            function toggleVoucherSection() {

                if (methodSelect.value === 'سند') {

                    voucherSection.style.display = 'block';

                } else {

                    voucherSection.style.display = 'none';

                    // إلغاء اختيار أي سند عند اختيار الإيداع
                    const radios =
                        voucherSection.querySelectorAll(
                            'input[name="expense_id"]'
                        );

                    radios.forEach(function (radio) {
                        radio.checked = false;
                    });
                }
            }

            methodSelect.addEventListener(
                'change',
                toggleVoucherSection
            );

            // تشغيله عند تحميل الصفحة
            toggleVoucherSection();

        });

    </script>

    <?php
}


require_once "./includes/footer.php";
?>
<script>
    document.getElementById('exportCsvBtn').addEventListener('click', function () {
        const table = document.getElementById('loans');
        const rows = Array.from(table.querySelectorAll('tr'));

        let csvContent = '';

        rows.forEach((row) => {
            const cols = Array.from(row.querySelectorAll('th, td'));
            const rowData = cols.map(col => {
                let text = col.innerText.trim();
                text = text.replace(/\n/g, ' ');

                if (text.includes(',') || text.includes('"')) {
                    text = '"' + text.replace(/"/g, '""') + '"';
                }
                return text;
            });

            csvContent += rowData.join(',') + '\n';
        });

        // ---- إضافة BOM لدعم العربية في Excel ----
        const bom = "\uFEFF";

        const blob = new Blob([bom + csvContent], {
            type: 'text/csv;charset=utf-8;'
        });
        const url = URL.createObjectURL(blob);

        const a = document.createElement('a');
        a.href = url;
        a.download = 'loans_export.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    });
</script>