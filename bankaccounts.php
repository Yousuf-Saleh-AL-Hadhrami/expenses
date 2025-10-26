<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("location:logout.php");
    exit;
}

require './includes/dbconnect.php';
require './includes/header.php';
require './includes/navbar.php';
require './includes/functions.php';

date_default_timezone_set('Asia/Muscat');


$do = $_GET['do'] ?? 'Manage';
$id = $_GET['id'] ?? null;


$errors = [];

echo "<div style='width:95%; margin:auto;'>";

// ===================== Manage =====================
if ($do == 'Manage') {
    // إعداد التصفح (Pagination)
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = 200;
    $offset = ($page - 1) * $perPage;

    // الفلاتر
    $filter_school = $_GET['school_name'] ?? '';
    $filter_account = $_GET['account'] ?? '';
    $filter_swift = $_GET['swift_code'] ?? '';
    $filter_bank = $_GET['bank_id'] ?? '';

    // بناء WHERE
    $where = [];
    $params = [];

    if ($filter_school !== '') {
        $where[] = "ba.school_name LIKE ? OR a.applicant_name LIKE ?";
        $params[] = "%$filter_school%";
        $params[] = "%$filter_school%";
    }

    if ($filter_account !== '') {
        $where[] = "ba.account LIKE ?";
        $params[] = "%$filter_account%";
    }

    if ($filter_swift !== '') {
        $where[] = "ba.swift_code LIKE ?";
        $params[] = "%$filter_swift%";
    }

    if ($filter_bank !== '') {
        $where[] = "b.id = ?";
        $params[] = $filter_bank;
    }

    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

    // حساب العدد الكلي
    $countQuery = "SELECT COUNT(*) FROM bank_accounts ba
                   LEFT JOIN banks b ON ba.bank_id = b.id
                   LEFT JOIN applicants a ON ba.applicant_id = a.id
                   $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalRecords = $stmt->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);

    // جلب البيانات
    $query = "SELECT 
                ba.id,
                ba.account,
                ba.swift_code,
                ba.school_name,
                b.bank_name,
                a.applicant_name
              FROM bank_accounts ba
              LEFT JOIN banks b ON ba.bank_id = b.id
              LEFT JOIN applicants a ON ba.applicant_id = a.id
              $whereClause
              ORDER BY a.applicant_name ASC
              LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $accounts = $stmt->fetchAll();

    // جلب قائمة البنوك للفلاتر
    $banks = $pdo->query("SELECT * FROM banks ORDER BY bank_name ASC")->fetchAll();
?>

    <div class="container-fluid">
        <!-- Header Section -->
        <div class="d-flex justify-content-between align-items-center bg-white p-3 border-bottom">
            <h2 class="h4 mb-0">
                <i class="fas fa-university text-primary"></i> الحسابات البنكية
            </h2>
            <div>
                <a href="bankaccounts.php?do=Add" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> إضافة حساب جديد
                </a>
                <a href="schools.php?do=Manage" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-school"></i> المدارس
                </a>
            </div>
        </div>

        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="alert alert-success mt-3"><?= htmlspecialchars($_SESSION['flash']) ?></div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <!-- Search Form -->
        <div class="card shadow-sm mt-3">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-search"></i> بحث الحسابات
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <input type="hidden" name="do" value="Manage">

                    <div class="col-md-3">
                        <label class="form-label">المدرسة</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-school"></i></span>
                            <input type="text" name="school_name" class="form-control" value="<?= htmlspecialchars($filter_school) ?>" placeholder="عربي / إنجليزي">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">البنك</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-university"></i></span>
                            <select name="bank_id" class="form-select">
                                <option value="">الكل</option>
                                <?php foreach ($banks as $b): ?>
                                    <option value="<?= $b['id'] ?>" <?= $filter_bank == $b['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($b['bank_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">اسم المدرسة (إنجليزي)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-language"></i></span>
                            <input type="text" name="school_name" class="form-control" value="<?= htmlspecialchars($filter_school) ?>" placeholder="اسم المدرسة بالإنجليزي">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">رقم الحساب والسويفت</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-hashtag"></i></span>
                            <input type="text" name="account" class="form-control" value="<?= htmlspecialchars($filter_account) ?>" placeholder="رقم الحساب">
                            <input type="text" name="swift_code" class="form-control" value="<?= htmlspecialchars($filter_swift) ?>" placeholder="رمز السويفت">
                        </div>
                    </div>

                    <div class="col-12 text-center">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-search"></i> بحث
                        </button>
                    </div>
                </form>
            </div>
        </div>


        <!-- Results Summary -->
        <div class="d-flex justify-content-end mt-3">
            <span class="badge bg-primary fs-6">
                <i class="fas fa-calculator"></i> إجمالي الحسابات: <?= $totalRecords ?>
            </span>
        </div>

        <?php if (empty($accounts)): ?>
            <div class="alert alert-warning text-center mt-3">
                <i class="fas fa-exclamation-triangle"></i> لا توجد حسابات بنكية متوفرة
            </div>
        <?php else: ?>
            <!-- Excel Export Button -->
            <div class="card shadow-sm mt-3">
                <div class="card-body">
                    <button type="button" class="btn btn-success btn-sm" onclick="exportToExcel('accountsTable')">
                        <i class="fas fa-file-excel"></i> تصدير إلى إكسل
                    </button>
                </div>
            </div>

            <!-- Results Table -->
            <div class="card shadow-sm mt-3">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="accountsTable">
                            <thead class="bg-primary text-white">
                                <tr class="text-center">
                                    <th class="py-2">#</th>
                                    <th class="py-2">المدرسة</th>
                                    <th class="py-2">البنك</th>
                                    <th class="py-2">اسم المدرسة (إنجليزي)</th>
                                    <th class="py-2">رمز السويفت</th>
                                    <th class="py-2">رقم الحساب</th>
                                    <th class="py-2">العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($accounts as $i => $acc): ?>
                                    <tr class="text-center">
                                        <td class="fw-bold"><?= $offset + $i + 1 ?></td>
                                        <td><?= htmlspecialchars($acc['applicant_name']) ?></td>
                                        <td><?= htmlspecialchars($acc['bank_name']) ?></td>
                                        <td><?= htmlspecialchars($acc['school_name']) ?></td>
                                        <td><?= htmlspecialchars($acc['swift_code']) ?></td>
                                        <td class="text-primary fw-bold"><?= htmlspecialchars($acc['account']) ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="bankaccounts.php?do=Edit&id=<?= $acc['id'] ?>"
                                                    class="btn btn-sm btn-primary" title="تعديل">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <!-- <a href="bankaccounts.php?do=Delete&id=<?= $acc['id'] ?>" 
                                                   class="btn btn-sm btn-danger confirm" 
                                                   title="حذف">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a> -->
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="mt-4" aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?do=Manage&page=<?= ($page - 1) ?><?= $filter_bank ? '&bank_id=' . $filter_bank : '' ?><?= $filter_school ? '&school_name=' . $filter_school : '' ?><?= $filter_account ? '&account=' . $filter_account : '' ?><?= $filter_swift ? '&swift_code=' . $filter_swift : '' ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?do=Manage&page=<?= $i ?><?= $filter_bank ? '&bank_id=' . $filter_bank : '' ?><?= $filter_school ? '&school_name=' . $filter_school : '' ?><?= $filter_account ? '&account=' . $filter_account : '' ?><?= $filter_swift ? '&swift_code=' . $filter_swift : '' ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?do=Manage&page=<?= ($page + 1) ?><?= $filter_bank ? '&bank_id=' . $filter_bank : '' ?><?= $filter_school ? '&school_name=' . $filter_school : '' ?><?= $filter_account ? '&account=' . $filter_account : '' ?><?= $filter_swift ? '&swift_code=' . $filter_swift : '' ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>

        <?php endif; ?>

    <?php

    // ===================== Add =====================
} elseif ($do == 'Add') {

    $bank = [];

    // ✅ جلب المدارس فقط (applicant_type_id = 2)
    $applicants = $pdo->query("SELECT * FROM applicants WHERE applicant_type_id = 2 ORDER BY applicant_name ASC")->fetchAll();

    // ✅ جلب جميع البنوك من جدول banks
    $banks = $pdo->query("SELECT * FROM banks ORDER BY bank_name ASC")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === "POST") {
        $errors = [];

        // جمع البيانات من النموذج
        $account       = $_POST['account']       ?? null;
        $swift_code    = $_POST['swift_code']    ?? null;
        $school_name   = $_POST['school_name']   ?? null;
        $bank_id       = $_POST['bank_id']       ?? null; // ✅ الآن نستخدم bank_id بدل bank_name
        $applicant_id  = $_POST['applicant_id']  ?? null;

        // ✅ التحقق من المدخلات المطلوبة
        if (empty($account))      $errors['account'] = "رقم الحساب مطلوب";
        if (empty($swift_code))   $errors['swift_code'] = "رمز السويفت مطلوب";
        if (empty($school_name))  $errors['school_name'] = "اسم المدرسة مطلوب";
        if (empty($bank_id))      $errors['bank_id'] = "يرجى اختيار البنك";
        if (empty($applicant_id)) $errors['applicant_id'] = "يرجى اختيار المدرسة";

        if (empty($errors)) {
            try {
                // إدخال البيانات في جدول bank_accounts
                $stmt = $pdo->prepare("INSERT INTO bank_accounts 
                    (account, swift_code, school_name, bank_id, applicant_id)
                    VALUES (?, ?, ?, ?, ?)");

                $stmt->execute([
                    $account,
                    $swift_code,
                    $school_name,
                    $bank_id,
                    $applicant_id
                ]);

                $_SESSION['flash'] = "✅ تم إضافة الحساب البنكي بنجاح.";
                header("Location: bankaccounts.php?do=Manage");
                exit;
            } catch (Exception $e) {
                $errors['db'] = "حدث خطأ أثناء حفظ البيانات: " . $e->getMessage();
            }
        }
    }
    ?>
        <h2 class="text-center">إضافة حساب بنكي</h2>

        <form method="POST" class="mt-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">بيانات الحساب البنكي</div>
                <div class="card-body row g-3">
                    <div class="col-md-4">
                        <label>رقم الحساب</label>
                        <input type="text" name="account" class="form-control"
                            value="<?= htmlspecialchars($_POST['account'] ?? $bank['account'] ?? '') ?>">
                        <?php if (isset($errors['account'])) echo "<small class='text-danger'>{$errors['account']}</small>"; ?>
                    </div>

                    <div class="col-md-4">
                        <label>رمز السويفت</label>
                        <input type="text" name="swift_code" class="form-control"
                            value="<?= htmlspecialchars($_POST['swift_code'] ?? $bank['swift_code'] ?? '') ?>">
                        <?php if (isset($errors['swift_code'])) echo "<small class='text-danger'>{$errors['swift_code']}</small>"; ?>
                    </div>

                    <div class="col-md-4">
                        <label>اسم المدرسة بالإنجليزي</label>
                        <input type="text" name="school_name" class="form-control"
                            value="<?= htmlspecialchars($_POST['school_name'] ?? $bank['school_name'] ?? '') ?>">
                        <?php if (isset($errors['school_name'])) echo "<small class='text-danger'>{$errors['school_name']}</small>"; ?>
                    </div>

                    <div class="col-md-4">
                        <label>اسم البنك</label>
                        <select name="bank_id" class="form-select">
                            <option value="">اختر البنك...</option>
                            <?php foreach ($banks as $b): ?>
                                <option value="<?= $b['id'] ?>"
                                    <?= ($_POST['bank_id'] ?? $bank['bank_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b['bank_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['bank_id'])) echo "<small class='text-danger'>{$errors['bank_id']}</small>"; ?>
                    </div>

                    <div class="col-md-4">
                        <label>إسم المدرسة</label>
                        <select name="applicant_id" class="form-select">
                            <option value="">اختر المدرسة...</option>
                            <?php foreach ($applicants as $app): ?>
                                <option value="<?= $app['id'] ?>"
                                    <?= ($_POST['applicant_id'] ?? $bank['applicant_id'] ?? '') == $app['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($app['applicant_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['applicant_id'])) echo "<small class='text-danger'>{$errors['applicant_id']}</small>"; ?>
                    </div>
                </div>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-lg btn-success px-5">💾 حفظ الحساب</button>
            </div>
        </form>

    <?php
}



// ===================== Edit =====================
elseif ($do == 'Edit') {
    // Make sure $id is set and valid
    if (!$id) {
        echo "<p class='alert alert-danger'>الحساب البنكي غير موجود</p>";
        exit;
    }

    // Fetch existing bank account data
    $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE id = ?");
    $stmt->execute([$id]);
    $bank = $stmt->fetch();
    if (!$bank) {
        echo "<p class='alert alert-danger'>الحساب البنكي غير موجود</p>";
        exit;
    }

    // Get applicants of type 2 (schools)
    $applicants = $pdo->query("SELECT * FROM applicants WHERE applicant_type_id = 2 ORDER BY applicant_name ASC")->fetchAll();

    // Get all banks ordered by name
    $banks = $pdo->query("SELECT * FROM banks ORDER BY bank_name ASC")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === "POST") {
        $errors = [];

        // Collect input data
        $account       = $_POST['account']       ?? null;
        $swift_code    = $_POST['swift_code']    ?? null;
        $school_name   = $_POST['school_name']   ?? null;
        $bank_id       = $_POST['bank_id']       ?? null;
        $applicant_id  = $_POST['applicant_id']  ?? null;

        // Validate required fields
        if (empty($account))      $errors['account'] = "رقم الحساب مطلوب";
        if (empty($swift_code))   $errors['swift_code'] = "رمز السويفت مطلوب";
        if (empty($school_name))  $errors['school_name'] = "اسم المدرسة مطلوب";
        if (empty($bank_id))      $errors['bank_id'] = "يرجى اختيار البنك";
        if (empty($applicant_id)) $errors['applicant_id'] = "يرجى اختيار المدرسة";

        if (empty($errors)) {
            try {
                // Update the bank_accounts record
                $stmt = $pdo->prepare("UPDATE bank_accounts SET account = ?, swift_code = ?, school_name = ?, bank_id = ?, applicant_id = ? WHERE id = ?");
                $stmt->execute([
                    $account,
                    $swift_code,
                    $school_name,
                    $bank_id,
                    $applicant_id,
                    $id
                ]);

                $_SESSION['flash'] = "✅ تم تعديل الحساب البنكي بنجاح.";
                header("Location: bankaccounts.php?do=Manage");
                exit;
            } catch (Exception $e) {
                $errors['db'] = "حدث خطأ أثناء تحديث البيانات: " . $e->getMessage();
            }
        }
    }
    ?>

        <h2 class="text-center">تعديل حساب بنكي</h2>

        <form method="POST" class="mt-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">بيانات الحساب البنكي</div>
                <div class="card-body row g-3">
                    <div class="col-md-4">
                        <label>رقم الحساب</label>
                        <input type="text" name="account" class="form-control"
                            value="<?= htmlspecialchars($_POST['account'] ?? $bank['account'] ?? '') ?>">
                        <?php if (isset($errors['account'])) echo "<small class='text-danger'>{$errors['account']}</small>"; ?>
                    </div>

                    <div class="col-md-4">
                        <label>رمز السويفت</label>
                        <input type="text" name="swift_code" class="form-control"
                            value="<?= htmlspecialchars($_POST['swift_code'] ?? $bank['swift_code'] ?? '') ?>">
                        <?php if (isset($errors['swift_code'])) echo "<small class='text-danger'>{$errors['swift_code']}</small>"; ?>
                    </div>

                    <div class="col-md-4">
                        <label>اسم المدرسة بالإنجليزي</label>
                        <input type="text" name="school_name" class="form-control"
                            value="<?= htmlspecialchars($_POST['school_name'] ?? $bank['school_name'] ?? '') ?>">
                        <?php if (isset($errors['school_name'])) echo "<small class='text-danger'>{$errors['school_name']}</small>"; ?>
                    </div>

                    <div class="col-md-4">
                        <label>اسم البنك</label>
                        <select name="bank_id" class="form-select">
                            <option value="">اختر البنك...</option>
                            <?php foreach ($banks as $b): ?>
                                <option value="<?= $b['id'] ?>"
                                    <?= ($_POST['bank_id'] ?? $bank['bank_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b['bank_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['bank_id'])) echo "<small class='text-danger'>{$errors['bank_id']}</small>"; ?>
                    </div>

                    <div class="col-md-4">
                        <label>إسم المدرسة</label>
                        <select name="applicant_id" class="form-select">
                            <option value="">اختر المدرسة...</option>
                            <?php foreach ($applicants as $app): ?>
                                <option value="<?= $app['id'] ?>"
                                    <?= ($_POST['applicant_id'] ?? $bank['applicant_id'] ?? '') == $app['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($app['applicant_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['applicant_id'])) echo "<small class='text-danger'>{$errors['applicant_id']}</small>"; ?>
                    </div>
                </div>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-lg btn-primary px-5">✏️ تعديل الحساب</button>
                <a href="bankaccounts.php?do=Manage" class="btn btn-secondary ms-3">عودة</a>
            </div>
        </form>

    <?php
} elseif ($do == 'Delete' && $id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM bank_accounts WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['flash'] = '✅ تم حذف الحساب البنكي بنجاح.';
        } else {
            $_SESSION['flash'] = '⚠️ لم يتم العثور على الحساب البنكي المحدد.';
        }

        header("Location: bankaccounts.php?do=Manage");
        exit;
    } catch (Exception $e) {
        $_SESSION['flash'] = '❌ حدث خطأ أثناء حذف الحساب البنكي: ' . $e->getMessage();
        header("Location: bankaccounts.php?do=Manage");
        exit;
    }
}

// Add Excel export function
    ?>
    <script>
        function exportToExcel(tableID) {
            var table = document.getElementById(tableID);
            var wb = XLSX.utils.table_to_book(table, {
                sheet: "الحسابات البنكية"
            });
            XLSX.writeFile(wb, 'bank_accounts.xlsx');
        }
    </script>
    <?php
    require_once "./includes/footer.php";
    ?>