<?php


ob_start();

session_start();

if (isset($_SESSION['username']) && isset($_SESSION['expenses'])) {

  include "includes/header.php";
  include "includes/navbar.php";
  include "includes/dbconnect.php";
  include "includes/functions.php";

  error_reporting(0);

  $do = isset($_GET['do']) ? $_GET['do'] : 'Manage';


  if ($do == "Bonds") {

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

?>
    <form action="" method="POST" style="background-color: #c9e7eb; padding: 15px 10px 10px 15px; margin-bottom: 10px; ">
      <div class="row">
        <label for="" class='col-sm-1'>السنة المالية</label>
        <div class="col-sm-2">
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
        <label for="" class="form-label col-sm-2 mb-3" style='width: 7.7%'>رقم السند :</label>
        <div class="col-sm-2">
          <input type="text" name="bond" class="form-control" autocomplete="off" value="<?= old('bond') ?>">
          <?= error('bond') ?>
        </div>

        <label for="" class="form-label col-sm-3 mb-" style='width: 7.7%'> المستفيد :</label>
        <div class="col-sm-2">
          <input type="text" name="bname" class="form-control" autocomplete="off" value="<?= old('bname') ?>">
          <?= error('bname') ?>
        </div>

        <div class="col-sm-3">
          <input type="submit" name="search" class="btn btn-primary" value="بحث">
        </div>

      </div>
    </form>

    <?php

    if (isset($_SESSION['success'])) {

      echo $_SESSION['success'];

      unset($_SESSION['success']);

      header("refresh:3; url=bonds.php?do=Bonds");
    }

    if (isset($_SESSION['warning'])) {

      echo $_SESSION['warning'];

      unset($_SESSION['warning']);

      header("refresh:3; url=bonds.php?do=Bonds");
    }


    ?>

    <?php

    if (!isset($_POST['search'])) {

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

          ?>

          <a href="Bonds.php?do=AddBonds" class="btn btn-primary btn-sm mb-1"><i class="fa-solid fa-plus me-1"></i>إضافة سندات</a>

          <h4 class="text-center py-2 text-white" style="font-size: 18px; background-color: #ac8a48;">السندات المصروفة</h4>
          <div class="table-responsive">
            <table class="table-bordered table table-hover table-striped users-table text-center ">
              <tr style="background-color: #E1CEC3; vertical-align:middle;">
                <th>م</th>
                <th>رقم السند</th>
                <!-- <th>رقم الحاسب</th> -->
                <th>تاريخ الإعداد</th>
                <th>المستفيد</th>
                <th>البند</th>
                <th>المبلغ</th>
                <th>بيان السند</th>
                <th>قام بالإعتماد</th>
                <!-- <th>الموظف المعتمد</th> -->
                <!-- <th>الحالة</th> -->
                <th>العملية</th>
              </tr>

              <?php
              $i = 1;
              while ($arr = $stmt->fetch()) {

                echo "<tr class='bonds'>";
                echo "<td style=' vertical-align:middle;'>$i</td>";

                echo "<td style='max-width: 200px; vertical-align:middle;'>$arr[id]</td>";
                // echo "<td  style='width: 200px;'>$arr[computer_id]</td>";

                echo "<td  style='max-width: 200px; vertical-align:middle;'>" . print_my_date($arr['created_at']) . "</td>";
                echo "<td  style='max-width: 200px; vertical-align:middle;'>" . getBenificiary($pdo, $arr['beneficiary_id']) . "</td>";

                echo "<td style='max-width: 450px; max-width:450px; vertical-align:middle;'> $arr[reason] </td>";
                echo "<td style='max-width:140px; vertical-align:middle;'> $arr[money_expensed]</td>";

                echo "<td style='max-width:140px; vertical-align:middle;'> $arr[note]</td>";


                echo "<td style='max-width: 200px; vertical-align:middle;'>" . staff_name($pdo, $arr['created_by'], "created") . "</td>";


                // if ($arr['is_completed'] == 1 && $arr['beneficiary_type'] == 1) {

                //   echo "<td class='text-light' style='width:100px; background-color: #66C4BF; vertical-align:middle;'> مكتمل </td>";
                // } elseif ($arr['is_completed'] == 1 && $arr['beneficiary_type'] != 1) {

                //   echo "<td class='text-light' style='width:100px; background-color: #a578ab; vertical-align:middle;'> مكتمل </td>";
                // } else {

                //   echo "<td>  </td>";
                // }

                echo "<td style='max-width:400px; width:150px; vertical-align:middle;'>";


                echo "<a  class='btn btn-info btn-sm' href='expenses.php?do=ViewExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='عرض'><i class='fa fa-eye ms-2'> &nbsp;</i></a>";

                if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {

                  echo "<a  class='btn btn-primary btn-sm' href='expenses.php?do=Expense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='صرف'><i class='fa fa-plus ms-2'> &nbsp;</i></a>";
                }

                if ($arr['created_at'] !== NULL) {

                  echo "<a class='btn btn-success btn-sm' href='expenses.php?do=EditRealExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تعديل'><i class='fa fa-edit ms-2'>&nbsp;</i></a>";
                }

                if ($arr['created_by'] == $_SESSION['username']) {

                  echo "<a  class='btn btn-secondary btn-sm' href='bonds.php?do=SendBond&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تصدير السند للتدقيق'><i class='fa fa-plus ms-2'> &nbsp;</i></a>";

                  echo "<a class='btn btn-danger btn-sm confirm' href='expenses.php?do=EmptyExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تفربغ السند من البيانات'><i class='fa fa-trash ms-2'>&nbsp;</i></a>";
                }

                echo "</td>";

                echo "</tr>";

                $i++;
              }

              echo "</table>";
              echo "</div>";


              // The bottom Pagination 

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


                <h4 class="text-center py-2 text-white" style="font-size: 18px; background-color: #ac8a48;">السندات المصروفة</h4>

                <div class="table-responsive">
                  <table class="table-bordered table-striped text-center users-table">

                    <tr style="background-color: #E1CEC3; vertical-align:middle;">
                      <th>م</th>
                      <th>رقم السند</th>
                      <!-- <th>رقم الحاسب</th> -->
                      <th>تاريخ الإعداد</th>
                      <th>المستفيد</th>
                      <th>البند</th>
                      <th>المبلغ</th>
                      <th>بيان السند</th>
                      <th>قام بالإعتماد</th>
                      <!-- <th>الموظف المعتمد</th> -->
                      <!-- <th>الحالة</th> -->
                      <th>العملية</th>
                    </tr>
                <?php

                $i = 1;
                while ($arr = $stmt->fetch()) {

                  echo "<tr class='bonds'>";
                  echo "<td style=' vertical-align:middle;'>$i</td>";

                  echo "<td  style='max-width: 200px;'>$arr[id]</td>";
                  // echo "<td  style='width: 200px;'>$arr[computer_id]</td>";

                  echo "<td  style='max-width: 200px;'>" . print_my_date($arr['created_at']) . "</td>";
                  echo "<td  style='max-width: 200px;'>" . getBenificiary($pdo, $arr['beneficiary_id']) . "</td>";

                  echo "<td style='max-width: 450px; max-width:450px;'> $arr[reason] </td>";
                  echo "<td style='max-width:140px;'> $arr[money_expensed]</td>";

                  echo "<td style='max-width:140px;'> $arr[note]</td>";


                  echo "<td style='max-width: 200px;'>" . staff_name($pdo, $arr['created_by'], "created") . "</td>";

                  // echo "<td style='width: 200px;'>". staff_name($pdo , $arr['created_by']) ."</td>";

                  // if ($arr['is_completed'] == 1 && $arr['beneficiary_type'] == 1) {

                  //   echo "<td class='text-light' style='width:100px; background-color: #2b9585; vertical-align:middle;'> مكتمل </td>";
                  // } elseif ($arr['is_completed'] == 1 && $arr['beneficiary_type'] != 1) {

                  //   echo "<td class='text-light' style='width:100px; background-color: #a578ab; vertical-align:middle;'> مكتمل </td>";
                  // } else {

                  //   echo "<td>  </td>";
                  // }



                  echo "<td style='max-width:400px;  width:150px; vertical-align:middle;'>";


                  echo "<a  class='btn btn-info btn-sm' href='expenses.php?do=ViewExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='عرض'><i class='fa fa-eye ms-2'> &nbsp;</i></a>";

                  if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {

                    echo "<a  class='btn btn-primary btn-sm' href='expenses.php?do=Expense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='صرف'><i class='fa fa-plus ms-2'> &nbsp;</i></a>";
                  }

                  if ($arr['created_at'] !== NULL) {

                    echo "<a class='btn btn-success btn-sm' href='expenses.php?do=EditRealExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تعديل'><i class='fa fa-edit ms-2'>&nbsp;</i></a>";
                  }

                  if ($arr['created_by'] == $_SESSION['username']) {

                    echo "<a  class='btn btn-secondary btn-sm' href='bonds.php?do=SendBond&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تصدير السند للتدقيق'><i class='fa fa-plus ms-2'> &nbsp;</i></a>";

                    echo "<a class='btn btn-danger btn-sm confirm' href='expenses.php?do=EmptyExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تفربغ السند من البيانات'><i class='fa fa-trash ms-2'>&nbsp;</i></a>";
                  }

                  echo "</td>";

                  echo "</tr>";
                }

                echo "</table>";
                echo "</div>";
                echo "</div>";
              } else {

                echo '<div class="container">';
                echo '<div class="alert alert-danger ">لا توجد نتائج تطابق بحثك</div>';
                echo '</div>';
              }
            }
          } elseif ($do == "BookedBonds") {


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


                ?>

              <?php
            } elseif ($do == "BookBonds") {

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


              ?>


                <div class="container">

                  <?php
                  $current_year = date('Y');
                  $stmt = $pdo->prepare("SELECT * FROM expenses WHERE created_at IS NULL AND is_booked = 0 AND fyear = :fyear");
                  $stmt->bindParam(":fyear", $current_year);
                  $stmt->execute();
                  $rows = $stmt->fetchAll();
                  $count = $stmt->rowCount();
                  ?>

                  <div id="details" class="shadow-lg" style="height: auto; width: 100%; background-color: #f5f5f5; margin-bottom: 20px; border-radius: 15px; padding: 30px;">
                    <h5 class="text-center mb-4 text-dark" style="font-weight: bold;">حجز سندات للسنة المالية: <?= $current_year ?></h5>

                    <table class="table table-bordered text-center table-striped table-hover">
                      <thead class="bg-info text-white">
                        <tr>
                          <th>السنة المالية</th>
                          <th id="financial_year"><?= date('Y') ?></th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr style="vertical-align: middle;">
                          <th class="bg-light">السندات المتوفرة للحجز</th>
                          <td class="fw-bold"><?= $count ?></td>
                        </tr>
                        <tr>
                          <th class="bg-light">رقم السندات</th>
                          <td>
                            <?php
                            if ($count > 0) {
                              // Display the IDs of available documents with badges
                              foreach ($rows as $row):
                                echo "<span class='badge bg-success mx-1'>" . $row['id'] . "</span>";
                              endforeach;
                            } else {
                              echo "<span class='text-muted'>لا توجد سندات متاحة</span>";
                            }
                            ?>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>




                </div>

                <?php

                if ($_SERVER['REQUEST_METHOD'] == "POST") {

                  $year = intval(clearInput($_POST['year']));
                  $from = intval(clearInput($_POST['from']));
                  $to = intval(clearInput($_POST['to']));

                  $formErrors = array();

                  if (empty($year)) {

                    $formErrors['year']['error1'] = 'يجب إختيار السنة المالية';
                  }

                  if (empty($from)) {

                    $formErrors['from']['error1'] = 'يجب إدخال بداية السند المطلوب حجزه';
                  }

                  if (!empty($from)) {

                    $sql = " SELECT id FROM expenses WHERE fyear = :fyear AND id = :xfrom";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(":fyear", $year);
                    $stmt->bindParam(":xfrom", $from);

                    $stmt->execute();
                    $count = $stmt->rowCount();


                    if ($count == 0) {

                      $formErrors['from']['error2'] = 'رقم بداية السند المدخل غير موجود في قاعدة البيانات';
                    }


                    if ($from <= 0) {

                      $formErrors['from']['error4'] = 'بداية السند لا يقبل القيم أقل من أو يساوي صفر';
                    }


                    $sql = " SELECT is_booked FROM expenses WHERE fyear = :fyear AND id = :xfrom";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(":fyear", $year);
                    $stmt->bindParam(":xfrom", $from);
                    $stmt->execute();
                    $count = $stmt->rowCount();
                    $rows = $stmt->fetch();

                    if ($rows['is_booked'] == 1) {

                      $formErrors['from']['error5'] = 'رقم بداية السند ' . $from . ' محجوز ';
                    }
                  }


                  $sql = " SELECT created_at FROM expenses WHERE fyear =  :fyear AND id = :xfrom ";
                  $stmt = $pdo->prepare($sql);
                  $stmt->bindParam(":fyear", $year);
                  $stmt->bindParam(":xfrom", $from);
                  $stmt->execute();
                  $res = $stmt->fetch();

                  if ($res['created_at']) {

                    $formErrors['from']['error6'] = 'لا يمكن حجز سند مصروف سابقا';
                  }



                  /****************************************************************************************************************** */

                  if (empty($to)) {

                    $formErrors['to']['error1'] = 'يجب إدخال نهاية السند المطلوب حجزه';
                  }

                  if (!empty($to)) {

                    $sql = " SELECT id FROM expenses WHERE fyear = :fyear  AND id = :xto";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(":fyear", $year);
                    $stmt->bindParam(":xto", $to);
                    $stmt->execute();
                    $count = $stmt->rowCount();


                    if ($count == 0) {

                      $formErrors['to']['error2'] = 'رقم نهاية السند المدخل غير موجود في قاعدة البيانات';
                    }



                    if ($to <= 0) {

                      $formErrors['to']['error4'] = ' نهاية السند لا يقبل القيم أقل من أو يساوي صفر';
                    }


                    $sql = " SELECT is_booked FROM expenses WHERE fyear = :fyear AND id = :xto";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(":fyear", $year);
                    $stmt->bindParam(":xto", $to);
                    $stmt->execute();
                    $count = $stmt->rowCount();
                    $rows = $stmt->fetch();

                    if ($rows['is_booked'] == 1) {

                      $formErrors['to']['error5'] = 'رقم نهاية السند ' . $to . ' محجوز ';
                    }
                  }


                  $sql = " SELECT created_at FROM expenses WHERE fyear = :fyear AND id = :xto";
                  $stmt = $pdo->prepare($sql);
                  $stmt->bindParam(":fyear", $year);
                  $stmt->bindParam(":xto", $to);
                  $stmt->execute();
                  $res = $stmt->fetch();

                  if ($res['created_at']) {

                    $formErrors['to']['error6'] = 'لا يمكن حجز سند مصروف سابقا';
                  }



                  // Get The total records want to be updated

                  if (empty($formErrors)) {

                    for ($i = $from; $i < $to + 1; $i++) {

                      $sql = " UPDATE expenses SET is_booked = 1 , booked_by = :booked WHERE id = :id AND fyear = :fyear ";
                      $stmt = $pdo->prepare($sql);
                      $stmt->bindParam(":fyear", $year);
                      $stmt->bindParam(":booked", $_SESSION['username']);
                      $stmt->bindParam(":id", $i);
                      $stmt->execute();
                    }


                    if ($stmt->rowCount() > 0) {
                      // Set a success message in the session variable.
                      $_SESSION['success'] = '<p class="alert alert-success">لقد قمت بحجز ' . $to + 1 - $from . ' سندات </p>';

                      // Redirect to the users.php page.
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
                if (date('m') == '01') {
                  // If it's January, show both the current and the previous year
                  $years = [$previousYear, $currentYear];
                } else {
                  // Otherwise, show only the current year
                  $years = [$currentYear];
                }
                ?>

                <form action="<?php $_SERVER['PHP_SELF']; ?>" method="POST" class="p-4 rounded-3  shadow-sm border border-light" style="background-color: #d5cdcd40; margin-top:40px;">
                  <!-- Year selection row -->
                  <div class="row mb-4">
                    <label for="year" class="col-sm-2 col-form-label text-center">السنة المالية	:</label>
                    <div class="col-sm-4">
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

                  <!-- From and To inputs row -->
                  <div class="row mb-4">
                    <label for="from" class="col-sm-2 col-form-label text-center">من السند:</label>
                    <div class="col-sm-4">
                      <input type="text" name="from" id="from" class="form-control" value="<?php echo old('from'); ?>">
                      <?= error('from') ?>
                    </div>

                    <label for="to" class="col-sm-2 col-form-label text-center">إلى السند:</label>
                    <div class="col-sm-4">
                      <input type="text" name="to" id="to" class="form-control" value="<?php echo old('to'); ?>">
                      <?= error('to') ?>
                    </div>
                  </div>

                  <!-- Submit button row -->
                  <div class="row mb-4">
                    <div class="col-sm-10"></div>
                    <div class="col-sm-2">
                      <input type="submit" class="btn btn-primary w-100" value="حجز">
                    </div>
                  </div>
                </form>


              <?php

            } elseif ($do == "AddBonds") {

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

              ?>

                <div class="container">
                  <h5 class="text-center py-2">إضافة سندات</h5>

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

                      // check if count of total bonds greater than 3000

                      $sql = " SELECT COUNT(*) AS count FROM expenses WHERE fyear = :fyear";
                      $stmt = $pdo->prepare($sql);
                      $stmt->bindParam(":fyear", $year);
                      $stmt->execute();
                      $rows = $stmt->fetch();
                      $count = $rows['count'];

                      if ($count == 3000) {

                        $formErrors['numbers']['error4'] = 'تم تجاوز عدد السندات للعام المالي ' . $year;
                      }
                    }


                    //   if(! empty($numbers)) {

                    //     // check if count of total bonds that are not created greater than 10

                    //     $sql = " SELECT COUNT(*) AS count2 FROM expenses WHERE fyear = :fyear AND created_at IS NULL";
                    //     $stmt = $pdo->prepare($sql);
                    //     $stmt->bindParam(":fyear", $year);
                    //     $stmt->execute();
                    //     $rows = $stmt->fetch();
                    //     $count2 = $rows['count2'];

                    //     if($count2 >= 10){

                    //       $formErrors['numbers']['error5'] = ' لا يمكن إضافة سندات جديدة لوجود أكثر من 10 سندات غير مصروفة';
                    //     }
                    //  }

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

                          $_SESSION['success'] = '<p class="alert alert-success">تم إضافة ' . $numbers . ' سند للعام المالي ' . $year . '</p>';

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

                          $_SESSION['success'] = '<p class="alert alert-success">تم إضافة ' . $numbers . '  سند للعام المالي '  . $year . '</p>';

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

                    header("refresh:3;  expenses.php?do=Bonds");
                  }
                  ?>
                  <form action="<?php $_SERVER['PHP_SELF'] ?>" method="POST" class="container mt-5 p-4 rounded-3 shadow-sm" style="background-color: #e9f2fa;">
                    <div class="mb-4">
                      <label for="year" class="form-label">السنة المالية :</label>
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

                    <div class="mb-4">
                      <label for="numbers" class="form-label">عدد السندات :</label>
                      <input type="text" name="numbers" id="numbers" class="form-control" value="<?php old('numbers') ?>">
                      <?= error('numbers') ?>
                    </div>

                    <div class="d-grid gap-2">
                      <input type="submit" class="btn btn-primary" value="إضافة">
                    </div>
                  </form>

                <?php

              } elseif ($do == "EmptyBonds") {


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


                ?>
                  <form action="" method="POST" style="background-color: #c9e7eb; padding: 15px 10px 10px 15px; margin-bottom: 10px; ">
                    <div class="row">
                      <label for="" class='col-sm-1'>السنة المالية</label>
                      <div class="col-sm-2">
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
                      <label for="" class="form-label col-sm-2 mb-3" style='width: 7.7%'>رقم السند :</label>
                      <div class="col-sm-2">
                        <input type="text" name="bond" class="form-control" autocomplete="off" value="<?= old('bond') ?>">
                        <?= error('bond') ?>
                      </div>

                      <div class="col-sm-3">
                        <input type="submit" name="search" class="btn btn-primary" value="بحث">
                      </div>

                    </div>
                  </form>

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


                  ?>

                  <?php

                  if (!isset($_POST['search'])) {

                    $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NULL");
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

                      $sql = " SELECT * FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NULL LIMIT " . $this_page_first_result . ',' . $results_per_page . "  ";
                      $stmt = $pdo->prepare($sql);
                      $stmt->execute();
                      $count = $stmt->rowCount();

                  ?>
                      <div class="container">

                        <?php

                        if ($count > 0) {

                          //display the links to the pages
                          echo "<ul class='pagination justify-content-center mb-3'>";

                          echo "<li class='page-item'><a href='bonds.php?do=EmptyBonds&pid=1' class='page-link'>السابق</a></li>";

                          for ($i = 1; $i <= $number_of_pages; $i++) {

                            if (isset($_GET['pid']) && $_GET['pid'] == $i) {

                              $c = 'active';
                            } else {

                              $c = "";
                            }

                            echo "<li class='page-item $c'><a  class='page-link' href='bonds.php?do=EmptyBonds&pid=" . $i . "'>" . $i . "</a></li>";
                          }
                          echo "<li  class='page-item' ><a href='bonds.php?do=EmptyBonds&pid=" . ($i - 1) . "' class='page-link'>التالي</a></li>";


                          echo "</ul>";
                          echo "</div>";
                        }

                        ?>

                        <a href="Bonds.php?do=AddBonds" class="btn btn-primary btn-sm mb-1"><i class='fa-solid fa-plus me-1'></i>إضافة سندات</a>

                        <h4 class="text-center bg-danger py-2 text-white" style="font-size: 18px;">السندات الفارغة</h4>

                        <div class="table-responsive">
                          <table class="table-bordered table-striped text-center users-table">
                            <tr>
                              <th>رقم السند</th>
                              <th>قام بالحجز</th>
                              <th>العملية</th>
                            </tr>

                            <?php

                            while ($arr = $stmt->fetch()) {

                              echo "<tr>";

                              echo "<td  style='width: 200px;'>$arr[id]</td>";

                              echo "<td style='width: 200px;'>" . staff_name($pdo, $arr['booked_by'], "booked") . "</td>";

                              echo "<td style='width:400px'>";

                              if ($arr['created_at'] != NULL) {

                                echo "<a  class='btn btn-info btn-sm' href='expenses.php?do=ViewExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='عرض'><i class='fa fa-eye ms-2'> &nbsp;</i></a>";
                              }

                              if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {

                                echo "<a  class='btn btn-primary btn-sm' href='expenses.php?do=Expense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='صرف'><i class='fa fa-plus ms-2'> &nbsp;</i></a>";
                              }

                              if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] != NULL) {

                                echo "<a class='btn btn-success btn-sm' href='expenses.php?do=EditRealExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تعديل'><i class='fa fa-edit ms-2'>&nbsp;</i></a>";
                              }

                              if ($_SESSION['role'] == 1 && $arr['created_at'] != NULL) {

                                echo "<a class='btn btn-danger btn-sm confirm' href='expenses.php?do=EmptyExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تفربغ السند من البيانات'EmptyExpense><i class='fa fa-trash ms-2'>&nbsp;</i></a>";
                              }

                              echo "</td>";

                              echo "</tr>";
                            }

                            echo "</table>";
                            echo "</div>";


                            // The bottom Pagination 

                            $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE fyear = year(CURDATE() AND created_at IS NULL)");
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

                              $sql = " SELECT * FROM expenses  WHERE fyear = year(CURDATE()) AND created_at IS NULL LIMIT " . $this_page_first_result . ',' . $results_per_page . "  ";
                              $stmt = $pdo->prepare($sql);
                              $stmt->execute();
                              $count = $stmt->rowCount();

                            ?>
                              <div class="container mt-3">

                              <?php

                              if ($count > 0) {

                                //display the links to the pages
                                echo "<ul class='pagination justify-content-center mb-3'>";

                                echo "<li class='page-item'><a href='bonds.php?do=EmptyBonds&pid=1' class='page-link'>السابق</a></li>";

                                for ($i = 1; $i <= $number_of_pages; $i++) {

                                  if (isset($_GET['pid']) && $_GET['pid'] == $i) {

                                    $c = 'active';
                                  } else {

                                    $c = "";
                                  }

                                  echo "<li class='page-item $c'><a  class='page-link' href='bonds.php?do=EmptyBonds&pid=" . $i . "'>" . $i . "</a></li>";
                                }
                                echo "<li  class='page-item' ><a href='bonds.php?do=EmptyBonds&pid=" . ($i - 1) . "' class='page-link'>التالي</a></li>";


                                echo "</ul>";
                                echo "</div>";
                              }
                            }
                          } else {

                            echo "<div class='alert alert-danger'>لا توجد سندات فارغة</div>";
                            echo "<a href='Bonds.php?do=AddBonds' class='btn btn-primary btn-sm mb-1'><i class='fa-solid fa-plus me-1'></i>إضافة سندات</a>";
                          }
                        } else {

                          $bond = clearInput($_POST['bond']);
                          $year = clearInput($_POST['year']);

                          $sql = " SELECT * FROM expenses WHERE 1 AND created_at IS NULL ";

                          if (!empty($_POST['year'])) {

                            $sql .= " AND fyear = :fyear ";
                          }

                          if (!empty($_POST['bond'])) {

                            $sql .= " AND id = :id ";
                          }

                          $stmt = $pdo->prepare($sql);


                          if (!empty($_POST['year'])) {

                            $stmt->bindParam(":fyear", $year);
                          }

                          if (!empty($_POST['bond'])) {

                            $stmt->bindParam(":id", $bond);
                          }

                          $stmt->execute();
                          $count = $stmt->rowCount();

                          if ($count > 0) { ?>

                              <h4 class="text-center bg-danger py-2 text-white" style="font-size: 18px;">السندات الفارغة</h4>

                              <div class="table-responsive">
                                <table class="table-bordered table-striped text-center users-table">
                                  <tr>
                                    <th>رقم السند</th>
                                    <th>قام بالحجز</th>
                                    <th>العملية</th>
                                  </tr>

                              <?php

                              while ($arr = $stmt->fetch()) {

                                echo "<tr>";

                                echo "<td  style='width: 200px;'>$arr[id]</td>";

                                echo "<td style='width: 200px;'>" . staff_name($pdo, $arr['booked_by'], "booked") . "</td>";

                                echo "<td style='width:400px'>";

                                if ($arr['created_at'] != NULL) {

                                  echo "<a  class='btn btn-info btn-sm' href='expenses.php?do=ViewExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='عرض'><i class='fa fa-eye ms-2'> &nbsp;</i></a>";
                                }

                                if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] == NULL) {

                                  echo "<a  class='btn btn-primary btn-sm' href='expenses.php?do=Expense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='صرف'><i class='fa fa-plus ms-2'> &nbsp;</i></a>";
                                }

                                if ($arr['booked_by'] == $_SESSION['username'] && $arr['created_at'] != NULL) {

                                  echo "<a class='btn btn-success btn-sm' href='expenses.php?do=EditRealExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تعديل'><i class='fa fa-edit ms-2'>&nbsp;</i></a>";
                                }

                                if ($_SESSION['role'] == 1 && $arr['created_at'] != NULL) {

                                  echo "<a class='btn btn-danger btn-sm confirm' href='expenses.php?do=EmptyExpense&id=" . $arr['id'] . "&fyear=" . $arr['fyear'] . "' title='تفربغ السند من البيانات'EmptyExpense><i class='fa fa-trash ms-2'>&nbsp;</i></a>";
                                }

                                echo "</td>";

                                echo "</tr>";
                              }

                              echo "</table>";
                              echo "</div>";
                              echo "</div>";
                            } else {

                              echo '<div class="container">';
                              echo '<div class="alert alert-danger mt-5">لا توجد نتائج تطابق بحثك</div>';
                              echo '</div>';
                            }
                          }
                        } elseif ($do == "MyBookedBonds") {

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


                              ?>

                              <form action="" method="POST" style="background-color: #c9e7eb; padding: 15px 10px 10px 15px; margin-bottom: 10px; ">
                                <div class="row">
                                  <label for="" class='col-sm-1'>السنة المالية</label>
                                  <div class="col-sm-2">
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
                                  <label for="" class="form-label col-sm-2 mb-3" style='width: 7.7%'>رقم السند :</label>
                                  <div class="col-sm-2">
                                    <input type="text" name="bond" class="form-control" autocomplete="off" value="<?= old('bond') ?>">
                                    <?= error('bond') ?>
                                  </div>

                                  <div class="col-sm-3">
                                    <input type="submit" name="search" class="btn btn-primary" value="بحث">
                                  </div>

                                </div>
                              </form>

                              <?php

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


                              ?>

                              <?php

                              if (!isset($_POST['search'])) {
                                $stmt = $pdo->prepare("SELECT * FROM expenses WHERE fyear = YEAR(CURDATE()) AND created_at IS NULL AND is_booked = 1 AND booked_by = :staffid");
                                $stmt->bindParam(":staffid", $_SESSION['username']);
                                $stmt->execute();
                                $count = $stmt->rowCount();

                                if ($count > 0) {
                                  $results_per_page = 300;
                                  $number_of_results = $count;
                                  $number_of_pages = ceil($number_of_results / $results_per_page);

                                  $page = isset($_GET['pid']) ? $_GET['pid'] : 1;
                                  $this_page_first_result = ($page - 1) * $results_per_page;

                                  $sql = "SELECT * FROM expenses WHERE fyear = YEAR(CURDATE()) AND created_at IS NULL AND is_booked = 1 AND booked_by = :staffid LIMIT " . $this_page_first_result . ',' . $results_per_page;
                                  $stmt = $pdo->prepare($sql);
                                  $stmt->bindParam(":staffid", $_SESSION['username']);
                                  $stmt->execute();
                                  $count = $stmt->rowCount();

                                  echo "<div class='container'>";

                                  if ($count > 0) {
                                    echo "<ul class='pagination justify-content-center mb-3'>";
                                    echo "<li class='page-item'><a href='bonds.php?do=MyBookedBonds&pid=1' class='page-link'>السابق</a></li>";

                                    for ($i = 1; $i <= $number_of_pages; $i++) {
                                      $c = (isset($_GET['pid']) && $_GET['pid'] == $i) ? 'active' : '';
                                      echo "<li class='page-item $c'><a class='page-link' href='bonds.php?do=MyBookedBonds&pid=" . $i . "'>" . $i . "</a></li>";
                                    }

                                    echo "<li class='page-item'><a href='bonds.php?do=MyBookedBonds&pid=" . ($i - 1) . "' class='page-link'>التالي</a></li>";
                                    echo "</ul>";

                                    echo "</div>";

                                    if (isset($_SESSION['success'])) {

                                      echo $_SESSION['success'];

                                      unset($_SESSION['success']);

                                      header("refresh:3; url=bonds.php?do=MyBookedBonds");
                                    }

                                    echo "<h4 class='text-center bg-warning py-2' style='font-size: 18px;'>سنداتي المحجوزة</h4>";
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
                                  }
                                  echo "</div>";
                                } else {
                                  echo "<div class='alert alert-danger'>لا توجد لديك سندات محجوزة </div>";
                                }
                              } else {


                                $bond = clearInput($_POST['bond']);
                                $year = clearInput($_POST['year']);

                                $sql = " SELECT * FROM expenses WHERE 1 AND created_at IS NULL AND is_booked = 1 ";

                                if (!empty($_POST['year'])) {
                                  $sql .= " AND fyear = :fyear";
                                }

                                if (!empty($_POST['bond'])) {
                                  $sql .= " AND id = :id";
                                }

                                $sql .= " AND booked_by = :booked_by";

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

                                  if (isset($_SESSION['success'])) {

                                    echo $_SESSION['success'];

                                    unset($_SESSION['success']);

                                    header("refresh:3; url=bonds.php?do=MyBookedBonds");
                                  }

                                  echo "<h4 class='text-center bg-info py-2 text-white' style='font-size: 18px;'>سنداتي المحجوزة</h4>";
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
                                  echo "<div class='container'>";
                                  echo "<div class='alert alert-danger mt-5'>لا توجد نتائج تطابق بحثك</div>";
                                  echo "</div>";
                                }
                              }
                            } elseif ($do == "CancelBond") {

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

                                  $_SESSION['success'] = '<p class="alert alert-success"> تم التراجع عن حجز السند رقم : ' . $_GET['id'] . ' </p>';

                                  header("location: bonds.php?do=MyBookedBonds");
                                }
                              }
                            } elseif ($do == "ViewSentBonds") {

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

                              ?>

                              <form action="" method="POST" style="background-color: #c9e7eb; padding: 15px 10px 10px 15px; margin-bottom: 10px; ">
                                <div class="row">
                                  <label for="" class='col-sm-1'>السنة المالية</label>
                                  <div class="col-sm-2">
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
                                  <label for="" class="form-label col-sm-2 mb-3" style='width: 7.7%'>رقم السند :</label>
                                  <div class="col-sm-2">
                                    <input type="text" name="bond" class="form-control" autocomplete="off" value="<?= old('bond') ?>">
                                    <?= error('bond') ?>
                                  </div>

                                  <label for="" class="form-label col-sm-2 mb-" style='width: 7.7%'> المصدر :</label>
                                  <div class="col-sm-2">
                                    <select name="sender_id" id="sender_id" class="form-select">
                                      <option value=""><------إختيار------></option>
                                      <?php
                                      $stmt = $pdo->prepare(" SELECT staff_id , CONCAT(fname , ' ', sname , ' ' , lname , ' ', tname) AS full_name FROM staffs ORDER BY full_name ASC");
                                      $res = $stmt->execute();
                                      while ($res = $stmt->fetch()) {

                                        echo "<option value=$res[staff_id]> $res[full_name] </option>";
                                      }
                                      ?>
                                    </select>
                                    <?= error('sender_id') ?>
                                  </div>

                                  <div class="col-sm-3">
                                    <input type="submit" name="search" class="btn btn-primary" value="بحث">
                                  </div>
                                </div>
                              </form>
                              </div>

                              <?php

                              if (!isset($_POST['search'])) {

                                $stmt = $pdo->prepare(" SELECT expenses.id AS expid , expenses.fyear AS fy , expenses.fmonth , expenses.beneficiary_type ,
                                                          expenses.itemid , expenses.beneficiary_id , expenses.money_expensed , expenses.computer_id ,
                                                          expenses.reason , expenses.note , expenses.created_at , expenses.created_by, expenses.is_completed, requests.id AS rid , requests.sender_id 
                                                          FROM requests INNER JOIN expenses 
                                                          ON requests.expenses_id = expenses.id
                                                          WHERE expenses.fyear = year(CURDATE()) AND created_at IS NOT NULL GROUP BY expenses.id");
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

                                  $sql = $stmt = $pdo->prepare("SELECT expenses.id AS expid, expenses.fyear AS fy, expenses.fmonth, expenses.beneficiary_type,
                                                                  expenses.itemid, expenses.beneficiary_id, expenses.money_expensed, expenses.computer_id,
                                                                  expenses.reason, expenses.note, expenses.created_at, expenses.created_by, expenses.is_completed, requests.id AS rid , requests.sender_id 
                                                                  FROM expenses INNER JOIN requests 
                                                                  ON requests.expenses_id = expenses.id
                                                                  WHERE expenses.fyear = YEAR(CURDATE()) AND created_at IS NOT NULL
                                                                  GROUP BY expenses.id
                                                                  LIMIT " . $this_page_first_result . ',' . $results_per_page);

                                  $stmt->execute();
                                  $count = $stmt->rowCount();

                                  echo "<div class='container'>";
                                  echo "<a href='bonds.php?do=ViewSentBonds' class='btn btn-info btn-sm me-1'>بحث</a>";
                                  echo "<a href='bonds.php?do=PrintSentBonds' class='btn btn-secondary btn-sm me-1'>طباعة</a>";
                                  echo "<a href='bonds.php?do=SendBonds' class='btn btn-primary btn-sm '>تصدير سندات</a>";


                                  echo "</div>";

                                  //display the links to the pages
                                  echo "<ul class='pagination justify-content-center mb-3'>";

                                  echo "<li class='page-item'><a href='bonds.php?do=ViewSentBonds&pid=1' class='page-link'>السابق</a></li>";

                                  for ($i = 1; $i <= $number_of_pages; $i++) {

                                    if (isset($_GET['pid']) && $_GET['pid'] == $i) {

                                      $c = 'active';
                                    } else {

                                      $c = "";
                                    }

                                    echo "<li class='page-item $c'><a  class='page-link' href='bonds.php?do=ViewSentBonds&pid=" . $i . "'>" . $i . "</a></li>";
                                  }
                                  echo "<li  class='page-item' ><a href='bonds.php?do=ViewSentBonds&pid=" . ($i - 1) . "' class='page-link'>التالي</a></li>";

                                  echo "</ul>";


                              ?>

                                  <div class="container">
                                    <h4 class="text-center bg-secondary py-2 text-white" style="font-size: 18px;">السندات المطبوعة للتدقيق</h4>
                                    <div class="table-responsive">
                                      <table class="table-bordered table table-hover table-striped users-table text-center ">
                                        <tr>
                                          <th>م</th>
                                          <th>رقم السند</th>
                                          <th>عدد التصدير</th>
                                          <th>تواريخ التصدير</th>
                                          <th>قام بالتصدير</th>
                                          <th>المستفيد</th>
                                          <th>البند</th>
                                          <th>المبلغ</th>
                                          <th>بيان السند</th>
                                          <!-- <th>الحالة</th> -->
                                          <th>العملية</th>
                                        </tr>

                                        <?php
                                        $i = 1;

                                        while ($arr = $stmt->fetch()) {

                                          echo "<tr class='bonds'>";
                                          echo "<td  style='vertical-align:middle;'> $i </td>";
                                          echo "<td  style='width: 200px; vertical-align:middle;'>$arr[expid]</td>";
                                          // echo "<td  style='width: 200px;'>$arr[computer_id]</td>";

                                          echo "<td  style='width: 200px; vertical-align:middle;'>" . getCountSent($pdo, $arr['expid']) . "</td>";


                                          echo "<td  style='width: 200px; vertical-align:middle;'>"  . getDatesSent($pdo, $arr['expid']) . "</td>";


                                          echo "<td style='width: 260px; vertical-align:middle;'>" . getBondSender($pdo, $arr['expid'], $arr['rid']) . "</td>";


                                          echo "<td  style='width: 200px; vertical-align:middle;'>" . getBenificiary($pdo, $arr['beneficiary_id']) . "</td>";

                                          echo "<td style='width: 450px; max-width:450px; vertical-align:middle;'> $arr[reason] </td>";
                                          echo "<td style='width:140px; vertical-align:middle;'> $arr[money_expensed]</td>";

                                          echo "<td style='width:140px; vertical-align:middle;'> $arr[note]</td>";


                                          // if ($arr['is_completed'] == 1 && $arr['beneficiary_type'] == 1) {

                                          //   echo "<td class='text-light' style='width:100px; background-color: #2b9585; vertical-align:middle;'> مكتمل </td>";
                                          // } elseif ($arr['is_completed'] == 1 && $arr['beneficiary_type'] != 1) {

                                          //   echo "<td class='text-light' style='width:100px; background-color: #a578ab; vertical-align:middle;'> مكتمل </td>";
                                          // } else {

                                          //   echo "<td>  </td>";
                                          // }

                                          echo "<td style='width:400px; vertical-align:middle;'>";


                                          echo "<a  class='btn btn-info btn-sm' href='expenses.php?do=ViewExpense&id=" . $arr['expid'] . "&fyear=" . $arr['fy'] . "' title='عرض'><i class='fa fa-eye ms-2'> &nbsp;</i></a>";


                                          if ($arr['created_by'] == $_SESSION['username']) {

                                            echo "<a  class='btn btn-secondary btn-sm' href='bonds.php?do=SendBond&id=" . $arr['expid'] . "&fyear=" . $arr['fy'] . "' title='تصدير السند للتدقيق'><i class='fa fa-plus ms-2'> &nbsp;</i></a>";
                                          }

                                          echo "</td>";

                                          echo "</tr>";

                                          $i++;
                                        }

                                        echo "</table>";
                                        echo "</div>";

                                        echo "<ul class='pagination justify-content-center mb-3'>";

                                        echo "<li class='page-item'><a href='bonds.php?do=ViewSentBonds&pid=1' class='page-link'>السابق</a></li>";

                                        for ($i = 1; $i <= $number_of_pages; $i++) {

                                          if (isset($_GET['pid']) && $_GET['pid'] == $i) {

                                            $c = 'active';
                                          } else {

                                            $c = "";
                                          }

                                          echo "<li class='page-item $c'><a  class='page-link' href='bonds.php?do=ViewSentBonds&pid=" . $i . "'>" . $i . "</a></li>";
                                        }
                                        echo "<li  class='page-item' ><a href='bonds.php?do=ViewSentBonds&pid=" . ($i - 1) . "' class='page-link'>التالي</a></li>";

                                        echo "</ul>";

                                        echo "</div>";
                                      } else {

                                        echo "<div class='container'>";

                                        echo "<div class='alert alert-danger'>لا توجد سندات مطبوعة </div>";

                                        echo "<a href='bonds.php?do=SendBonds' class='btn btn-primary btn-sm'><i class='fa-solid fa-plus me-1'></i>طباعة سندات</a>";

                                        echo "</div>";
                                      }
                                    } else {

                                      $year = clearInput($_POST['year']);
                                      $bond = clearInput($_POST['bond']);
                                      $sender_id = clearInput($_POST['sender_id']);


                                      $sql = " SELECT expenses.id AS expid , expenses.fyear AS fy , expenses.fmonth , expenses.beneficiary_type ,
                        expenses.itemid , expenses.beneficiary_id , expenses.money_expensed , expenses.computer_id ,
                        expenses.reason , expenses.note , expenses.created_at , expenses.created_by, expenses.is_completed, requests.sender_id , requests.id AS rid 
                        FROM requests INNER JOIN expenses 
                        ON requests.expenses_id = expenses.id
                        INNER JOIN staffs ON staffs.staff_id = requests.sender_id
                        WHERE 1 ";


                                      if (!empty($_POST['year'])) {

                                        $sql .= " AND expenses.fyear = :fyear AND created_at IS NOT NULL ";
                                      }

                                      if (!empty($_POST['bond'])) {

                                        $sql .= " AND expenses.id = :id AND created_at IS NOT NULL ";
                                      }

                                      if (!empty($_POST['sender_id'])) {

                                        $sql .= " AND requests.sender_id = :sender AND created_at IS NOT NULL ";
                                      }

                                      $sql .= " GROUP BY expenses.id ";

                                      $stmt = $pdo->prepare($sql);

                                      if (!empty($_POST['year'])) {

                                        $stmt->bindParam(":fyear", $year);
                                      }

                                      if (!empty($_POST['bond'])) {

                                        $stmt->bindParam(":id", $bond);
                                      }


                                      if (!empty($_POST['sender_id'])) {

                                        $stmt->bindParam(":sender", $sender_id);
                                      }




                                      $stmt->execute();
                                      $count = $stmt->rowCount();

                                      if ($count > 0) { ?>

                                        <div class="container">

                                          <div class='container mb-2'>
                                          <a href='bonds.php?do=ViewSentBonds' class='btn btn-info btn-sm me-1'>بحث</a>
                                          <a href='bonds.php?do=PrintSentBonds' class='btn btn-secondary btn-sm me-1'>طباعة</a>
                                          <a href='bonds.php?do=SendBonds' class='btn btn-primary btn-sm '>تصدير سندات</a>
                                          </div>


                                          <h4 class="text-center bg-secondary py-2 text-white" style="font-size: 18px;">السندات المطبوعة للتدقيق</h4>
                                          <div class="table-responsive">
                                            <table class="table-bordered table table-hover table-striped users-table text-center ">
                                              <tr>
                                                <th>م</th>
                                                <th>رقم السند</th>
                                                <th>عدد التصدير</th>
                                                <th>تواريخ التصدير</th>
                                                <th>قام بالتصدير</th>
                                                <th>المستفيد</th>
                                                <th>البند</th>
                                                <th>المبلغ</th>
                                                <th>بيان السند</th>
                                                <!-- <th>الحالة</th> -->
                                                <th>العملية</th>
                                              </tr>
                                          <?php
                                          $i = 1;
                                          while ($arr = $stmt->fetch()) {

                                            echo "<tr class='bonds'>";
                                            echo "<td  style='vertical-align:middle;'>$i</td>";

                                            echo "<td  style='width: 200px; vertical-align:middle;'>$arr[expid]</td>";
                                            // echo "<td  style='width: 200px;'>$arr[computer_id]</td>";

                                            echo "<td  style='width: 200px; vertical-align:middle;'>" . getCountSent($pdo, $arr['expid']) . "</td>";


                                            echo "<td  style='width: 200px; vertical-align:middle;'>" . getDatesSent($pdo, $arr['expid']) . "</td>";


                                            echo "<td style='width: 260px; vertical-align:middle;'>" . getBondSender($pdo, $arr['expid'], $arr['rid']) . "</td>";



                                            echo "<td  style='width: 200px; vertical-align:middle;'>" . getBenificiary($pdo, $arr['beneficiary_id']) . "</td>";

                                            echo "<td style='width: 450px; max-width:450px; vertical-align:middle;'> $arr[reason] </td>";
                                            echo "<td style='width:140px; vertical-align:middle;'> $arr[money_expensed]</td>";

                                            echo "<td style='width:140px; vertical-align:middle;'> $arr[note]</td>";


                                            // if ($arr['is_completed'] == 1 && $arr['beneficiary_type'] == 1) {

                                            //   echo "<td class='text-light' style='width:100px; background-color: #2b9585; vertical-align:middle;'> مكتمل </td>";
                                            // } elseif ($arr['is_completed'] == 1 && $arr['beneficiary_type'] != 1) {

                                            //   echo "<td class='text-light' style='width:100px; background-color: #a578ab; vertical-align:middle;'> مكتمل </td>";
                                            // } else {

                                            //   echo "<td>  </td>";
                                            // }

                                            echo "<td style='width:400px; vertical-align:middle;'>";


                                            echo "<a  class='btn btn-info btn-sm' href='expenses.php?do=ViewExpense&id=" . $arr['expid'] . "&fyear=" . $arr['fy'] . "' title='عرض'><i class='fa fa-eye ms-2'> &nbsp;</i></a>";


                                            if ($arr['created_by'] == $_SESSION['username']) {

                                              echo "<a  class='btn btn-secondary btn-sm' href='bonds.php?do=SendBond&id=" . $arr['expid'] . "&fyear=" . $arr['fy'] . "' title='تصدير السند للتدقيق'><i class='fa fa-plus ms-2'> &nbsp;</i></a>";
                                            }

                                            echo "</td>";

                                            echo "</tr>";
                                          }

                                          echo "</table>";
                                          echo "</div>";
                                        } else {

                                          echo '<div class="container">';
                                          echo '<div class="alert alert-danger ">لا توجد نتائج تطابق بحثك</div>';
                                          echo '</div>';
                                        }
                                      }
                                    } elseif ($do == "DeletePrintedBond") {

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
                                            $sql = "SELECT * FROM expenses WHERE id BETWEEN :startBond AND :endBond AND created_at IS NOT NULL AND created_by = :username AND fyear = YEAR(CURDATE())";
                                            $stmt = $pdo->prepare($sql);
                                            $stmt->bindParam(":startBond", $from_bond);
                                            $stmt->bindParam(":endBond", $to_bond);
                                            $stmt->bindParam(":username", $_SESSION['username']);
                                            $stmt->execute();
                                            $count = $stmt->rowCount();

                                            if ($count > 0) {
                                              $affectedRows = 0;
                                              $arrayOfBonds = [];

                                              while ($row = $stmt->fetch()) {
                                                $expid = $row['id'];
                                                $fyear = date('Y');
                                                $sender_id = $sender;
                                                $date_sent = $date;
                                                $arrayOfBonds[] = $row['id'];

                                                $sql_insert = "INSERT INTO requests (expenses_id, fyear, sender_id, date_sent) VALUES (:expid, :fyear, :sender_id, :date_sent)";
                                                $stmt_insert = $pdo->prepare($sql_insert);
                                                $stmt_insert->bindParam(":expid", $expid);
                                                $stmt_insert->bindParam(":fyear", $fyear);
                                                $stmt_insert->bindParam(":sender_id", $sender_id);
                                                $stmt_insert->bindParam(":date_sent", $date_sent);
                                                $stmt_insert->execute();
                                                $affectedRows += $stmt_insert->rowCount();
                                              }

                                              if ($affectedRows > 0) {
                                                $implodedArray = implode(" | ", $arrayOfBonds);
                                                $_SESSION['success'] = '<p class="alert alert-success"> تم تصدير السندات : <span class="text-primary">  [ </span> <span class="text-danger"> ' . $implodedArray  . '</span>  <span class="text-primary">] </span>  للتدقيق </p>';
                                                header('Location: bonds.php?do=SendBonds');
                                                exit;
                                              } else {
                                                $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم تصدير أي سند للتدقيق</p>';
                                                header('Location: bonds.php?do=SendBonds');
                                                exit;
                                              }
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

                                        ?>


                                          <div class="container mt-3">

                                            <h4 class="text-center py-2">تصدير مجموعة سندات للتدقيق</h4>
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
                                            <form action="" method="post" style="padding: 40px; background-color:#b4d1e9; border-radius:10px;" class=" mx-auto">
                                              <div class="row">
                                                <label for="" class="form-label col-sm-1">من السند : </label>
                                                <div class="mb-3 col-sm-4">
                                                  <input type="text" name="from_bond" class="form-control" placeholder="من بداية السند..." value="<?= old('from_bond') ?>">
                                                  <?= error('from_bond') ?>
                                                </div>

                                                <label for="" class="form-label col-sm-1">إلى السند : </label>
                                                <div class="mb-3 col-sm-4">
                                                  <input type="text" name="to_bond" class="form-control" placeholder="إلى نهاية السند..." value="<?= old('to_bond') ?>">
                                                  <?= error('to_bond') ?>
                                                </div>

                                                <div class="mb-3 col-sm-1">
                                                  <button type="submit" class="btn btn-primary">إرسال</button>
                                                </div>

                                              </div>
                                            </form>
                                          </div>

                                        <?php

                                      } elseif ($do == "PrintSentBonds") {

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

                                        ?>

                                          <form action="" method="POST" style="background-color: #c9e7eb; padding: 15px 10px 10px 15px; margin-bottom: 10px; ">
                                            <div class="row">
                                              <label for="" class='col-sm-1'>السنة المالية</label>
                                              <div class="col-sm-2">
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
                                              <label for="" class="form-label col-sm-2 mb-3" style='width: 7.7%'>رقم السند :</label>
                                              <div class="col-sm-2">
                                                <input type="text" name="bond" class="form-control" autocomplete="off" value="<?= old('bond') ?>">
                                                <?= error('bond') ?>
                                              </div>

                                              <label for="" class="form-label col-sm-2 mb-" style='width: 7.7%'> التاريخ :</label>
                                              <div class="col-sm-2">
                                                <input type="date" name="date_sent" id="" class="form-control">
                                                <?= error('date_sent') ?>
                                              </div>

                                              <div class="col-sm-3">
                                                <input type="submit" name="search" class="btn btn-primary" value="بحث">
                                              </div>
                                            </div>
                                          </form>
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
                                              echo "<a href='bonds.php?do=ViewSentBonds' class='btn btn-info btn-sm me-1'>بحث</a>";
                                              echo "<a href='bonds.php?do=PrintSentBonds' class='btn btn-secondary btn-sm me-1'>طباعة</a>";
                                              echo "<a href='bonds.php?do=SendBonds' class='btn btn-primary btn-sm '>تصدير سندات</a>";


                                              echo "</div>";

                                          ?>

                                              <div class="container">

                                                <button class="btn btn-primary btn-sm mb-1" id="export_button" onclick="exportPrintedBonds()">تصدير إكسل</button>

                                                <div class="printable" id="printable" style='min-height: 400px;'>

                                                  <div class="table-responsive">
                                                    <table class="table-bordered table table-hover table-striped users-table text-center ">
                                                      <tr>
                                                        <th colspan="7" class="text-center py-2 fs-15 text-decoration-underline">كشف تسليم سندات لدائرة التدقيق الداخلي للعام المالي <?= date("Y") ?></th>
                                                      </tr>
                                                      <tr style="background-color: #569baf;color: white;">
                                                        <th>م</th>
                                                        <th>بيان السند</th>
                                                        <th>رقم السند</th>
                                                        <th>المبلغ</th>
                                                        <th>تاريخ السند</th>
                                                        <th>التوقيع بالإستلام</th>
                                                        <th>ملاحظات</th>
                                                      </tr>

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
                                                    $bond = clearInput($_POST['bond']);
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

                                                    if (!empty($_POST['bond'])) {

                                                      $sql .= " AND expenses.id = :id AND created_at IS NOT NULL ";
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

                                                    if (!empty($_POST['bond'])) {

                                                      $stmt->bindParam(":id", $bond);
                                                    }


                                                    if (!empty($_POST['date_sent'])) {

                                                      $stmt->bindParam(":date_sent", $date_sent);
                                                    }



                                                    $stmt->execute();
                                                    $count = $stmt->rowCount();


                                                    if ($count > 0) {

                                                      echo "<div class='container mb-1'>";
                                                      echo "<a href='bonds.php?do=ViewSentBonds' class='btn btn-secondary btn-sm me-1'>بحث</a>";
                                                      echo "<a href='bonds.php?do=PrintSentBonds' class='btn btn-primary btn-sm '>طباعة</a>";

                                                      echo "</div>";

                                                      ?>

                                                      <div class="container">

                                                        <button class="btn btn-primary btn-sm mb-1" id="export_button" onclick="exportPrintedBonds()">تصدير إكسل</button>

                                                        <div class="printable" id="printable" style='min-height: 400px;'>

                                                          <div class="table-responsive">
                                                            <table class="table-bordered table table-hover table-striped users-table text-center ">
                                                              <tr>
                                                                <th colspan="7" class="text-center py-2 fs-15 text-decoration-underline">كشف تسليم سندات لدائرة التدقيق الداخلي للعام المالي <?= date("Y") ?></th>
                                                              </tr>
                                                              <tr style="background-color: #569baf;color: white;">
                                                                <th>م</th>
                                                                <th>بيان السند</th>
                                                                <th>رقم السند</th>
                                                                <th>المبلغ</th>
                                                                <th>تاريخ السند</th>
                                                                <th>التوقيع بالإستلام</th>
                                                                <th>ملاحظات</th>
                                                              </tr>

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