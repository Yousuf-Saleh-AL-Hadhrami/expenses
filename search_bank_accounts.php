<?php
require './includes/dbconnect.php'; // الاتصال بقاعدة البيانات

$filter_school_arabic = $_POST['school_name_arabic'] ?? '';
$filter_school_english = $_POST['school_name_english'] ?? '';
$filter_account = $_POST['account'] ?? '';
$filter_swift = $_POST['swift_code'] ?? '';
$filter_bank = $_POST['bank_id'] ?? '';

$where = [];
$params = [];

// البحث بأكثر من اسم مدرسة بالعربية (يبدأ من الحرف الأول)
if ($filter_school_arabic !== '') {
    // تقسيم على الشرطة فقط
    $names = preg_split('/-+/', trim($filter_school_arabic));
    $subConditions = [];
    foreach ($names as $name) {
        $name = trim($name);
        if ($name !== '') {
            $subConditions[] = "a.applicant_name LIKE ?";
            $params[] = "$name%"; // يبدأ من الحرف الأول
        }
    }
    if (!empty($subConditions)) {
        $where[] = '(' . implode(' OR ', $subConditions) . ')';
    }
}

// البحث بأكثر من اسم مدرسة بالإنجليزية (يبدأ من الحرف الأول)
if ($filter_school_english !== '') {
    $namesEng = preg_split('/-+/', trim($filter_school_english));
    $subConditionsEng = [];
    foreach ($namesEng as $name) {
        $name = trim($name);
        if ($name !== '') {
            $subConditionsEng[] = "ba.school_name LIKE ?";
            $params[] = "$name%";
        }
    }
    if (!empty($subConditionsEng)) {
        $where[] = '(' . implode(' OR ', $subConditionsEng) . ')';
    }
}

// البحث برقم الحساب
if ($filter_account !== '') {
    $where[] = "ba.account LIKE ?";
    $params[] = "%$filter_account%";
}

// البحث برمز السويفت
if ($filter_swift !== '') {
    $where[] = "ba.swift_code LIKE ?";
    $params[] = "%$filter_swift%";
}

// البحث بالبنك
if ($filter_bank !== '') {
    $where[] = "b.id = ?";
    $params[] = $filter_bank;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$query = "SELECT ba.id, ba.account, ba.swift_code, ba.school_name, b.bank_name, a.applicant_name
          FROM bank_accounts ba
          LEFT JOIN banks b ON ba.bank_id = b.id
          LEFT JOIN applicants a ON ba.applicant_id = a.id
          $whereClause
          ORDER BY a.applicant_name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$accounts = $stmt->fetchAll();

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
