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

  if ($do == "Items") {

    echo "<div class='container mt-4'>";
?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="fw-bold text-primary"><i class="fa-solid fa-box"></i> بنود الصرف</h3>
      <?php
      $sql = "SELECT COUNT(*) AS count FROM items";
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
              <input type="search" name="itemName" id="itemName" class="form-control" placeholder="البحث بإسم البند أو الرقم...">
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="d-flex justify-content-between mb-3">
      <a href="items.php?do=AddItem" class="btn btn-primary btn-sm
      ">
        <i class="fa-solid fa-plus"></i> إضافة بند
      </a>
    </div>

    <?php

    $sql = " SELECT * FROM items";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $res = $stmt->fetchAll();

    if ($stmt->rowCount() > 0) { ?>

      <div id="show_items">
        <?php
        if (isset($_SESSION['success'])) {
          echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
              ' . $_SESSION['success'] . '
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
          unset($_SESSION['success']);
          echo '<meta http-equiv="refresh" content="3;url=items.php?do=Items">';
        }

        if (isset($_SESSION['warning'])) {
          echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
              ' . $_SESSION['warning'] . '
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
          unset($_SESSION['warning']);
          echo '<meta http-equiv="refresh" content="3;url=items.php?do=Items">';
        }
        ?>

        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white fw-bold ">
            <i class="fa-solid fa-table me-2"></i>قائمة البنود
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-bordered table-hover text-center align-middle">
                <thead class="table-light">
                  <tr>
                    <th>#</th>
                    <th>رقم البند</th>
                    <th>إسم البند</th>
                    <th>ملاحظات</th>
                    <th>العمليات</th>
                  </tr>
                </thead>
                <tbody>
                <?php
                $x = 1;

                foreach ($res as $arr) {
                  echo "<tr>";
                  echo "<td>" . $x . "</td>";
                  echo "<td><span class='badge bg-secondary'>" . $arr['id'] . "</span></td>";
                  echo "<td>" . $arr['item_name'] . "</td>";
                  echo "<td>" . ($arr['note'] ?: '<span class="text-muted">-</span>') . "</td>";
                  echo "<td>";
                  echo "<div class='btn-group btn-group-sm'>";
                  echo "<a class='btn btn-outline-primary' href='items.php?do=EditItem&id=" . $arr['id'] . "' title='تعديل'><i class='fa fa-edit'></i></a>";
                  echo "<a class='btn btn-outline-danger confirm' href='items.php?do=DeleteItem&id=" . $arr['id'] . "' title='حذف'><i class='fa fa-trash'></i></a>";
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
                echo '<div class="alert alert-danger mt-2">لا توجد بنود صرف</div>';
                echo "</div>";
              }

              echo "</div>";
            } elseif ($do == 'AddItem') {

              if ($_SERVER['REQUEST_METHOD'] == "POST") {

                $item_number = clearInput($_POST['itemno']);
                $item_name = clearInput($_POST['item_name']);
                $note = clearInput($_POST['note']);

                $formErrors = array();

                if (empty($item_number)) {

                  $formErrors['itemno']['error1'] = 'يجب إدخال رقم البند';
                }

                if (!empty($item_number)) {
                  $check = checkPrimaryKey($pdo, "id", "items", $item_number); // Remove the single quotes around $item_number

                  if ($check > 0) {
                    $formErrors['itemno']['error2'] = 'رقم البند مسجل سابقا';
                  }
                }


                if (! empty($item_number)) {

                  if (! is_numeric($item_number)) {

                    $formErrors['itemno']['error3'] = 'رقم البند يجب أن يكون رقم وليس نص';
                  }
                }


                if (empty($item_name)) {

                  $formErrors['item_name']['error1'] = 'يجب إدخال إسم البند';
                }


                if (! empty($item_name) && ! is_string($item_name)) {

                  $formErrors['item_name']['error3'] = 'إسم البند يجب أن يكون نص وليس رقم';
                }



                if (empty($formErrors)) {

                  try {
                    // Prepare the query.
                    $query = ' INSERT INTO items (id , item_name , note ) 
                    VALUES (:id , :itemname , :note)';

                    $statement = $pdo->prepare($query);

                    // Bind the parameters to the query.
                    $statement->bindParam(":id", $item_number);
                    $statement->bindParam(":itemname", $item_name);
                    $statement->bindParam(":note", $note);

                    // Execute the query.
                    $statement->execute();

                    // Check if the query was successful.
                    if ($statement->rowCount() > 0) {
                      // Set a success message in the session variable.
                      $_SESSION['success'] = '<p class="alert alert-success">تم إضافة بيانات البند</p>';

                      // Redirect to the users.php page.
                      header('Location: items.php?do=Items');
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
                      <h5 class="card-title mb-0"><i class="fa-solid fa-plus-circle me-2"></i>إضافة بند جديد</h5>
                    </div>
                    <div class="card-body">
                      <form action="<?php $_SERVER['PHP_SELF']; ?>" method="post">
                        <div class="row g-3 mb-3">
                          <div class="col-md-6">
                            <label class="form-label fw-bold">رقم البند <span class="text-danger">*</span></label>
                            <input type="text" name="itemno" class="form-control" placeholder="رقم البند" autocomplete="off" value="<?php old('itemno') ?>">
                            <?php error('itemno') ?>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label fw-bold">إسم البند <span class="text-danger">*</span></label>
                            <input type="text" name="item_name" class="form-control" autocomplete="off" placeholder="إسم البند" value="<?php old('item_name') ?>">
                            <?php error('item_name') ?>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label fw-bold">ملاحظات</label>
                            <textarea name="note" class="form-control" rows="3" placeholder="ملاحظات عن البند..."><?php old('note') ?></textarea>
                          </div>
                        </div>

                        <div class="text-end">
                          <button type="submit" name="save" class="btn btn-primary">
                            <i class="fa-solid fa-save me-2"></i>حفظ
                          </button>
                          <a href="items.php?do=Items" class="btn btn-secondary">
                            <i class="fa-solid fa-times me-2"></i>إلغاء
                          </a>
                        </div>

                      </form>
                    </div>
                  </div>
                </div>
              <?php

            } elseif ($do == "EditItem") {

              if ($_SERVER['REQUEST_METHOD'] == "POST") {

                $id = clearInput($_POST['id']);
                $item_name = clearInput($_POST['item_name']);
                $note = clearInput($_POST['note']);

                $formErrors = array();

                if (empty($item_name)) {

                  $formErrors['item_name']['error1'] = 'يجب إدخال إسم البند';
                }


                if (! empty($item_name) && ! is_string($item_name)) {

                  $formErrors['item_name']['error2'] = 'إسم البند يجب أن يكون نص وليس رقم';
                }



                if (empty($formErrors)) {

                  $query = " UPDATE items SET item_name = :itemname , note = :note WHERE id = :id ";

                  $stmt = $pdo->prepare($query);
                  $stmt->bindParam(":itemname", $item_name);
                  $stmt->bindParam(":note", $note);
                  $stmt->bindParam(":id", $id);

                  $stmt->execute();
                  $count = $stmt->rowCount();

                  if ($count > 0) {

                    $_SESSION['success'] = '<p class="alert alert-success">تم تحديث بيانات البند</p>';

                    header("location: items.php?do=Items");
                    exit;
                  } else {

                    $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم تحديث أي بيانات</p>';

                    header("location: items.php?do=Items");
                    exit;
                  }
                }
              }

              $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

              if ($id <= 0) {

                // Handle invalid or missing ID
                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'>رقم البند غير موجود</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة النود</div>";
                echo "</div>";

                header("refresh:3; url=items.php?do=Items");
                exit;
              }

              $stmt = $pdo->prepare(" SELECT * FROM items WHERE id = ?");
              $stmt->bindParam(1, $id);
              $stmt->execute();
              $count = $stmt->rowCount();

              if ($count == 0) {

                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'> لا توجد بيانات بند مسجل بهذا الرقم : " . $id . "</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة البنود</div>";
                echo "</div>";

                header("refresh:3; url=items.php?do=Items");
                exit;
              }

              $arr = $stmt->fetch();

              ?>
                <div class="container mt-4">
                  <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                      <h5 class="card-title mb-0"><i class="fa-solid fa-edit me-2"></i>تعديل بيانات البند</h5>
                    </div>
                    <div class="card-body">
                      <form action="<?php $_SERVER['PHP_SELF']; ?>" method="post">
                        <input type="hidden" name="itemno" value="<?php old('itemno', $arr['id']) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="row g-3 mb-3">
                          <div class="col-md-12">
                            <label class="form-label fw-bold">رقم البند</label>
                            <input type="text" class="form-control" value="<?= $arr['id'] ?>" disabled>
                            <?php error('itemno') ?>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label fw-bold">إسم البند <span class="text-danger">*</span></label>
                            <input type="text" name="item_name" class="form-control" autocomplete="off" placeholder="إسم البند" value="<?php old('item_name', $arr['item_name']) ?>">
                            <?php error('item_name') ?>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label fw-bold">ملاحظات</label>
                            <textarea name="note" class="form-control" rows="3" placeholder="ملاحظات عن البند..."><?php old('note', $arr['note']) ?></textarea>
                          </div>
                        </div>

                        <div class="text-end">
                          <button type="submit" name="save" class="btn btn-primary">
                            <i class="fa-solid fa-save me-2"></i>حفظ التعديلات
                          </button>
                          <a href="items.php?do=Items" class="btn btn-secondary">
                            <i class="fa-solid fa-times me-2"></i>إلغاء
                          </a>
                        </div>

                      </form>
                    </div>
                  </div>
                </div>
            <?php

            } elseif ($do == "DeleteItem") {

              $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

              if ($id <= 0) {

                // Handle invalid or missing ID
                echo "<div class='container mt-3'>";
                echo "<div class='alert alert-danger'>رقم البند غير موجود</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة البنود</div>";
                echo "</div>";

                header("refresh:3; url=items.php?do=Items");
                exit;
              }

              $stmt = $pdo->prepare(" SELECT * FROM items WHERE id = ?");
              $stmt->bindParam(1, $id);
              $stmt->execute();
              $count = $stmt->rowCount();

              if ($count == 0) {

                echo "<div class ='container mt-3'>";
                echo "<div class='alert alert-danger'>لا توجد بيانات بند مسجلة بهذا الرقم " . $id . "</div>";
                echo "<div class='alert alert-info'>سيتم تحويلك لصفحة البنود</div>";
                echo "</div>";

                header("refresh:3; url=items.php?do=Items");
                exit;
              } else {

                try {


                  // if There is a beneficiary Id With The Number just check if it has any expenses before delete id

                  $stmt = $pdo->prepare(" SELECT COUNT(*) AS total FROM expenses WHERE itemid = ?");
                  $stmt->bindParam(1, $id);
                  $stmt->execute();
                  $rows = $stmt->fetch();
                  $total = $rows['total'];

                  if ($total > 0) {

                    echo "<div class='container'>";
                    echo "<div class='alert alert-warning mt-3'>ليس لديك الصلاحية لحذف بيانات البند '<span class='bg-success text-light' style='display:inline-block; padding: 10px 5px;'>" . getItem($pdo, $id) . "</span>' وذلك لوجود مصروفات سابقة في النظام " . "</div>";
                    echo "</div>";

                    header("refresh: 5; url= beneficiaries.php?do=Beneficiaries");
                    exit();
                  } else {

                    $sql = " DELETE FROM items WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(":id", $id);
                    $stmt->execute();
                    $count = $stmt->rowCount();

                    if ($count > 0) {

                      // Set a success message in the session variable.
                      $_SESSION['success'] = '<p class="alert alert-success">تم حذف بيانات البند</p>';
                      // Redirect to the users.php page.
                      header('Location: items.php?do=Items');
                      exit;
                    } else {

                      $_SESSION['warning'] = '<p class="alert alert-warning">لم يتم حذف بيانات البند</p>';

                      header('Location: items.php?do=Items');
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