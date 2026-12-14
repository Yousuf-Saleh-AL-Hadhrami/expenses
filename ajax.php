<?php

session_start();

require "./includes/dbconnect.php";
require "./includes/functions.php";


if (isset($_POST['itemName']) && !empty($_POST['itemName'])) {
  
  // Clean and sanitize itemName
  $itemName = "%" . htmlspecialchars($_POST['itemName'], ENT_QUOTES, 'UTF-8') . "%";
  $itemName2 = htmlspecialchars($_POST['itemName'], ENT_QUOTES, 'UTF-8');

  // Assuming you have a database connection established using PDO
  try {
    // Search by item_name or id
    $sql = "SELECT * FROM items WHERE LOWER(item_name) LIKE LOWER(:itemname) OR id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":itemname", $itemName);
    $stmt->bindParam(":id", $itemName2);

    // Execute the query
    $stmt->execute();
    $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC); // Assuming an associative array

    $html = ""; // Initialize empty HTML string

    if (count($searchResults) > 0) {
      $html .= "<div class='table-responsive filtered_devices'>";
      $html .= "<table class='table-bordered table-striped text-center users-table'>";
      $html .= "<tr><th>م</th><th>رقم البند</th><th>إسم البند</th><th>ملاحظات</th><th>العمليات</th></tr>";

      $x = 1;
      foreach ($searchResults as $item) {
        $html .= "<tr>";
        $html .= "<td>$x</td>";
        $html .= "<td>" . $item['id'] . "</td>";
        $html .= "<td>" . $item['item_name'] . "</td>";
        $html .= "<td>" . $item['note'] . "</td>";
        $html .= "<td>";
        $html .= "<a class='btn btn-primary btn-sm' href='items.php?do=EditItem&id=" . $item['id'] . "' title='تعديل'><i class='fa fa-edit ms-2'> &nbsp;</i></a>";
        $html .= "<a class='btn btn-danger btn-sm confirm' href='items.php?do=DeleteItem&id=" . $item['id'] . "' title='حذف'><i class='fa fa-trash ms-2'>&nbsp;</i></a>";
        $html .= "</td>";
        $html .= "</tr>";
        $x++;
      }

      $html .= "</table>";
      $html .= "</div>";
    } else {
      $html .= '<div class="container mt-3">';
      $html .= '<div class="alert alert-danger mt-2">لا توجد بنود صرف</div>';
      $html .= '</div>';
    }

    echo $html; // Echo the generated HTML

  } catch(PDOException $e) {
    echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
  }
}



// Beneficiaries Page Search for beneficiary with Name OR NUMBER or phone

if(isset($_POST['bdetails']) && ! empty($_POST['bdetails'])){

   $bnumber = $_POST['bdetails'];
   $bname =   $_POST['bdetails']."%";
   $phone =   $_POST['bdetails'];

    $sql = " SELECT * FROM beneficiaries WHERE beneficiary_number = :bnumber OR full_name LIKE :fullname OR phone = :phone";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":bnumber", $bnumber);
    $stmt->bindParam(":fullname", $bname);
    $stmt->bindParam(":phone", $phone);
    $stmt->execute();

if($stmt->rowCount() > 0){

     $res = $stmt->fetchAll(); ?>

<?php

if (!empty($res)) {
?>
<div class="card shadow-sm">
  <div class="card-header bg-primary text-white fw-bold">
    <i class="fa-solid fa-table me-2"></i>
    <?php echo isset($_POST['bdetails']) ? "نتائج البحث" : "قائمة المستفيدين"; ?>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-bordered table-hover text-center align-middle">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>رقم المستفيد</th>
            <th>إسم المستفيد</th>
            <th>رقم السجل التجاري</th>
            <th>الهاتف</th>
            <th>الملاحظات</th>
            <th>تاريخ آخر تعديل</th>
            <th>قام بالتعديل</th>
            <th>العمليات</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $x = 1;
          foreach ($res as $arr) {
            echo "<tr>";
            echo "<td>{$x}</td>";
            echo "<td><span class='badge bg-secondary'>{$arr['beneficiary_number']}</span></td>";
            echo "<td>{$arr['full_name']}</td>";
            echo "<td>" . ($arr['rnumber'] ?: '-') . "</td>";
            echo "<td>" . ($arr['phone'] ?: '-') . "</td>";
            echo "<td class='message-cell' title='{$arr['note']}'>" . ($arr['note'] ?: '-') . "</td>";
            echo "<td>";
            echo $arr['updated_at'] ? "<span class='text-primary'>" . print_my_date($arr['updated_at']) . "</span>" : "<span class='text-muted'>لا يوجد</span>";
            echo "</td>";
            echo "<td>";
            echo $arr['updated_by'] ? "<span class='text-secondary'>" . staff_name($pdo, $arr['updated_by']) . "</span>" : "<span class='text-muted'>لا يوجد</span>";
            echo "</td>";
            echo "<td>";
            echo "<div class='btn-group btn-group-sm'>";
            echo "<a class='btn btn-outline-success' href='beneficiaries.php?do=ViewBeneficiary&id={$arr['id']}' title='عرض تفاصيل المستفيد'><i class='fa fa-eye'></i></a>";
            echo "<a class='btn btn-outline-info' href='beneficiaries.php?do=AddItems&id={$arr['id']}' title='تخصيص بنود'><i class='fa fa-plus'></i></a>";
            echo "<a class='btn btn-outline-primary' href='beneficiaries.php?do=EditBeneficiary&id={$arr['id']}' title='تعديل'><i class='fa fa-edit'></i></a>";
            if ($_SESSION['role'] == 1) {
              echo "<a class='btn btn-outline-danger confirm' href='beneficiaries.php?do=DeleteBeneficiary&id={$arr['id']}' title='حذف'><i class='fa fa-trash'></i></a>";
            }
            echo "</div>";
            echo "</td>";
            echo "</tr>";
            $x++;
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
} else {
  // لا توجد نتائج
  echo '<div class="container mt-3">';
  echo '<div class="alert alert-danger mt-2">';
  echo isset($_POST['bdetails']) ? 'لا توجد نتائج تطابق بحثك' : 'لا يوجد مستفيديون';
  echo '</div></div>';
}
}

}
// Fetch Items According to the Beneficary_type


if (isset($_POST['Btype'])) {
  $output = '<option value="no"><-----------------------------------></option>';

$sql = "SELECT DISTINCT items.id, items.item_name
        FROM items
        INNER JOIN items_beneficiaries
            ON items_beneficiaries.itemid = items.id
        WHERE items_beneficiaries.btype = :id
        ORDER BY items.item_name ASC";


  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(':id', $_POST['Btype'], PDO::PARAM_INT); // Assuming :id is an integer

  if ($stmt->execute()) {
    $res = $stmt->fetchAll();

    if (count($res) > 0) {
      foreach ($res as $row) {
        // Check if the current option value matches the submitted value
        $selected = ($_POST['itemid'] == $row['id']) ? ' selected' : '';

        $output .= '<option value="' . $row['id'] . '" style="color: blue;" ' . $selected . '>' . $row['item_name'] . '</option>';
      }

      echo $output;
    } else {
      echo '<option value="no" style="color: red;">لا توجد بنود تخص نوع المستفيد الذي أخترته</option>';
    }
  } else {
    echo '<option value="no">حدث خطأأثناء جلب البيانات</option>';
  }
} else {
  // Handle the case when $_POST['Btype'] is not set
}




// Fetch Benificiaries According to The type 

// if (isset($_POST['Itemid'])) {

//   $output = '<option value="no"><-----------------------------------></option>';

//   $sql = " SELECT beneficiaries.id , beneficiaries.full_name FROM beneficiaries INNER JOIN
//   items_beneficiaries ON items_beneficiaries.beneficiary_id  = beneficiaries.id
//   WHERE items_beneficiaries.itemid = :id ORDER BY beneficiaries.full_name ASC ";

//   $stmt = $pdo->prepare($sql);

//   $stmt->bindParam(':id',   $_POST['Itemid'], PDO::PARAM_INT);


//   if ($stmt->execute()) {

//     $res = $stmt->fetchAll();

//     if (count($res) > 0) {

//       foreach ($res as $row) {

//         $output .= '<option value="' . $row['id'] . '" style="color: blue;">' . $row['full_name'] . '</option>';
//       }

//       echo $output;

//     } else {

//       echo '<option value="no" style="color: red;">لا يوجد مستفيدون يتبعون البند الذي إخترته</option>';
//     }
//   } else {

//     echo '<option value="no">حدث خطأأثناء جلب البيانات</option>';
//   }
// } else {
// }

if (isset($_POST['Itemid'])) {

    $sql = "
        SELECT beneficiaries.id, beneficiaries.full_name
        FROM beneficiaries
        INNER JOIN items_beneficiaries
            ON items_beneficiaries.beneficiary_id = beneficiaries.id
        WHERE items_beneficiaries.itemid = :id
        ORDER BY beneficiaries.full_name COLLATE utf8_general_ci ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->bindValue(':id', $_POST['Itemid'], PDO::PARAM_INT);

    if ($stmt->execute()) {

        $res = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($res) > 0) {

            $output = '<option value="">اختر المستفيد</option>';

            foreach ($res as $row) {

                $output .= '<option value="' .
                    (int)$row['id'] . '">' .
                    htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8') .
                    '</option>';
            }

            echo $output;

        } else {

            echo '<option value="">لا يوجد مستفيدون يتبعون البند الذي اخترته</option>';
        }

    } else {

        echo '<option value="">حدث خطأ أثناء جلب البيانات</option>';
    }
}
?>


