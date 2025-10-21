<?php
session_start();
date_default_timezone_set("Asia/Muscat");

if (isset($_SESSION['username']) && isset($_SESSION['expenses'])) {

    include "includes/header.php";
    include "includes/navbar.php";
    include "includes/dbconnect.php";
    include "includes/functions.php";

    check_session_timeout("logout.php");
?>

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Tahoma', sans-serif;
        }
        .card {
            border: none;
            border-radius: 10px;
            transition: transform 0.2s ease-in-out;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .dash-card {
            color: white;
            text-align: center;
            padding: 25px 15px;
        }
        .dash-card a {
            color: white;
            text-decoration: none;
            font-size: 1.8rem;
            font-weight: bold;
        }
        .dash-card h6 {
            font-weight: bold;
            margin-bottom: 10px;
        }
        .table thead {
            background-color: #dee2e6;
        }
        .table th {
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary"><i class="fa-solid fa-gauge-high"></i> الصفحة الرئيسية</h3>
        <div>
            <i class="fa-solid fa-user text-secondary"></i>
            <span class="fw-bold"><?= $_SESSION['username']; ?></span>
        </div>
    </div>

    <!-- معلومات المستخدم -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold"><i class="fa-solid fa-id-card-clip me-2"></i>معلومات الدخول</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>إسم المستخدم</th>
                            <th>آخر عملية تسجيل دخول فاشلة</th>
                            <th>آخر عملية تسجيل دخول ناجحة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <?php
                                $stmt = $pdo->prepare("SELECT fname , sname , lname , tname FROM staffs WHERE staff_id = :id");
                                $stmt->bindParam(":id", $_SESSION['username']);
                                $stmt->execute();
                                $res = $stmt->fetch();
                                $fullname = $res['fname'] . ' ' . $res['sname'] . ' ' . $res['lname'] . ' ' . $res['tname'];
                                echo "<strong>$fullname</strong>";
                                ?>
                            </td>
                            <td><?= LastFailedLogin($_SESSION['failed_login']); ?></td>
                            <td><?= LastSuccessLogin($_SESSION['last_login']); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- البطاقات -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card dash-card" style="background-color: #6c5ce7;">
                <h6><i class="fa-solid fa-users"></i> موظفين القسم</h6>
                <p>
                    <?php
                    $sql = "SELECT COUNT(*) as c FROM staffs";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $rows = $stmt->fetch();
                    if ($_SESSION['role'] == 1) {
                        echo "<a href='users.php?do=Manage'>{$rows['c']}</a>";
                    } else {
                        echo $rows['c'];
                    }
                    ?>
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dash-card" style="background-color: #ff7675;">
                <h6><i class="fa-solid fa-box"></i> البنود</h6>
                <p>
                    <?php
                    $sql = "SELECT COUNT(*) as c FROM items";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $rows = $stmt->fetch();
                    echo "<a href='items.php?do=Items'>{$rows['c']}</a>";
                    ?>
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dash-card" style="background-color: #e84393;">
                <h6><i class="fa-solid fa-hand-holding-heart"></i> المستفيدون</h6>
                <p>
                    <?php
                    $sql = "SELECT COUNT(*) as c FROM beneficiaries";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute();
                    $rows = $stmt->fetch();
                    echo "<a href='beneficiaries.php?do=Beneficiaries'>{$rows['c']}</a>";
                    ?>
                </p>
            </div>
        </div>
    </div>

    <!-- جدول الإحصائيات -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-secondary text-white fw-bold"><i class="fa-solid fa-chart-column me-2"></i>إحصائيات السنة المالية الحالية</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle">
                    <thead>
                        <tr class="table-primary">
                            <th>السنة المالية</th>
                            <th>مجموع السندات</th>
                            <th>السندات المصروفة</th>
                            <th>السندات الفارغة</th>
                            <th>السندات المحجوزة</th>
                            <th>المبلغ المصروف</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fw-bold text-primary">
                            <td><?= date("Y") ?></td>
                            <td>
                                <?php
                                $sql = "SELECT COUNT(*) AS total FROM expenses WHERE fyear = year(CURDATE())";
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute();
                                $rows = $stmt->fetch();
                                echo $rows['total'];
                                ?>
                            </td>
                            <td>
                                <?php
                                $sql = "SELECT COUNT(*) AS totalx FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL";
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute();
                                $rows = $stmt->fetch();
                                echo "<a href='bonds.php?do=Bonds'>{$rows['totalx']}</a>";
                                ?>
                            </td>
                            <td>
                                <?php
                                $sql = "SELECT COUNT(*) AS total FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NULL";
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute();
                                $rows = $stmt->fetch();
                                echo "<a href='bonds.php?do=EmptyBonds'>{$rows['total']}</a>";
                                ?>
                            </td>
                            <td>
                                <?php
                                $sql = "SELECT COUNT(*) AS total FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NULL AND is_booked = 1";
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute();
                                $rows = $stmt->fetch();
                                echo $rows['total'];
                                ?>
                            </td>
                            <td>
                                <?php
                                $sql = "SELECT SUM(money_expensed) AS sum FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL";
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute();
                                $rows = $stmt->fetch();
                                $xyz = $rows['sum'];
                                echo "<a href='expenses.php?do=Expenses'>{$xyz}</a>";
                                ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- الجداول الأخيرة -->
    <div class="row">
        <div class="col-lg-6 mb-4">
            <?php
            $daysbefore = time() - 5 * 24 * 60 * 60;
            $daystimestamp = date('Y-m-d H:i:s', $daysbefore);

            $yesterday = time() - 1 * 24 * 60 * 60;
            $yesterdayx = date('l', $yesterday);

            $daybeforeyesterday = time() - 2 * 24 * 60 * 60;
            $daybeforeyesterdayx = date('l', $daybeforeyesterday);

            $today = date('l');

            $sql = "SELECT CONCAT(staffs.fname,' ',staffs.sname,' ',staffs.lname,' ',staffs.tname) AS staff_name,
                    staffs.last_login, dayname(staffs.last_login) AS dayofweek
                    FROM staffs
                    WHERE staffs.last_login BETWEEN '$daystimestamp' AND CURRENT_TIMESTAMP()
                    ORDER BY staffs.last_login DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $results = $stmt->fetchAll();
            $count = $stmt->rowCount();
            ?>
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>آخر تسجيلات الدخول</div>
                <div class="card-body table-responsive">
                    <table class="table table-striped table-bordered text-center align-middle">
                        <?php if ($count == 0) { ?>
                            <tr><td colspan="4" class="text-danger">لم يتم رصد أي تسجيل دخول خلال 5 أيام الماضية</td></tr>
                        <?php } else { ?>
                            <thead>
                                <tr class="table-success">
                                    <th>إسم الموظف</th>
                                    <th>اليوم</th>
                                    <th>التاريخ</th>
                                    <th>الوقت</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                foreach ($results as $rows) {
                                    $date = explode(' ', $rows['last_login']);
                                    echo "<tr>";
                                    echo "<td>{$rows['staff_name']}</td>";
                                    echo "<td>";
                                    if ($rows['dayofweek'] == $today) echo "<span class='text-success'>اليوم</span>";
                                    elseif ($rows['dayofweek'] == $yesterdayx) echo "<span class='text-danger'>أمس</span>";
                                    elseif ($rows['dayofweek'] == $daybeforeyesterdayx) echo "<span class='text-danger'>قبل أمس</span>";
                                    else echo ArabicWeekDays($rows['dayofweek']);
                                    echo "</td>";
                                    echo "<td>" . printGoodDate($date[0]) . "</td>";
                                    echo "<td>{$date[1]}</td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <?php
            $sql = "SELECT * FROM expenses WHERE fyear = year(CURDATE()) AND created_at IS NOT NULL ORDER BY created_at DESC LIMIT 10";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $results = $stmt->fetchAll();
            $count = $stmt->rowCount();
            ?>
            <div class="card shadow-sm">
                <div class="card-header bg-warning fw-bold"><i class="fa-solid fa-money-bill-wave me-2"></i>آخر عشر مصروفات</div>
                <div class="card-body table-responsive">
                    <table class="table table-striped table-bordered text-center align-middle">
                        <thead>
                            <tr class="table-warning">
                                <th>رقم السند</th>
                                <th>تاريخ الإعتماد</th>
                                <th>المستفيد</th>
                                <th>المبلغ</th>
                                <th>الموظف المعتمد</th>
                                <th>العملية</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($count === 0) {
                                echo "<tr><td colspan='6' class='text-danger'>لا توجد مصروفات</td></tr>";
                            } else {
                                foreach ($results as $rows) {
                                    echo "<tr>";
                                    echo "<td>{$rows['id']}</td>";
                                    echo "<td class='text-primary'>" . printGoodDate($rows['created_at']) . "</td>";
                                    echo "<td>" . getBenificiary($pdo, $rows['beneficiary_id']) . "</td>";
                                    echo "<td>{$rows['money_expensed']}</td>";
                                    echo "<td>" . staff_name($pdo, $rows['created_by'], 'create') . "</td>";
                                    echo "<td>
                                            <a href='expenses.php?do=ViewExpense&id={$rows['id']}&fyear={$rows['fyear']}' class='btn btn-outline-info btn-sm'><i class='fa fa-eye'></i></a>
                                            <a href='expenses.php?do=EditRealExpense&id={$rows['id']}&fyear={$rows['fyear']}' class='btn btn-outline-primary btn-sm'><i class='fa fa-edit'></i></a>
                                          </td>";
                                    echo "</tr>";
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

</body>
</html>

<?php
include "includes/footer.php";

} else {
    header("location: index.php");
    exit();
}
?>
