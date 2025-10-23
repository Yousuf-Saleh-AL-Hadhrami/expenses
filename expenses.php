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


  if ($do == "Expense") {
    // Header Card
    echo '<div class="container mt-4">';
    echo '<div class="card shadow-sm mb-4">';
    echo '<div class="card-body">';
    echo '<div class="d-flex justify-content-between align-items-center">';
    echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-money-bill-wave me-2"></i>صرف السندات</h3>';
    echo '<div class="d-flex align-items-center">';
    echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
    echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';

    if ($_SERVER['REQUEST_METHOD'] === "POST") {

      $formErrors = array();

      $id = clearInput($_POST['id']);
      $year  = clearInput($_POST['year']);
      $month = clearInput($_POST['month']);
      $btype = clearInput($_POST['bnumber']);
      $itemid = clearInput($_POST['itemid']);
      $bid = clearInput($_POST['bid']);
      $money = clearInput($_POST['money']);
      $computer_number = clearInput($_POST['computer_number']);
      $reason = clearInput($_POST['reason']);



      if ($reason == 1) {

        $sday   =   isset($_POST['sday']) && ! empty($_POST['sday']) ? clearInput($_POST['sday']) : NULL;
        $smonth =   isset($_POST['smonth']) && ! empty($_POST['smonth']) ? clearInput($_POST['smonth']) : NULL;
        $syear  =   isset($_POST['syear']) && ! empty($_POST['syear']) ? clearInput($_POST['syear']) : NULL;

        $eday   =   isset($_POST['eday']) && ! empty($_POST['eday']) ? clearInput($_POST['eday']) : NULL;
        $emonth =   isset($_POST['emonth']) && ! empty($_POST['emonth']) ? clearInput($_POST['emonth']) : NULL;
        $eyear  =   isset($_POST['eyear']) && ! empty($_POST['eyear']) ? clearInput($_POST['eyear']) : NULL;
      } else {

        $smonth =   isset($_POST['smonth']) && ! empty($_POST['smonth']) ? clearInput($_POST['smonth']) : NULL;
        $syear  =   isset($_POST['syear']) && ! empty($_POST['syear']) ? clearInput($_POST['syear']) : NULL;

        $emonth =   isset($_POST['emonth']) && ! empty($_POST['emonth']) ? clearInput($_POST['emonth']) : NULL;
        $eyear  =   isset($_POST['eyear']) && ! empty($_POST['eyear']) ? clearInput($_POST['eyear']) : NULL;
      }

      $reason = getReason($pdo, $itemid, $reason, $sday, $smonth, $syear, $eday, $emonth, $eyear);


      $note = clearInput(str_replace(",", " + ", $_POST['note']));

      if (empty($computer_number)) {

        $computer_number = NULL;
      }


      if (empty($year)) {

        $formErrors['year']['error1'] = 'يجب إختيار السنة المالية';
      }

      if (empty($month)) {

        $formErrors['month']['error1'] = 'يجب إختيار الشهر';
      }


      if (empty($btype) || $btype === " ") {

        $formErrors['bnumber']['error1'] = 'يجب إختيار نوع المستفيد';
      }


      if (empty($itemid) || $itemid == "no") {

        $formErrors['itemid']['error1'] = 'يجب إختيار البند ';
      }


      if (empty($bid) || $bid == "no") {

        $formErrors['bid']['error1'] = 'يجب إختيار المستفيد ';
      }





      if (empty($money)) {

        $formErrors['money']['error1'] = 'إدخال قيمة المبلغ المطلوب صرفه';
      }

      if (! empty($money) && ! is_numeric($money)) {

        $formErrors['money']['error2'] = 'المبلغ يجب أن يكون رقم ولا يقبل بيانات نصية';
      }

      if (! empty($money) && $money <= 0) {

        $formErrors['money']['error3'] = 'المبلغ المصروف يجب أن يكون أكبر من صفر ولا يقبل قيمة سالبة';
      }


      if (! empty($computer_number)) {

        if (! is_numeric($computer_number)) {

          $formErrors['computer_number']['error2'] = 'رقم الحاسب يجب أن يكون رقم ولا يقبل بيانات نصية';
        }

        if ($computer_number <= 0) {

          $formErrors['computer_number']['error3'] = 'رقم الحاسب يجب أن يكون أكبر من صفر ولا يقبل قيم سالبة';
        }

        if (! empty($computer_number)) {

          $sql = " SELECT COUNT(*) FROM expenses WHERE computer_id = :compnum AND fyear = :fyear";
          $stmt = $pdo->prepare($sql);
          $stmt->bindParam(":compnum", $computer_number);
          $stmt->bindParam(":fyear", $year);
          $stmt->execute();

          $row_count = $stmt->fetchColumn();

          if ($row_count > 0) {

            $formErrors['computer_number']['error4'] = 'رقم الحاسب المدخل ' . $computer_number . ' مسجل سابقا للسنة المالية ' . $year;
          }
        }
      }


      if (empty($reason)) {

        $formErrors['reason']['error1'] = 'يجب إختيار بيان السند';
      }

      if (empty($note)) {

        $formErrors['note']['error1'] = 'يجب إدخال بيان السند';
      }

      if (! empty($note)) {

        if (strlen($note) < 20) {

          $formErrors['note']['error2'] = 'بيان السند يجب أن لا يقل عن 20 حرف';
        }
      }


      if (empty($formErrors)) {

        $created_at = date("Y-m-d H:i:s");
        $created_by = $_SESSION['username'];

        $updated_at = NULL;
        $updated_by = NULL;

        $last_expensed = date("Y-m-d H:i:s");
        $is_completed = 1;

        $sender_id = $_SESSION['username'];

        $date_sent = date("Y-m-d");


        try {

          $sql = " UPDATE expenses SET fyear            = :fyear ,
                                   fmonth           = :fmonth ,
                                   beneficiary_type = :btype ,
                                   itemid           = :itemid ,
                                   beneficiary_id   = :bid ,
                                   money_expensed   = :money_expensed ,
                                   computer_id      = :computer_number ,
                                   sday             = :sday ,
                                   smonth           = :smonth ,
                                   syear            = :syear ,

                                   eday             = :eday ,
                                   emonth           = :emonth ,
                                   eyear            = :eyear ,

                                   reason           = :reason ,
                                   note             = :note ,

                                   created_at       = :created_at ,
                                   created_by       = :created_by ,

                                   updated_at       = :updated_at ,
                                   updated_by       = :updated_by , 

                                   last_expensed    = :last_expensed ,
                                   is_completed     = :iscompleted   

                                   WHERE fyear = :fyear AND id = :id  
                                   
                                   ";


          $stmt = $pdo->prepare($sql);

          $stmt->bindParam(":fyear", $year);
          $stmt->bindParam(":fmonth", $month);
          $stmt->bindParam(":btype", $btype);
          $stmt->bindParam(":itemid", $itemid);
          $stmt->bindParam(":bid", $bid);
          $stmt->bindParam(":money_expensed", $money);
          $stmt->bindParam(":computer_number", $computer_number);
          $stmt->bindParam(":sday", $sday);
          $stmt->bindParam(":smonth", $smonth);
          $stmt->bindParam(":syear", $syear);

          $stmt->bindParam(":eday", $eday);
          $stmt->bindParam(":emonth", $emonth);
          $stmt->bindParam(":eyear", $eyear);
          $stmt->bindParam(":reason", $reason);
          $stmt->bindParam(":note", $note);

          $stmt->bindParam(":created_at", $created_at);
          $stmt->bindParam(":created_by", $created_by);

          $stmt->bindParam(":updated_at", $updated_at);
          $stmt->bindParam(":updated_by", $updated_by);

          $stmt->bindParam(":last_expensed", $last_expensed);
          $stmt->bindParam(":iscompleted", $is_completed);
          $stmt->bindParam(":fyear", $year);
          $stmt->bindParam(":id", $id);


          $stmt->execute();

          if ($stmt->rowCount() > 0) {

            // if bond is expensed then I will print it to tadqeeq 

            $sql_insert = " INSERT INTO requests (expenses_id, fyear, sender_id, date_sent) VALUES (:expid, :fyear, :sender_id, :date_sent)";
            $stmt_insert = $pdo->prepare($sql_insert);
            $stmt_insert->bindParam(":expid", $id);
            $stmt_insert->bindParam(":fyear", $year);
            $stmt_insert->bindParam(":sender_id", $sender_id);
            $stmt_insert->bindParam(":date_sent", $date_sent);
            $stmt_insert->execute();


            $_SESSION['success'] = '<p class="alert alert-success">تم صرف المبلغ وتصدير السند للطباعة </p>';

            header("location:bonds.php?do=EmptyBonds");

            exit;
          }
        } catch (PDOException $e) {

          echo $e->getMessage();
        }
      }
    }


    // Validate url

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    $fyear = isset($_GET['fyear']) ? intval($_GET['fyear']) : 0;

    //if id is less than or equal to 0
    if ($id <= 0) {
      // Handle invalid or missing ID

      echo "<div class='container mt-3'>";
      echo "<div class='alert alert-danger'>رقم السند غير موجود</div>";
      echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
      echo "</div>";

      header("refresh:5; url=bonds.php?do=EmptyBonds");

      exit;
    }


    // check if this id is exists in database and created_at is not null and booked_by != current user 

    $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE id = :id  AND fyear = :fyear");
    $stmt->bindParam(":id", $id);
    $stmt->bindParam(":fyear", $fyear);
    $stmt->execute();

    $count = $stmt->rowCount();
    $rows = $stmt->fetch();

    if ($count == 0) {

      echo "<div class ='container mt-3'>";
      echo "<div class='alert alert-danger'>السند رقم   : " . $id . ' غير موجود في قاعدة البيانات' . "</div>";
      echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
      echo "</div";

      header("refresh:5; url=bonds.php?do=EmptyBonds");
      exit;
    }



    // check if this id exists in database and created_at is not null and booked_by != current user 

    $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE id = :id  AND fyear = :fyear AND created_at IS NULL AND booked_by != :booked_by ");
    $stmt->bindParam(":id", $id);
    $stmt->bindParam(":fyear", $fyear);
    $stmt->bindParam(":booked_by", $_SESSION['username']);
    $stmt->execute();

    $count = $stmt->rowCount();
    $rows = $stmt->fetch();

    if ($count > 0) {

      echo "<div class ='container mt-3'>";
      echo "<div class='alert alert-danger'>ليس لديك الصلاحية لصرف السند رقم  : " . $id . ' وذلك لإنه محجوز بواسطة موظف آخر' . "</div>";
      echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
      echo "</div";

      header("refresh:5; url=bonds.php?do=EmptyBonds");

      exit;
    }


    // check if this id  exists in database and created_at is not null and booked_by != current user 

    $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE id = :id  AND fyear = :fyear AND created_at IS NULL AND is_booked = 0");
    $stmt->bindParam(":id", $id);
    $stmt->bindParam(":fyear", $fyear);
    $stmt->execute();

    $count = $stmt->rowCount();
    $rows = $stmt->fetch();

    if ($count > 0) {

      echo "<div class ='container mt-3'>";
      echo "<div class='alert alert-danger'>السند رقم : " . $id . ' غير محجوز يجب حجز السند ومن ثم يمكنك صرفه' . "</div>";
      echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
      echo "</div";

      header("refresh:5; url=bonds.php?do=EmptyBonds");

      exit;
    }



?>

    <!-- Bond Info Card -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-primary text-white">
        <i class="fas fa-info-circle me-2"></i>بيانات السند رقم [ <?= $id ?> ]
      </div>
      <div class="card-body">
        <?php
        if (isset($_SESSION['success'])) {
          echo $_SESSION['success'];
          unset($_SESSION['success']);
          header("refresh:3; url=bonds.php?do=EmptyBonds");
        }
        ?>
        <?= error('form') ?>

        <form action="<?php $_SERVER['PHP_SELF'] ?>" method="POST" class="form-expenses">
          <div class="content">

            <div class="row mb-3">
              <label for="" class='col-lg-1'>السنة المالية</label>
              <div class="col-lg-5">
                <select name="year" class="form-select" id="year">
                  <?php

                  if ($fyear) {

                    echo "<option value = $fyear> $fyear </option>";
                  } else {

                    for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {

                      echo "<option value=$x";

                      if (isset($_POST['year']) && $x == $_POST['year'] && $_POST['year'] != " ") {
                        echo " selected";
                      }
                      // if($x == $ay) echo " selected";
                      echo ">$x</option>";
                    }
                  }

                  ?>
                </select>
                <?php error('year') ?>
                <input type="hidden" name="id" class="form-control" value="<?= $id ?>">
              </div>

              <label for="" class='col-lg-1'>الشهر</label>
              <div class="col-lg-5">
                <select name="month" class="form-select" id="month">
                  <?php

                  $months = array(
                    1 => "يناير",
                    2 => "فبراير",
                    3 => "مارس",
                    4 => "إبريل",
                    5 => "مايو",
                    6 => "يونيو",
                    7 => "يوليو",
                    8 => "أغسطس",
                    9 => "سبتمبر",
                    10 => "أكتوبر",
                    11 => "نوفمبر",
                    12 => "ديسمبر"
                  );

                  foreach ($months as $key => $value) {
                    echo "<option value = $key";
                    if (
                      (isset($_POST['month']) && $key == $_POST['month'] && $_POST['month'] !== " ") ||
                      (!isset($_POST['month']) && $key == date("n"))
                    ) {
                      echo " selected";
                    }
                    echo "> [ " . $key . " ] - $value</option>";
                  }

                  ?>
                </select>
                <?php error('month') ?>
              </div>
            </div>
            <div class="row">
              <label for="" class="form-label col-sm-1">نوع المستفيد <span></span></label>
              <div class="con" style="display: flex; background-color: #97ccd791; align-items: center; justify-content: center; width: calc(100% - 9%); margin-bottom: 25px; padding:10px;">
                <div class="col-sm-3">
                  <select name="bnumber" id="bnumber" class="form-select">
                    <option value=""><-----------------------------------></option>
                    <?php
                    $sql = " SELECT * FROM beneficiaries_types";
                    $stmt = $pdo->prepare($sql);
                    $row = $stmt->execute();
                    while ($rows = $stmt->fetch()) {
                      echo "<option value=$rows[beneficiary_id]";
                      if (isset($_POST['bnumber']) && $rows['beneficiary_id'] == $_POST['bnumber'] && $_POST['bnumber'] !== "n ") {
                        echo " selected";
                      }
                      echo "> $rows[beneficiary]</option>";
                    }
                    ?>
                  </select>
                  <?php error('bnumber') ?>
                </div>

                <label for="" class="form-label col-sm-1 text-center">البند <span></span></label>
                <div class="col-sm-3">
                  <select name="itemid" id="itemid2" class="form-select">
                    <option value="no"><-----------------------------------></option>
                  </select>
                  <input type="hidden" name="selectedItem" id="selectedItem" value="<?php echo isset($_POST['itemid']) ? htmlspecialchars($_POST['itemid']) : ''; ?>">
                  <?php error('itemid') ?>
                </div>


                <label for="" class="form-label col-sm-1 text-center">المستفيد <span></span></label>
                <div class="col-sm-3">
                  <select name="bid" id="bid2" class="form-select">
                    <option value="no"><-----------------------------------></option>

                  </select>
                  <?php error('bid') ?>
                </div>
              </div>
            </div>


            <div class="row ">
              <label for="" class="form-label col-lg-1">المبلغ المصروف <span></span></label>
              <div class="col-lg-5">
                <input type="text" name="money" id="money" class="form-control" autocomplete="off" value="<?php if (isset($_GET['amount']) && $_GET['amount'] !== '') {
                                                                                                            echo htmlspecialchars($_GET['amount']);
                                                                                                          } else {
                                                                                                            old('money');
                                                                                                          } ?>">
                <?php error('money') ?>
              </div>

              <label for="" class="form-label col-lg-1">رقم الحاسب <span></span></label>
              <div class="col-lg-5">
                <input type="text" name="computer_number" class="form-control" autocomplete="off" value="<?php old('computer_number') ?>">
                <?php error('computer_number') ?>
              </div>
            </div>


            <div class="row mb-3">

              <label for="" class="form-label col-lg-1"> البيان الأول <span></span></label>

              <div class="col-sm-5" style="background-color: #97ccd791;padding: 10px;">
                <?php

                echo "<div class='d-flex flex-wrap jsutify-content-space-between'>";

                echo "<input type='radio' name='reason' class='form-check-input me-3' style=' width: 22px;height: 21px;' checked value='1'>";

                echo "<span style='margin: 0 10px;'>اليوم</span>";
                echo "<select name='sday' style='width: fit-content'>";
                $cd = date("d", time());
                for ($i = 1; $i <= 31; $i++) {
                  echo "<option value=" . sprintf("%02d", $i);
                  if ($cd == $i) echo " selected";
                  echo ">" . sprintf("%02d", $i);
                  echo "</option>";
                }
                echo "</select>";

                echo "<span style='margin: 0 10px;'>الشهر</span>";
                echo "<select name='smonth'  style='width: fit-content'>";
                $cm = date("m");
                foreach ($months as $k => $v) {
                  echo "<option value=" . sprintf("%02d", $k);
                  if ($k == $cm) echo " selected";
                  echo ">$k - $v</option>";
                }
                echo "</select>";
                echo "<span style='margin: 0 10px;'>السنة</span>";

                echo "<select name='syear'  style='width: fit-content'>";

                if ($fyear) {

                  echo "<option value=$fyear>$fyear</option>";
                } else {

                  for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                    echo "<option value=$x>$x</option>";
                  }
                }
                echo "</select>";


                echo "</div>";
                echo "</div>";

                ?>

                <div class="col-sm-6" style="background-color: #97ccd791;padding: 10px;">
                  <?php
                  echo "<div class='d-flex flex-wrap jsutify-content-space-between'>";
                  echo "<span style='margin: 0 10px;'>اليوم</span>";
                  echo "<select name='eday'  style='width: fit-content'>";
                  $cd = date("d", time());
                  for ($i = 1; $i <= 31; $i++) {
                    echo "<option value=" . sprintf("%02d", $i);
                    if ($cd == $i) echo " selected";
                    echo ">" . sprintf("%02d", $i);
                    echo "</option>";
                  }
                  echo "</select>";

                  echo "<span style='margin: 0 10px;'>الشهر</span>";
                  echo "<select name='emonth'  style='width: fit-content'>";
                  $cm = date("m");
                  foreach ($months as $k => $v) {
                    echo "<option value=" . sprintf("%02d", $k);
                    if ($k == $cm) echo " selected";
                    echo ">$k - $v</option>";
                  }
                  echo "</select>";
                  echo "<span style='margin: 0 10px;'>السنة</span>";

                  echo "<select name='eyear'  style='width: fit-content'>";
                  if ($fyear) {

                    echo "<option value=$fyear>$fyear</option>";
                  } else {
                    for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                      echo "<option value=$x>$x</option>";
                    }
                  }
                  echo "</select>";
                  echo "</div>";
                  echo "</div>";

                  ?>

                </div>


                <!--------------------------------------------------------------------------------->

                <div class="row mb-3">

                  <label for="" class="form-label col-lg-1"> البيان الثاني <span></span></label>

                  <div class="col-sm-5" style="background-color: #97ccd791;padding: 10px;">
                    <?php

                    echo "<div class='d-flex flex-wrap jsutify-content-space-between'>";

                    echo "<input type='radio' name='reason' class='form-check-input me-3' style=' width: 22px;height: 21px;' value='2'>";

                    echo "<span style='margin: 0 10px;'>الشهر</span>";
                    echo "<select name='smonth'  style='width: fit-content'>";
                    $cm = date("m");
                    foreach ($months as $k => $v) {
                      echo "<option value=" . sprintf("%02d", $k);
                      if ($k == $cm) echo " selected";
                      echo ">$k - $v</option>";
                    }
                    echo "</select>";
                    echo "<span style='margin: 0 10px;'>السنة</span>";

                    echo "<select name='syear'  style='width: fit-content'>";

                    if ($fyear) {

                      echo "<option value=$fyear>$fyear</option>";
                    } else {
                      for ($x = date("Y", time()); $x >= date("Y", time()) - 10; $x--) {
                        echo "<option value=$x>$x</option>";
                      }
                    }
                    echo "</select>";
                    echo "</div>";
                    echo "</div>";

                    ?>

                    <div class="col-sm-6" style="background-color: #97ccd791;padding: 10px;">

                      <?php
                      echo "<div class='d-flex flex-wrap jsutify-content-space-between '>";

                      echo "<span style='margin: 0 10px;'>الشهر</span>";
                      echo "<select name='emonth'  style='width: fit-content'>";
                      $cm = date("m");
                      foreach ($months as $k => $v) {
                        echo "<option value=" . sprintf("%02d", $k);
                        if ($k == $cm) echo " selected";
                        echo ">$k - $v</option>";
                      }
                      echo "</select>";
                      echo "<span style='margin: 0 10px;'>السنة</span>";

                      echo "<select name='eyear'  style='width: fit-content'>";

                      if ($fyear) {

                        echo "<option value=$fyear>$fyear</option>";
                      } else {

                        for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                          echo "<option value=$x>$x</option>";
                        }
                      }
                      echo "</select>";
                      echo "</div>";
                      echo "</div>";

                      ?>

                      <div class="row mt-5">
                        <label for="" class="form-label col-sm-1 d-flex justify-content-center align-items-center ">بيان السند <span></span></label>
                        <div class="col-lg-11">
                          <textarea style="width: calc(100% + 38px);" class="form-control" rows="3" name="note" id="note" cols="30" rows="10"><?php if (isset($_GET['note']) && $_GET['note'] !== '') {
                                                                                                                                                echo htmlspecialchars($_GET['note']);
                                                                                                                                              } else {
                                                                                                                                                old('note');
                                                                                                                                              } ?></textarea>
                          <?php error('note') ?>

                        </div>
                      </div>

                      <div class="card-footer text-center mt-4">
                        <a href="bonds.php?do=EmptyBonds" class="btn btn-secondary">
                          <i class="fas fa-arrow-left me-1"></i>عودة للسندات
                        </a>
                        <button type="submit" name="save" class="btn btn-primary">
                          <i class="fas fa-save me-1"></i>حفظ السند
                        </button>
                        <button type="reset" class="btn btn-warning">
                          <i class="fas fa-undo me-1"></i>إعادة تعيين
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
        </form>
      </div>
    </div> <?php
          }
          //////////////////////////////////////////////////////////////////////////
          ///                         End Of Expense                  ///
          /////////////////////////////////////////////////////////////////////////

          elseif ($do == "Expenses") {

            echo "<div class='container mt-4'>";

            // Page header with user info
            echo '<div class="card shadow-sm mb-4">';
            echo '<div class="card-body">';
            echo '<div class="d-flex justify-content-between align-items-center">';
            echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-money-bill-wave me-2"></i>المصروفات</h3>';
            echo '<div class="d-flex align-items-center">';
            echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
            echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
            echo '</div>';

            $stmt = $pdo->prepare(" SELECT SUM(money_expensed) AS total FROM expenses WHERE fyear = year(CURRENT_DATE())");
            $stmt->execute();
            $res = $stmt->fetch();

            ?>

    <div class="card mb-4">
      <div class="card-header bg-primary text-white fw-bold">
        <div class="d-flex justify-content-between align-items-center">
          <div>إجمالي المصروفات</div>
          <div><span id='total-search' class="text-white fw-bold"><?= $res['total'] == 0 ? 0 : $res['total'] ?></span></div>
        </div>
      </div>
    </div>

    <form action="" method="POST" class="card">
      <div class="card-header bg-primary text-white fw-bold">
        <i class="fas fa-search"></i> بحث المصروفات
      </div>
      <div class="card-body">
        <div class="row mb-2">
          <label for="" class='col-lg-1'>السنة المالية</label>
          <div class="col-lg-3">
            <select name="year" id="year" class='form-select'>
              <?php
              for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                echo "<option value=$x";
                if (isset($_POST['year']) && $x == $_POST['year'] && $_POST['year'] != " ") {
                  echo " selected";
                }
                // if($x == $ay) echo " selected";
                echo ">$x</option>";
              }

              ?>
            </select>
          </div>

          <label for="" class='col-lg-1'>الشهر</label>
          <div class="col-lg-3">
            <select name="month" id="month" class='form-select'>
              <option value=""><-----------------------------------></option>
              <?php

              $months = array(
                1 => "يناير",
                2 => "فبراير",
                3 => "مارس",
                4 => "إبريل",
                5 => "مايو",
                6 => "يونيو",
                7 => "يوليو",
                8 => "أغسطس",
                9 => "سبتمبر",
                10 => "أكتوبر",
                11 => "نوفمبر",
                12 => "ديسمبر"
              );

              foreach ($months as $key => $value) {
                echo "<option value = $key";

                echo "> [ " . $key . " ] - $value</option>";
              }

              ?>
            </select>
          </div>

          <!-- Start First Row -->
          <label for="" class='col-lg-1'>البند</label>
          <div class="col-lg-3">
            <select name="expense_type" id="expense_type" class='form-select'>
              <option value=""><-----------------------------------></option>
              <?php
              $sql = " SELECT * FROM items";
              $stmt = $pdo->prepare($sql);
              $row = $stmt->execute();

              while ($rows = $stmt->fetch()) {
                echo "<option value=$rows[id]";
                if (isset($_POST['expense_type']) && $rows['id'] == $_POST['expense_type'] && $_POST['expense_type'] != "no") {
                  echo " selected";
                }
                echo "> $rows[item_name]</option>";
              }
              ?>
            </select>
          </div>
        </div>

        <!-- Start Second Row -->
        <div class="row mb-2">
          <label for="" class='col-lg-1'>رقم الحاسب</label>
          <div class="col-lg-3">
            <input type="text" name="computer" id="computer" class="form-control" autocomplete="off" placeholder="رقم الحاسب الآلي...">
          </div>

          <label for="" class='col-lg-1'>رقم السند</label>
          <div class="col-lg-3">
            <input type="text" name="bond" id="bond" class="form-control" autocomplete="off" placeholder="بحث برقم سند واحد">
          </div>

          <label for="" class='col-lg-1'>المبلغ</label>
          <div class="col-lg-3">
            <input type="text" name="" id="money" class="form-control">
          </div>
        </div>

        <!-- Start Third Row -->
        <div class="row mb">

          <label for="" class='col-lg-1'>المستفيد</label>
          <div class="col-lg-3">
            <input type="text" name="fullname" id="fullname" class="form-control" autocomplete="off" placeholder="البحث بالإسم...">
          </div>

          <label for="" class='col-lg-1'>أرقام سندات متسلسلة</label>
          <div class="col-lg-3">
            <textarea name="bonds" id="bonds" cols="30" rows="2" class="form-control" placeholder="بحث مجموعة سندات بالتسلسل... مثال كيفية البحث : 1-10"></textarea>
          </div>

          <label for="" class='col-lg-1'>بيان السند</label>
          <div class="col-lg-3">
            <textarea name="reason" id="reason" cols="30" rows="2" class="form-control"></textarea>
          </div>
        </div>


        <!-- Start Fourth Row -->
        <div class="row">
          <label for="" class='col-lg-1'>أرقام سندات عشوائية</label>
          <div class="col-lg-3">
            <textarea name="random_bonds" id="random_bonds" cols="30" rows="2" class="form-control" placeholder="بحث مجموعة سندات عشوائية... مثال كيفية البحث : 1-15-20"></textarea>
          </div>

        </div>
      </div>
      </div>
    </form>

    <div class="container">
      <!-- Results Card -->
      <div class="card mt-4">
        <div class="card-header bg-primary text-white fw-bold">
          <i class="fas fa-table"></i> نتائج البحث
        </div>
        <div class="card-body">
          <?php
            $page = isset($_GET['page']) ? (int)$_page : 1;
            $recordsPerPage = 300;

            // Calculate the OFFSET based on the current page and records per page.
            $offset = ($page - 1) * $recordsPerPage;

            // Only get current year's expenses on initial load
            $sql = "SELECT * FROM expenses 
                   WHERE created_at IS NOT NULL 
                   AND fyear = YEAR(CURRENT_DATE())
                   ORDER BY id DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $results = $stmt->fetchAll();

            if ($stmt->rowCount() === 0) {

              echo "<div class ='alert alert-danger'>لا يوجد لديك مصروفات لهذا العام </div>";
            } else { ?>

        </div>

        <div class="container">

          <div id="show_expenses">
            <div class="mb-3">
              <button type="button" id="button1" onclick="exportExpenses();" class="btn btn-success btn-sm">
                <i class="fas fa-file-excel"></i> تصدير لملف إكسل
              </button>
            </div>
            <div class="table-responsive" id="table-resposive">
              <table class="table table-hover table-striped table-bordered text-center" id="table1">
                <tr>
                  <th>م</th>
                  <th>رقم السند</th>
                  <th>رقم الحاسب</th>
                  <th>تاريخ الإعداد</th>
                  <th>المستفيد</th>
                  <th>البند</th>
                  <th>المبلغ</th>
                  <th>بيان السند</th>
                  <th>الموظف المعتمد</th>
                  </th>
                </tr>
                <?php
                $x = 1;
                foreach ($results as $rows) {

                  echo "<tr class='bonds' style='vertical-align:middle;'>";
                  echo "<td> $x </td>";
                  echo "<td> $rows[id]  </td>";
                  echo "<td style='width:140px;'>";
                  if ($rows['computer_id'] == " ") {
                    echo " ";
                  } else {
                    echo $rows['computer_id'];
                  }
                  "</td>";
                  echo "<td style='width:140px;'>" . printGoodDate($rows['created_at']) . "</td>";

                  echo "<td style='width:120px;'>";
                  echo getBenificiary($pdo, $rows['beneficiary_id']);
                  echo "</td>";

                  echo "<td style=' width: 350px; mso-number-format:\@'>" . $rows['reason'] . "</td>";

                  echo "<td style='width:150px;'> $rows[money_expensed] </td>";


                  echo "<td style='width:140px;'> $rows[note]  </td>";

                  echo "<td style='width:120px;'>";
                  echo staff_name($pdo, $rows['created_by']);
                  echo "</td>";

                  echo "</tr>";
                  $x++;
                }
                ?>
              </table>
            </div>
          </div>
        </div>
      </div>

    <?php
            }
          } elseif ($do == "EditRealExpense") {

            if ($_SERVER['REQUEST_METHOD'] === "POST") {

              $formErrors = array();

              $id = clearInput($_POST['id']);
              $year = clearInput($_POST['year']);
              $month = clearInput($_POST['month']);
              $btype = clearInput($_POST['bnumber']);
              $itemid = clearInput($_POST['itemid']);
              $bid = clearInput($_POST['bid']);
              $money = clearInput($_POST['money']);
              $computer_number = isset($_POST['computer_number']) && empty($_POST['computer_number']) ? NULL : $_POST['computer_number'];
              $old_computer_number = clearInput($_POST['old_computer_number']);
              $reason = clearInput($_POST['reason']);
              $note =  $note = clearInput(str_replace(",", " + ", $_POST['note']));

              $is_completed = clearInput($_POST['is_completed']);
              $is_printed = clearInput($_POST['is_printed']);


              if ($reason == 1) {

                $sday   =   isset($_POST['sday']) && ! empty($_POST['sday']) ? clearInput($_POST['sday']) : NULL;
                $smonth =   isset($_POST['smonth']) && ! empty($_POST['smonth']) ? clearInput($_POST['smonth']) : NULL;
                $syear  =   isset($_POST['syear']) && ! empty($_POST['syear']) ? clearInput($_POST['syear']) : NULL;

                $eday   =   isset($_POST['eday']) && ! empty($_POST['eday']) ? clearInput($_POST['eday']) : NULL;
                $emonth =   isset($_POST['emonth']) && ! empty($_POST['emonth']) ? clearInput($_POST['emonth']) : NULL;
                $eyear  =   isset($_POST['eyear']) && ! empty($_POST['eyear']) ? clearInput($_POST['eyear']) : NULL;
              } else {

                $smonth =   isset($_POST['smonth2']) && ! empty($_POST['smonth2']) ? clearInput($_POST['smonth2']) : NULL;
                $syear  =   isset($_POST['syear2']) && ! empty($_POST['syear2']) ? clearInput($_POST['syear2']) : NULL;

                $emonth =   isset($_POST['emonth2']) && ! empty($_POST['emonth2']) ? clearInput($_POST['emonth2']) : NULL;
                $eyear  =   isset($_POST['eyear2']) && ! empty($_POST['eyear2']) ? clearInput($_POST['eyear2']) : NULL;
              }


              $reason = getReason($pdo, $itemid, $reason, $sday, $smonth, $syear, $eday, $emonth, $eyear);


              if (empty($year)) {
                $formErrors['year']['error1'] = 'يجب إختيار السنة المالية';
              }

              if (empty($month)) {
                $formErrors['month']['error1'] = 'يجب إختيار الشهر';
              }

              if (empty($btype) || $btype === " ") {

                $formErrors['bnumber']['error1'] = 'يجب إختيار نوع المستفيد';
              }

              if (empty($itemid) || $itemid == "no") {

                $formErrors['itemid']['error1'] = 'يجب إختيار البند';
              }

              if (empty($bid) || $bid == "no") {

                $formErrors['bid']['error1'] = 'يجب إختيار المستفيد';
              }

              if (empty($money)) {
                $formErrors['money']['error1'] = 'إدخال قيمة المبلغ المطلوب صرفه';
              }

              if (!empty($money) && !is_numeric($money)) {
                $formErrors['money']['error2'] = 'المبلغ يجب أن يكون رقم ولا يقبل بيانات نصية';
              }

              if (!empty($money) && $money <= 0) {
                $formErrors['money']['error3'] = 'المبلغ المصروف يجب أن يكون أكبر من صفر ولا يقبل قيمة سالبة';
              }

              if (!empty($computer_number)) {
                if (!is_numeric($computer_number)) {
                  $formErrors['computer_number']['error2'] = 'رقم الحاسب يجب أن يكون رقم ولا يقبل بيانات نصية';
                }

                if ($computer_number <= 0) {
                  $formErrors['computer_number']['error3'] = 'رقم الحاسب يجب أن يكون أكبر من صفر ولا يقبل قيم سالبة';
                }

                if (!empty($computer_number)) {
                  $sql = " SELECT COUNT(*) FROM expenses WHERE computer_id = :compnum AND fyear = :fyear AND computer_id != :oldValue";
                  $stmt = $pdo->prepare($sql);
                  $stmt->bindParam(":compnum", $computer_number);
                  $stmt->bindParam(":fyear", $year);
                  $stmt->bindParam(":oldValue", $old_computer_number);
                  $stmt->execute();
                  $row_count = $stmt->fetchColumn();

                  if ($row_count > 0) {
                    $formErrors['computer_number']['error4'] = 'رقم الحاسب المدخل ' . $computer_number . ' مسجل سابقا للسنة المالية ' . $year;
                  }
                }
              }


              if (empty($note)) {

                $formErrors['note']['error1'] = 'يجب إدخال بيان السند';
              }

              if (! empty($note)) {

                if (strlen($note) < 20) {

                  $formErrors['note']['error2'] = 'بيان السند يجب أن لا يقل عن 20 حرف';
                }
              }

              if (empty($reason)) {
                $formErrors['reason']['error1'] = 'يجب إدخال بيان الصرف';
              }


              if (empty($formErrors)) {


                $updated_at = date("Y-m-d H:i:s");
                $updated_by  = $_SESSION['username'];
                $last_expensed = date("Y-m-d");
                $is_completed = 1;

                try {

                  $sql = " UPDATE expenses SET fyear = :fyear ,
                                       fmonth = :fmonth ,
                                       beneficiary_type = :btype ,
                                       itemid  = :itemid ,
                                       beneficiary_id = :bid ,
                                       money_expensed = :money_expensed ,
                                       computer_id = :computer_id ,

                                       sday        = :sday,
                                       smonth      = :smonth,
                                       syear       = :syear ,

                                       eday        = :eday ,
                                       emonth      = :emonth,
                                       eyear       = :eyear,
                                       reason = :reason ,
                                       note   = :note,
                                       is_completed  = :iscompleted 
                                       WHERE fyear = :fyear AND id = :id  ";

                  $stmt = $pdo->prepare($sql);

                  $stmt->bindParam(":fyear", $year);
                  $stmt->bindParam(":fmonth", $month);
                  $stmt->bindParam(":btype", $btype);
                  $stmt->bindParam(":itemid", $itemid);
                  $stmt->bindParam(":bid", $bid);
                  $stmt->bindParam(":money_expensed", $money);
                  $stmt->bindParam(":computer_id", $computer_number);

                  $stmt->bindParam(":sday", $sday);
                  $stmt->bindParam(":smonth", $smonth);
                  $stmt->bindParam(":syear", $syear);

                  $stmt->bindParam(":eday", $eday);
                  $stmt->bindParam(":emonth", $emonth);
                  $stmt->bindParam(":eyear", $eyear);

                  $stmt->bindParam(":reason", $reason);
                  $stmt->bindParam(":note", $note);
                  $stmt->bindParam(":iscompleted", $is_completed);
                  $stmt->bindParam(":fyear", $year);
                  $stmt->bindParam(":id", $id);
                  $stmt->execute();
                  $count = $stmt->rowCount();

                  if ($count > 0) {

                    // Update the expenses Table set updated_at and updated_by

                    $stmt = $pdo->prepare(" UPDATE expenses SET updated_at = :updated_at ,
                                                        updated_by = :updated_by ,
                                                        last_expensed = :lastexpensed 
                                                        WHERE id = :id AND fyear = :fyear");

                    $stmt->bindParam(":updated_at", $updated_at);
                    $stmt->bindParam(":updated_by", $updated_by);
                    $stmt->bindParam(":lastexpensed", $last_expensed);
                    $stmt->bindParam(":id", $id);
                    $stmt->bindParam(":fyear", $year);
                    $stmt->execute();

                    // after that I will update the requests table set created_at to be the todays date if the money_expensed or reason of the expenses table is different or reason are diffren

                    $stmt = $pdo->prepare(" UPDATE requests SET date_sent = :date_sent   
                                                        WHERE expenses_id = :expenses_id
                                                        AND fyear = :fyear");
                    $stmt->execute([
                      ':date_sent' => date("Y-m-d"),
                      ':expenses_id' => $id,
                      ':fyear' => $year
                    ]);


                    $_SESSION['success'] = '<p class="alert alert-success">تم تعديل  وإكمال جميع بيانات الصرف للسند رقم <span class="text-danger"> [ ' . $id . ' ]</span> بنجاح</p>';

                    header("location: bonds.php?do=Bonds");

                    exit();
                  } else {

                    $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم تعديل بيانات الصرف</p>';

                    header("location:bonds.php?do=Bonds");

                    exit();
                  }
                } catch (PDOException $e) {

                  echo $e->getMessage();
                }
              }
            }

            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

            $fyear = isset($_GET['fyear']) ? intval($_GET['fyear']) : 0;


            // Validate url

            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

            $fyear = isset($_GET['fyear']) ? intval($_GET['fyear']) : 0;

            //if id is less than or equal to 0
            if ($id <= 0) {
              // Handle invalid or missing ID

              echo "<div class='container mt-3'>";
              echo "<div class='alert alert-danger'>رقم السند غير موجود</div>";
              echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
              echo "</div>";

              header("refresh:5; url=bonds.php?do=Bonds");

              exit;
            }


            // check if this id is exists in database and created_at is not null and booked_by != current user 

            $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE id = :id  AND fyear = :fyear");
            $stmt->bindParam(":id", $id);
            $stmt->bindParam(":fyear", $fyear);
            $stmt->execute();

            $count = $stmt->rowCount();
            $rows = $stmt->fetch();

            if ($count == 0) {

              echo "<div class ='container mt-3'>";
              echo "<div class='alert alert-danger'>السند رقم   : " . $id . ' غير موجود في قاعدة البيانات' . "</div>";
              echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
              echo "</div";

              header("refresh:5; url=bonds.php?do=Bonds");
              exit;
            }



            // check if this id exists in database and created_at is not null and booked_by != current user 

            // $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE id = :id  AND fyear = :fyear AND created_at IS NOT NULL AND booked_by != :booked_by ");
            // $stmt->bindParam( ":id" , $id);
            // $stmt->bindParam(":fyear" , $fyear);
            // $stmt->bindParam(":booked_by" , $_SESSION['username']);
            // $stmt->execute();

            // $count = $stmt->rowCount();
            // $rows = $stmt->fetch();

            // if ($count > 0) {

            //     echo "<div class ='container mt-3'>";
            //     echo "<div class='alert alert-danger'>ليس لديك الصلاحية لتعديل السند رقم  : " . $id . ' وذلك لإنه محجوز بواسطة موظف آخر' . "</div>";
            //     echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
            //     echo "</div";

            //     header("refresh:5; url=bonds.php?do=Bonds");

            //     exit;
            // }


            // check if this id  exists in database and created_at is not null and booked_by != current user 

            $stmt = $pdo->prepare(" SELECT * FROM expenses WHERE id = :id  AND fyear = :fyear AND created_at IS NULL AND is_booked = 0");
            $stmt->bindParam(":id", $id);
            $stmt->bindParam(":fyear", $fyear);
            $stmt->execute();

            $count = $stmt->rowCount();
            $rows = $stmt->fetch();

            if ($count > 0) {

              echo "<div class ='container mt-3'>";
              echo "<div class='alert alert-danger'>السند رقم : " . $id . ' غير محجوز يجب حجز السند ومن صرفه بعدها تعديله' . "</div>";
              echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
              echo "</div";

              header("refresh:5; url=bonds.php?do=Bonds");

              exit;
            }


            // check who tries to update is the owner and the 

            $stmt = $pdo->prepare(" SELECT expenses.* , expenses.note FROM expenses
                          INNER JOIN beneficiaries ON beneficiaries.id = expenses.beneficiary_id
                          WHERE expenses.id = :id AND expenses.fyear = :fyear");
            $stmt->bindParam(":id", $id);
            $stmt->bindParam(":fyear", $fyear);

            $stmt->execute();
            $count = $stmt->rowCount();

            if ($count == 0) {
              echo "<div class ='container mt-3'>";
              echo "<div class='alert alert-danger'>لا توجد بيانات سند بهذا الرقم : " . $id . "</div>";
              echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المصروفات</div>";
              echo "</div";

              header("refresh:3; url=bonds.php?do=Bonds");

              exit;
            }

            $result = $stmt->fetch();

            echo "<div class='container'>";
            echo "<h2 class='special-heading'>المصروفات </h2>";

            echo '<h5 class="main-items-heading text-center mt-2">تعديل بيانات الصرف للسند رقم  [  <span class="text-danger">' .  $id . ' </span> ]  </h5>';

    ?>

    <form action="<?php $_SERVER['PHP_SELF'] ?>" method="POST" class="form-expenses">
      <div class="content">
        <div class="row mb-3">
          <label for="" class='col-lg-1'>السنة المالية</label>
          <div class="col-lg-5">
            <select name="year" class="form-select" id="year">
              <?php
              for ($x = date("Y", time()); $x >= date("Y", time()) - 3; $x--) {
                echo "<option value='$x'";

                if (isset($_POST['year']) && $_POST['year'] == $x) {
                  echo " selected";
                } elseif (!isset($_POST['year']) && isset($result['fyear']) && $result['fyear'] == $x) {
                  echo " selected";
                }

                echo "> $x </option>";
              }
              ?>
            </select>

            <?php error('year') ?>
            <input type="hidden" name="id" class="form-control" value="<?= $id ?>">
          </div>

          <label for="" class='col-lg-1'>الشهر</label>
          <div class="col-lg-5">
            <select name="month" class="form-select" id="month">
              <?php
              $months = array(
                1 => "يناير",
                2 => "فبراير",
                3 => "مارس",
                4 => "إبريل",
                5 => "مايو",
                6 => "يونيو",
                7 => "يوليو",
                8 => "أغسطس",
                9 => "سبتمبر",
                10 => "أكتوبر",
                11 => "نوفمبر",
                12 => "ديسمبر"
              );

              foreach ($months as $key => $value) {
                echo "<option value='$key'";

                if (isset($result['fmonth']) && $key == $result['fmonth']) {
                  echo " selected";
                } elseif (
                  (isset($_POST['month']) && $key == $_POST['month'] && $_POST['month'] !== " ") ||
                  (!isset($_POST['month']) && $key == date("n"))
                ) {
                  echo " selected";
                }

                echo "> [ " . $key . " ] - $value</option>";
              }
              ?>
            </select>

            <?php error('month') ?>
          </div>
        </div>

        <div class="row">
          <label for="" class="form-label col-sm-1">نوع المستفيد <span></span></label>
          <div class="con" style="display: flex; background-color: #97ccd791; align-items: center; justify-content: center; width: calc(100% - 9%); margin-bottom: 25px; padding:10px;">
            <div class="col-sm-3">

              <select name="bnumber" id="bnumber" class="form-select">
                <option value=""><-----------------------------------></option>
                <?php
                $sql = " SELECT * FROM beneficiaries_types";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();

                while ($rows = $stmt->fetch()) {
                  echo '<option value="' . $rows['beneficiary_id'] . '"';

                  $selected = '';

                  if (isset($_POST['bnumber']) && $_POST['bnumber'] == $rows['beneficiary_id']) {
                    $selected = 'selected';
                  } elseif (!isset($_POST['bnumber']) && $rows['beneficiary_id'] == $result['beneficiary_type']) {
                    $selected = 'selected';
                  }

                  echo ' ' . $selected;
                  echo '>' . $rows['beneficiary'] . '</option>';
                }
                ?>
              </select>

              <?php error('bnumber') ?>
            </div>

            <label for="" class="form-label col-sm-1">البند </label>
            <div class="col-sm-3">
              <select name="itemid" id="itemid2" class="form-select">
                <option value="no"><-----------------------------------></option>
                <?php
                $sql = " SELECT * FROM items";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();

                while ($rows = $stmt->fetch()) {
                  echo '<option value="' . $rows['id'] . '"';

                  $selected = '';

                  if (isset($_POST['itemid']) && $_POST['itemid'] == $rows['id']) {
                    $selected = 'selected';
                  } elseif (!isset($_POST['itemid']) && $rows['id'] == $result['itemid']) {
                    $selected = 'selected';
                  }

                  echo ' ' . $selected;
                  echo '>' . $rows['item_name'] . '</option>';
                }
                ?>
              </select>
              <?php error('itemid') ?>
            </div>


            <label for="" class="form-label col-sm-1">المستفيد </label>
            <div class="col-sm-3">
              <select name="bid" id="bid2" class="form-select">
                <option value="no"><-----------------------------------></option>
                <?php
                $sql = " SELECT * FROM beneficiaries ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();

                while ($rows = $stmt->fetch()) {
                  echo '<option value="' . $rows['id'] . '"';

                  $selected = '';

                  if (isset($_POST['bid']) && $_POST['bid'] == $rows['id']) {
                    $selected = 'selected';
                  } elseif (!isset($_POST['bid']) && $rows['id'] == $result['beneficiary_id']) {
                    $selected = 'selected';
                  }

                  echo ' ' . $selected;
                  echo '>' . $rows['full_name'] . '</option>';
                }
                ?>
              </select>

              <?php error('bid') ?>
            </div>
          </div>
        </div>


        <div class="row ">
          <label for="" class="form-label col-lg-1">المبلغ المصروف </label>
          <div class="col-lg-5">
            <input type="text" name="money" class="form-control" autocomplete="off" value="<?= old('money', $result['money_expensed']) ?>">
            <?php error('money') ?>
          </div>

          <label for="" class="form-label col-lg-1">رقم الحاسب </label>
          <div class="col-lg-5">
            <input type="hidden" name="old_computer_number" class="form-control" autocomplete="off" value="<?= old('computer_number', $result['computer_id']) ?>">
            <input type="text" name="computer_number" class="form-control" autocomplete="off" value="<?= old('computer_number', $result['computer_id']) ?>">
            <?php error('computer_number') ?>
          </div>
        </div>

        <div class="row mb-3">

          <label for="" class="form-label col-lg-1"> البيان الأول <span></span></label>

          <div class="col-sm-5" style="background-color: #97ccd791;padding: 10px;">
            <?php

            echo "<div class='d-flex flex-wrap jsutify-content-space-between'>";

            if (! is_null($result['sday'])) {

              echo "<input type='radio' name='reason' class='form-check-input me-3' style='width: 22px; height: 21px;' value='1' checked >";
            } else {

              echo "<input type='radio' name='reason' class='form-check-input me-3' style='width: 22px; height: 21px;' value='1' >";
            }


            echo "<span style='margin: 0 10px;'>اليوم</span>";

            echo "<select name='sday' style='width: fit-content'>";

            $cd = date("d", time());

            for ($i = 1; $i <= 31; $i++) {

              echo "<option value='" . sprintf("%02d", $i) . "'";

              // Check if $result['sday'] exists and if it matches the current $i
              if (isset($result['sday']) && $result['sday'] == $i) {

                echo " selected";
              }

              echo ">" . sprintf("%02d", $i) . "</option>";
            }

            echo "</select>";


            echo "<span style='margin: 0 10px;'>الشهر</span>";

            echo "<select name='smonth' style='width: fit-content'>";

            $cm = date("m");

            foreach ($months as $k => $v) {
              echo "<option value='" . sprintf("%02d", $k) . "'";

              // Check if $result['smonth'] exists and if it matches the current $k
              if (isset($result['smonth']) && $result['smonth'] == $k) {

                echo " selected";
              }

              echo ">$k - $v</option>";
            }

            echo "</select>";

            echo "<span style='margin: 0 10px;'>السنة</span>";

            echo "<select name='syear' style='width: fit-content'>";

            $currentYear = date("Y", time());

            for ($x = $currentYear; $x >= $currentYear - 3; $x--) {
              echo "<option value='$x'";

              // Check if $result['syear'] exists and if it matches the current $x
              if (isset($result['syear']) && $result['syear'] == $x) {
                echo " selected";
              }

              echo ">$x</option>";
            }

            echo "</select>";

            echo "</div>";
            echo "</div>";

            ?>

            <div class="col-sm-6" style="background-color: #97ccd791;padding: 10px;">
              <?php
              echo "<div class='d-flex flex-wrap jsutify-content-space-between'>";
              echo "<span style='margin: 0 10px;'>اليوم</span>";
              echo "<select name='eday' style='width: fit-content'>";

              $cd = date("d", time());

              for ($i = 1; $i <= 31; $i++) {
                echo "<option value='" . sprintf("%02d", $i) . "'";

                // Check if $result['sday'] exists and if it matches the current $i
                if (isset($result['eday']) && $result['eday'] == $i) {
                  echo " selected";
                }

                echo ">" . sprintf("%02d", $i) . "</option>";
              }

              echo "</select>";


              echo "<span style='margin: 0 10px;'>الشهر</span>";
              echo "<select name='emonth' style='width: fit-content'>";

              $cm = date("m");
              foreach ($months as $k => $v) {
                echo "<option value='" . sprintf("%02d", $k) . "'";

                // Check if $result['smonth'] exists and if it matches the current $k
                if (isset($result['emonth']) && $result['emonth'] == $k) {
                  echo " selected";
                }

                echo ">$k - $v</option>";
              }

              echo "</select>";

              echo "<span style='margin: 0 10px;'>السنة</span>";

              echo "<select name='eyear' style='width: fit-content'>";

              $currentYear = date("Y", time());

              for ($x = $currentYear; $x >= $currentYear - 3; $x--) {
                echo "<option value='$x'";

                // Check if $result['syear'] exists and if it matches the current $x
                if (isset($result['eyear']) && $result['eyear'] == $x) {
                  echo " selected";
                }

                echo ">$x</option>";
              }

              echo "</select>";
              echo "</div>";
              echo "</div>";

              ?>

            </div>


            <!--------------------------------------------------------------------------------->

            <div class="row mb-3">

              <label for="" class="form-label col-lg-1"> البيان الثاني <span></span></label>

              <div class="col-sm-5" style="background-color: #97ccd791;padding: 10px;">
                <?php

                echo "<div class='d-flex flex-wrap jsutify-content-space-between'>";

                if (is_null($result['sday'])) {

                  echo "<input type='radio' name='reason' class='form-check-input me-3' style='width: 22px; height: 21px;' value='2' checked >";
                } else {

                  echo "<input type='radio' name='reason' class='form-check-input me-3' style='width: 22px; height: 21px;' value='2' >";
                }


                echo "<span style='margin: 0 10px;'>الشهر</span>";
                echo "<select name='smonth2' style='width: fit-content'>";

                $cm = date("m");
                foreach ($months as $k => $v) {
                  echo "<option value='" . sprintf("%02d", $k) . "'";

                  // Check if $result['smonth'] exists and if it matches the current $k
                  if (isset($result['smonth']) && $result['smonth'] == $k) {
                    echo " selected";
                  }

                  echo ">$k - $v</option>";
                }

                echo "</select>";

                echo "<span style='margin: 0 10px;'>السنة</span>";

                echo "<select name='syear2' style='width: fit-content'>";

                $currentYear = date("Y", time());

                for ($x = $currentYear; $x >= $currentYear - 3; $x--) {
                  echo "<option value='$x'";

                  // Check if $result['syear'] exists and if it matches the current $x
                  if (isset($result['syear']) && $result['syear'] == $x) {
                    echo " selected";
                  }

                  echo ">$x</option>";
                }

                echo "</select>";

                echo "</div>";
                echo "</div>";

                ?>

                <div class="col-sm-6" style="background-color: #97ccd791;padding: 10px;">

                  <?php
                  echo "<div class='d-flex flex-wrap jsutify-content-space-between '>";

                  echo "<span style='margin: 0 10px;'>الشهر</span>";
                  echo "<select name='emonth2' style='width: fit-content'>";

                  $cm = date("m");
                  foreach ($months as $k => $v) {
                    echo "<option value='" . sprintf("%02d", $k) . "'";

                    // Check if $result['smonth'] exists and if it matches the current $k
                    if (isset($result['emonth']) && $result['emonth'] == $k) {
                      echo " selected";
                    }

                    echo ">$k - $v</option>";
                  }

                  echo "</select>";

                  echo "<span style='margin: 0 10px;'>السنة</span>";

                  echo "<select name='eyear2' style='width: fit-content'>";

                  $currentYear = date("Y", time());

                  for ($x = $currentYear; $x >= $currentYear - 3; $x--) {
                    echo "<option value='$x'";

                    // Check if $result['syear'] exists and if it matches the current $x
                    if (isset($result['eyear']) && $result['eyear'] == $x) {
                      echo " selected";
                    }

                    echo ">$x</option>";
                  }

                  echo "</select>";

                  echo "</div>";
                  echo "</div>";

                  ?>

                  <div class="row mt-5">
                    <label for="" class="form-label col-sm-1 d-flex justify-content-center align-items-center ">بيان السند <span></span></label>
                    <div class="col-lg-11">
                      <textarea style="width: calc(100% + 38px);" class="form-control" rows="3" name="note" id="" cols="30" rows="10"><?= old('note', $result['note']) ?></textarea>
                      <?php error('note') ?>
                    </div>
                  </div>

                  <?php
                  $stmt = $pdo->prepare(" SELECT is_completed FROM expenses WHERE fyear = year(CURDATE()) AND id = :id");
                  $stmt->bindParam(":id", $id);
                  $stmt->execute();
                  $rows = $stmt->fetch();

                  ?>

                  <?php

                  // if The Bond is Completed do show the option to edit it a gain to not completed 

                  if ($rows['is_completed'] == 0) { ?>
                    <div class="row mt-5">
                      <label for="" class="form-label col-sm-1">حالة السند : </label>
                      <div class="con" style="display: flex; background-color: #97ccd791; align-items: center; justify-content: center; width: calc(100% - 9%); margin-bottom: 25px;">
                        <div class="col-sm-1">
                          <input type="radio" class="form-check-input" name="is_completed" value="0" <?= $rows['is_completed'] == 0 ? ' checked' : '' ?>>
                        </div>
                        <label for="" class="form-label col-sm-4">غير مكتمل</label>
                        <div class="col-sm-1">
                          <input type="radio" class="form-check-input" name="is_completed" value="1" <?= $rows['is_completed'] == 1 ? ' checked' : '' ?>>
                        </div>
                        <label for="" class="form-label col-sm-4">مكتمل</label>
                      </div>


                    <?php }  ?>



                    <div class="row mt-3">
                      <label for="" class="form-label col-sm-11"></label>
                      <div class="col-lg-1">
                        <input type="submit" name="save" class="btn btn-primary" value="تعديل" style="width: 100px;">
                      </div>
                    </div>

                    </div>
                </div>
              </div>
    </form>
  <?php
          } elseif ($do == "ViewExpense") {
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            $fyear = isset($_GET['fyear']) ? intval($_GET['fyear']) : 0;

            if ($id <= 0) {
              echo "<div class='container mt-3'>";
              echo "<div class='alert alert-danger'>رقم سند الصرف $id غير موجود</div>";
              echo "<div class='alert alert-info'>سيتم تحويلك لصفحة بيانات الصرف</div>";
              echo "</div>";
              header("refresh:3; url=expenses.php?do=Expenses");
              exit;
            }

            $stmt = $pdo->prepare("
        SELECT expenses.fyear, expenses.id, expenses.fmonth, beneficiaries.beneficiary_number, 
               beneficiaries_types.beneficiary, beneficiaries.full_name, items.item_name, 
               expenses.money_expensed, expenses.computer_id, expenses.is_completed, 
               expenses.reason, expenses.note, expenses.created_at, expenses.created_by, 
               expenses.updated_at, expenses.updated_by, expenses.last_expensed
        FROM expenses
        LEFT JOIN beneficiaries ON beneficiaries.id = expenses.beneficiary_id
        LEFT JOIN items ON items.id = expenses.itemid
        LEFT JOIN beneficiaries_types ON beneficiaries_types.beneficiary_id = expenses.beneficiary_type
        WHERE expenses.id = :id AND expenses.fyear = :fyear
    ");

            $stmt->bindParam(":id", $id);
            $stmt->bindParam(":fyear", $fyear);
            $stmt->execute();

            if ($stmt->rowCount() == 0) {
              echo "<div class='container mt-3'>";
              echo "<div class='alert alert-danger'>لا يوجد سند برقم: " . $id . "</div>";
              echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المصروفات</div>";
              echo "</div>";
              header("refresh:3; url=expenses.php?do=Expenses");
              exit;
            }

            $rows = $stmt->fetch();
  ?>
    <div class='container mt-4'>
      <!-- Header Card -->
      <div class="card shadow-sm mb-4">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center">
            <h3 class="mb-0 text-primary">
              <i class="fa-solid fa-file-invoice me-2"></i>تفاصيل السند رقم [<?= $rows['id'] ?>/<?= $rows['fyear'] ?>]
            </h3>
            <div class="d-flex align-items-center">
              <i class="fa-solid fa-user text-secondary me-2"></i>
              <span class="fw-bold"><?= $_SESSION['username'] ?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Details Card -->
      <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
          <i class="fas fa-info-circle me-2"></i>معلومات السند
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-bordered mb-0">
              <tr>
                <th class="bg-light" style="width:250px;">السنة المالية</th>
                <td><?= $rows['fyear'] ?> م</td>
              </tr>
              <tr>
                <th class="bg-light">رقم السند</th>
                <td><?= $rows['id'] ?></td>
              </tr>
              <tr>
                <th class="bg-light">الشهر</th>
                <td><?= passMonthNumber($rows['fmonth']) ?></td>
              </tr>
              <tr>
                <th class="bg-light">نوع المستفيد</th>
                <td><?= $rows['beneficiary'] ?></td>
              </tr>
              <tr>
                <th class="bg-light">رقم المستفيد</th>
                <td><?= $rows['beneficiary_number'] ?></td>
              </tr>
              <tr>
                <th class="bg-light">إسم المستفيد</th>
                <td><?= $rows['full_name'] ?></td>
              </tr>
              <tr>
                <th class="bg-light">البند</th>
                <td><?= $rows['item_name'] ?></td>
              </tr>
              <tr>
                <th class="bg-light">المبلغ المصروف</th>
                <td><?= number_format($rows['money_expensed'], 3) ?></td>
              </tr>
              <tr>
                <th class="bg-light">رقم الحاسب</th>
                <td><?= empty($rows['computer_id']) ? "<span class='text-muted'>لم يتم تسجيله بعد</span>" : $rows['computer_id'] ?></td>
              </tr>
              <tr>
                <th class="bg-light">حالة الصرف</th>
                <td>
                  <?php if ($rows['is_completed'] == 0): ?>
                    <span class='badge bg-danger'>غير مكتمل</span>
                  <?php else: ?>
                    <span class='badge bg-success'>مكتمل</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <th class="bg-light">البيان</th>
                <td><?= $rows['reason'] ?></td>
              </tr>
              <tr>
                <th class="bg-light">ملاحظات</th>
                <td><?= $rows['note'] ?></td>
              </tr>
              <tr>
                <th class="bg-light">تاريخ إعداد السند</th>
                <td><?= print_my_date($rows['created_at']) ?></td>
              </tr>
              <tr>
                <th class="bg-light">قام بإعداد السند</th>
                <td><?= staff_name($pdo, $rows['created_by']) ?></td>
              </tr>
              <tr>
                <th class="bg-light">تاريخ تعديل السند</th>
                <td><?= print_my_date($rows['updated_at']) ?></td>
              </tr>
              <tr>
                <th class="bg-light">قام بتعديل السند</th>
                <td><?= staff_name($pdo, $rows['updated_by'], "update") ?></td>
              </tr>
              <tr>
                <th class="bg-light">تاريخ الصرف النهائي للمستفيد</th>
                <td>
                  <?php if ($rows['last_expensed'] == "NULL"): ?>
                    <span class="text-warning">في إنتظار التعديل على بيانات الصرف حتى يكتمل...</span>
                  <?php else: ?>
                    <?= print_my_date($rows['last_expensed']) ?>
                  <?php endif; ?>
                </td>
              </tr>
            </table>
          </div>
        </div>
        <div class="card-footer text-center">
          <a href="expenses.php?do=Expenses" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i>عودة للمصروفات
          </a>
          <a href="expenses.php?do=EditRealExpense&id=<?= $rows['id'] ?>&fyear=<?= $rows['fyear'] ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-edit me-1"></i>تعديل السند
          </a>
        </div>
      </div>
    </div>


<?php
  } elseif ($do == "EmptyExpense") {

            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            $fyear = isset($_GET['fyear']) ? intval($_GET['fyear']) : 0;

            if ($id <= 0) {
              echo "<div class='container mt-3'>";
              echo "<div class='alert alert-danger'>رقم السند غير موجود</div>";
              echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
              echo "</div>";
              header("refresh:3; url=bonds.php?do=Bonds");
              exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM expenses WHERE id = :id AND fyear = :fyear");
            $stmt->bindParam(":id", $id, PDO::PARAM_INT);
            $stmt->bindParam(":fyear", $fyear, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() == 0) {
              echo "<div class='container mt-3'>";
              echo "<div class='alert alert-danger'>لا توجد بيانات سند بهذا الرقم: " . htmlspecialchars($id) . "</div>";
              echo "<div class='alert alert-info'>سيتم تحويلك لصفحة السندات</div>";
              echo "</div>";
              header("refresh:3; url=bonds.php?do=Bonds");
              exit;
            }

            try {
              $null = NULL;
              $is_booked = 1;
              $completed = 0;
              $booked_by = $_SESSION['username'];

              // ✅ Begin transaction (so clearing and deleting happen together)
              $pdo->beginTransaction();

              // 1️⃣ Empty the expense record
              $sql = "UPDATE expenses SET
                    fmonth = :fmonth,
                    beneficiary_type = :btype,
                    itemid = :itemid,
                    beneficiary_id = :bid,
                    money_expensed = :money_expensed,
                    computer_id = :computer,
                    sday = :sday,
                    smonth = :smonth,
                    syear = :syear,
                    eday = :eday,
                    emonth = :emonth,
                    eyear = :eyear,
                    reason = :reason,
                    note = :note,
                    created_at = :created_at,
                    created_by = :created_by,
                    updated_at = :updated_at,
                    updated_by = :updated_by,
                    is_completed = :iscompleted,
                    is_booked = :isbooked,
                    booked_by = :booked_by
                WHERE id = :id AND fyear = :fyear";

              $stmt = $pdo->prepare($sql);

              $stmt->bindParam(":fmonth", $null);
              $stmt->bindParam(":btype", $null);
              $stmt->bindParam(":itemid", $null);
              $stmt->bindParam(":bid", $null);
              $stmt->bindParam(":money_expensed", $null);
              $stmt->bindParam(":computer", $null);
              $stmt->bindParam(":sday", $null);
              $stmt->bindParam(":smonth", $null);
              $stmt->bindParam(":syear", $null);
              $stmt->bindParam(":eday", $null);
              $stmt->bindParam(":emonth", $null);
              $stmt->bindParam(":eyear", $null);
              $stmt->bindParam(":reason", $null);
              $stmt->bindParam(":note", $null);
              $stmt->bindParam(":created_at", $null);
              $stmt->bindParam(":created_by", $null);
              $stmt->bindParam(":updated_at", $null);
              $stmt->bindParam(":updated_by", $null);
              $stmt->bindParam(":iscompleted", $completed, PDO::PARAM_INT);
              $stmt->bindParam(":isbooked", $is_booked, PDO::PARAM_INT);
              $stmt->bindParam(":booked_by", $booked_by);
              $stmt->bindParam(":id", $id, PDO::PARAM_INT);
              $stmt->bindParam(":fyear", $fyear, PDO::PARAM_INT);

              $stmt->execute();
              $affected = $stmt->rowCount();

              // 2️⃣ If the expense was cleared, delete related request record(s)
              if ($affected > 0) {
                $delReq = $pdo->prepare("DELETE FROM request WHERE expense_id = :expense_id AND fyear = :fyear");
                $delReq->bindParam(":expense_id", $id, PDO::PARAM_INT);
                $delReq->bindParam(":fyear", $fyear, PDO::PARAM_INT);
                $delReq->execute();

                // Commit both operations
                $pdo->commit();

                $_SESSION['success'] = 'تم تفريغ بيانات السند رقم ' . htmlspecialchars($id) . ' وحذف الطلبات المرتبطة به بنجاح.';
                header('Location: bonds.php?do=Bonds');
                exit;
              } else {
                // Nothing changed — rollback
                $pdo->rollBack();
                $_SESSION['warning'] = 'لم يتم تفريغ بيانات السند.';
                header('Location: bonds.php?do=Bonds');
                exit;
              }
            } catch (PDOException $e) {
              if ($pdo->inTransaction()) {
                $pdo->rollBack();
              }
              $_SESSION['danger'] = 'لا يمكن تفريغ السند في حال تم تصديره للتدقيق.';
              header('Location: bonds.php?do=Bonds');
              exit;
            }
          }

          include  "includes/footer.php";
        } else {
          header("location: index.php");
        }


        ob_end_flush();

?>