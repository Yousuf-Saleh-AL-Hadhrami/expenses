<?php


ob_start();

session_start();

if (isset($_SESSION['username']) && isset($_SESSION['expenses'])) {

  include "includes/header.php";
  include "includes/navbar.php";
  include "includes/dbconnect.php";
  include "includes/functions.php";

  check_session_timeout("logout.php");

error_reporting(E_ALL);
ini_set('display_errors', 1);


  $do = isset($_GET['do']) ? $_GET['do'] : 'Manage';



if ($do == "Bonds") {

    echo "<div class='container mt-4'>";

    /* Header */
    echo '<div class="card shadow-sm mb-4">';
    echo '<div class="card-body">';
    echo '<div class="d-flex justify-content-between align-items-center">';
    echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
    echo '<div class="d-flex align-items-center">';
    echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
    echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
    echo '</div></div></div></div>';

    include 'includes/bonds_nav.php';

    /* Flash Messages */
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success mt-3">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }

    if (isset($_SESSION['warning'])) {
        echo '<div class="alert alert-warning mt-3">' . $_SESSION['warning'] . '</div>';
        unset($_SESSION['warning']);
    }
    ?>

    <!-- Search Form (GET لتثبيت القيم في الروابط) -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-primary text-white">
        بحث السندات
      </div>
      <div class="card-body">
        <form method="GET">
          <input type="hidden" name="do" value="Bonds">
          <div class="row g-3">
            <div class="col-md-3">
              <label class="form-label fw-bold">السنة المالية</label>
              <select name="year" class="form-select">
                <?php
                $selYear = $_GET['year'] ?? date("Y");
                for ($x = date("Y"); $x >= date("Y") - 3; $x--) {
                    $selected = ($selYear == $x) ? "selected" : "";
                    echo "<option value='$x' $selected>$x</option>";
                }
                ?>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label fw-bold">رقم السند</label>
              <input type="text" name="bond" class="form-control" value="<?= htmlspecialchars($_GET['bond'] ?? '', ENT_QUOTES) ?>">
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold">المستفيد</label>
              <input type="text" name="bname" class="form-control" value="<?= htmlspecialchars($_GET['bname'] ?? '', ENT_QUOTES) ?>">
            </div>

            <div class="col-md-2 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100">
                بحث
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <?php
    /* Data Logic (اعتمد GET) */
    $year  = $_GET['year']  ?? date("Y");
    $bond  = trim($_GET['bond']  ?? '');
    $bname = trim($_GET['bname'] ?? '');

    // بناء الشرط والمعاملات
    $where = ["fyear = :fyear", "created_at IS NOT NULL"];
    $params = [":fyear" => $year];

    if ($bond !== '') {
        $where[] = "id = :bond";
        $params[":bond"] = $bond;
    }

    if ($bname !== '') {
        $where[] = "beneficiary_id IN (SELECT id FROM beneficiaries WHERE full_name LIKE :bname)";
        $params[":bname"] = "%{$bname}%";
    }

    $whereSql = implode(" AND ", $where);

    /* Count دقيق باستخدام COUNT(*) */
    $sqlCount = "SELECT COUNT(*) FROM expenses WHERE $whereSql";
    $stmtCount = $pdo->prepare($sqlCount);
    foreach ($params as $k => $v) {
        $stmtCount->bindValue($k, $v);
    }
    $stmtCount->execute();
    $count = (int)$stmtCount->fetchColumn();

    if ($count === 0) {
        echo "<div class='alert alert-danger'>لا توجد سندات مصروفة</div>";
        echo "<a href='bonds.php?do=AddBonds' class='btn btn-primary btn-sm'>إضافة سندات</a>";
    } else {

        /* Pagination */
        $results_per_page = 300;
        $number_of_pages  = (int)ceil($count / $results_per_page);
        $page             = isset($_GET['pid']) ? (int)$_GET['pid'] : 1;
        $page             = max(1, min($page, $number_of_pages));
        $start            = ($page - 1) * $results_per_page;

        // جملة إحضار البيانات مع ترتيب وحدود
        $sqlData = "SELECT * FROM expenses WHERE $whereSql ORDER BY id ASC LIMIT :start, :limit";
        $stmt = $pdo->prepare($sqlData);

        // ربط معاملات WHERE
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        // ربط LIMIT/OFFSET كأعداد صحيحة
        $stmt->bindValue(":start", (int)$start, PDO::PARAM_INT);
        $stmt->bindValue(":limit", (int)$results_per_page, PDO::PARAM_INT);

        $stmt->execute();
        $expenses = $stmt->fetchAll();

        // بناء سلسلة الاستعلام لإعادة استعمالها بالترقيم
        $qs = '&year=' . urlencode($year);
        if ($bond !== '')  $qs .= '&bond='  . urlencode($bond);
        if ($bname !== '') $qs .= '&bname=' . urlencode($bname);

        function renderPagination($page, $number_of_pages, $qs) {
            echo '<nav class="my-3">';
            echo '<ul class="pagination pagination-sm justify-content-center">';

            $prev = max(1, $page - 1);
            $next = min($number_of_pages, $page + 1);

            echo '<li class="page-item ' . ($page == 1 ? 'disabled' : '') . '">
                    <a class="page-link" href="bonds.php?do=Bonds&pid=' . $prev . $qs . '">السابق</a>
                  </li>';

            for ($i = 1; $i <= $number_of_pages; $i++) {
                $active = ($i == $page) ? 'active' : '';
                echo '<li class="page-item ' . $active . '">
                        <a class="page-link" href="bonds.php?do=Bonds&pid=' . $i . $qs . '">' . $i . '</a>
                      </li>';
            }

            echo '<li class="page-item ' . ($page == $number_of_pages ? 'disabled' : '') . '">
                    <a class="page-link" href="bonds.php?do=Bonds&pid=' . $next . $qs . '">التالي</a>
                  </li>';

            echo '</ul>';
            echo '</nav>';
        }

        echo '<div class="card shadow-sm">';
        echo '<div class="card-header bg-success text-white">
                السندات المصروفة للسنة المالية ' . htmlspecialchars($year, ENT_QUOTES) . '
              </div>';

        echo '<div class="card-body p-0">';

        /* Pagination TOP (أظهر الترقيم دائماً إن تعددت الصفحات) */
        if ($number_of_pages > 1) {
            renderPagination($page, $number_of_pages, $qs);
        }

        echo '<div class="table-responsive">';
        echo '<table class="table table-hover table-striped text-center mb-0">';
        echo '<thead class="bg-light">
                <tr>
                  <th>م</th>
                  <th>رقم السند</th>
                  <th>تاريخ الإعداد</th>
                  <th>المستفيد</th>
                  <th>البند</th>
                  <th>المبلغ</th>
                  <th>البيان</th>
                  <th>المعتمد</th>
                  <th>العملية</th>
                </tr>
              </thead>';

        $i = $start + 1;
        foreach ($expenses as $row) {
            echo "<tr>";
            echo "<td>{$i}</td>";
            echo "<td>{$row['id']}</td>";
            echo "<td>" . printGoodDate($row['created_at']) . "</td>";
            echo "<td>" . getBenificiary($pdo, $row['beneficiary_id']) . "</td>";
            echo "<td>{$row['reason']}</td>";
            echo "<td>{$row['money_expensed']}</td>";
            echo "<td>{$row['note']}</td>";
            echo "<td>" . staff_name($pdo, $row['created_by'], 'created') . "</td>";

            echo "<td>";
            echo "<div class='btn-group btn-group-sm'>";
            echo "<a class='btn btn-outline-info' href='expenses.php?do=ViewExpense&id={$row['id']}&fyear={$row['fyear']}'>
                    <i class='fa fa-eye'></i>
                  </a>";
            echo "<a class='btn btn-outline-primary' href='expenses.php?do=EditRealExpense&id={$row['id']}&fyear={$row['fyear']}'>
                    <i class='fa fa-edit'></i>
                  </a>";

            if ($row['created_by'] == $_SESSION['username']) {
                echo "<a class='btn btn-outline-danger' href='expenses.php?do=EmptyExpense&id={$row['id']}&fyear={$row['fyear']}'>
                        <i class='fa fa-trash'></i>
                      </a>";
            }

            echo "</div>";
            echo "</td>";

            echo "</tr>";
            $i++;
        }

        echo '</table>';
        echo '</div>';

        /* Pagination BOTTOM */
        if ($number_of_pages > 1) {
            renderPagination($page, $number_of_pages, $qs);
        }

        echo '</div>'; // card-body
        echo '</div>'; // card
    }

    echo "</div>"; // container
}



 elseif ($do == "BookBonds") {

$current_year = date('Y');
$currentMonth = date('m');

$problematic = [];
$formErrors = [];

/* ==========================
   Years options logic
========================== */
$years = ($currentMonth <= 2) ? [$current_year - 1, $current_year] : [$current_year];

/* ==========================
   Handle AJAX Request
========================= */
if (isset($_GET['ajax']) && $_GET['ajax'] == "fetch_bonds" && isset($_GET['year'])) {

    $selectedYear = intval($_GET['year']);

    $stmt = $pdo->prepare("SELECT * FROM expenses WHERE created_at IS NULL AND is_booked = 0 AND fyear = :fyear");
    $stmt->execute([':fyear' => $selectedYear]);

    $rows = $stmt->fetchAll();
    $count = $stmt->rowCount();

    ?>

    <h5 class="text-center mb-4 text-dark" style="font-weight: bold;">
        حجز سندات للسنة المالية: <?= $selectedYear ?>
    </h5>

    <table class="table table-bordered text-center table-striped table-hover">
      <thead class="bg-info text-white">
        <tr>
          <th>السنة المالية</th>
          <th><?= $selectedYear ?></th>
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
                foreach ($rows as $row) {
                    echo "<span class='badge bg-success mx-1'>" . $row['id'] . "</span>";
                }
            } else {
                echo "<span class='text-muted'>لا توجد سندات متاحة</span>";
            }
            ?>
          </td>
        </tr>
      </tbody>
    </table>

    <?php
    exit;
}

/* ==========================
   Handle Booking Submission
========================= */
if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $year = intval(clearInput($_POST['year']));
    $from = intval(clearInput($_POST['from']));
    $to   = intval(clearInput($_POST['to']));

    if (empty($year)) {
        $formErrors['year'] = 'يجب اختيار السنة المالية.';
    }

    if (empty($from)) {
        $formErrors['from'] = 'يجب إدخال بداية السند.';
    } elseif ($from <= 0) {
        $formErrors['from'] = 'بداية السند لا تقبل القيم أقل من أو تساوي صفر.';
    }

    if (empty($to)) {
        $formErrors['to'] = 'يجب إدخال نهاية السند.';
    } elseif ($to <= 0) {
        $formErrors['to'] = 'نهاية السند لا تقبل القيم أقل من أو تساوي صفر.';
    }

    if (empty($formErrors) && $from > $to) {
        $formErrors['range'] = 'بداية السند يجب أن تكون أقل من أو تساوي نهاية السند.';
    }

    if (empty($formErrors)) {

        $sql = "SELECT id, is_booked, created_at 
                FROM expenses 
                WHERE fyear = :fyear 
                AND id BETWEEN :from AND :to";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':fyear' => $year,
            ':from'  => $from,
            ':to'    => $to
        ]);
        $results = $stmt->fetchAll();

        $expectedCount = $to - $from + 1;

        if (count($results) < $expectedCount) {
            $formErrors['range'] = 'بعض السندات غير موجودة في قاعدة البيانات.';
        }

        foreach ($results as $row) {
            if ($row['is_booked'] == 1) {
                $problematic[] = "السند رقم {$row['id']} محجوز مسبقًا";
            }
            
        }

        if (!empty($problematic)) {
            $formErrors['range'] = implode("<br>", $problematic);
        }
    }

    if (empty($formErrors)) {
        $updatedCount = 0;

        for ($i = $from; $i <= $to; $i++) {
            $stmt = $pdo->prepare("
                UPDATE expenses 
                SET is_booked = 1, booked_by = :booked 
                WHERE id = :id AND fyear = :fyear
            ");
            $stmt->execute([
                ':fyear'  => $year,
                ':booked' => $_SESSION['username'],
                ':id'     => $i
            ]);
            $updatedCount += $stmt->rowCount();
        }

        if ($updatedCount > 0) {
            $_SESSION['success'] = 'تم حجز <strong>' . $updatedCount . '</strong> سند للسنة المالية <strong class="text-danger">' . $year . '</strong>.';
            header('Location: bonds.php?do=EmptyBonds');
            exit;
        }
    }
}

/* ==========================
   Fetch available bonds for current year (initial load)
========================= */
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE created_at IS NULL AND is_booked = 0 AND fyear = :fyear");
$stmt->execute([':fyear' => $current_year]);
$rows = $stmt->fetchAll();
$count = $stmt->rowCount();

?>

<div class="container mt-4">
    <!-- Header -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="mb-0 text-primary">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i>
                    حجز سندات
                </h3>
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-user text-secondary me-2"></i>
                    <span class="fw-bold"><?= $_SESSION['username'] ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <?php include 'includes/bonds_nav.php'; ?>
        </div>
    </div>

    <!-- Available Bonds Info -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            <h5 class="card-title mb-0">
                <i class="fa-solid fa-bookmark me-2"></i>
                حجز سندات للسنة المالية <span id="financial_year"><?= $current_year ?></span>
            </h5>
        </div>
        <div class="card-body">
            <div id="details">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card bg-light h-100">
                            <div class="card-body">
                                <h6 class="text-primary mb-3">
                                    <i class="fa-solid fa-calendar me-2"></i>
                                    معلومات السنة المالية
                                </h6>
                                <table class="table table-bordered">
                                    <tr>
                                        <th class="bg-light">السنة المالية</th>
                                        <td class="text-center"><?= $current_year ?></td>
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

                    <div class="col-md-6">
                        <div class="card bg-light h-100">
                            <div class="card-body">
                                <h6 class="text-primary mb-3">
                                    <i class="fa-solid fa-list-ol me-2"></i>
                                    السندات المتاحة
                                </h6>
                                <div class="p-2 border rounded bg-white">
                                    <?php if ($count > 0): ?>
                                        <div class="d-flex flex-wrap gap-1 justify-content-center">
                                            <?php foreach ($rows as $row): ?>
                                                <span class="badge bg-success"><?= $row['id'] ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-muted py-3">
                                            <i class="fa-solid fa-info-circle mb-2"></i><br>
                                            لا توجد سندات متاحة
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Booking Form -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            <h5 class="mb-0">
                <i class="fa-solid fa-file-circle-plus me-2"></i>
                حجز سندات جديدة
            </h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="row g-4">

                    <div class="col-md-12">
                        <label class="form-label fw-bold">
                            <i class="fa-solid fa-calendar me-1"></i>
                            السنة المالية
                        </label>
                        <select id="year" name="year" class="form-select <?= !empty($formErrors['year']) ? 'is-invalid' : '' ?>">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y ?>" <?= (old('year') == $y || $y == $current_year) ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($formErrors['year'])): ?>
                            <div class="invalid-feedback"><?= $formErrors['year'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">
                            <i class="fa-solid fa-arrow-right me-1"></i>
                            من السند
                        </label>
                        <input type="text" name="from" class="form-control <?= !empty($formErrors['from']) ? 'is-invalid' : '' ?>" value="<?= old('from') ?>" placeholder="أدخل رقم بداية السند">
                        <?php if (!empty($formErrors['from'])): ?>
                            <div class="invalid-feedback"><?= $formErrors['from'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">
                            <i class="fa-solid fa-arrow-left me-1"></i>
                            إلى السند
                        </label>
                        <input type="text" name="to" class="form-control <?= !empty($formErrors['to']) || !empty($formErrors['range']) ? 'is-invalid' : '' ?>" value="<?= old('to') ?>" placeholder="أدخل رقم نهاية السند">
                        <?php if (!empty($formErrors['to'])): ?>
                            <div class="invalid-feedback"><?= $formErrors['to'] ?></div>
                        <?php endif; ?>

                        <!-- خطأ النطاق يظهر تحت حقل "إلى" -->
                        <?php if (!empty($formErrors['range'])): ?>
                            <div class="invalid-feedback d-block"><?= $formErrors['range'] ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 text-end">
                        <button class="btn btn-primary">
                            <i class="fa-solid fa-bookmark me-1"></i>
                            حجز السندات
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>
</div>

<script src="./includes/js/jquery.js"></script>
<script>
$(document).ready(function () {

  $("#year").change(function () {

    var selectedYear = $("#year").val();
    $("#financial_year").html(selectedYear);

    $.ajax({
      url: "ajax2.php",
      method: "GET",
      data: { action: "fetch_bonds", year: selectedYear },
      success: function (response) {
        $("#details").html(response);
      },
      error: function () {
        alert("حدثت مشكلة لا يمكن جلب بيانات السندات المتاحة للحجز.");
      },
    });

  });

});
</script>
<?php
                       
                      } elseif ($do == "AddBonds") {

    if ($_SERVER['REQUEST_METHOD'] == "POST") {

        $year    = intval(clearInput($_POST['year']));
        $numbers = intval(clearInput($_POST['numbers']));

        $formErrors = [];

        if (empty($year)) {
            $formErrors['year'] = 'يجب اختيار السنة المالية';
        }

        if (empty($numbers)) {
            $formErrors['numbers'] = 'يجب إدخال عدد السندات';
        } elseif ($numbers <= 0) {
            $formErrors['numbers'] = 'عدد السندات لا يقبل أقل من أو يساوي صفر';
        } elseif ($numbers > 100) {
            $formErrors['numbers'] = 'لا يمكن إضافة أكثر من 100 سند في المرة الواحدة';
        }

        // Check total bonds count for selected year
        if (empty($formErrors)) {

            $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM expenses WHERE fyear = :fyear");
            $stmt->execute([':fyear' => $year]);
            $row   = $stmt->fetch();
            $count = $row['count'];

            if ($count >= 3000) {
                $formErrors['numbers'] = 'تم الوصول للحد الأقصى من السندات لهذه السنة المالية';
            }
        }

        // If no errors → Insert bonds
        if (empty($formErrors)) {

            $created_at = NULL;
            $updated_at = NULL;

            $start = ($count == 0) ? 1 : $count + 1;
            $end   = $start + $numbers;

            $stmt = $pdo->prepare("
                INSERT INTO expenses (id, fyear, created_at, updated_at) 
                VALUES (:id, :fyear, :created_at, :updated_at)
            ");

            $inserted = 0;

            for ($i = $start; $i < $end; $i++) {

                $stmt->execute([
                    ':id'         => $i,
                    ':fyear'      => $year,
                    ':created_at' => $created_at,
                    ':updated_at' => $updated_at
                ]);

                $inserted += $stmt->rowCount();
            }

            if ($inserted > 0) {
                $_SESSION['success'] = "تم إضافة {$inserted} سند للسنة المالية {$year}";
                header("Location: bonds.php?do=EmptyBonds");
                exit;
            } else {
                $formErrors['general'] = 'لم يتم إضافة أي سندات';
            }
        }
    }
?>
    
<div class="container mt-4">

    <div class="card shadow-sm mb-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <h3 class="text-primary mb-0">
                <i class="fa-solid fa-file-invoice-dollar me-2"></i>
                إضافة سندات
            </h3>
            <span class="fw-bold"><?= $_SESSION['username'] ?></span>
        </div>
    </div>

    <?php include 'includes/bonds_nav.php'; ?>

    <div class="card shadow-sm mt-4">
        <div class="card-header bg-primary text-white">
            إضافة سندات جديدة
        </div>

        <div class="card-body">

            <?php if (!empty($formErrors['general'])): ?>
                <div class="alert alert-danger"><?= $formErrors['general'] ?></div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">السنة المالية</label>
                    <select name="year" class="form-select">
                        <?php for ($x = date("Y"); $x >= date("Y") - 2; $x--): ?>
                            <option value="<?= $x ?>" <?= (isset($_POST['year']) && $_POST['year'] == $x) ? 'selected' : '' ?>>
                                <?= $x ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <?php if (!empty($formErrors['year'])): ?>
                        <div class="text-danger"><?= $formErrors['year'] ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label">عدد السندات</label>
                    <input type="number" name="numbers" class="form-control"
                           value="<?= $_POST['numbers'] ?? '' ?>">
                    <?php if (!empty($formErrors['numbers'])): ?>
                        <div class="text-danger"><?= $formErrors['numbers'] ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary">
                    إضافة السندات
                </button>

            </form>
        </div>
    </div>
</div>

<?php
}elseif ($do == "EmptyBonds") {

echo "<div class='container mt-4'>";

/* Header */
echo '<div class="card shadow-sm mb-4">';
echo '<div class="card-body">';
echo '<div class="d-flex justify-content-between align-items-center">';
echo '<h3 class="mb-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>السندات المالية</h3>';
echo '<div class="d-flex align-items-center">';
echo '<i class="fa-solid fa-user text-secondary me-2"></i>';
echo '<span class="fw-bold">' . $_SESSION['username'] . '</span>';
echo '</div></div></div></div>';

include 'includes/bonds_nav.php';

/* Flash Messages */
if (isset($_SESSION['success'])) {
    echo '<div class="alert alert-success alert-dismissible fade show mt-3">
            ' . $_SESSION['success'] . '
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
    unset($_SESSION['success']);
}

if (isset($_SESSION['warning'])) {
    echo '<div class="alert alert-warning alert-dismissible fade show mt-3">
            ' . $_SESSION['warning'] . '
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
    unset($_SESSION['warning']);
}

/* Search Form */
?>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-primary text-white">
    بحث السندات الفارغة
  </div>
  <div class="card-body">
    <form method="POST">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label fw-bold">السنة المالية</label>
          <select name="year" class="form-select">
            <?php
            for ($x = date("Y"); $x >= date("Y") - 3; $x--) {
                $selected = (isset($_POST['year']) && $_POST['year'] == $x) ? "selected" : "";
                echo "<option value='$x' $selected>$x</option>";
            }
            ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label fw-bold">رقم السند</label>
          <input type="text" name="bond" class="form-control"
                 value="<?= $_POST['bond'] ?? '' ?>">
        </div>

        <div class="col-md-4 d-flex align-items-end">
          <button type="submit" name="search" class="btn btn-primary w-100">
            بحث
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php

/* Data Logic */
$year = $_POST['year'] ?? $_GET['year'] ?? date("Y");
$bond = $_POST['bond'] ?? '';

$sql = "SELECT * FROM expenses WHERE fyear = :fyear AND created_at IS NULL";

if (!empty($bond)) {
    $sql .= " AND id = :bond";
}

$stmt = $pdo->prepare($sql);
$stmt->bindParam(":fyear", $year);
if (!empty($bond)) {
    $stmt->bindParam(":bond", $bond);
}
$stmt->execute();

$count = $stmt->rowCount();

if ($count == 0) {
    echo "<div class='alert alert-danger'>لا توجد سندات فارغة</div>";
    echo "<a href='bonds.php?do=AddBonds' class='btn btn-primary btn-sm'>
            إضافة سندات
          </a>";
} else {

    /* Pagination */
    $results_per_page = 100;
    $number_of_pages = ceil($count / $results_per_page);

    $page = isset($_GET['pid']) ? (int)$_GET['pid'] : 1;
    $page = max(1, $page);

    $start = ($page - 1) * $results_per_page;

    $sql .= " LIMIT :start, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":fyear", $year);

    if (!empty($bond)) {
        $stmt->bindParam(":bond", $bond);
    }

    $stmt->bindParam(":start", $start, PDO::PARAM_INT);
    $stmt->bindParam(":limit", $results_per_page, PDO::PARAM_INT);
    $stmt->execute();

    $expenses = $stmt->fetchAll();


    function renderPagination($page, $number_of_pages, $year) {
        echo '<nav class="my-3">';
        echo '<ul class="pagination pagination-sm justify-content-center">';

        $prev = max(1, $page - 1);
        echo '<li class="page-item ' . ($page == 1 ? 'disabled' : '') . '">
                <a class="page-link" href="bonds.php?do=EmptyBonds&pid=' . $prev . '&year=' . $year . '">السابق</a>
              </li>';

        for ($i = 1; $i <= $number_of_pages; $i++) {
            $active = ($i == $page) ? 'active' : '';
            echo '<li class="page-item ' . $active . '">
                    <a class="page-link" href="bonds.php?do=EmptyBonds&pid=' . $i . '&year=' . $year . '">' . $i . '</a>
                  </li>';
        }

        $next = min($number_of_pages, $page + 1);
        echo '<li class="page-item ' . ($page == $number_of_pages ? 'disabled' : '') . '">
                <a class="page-link" href="bonds.php?do=EmptyBonds&pid=' . $next . '&year=' . $year . '">التالي</a>
              </li>';

        echo '</ul>';
        echo '</nav>';
    }


    echo '<div class="card shadow-sm">';
    echo '<div class="card-header text-white" style="background-color:#97817ad1;">
            السندات الفارغة للسنة المالية ' . $year . '
          </div>';

    echo '<div class="card-body p-0">';

    /* Pagination TOP */
    if (!isset($_POST['search']) && $number_of_pages > 1) {
        renderPagination($page, $number_of_pages, $year);
    }

    echo '<div class="table-responsive">';
    echo '<table class="table table-hover table-striped text-center mb-0">';
    echo '<thead class="bg-light">
            <tr>
              <th>رقم السند</th>
              <th>قام بالحجز</th>
              <th>العملية</th>
            </tr>
          </thead>';

    foreach ($expenses as $row) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>" . staff_name($pdo, $row['booked_by'], "booked") . "</td>";

    echo "<td>";
    echo "<div class='btn-group btn-group-sm'>";

    // Show + link only if booked_by equals current user
    if ($row['booked_by'] == $_SESSION['username']) {
        echo "<a class='btn btn-primary' href='expenses.php?do=Expense&id={$row['id']}&fyear={$row['fyear']}' title='صرف'>
                <i class='fa fa-plus'></i>
              </a>";
    }

    echo "</div>";
    echo "</td>";

    echo "</tr>";
}


    echo '</table>';
    echo '</div>';

    /* Pagination BOTTOM */
    if (!isset($_POST['search']) && $number_of_pages > 1) {
        renderPagination($page, $number_of_pages, $year);
    }

    echo '</div>';
    echo '</div>';
}

echo "</div>";
}


 elseif ($do == "MyBookedBonds") {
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
                                  <form action="" method="post">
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
                                echo '<p class="alert alert-success w-100 py-3 mb-4">' . $_SESSION['success'] . '</p>';
                                unset($_SESSION['success']);
                              }

                              if (isset($_SESSION['warning'])) {
                                echo '<p class="alert alert-warning w-100 py-3 mb-4">' . $_SESSION['warning'] . '</p>';
                                unset($_SESSION['warning']);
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

                                  // store plain success message
                                  $_SESSION['success'] = 'تم التراجع عن حجز السند رقم : ' . $_GET['id'] . ' للسنة المالية <strong class="text-danger"> ' . $_GET['fyear'] . ' </strong>';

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
                                            for ($x = date("Y"); $x >= date("Y") - 3; $x--) {
                                              $selected = (isset($_POST['year']) && $_POST['year'] == $x) ? 'selected' : '';
                                              echo "<option value='$x' $selected>$x</option>";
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
                                            autocomplete="off" value="<?= isset($_POST['bond']) ? $_POST['bond'] : '' ?>">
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
                                            $stmt->execute();
                                            while ($res = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                              $selected = (isset($_POST['sender_id']) && $_POST['sender_id'] == $res['staff_id']) ? 'selected' : '';
                                              echo "<option value='{$res['staff_id']}' $selected>{$res['full_name']}</option>";
                                            }
                                            ?>
                                          </select>
                                          <?= error('sender_id') ?>
                                        </div>

                                        <div class="col-12">
                                          <button type="submit" name="search" class="btn btn-primary btn-sm">
                                            <i class="fa-solid fa-search me-1"></i>بحث السندات
                                          </button>
                                        </div>
                                      </div>
                                    </form>
                                  </div>
                                </div>
                              </div>

                              <?php
                              try {
                                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                                // Prepare search conditions
                                $whereClauses = [];
                                $params = [];

                                if (isset($_POST['search'])) {
                                  if (!empty($_POST['year'])) {
                                    $whereClauses[] = "expenses.fyear = :year";
                                    $params[':year'] = $_POST['year'];
                                  }
                                  if (!empty($_POST['bond'])) {
                                    $whereClauses[] = "expenses.id = :bond";
                                    $params[':bond'] = $_POST['bond'];
                                  }
                                  if (!empty($_POST['sender_id'])) {
                                    $whereClauses[] = "requests.sender_id = :sender_id";
                                    $params[':sender_id'] = $_POST['sender_id'];
                                  }
                                }

                                $where = "expenses.created_at IS NOT NULL AND expenses.created_at != '0000-00-00 00:00:00'";
                                if (!empty($whereClauses)) {
                                  $where .= " AND " . implode(" AND ", $whereClauses);
                                }

                                // Count total results
                                $countStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT expenses.id) AS total
            FROM expenses
            INNER JOIN requests ON requests.expenses_id = expenses.id
            WHERE $where
        ");
                                $countStmt->execute($params);
                                $number_of_results = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

                                if ($number_of_results > 0) {

                                  $results_per_page = 300;
                                  $number_of_pages = ceil($number_of_results / $results_per_page);
                                  $page = isset($_GET['pid']) ? (int)$_GET['pid'] : 1;
                                  $this_page_first_result = ($page - 1) * $results_per_page;

                                  // Fetch main data
                                  $stmt = $pdo->prepare("
                SELECT 
                    expenses.id AS expid, expenses.fyear AS fy, expenses.fmonth, expenses.beneficiary_type,
                    expenses.itemid, expenses.beneficiary_id, expenses.money_expensed, expenses.computer_id,
                    expenses.reason, expenses.note, expenses.created_at, expenses.created_by, expenses.is_completed, 
                    requests.id AS rid, requests.sender_id 
                FROM expenses
                INNER JOIN requests ON requests.expenses_id = expenses.id
                WHERE $where
                GROUP BY expenses.id
                ORDER BY expenses.id DESC
                LIMIT :start, :limit
            ");

                                  foreach ($params as $key => $value) {
                                    $stmt->bindValue($key, $value);
                                  }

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
                                            </thead>
                                            <?php foreach ($data as $i => $arr): ?>
                                              <tr>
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
                                    </div>
                                  </div>

                              <?php
                                } else {
                                  echo "<div class='container'><div class='alert alert-danger'>لا توجد سندات مطبوعة </div>
            <a href='bonds.php?do=SendBonds' class='btn btn-primary btn-sm'><i class='fa-solid fa-plus me-1'></i>طباعة سندات</a></div>";
                                }
                              } catch (PDOException $e) {
                                echo "<div class='container alert alert-danger'>حدث خطأ أثناء تنفيذ الاستعلام: " . $e->getMessage() . "</div>";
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

                                    $_SESSION['success'] = 'تم تصدير السند رقم ' . $expid . ' للتدقيق';

                                    header('Location: bonds.php?do=SendBond');
                                    exit;
                                  } else {

                                    $_SESSION['warning'] = 'لم يتم تصدير السند';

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

                                  echo '<p class="alert alert-success w-100 py-3 mb-4">' . $_SESSION['success'] . '</p>';

                                  unset($_SESSION['success']);

                                }

                                if (isset($_SESSION['warning'])) {

                                  echo '<p class="alert alert-warning w-100 py-3 mb-4">' . $_SESSION['warning'] . '</p>';

                                  unset($_SESSION['warning']);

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
                                      $_SESSION['success'] = 'تم تصدير السندات : [ ' . $implodedArray  . ' ] للتدقيق للسنة المالية ' . $year;
                                      header('Location: bonds.php?do=SendBonds');
                                      exit;
                                    } else {
                                      $_SESSION['warning'] = 'حدث خطأ أثناء تصدير السندات';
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

                                  echo '<p class="alert alert-success w-100 py-3 mb-4">' . $_SESSION['success'] . '</p>';

                                  unset($_SESSION['success']);

                                }

                                if (isset($_SESSION['warning'])) {

                                  echo '<p class="alert alert-warning w-100 py-3 mb-4">' . $_SESSION['warning'] . '</p>';

                                  unset($_SESSION['warning']);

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