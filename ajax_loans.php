
<?php
// ajax_loans.php
// تأكد من بدء الجلسة والاتصال بقاعدة البيانات
session_start();
include "./includes/dbconnect.php";
include './includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

// قراءة الفلاتر
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 100;
$offset = ($page - 1) * $perPage;

$filter_money = isset($_GET['money']) ? trim($_GET['money']) : '';
$filter_fyear = isset($_GET['fyear']) ? trim($_GET['fyear']) : date("Y");
$filter_month = isset($_GET['month']) ? trim($_GET['month']) : '';
$filter_reason = isset($_GET['reason']) ? trim($_GET['reason']) : '';
$filter_applicant_name = isset($_GET['applicant_name']) ? trim($_GET['applicant_name']) : '';
$filter_received = isset($_GET['flag']) ? trim($_GET['flag']) : ''; // لو = '0' نقيّد بـ لم تستلم

// تطبيع الأرقام العربية
if (function_exists('normalizeDigits')) {
    $filter_money = normalizeDigits($filter_money);
    $filter_fyear = normalizeDigits($filter_fyear);
    $filter_month = normalizeDigits($filter_month);
}

// بناء where
$where = [];
$params = [];

if ($filter_money !== '') {
    $where[] = "loans.money_lent = ?";
    $params[] = $filter_money;
}
if ($filter_fyear !== '') {
    // يُطبّق أيضًا على المجاميع (سنستعمله أدناه)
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
    // لاحظ أننا نعرض الاسم من applicants.applicant_name
    $where[] = "applicants.applicant_name LIKE ?";
    $params[] = "%$filter_applicant_name%";
}
if ($filter_received === '0') {
    $where[] = "loans.flag = 'لم تستلم'";
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// **تحديث حالة السلفة إلى مكتمل** عند تساوي مجموع الاستعاضات مع المبلغ
try {
    $upd = "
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
    $pdo->prepare($upd)->execute();
} catch (PDOException $e) {
    // تجاهل بصمت
}

// إجمالي السجلات لترقيم الصفحات
$countQuery = "
    SELECT COUNT(*)
    FROM loans
    LEFT JOIN applicant_types ON applicant_types.id = loans.applicant_type_id
    LEFT JOIN applicants ON applicants.id = loans.applicant_id
    $whereClause
";
$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$totalRecords = (int)$stmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRecords / $perPage));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }

// الاستعلام الرئيسي
$query = "
    SELECT loans.*, applicant_types.applicant_name as applicant_type, applicants.applicant_name as applicant_name
    FROM loans
    LEFT JOIN applicant_types ON applicant_types.id = loans.applicant_type_id
    LEFT JOIN applicants ON applicants.id = loans.applicant_id
    $whereClause
    ORDER BY loans.id DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
$count = $stmt->rowCount();

// تحميل الاستعاضات وتجميعها
$replacements_by_loan = [];
try {
    $allRepl = $pdo->query("SELECT * FROM replacements ORDER BY loan_id DESC, fyear DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allRepl as $r) {
        $k = $r['loan_id'] . '_' . $r['fyear'];
        if (!isset($replacements_by_loan[$k])) $replacements_by_loan[$k] = [];
        $replacements_by_loan[$k][] = $r;
    }
} catch (Exception $e) {
    $replacements_by_loan = [];
}

// بناء صفوف الجدول HTML كما في صفحتك الأصلية
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$rows_html = '';
$i = ($page - 1) * $perPage + 1;

if ($count > 0) {
    foreach ($loans as $loan) {
        $key = $loan['id'] . '_' . $loan['fyear'];
        $repls = $replacements_by_loan[$key] ?? [];

        // استنتاج شارة مؤيدات الصرف
        $flagBadge = '';
        try {
            $dateTaken = DateTime::createFromFormat('Y-m-d', $loan['date_taken']);
            $now = new DateTime();
            $interval = $dateTaken ? $dateTaken->diff($now) : null;
            if (($interval && $interval->m >= 1) || ($interval && $interval->d >= 30) || $loan['flag'] === 'أستلمت') {
                if ($loan['flag'] === 'أستلمت') {
                    $flagBadge = "<span class='badge bg-success'>أستلمت</span>";
                } else {
                    $flagBadge = "<span class='badge bg-danger'>لم تستلم</span>";
                }
            } else {
                $flagBadge = ""; // لا شيء
            }
        } catch (Exception $e) {
            $flagBadge = ""; // فشل التحليل ؟ لا شيء
        }

        // شارة حالة السلفة
        $statusBadge = '-';
        if ($loan['loan_status'] === 'مكتمل') {
            $statusBadge = "<span class='badge bg-success'>مكتمل</span>";
        } elseif (!empty($loan['loan_status'])) {
            $statusBadge = "<span class='badge bg-danger'>غير مكتمل</span>";
        }

        // شارة الإيداع
        $creditBadge = '-';
        if ($loan['claim_type'] === 'سلفه بسند') {
            if ($loan['credited'] === 'تم الإيداع') {
                $creditBadge = "<span class='badge bg-success'>تم الإيداع</span>";
            } else {
                $creditBadge = "<span class='badge bg-danger'>لم يتم الإيداع</span>";
            }
        }

        // الاستعاضات: تاريخ، مبلغ، رقم السند (expense_id)
        $repDatesHtml = '';
        $repAmountsHtml = '';
        $repExpenseHtml = '';
        if (!empty($repls)) {
            foreach ($repls as $r) {
                $repDatesHtml .= "<div>" . h($r['replacement_date']) . " <small class='text-muted'>(" . h($r['method']) . ")</small></div>";
                $repAmountsHtml .= "<div>" . h($r['replacement_amount']) . "</div>";
                if (!empty($r['expense_id'])) {
                    $repExpenseHtml .= "<div><a href=\"expenses.php?do=ViewExpense&amp;id=" . urlencode($r['expense_id']) . "&amp;fyear=" . urlencode($r['fyear']) . "\">#" . h($r['expense_id']) . "</a></div>";
                } else {
                    $repExpenseHtml .= "<div>-</div>";
                }
            }
        } else {
            $repDatesHtml = h($loan['replacement_date']);
            $repAmountsHtml = h($loan['replacement_amount']);
            $repExpenseHtml = "-";
        }

        // هل نظهر زر إجراء الاستعاضة؟
        $existingTotalForAction = 0.0;
        if (!empty($repls)) {
            foreach ($repls as $rr) {
                $existingTotalForAction += floatval($rr['replacement_amount'] ?? 0);
            }
        }
        $loanAmountForAction = isset($loan['money_lent']) ? floatval($loan['money_lent']) : 0.0;
        $replacementBtnHtml = '';
        if ($existingTotalForAction < $loanAmountForAction) {
            $replacementBtnHtml = '<a href="replacement.php?id=' . $loan['id'] . '&amp;fyear=' . $loan['fyear'] . '" class="btn btn-outline-warning btn-sm" title="إجراء الإستعاضة"><i class="fa-solid fa-exchange-alt me-1"></i></a>';
        }

        // صف الجدول
        $rows_html .= '<tr ' . ($loan['loan_status'] === 'مكتمل' ? 'class="completed-row"' : '') . '>';
        $rows_html .= '<td>' . $i . '</td>';
        $rows_html .= '<td>' . h($loan['ref_no']) . '</td>';
        $rows_html .= '<td>' . h($loan['id']) . '/' . h($loan['fyear']) . '</td>';
        $rows_html .= '<td>' . (function_exists('orderDate') ? orderDate(h($loan['date_taken'])) : h($loan['date_taken'])) . '</td>';
        $rows_html .= '<td>' . h($loan['reason']) . '</td>';
        $rows_html .= '<td>' . h($loan['money_lent']) . '</td>';
        $rows_html .= '<td>' . h($loan['receiver_name']) . '</td>';
        $rows_html .= '<td>' . h($loan['phone']) . '</td>';
        $rows_html .= '<td>' . h($loan['applicant_name']) . '</td>';
        $rows_html .= '<td>' . h($loan['claim_type']) . '</td>';
        $rows_html .= '<td>' . $repDatesHtml . '</td>';
        $rows_html .= '<td>' . $repAmountsHtml . '</td>';
        $rows_html .= '<td>' . $repExpenseHtml . '</td>';
        $rows_html .= '<td>' . $flagBadge . '</td>';
        $rows_html .= '<td>' . $statusBadge . '</td>';
        $rows_html .= '<td>' . $creditBadge . '</td>';
        $rows_html .= '<td>'
                    . '<a href="loans.php?do=Edit&amp;id=' . $loan['id'] . '" class="btn btn-outline-primary btn-sm" title="تعديل"><i class="fa-solid fa-pen me-1"></i></a> '
                    . '<a href="loans.php?do=Delete&amp;id=' . $loan['id'] . '&amp;fyear=' . $loan['fyear'] . '" class="btn btn-outline-danger btn-sm" title="تفريغ بيانات السلفة" onclick="return confirm(\'هل أنت متأكد من تفريغ بيانات هذه السلفة؟\')"><i class="fa-solid fa-trash me-1"></i></a> '
                    . '<a href="generate_receipt.php?id=' . $loan['id'] . '&amp;fyear=' . $loan['fyear'] . '" class="btn btn-outline-success btn-sm" title="طباعة الإيصال"><i class="fa-solid fa-print me-1"></i></a> '
                    . $replacementBtnHtml . ' '
                    . '<a href="loans.php?do=ShowLoan&amp;id=' . $loan['id'] . '&amp;fyear=' . $loan['fyear'] . '" class="btn btn-outline-info btn-sm" title="عرض التفاصيل"><i class="fa-solid fa-eye me-1"></i></a>'
                    . '</td>';
        $rows_html .= '</tr>';

        $i++;
    }
}

// بناء ترقيم الصفحات HTML (نفس أسلوبك)
$pagination_html = '';
if ($totalPages > 1) {
    $prevPage = max(1, $page - 1);
    $nextPage = min($totalPages, $page + 1);

    // نبني رابط التصفّح مع الفلاتر، كما في صفحتك
    // نعيد استعمال القيم الواردة لبناء روابط صحيحة
    $baseLink = 'loans.php?do=Manage';
    $qsBase = [];
    if ($filter_fyear !== '') $qsBase[] = 'fyear=' . urlencode($filter_fyear);
    if ($filter_reason !== '') $qsBase[] = 'reason=' . urlencode($filter_reason);
    if ($filter_applicant_name !== '') $qsBase[] = 'applicant_name=' . urlencode($filter_applicant_name);
    if ($filter_money !== '') $qsBase[] = 'money=' . urlencode($filter_money);
    if ($filter_month !== '') $qsBase[] = 'month=' . urlencode($filter_month);
    if ($filter_received !== '') $qsBase[] = 'flag=' . urlencode($filter_received);

    $qsStr = implode('&amp;', $qsBase);
    $prevLink = $baseLink . '&amp;page=' . $prevPage . (!empty($qsStr) ? '&amp;' . $qsStr : '');
    $nextLink = $baseLink . '&amp;page=' . $nextPage . (!empty($qsStr) ? '&amp;' . $qsStr : '');

    $prevDisabled = ($page <= 1) ? 'disabled' : '';
    $nextDisabled = ($page >= $totalPages) ? 'disabled' : '';

    $pagination_html .= '<li class="page-item ' . $prevDisabled . '"><a class="page-link" href="' . $prevLink . '"' . ($prevDisabled ? ' tabindex="-1"' : '') . '>السابق</a></li>';
    for ($iPage = 1; $iPage <= $totalPages; $iPage++) {
        $active = ($iPage == $page) ? 'active' : '';
        $link = $baseLink . '&amp;page=' . $iPage . (!empty($qsStr) ? '&amp;' . $qsStr : '');
        $pagination_html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $link . '">' . $iPage . '</a></li>';
    }
    $pagination_html .= '<li class="page-item ' . $nextDisabled . '"><a class="page-link" href="' . $nextLink . '"' . ($nextDisabled ? ' tabindex="-1"' : '') . '>التالي</a></li>';
}

// *** المجاميع حسب السنة المالية المحددة ***
$totals = [
    'total_loans' => 0,
    'total_support' => 0,
    'pending_receipts' => 0
];
try {
    // إجمالي السلف: COUNT(*) في السنة المحددة
    $q1 = "SELECT COUNT(*) AS c FROM loans WHERE YEAR(date_taken) = ?";
    $s1 = $pdo->prepare($q1);
    $s1->execute([$filter_fyear ?: date("Y")]);
    $totals['total_loans'] = (int)$s1->fetchColumn();

    // إجمالي الدعم: SUM(money_lent) في السنة المحددة و claim_type = 'دعم'
    $q2 = "SELECT SUM(money_lent) AS sum FROM loans WHERE YEAR(date_taken) = ? AND claim_type = 'دعم'";
    $s2 = $pdo->prepare($q2);
    $s2->execute([$filter_fyear ?: date("Y")]);
    $sumSupport = $s2->fetch(PDO::FETCH_ASSOC)['sum'] ?? 0;
    $totals['total_support'] = $sumSupport ?: '0';

    // مؤيدات الصرف: flag = 'لم تستلم' و أقدم من 30 يوم **في نفس السنة المحددة**
    $q3 = "SELECT COUNT(*) AS c FROM loans WHERE YEAR(date_taken) = ? AND flag = 'لم تستلم' AND date_taken <= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $s3 = $pdo->prepare($q3);
    $s3->execute([$filter_fyear ?: date("Y")]);
    $totals['pending_receipts'] = (int)$s3->fetchColumn();
} catch (PDOException $e) {
    // إذا حصل خطأ، نُبقي القيم الافتراضية 0
}

echo json_encode([
    'count' => $count,
    'page' => $page,
    'total_pages' => $totalPages,
    'rows_html' => $rows_html,
    'pagination_html' => $pagination_html,
    'totals' => $totals
], JSON_UNESCAPED_UNICODE);
