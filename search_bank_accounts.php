<?php
require_once 'includes/dbconnect.php';

$filter_school_arabic  = $_POST['school_name_arabic'] ?? '';
$filter_school_english = $_POST['school_name_english'] ?? '';
$filter_account        = $_POST['account'] ?? '';
$filter_swift          = $_POST['swift_code'] ?? '';
$filter_bank           = $_POST['bank_id'] ?? '';

$where  = [];
$params = [];

// الترتيب الافتراضي (عند عدم البحث)
$orderBy = "ORDER BY a.applicant_name ASC";

// -----------------------------
// البحث باسم المدرسة العربية
// -----------------------------
if (!empty($filter_school_arabic)) {

    $rawNames = preg_split('/-+/', trim($filter_school_arabic));
    $names = array_values(array_filter(array_map('trim', $rawNames)));

    if (!empty($names)) {

        $subConditions = [];
        $orderCases = [];
        $priority = 1;

        foreach ($names as $name) {

            // WHERE باستخدام LIKE
            $subConditions[] = "a.applicant_name LIKE ?";
            $params[] = "%$name%";

            // ORDER BY بدون placeholders (مهم جدًا)
            $safeName = $pdo->quote("%$name%");
            $orderCases[] = "WHEN a.applicant_name LIKE $safeName THEN $priority";

            $priority++;
        }

        $where[] = '(' . implode(' OR ', $subConditions) . ')';

        // الترتيب حسب تسلسل البحث فقط
        $orderBy = "ORDER BY CASE "
                 . implode(' ', $orderCases)
                 . " ELSE 999 END";
    }
}


// -----------------------------
// البحث باسم المدرسة الإنجليزية
// -----------------------------
if (!empty($filter_school_english)) {

    $rawNamesEng = preg_split('/-+/', trim($filter_school_english));
    $namesEng = array_filter(array_map('trim', $rawNamesEng), fn($v) => $v !== '');

    if (!empty($namesEng)) {
        $subConditionsEng = [];
        foreach ($namesEng as $name) {
            $subConditionsEng[] = "ba.school_name LIKE ?";
            $params[] = "$name%";
        }
        $where[] = '(' . implode(' OR ', $subConditionsEng) . ')';
    }
}

// -----------------------------
// البحث برقم الحساب
// -----------------------------
if (!empty($filter_account)) {
    $where[] = "ba.account LIKE ?";
    $params[] = "%$filter_account%";
}

// -----------------------------
// البحث برمز السويفت
// -----------------------------
if (!empty($filter_swift)) {
    $where[] = "ba.swift_code LIKE ?";
    $params[] = "%$filter_swift%";
}

// -----------------------------
// البحث بالبنك
// -----------------------------
if (!empty($filter_bank)) {
    $where[] = "b.id = ?";
    $params[] = $filter_bank;
}

// -----------------------------
// بناء WHERE
// -----------------------------
$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// -----------------------------
// الاستعلام النهائي
// -----------------------------
$query = "
    SELECT
        ba.id,
        ba.account,
        ba.swift_code,
        ba.school_name,
        b.bank_name,
        a.applicant_name
    FROM bank_accounts ba
    LEFT JOIN banks b ON ba.bank_id = b.id
    LEFT JOIN applicants a ON ba.applicant_id = a.id
    $whereClause
    $orderBy
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$accounts = $stmt->fetchAll();

// -----------------------------
// عرض النتائج
// -----------------------------
if (empty($accounts)) {
    echo "<tr><td colspan='7' class='text-center text-danger'>لا توجد نتائج مطابقة</td></tr>";
} else {
    foreach ($accounts as $i => $acc) {
        echo "<tr class='text-center'>
                <td>".($i+1)."</td>
                <td>".htmlspecialchars($acc['applicant_name'])."</td>
                <td>".htmlspecialchars($acc['bank_name'])."</td>
                <td>".htmlspecialchars($acc['school_name'])."</td>
                <td>".htmlspecialchars($acc['swift_code'])."</td>
                <td class='text-primary fw-bold'>".htmlspecialchars($acc['account'])."</td>
                <td>
                    <a href='bankaccounts.php?do=Edit&id={$acc['id']}' class='btn btn-sm btn-primary'>
                        <i class='fas fa-edit'></i>
                    </a>
                </td>
              </tr>";
    }
}
