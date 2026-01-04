<?php

include "./includes/dbconnect.php";

// Handle total calculations request
if (isset($_POST['action']) && $_POST['action'] == 'get_totals' && isset($_POST['fyear'])) {
    $fyear = intval($_POST['fyear']);

    // Get total loans count
    $stmt = $pdo->prepare("SELECT COUNT(*) as c FROM loans WHERE fyear = :fyear");
    $stmt->bindParam(':fyear', $fyear, PDO::PARAM_INT);
    $stmt->execute();
    $totalLoans = $stmt->fetch()['c'];

    // Get total support (الدعم)
    $stmt = $pdo->prepare("SELECT SUM(money_lent) AS sum FROM loans WHERE fyear = :fyear AND claim_type = 'دعم'");
    $stmt->bindParam(':fyear', $fyear, PDO::PARAM_INT);
    $stmt->execute();
    $totalSupport = $stmt->fetch()['sum'] ?? 0;

    // Get expenditure vouchers count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM loans WHERE flag = 'لم تستلم' AND date_taken <= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND fyear = :fyear");
    $stmt->bindParam(':fyear', $fyear, PDO::PARAM_INT);
    $stmt->execute();
    $vouchersCount = $stmt->fetch()['count'];

    echo json_encode([
        'totalLoans' => $totalLoans,
        'totalSupport' => $totalSupport,
        'vouchersCount' => $vouchersCount
    ]);
    exit;
}

// Check if fyear is set (required)
if (isset($_POST['fyear'])) {

    $fyear = isset($_POST['fyear']) && !empty($_POST['fyear']) ? intval($_POST['fyear']) : "";
    $month = isset($_POST['month']) && !empty($_POST['month']) ? intval($_POST['month']) : "";
    $money = isset($_POST['money']) && !empty($_POST['money']) ? $_POST['money'] : "";
    $reason = isset($_POST['reason']) && !empty($_POST['reason']) ? $_POST['reason'] : "";
    $applicant_name = isset($_POST['applicant_name']) && !empty($_POST['applicant_name']) ? $_POST['applicant_name'] : "";
    $flag = isset($_POST['flag']) && !empty($_POST['flag']) ? $_POST['flag'] : "";

    // Build your SQL query based on the provided parameters
    $sql = " SELECT 
    loans.*,
    applicant_types.applicant_name as applicant_type,
    applicants.applicant_name as applicant_name
    FROM loans 
    LEFT JOIN applicant_types ON applicant_types.id = loans.applicant_type_id
    LEFT JOIN applicants ON applicants.id = loans.applicant_id
    WHERE loans.fyear = :fyear";

    if (!empty($month)) {
        $sql .= " AND MONTH(loans.date_taken) = :month";
    }

    if (!empty($money)) {
        $sql .= " AND loans.money_lent = :money_lent";
    }

    if (!empty($reason)) {
        $sql .= " AND loans.reason LIKE :reason";
    }

    if (!empty($applicant_name)) {
        $sql .= " AND applicants.applicant_name LIKE :applicant_name";
    }

    if ($flag == '0') {
        $sql .= " AND loans.flag = 'لم تستلم'";
    }

    $sql .= " ORDER BY loans.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':fyear', $fyear, PDO::PARAM_INT);

    if (!empty($month)) {
        $stmt->bindParam(':month', $month, PDO::PARAM_INT);
    }

    if (!empty($money)) {
        $stmt->bindParam(':money_lent', $money);
    }

    if (!empty($reason)) {
        $stmt->bindParam(':reason', "%$reason%");
    }

    if (!empty($applicant_name)) {
        $stmt->bindParam(':applicant_name', "%$applicant_name%");
    }

    $stmt->execute();
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get replacements for each loan
    $replacements_by_loan = [];
    if (!empty($loans)) {
        $loanIds = array_map(function ($l) {
            return $l['id'];
        }, $loans);
        $placeholders = implode(',', array_fill(0, count($loanIds), '?'));

        $replacementQuery = "SELECT * FROM replacements WHERE loan_id IN ($placeholders) ORDER BY loan_id, replacement_date";
        $stmt = $pdo->prepare($replacementQuery);
        $stmt->execute($loanIds);
        $replacements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($replacements as $r) {
            $key = $r['loan_id'] . '_' . $r['fyear'];
            if (!isset($replacements_by_loan[$key])) {
                $replacements_by_loan[$key] = [];
            }
            $replacements_by_loan[$key][] = $r;
        }
    }

    if (!empty($loans)) {
        echo json_encode(['data' => $loans, 'replacements' => $replacements_by_loan]);
    } else {
        echo json_encode(['error' => 'لا توجد نتائج تطابق بحثك']);
    }
    exit;
}

echo json_encode(['error' => 'السنة المالية مطلوبة']);
