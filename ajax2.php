<?php
session_start();
require_once './includes/functions.php';
require_once './includes/dbconnect.php';

check_session_timeout("logout.php");

if (empty($_SESSION['username'])) {
    header("location: ../public/index.php");
    exit;
}


if (isset($_GET['year']) && isset($_GET['action']) && $_GET['action'] === 'fetch_bonds') {

    $selectedYear = intval($_GET['year']);

    $stmt = $pdo->prepare("
        SELECT * 
        FROM expenses 
        WHERE created_at IS NULL 
          AND is_booked = 0 
          AND fyear = :fyear
    ");
    $stmt->execute([':fyear' => $selectedYear]);

    $rows = $stmt->fetchAll();
    $count = $stmt->rowCount();
    ?>

    <!-- START: نفس تنسيق #details في الصفحة -->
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
                            <td class="text-center"><?= $selectedYear ?></td>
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
                               لا توجد سندات فارغة متاحة للحجز
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- END: نفس تنسيق #details في الصفحة -->

    <?php
    exit;
}
?>
