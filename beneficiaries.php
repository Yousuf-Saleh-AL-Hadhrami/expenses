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

  $do = isset($_GET['do']) ? $_GET['do'] : 'Beneficiaries';

  if ($do == "Beneficiaries") {

    echo "<div class='container mt-4'>"; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="fw-bold text-primary"><i class="fa-solid fa-hand-holding-heart"></i> المستفيديون</h3>
      <?php
      $sql = "SELECT COUNT(*) AS count FROM beneficiaries";
      $stmt = $pdo->prepare($sql);
      $stmt->execute();
      $res = $stmt->fetch();
      $count = $res['count'];
      ?>
      <div>
        <span class="badge bg-secondary fs-6">[ <?= $count; ?> ]</span>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <form action="" method="POST">
          <div class="row align-items-center">
            <div class="col-auto">
              <label class="fw-bold"><i class="fa-solid fa-search"></i> بحث :</label>
            </div>
            <div class="col">
              <input type="search" name="bname" id="bdetails" class="form-control" placeholder="بحث بإسم المستفيد أو رقمه أو هاتفه ...">
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="d-flex justify-content-between mb-3">
      <a href="beneficiaries.php?do=AddBeneficiary" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> إضافة مستفيد
      </a>
    </div>

    <?php

    $sql = " SELECT * FROM beneficiaries ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $res = $stmt->fetchAll();

    if ($stmt->rowCount() > 0) { ?>

      <div id="show_beneficiaries">
        <?php
        if (isset($_SESSION['success'])) {
          echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
              ' . $_SESSION['success'] . '
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
          unset($_SESSION['success']);
          echo '<meta http-equiv="refresh" content="3;url=beneficiaries.php?do=Beneficiaries">';
        }

        if (isset($_SESSION['warning'])) {
          echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
              ' . $_SESSION['warning'] . '
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
          unset($_SESSION['warning']);
          echo '<meta http-equiv="refresh" content="3;url=beneficiaries.php?do=Beneficiaries">';
        }
        ?>

        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white fw-bold">
            <i class="fa-solid fa-table me-2"></i>قائمة المستفيدين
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
                  echo "<td>" . $x . "</td>";
                  echo "<td><span class='badge bg-secondary'>" . $arr['beneficiary_number'] . "</span></td>";
                  echo "<td>" . $arr['full_name'] . "</td>";
                  echo "<td>" . ($arr['rnumber'] ?: '-') . "</td>";
                  echo "<td>" . ($arr['phone'] ?: '-') . "</td>";
                  echo "<td class='message-cell' title='" . $arr['note'] . "'>" . ($arr['note'] ?: '-') . "</td>";
                  echo "<td>";
                  if ($arr['updated_at'] == NULL) {
                    echo "<span class='text-muted'>لا يوجد</span>";
                  } else {
                    echo "<span class='text-primary'>" . print_my_date($arr['updated_at']) . "</span>";
                  }
                  echo "</td>";
                  echo "<td>";
                  if ($arr['updated_by'] == NULL) {
                    echo "<span class='text-muted'>لا يوجد</span>";
                  } else {
                    echo "<span class='text-secondary'>" . staff_name($pdo, $arr['updated_by']) . "</span>";
                  }
                  echo "</td>";
                  echo "<td>";
                  echo "<div class='btn-group btn-group-sm'>";
                  echo "<a class='btn btn-outline-success' href='beneficiaries.php?do=ViewBeneficiary&id=" . $arr['id'] . "' title='عرض تفاصيل المستفيد'><i class='fa fa-eye'></i></a>";
                  echo "<a class='btn btn-outline-info' href='beneficiaries.php?do=AddItems&id=" . $arr['id'] . "' title='تخصيص بنود'><i class='fa fa-plus'></i></a>";
                  echo "<a class='btn btn-outline-primary' href='beneficiaries.php?do=EditBeneficiary&id=" . $arr['id'] . "' title='تعديل'><i class='fa fa-edit'></i></a>";
                  if ($_SESSION['role'] == 1) {
                    echo "<a class='btn btn-outline-danger confirm' href='beneficiaries.php?do=DeleteBeneficiary&id=" . $arr['id'] . "' title='حذف'><i class='fa fa-trash'></i></a>";
                  }
                  echo "</div>";
                  echo "</td>";
                  echo "</tr>";

                  $x++;
                }

                echo "</tbody>";
                echo "</table>";
                echo "</div>";
                echo "</div>";
                echo "</div>";
              } else {

                echo '<div class="container mt-3">';
                echo '<div class="alert alert-danger mt-2">لا يوجد مستفيديون</div>';
                echo '</div>';
              }

              echo "</div>";
            } elseif ($do == 'AddBeneficiary') {

              if ($_SERVER['REQUEST_METHOD'] == "POST") {

                $beneficiary_number = clearInput($_POST['beneficiary_number']);
                $bname = clearInput($_POST['bname']);
                $rnumber = isset($_POST['rnumber']) && empty($_POST['rnumber']) ? NULL : clearInput($_POST['rnumber']);
                $btype = clearInput($_POST['btype']);
                $phone = clearInput($_POST['phone']);
                $note = clearInput($_POST['note']);

                $formErrors = array();

                if (empty($beneficiary_number)) {

                  $formErrors['beneficiary_number']['error1'] = 'يجب إدخال رقم المستفيد';
                }

                if (! empty($beneficiary_number)) {


                  if (! is_numeric($beneficiary_number)) {

                    $formErrors['beneficiary_number']['error2'] = 'رقم المستفيد يجب أن يكون رقم وليس نص';
                  }
                }

                if (empty($btype)) {

                  $formErrors['btype']['error1'] = 'يجب إختيار نوع المستفيد';
                }



                if (! empty($beneficiary_number)) {

                  $check1 = checkBenificiary("beneficiary_number", "beneficiaries", $beneficiary_number, $pdo);

                  // check in all tables
                  if ($check1 > 0) {

                    $formErrors['beneficiary_number']['error3'] = 'رقم المستفيد مكررر ومسجل سابقا';
                  }
                }


                if (empty($bname)) {

                  $formErrors['bname']['error1'] = 'يجب إدخال إسم المستفيد';
                }


                if (! empty($bname) && ! is_string($bname)) {

                  $formErrors['bname']['error2'] = 'إسم المستفيد يجب أن يكون نص وليس رقم';
                }


                // Validate Registration Number

                if (! empty($rnumber)) {

                  if (! is_numeric($rnumber)) {

                    $formErrors['rnumber']['error1'] = 'رقم السجل التجاري يجب أن يكون رقم وليس نص';
                  }

                  $numericPhone = preg_replace('/[^0-9]/', '', $rnumber);

                  if (strlen($numericPhone) > 10) {

                    $formErrors['rnumber']['error2'] = 'رقم السجل التجاري يقبل 10 أرقام كحد أقصى';
                  }


                  if (isFieldRegistered($pdo, "rnumber", $rnumber)) {

                    $formErrors['rnumber']['error3'] = 'رقم السجل التجاري مسجل سابقا لمستفيد';
                  }
                }



                if (! empty($phone)) {

                  if (! is_numeric($phone)) {

                    $formErrors['phone']['error2'] = 'هاتف المستفيد يجب أن يكون رقم وليس نص';
                  }

                  $numericPhone = preg_replace('/[^0-9]/', '', $phone);

                  if (strlen($numericPhone) > 10) {

                    $formErrors['phone']['error3'] = 'هاتف المستفيد يقبل 10 أرقام كحد أقصى';
                  }


                  if (isFieldRegistered($pdo, "phone", $phone)) {

                    $formErrors['phone']['error4'] = 'رقم الهاتف مسجل سابقا لمستفيد';
                  }
                }


                if (empty($formErrors)) {

                  // insert to database 

                  $created_at = date("Y-m-d H:i:s");
                  $updated_at = NULL;

                  try {
                    // Prepare the query.
                    $query = ' INSERT INTO beneficiaries (beneficiary_number , btype_id  , full_name , rnumber , note , phone , created_at, updated_at) 
                   VALUES (:bnumber , :btype, :bname, :rnumber, :note , :phone , :created_at, :updated_at)';

                    $statement = $pdo->prepare($query);

                    // Bind the parameters to the query.
                    $statement->bindParam(':bnumber', $beneficiary_number);
                    $statement->bindParam(':btype', $btype);
                    $statement->bindParam(':bname', $bname);
                    $statement->bindParam(':rnumber', $rnumber);
                    $statement->bindParam(':note', $note);
                    $statement->bindParam(':phone', $phone);
                    $statement->bindParam(':created_at', $created_at);
                    $statement->bindParam(':updated_at', $updated_at);

                    // Execute the query.
                    $statement->execute();

                    // Check if the query was successful.
                    if ($statement->rowCount() > 0) {
                      // Set a success message in the session variable.
                      $_SESSION['success'] = '<p class="alert alert-success">تم إضافة بيانات المستفيد</p>';

                      // Redirect to the users.php page.
                      header('Location: beneficiaries.php?do=Beneficiaries');
                      exit;
                    }
                  } catch (PDOException $e) {
                    // Display an error message.
                    echo $e->getMessage();
                  }
                }
              }
                ?>
                <div class="container mt-4">
                  <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                      <h5 class="card-title mb-0"><i class="fa-solid fa-user-plus me-2"></i>إضافة مستفيد جديد</h5>
                    </div>
                    <div class="card-body">
                      <form action="<?php $_SERVER['PHP_SELF']; ?>" method="post">

                        <div class="row g-3 mb-3">
                          <div class="col-md-6">
                            <label class="form-label fw-bold">رقم المستفيد <span class="text-danger">*</span></label>
                            <input type="text" name="beneficiary_number" class="form-control" autocomplete="off" value="<?php old('beneficiary_number') ?>">
                            <?php error('beneficiary_number') ?>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label fw-bold">نوع المستفيد <span class="text-danger">*</span></label>
                            <select name="btype" id="btype" class="form-select">
                              <option value="">-- اختر نوع المستفيد --</option>
                              <?php
                              $sql = "SELECT * FROM beneficiaries_types";
                              $stmt = $pdo->prepare($sql);
                              $row = $stmt->execute();
                              while ($rows = $stmt->fetch()) {
                                echo "<option value='" . $rows['beneficiary_id'] . "'";
                                if (isset($_POST['btype']) && $rows['beneficiary_id'] == $_POST['btype']) {
                                  echo " selected";
                                }
                                echo ">" . $rows['beneficiary'] . "</option>";
                              }
                              ?>
                            </select>
                            <?php error('btype') ?>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label fw-bold">إسم المستفيد كامل <span class="text-danger">*</span></label>
                            <input type="text" name="bname" class="form-control" autocomplete="off" placeholder="الإسم الكامل للمستفيد" value="<?php old('bname') ?>">
                            <?php error('bname') ?>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label fw-bold">رقم السجل التجاري</label>
                            <input type="text" name="rnumber" class="form-control" id="rnumber" autocomplete="off" placeholder="اختياري" value="<?php old('rnumber') ?>">
                            <?php error('rnumber') ?>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label fw-bold">هاتف المستفيد</label>
                            <input type="text" name="phone" class="form-control" autocomplete="off" placeholder="رقم الهاتف" value="<?php old('phone') ?>">
                            <?php error('phone') ?>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label fw-bold">ملاحظات</label>
                            <textarea name="note" class="form-control" rows="3" placeholder="أي ملاحظات إضافية..."><?php old('note') ?></textarea>
                          </div>
                        </div>

                        <div class="text-end">
                          <button type="submit" name="save" class="btn btn-primary">
                            <i class="fa-solid fa-save me-2"></i>حفظ
                          </button>
                          <a href="beneficiaries.php?do=Beneficiaries" class="btn btn-secondary">
                            <i class="fa-solid fa-times me-2"></i>إلغاء
                          </a>
                        </div>

                      </form>
                    </div>
                  </div>
                </div>
              <?php

            } elseif ($do == "EditBeneficiary") {

              if ($_SERVER['REQUEST_METHOD'] == "POST") {

                $id = clearInput($_POST['id']);
                $beneficiary_number = clearInput($_POST['beneficiary_number']);
                $old_beneficiary_number = clearInput($_POST['old_beneficiary_number']);
                $bname = clearInput($_POST['bname']);
                $rnumber = isset($_POST['rnumber']) && empty($_POST['rnumber']) ? NULL : clearInput($_POST['rnumber']);
                $btype = clearInput($_POST['btype']);
                $phone = clearInput($_POST['phone']);
                $note = clearInput($_POST['note']);

                $formErrors = array();

                if (empty($beneficiary_number)) {

                  $formErrors['beneficiary_number']['error1'] = 'يجب إدخال رقم المستفيد';
                }

                if (! empty($beneficiary_number)) {


                  if (! is_numeric($beneficiary_number)) {

                    $formErrors['beneficiary_number']['error2'] = 'رقم المستفيد يجب أن يكون رقم وليس نص';
                  }
                }

                if (empty($btype)) {

                  $formErrors['btype']['error1'] = 'يجب إختيار نوع المستفيد';
                }

                if (! empty($beneficiary_number)) {

                  $check1 = isSerialIdExists($pdo, "beneficiaries", "beneficiary_number", $beneficiary_number, $old_beneficiary_number);

                  // check in all tables
                  if ($check1 > 0) {

                    $formErrors['beneficiary_number']['error3'] = 'رقم المستفيد مكررر ومسجل سابقا';
                  }
                }


                if (empty($bname)) {

                  $formErrors['bname']['error1'] = 'يجب إدخال إسم المستفيد';
                }


                if (! empty($bname) && ! is_string($bname)) {

                  $formErrors['bname']['error2'] = 'إسم المستفيد يجب أن يكون نص وليس رقم';
                }



                // Validate Registration Number

                // Validate Registration Number

                if (! empty($rnumber)) {

                  if (! is_numeric($rnumber)) {

                    $formErrors['rnumber']['error1'] = 'رقم السجل التجاري يجب أن يكون رقم وليس نص';
                  }

                  $numericPhone = preg_replace('/[^0-9]/', '', $rnumber);

                  if (strlen($numericPhone) > 10) {

                    $formErrors['rnumber']['error2'] = 'رقم السجل التجاري يقبل 10 أرقام كحد أقصى';
                  }


                  if (isFieldRegisteredForUpdate($pdo, "rnumber", $rnumber, $id)) {

                    $formErrors['rnumber']['error3'] = 'رقم السجل التجاري مسجل سابقا لمستفيد';
                  }
                }

                //    if(empty($phone)){
                //     $formErrors['phone']['error1'] = 'يجب إدخال رقم هاتف المستفيد';
                //  }

                if (! empty($phone)) {

                  if (! is_numeric($phone)) {

                    $formErrors['phone']['error2'] = 'هاتف المستفيد يجب أن يكون رقم وليس نص';
                  }

                  $numericPhone = preg_replace('/[^0-9]/', '', $phone);

                  if (strlen($numericPhone) > 10) {

                    $formErrors['phone']['error3'] = 'هاتف المستفيد يقبل 10 أرقام كحد أقصى';
                  }


                  if (isFieldRegisteredForUpdate($pdo, "phone", $phone, $id)) {

                    $formErrors['phone']['error4'] = 'رقم الهاتف مسجل سابقا لمستفيد';
                  }
                }


                if (empty($formErrors)) {

                  // Update to database 

                  $updated_at = date("Y-m-d H:i:s");
                  $updated_by = $_SESSION['username'];

                  $query = " UPDATE beneficiaries SET beneficiary_number = :bnumber ,
                                         btype_id =  :btypeid ,
                                         full_name = :fullname,
                                         rnumber = :rnumber,
                                         phone = :phone ,
                                         note = :note
                                         WHERE id = :id ";

                  $stmt = $pdo->prepare($query);
                  $stmt->bindParam(":bnumber", $beneficiary_number);
                  $stmt->bindParam(":btypeid", $btype);
                  $stmt->bindParam(":fullname", $bname);
                  $stmt->bindParam(":rnumber", $rnumber);
                  $stmt->bindParam(":phone", $phone);
                  $stmt->bindParam(":note", $note);
                  // $stmt->bindParam(":updated_at", $updated_at);
                  // $stmt->bindParam(":updated_by", $updated_by);
                  $stmt->bindParam(":id", $id);
                  $stmt->execute();
                  $count = $stmt->rowCount();

                  if ($count > 0) {

                    // Update updated_at if any rows affected by the query

                    $stmt = $pdo->prepare(" UPDATE beneficiaries SET updated_at = :updated_at ,updated_by = :updated_by WHERE id = :id");
                    $stmt->bindParam(":updated_at", $updated_at);
                    $stmt->bindParam(":updated_by", $updated_by);
                    $stmt->bindParam(":id", $id);
                    $stmt->execute();

                    $_SESSION['success'] = '<p class="alert alert-success">تم تحديث بيانات المستفيد</p>';

                    header("location: beneficiaries.php?do=Beneficiaries");
                    exit;
                  } else {

                    $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم تحديث أي بيانات</p>';

                    header("location: beneficiaries.php?do=Beneficiaries");
                    exit;
                  }
                }
              }

              $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

              if ($id <= 0) {

                // Handle invalid or missing ID
                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'>رقم المستفيد غير موجود</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المستفيدون</div>";
                echo "</div>";

                header("refresh:3; url=beneficiaries.php?do=Beneficiaries");
                exit;
              }

              $stmt = $pdo->prepare(" SELECT * FROM Beneficiaries WHERE id = ?");
              $stmt->bindParam(1, $id);
              $stmt->execute();
              $count = $stmt->rowCount();

              if ($count == 0) {

                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'> لا توجد بيانات مستفيد مسجل بهذا الرقم : " . $id . "</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المستفيديون</div>";
                echo "</div>";

                header("refresh:3; url=beneficiaries.php?do=Beneficiaries");
                exit;
              }

              $arr = $stmt->fetch();

              ?>
                <div class="container mt-4">
                  <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                      <h5 class="card-title mb-0"><i class="fa-solid fa-user-edit me-2"></i>تعديل بيانات المستفيد</h5>
                    </div>
                    <div class="card-body">
                      <form action="<?php $_SERVER['PHP_SELF']; ?>" method="post">
                        <input type="hidden" name="id" value="<?php echo $arr['id'] ?>">
                        <input type="hidden" name="old_beneficiary_number" value="<?php old('beneficiary_number', $arr['beneficiary_number']) ?>">

                        <div class="row g-3 mb-3">
                          <div class="col-md-6">
                            <label class="form-label fw-bold">رقم المستفيد <span class="text-danger">*</span></label>
                            <input type="text" name="beneficiary_number" class="form-control" autocomplete="off" value="<?php old('beneficiary_number', $arr['beneficiary_number']) ?>">
                            <?php error('beneficiary_number') ?>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label fw-bold">نوع المستفيد <span class="text-danger">*</span></label>
                            <select name="btype" id="btype" class="form-select">
                              <option value="">-- اختر نوع المستفيد --</option>
                              <?php
                              $sql = "SELECT * FROM beneficiaries_types";
                              $stmt = $pdo->prepare($sql);
                              $stmt->execute();

                              while ($rows = $stmt->fetch()) {
                                $selected = '';
                                if (isset($_POST['btype']) && $_POST['btype'] == $rows['beneficiary_id']) {
                                  $selected = ' selected';
                                } elseif (!isset($_POST['btype']) && $rows['beneficiary_id'] == $arr['btype_id']) {
                                  $selected = ' selected';
                                }
                                echo '<option value="' . $rows['beneficiary_id'] . '"' . $selected . '>' . $rows['beneficiary'] . '</option>';
                              }
                              ?>
                            </select>
                            <?php error('btype') ?>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label fw-bold">إسم المستفيد كامل <span class="text-danger">*</span></label>
                            <input type="text" name="bname" class="form-control" autocomplete="off" placeholder="الإسم الكامل للمستفيد" value="<?php old('bname', $arr['full_name']) ?>">
                            <?php error('bname') ?>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label fw-bold">رقم السجل التجاري</label>
                            <input type="text" name="rnumber" class="form-control" id="rnumber" autocomplete="off" placeholder="اختياري" value="<?php old('rnumber', $arr['rnumber']) ?>">
                            <?php error('rnumber') ?>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label fw-bold">هاتف المستفيد</label>
                            <input type="text" name="phone" class="form-control" autocomplete="off" placeholder="رقم الهاتف" value="<?php old('phone', $arr['phone']) ?>">
                            <?php error('phone') ?>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label fw-bold">ملاحظات</label>
                            <textarea name="note" class="form-control" rows="3" placeholder="أي ملاحظات إضافية..."><?php old('note', $arr['note']) ?></textarea>
                          </div>
                        </div>

                        <div class="text-end">
                          <button type="submit" name="save" class="btn btn-primary">
                            <i class="fa-solid fa-save me-2"></i>حفظ التعديلات
                          </button>
                          <a href="beneficiaries.php?do=Beneficiaries" class="btn btn-secondary">
                            <i class="fa-solid fa-times me-2"></i>إلغاء
                          </a>
                        </div>

                      </form>
                    </div>
                  </div>
                </div>
              <?php

            } elseif ($do == "AddItems") {

              if ($_SERVER['REQUEST_METHOD'] == 'POST') {

                $itemid = clearInput($_POST['itemid']);
                $bid = clearInput($_POST['bid']);
                $btype = clearInput($_POST['btype']);

                $formErrors = [];

                if (empty($itemid) || $itemid == ' ') {

                  $formErrors['itemid']['error1'] = 'يجب إختيار نوع البند';
                }

                if (empty($bid)) {

                  $formErrors['bid']['error1'] = 'رقم المستفيد غير موجود';
                }

                if (empty($btype)) {

                  $formErrors['btype']['error1'] = 'نوع المستفيد غير موجود';
                }



                if (empty($formErrors)) {

                  // Insert The Data to items_beneficiaries table

                  $query = " INSERT INTO items_beneficiaries (itemid , beneficiary_id , btype) VALUES (:val1 , :val2 , :val3 ) ";
                  $stmt = $pdo->prepare($query);
                  $stmt->bindParam(":val1", $itemid);
                  $stmt->bindParam(":val2", $bid);
                  $stmt->bindParam(":val3", $btype);

                  $stmt->execute();

                  $count = $stmt->rowCount();

                  if ($count > 0) {

                    $_SESSION['success'] = '<p class="alert alert-success">تم إضافة البند للمستفيد</p>';

                    header("location: beneficiaries.php?do=Beneficiaries");
                    exit;
                  } else {

                    $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم إضافة البند للمستفيد</p>';

                    header("location: beneficiaries.php?do=Beneficiaries");

                    exit;
                  }
                }
              }


              $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

              if ($id <= 0) {

                // Handle invalid or missing ID
                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'>رقم المستفيد غير موجود</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المستفيدون</div>";
                echo "</div>";

                header("refresh:3; url=beneficiaries.php?do=Beneficiaries");
                exit;
              }

              $stmt = $pdo->prepare(" SELECT * FROM Beneficiaries WHERE id = ?");
              $stmt->bindParam(1, $id);
              $stmt->execute();
              $count = $stmt->rowCount();

              if ($count == 0) {

                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'> لا توجد بيانات مستفيد مسجل بهذا الرقم : " . $id . "</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المستفيديون</div>";
                echo "</div>";

                header("refresh:3; url=beneficiaries.php?do=Beneficiaries");
                exit;
              }


              // Select Beneficiary Type From beneficiaries table

              $stmt = $pdo->prepare(" SELECT btype_id AS xx FROM beneficiaries WHERE id = :id");
              $stmt->bindParam(":id", $id);
              $stmt->execute();
              $myres = $stmt->fetch();

              ?>

                <div class="container mt-4">
                  <?php
                  $stmt = $pdo->prepare("SELECT full_name FROM beneficiaries WHERE id = :id");
                  $stmt->bindParam(":id", $id);
                  $stmt->execute();
                  $rows = $stmt->fetch();
                  $fullname = $rows['full_name'];
                  ?>

                  <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                      <h5 class="card-title mb-0">
                        <i class="fa-solid fa-plus-circle me-2"></i>تخصيص بنود للمستفيد:
                        <span class="badge bg-light text-dark ms-2"><?= $fullname ?></span>
                      </h5>
                    </div>
                    <div class="card-body">
                      <form action="<?php $_SERVER['PHP_SELF']; ?>" method="POST">
                        <div class="row g-3 align-items-end">
                          <div class="col-md-8">
                            <label class="form-label fw-bold">اختر البند <span class="text-danger">*</span></label>
                            <select name="itemid" class="form-select">
                              <option value="">-- اختر البند --</option>
                              <?php
                              $sql = "SELECT * FROM items WHERE id NOT IN (SELECT itemid FROM items_beneficiaries WHERE beneficiary_id = :id)";
                              $stmt = $pdo->prepare($sql);
                              $stmt->bindParam("id", $id);
                              $stmt->execute();
                              $res = $stmt->fetchAll();

                              foreach ($res as $rows) {
                                echo "<option value='" . $rows['id'] . "'>" . $rows['item_name'] . "</option>";
                              }
                              ?>
                            </select>
                            <?= error('itemid'); ?>

                            <input type="hidden" name="bid" value="<?= $id ?>">
                            <input type="hidden" name="btype" value="<?= $myres['xx'] ?>">
                            <?= error('bid'); ?>
                          </div>

                          <div class="col-md-4">
                            <button type="submit" class="btn btn-success w-100">
                              <i class="fa-solid fa-plus me-2"></i>إضافة البند
                            </button>
                          </div>
                        </div>
                      </form>

                      <hr class="my-4">

                      <div class="text-end">
                        <a href="beneficiaries.php?do=ViewBeneficiary&id=<?= $id ?>" class="btn btn-primary">
                          <i class="fa-solid fa-eye me-2"></i>عرض تفاصيل المستفيد
                        </a>
                        <a href="beneficiaries.php?do=Beneficiaries" class="btn btn-secondary">
                          <i class="fa-solid fa-arrow-right me-2"></i>عودة للقائمة
                        </a>
                      </div>
                    </div>
                  </div>
                </div>

              <?php

            } elseif ($do == "ViewBeneficiary") {

              $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

              if ($id <= 0) {

                // Handle invalid or missing ID
                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'>رقم المستفيد غير موجود</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المستفيدون</div>";
                echo "</div>";

                header("refresh:3; url=beneficiaries.php?do=Beneficiaries");
                exit;
              }

              $stmt = $pdo->prepare(" SELECT * FROM Beneficiaries WHERE id = ?");
              $stmt->bindParam(1, $id);
              $stmt->execute();
              $count = $stmt->rowCount();

              if ($count == 0) {

                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'> لا توجد بيانات مستفيد مسجل بهذا الرقم : " . $id . "</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المستفيديون</div>";
                echo "</div>";

                header("refresh:3; url=beneficiaries.php?do=Beneficiaries");
                exit;
              }
              ?>

                <div class="container mt-4">
                  <div class="card shadow-sm">
                    <div class="card-header bg-info text-white">
                      <h5 class="card-title mb-0">
                        <i class="fa-solid fa-user-circle me-2"></i>تفاصيل المستفيد
                      </h5>
                    </div>
                    <div class="card-body">
                      <?php
                      $sql = "SELECT beneficiaries.beneficiary_number, beneficiaries.full_name, beneficiaries.rnumber, beneficiaries.phone 
                    FROM beneficiaries 
                    WHERE beneficiaries.id = :id";
                      $stmt = $pdo->prepare($sql);
                      $stmt->bindParam(":id", $id);
                      $stmt->execute();
                      $rows = $stmt->fetch();

                      // Get The items Related to the Current Beneficiary 
                      $sql = "SELECT item_name 
                    FROM items 
                    INNER JOIN items_beneficiaries ON items.id = items_beneficiaries.itemid 
                    WHERE items_beneficiaries.beneficiary_id = :id";
                      $stmt = $pdo->prepare($sql);
                      $stmt->bindParam(":id", $id);
                      $stmt->execute();
                      $result = $stmt->fetchAll();
                      ?>

                      <div class="table-responsive">
                        <table class="table table-hover align-middle">
                          <tbody>
                            <tr>
                              <th class="bg-light" style="width: 200px;">رقم المستفيد</th>
                              <td><span class="badge bg-secondary"><?= $rows['beneficiary_number'] ?></span></td>
                            </tr>
                            <tr>
                              <th class="bg-light">إسم المستفيد</th>
                              <td class="fw-bold"><?= $rows['full_name'] ?></td>
                            </tr>
                            <tr>
                              <th class="bg-light">رقم السجل التجاري</th>
                              <td><?= $rows['rnumber'] ?: '<span class="text-muted">لا يوجد</span>' ?></td>
                            </tr>
                            <tr>
                              <th class="bg-light">الهاتف</th>
                              <td><?= $rows['phone'] ?: '<span class="text-muted">لا يوجد</span>' ?></td>
                            </tr>
                            <tr>
                              <th class="bg-light">البنود التابعة</th>
                              <td>
                                <?php
                                if (count($result) > 0) {
                                  foreach ($result as $row) {
                                    echo '<span class="badge bg-primary me-1">' . $row['item_name'] . '</span>';
                                  }
                                } else {
                                  echo '<span class="text-muted">لا توجد بنود مخصصة</span>';
                                }
                                ?>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>

                      <div class="text-end mt-3">
                        <a href="beneficiaries.php?do=EditBeneficiary&id=<?= $id ?>" class="btn btn-primary">
                          <i class="fa-solid fa-edit me-2"></i>تعديل البيانات
                        </a>
                        <a href="beneficiaries.php?do=Beneficiaries" class="btn btn-secondary">
                          <i class="fa-solid fa-arrow-right me-2"></i>عودة للقائمة
                        </a>
                      </div>
                    </div>
                  </div>
                </div>


            <?php
            } elseif ($do == "DeleteBeneficiary") {

              $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

              if ($id <= 0) {

                // Handle invalid or missing ID
                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'>رقم المستفيد غير موجود</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المستفيديون</div>";
                echo "</div>";

                header("refresh:3; url=beneficiaries.php?do=Beneficiaries");
                exit;
              }

              $stmt = $pdo->prepare(" SELECT * FROM beneficiaries WHERE id = ?");
              $stmt->bindParam(1, $id);
              $stmt->execute();
              $count = $stmt->rowCount();

              if ($count == 0) {

                echo "<div class ='container mt-3'>";
                echo "<div class='alert alert-danger'>لا توجد بيانات مستفيد مسجلة بهذا الرقم " . $id . "</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة المستفيديون</div>";
                echo "</div>";

                header("refresh:3; url=beneficiaries.php?do=Beneficiaries");
                exit;
              } else {

                try {

                  // if There is a beneficiary Id With The Number just check if it has any expenses before delete id

                  $stmt = $pdo->prepare(" SELECT COUNT(*) AS total FROM expenses WHERE beneficiary_id = ?");
                  $stmt->bindParam(1, $id);
                  $stmt->execute();
                  $rows = $stmt->fetch();
                  $total = $rows['total'];

                  if ($total > 0) {

                    echo "<div class='container'>";
                    echo "<div class='alert alert-warning mt-3'>ليس لديك الصلاحية لحذف بيانات المستفيد '<span class='bg-success text-light' style='display:inline-block; padding: 10px 5px;'>" . getBenificiary($pdo, $id) . "</span>' وذلك لوجود مصروفات سابقة في النظام " . "</div>";
                    echo "</div>";

                    header("refresh: 5; url= beneficiaries.php?do=Beneficiaries");
                    exit();
                  } else {

                    $sql = " DELETE FROM beneficiaries WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(":id", $id);
                    $stmt->execute();
                    $count = $stmt->rowCount();

                    if ($count > 0) {

                      // Set a success message in the session variable.
                      $_SESSION['success'] = '<p class="alert alert-success">تم حذف بيانات المستفيد</p>';
                      // Redirect to the users.php page.
                      header('Location: beneficiaries.php?do=Beneficiaries');
                      exit;
                    } else {

                      $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم حذف بيانات المستفيد</p>';

                      header('Location: beneficiaries.php?do=Beneficiaries');
                      exit;
                    }
                  }
                } catch (PDOException $e) {

                  echo $e->getMessage();
                }
              }
            }
            include  "includes/footer.php";
          } else {
            header("location: index.php");
          }


          ob_end_flush();
            ?>