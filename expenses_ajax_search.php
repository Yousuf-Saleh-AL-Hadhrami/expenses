<?php

include "./includes/dbconnect.php";

// Handle total calculation request
if (isset($_POST['action']) && $_POST['action'] == 'get_total' && isset($_POST['year'])) {
    $year = intval($_POST['year']);
    $stmt = $pdo->prepare("SELECT SUM(money_expensed) AS total FROM expenses WHERE fyear = :year AND created_at IS NOT NULL");
    $stmt->bindParam(':year', $year, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch();
    echo json_encode(['total' => $result['total'] ?? 0]);
    exit;
}

// Check if year is set (required)
if (isset($_POST['year'])) {

    $year =       isset($_POST['year'])     && !empty($_POST['year'])  ? $_POST['year']  : "";
    $month =      isset($_POST['month'])    && !empty($_POST['month']) ? $_POST['month'] : "";
    $etype =      isset($_POST['etype'])    && !empty($_POST['etype']) ? $_POST['etype'] : "";
    $computer =   isset($_POST['computer']) && !empty($_POST['computer']) ? $_POST['computer'] : "";
    $bond =       isset($_POST['bond'])     && !empty($_POST['bond'])  ? $_POST['bond'] : "";
    $money =      isset($_POST['money'])    && !empty($_POST['money']) ? $_POST['money'] : "";
    $fullname =   isset($_POST['fullname']) && !empty($_POST['fullname']) ? $_POST['fullname'] : "";
    $bonds =      isset($_POST['bonds'])    && !empty($_POST['bonds'])  ? $_POST['bonds'] : "";
    $reason =     isset($_POST['reason'])   && !empty($_POST['reason']) ? $_POST['reason'] : "";
    $randomBonds = isset($_POST['random_bonds']) && !empty($_POST['random_bonds']) ? $_POST['random_bonds'] : "";
    $senderId = isset($_POST['sender_id']) && !empty($_POST['sender_id']) ? $_POST['sender_id'] : "";



    // Build your SQL query based on the provided parameters
    $sql = " SELECT 
    expenses.*,
    beneficiaries.full_name,
    items.item_name,
    CONCAT(staffs.fname, ' ', staffs.tname) as staff_name
    FROM expenses 
    LEFT JOIN beneficiaries ON beneficiaries.id = expenses.beneficiary_id
    LEFT JOIN items ON items.id = expenses.itemid
    LEFT JOIN staffs ON staffs.staff_id = expenses.created_by
    WHERE expenses.created_at IS NOT NULL";

    if (!empty($_POST['year'])) {

        $sql .= " AND fyear = :fyear ";
    }

    if (!empty($_POST['month'])) {

        $sql .= " AND fmonth = :fmonth";
    }

    if (!empty($_POST['etype'])) {

        $sql .= " AND itemid = :etype";
    }


    if (!empty($_POST['computer'])) {

        $sql .= " AND (computer_id = :computer)";
    }


    if (!empty($_POST['bond'])) {

        $sql .= " AND expenses.id = :bond";
    }

    if (!empty($_POST['fullname'])) {

        $sql .= " AND beneficiaries.full_name LIKE :fullname";
    }

    if (!empty($_POST['money'])) {

        $sql .= " AND expenses.money_expensed = :money_expensed";
    }

    if (!empty($_POST['reason'])) {

        $sql .= " AND expenses.note LIKE :reason";
    }

    if (!empty($_POST['sender_id'])) {

        $sql .= " AND expenses.created_by = :created_by";
    }

    if (!empty($_POST['bonds'])) {

        $bonds = $_POST['bonds'];
        $explodedNumbers = explode("-", $bonds);

        if (count($explodedNumbers) == 1) {
            $sql .= " AND expenses.id = :num1";
        } else {
            $placeholders = [];
            for ($i = 0; $i < count($explodedNumbers); $i++) {
                $placeholders[] = ":num" . ($i + 1);
            }
            $sql .= " AND expenses.id BETWEEN " . implode(" AND ", $placeholders);
        }
    }

    // Filtered by random numbers entered in the same order
    if (!empty($randomBonds)) {
        $explodedNumbers = explode("-", $randomBonds);
        if (count($explodedNumbers) == 1) {
            $sql .= " AND expenses.id = :random_bond";
        } else {
            $placeholders = [];
            for ($i = 0; $i < count($explodedNumbers); $i++) {
                $placeholders[] = ":random_bond" . ($i + 1);
            }
            $sql .= " AND expenses.id IN (" . implode(", ", $placeholders) . ") 
                     ORDER BY FIELD(expenses.id, " . implode(", ", $placeholders) . ")";
        }
    }




    // Prepare and execute the SQL query
    $stmt = $pdo->prepare($sql);

    if (!empty($_POST['year'])) {

        $stmt->bindParam(":fyear", $year);
    }

    if (!empty($_POST['month'])) {
        $stmt->bindParam(":fmonth", $month);
    }

    if (!empty($_POST['etype'])) {
        $stmt->bindParam(":etype", $etype);
    }


    // Bind the search term for full_name with wildcards
    if (!empty($_POST['computer'])) {

        $stmt->bindParam(":computer", $computer, PDO::PARAM_INT);
    }

    if (!empty($_POST['bond'])) {
        $stmt->bindParam(":bond", $bond, PDO::PARAM_INT);
    }

    if (!empty($_POST['money'])) {
        $stmt->bindParam(":money_expensed", $money);
    }

    if (!empty($_POST['fullname'])) {

        $fullname = '%' . $_POST['fullname'] . '%';

        $stmt->bindParam(":fullname", $fullname, PDO::PARAM_STR);
    }

    if (!empty($_POST['sender_id'])) {
        $stmt->bindParam(":created_by", $senderId);
    }


    if (!empty($_POST['bonds'])) {
        $bonds = $_POST['bonds'];
        $explodedNumbers = explode("-", $bonds);

        if (count($explodedNumbers) == 1) {
            $stmt->bindParam(":num1", $explodedNumbers[0]);
        } else {
            $placeholders = [];
            for ($i = 0; $i < count($explodedNumbers); $i++) {
                $placeholders[] = ":num" . ($i + 1);
            }

            for ($i = 0; $i < count($explodedNumbers); $i++) {
                $stmt->bindParam($placeholders[$i], $explodedNumbers[$i]);
            }
        }
    }


    if (!empty($_POST['reason'])) {

        $note = '%' . $_POST['reason'] . '%';

        $stmt->bindParam(":reason", $note);
    }
    if (!empty($randomBonds)) {
        $explodedNumbers = explode("-", $randomBonds);
        foreach ($explodedNumbers as $index => $num) {
            $stmt->bindParam(":random_bond" . ($index + 1), $explodedNumbers[$index], PDO::PARAM_INT);
        }
    }




    $stmt->execute();
    $count = $stmt->rowCount();

    if ($count == 0) {
        echo json_encode(['error' => 'لا توجد نتائج تطابق بحثك']);
    } else {

        $results =  $stmt->fetchAll();

        echo json_encode(['data' => $results]);
    }
}

// ... Rest of your code ...




// ... Your existing code ...

/**************************************************************/
// Fetch created_by and updated_by in Ajax

if (isset($_POST['staffId'])) {
    $stmt = $pdo->prepare("SELECT fname, tname FROM staffs WHERE staff_id = ?");
    $stmt->bindParam(1, $_POST['staffId']);
    $stmt->execute();
    $rows = $stmt->fetch();

    echo json_encode($rows);
}

// Include your HTML or template for displaying the results here
// You can format the $results array or error message and display it as needed
// Here's an example of how to display the results in JSON:

/*
if ($count == 0) {
    echo json_encode(['error' => 'لا توجد نتائج تطابق بحثك']);
} else {
    echo json_encode(['results' => $results]);
}
*/
