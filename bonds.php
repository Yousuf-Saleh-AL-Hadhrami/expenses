<?php


ob_start();

session_start();

if (isset($_SESSION['username']) && isset($_SESSION['expenses'])) {

  include "includes/header.php";
  include "includes/navbar.php";
  include "includes/dbconnect.php";
  include "includes/functions.php";

  check_session_timeout("logout.php");

  error_reporting(0);

  $do = isset($_GET['do']) ? $_GET['do'] : 'Manage';


  if ($do == "Bonds") {
    echo '<div class="container mt-4">';

    // Page header with user info
    echo '<div class="card shadow-sm mb-4">';
    echo '<div class="card-body">';
    echo '<div class="d-flex justify-content-between align-items-center">';
    echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
    echo '<div class="d-flex align-items-center">';
    echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
    echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';

    // Navigation menu
    echo '<div class="card shadow-sm mb-4">';
    echo '<div class="card-body">';
    include 'includes/bonds_nav.php';
    echo '</div>';
    echo '</div>';

?>

    <div class="card shadow-sm mb-4">
      <div class="card-header  bg-primary text-white fw-bold">
        <h5 class="card-title mb-0">
          <i class="fa-solid fa-search me-2"></i>بحث السندات
        </h5>
      </div>
      <div class="card-body">
        <form action="" method="POST">
          <div class="row g-3 align-items-end">
            <div class="col-md-3">
              <label for="year" class="form-label fw-bold">السنة المالية</label>
              <select name="year" class="form-select" id="year">
                <?php
                for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                  echo "<option value=$x";
                  if (isset($_POST['year']) && $x == $_POST['year'] && $_POST['year'] != " ") {
                    echo " selected";
                  }
                  echo ">$x</option>";
                }
                ?>
              </select>
              <?php error('year') ?>
            </div>
            <div class="col-md-3">
              <label for="bond" class="form-label fw-bold">رقم السند</label>
              <input type="text" name="bond" id="bond" class="form-control" autocomplete="off" value="<?= old('bond') ?>">
              <?= error('bond') ?>
            </div>
            <div class="col-md-4">
              <label for="bname" class="form-label fw-bold">المستفيد</label>
              <input type="text" name="bname" id="bname" class="form-control" autocomplete="off" value="<?= old('bname') ?>">
              <?= error('bname') ?>
            </div>
            <div class="col-md-2">
              <button type="submit" name="search" class="btn btn-primary w-100">
                <i class="fa-solid fa-search me-1"></i> بحث
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="alerts-container">
      <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
          <i class="fa-solid fa-check-circle me-2"></i>
          <?php echo $_SESSION['success']; ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
      <?php endif; ?>

      <?php if (isset($_SESSION['warning'])): ?>
        <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
          <i class="fa-solid fa-exclamation-triangle me-2"></i>
          <?php echo $_SESSION['warning']; ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['warning']); ?>
      <?php endif; ?>
    </div>

    <?php

    if (!isset($_POST['search'])) {

      echo '<div class="container">'; // Add container wrapper

      $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL");
      $stmt->execute();
      $count = $stmt->rowCount();

      if ($count > 0) {

        // define how many results you want per page
        $results_per_page = 300;

        // get number of rows 
        $number_of_results = $count;

        // determine number of total pages available
        $number_of_pages = ceil($number_of_results / $results_per_page);

        // determine which page number visitor is currently on
        if (!isset($_GET['pid'])) {
          $page = 1;
        } else {
          $page = $_GET['pid'];
        }

        // determine the sql LIMIT starting number for the results on the displaying page
        $this_page_first_result = ($page - 1) * $results_per_page;

        $sql = " SELECT * FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL LIMIT " . $this_page_first_result . ',' . $results_per_page . "  ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $count = $stmt->rowCount();

    ?>
        <div class="container">

          <?php

          if ($count > 0) {

            // Pagination
            echo '<div class="card-footer bg-light">';
            echo '<nav aria-label="Page navigation">';
            echo '<ul class="pagination pagination-sm justify-content-center mb-0">';

            // Previous button
            $prevPage = max(1, $page - 1);
            echo '<li class="page-item ' . ($page == 1 ? 'disabled' : '') . '">';
            echo '<a class="page-link" href="bonds.php?do=Bonds&pid=' . $prevPage . '" aria-label="Previous">';
            echo '<i class="fa-solid fa-chevron-right me-1"></i> السابق</a></li>';

            // Page numbers with ellipsis for large numbers
            $start = max(1, $page - 2);
            $end = min($number_of_pages, $page + 2);

            if ($start > 1) {
              echo '<li class="page-item"><a class="page-link" href="bonds.php?do=Bonds&pid=1">1</a></li>';
              if ($start > 2) {
                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
              }
            }

            for ($i = $start; $i <= $end; $i++) {
              $isActive = ($page == $i) ? 'active' : '';
              echo '<li class="page-item ' . $isActive . '">';
              echo '<a class="page-link" href="bonds.php?do=Bonds&pid=' . $i . '">' . $i . '</a>';
              echo '</li>';
            }

            if ($end < $number_of_pages) {
              if ($end < $number_of_pages - 1) {
                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
              }
              echo '<li class="page-item"><a class="page-link" href="bonds.php?do=Bonds&pid=' . $number_of_pages . '">' . $number_of_pages . '</a></li>';
            }

            // Next button
            $nextPage = min($number_of_pages, $page + 1);
            echo '<li class="page-item ' . ($page == $number_of_pages ? 'disabled' : '') . '">';
            echo '<a class="page-link" href="bonds.php?do=Bonds&pid=' . $nextPage . '" aria-label="Next">';
            echo 'التالي <i class="fa-solid fa-chevron-left ms-1"></i></a></li>';

            echo '</ul>';
            echo '</nav>';
            echo '</div>';
            echo '</div></div>';
          }

          ?>


          <div class="card shadow-sm mb-4">
            <div class="card-header b bg-success text-white fw-bold">
              <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                  <i class="fa-solid fa-table me-2"></i>السندات المصروفة للسنة المالية
                  <span class="badge bg-light text-dark ms-2"><?= $stmt->fetch()['fyear'] ?></span>
                </h5>
                <button class="btn btn-light btn-sm" onclick="window.print()">
                  <i class="fa-solid fa-print me-1"></i> طباعة
                </button>
              </div>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 text-center align-middle">
                  <thead class="bg-light">
                    <tr>
                      <th class="py-3">م</th>
                      <th class="py-3">رقم السند</th>
                      <th class="py-3">تاريخ الإعداد</th>
                      <th class="py-3">المستفيد</th>
                      <th class="py-3">البند</th>
                      <th class="py-3">المبلغ</th>
                      <th class="py-3">بيان السند</th>
                      <th class="py-3">قام بالإعتماد</th>
                      <th class="py-3">العملية</th>
                    </tr>
                  </thead>
                  <tbody>

                    <?php
                    $i = 1;
                    while ($arr = $stmt->fetch()) {

                      echo "<tr>";
                      echo "<td>$i</td>";
                      echo "<td>$arr[id]</td>";
                      echo "<td>" . printGoodDate($arr['created_at']) . "</td>";
                      echo "<td>" . getBenificiary($pdo, $arr['beneficiary_id']) . "</td>";
                      echo "<td>$arr[reason]</td>";
                      echo "<td>$arr[money_expensed]</td>";
                      echo "<td>$arr[note]</td>";
                      echo "<td>" . staff_name($pdo, $arr['created_by'], "created") . "</td>";
                      echo "<td class='text-nowrap'>";

                      // View button
                      echo "<div class='btn-group btn-group-sm'>";
                      echo "<a href='expenses.php?do=ViewExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' 
                          class='btn btn-info' title='عرض'>
                          <i class='fa fa-eye'></i>
                        </a>";

                      // Add expense button (if booked by current user and not created)
                      if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {
                        echo "<a href='expenses.php?do=Expense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' 
                            class='btn btn-primary' title='صرف'>
                            <i class='fa fa-plus'></i>
                          </a>";
                      }

                      // Edit button (if created)
                      if ($arr['created_at'] !== NULL) {
                        echo "<a href='expenses.php?do=EditRealExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' 
                            class='btn btn-success' title='تعديل'>
                            <i class='fa fa-edit'></i>
                          </a>";
                      }

                      // Delete button (if created by current user)
                      if ($arr['created_by'] == $_SESSION['username']) {
                        echo "<a href='expenses.php?do=EmptyExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' 
                            class='btn btn-danger confirm' title='تفريغ السند من البيانات'>
                            <i class='fa fa-trash'></i>
                          </a>";
                      }
                      echo "</div>";

                      echo "</td>";
                      echo "</tr>";

                      $i++;
                    }

                    echo "</table>";
                    echo "</div>"; // Close table-responsive
                    echo "</div>"; // Close card-body
                    echo "</div>"; // Close card
                    echo "</div>"; // Close container

                    // The bottom Pagination                     $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL");
                    $stmt->execute();
                    $count = $stmt->rowCount();

                    if ($count > 0) {

                      // define how many results you want per page
                      $results_per_page = 300;

                      // get number of rows 
                      $number_of_results = $count;

                      // determine number of total pages available
                      $number_of_pages = ceil($number_of_results / $results_per_page);

                      // determine which page number visitor is currently on
                      if (!isset($_GET['pid'])) {
                        $page = 1;
                      } else {
                        $page = $_GET['pid'];
                      }

                      // determine the sql LIMIT starting number for the results on the displaying page
                      $this_page_first_result = ($page - 1) * $results_per_page;

                      $sql = " SELECT * FROM expenses  WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL LIMIT " . $this_page_first_result . ',' . $results_per_page . "  ";
                      $stmt = $pdo->prepare($sql);
                      $stmt->execute();
                      $count = $stmt->rowCount();

                    ?>
                      <div class="container mt-3">

                      <?php

                      if ($count > 0) {

                        //display the links to the pages
                        echo "<ul class='pagination justify-content-center mb-3'>";

                        echo "<li class='page-item'><a href='bonds.php?do=Bonds&pid=1' class='page-link'>السابق</a></li>";

                        for ($i = 1; $i <= $number_of_pages; $i++) {

                          if (isset($_GET['pid']) && $_GET['pid'] == $i) {

                            $c = 'active';
                          } else {

                            $c = "";
                          }

                          echo "<li class='page-item $c'><a  class='page-link' href='bonds.php?do=Bonds&pid=" . $i . "'>" . $i . "</a></li>";
                        }
                        echo "<li  class='page-item' ><a href='bonds.php?do=Bonds&pid=" . ($i - 1) . "' class='page-link'>التالي</a></li>";


                        echo "</ul>";
                        echo "</div>";
                      }
                    }
                  } else {

                    echo "<div class='alert alert-danger'>لا توجد سندات مصروفة </div>";

                    echo "<a href='Bonds.php?do=AddBonds' class='btn btn-primary btn-sm mb-1'><i class='fa-solid fa-plus me-1'></i>إضافة سندات</a>";
                  }
                } else {

                  $bond = clearInput($_POST['bond']);
                  $bname = clearInput($_POST['bname']);
                  $year = clearInput($_POST['year']);

                  $sql = "  SELECT expenses.id , expenses.created_at , beneficiaries.full_name ,
             expenses.reason , expenses.money_expensed , expenses.note , expenses.beneficiary_id,
             expenses.beneficiary_type , expenses.fyear , expenses.booked_by , expenses.created_at,  
             expenses.created_by , expenses.is_completed FROM expenses
             INNER JOIN
             beneficiaries ON beneficiaries.id = expenses.beneficiary_id
             WHERE 1 AND expenses.created_at IS NOT NULL ";



                  if (!empty($_POST['year'])) {

                    $sql .= " AND expenses.fyear = :fyear ";
                  }

                  if (!empty($_POST['bond'])) {

                    $sql .= " AND expenses.id = :id ";
                  }

                  if (!empty($_POST['bname'])) {

                    $sql .= " AND beneficiaries.full_name LIKE :bname ";
                  }

                  $sql .= " ORDER BY expenses.id ASC";

                  $stmt = $pdo->prepare($sql);


                  if (!empty($_POST['year'])) {

                    $stmt->bindParam(":fyear", $year);
                  }

                  if (!empty($_POST['bond'])) {

                    $stmt->bindParam(":id", $bond);
                  }

                  if (!empty($_POST['bname'])) {

                    $bnamex = "%" . $bname . "%";

                    $stmt->bindParam(":bname", $bnamex);
                  }


                  $stmt->execute();
                  $count = $stmt->rowCount();

                  if ($count > 0) { ?>


                      <div class="card shadow-sm mb-5">
                        <div class="card-header bg-success text-white fw-bold">
                          <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                              <i class="fa-solid fa-table me-2"></i>السندات المصروفة للسنة المالية
                              <span class="badge bg-light text-dark ms-2"><?= $_POST['year'] ?></span>
                            </h5>
                            <button class="btn btn-light btn-sm" onclick="window.print()">
                              <i class="fa-solid fa-print me-1"></i> طباعة
                            </button>
                          </div>
                        </div>
                        <div class="card-body p-0">
                          <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 text-center align-middle">
                              <thead class="bg-light">
                                <tr>
                                  <th class="py-3">م</th>
                                  <th class="py-3">رقم السند</th>
                                  <th class="py-3">تاريخ الإعداد</th>
                                  <th class="py-3">المستفيد</th>
                                  <th class="py-3">البند</th>
                                  <th class="py-3">المبلغ</th>
                                  <th class="py-3">بيان السند</th>
                                  <th class="py-3">قام بالإعتماد</th>
                                  <th class="py-3">العملية</th>
                                </tr>
                              </thead>
                          <?php

                          echo '<div class="container">'; // Add container for search results

                          $i = 1;
                          while ($arr = $stmt->fetch()) {

                            echo "<tr>";
                            echo "<td>$i</td>";
                            echo "<td>$arr[id]</td>";
                            echo "<td>" . printGoodDate($arr['created_at']) . "</td>";
                            echo "<td>" . getBenificiary($pdo, $arr['beneficiary_id']) . "</td>";
                            echo "<td>$arr[reason]</td>";
                            echo "<td>$arr[money_expensed]</td>";
                            echo "<td>$arr[note]</td>";
                            echo "<td>" . staff_name($pdo, $arr['created_by'], "created") . "</td>";
                            echo "<td class='text-nowrap'>";
                            echo "<div class='btn-group btn-group-sm'>";


                            // View button
                            echo "<a href='expenses.php?do=ViewExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' 
                            class='btn btn-info' title='عرض'>
                            <i class='fa fa-eye'></i>
                          </a>";

                            // Add expense button (if booked by current user and not created)
                            if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {
                              echo "<a href='expenses.php?do=Expense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' 
                              class='btn btn-primary' title='صرف'>
                              <i class='fa fa-plus'></i>
                            </a>";
                            }

                            // Edit button (if created)
                            if ($arr['created_at'] !== NULL) {
                              echo "<a href='expenses.php?do=EditRealExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' 
                              class='btn btn-success' title='تعديل'>
                              <i class='fa fa-edit'></i>
                            </a>";
                            }

                            // Delete button (if created by current user)
                            if ($arr['created_by'] == $_SESSION['username']) {
                              echo "<a href='expenses.php?do=EmptyExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' 
                              class='btn btn-danger confirm' title='تفريغ السند من البيانات'>
                              <i class='fa fa-trash'></i>
                            </a>";
                            }

                            echo "</div>";
                            echo "</td>";

                            echo "</tr>";
                          }

                          echo "</table>";
                          echo "</div>"; // Close table-responsive
                          echo "</div>"; // Close card-body
                          echo "</div>"; // Close card
                          echo "</div>"; // Close container
                        } else {

                          echo '<div class="container">';
                          echo '<div class="alert alert-danger ">لا توجد نتائج تطابق بحثك</div>';
                          echo '</div>';
                        }
                      }
                    } elseif ($do == "BookBonds") {

                      echo "<div class='container mt-4'>";

                      // Page header with user info
                      echo '<div class="card shadow-sm mb-4">';
                      echo '<div class="card-body">';
                      echo '<div class="d-flex justify-content-between align-items-center">';
                      echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
                      echo '<div class="d-flex align-items-center">';
                      echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
                      echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
                      echo '</div>';
                      echo '</div>';
                      echo '</div>';
                      echo '</div>';

                      include 'includes/bonds_nav.php';


                          ?>


                          <div class="container">

                            <?php
                            $current_year = date('Y');
                            $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE created_at IS NULL AND is_booked = 0 AND fyear = :fyear");
                            $stmt->bindParam(":fyear", $current_year);
                            $stmt->execute();
                            $rows = $stmt->fetchAll();
                            $count = $stmt->rowCount();
                            ?>

                            <div class="card shadow-sm mb-4">
                              <div class="card-header  bg-primary text-white fw-bold">
                                <h5 class="card-title mb-0">
                                  <i class="fa-solid fa-bookmark me-2"></i>حجز سندات للسنة المالية <?= $current_year ?>
                                </h5>
                              </div>
                              <div class="card-body">
                                <div class="row">
                                  <div class="col-md-6">
                                    <div class="card bg-light h-100">
                                      <div class="card-body">
                                        <h6 class="card-subtitle mb-2 text-primary">
                                          <i class="fa-solid fa-calendar me-2"></i>معلومات السنة المالية
                                        </h6>
                                        <div class="table-responsive">
                                          <table class="table table-bordered mb-0">
                                            <tr>
                                              <th class="bg-light">السنة المالية</th>
                                              <td class="text-center"><?= date('Y') ?></td>
                                            </tr>
                                            <tr>
                                              <th class="bg-light">السندات المتوفرة</th>
                                              <td class="text-center fw-bold">
                                                <span class="badge bg-primary rounded-pill"><?= $count ?></span>
                                              </td>
                                            </tr>
                                          </table>
                                        </div>
                                      </div>
                                    </div>
                                  </div>
                                  <div class="col-md-6">
                                    <div class="card bg-light h-100">
                                      <div class="card-body">
                                        <h6 class="card-subtitle mb-2 text-primary">
                                          <i class="fa-solid fa-list-ol me-2"></i>السندات المتاحة
                                        </h6>
                                        <div class="p-2 border rounded bg-white">
                                          <?php
                                          if ($count > 0) {
                                            echo '<div class="d-flex flex-wrap gap-1 justify-content-center">';
                                            foreach ($rows as $row):
                                              echo "<span class='badge bg-success'>" . $row['id'] . "</span>";
                                            endforeach;
                                            echo '</div>';
                                          } else {
                                            echo '<div class="text-center text-muted py-3">';
                                            echo '<i class="fa-solid fa-info-circle mb-2"></i><br>';
                                            echo 'لا توجد سندات متاحة';
                                            echo '</div>';
                                          }
                                          ?>
                                        </div>
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              </div>
                            </div>




                          </div>

                          <?php

                          if ($_SERVER['REQUEST_METHOD'] == "POST") {

                            $year = intval(clearInput($_POST['year']));
                            $from = intval(clearInput($_POST['from']));
                            $to = intval(clearInput($_POST['to']));

                            $formErrors = [];

                            // التحقق من الإدخالات
                            if (empty($year)) {
                              $formErrors['year']['error1'] = 'يجب اختيار السنة المالية.';
                            }

                            if (empty($from)) {
                              $formErrors['from']['error1'] = 'يجب إدخال بداية السند.';
                            } elseif ($from <= 0) {
                              $formErrors['from']['error4'] = 'بداية السند لا تقبل القيم أقل من أو تساوي صفر.';
                            }

                            if (empty($to)) {
                              $formErrors['to']['error1'] = 'يجب إدخال نهاية السند.';
                            } elseif ($to <= 0) {
                              $formErrors['to']['error4'] = 'نهاية السند لا تقبل القيم أقل من أو تساوي صفر.';
                            }

                            // التحقق من صحة النطاق
                            if (empty($formErrors) && $from > $to) {
                              $formErrors['range']['error'] = 'بداية السند يجب أن تكون أقل من أو تساوي نهاية السند.';
                            }

                            if (empty($formErrors)) {

                              // جلب السندات في هذا النطاق
                              $sql = "SELECT id, is_booked, created_at 
                FROM expenses 
                WHERE fyear = :fyear 
                AND id BETWEEN :from AND :to";
                              $stmt = $pdo->prepare($sql);
                              $stmt->bindParam(":fyear", $year);
                              $stmt->bindParam(":from", $from);
                              $stmt->bindParam(":to", $to);
                              $stmt->execute();
                              $results = $stmt->fetchAll();

                              // تحقق من عدد السجلات فعلاً في القاعدة
                              $expectedCount = $to - $from + 1;
                              if (count($results) < $expectedCount) {
                                $formErrors['range']['missing'] = 'بعض السندات غير موجودة في قاعدة البيانات.';
                              }

                              // تحقق من وجود محجوز أو مصروف
                              $problematic = [];
                              foreach ($results as $row) {
                                if ($row['is_booked'] == 1) {
                                  $problematic["errorOne"] = "السند رقم {$row['id']} محجوز مسبقًا";
                                }
                                if (!empty($row['created_at'])) {
                                  $problematic["errorTwo"] = "السند رقم {$row['id']} تم صرفه سابقًا";
                                }
                              }

                              if (!empty($problematic)) {
                                $formErrors['range']['conflict'] = implode("<br>", $problematic);
                              }
                            }

                            // تنفيذ الحجز إذا لم تكن هناك أخطاء
                            if (empty($formErrors)) {
                              $updatedCount = 0;

                              for ($i = $from; $i <= $to; $i++) {
                                $sql = "UPDATE expenses 
                    SET is_booked = 1, booked_by = :booked 
                    WHERE id = :id AND fyear = :fyear";
                                $stmt = $pdo->prepare($sql);
                                $stmt->bindParam(":fyear", $year);
                                $stmt->bindParam(":booked", $_SESSION['username']);
                                $stmt->bindParam(":id", $i);
                                $stmt->execute();
                                $updatedCount += $stmt->rowCount();
                              }

                              if ($updatedCount > 0) {
                                $_SESSION['success'] = '<p class="alert alert-success">تم حجز <strong>' . $updatedCount . '</strong> سند للسنة المالية <strong class="text-danger">' . $year . '</strong>.</p>';
                                header('Location: bonds.php?do=EmptyBonds');
                                exit;
                              }
                            }
                          }


                          ?>

                          <?php
                          if (isset($_SESSION['success'])) {

                            echo $_SESSION['success'];

                            unset($_SESSION['success']);

                            header("refresh:3; bonds.php?do=EmptyBonds");
                          }
                          ?>

                          <?php
                          // Get the current year and the previous year
                          $currentYear = date('Y');
                          $previousYear = $currentYear - 1;

                          // Check if it's January of the current year
                          if (date('m') == '02') {
                            // If it's January, show both the current and the previous year
                            $years = [$previousYear, $currentYear];
                          } else {
                            // Otherwise, show only the current year
                            $years = [$currentYear];
                          }
                          ?>

                          <?php

                          if (isset($problematic["errorOne"])) {
                            echo "<div class='alert alert-danger'>$problematic[errorOne]</div>";
                          }

                          if (isset($problematic["errorTwo"])) {
                            echo "<div class='alert alert-danger'>$problematic[errorTwo]</div>";
                          }

                          ?>


                          <div class="card shadow-sm mb-4">
                            <div class="card-header  bg-primary text-white fw-bold">
                              <h5 class="card-title mb-0">
                                <i class="fa-solid fa-file-circle-plus me-2"></i>حجز سندات جديدة
                              </h5>
                            </div>
                            <div class="card-body">
                              <form action="<?php $_SERVER['PHP_SELF']; ?>" method="POST">
                                <div class="row g-4">
                                  <!-- Year selection -->
                                  <div class="col-md-12">
                                    <div class="form-group">
                                      <label class="form-label fw-bold">
                                        <i class="fa-solid fa-calendar me-1"></i>
                                        السنة المالية
                                      </label>
                                      <select name="year" id="year" class="form-select">
                                        <?php foreach ($years as $year): ?>
                                          <option value="<?php echo $year; ?>"
                                            <?php echo ($year == $currentYear || old('year') == $year) ? 'selected' : ''; ?>>
                                            <?php echo $year; ?>
                                          </option>
                                        <?php endforeach; ?>
                                      </select>
                                      <?= error('year') ?>
                                    </div>
                                  </div>

                                  <!-- Bond range selection -->
                                  <div class="col-md-6">
                                    <div class="form-group">
                                      <label class="form-label fw-bold">
                                        <i class="fa-solid fa-arrow-right me-1"></i>
                                        من السند
                                      </label>
                                      <input type="text" name="from" id="from" class="form-control"
                                        placeholder="أدخل رقم بداية السند"
                                        value="<?php echo old('from'); ?>">
                                      <?= error('from') ?>
                                    </div>
                                  </div>

                                  <div class="col-md-6">
                                    <div class="form-group">
                                      <label class="form-label fw-bold">
                                        <i class="fa-solid fa-arrow-left me-1"></i>
                                        إلى السند
                                      </label>
                                      <input type="text" name="to" id="to" class="form-control"
                                        placeholder="أدخل رقم نهاية السند"
                                        value="<?php echo old('to'); ?>">
                                      <?= error('to') ?>
                                    </div>
                                  </div>
                                </div>

                                <!-- Submit button -->
                                <div class="text-end mt-4">
                                  <button type="submit" class="btn btn-primary">
                                    <i class="fa-solid fa-bookmark me-1"></i>
                                    حجز السندات
                                  </button>
                                </div>
                              </form>
                            </div>
                          </div>


                        <?php

                      } elseif ($do == "AddBonds") {

                        echo "<div class='container mt-4'>";

                        // Page header with user info
                        echo '<div class="card shadow-sm mb-4">';
                        echo '<div class="card-body">';
                        echo '<div class="d-flex justify-content-between align-items-center">';
                        echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
                        echo '<div class="d-flex align-items-center">';
                        echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
                        echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';

                        include 'includes/bonds_nav.php';

                        ?>

                          <div class="container mb-5 pb-5">
                            <div class="card shadow-sm mb-5">
                              <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                  <i class="fa-solid fa-file-circle-plus me-2"></i>إضافة سندات جديدة
                                </h5>
                              </div>
                              <div class="card-body">
                                <?php
                                if (isset($_SESSION['success'])) {
                                  echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
                                  echo '<i class="fa-solid fa-check-circle me-2"></i>';
                                  echo $_SESSION['success'];
                                  echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                                  echo '</div>';
                                  unset($_SESSION['success']);
                                  header("refresh:3; url=bonds.php?do=EmptyBonds");
                                }

                                if (isset($_SESSION['warning'])) {
                                  echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">';
                                  echo '<i class="fa-solid fa-exclamation-triangle me-2"></i>';
                                  echo $_SESSION['warning'];
                                  echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                                  echo '</div>';
                                  unset($_SESSION['warning']);
                                  header("refresh:3; url=bonds.php?do=EmptyBonds");
                                }
                                ?>

                                <?php
                                if ($_SERVER['REQUEST_METHOD'] == "POST") {
                                  $year    = intval(clearInput($_POST['year']));
                                  $numbers = intval(clearInput($_POST['numbers']));

                                  $formErrors = array();

                                  if (empty($year)) {
                                    $formErrors['year']['error1'] = 'يجب إختيار السنة المالية المطلوب إضافة سندات له';
                                  }

                                  if (empty($numbers)) {
                                    $formErrors['numbers']['error1'] = 'يجب إدخال عدد السندات المطلب إضافتها';
                                  }

                                  if (!empty($numbers) && $numbers <= 0) {
                                    $formErrors['numbers']['error2'] = 'عدد السندات لا يقبل أقل من أو يساوي صفر';
                                  }

                                  if (!empty($numbers) && $numbers > 100) {
                                    $formErrors['numbers']['error3'] = 'لا يمكن إضافة عدد أكبر من 100 سند في المرة الواحدة';
                                  }

                                  if (!empty($numbers)) {
                                    // Check if the total bond count exceeds 3000
                                    $stmt = $pdo->prepare(" SELECT COUNT(*) AS count FROM expenses WHERE fyear = :fyear");
                                    $stmt->bindParam(":fyear", $year);
                                    $stmt->execute();
                                    $rows = $stmt->fetch();
                                    $count = $rows['count'];

                                    if ($count == 3000) {
                                      $formErrors['numbers']['error4'] = 'تم تجاوز عدد السندات للسنة المالية ' . $year;
                                    }
                                  }

                                  if (empty($formErrors)) {
                                    $created_at = NULL;
                                    $updated_at = NULL;

                                    if ($count == 0) {
                                      for ($i = 1; $i <= $numbers; $i++) {
                                        $stmt = $pdo->prepare(" INSERT INTO expenses(id , fyear , created_at , updated_at) VALUES (:id , :xyear , :created_at , :updated_at) ");
                                        $stmt->bindParam(":id", $i);
                                        $stmt->bindParam(":xyear", $year);
                                        $stmt->bindParam(":created_at", $created_at);
                                        $stmt->bindParam(":updated_at", $updated_at);
                                        $stmt->execute();
                                        $tot = $stmt->rowCount();
                                      }

                                      if ($tot > 0) {
                                        $_SESSION['success'] = '<p class="alert alert-success">تم إضافة ' . $numbers . ' سند للسنة المالية ' . $year . '</p>';
                                        header('Location: bonds.php?do=AddBonds');
                                        exit;
                                      } else {
                                        $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم إضافة سندات</p>';
                                        header('Location: bonds.php?do=AddBonds');
                                        exit;
                                      }
                                    } else {
                                      $start = ++$count;
                                      $end   = $start + $numbers;

                                      for ($i = $start; $i < $end; $i++) {
                                        $stmt = $pdo->prepare(" INSERT INTO expenses(id , fyear , created_at , updated_at) VALUES (:id , :xyear , :created_at , :updated_at) ");
                                        $stmt->bindParam(":id", $i);
                                        $stmt->bindParam(":xyear", $year);
                                        $stmt->bindParam(":created_at", $created_at);
                                        $stmt->bindParam(":updated_at", $updated_at);
                                        $stmt->execute();
                                        $tot = $stmt->rowCount();
                                      }

                                      if ($tot > 0) {
                                        $_SESSION['success'] = '<p class="alert alert-success">تم إضافة ' . $numbers . '  سند للسنة المالية ' . $year . '</p>';
                                        header('Location: bonds.php?do=AddBonds');
                                        exit;
                                      } else {
                                        $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم إضافة سندات</p>';
                                        header('Location: bonds.php?do=AddBonds');
                                        exit;
                                      }
                                    }
                                  }
                                }
                                ?>

                                <?php
                                if (isset($_SESSION['success'])) {
                                  echo $_SESSION['success'];
                                  unset($_SESSION['success']);
                                  header("refresh:3; expenses.php?do=Bonds");
                                }
                                ?>

                                <form action="<?php $_SERVER['PHP_SELF'] ?>" method="POST">
                                  <div class="row g-4">
                                    <div class="col-md-12">
                                      <div class="form-group">
                                        <label class="form-label fw-bold">
                                          <i class="fa-solid fa-calendar me-1"></i>السنة المالية
                                        </label>
                                        <select name="year" id="year" class="form-select">
                                          <?php
                                          for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                                            echo "<option value=$x";
                                            if (isset($_POST['year']) && $x == $_POST['year'] && $_POST['year'] != " ") {
                                              echo " selected";
                                            }
                                            echo ">$x</option>";
                                          }
                                          ?>
                                        </select>
                                        <?= error('year') ?>
                                      </div>
                                    </div>

                                    <div class="col-md-12">
                                      <div class="form-group">
                                        <label class="form-label fw-bold">
                                          <i class="fa-solid fa-hashtag me-1"></i>عدد السندات
                                        </label>
                                        <input type="text" name="numbers" id="numbers"
                                          class="form-control" placeholder="أدخل عدد السندات المطلوب إضافتها"
                                          value="<?php old('numbers') ?>">
                                        <?= error('numbers') ?>
                                        <div class="form-text text-muted">
                                          <i class="fa-solid fa-info-circle me-1"></i>
                                          الحد الأقصى 100 سند في المرة الواحدة
                                        </div>
                                      </div>
                                    </div>

                                    <div class="col-12 text-end">
                                      <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-plus me-1"></i>إضافة السندات
                                      </button>
                                    </div>
                                  </div>
                                </form>
                              </div>
                              <div class="mb-5"></div>
                            <?php

                          } elseif ($do == "EmptyBonds") {

                            echo "<div class='container mt-4'>";

                            // Page header with user info
                            echo '<div class="card shadow-sm mb-4">';
                            echo '<div class="card-body">';
                            echo '<div class="d-flex justify-content-between align-items-center">';
                            echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
                            echo '<div class="d-flex align-items-center">';
                            echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
                            echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
                            echo '</div>';
                            echo '</div>';
                            echo '</div>';
                            echo '</div>';

                            include 'includes/bonds_nav.php';

                            ?>

                              <div class="card shadow-sm mb-4">
                                <div class="card-header bg-primary text-white fw-bol">
                                  <h5 class="card-title mb-0">
                                    <i class="fa-solid fa-search me-2"></i>بحث السندات الفارغة
                                  </h5>
                                </div>
                                <div class="card-body">
                                  <form action="" method="POST">
                                    <div class="row g-3 align-items-end">
                                      <div class="col-md-4">
                                        <label class="form-label fw-bold">
                                          <i class="fa-solid fa-calendar me-1"></i>
                                          السنة المالية
                                        </label>
                                        <select name="year" class="form-select" id="year">
                                          <?php
                                          for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                                            echo "<option value='$x' ";
                                            if (isset($_POST['year']) && $_POST['year'] == $x) {
                                              echo "selected";
                                            }
                                            echo ">$x</option>";
                                          }
                                          ?>
                                        </select>
                                        <?php error('year') ?>
                                      </div>

                                      <div class="col-md-4">
                                        <label class="form-label fw-bold">
                                          <i class="fa-solid fa-file-invoice me-1"></i>
                                          رقم السند
                                        </label>
                                        <input type="text" name="bond" class="form-control"
                                          placeholder="أدخل رقم السند"
                                          autocomplete="off" value="<?= old('bond') ?>">
                                        <?= error('bond') ?>
                                      </div>

                                      <div class="col-md-4">
                                        <button type="submit" name="search" class="btn btn-primary w-100">
                                          <i class="fa-solid fa-search me-1"></i>
                                          بحث السندات
                                        </button>
                                      </div>
                                    </div>
                                  </form>
                                </div>
                              </div>

                              <?php
                              if (isset($_SESSION['success'])) {
                                echo $_SESSION['success'];
                                unset($_SESSION['success']);
                                header("refresh:3; url=bonds.php?do=EmptyBonds");
                              }

                              if (isset($_SESSION['warning'])) {
                                echo $_SESSION['warning'];
                                unset($_SESSION['warning']);
                                header("refresh:3; url=bonds.php?do=EmptyBonds");
                              }

                              // Default to current year if no search is submitted
                              if (!isset($_POST['search'])) {
                                $year = date("Y");
                                $bond = '';
                              } else {
                                $year = $_POST['year'];
                                $bond = $_POST['bond'];  // Store bond number if provided
                              }

                              // Base query for fetching records
                              $sql = "SELECT * FROM expenses WHERE fyear = :fyear AND created_at IS NULL";

                              // If bond number is provided, modify the query to filter by bond ID
                              if (!empty($bond)) {
                                $sql .= " AND id = :bond";
                              }

                              // Prepare the statement
                              $stmt = $pdo->prepare($sql);
                              $stmt->bindParam(":fyear", $year);
                              if (!empty($bond)) {
                                $stmt->bindParam(":bond", $bond);
                              }
                              $stmt->execute();

                              // Count the results
                              $count = $stmt->rowCount();

                              if ($count == 0) {
                                echo "<div class='alert alert-danger'>لا توجد سندات فارغة</div>";
                                echo "<a href='Bonds.php?do=AddBonds' class='btn btn-primary btn-sm mb-1'><i class='fa-solid fa-plus me-1'></i>إضافة سندات</a>";
                              } else {

                                // Check if pagination is required (only if no search is performed)
                                if (!isset($_POST['search'])) {
                                  // Pagination logic
                                  $results_per_page = 100;  // Adjust number of results per page

                                  // Get number of rows
                                  $number_of_results = $count;

                                  // Determine number of total pages available
                                  $number_of_pages = ceil($number_of_results / $results_per_page);

                                  // Determine the page number
                                  $page = isset($_GET['pid']) ? $_GET['pid'] : 1;

                                  // Determine the SQL LIMIT starting number
                                  $this_page_first_result = ($page - 1) * $results_per_page;

                                  // Modify the query to include pagination
                                  $sql .= " LIMIT :start, :limit";
                                  $stmt = $pdo->prepare($sql);
                                  $stmt->bindParam(':fyear', $year);
                                  if (!empty($bond)) {
                                    $stmt->bindParam(':bond', $bond);
                                  }
                                  $stmt->bindParam(':start', $this_page_first_result, PDO::PARAM_INT);
                                  $stmt->bindParam(':limit', $results_per_page, PDO::PARAM_INT);
                                  $stmt->execute();

                                  // Fetch the records
                                  $expenses = $stmt->fetchAll();
                                } else {
                                  // If search is performed, don't use pagination and directly fetch the records
                                  $expenses = $stmt->fetchAll();
                                }

                                // Display results
                                echo "<div class='container'>";

                                // Pagination links (only when not searched)
                                if (!isset($_POST['search']) && $count > 0) {
                                  echo "<ul class='pagination justify-content-center mb-3'>";

                                  // Show previous page link only if not on the first page
                                  if ($page > 1) {
                                    echo "<li class='page-item'><a href='bonds.php?do=EmptyBonds&pid=" . ($page - 1) . "&year=" . $year . "&bond=" . $bond . "' class='page-link'>السابق</a></li>";
                                  }

                                  // Display page links
                                  for ($i = 1; $i <= $number_of_pages; $i++) {
                                    $c = ($i == $page) ? 'active' : '';
                                    echo "<li class='page-item $c'><a class='page-link' href='bonds.php?do=EmptyBonds&pid=$i&year=$year&bond=$bond'>$i</a></li>";
                                  }

                                  // Show next page link only if not on the last page
                                  if ($page < $number_of_pages) {
                                    echo "<li class='page-item'><a href='bonds.php?do=EmptyBonds&pid=" . ($page + 1) . "&year=" . $year . "&bond=" . $bond . "' class='page-link'>التالي</a></li>";
                                  }

                                  echo "</ul>";
                                }

                                // Display the bonds table
                                echo '<div class="d-flex justify-content-between align-items-center mb-3">';
                                echo '<h5 class="mb-0 text-danger ">
                                  <i class="fa-solid fa-file-circle-exclamation me-2"></i>
                                  السندات الفارغة للسنة المالية ' . $year . '
                                </h5>';
                                echo "<a href='Bonds.php?do=AddBonds' class='btn btn-primary btn-sm'>
                                  <i class='fa-solid fa-plus me-1'></i>إضافة سندات
                                </a>";
                                echo '</div>';

                                echo '<div class="card shadow-sm">';
                                echo '<div class="card-body p-0">';
                                echo "<div class='table-responsive'>";
                                echo "<table class='table table-hover table-striped mb-0 text-center align-middle'>";
                                echo "<thead class='bg-danger text-white'>";
                                echo "<tr>
                                  <th class='py-3'>رقم السند</th>
                                  <th class='py-3'>قام بالحجز</th>
                                  <th class='py-3'>العملية</th>
                                </tr>";
                                echo "</thead>";

                                foreach ($expenses as $arr) {
                                  echo "<tr>";
                                  echo "<td style='width: 200px;'>{$arr['id']}</td>";
                                  echo "<td style='width: 200px;'>" . staff_name($pdo, $arr['booked_by'], "booked") . "</td>";
                                  echo "<td style='width:400px'>";

                                  echo '<div class="btn-group btn-group-sm">';

                                  if ($arr['created_at'] != NULL) {
                                    echo "<a class='btn btn-info' href='expenses.php?do=ViewExpense&id={$arr['id']}&fyear={$arr['fyear']}' 
                                      title='عرض'>
                                      <i class='fa fa-eye'></i>
                                   </a>";
                                  }

                                  if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {
                                    echo "<a class='btn btn-primary' href='expenses.php?do=Expense&id={$arr['id']}&fyear={$arr['fyear']}' 
                                      title='صرف'>
                                      <i class='fa fa-plus'></i>
                                   </a>";
                                  }

                                  if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] != NULL) {
                                    echo "<a class='btn btn-success' href='expenses.php?do=EditRealExpense&id={$arr['id']}&fyear={$arr['fyear']}' 
                                      title='تعديل'>
                                      <i class='fa fa-edit'></i>
                                   </a>";
                                  }

                                  if ($_SESSION['role'] == 1 && $arr['created_at'] != NULL) {
                                    echo "<a class='btn btn-danger confirm' href='expenses.php?do=EmptyExpense&id={$arr['id']}&fyear={$arr['fyear']}' 
                                      title='تفريغ السند'>
                                      <i class='fa fa-trash'></i>
                                   </a>";
                                  }

                                  echo '</div>';

                                  echo "</td>";
                                  echo "</tr>";
                                }

                                echo "</table>";
                                echo "</div>"; // Close table-responsive

                                // Only show pagination if we're not in search mode
                                if (!isset($_POST['search']) && $number_of_pages > 1) {
                                  echo '<div class="card-footer bg-light">';
                                  echo '<nav aria-label="Page navigation">';
                                  echo '<ul class="pagination pagination-sm justify-content-center mb-0">';

                                  // Previous button
                                  $prevPage = max(1, $page - 1);
                                  echo '<li class="page-item ' . ($page == 1 ? 'disabled' : '') . '">';
                                  echo '<a class="page-link" href="bonds.php?do=EmptyBonds&pid=' . $prevPage . '&year=' . $year . '" aria-label="Previous">';
                                  echo '<i class="fa-solid fa-chevron-right me-1"></i> السابق</a></li>';

                                  // Page numbers with ellipsis
                                  $start = max(1, $page - 2);
                                  $end = min($number_of_pages, $page + 2);

                                  if ($start > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="bonds.php?do=EmptyBonds&pid=1&year=' . $year . '">1</a></li>';
                                    if ($start > 2) {
                                      echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                  }

                                  for ($i = $start; $i <= $end; $i++) {
                                    $isActive = ($page == $i) ? 'active' : '';
                                    echo '<li class="page-item ' . $isActive . '">';
                                    echo '<a class="page-link" href="bonds.php?do=EmptyBonds&pid=' . $i . '&year=' . $year . '">' . $i . '</a>';
                                    echo '</li>';
                                  }

                                  if ($end < $number_of_pages) {
                                    if ($end < $number_of_pages - 1) {
                                      echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                    echo '<li class="page-item"><a class="page-link" href="bonds.php?do=EmptyBonds&pid=' . $number_of_pages . '&year=' . $year . '">' . $number_of_pages . '</a></li>';
                                  }

                                  // Next button
                                  $nextPage = min($number_of_pages, $page + 1);
                                  echo '<li class="page-item ' . ($page == $number_of_pages ? 'disabled' : '') . '">';
                                  echo '<a class="page-link" href="bonds.php?do=EmptyBonds&pid=' . $nextPage . '&year=' . $year . '" aria-label="Next">';
                                  echo 'التالي <i class="fa-solid fa-chevron-left ms-1"></i></a></li>';

                                  echo '</ul>';
                                  echo '</nav>';
                                  echo '</div>';
                                }

                                echo '</div>'; // Close card-body
                                echo '</div>'; // Close card
                              }
                            } elseif ($do == "MyBookedBonds") {
                              echo "<div class='container mt-4'>";

                              // Page header with user info
                              echo '<div class="card shadow-sm mb-4">';
                              echo '<div class="card-body">';
                              echo '<div class="d-flex justify-content-between align-items-center">';
                              echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
                              echo '<div class="d-flex align-items-center">';
                              echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
                              echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
                              echo '</div>';
                              echo '</div>';
                              echo '</div>';
                              echo '</div>';

                              include 'includes/bonds_nav.php';

                              ?>

                              <div class="card shadow-sm mb-4">
                                <div class="card-header bg-primary text-white fw-bold">
                                  <h5 class="card-title mb-0">
                                    <i class="fa-solid fa-search me-2"></i>بحث السندات المحجوزة
                                  </h5>
                                </div>
                                <div class="card-body">
                                  <form action="" method="POST">
                                    <div class="row g-3 align-items-end">
                                      <div class="col-md-4">
                                        <label class="form-label fw-bold">
                                          <i class="fa-solid fa-calendar me-1"></i>
                                          السنة المالية
                                        </label>
                                        <select name="year" class="form-select" id="year">
                                          <?php
                                          for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                                            echo "<option value=$x";
                                            if (isset($_POST['year']) && $x == $_POST['year'] && $_POST['year'] != " ") {
                                              echo " selected";
                                            }
                                            echo ">$x</option>";
                                          }
                                          ?>
                                        </select>
                                        <?php error('year') ?>
                                      </div>

                                      <div class="col-md-4">
                                        <label class="form-label fw-bold">
                                          <i class="fa-solid fa-file-invoice me-1"></i>
                                          رقم السند
                                        </label>
                                        <input type="text" name="bond" class="form-control"
                                          placeholder="أدخل رقم السند"
                                          autocomplete="off" value="<?= old('bond') ?>">
                                        <?= error('bond') ?>
                                      </div>

                                      <div class="col-md-4">
                                        <button type="submit" name="search" class="btn btn-primary w-100">
                                          <i class="fa-solid fa-search me-1"></i>
                                          بحث السندات
                                        </button>
                                      </div>
                                    </div>
                                  </form>
                                </div>
                              </div>

                              <?php

                              // Handling success and warning messages
                              if (isset($_SESSION['success'])) {
                                echo $_SESSION['success'];
                                unset($_SESSION['success']);
                                header("refresh:3; url=bonds.php?do=MyBookedBonds");
                              }

                              if (isset($_SESSION['warning'])) {
                                echo $_SESSION['warning'];
                                unset($_SESSION['warning']);
                                header("refresh:3; url=bonds.php?do=MyBookedBonds");
                              }

                              // Default query for booked bonds
                              if (!isset($_POST['search'])) {

                                // Query to get the total count of booked bonds
                                $stmt = $pdo->prepare("SELECT * FROM expenses WHERE fyear = YEAR(CURDATE()) AND created_at IS NULL AND is_booked = 1 AND booked_by = :staffid");
                                $stmt->bindParam(":staffid", $_SESSION['username']);
                                $stmt->execute();
                                $count = $stmt->rowCount();

                                if ($count > 0) {
                                  $results_per_page = 300; // Results per page
                                  $number_of_results = $count;
                                  $number_of_pages = ceil($number_of_results / $results_per_page);

                                  $page = isset($_GET['pid']) ? (int) $_GET['pid'] : 1; // default to 1 if pid is not set
                                  $this_page_first_result = ($page - 1) * $results_per_page;

                                  // Query for paginated results
                                  $sql = "SELECT * FROM expenses WHERE fyear = YEAR(CURDATE()) AND created_at IS NULL AND is_booked = 1 AND booked_by = :staffid LIMIT :start, :limit";

                                  $stmt = $pdo->prepare($sql);
                                  $stmt->bindParam(":staffid", $_SESSION['username']);
                                  $stmt->bindParam(':start', $this_page_first_result, PDO::PARAM_INT); // Correct the start
                                  $stmt->bindParam(':limit', $results_per_page, PDO::PARAM_INT);
                                  $stmt->execute();

                                  echo "<div class='container'>";

                                  // Pagination Links
                                  echo "<ul class='pagination justify-content-center mb-3'>";
                                  echo "<li class='page-item'><a href='bonds.php?do=MyBookedBonds&pid=1' class='page-link'>السابق</a></li>";

                                  // Show pagination for multiple pages
                                  for ($i = 1; $i <= $number_of_pages; $i++) {
                                    $c = (isset($_GET['pid']) && $_GET['pid'] == $i) ? 'active' : '';
                                    echo "<li class='page-item $c'><a class='page-link' href='bonds.php?do=MyBookedBonds&pid=" . $i . "'>" . $i . "</a></li>";
                                  }

                                  echo "<li class='page-item'><a href='bonds.php?do=MyBookedBonds&pid=" . ($i - 1) . "' class='page-link'>التالي</a></li>";
                                  echo "</ul>";
                                  echo "</div>";

                                  // Display booked bonds
                                  echo '<div class="card shadow-sm mb-4">';
                                  echo '<div class="card-header bg-warning text-dark">';
                                  echo '<div class="d-flex justify-content-between align-items-center">';
                                  echo '<h5 class="card-title mb-0">';
                                  echo '<i class="fa-solid fa-bookmark me-2"></i>';
                                  echo 'سنداتي المحجوزة للسنة المالية [ ' . date("Y") . ' ]';
                                  echo '</h5>';
                                  echo '<span class="badge bg-dark">' . $count . ' سند</span>';
                                  echo '</div>';
                                  echo '</div>';
                                  echo '<div class="card-body p-0">';
                                  echo '<div class="table-responsive">';
                                  echo '<table class="table table-hover table-striped mb-0 text-center align-middle">';
                                  echo '<thead class="bg-light">';
                                  echo '<tr>';
                                  echo '<th class="py-3">رقم السند</th>';
                                  echo '<th class="py-3">قام بالحجز</th>';
                                  echo '<th class="py-3">العملية</th>';
                                  echo '</tr>';
                                  echo '</thead>';

                                  // Fetch and display each bond
                                  while ($arr = $stmt->fetch()) {
                                    echo "<tr>";
                                    echo "<td style='width: 200px;'>$arr[id]</td>";
                                    echo "<td style='width: 200px;'>" . staff_name($pdo, $arr['booked_by'], "booked") . "</td>";
                                    echo "<td style='width:400px'>";
                                    echo "<a class='btn btn-info btn-sm' href='bonds.php?do=CancelBond&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تراجع عن الحجز'><i class='fa fa-backward ms-2'>&nbsp;</i></a>";

                                    if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {
                                      echo "<a class='btn btn-primary btn-sm' href='expenses.php?do=Expense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='صرف'><i class='fa fa-plus ms-2'>&nbsp;</i></a>";
                                    }

                                    echo "</td>";
                                    echo "</tr>";
                                  }

                                  echo "</table>";
                                  echo "</div>";
                                } else {
                                  echo "<div class='alert alert-danger mt-5'>لا توجد لديك سندات محجوزة</div>";
                                }
                                echo "</div>";
                              } else {

                                // When searching for specific bonds
                                $bond = clearInput($_POST['bond']);
                                $year = clearInput($_POST['year']);

                                $sql = "SELECT * FROM expenses WHERE created_at IS NULL AND is_booked = 1 AND booked_by = :booked_by";

                                if (!empty($_POST['year'])) {
                                  $sql .= " AND fyear = :fyear";
                                }

                                if (!empty($_POST['bond'])) {
                                  $sql .= " AND id = :id";
                                }

                                $stmt = $pdo->prepare($sql);
                                if (!empty($_POST['year'])) {
                                  $stmt->bindParam(":fyear", $year, PDO::PARAM_STR);
                                }

                                if (!empty($_POST['bond'])) {
                                  $stmt->bindParam(":id", $bond, PDO::PARAM_INT);
                                }

                                $stmt->bindParam(":booked_by", $_SESSION['username'], PDO::PARAM_INT);
                                $stmt->execute();
                                $count = $stmt->rowCount();

                                if ($count > 0) {
                                  echo "<h4 class='text-center bg-warning py-2' style='font-size: 18px;'>سنداتي المحجوزة للسنة المالية [ " . date("Y") . " ]</h4>";
                                  echo "<div class='table-responsive'>";
                                  echo "<table class='table-bordered table-striped text-center users-table'>";
                                  echo "<tr><th>رقم السند</th><th>قام بالحجز</th><th>العملية</th></tr>";

                                  while ($arr = $stmt->fetch()) {
                                    echo "<tr>";
                                    echo "<td style='width: 200px;'>$arr[id]</td>";
                                    echo "<td style='width: 200px;'>" . staff_name($pdo, $arr['booked_by'], "booked") . "</td>";
                                    echo "<td style='width:400px'>";
                                    echo "<a class='btn btn-info btn-sm' href='bonds.php?do=CancelBond&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تراجع عن الحجز'><i class='fa fa-backward ms-2'>&nbsp;</i></a>";

                                    if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {
                                      echo "<a class='btn btn-primary btn-sm' href='expenses.php?do=Expense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='صرف'><i class='fa fa-plus ms-2'>&nbsp;</i></a>";
                                    }

                                    echo "</td>";
                                    echo "</tr>";
                                  }

                                  echo "</table>";
                                  echo "</div>";
                                } else {
                                  echo "<div class='alert alert-danger mt-5'>لا توجد نتائج تطابق بحثك</div>";
                                }
                              }
                            } elseif ($do == "CancelBond") {

                              echo "<div class='container'>";

                              echo "<h2 class='special-heading'>السندات المالية </h2>";

                              echo "<div class='mb-3 mb-heading' >";

                              echo "<a href='bonds.php?do=Bonds' class='btn btn-success btn-sm'>السندات المصروفة</a>";
                              echo "<a href='bonds.php?do=EmptyBonds' class='btn btn-danger btn-sm'>السندات الفارغة</a>";
                              echo "<a href='bonds.php?do=ViewSentBonds' class='btn btn-secondary btn-sm '>السندات المطبوعة</a>";


                              echo "<a href='bonds.php?do=MyBookedBonds' class='btn btn-warning btn-sm '>سنداتي المحجوزة</a>";
                              echo "<a href='bonds.php?do=AddBonds' class='btn btn-primary btn-sm'>إضافة سندات</a>";
                              echo "<a href='bonds.php?do=BookBonds' class='btn btn-info btn-sm ' style='background-color:#ec837d; color:white;'>حجز سندات</a>";


                              echo "</div>";


                              ?>


                              <?php

                              // check if id exists and is booked = 1 and created_at is null and booked_by current user

                              $sql = " SELECT * FROM expenses WHERE id = :id AND fyear = :fyear AND is_booked = 1 AND created_at IS NULL AND booked_by = :booked_by ";
                              $stmt = $pdo->prepare($sql);
                              $stmt->bindParam(":id", $_GET['id']);
                              $stmt->bindParam(":fyear", $_GET['fyear']);
                              $stmt->bindParam(":booked_by", $_SESSION['username']);
                              $stmt->execute();
                              $count = $stmt->rowCount();

                              if ($count == 0) {

                                echo "<div class='container mt-3'>";
                                echo "<div class='alert alert-danger'>لا يمكن التراجع عن حجز السند لعدم تطابق الشروط</div>";
                                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
                                echo "</div>";

                                header("location:bonds.php?do=MyBookedBonds");
                                exit;
                              } else {

                                // Update the Bond SET is_booked = null and booked_by = null

                                $stmt = $pdo->prepare(" UPDATE expenses SET is_booked = 0 , booked_by = NULL WHERE id = :id AND fyear = :fyear");
                                $stmt->bindParam(":id", $_GET['id']);
                                $stmt->bindParam(":fyear", $_GET['fyear']);
                                $stmt->execute();

                                if ($stmt->rowCount() > 0) {

                                  $_SESSION['success'] = '<p class="alert alert-success"> تم التراجع عن حجز السند رقم : ' . $_GET['id'] . ' للسنة المالية <strong class="text-danger"> ' . $_GET['fyear'] . ' </strong> </p>';

                                  header("location: bonds.php?do=MyBookedBonds");
                                }
                              }
                            } elseif ($do == "ViewSentBonds") {

                              echo "<div class='container mt-4'>";

                              // Page header with user info
                              echo '<div class="card shadow-sm mb-4">';
                              echo '<div class="card-body">';
                              echo '<div class="d-flex justify-content-between align-items-center">';
                              echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
                              echo '<div class="d-flex align-items-center">';
                              echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
                              echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
                              echo '</div>';
                              echo '</div>';
                              echo '</div>';
                              echo '</div>';

                              include 'includes/bonds_nav.php';

                              ?>

                              <div class="container">
                                <div class="card shadow-sm mb-4">
                                  <div class="card-header bg-primary text-white fw-bold">
                                    <h5 class="card-title mb-0">
                                      <i class="fa-solid fa-search me-2"></i>بحث السندات المطبوعة
                                    </h5>
                                  </div>
                                  <div class="card-body">
                                    <form action="" method="POST">
                                      <div class="row g-3">
                                        <div class="col-md-4">
                                          <label class="form-label fw-bold">
                                            <i class="fa-solid fa-calendar me-1"></i>السنة المالية
                                          </label>
                                          <select name="year" class="form-select" id="year">
                                            <?php
                                            for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                                              echo "<option value=$x";
                                              if (isset($_POST['year']) && $x == $_POST['year'] && $_POST['year'] != " ") {
                                                echo " selected";
                                              }
                                              echo ">$x</option>";
                                            }
                                            ?>
                                          </select>
                                          <?php error('year') ?>
                                        </div>

                                        <div class="col-md-4">
                                          <label class="form-label fw-bold">
                                            <i class="fa-solid fa-file-invoice me-1"></i>رقم السند
                                          </label>
                                          <input type="text" name="bond" class="form-control" placeholder="أدخل رقم السند"
                                            autocomplete="off" value="<?= old('bond') ?>">
                                          <?= error('bond') ?>
                                        </div>

                                        <div class="col-md-4">
                                          <label class="form-label fw-bold">
                                            <i class="fa-solid fa-user me-1"></i>المصدر
                                          </label>
                                          <select name="sender_id" id="sender_id" class="form-select">
                                            <option value="">اختر المصدر...</option>
                                            <?php
                                            $stmt = $pdo->prepare("SELECT staff_id, CONCAT(fname, ' ', sname, ' ', lname, ' ', tname) AS full_name FROM staffs ORDER BY full_name ASC");
                                            $res = $stmt->execute();
                                            while ($res = $stmt->fetch()) {
                                              echo "<option value='$res[staff_id]'>$res[full_name]</option>";
                                            }
                                            ?>
                                          </select>
                                          <?= error('sender_id') ?>
                                        </div>

                                        <div class="col-12">
                                          <button type="submit" name="search" class="btn btn-primary">
                                            <i class="fa-solid fa-search me-1"></i>بحث السندات
                                          </button>
                                        </div>
                                      </div>
                                    </form>
                                  </div>
                                </div>
                              </div>

                              <?php


                              if (!isset($_POST['search'])) {

                                try {
                                  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                                  // عدد النتائج الكلي
                                  $countStmt = $pdo->prepare("
      SELECT COUNT(DISTINCT expenses.id) AS total 
      FROM requests 
      INNER JOIN expenses ON requests.expenses_id = expenses.id
      WHERE expenses.fyear = YEAR(CURDATE()) 
        AND expenses.created_at IS NOT NULL 
        AND expenses.created_at != '0000-00-00 00:00:00'
    ");
                                  $countStmt->execute();
                                  $number_of_results = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

                                  if ($number_of_results > 0) {

                                    $results_per_page = 300;
                                    $number_of_pages = ceil($number_of_results / $results_per_page);
                                    $page = isset($_GET['pid']) ? (int) $_GET['pid'] : 1;
                                    $this_page_first_result = ($page - 1) * $results_per_page;

                                    // الاستعلام الفعلي للبيانات
                                    $stmt = $pdo->prepare("
        SELECT 
          expenses.id AS expid, expenses.fyear AS fy, expenses.fmonth, expenses.beneficiary_type,
          expenses.itemid, expenses.beneficiary_id, expenses.money_expensed, expenses.computer_id,
          expenses.reason, expenses.note, expenses.created_at, expenses.created_by, expenses.is_completed, 
          requests.id AS rid, requests.sender_id 
        FROM expenses 
        INNER JOIN requests ON requests.expenses_id = expenses.id
        WHERE expenses.fyear = YEAR(CURDATE()) 
          AND expenses.created_at IS NOT NULL 
          AND expenses.created_at != '0000-00-00 00:00:00'
        GROUP BY expenses.id
        ORDER BY expenses.id DESC
        LIMIT :start, :limit
      ");

                                    $stmt->bindValue(':start', $this_page_first_result, PDO::PARAM_INT);
                                    $stmt->bindValue(':limit', $results_per_page, PDO::PARAM_INT);
                                    $stmt->execute();

                                    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                              ?>

                                    <div class='container mb-2'>
                                      <a href='bonds.php?do=ViewSentBonds' class='btn btn-outline-primary btn-sm me-1'>بحث</a>
                                      <a href='bonds.php?do=PrintSentBonds' class='btn btn-outline-info btn-sm me-1'>طباعة</a>
                                    </div>

                                    <div class="container">
                                      <div class="card shadow-sm mb-4">
                                        <div class="card-header bg-primary text-white">
                                          <div class="d-flex justify-content-between align-items-center">
                                            <h5 class="card-title mb-0">
                                              <i class="fa-solid fa-file-export me-2"></i>
                                              السندات المطبوعة للتدقيق للسنة المالية [ <?= $data[0]['fy'] ?> ]
                                            </h5>
                                            <div>
                                              <a href='bonds.php?do=ViewSentBonds' class='btn btn-light btn-sm me-1'>
                                                <i class="fa-solid fa-search me-1"></i>بحث
                                              </a>
                                              <a href='bonds.php?do=PrintSentBonds' class='btn btn-light btn-sm'>
                                                <i class="fa-solid fa-print me-1"></i>طباعة
                                              </a>
                                            </div>
                                          </div>
                                        </div>
                                        <div class="card-body p-0">
                                          <div class="table-responsive">
                                            <table class="table table-hover table-striped mb-0 text-center align-middle">
                                              <thead class="bg-light">
                                                <tr>
                                                  <th class="py-3">م</th>
                                                  <th class="py-3">رقم السند</th>
                                                  <th class="py-3">عدد التصدير</th>
                                                  <th class="py-3">تواريخ التصدير</th>
                                                  <th class="py-3">قام بالتصدير</th>
                                                  <th class="py-3">المستفيد</th>
                                                  <th class="py-3">البند</th>
                                                  <th class="py-3">المبلغ</th>
                                                  <th class="py-3">بيان السند</th>
                                                  <th class="py-3">العملية</th>
                                                </tr>
                                              </thead> <?php foreach ($data as $i => $arr): ?>
                                                <tr class='bonds'>
                                                  <td><?= $i + 1 ?></td>
                                                  <td><?= $arr['expid'] ?></td>
                                                  <td><?= getCountSent($pdo, $arr['expid']) ?></td>
                                                  <td><?= getDatesSent($pdo, $arr['expid']) ?></td>
                                                  <td><?= getBondSender($pdo, $arr['expid'], $arr['rid']) ?></td>
                                                  <td><?= getBenificiary($pdo, $arr['beneficiary_id']) ?></td>
                                                  <td><?= $arr['reason'] ?></td>
                                                  <td><?= $arr['money_expensed'] ?></td>
                                                  <td><?= $arr['note'] ?></td>
                                                  <td>
                                                    <a class='btn btn-info btn-sm' href='expenses.php?do=ViewExpense&id=<?= $arr['expid'] ?>&fyear=<?= $arr['fy'] ?>' title='عرض'>
                                                      <i class='fa fa-eye'></i>
                                                    </a>

                                                    <?php if ($arr['created_by'] == $_SESSION['username']): ?>
                                                      <!-- <a class='btn btn-secondary btn-sm' href='bonds.php?do=SendBond&id=<?= $arr['expid'] ?>&fyear=<?= $arr['fy'] ?>' title='تصدير السند للتدقيق'> -->
                                                      <!-- <i class='fa fa-plus ms-2'></i> -->
                                                      <!-- </a> -->
                                                    <?php endif; ?>
                                                  </td>
                                                </tr>
                                              <?php endforeach; ?>

                                            </table>
                                          </div>

                                          <ul class='pagination justify-content-center mb-3'>
                                            <li class='page-item'><a href='bonds.php?do=ViewSentBonds&pid=1' class='page-link'>السابق</a></li>

                                            <?php for ($i = 1; $i <= $number_of_pages; $i++): ?>
                                              <li class='page-item <?= ($i == $page) ? 'active' : '' ?>'>
                                                <a class='page-link' href='bonds.php?do=ViewSentBonds&pid=<?= $i ?>'><?= $i ?></a>
                                              </li>
                                            <?php endfor; ?>

                                            <li class='page-item'><a href='bonds.php?do=ViewSentBonds&pid=<?= $number_of_pages ?>' class='page-link'>التالي</a></li>
                                          </ul>
                                        </div>

                                  <?php
                                  } else {
                                    echo "<div class='container'><div class='alert alert-danger'>لا توجد سندات مطبوعة </div>
        <a href='bonds.php?do=SendBonds' class='btn btn-primary btn-sm'><i class='fa-solid fa-plus me-1'></i>طباعة سندات</a></div>";
                                  }
                                } catch (PDOException $e) {
                                  echo "<div class='container alert alert-danger'>حدث خطأ أثناء تنفيذ الاستعلام: " . $e->getMessage() . "</div>";
                                }
                              }
                            } elseif ($do == "DeletePrintedBond") {

                              echo "<div class='container'>";

                              echo "<h2 class='special-heading'>السندات المالية </h2>";

                              include 'includes/bonds_nav.php';

                              echo "</div>";





                              // Validate url

                              $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

                              $fyear = isset($_GET['fyear']) ? intval($_GET['fyear']) : 0;

                              //if id is less than or equal to 0
                              if ($id <= 0) {
                                // Handle invalid or missing ID

                                echo "<div class='container mt-3'>";
                                echo "<div class='alert alert-danger'>رقم السند غير موجود</div>";
                                echo "<div class='alert alert-info'>سيتم تحويلك للصفحة السابقة</div>";
                                echo "</div>";

                                header("refresh:5; url=bonds.php?do=ViewSentBonds");

                                exit;
                              }


                              $sql = " DELETE FROM";
                            } elseif ($do == "SendBond") {

                              if ($_SERVER['REQUEST_METHOD'] == 'POST') {

                                $expid  = clearInput($_POST['expid']);
                                $fyear  = clearInput($_POST['fyear']);
                                $money   = clearInput($_POST['money']);
                                $date   = date("Y-m-d");
                                $sender = $_SESSION['username'];

                                $formErrors = [];

                                if (empty($expid)) {

                                  $formErrors['expid']['error1'] = 'رقم السند غير موجود';
                                }

                                if (empty($fyear)) {

                                  $formErrors['fyear']['error1'] = 'السنة المالية غير موجودة';
                                }

                                if (empty($money)) {

                                  $formErrors['money']['error1'] = 'يجب إدخال المبلغ المصروف للسند';
                                }


                                if (!empty($money)) {

                                  if (!is_numeric($money)) {

                                    $formErrors['money']['error2'] = 'المبلغ يقبل بيانات رقمية فقط';
                                  }
                                }


                                if (!empty($money) && $money <= 0) {

                                  $formErrors['money']['error3'] = 'المبلغ يجب أن يكون أكبر من صفر';
                                }

                                $sql = " SELECT money_expensed FROM expenses WHERE id = :id AND fyear = :fyear AND money_expensed = :moneyExpensed";
                                $stmt = $pdo->prepare($sql);
                                $stmt->bindParam(":id", $expid);
                                $stmt->bindParam(":fyear", $fyear);
                                $stmt->bindParam(":moneyExpensed", $money);
                                $stmt->execute();
                                $rows = $stmt->fetch();


                                if (!empty($money) && $rows['money_expensed'] != $money) {

                                  $formErrors['money']['error4'] = 'المبلغ غير مطابق للمبلغ المعتمد للسند';
                                }


                                $sql = " SELECT created_by FROM expenses WHERE id = :id AND fyear = :fyear";
                                $stmt = $pdo->prepare($sql);
                                $stmt->bindParam(":id", $expid);
                                $stmt->bindParam(":fyear", $fyear);
                                $stmt->execute();
                                $rows = $stmt->fetch();

                                if ($rows['created_by'] != $_SESSION['username']) {

                                  $formErrors['label']['error1'] = 'لا يمكنك تصدير هذا السند لإنك غير معتمد له';
                                }

                                // التحقق من أن هذا السند لا يمكن تصدير أكثر من 5 مرات

                                $sql = " SELECT COUNT(expenses_id) AS count FROM requests WHERE expenses_id = :expid AND fyear = :fyear";
                                $stmt = $pdo->prepare($sql);
                                $stmt->bindParam(":expid", $expid);
                                $stmt->bindParam(":fyear", $fyear);
                                $stmt->execute();
                                $rows = $stmt->fetch();

                                if ($rows['count'] == 5) {

                                  $formErrors['money']['error5'] = 'لا يمكن تصدر السند لأكثر من 5 مرات';
                                }



                                if (empty($formErrors)) {


                                  $sql = " INSERT INTO requests (expenses_id , fyear , sender_id , date_sent ) VALUES (:expid , :fyear , :sender_id , :date_sent ) ";

                                  $stmt = $pdo->prepare($sql);

                                  $stmt->bindParam(":expid", $expid);
                                  $stmt->bindParam(":fyear", $fyear);
                                  $stmt->bindParam(":sender_id", $sender);
                                  $stmt->bindParam(":date_sent", $date);
                                  $stmt->execute();
                                  $count = $stmt->rowCount();


                                  if ($count > 0) {

                                    $_SESSION['success'] = '<p class="alert alert-success">تم تصدير السند رقم ' . $expid . ' للتدقيق </p>';

                                    header('Location: bonds.php?do=SendBond');
                                    exit;
                                  } else {

                                    $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم تصدير السند</p>';

                                    header('Location: bonds.php?do=SendBond');
                                    exit;
                                  }
                                }
                              }

                              echo "<div class='container'>";

                              echo "<h2 class='special-heading'>السندات المالية </h2>";

                              echo "<div class='mb-3 mb-heading' >";

                              echo "<a href='bonds.php?do=Bonds' class='btn btn-success btn-sm me-1'>السندات المصروفة</a>";
                              echo "<a href='bonds.php?do=EmptyBonds' class='btn btn-danger btn-sm me-1'>السندات الفارغة</a>";
                              echo "<a href='bonds.php?do=ViewSentBonds' class='btn btn-secondary btn-sm me-1'>السندات المطبوعة</a>";

                              echo "<a href='bonds.php?do=MyBookedBonds' class='btn btn-warning btn-sm me-1'>سنداتي المحجوزة</a>";
                              echo "<a href='bonds.php?do=AddBonds' class='btn btn-primary btn-sm me-1'>إضافة سندات</a>";
                              echo "<a href='bonds.php?do=BookBonds' class='btn btn-info btn-sm me-1' style='background-color:#ec837d; color:white;'>حجز سندات</a>";


                              echo "</div>";


                              $id =   isset($_GET['id']) ? intval($_GET['id']) : 0;

                              $fyear = isset($_GET['fyear']) ? intval($_GET['fyear']) : 0;

                                  ?>

                                  <div class="container mt-3">

                                    <h4 class="text-center py-2">تصدير السند رقم [ <span class='text-danger'><?= $id ?> </span>] للتدقيق</h4>
                                    <?php
                                    if (isset($_SESSION['success'])) {

                                      echo $_SESSION['success'];

                                      unset($_SESSION['success']);

                                      header("refresh:3; url=bonds.php?do=ViewSentBonds");
                                    }

                                    if (isset($_SESSION['warning'])) {

                                      echo $_SESSION['warning'];

                                      unset($_SESSION['warning']);

                                      header("refresh:3; url=bonds.php?do=ViewSentBonds");
                                    }

                                    ?>

                                    <?= error('label') ?>
                                    <form action="" method="post" style="padding: 40px; background-color:#b4d1e9; border-radius:10px;" class=" mx-auto">
                                      <!-- Hidden Input -->
                                      <input type="hidden" name="expid" value="<?= $id ?>">
                                      <input type="hidden" name="fyear" value="<?= $fyear ?>">
                                      <?= error('expid') ?>
                                      <?= error('fyear') ?>

                                      <div class="row">

                                        <label for="" class="form-label col-sm-2">المبلغ : </label>
                                        <div class="mb-3 col-sm-8">
                                          <input type="text" name="money" class="form-control" value="<?= old('money') ?>" placeholder="تأكيد المبلغ المصروف للسند">
                                          <?= error('money') ?>
                                        </div>

                                        <div class="mb-3 col-sm-1">
                                          <button type="submit" class="btn btn-primary">إرسال</button>
                                        </div>

                                      </div>
                                    </form>
                                  </div>

                                <?php

                                // Send Multiple Bonds

                              } elseif ($do == "SendBonds") {

                                if ($_SERVER['REQUEST_METHOD'] == 'POST') {

                                  $year = clearInput($_POST['year']);
                                  $from_bond = clearInput($_POST['from_bond']);
                                  $to_bond = clearInput($_POST['to_bond']);

                                  $date = date("Y-m-d");
                                  $sender = $_SESSION['username'];

                                  $formErrors = [];

                                  if (empty($from_bond)) {
                                    $formErrors['from_bond']['error1'] = 'يجب إدخال بداية السند';
                                  }

                                  if (empty($to_bond)) {
                                    $formErrors['to_bond']['error1'] = 'يجب إدخال نهاية السند';
                                  }

                                  if (!empty($from_bond) && !is_numeric($from_bond)) {
                                    $formErrors['from_bond']['error2'] = 'بداية السند يقبل بيانات رقمية فقط';
                                  }

                                  if (!empty($to_bond) && !is_numeric($to_bond)) {
                                    $formErrors['to_bond']['error2'] = 'نهاية السند يقبل بيانات رقمية فقط';
                                  }

                                  if (!empty($from_bond) && $from_bond <= 0) {
                                    $formErrors['from_bond']['error3'] = 'بداية السند يجب أن يكون أكبر من صفر';
                                  }

                                  if (!empty($to_bond) && $to_bond <= 0) {
                                    $formErrors['to_bond']['error3'] = 'بداية السند يجب أن يكون أكبر من صفر';
                                  }

                                  if (empty($formErrors)) {
                                    $sql = "SELECT * FROM expenses WHERE id BETWEEN :startBond AND :endBond AND created_at IS NOT NULL AND created_by = :username AND fyear = :fyear";
                                    $stmt = $pdo->prepare($sql);
                                    $stmt->bindParam(":startBond", $from_bond);
                                    $stmt->bindParam(":endBond", $to_bond);
                                    $stmt->bindParam(":username", $_SESSION['username']);
                                    $stmt->bindParam(":fyear", $year);

                                    $stmt->execute();
                                    $count = $stmt->rowCount();

                                    if ($count > 0) {
                                      $affectedRows = 0;
                                      $arrayOfBonds = [];

                                      while ($row = $stmt->fetch()) {
                                        $expid = $row['id'];
                                        $sender_id = $sender;
                                        $date_sent = $date;
                                        $arrayOfBonds[] = $row['id'];

                                        $sql_insert = " INSERT INTO requests (expenses_id, fyear, sender_id, date_sent) VALUES (:expid, :fyear, :sender_id, :date_sent)";
                                        $stmt_insert = $pdo->prepare($sql_insert);
                                        $stmt_insert->bindParam(":expid", $expid);
                                        $stmt_insert->bindParam(":fyear", $year);
                                        $stmt_insert->bindParam(":sender_id", $sender_id);
                                        $stmt_insert->bindParam(":date_sent", $date_sent);
                                        $stmt_insert->execute();
                                        $affectedRows += $stmt_insert->rowCount();
                                      }

                                      if ($affectedRows > 0) {
                                        $implodedArray = implode(" | ", $arrayOfBonds);
                                        $_SESSION['success'] = '<p class="alert alert-success"> تم تصدير السندات : <span class="text-primary">  [ </span> <span class="text-danger"> ' . $implodedArray  . '</span>  <span class="text-primary">] </span>  للتدقيق للسنة المالية <strong class="text-danger"> [ ' . $year . ' ] </strong> </p>';
                                        header('Location: bonds.php?do=SendBonds');
                                        exit;
                                      } else {
                                        $_SESSION['warning'] = '<p class="alert alert-warning">حذث خطأ أثناء تصدير السندات</p>';
                                        header('Location: bonds.php?do=SendBonds');
                                        exit;
                                      }
                                    }
                                  }
                                }

                                echo "<div class='container'>";
                                echo "<h2 class='special-heading'>السندات المالية </h2>";
                                include 'includes/bonds_nav.php';
                                echo "</div>";

                                ?>


                                  <div class="container mt-3">

                                    <h4 class="text-center py-1">تصدير مجموعة سندات للتدقيق</h4>
                                    <?php
                                    if (isset($_SESSION['success'])) {

                                      echo $_SESSION['success'];

                                      unset($_SESSION['success']);

                                      header("refresh:5; url=bonds.php?do=ViewSentBonds");
                                    }

                                    if (isset($_SESSION['warning'])) {

                                      echo $_SESSION['warning'];

                                      unset($_SESSION['warning']);

                                      header("refresh:5; url=bonds.php?do=ViewSentBonds");
                                    }

                                    ?>

                                    <?php
                                    // Get the current year and the previous year
                                    $currentYear = date('Y');
                                    $previousYear = $currentYear - 1;

                                    // Check if it's January of the current year
                                    if (date('m') == '01') {
                                      // If it's January, show both the current and the previous year
                                      $years = [$previousYear, $currentYear];
                                    } else {
                                      // Otherwise, show only the current year
                                      $years = [$currentYear];
                                    }
                                    ?>




                                    <div class="card shadow-sm mb-4">
                                      <div class="card-header bg-primary text-white fw-bold">
                                        <h5 class="card-title mb-0">
                                          <i class="fa-solid fa-paper-plane me-2"></i>
                                          تصدير مجموعة سندات للتدقيق
                                        </h5>
                                      </div>
                                      <div class="card-body">
                                        <form action="<?php $_SERVER['PHP_SELF']; ?>" method="POST">
                                          <div class="row g-4">
                                            <!-- Year selection -->
                                            <div class="col-md-12">
                                              <label class="form-label fw-bold">
                                                <i class="fa-solid fa-calendar me-1"></i>
                                                السنة المالية
                                              </label>
                                              <select name="year" class="form-select">
                                                <?php foreach ($years as $year): ?>
                                                  <option value="<?php echo $year; ?>"
                                                    <?php echo ($year == $currentYear || old('year') == $year) ? ' selected' : ''; ?>>
                                                    <?php echo $year; ?>
                                                  </option>
                                                <?php endforeach; ?>
                                              </select>
                                              <?= error('year') ?>
                                            </div>

                                            <!-- Bond range -->
                                            <div class="col-md-6">
                                              <label class="form-label fw-bold">
                                                <i class="fa-solid fa-arrow-right me-1"></i>
                                                من السند
                                              </label>
                                              <input type="text" name="from_bond" id="from_bond"
                                                class="form-control" placeholder="أدخل رقم بداية السند"
                                                value="<?php echo old('from_bond'); ?>">
                                              <?= error('from_bond') ?>
                                            </div>

                                            <div class="col-md-6">
                                              <label class="form-label fw-bold">
                                                <i class="fa-solid fa-arrow-left me-1"></i>
                                                إلى السند
                                              </label>
                                              <input type="text" name="to_bond" id="to_bond"
                                                class="form-control" placeholder="أدخل رقم نهاية السند"
                                                value="<?php echo old('to_bond'); ?>">
                                              <?= error('to_bond') ?>
                                            </div>

                                            <!-- Submit button -->
                                            <div class="col-12 text-end">
                                              <button type="submit" class="btn btn-primary">
                                                <i class="fa-solid fa-paper-plane me-1"></i>
                                                تصدير السندات
                                              </button>
                                            </div>
                                          </div>
                                        </form>
                                      </div>
                                    </div>
                                  </div>

                                <?php

                              } elseif ($do == "PrintSentBonds") {

                                echo "<div class='container mt-4'>";

                                // Page header with user info
                                echo '<div class="card shadow-sm mb-4">';
                                echo '<div class="card-body">';
                                echo '<div class="d-flex justify-content-between align-items-center">';
                                echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
                                echo '<div class="d-flex align-items-center">';
                                echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
                                echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
                                echo '</div>';
                                echo '</div>';
                                echo '</div>';
                                echo '</div>';

                                include 'includes/bonds_nav.php';

                                echo "</div>";

                                ?>

                                  <div class="container">
                                    <div class="card shadow-sm mb-4">
                                      <div class="card-header bg-primary text-white fw-bold">
                                        <h5 class="card-title mb-0">
                                          <i class="fa-solid fa-search me-2"></i>بحث السندات للطباعة
                                        </h5>
                                      </div>
                                      <div class="card-body">
                                        <form action="" method="POST">
                                          <div class="row g-3">
                                            <div class="col-md-3">
                                              <label class="form-label fw-bold">
                                                <i class="fa-solid fa-calendar me-1"></i>السنة المالية
                                              </label>
                                              <select name="year" class="form-select" id="year">
                                                <?php
                                                for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                                                  echo "<option value=$x";
                                                  if (isset($_POST['year']) && $x == $_POST['year'] && $_POST['year'] != " ") {
                                                    echo " selected";
                                                  }
                                                  echo ">$x</option>";
                                                }
                                                ?>
                                              </select>
                                              <?php error('year') ?>
                                            </div>

                                            <div class="col-md-3">
                                              <label class="form-label fw-bold">
                                                <i class="fa-solid fa-arrow-right me-1"></i>من السند
                                              </label>
                                              <input type="text" name="from_bond" class="form-control"
                                                placeholder="أدخل رقم بداية السند"
                                                autocomplete="off" value="<?= old('from_bond') ?>">
                                              <?= error('from_bond') ?>
                                            </div>

                                            <div class="col-md-3">
                                              <label class="form-label fw-bold">
                                                <i class="fa-solid fa-arrow-left me-1"></i>إلى السند
                                              </label>
                                              <input type="text" name="to_bond" class="form-control"
                                                placeholder="أدخل رقم نهاية السند"
                                                autocomplete="off" value="<?= old('to_bond') ?>">
                                              <?= error('to_bond') ?>
                                            </div>

                                            <div class="col-md-3">
                                              <label class="form-label fw-bold">
                                                <i class="fa-solid fa-calendar-day me-1"></i>التاريخ
                                              </label>
                                              <input type="text" name="date_sent" id="date_sent"
                                                class="form-control" placeholder="اختر التاريخ"
                                                value="<?= old('date_sent') ?>">
                                              <?= error('date_sent') ?>
                                            </div>

                                            <div class="col-12">
                                              <button type="submit" name="search" class="btn btn-primary">
                                                <i class="fa-solid fa-search me-1"></i>بحث السندات
                                              </button>
                                            </div>
                                          </div>
                                        </form>
                                      </div>
                                    </div>
                                  </div>

                                  <?php

                                  if (!isset($_POST['search'])) {

                                    $stmt = $pdo->prepare(" SELECT expenses.id AS expid,
                                                                      expenses.money_expensed,
                                                                      expenses.note,
                                                                      MAX(requests.date_sent) AS last_date_sent
                                                                      FROM requests
                                                                      INNER JOIN expenses ON requests.expenses_id = expenses.id
                                                                      WHERE expenses.fyear = YEAR(CURDATE()) AND expenses.created_at IS NOT NULL
                                                                      GROUP BY expenses.id, expenses.money_expensed, expenses.note
                                                                      ORDER BY last_date_sent DESC ;");


                                    // $stmt = $pdo->prepare(" SELECT expenses.id AS expid,
                                    //                         expenses.money_expensed,
                                    //                         expenses.note,
                                    //                         SUM(money_expensed) AS money_expensed,
                                    //                         MAX(requests.date_sent) AS last_date_sent
                                    //                         FROM requests
                                    //                         INNER JOIN expenses ON requests.expenses_id = expenses.id
                                    //                         WHERE expenses.fyear = YEAR(CURDATE()) AND expenses.created_at IS NOT NULL
                                    //                         GROUP BY expenses.note
                                    //                         ORDER BY last_date_sent DESC ;");
                                    $stmt->execute();
                                    $count = $stmt->rowCount();

                                    if ($count > 0) {

                                      echo "<div class='container mb-1'>";
                                      echo "<a href='bonds.php?do=ViewSentBonds' class='btn btn-outline-primary btn-sm me-1'>بحث</a>";
                                      echo "<a href='bonds.php?do=PrintSentBonds' class='btn btn-outline-info  btn-sm me-1'>طباعة</a>";
                                      echo "</div>";

                                  ?>

                                      <div class="container">
                                        <div class="card shadow-sm">
                                          <div class="card-header bg-primary text-white fw-bold">
                                            <div class="d-flex justify-content-between align-items-center">
                                              <h5 class="mb-0">السندات المطلوب طباعتها</h5>
                                              <button class="btn btn-light btn-sm" id="export_button" onclick="exportPrintedBonds()">
                                                <i class="fa-solid fa-file-excel me-1"></i>
                                                تصدير إكسل
                                              </button>
                                            </div>
                                          </div>
                                          <div class="card-body p-0">
                                            <div class="printable table-responsive" id="printable">
                                              <table class="table table-hover table-striped mb-0 align-middle text-center">
                                                <thead>
                                                  <tr>
                                                    <th colspan="7" class="text-center py-3 bg-light">
                                                      <h5 class="mb-0">كشف تسليم سندات لدائرة التدقيق الداخلي للسنة المالية <?= date('Y') ?></h5>
                                                    </th>
                                                  </tr>
                                                  <tr class="bg-primary text-white">
                                                    <th class="py-3">م</th>
                                                    <th class="py-3">بيان السند</th>
                                                    <th class="py-3">رقم السند</th>
                                                    <th class="py-3">المبلغ</th>
                                                    <th class="py-3">تاريخ السند</th>
                                                    <th class="py-3">التوقيع بالإستلام</th>
                                                    <th class="py-3">ملاحظات</th>
                                                  </tr>
                                                </thead> <?php
                                                          $i = 1;
                                                          while ($arr = $stmt->fetch()) {

                                                            echo "<tr class='bonds'>";

                                                            echo "<td style='vertical-align:middle;'>$i</td>";

                                                            echo "<td  style='width: 400px; vertical-align:middle;'>" . str_replace(",", " + ", $arr['note']) . "</td>";

                                                            echo "<td  style='vertical-align:middle;'> $arr[expid] </td>";

                                                            echo "<td  style='width: 150px; vertical-align:middle;'>$arr[money_expensed] </td>";

                                                            echo "<td style='max-width:450px; vertical-align:middle;'>" . printGoodDate($arr['last_date_sent']) . "</td>";

                                                            echo "<td style='width:140px; vertical-align:middle;'></td>";

                                                            echo "<td style='width:140px; vertical-align:middle;'></td>";


                                                            echo "</tr>";

                                                            $i++;
                                                          }

                                                          echo "</table>";
                                                          echo "</div>";
                                                          echo "</div>";

                                                          echo "</div>";
                                                        } else {

                                                          echo "<div class='container'>";

                                                          echo "<div class='alert alert-danger'>لا توجد سندات مطبوعة </div>";

                                                          echo "</div>";
                                                        }
                                                      } else {

                                                        $year = clearInput($_POST['year']);
                                                        $from_bond = clearInput($_POST['from_bond']);
                                                        $to_bond = clearInput($_POST['to_bond']);
                                                        $date_sent = clearInput($_POST['date_sent']);

                                                        $sql = " SELECT expenses.id AS expid,
                                                    expenses.money_expensed,
                                                    expenses.note,
                                                    MAX(requests.date_sent) AS last_date_sent
                                                    FROM requests
                                                    INNER JOIN expenses ON requests.expenses_id = expenses.id WHERE 1 ";


                                                        if (!empty($_POST['year'])) {

                                                          $sql .= " AND expenses.fyear = :fyear AND created_at IS NOT NULL ";
                                                        }



                                                        if (!empty($_POST['from_bond']) && !empty($_POST['to_bond'])) {
                                                          $sql .= " AND expenses.id BETWEEN :from_bond AND :to_bond AND created_at IS NOT NULL ";
                                                        }


                                                        if (!empty($_POST['date_sent'])) {

                                                          $sql .= " AND requests.date_sent = :date_sent AND created_at IS NOT NULL ";
                                                        }

                                                        $sql .= " GROUP BY expenses.id, expenses.money_expensed, expenses.note
                                                              ORDER BY last_date_sent DESC ";

                                                        $stmt = $pdo->prepare($sql);

                                                        if (!empty($_POST['year'])) {

                                                          $stmt->bindParam(":fyear", $year);
                                                        }

                                                        if (!empty($_POST['from_bond']) && !empty($_POST['to_bond'])) {
                                                          $stmt->bindParam(":from_bond", $from_bond);
                                                          $stmt->bindParam(":to_bond", $to_bond);
                                                        }


                                                        if (!empty($_POST['date_sent'])) {

                                                          $stmt->bindParam(":date_sent", $date_sent);
                                                        }



                                                        $stmt->execute();
                                                        $count = $stmt->rowCount();


                                                        if ($count > 0) {

                                                          echo "<div class='container mb-1'>";
                                                          echo "<a href='bonds.php?do=ViewSentBonds' class='btn btn-outline-primary btn-sm me-1'>بحث</a>";
                                                          echo "<a href='bonds.php?do=PrintSentBonds' class='btn btn-outline-info  btn-sm me-1'>طباعة</a>";
                                                          echo "</div>";

                                                          ?>

                                                <div class="container">
                                                  <div class="card shadow-sm">
                                                    <div class="card-header  bg-primary text-white fw-bold">
                                                      <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                          <a href='bonds.php?do=ViewSentBonds' class='btn btn-primary btn-sm me-1'>
                                                            <i class="fa-solid fa-search me-1"></i>بحث
                                                          </a>
                                                          <a href='bonds.php?do=PrintSentBonds' class='btn btn-info btn-sm'>
                                                            <i class="fa-solid fa-print me-1"></i>طباعة
                                                          </a>
                                                        </div>
                                                        <button class="btn btn-success btn-sm" id="export_button" onclick="exportPrintedBonds()">
                                                          <i class="fa-solid fa-file-excel me-1"></i>تصدير إكسل
                                                        </button>
                                                      </div>
                                                    </div>
                                                    <div class="card-body p-0">
                                                      <div class="table-responsive printable" id="printable">
                                                        <table class="table table-hover table-striped mb-0 align-middle text-center">
                                                          <thead>
                                                            <tr>
                                                              <th colspan="7" class="text-center py-3 bg-light">
                                                                <h5 class="mb-0">كشف تسليم سندات لدائرة التدقيق الداخلي للسنة المالية <?= $_POST['year'] ?></h5>
                                                              </th>
                                                            </tr>
                                                            <tr class="bg-primary text-white">
                                                              <th class="py-3">م</th>
                                                              <th class="py-3">بيان السند</th>
                                                              <th class="py-3">رقم السند</th>
                                                              <th class="py-3">المبلغ</th>
                                                              <th class="py-3">تاريخ السند</th>
                                                              <th class="py-3">التوقيع بالإستلام</th>
                                                              <th class="py-3">ملاحظات</th>
                                                            </tr>
                                                          </thead>

                                                  <?php
                                                          $i = 1;
                                                          while ($arr = $stmt->fetch()) {

                                                            echo "<tr class='bonds'>";

                                                            echo "<td style='vertical-align:middle;'>$i</td>";

                                                            echo "<td  style='width: 400px; vertical-align:middle;'>" . str_replace(",", " + ", $arr['note']) . "</td>";

                                                            echo "<td  style='vertical-align:middle;'> $arr[expid] </td>";

                                                            echo "<td  style='width: 150px; vertical-align:middle;'>$arr[money_expensed] </td>";

                                                            echo "<td style='max-width:450px; vertical-align:middle;'>" . printGoodDate($arr['last_date_sent']) . "</td>";

                                                            echo "<td style='width:140px; vertical-align:middle;'></td>";

                                                            echo "<td style='width:140px; vertical-align:middle;'></td>";


                                                            echo "</tr>";



                                                            echo "</tr>";

                                                            $i++;
                                                          }

                                                          echo "</table>";
                                                          echo "</div>";
                                                          echo "</div>";

                                                          echo "</div>";
                                                        } else {

                                                          echo "<div class='container'>";

                                                          echo "<div class='alert alert-danger'>لا توجد نتائج تطابق بحثك </div>";

                                                          echo "</div>";
                                                        }
                                                      }
                                                    }


                                                    include "includes/footer.php";
                                                  } else {
                                                    header("location: index.php");
                                                  }


                                                  ob_end_flush();
                                                  ?>