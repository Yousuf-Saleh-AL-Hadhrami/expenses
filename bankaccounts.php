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
              ORDER BY ba.school_name ASC
              LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $accounts = $stmt->fetchAll();

    // جلب قائمة البنوك للفلاتر
    $banks = $pdo->query("SELECT * FROM banks ORDER BY bank_name ASC")->fetchAll();
?>

    <h2 class='text-center my-4'>📘 الحسابات البنكية</h2>

    <?php if (!empty($_SESSION['flash'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['flash']) ?></div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <!-- نموذج البحث -->
    <form method="GET" class="row g-3 mb-4 bg-light p-3 rounded">
        <input type="hidden" name="do" value="Manage">

        <div class="col-md-3">
            <label class="form-label">اسم المدرسة (عربي / إنجليزي)</label>
            <input type="text" name="school_name" class="form-control" value="<?= htmlspecialchars($filter_school) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">رقم الحساب</label>
            <input type="text" name="account" class="form-control" value="<?= htmlspecialchars($filter_account) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">رمز السويفت</label>
            <input type="text" name="swift_code" class="form-control" value="<?= htmlspecialchars($filter_swift) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">البنك</label>
            <select name="bank_id" class="form-select">
                <option value="">الكل</option>
                <?php foreach ($banks as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= $filter_bank == $b['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['bank_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-12 text-center">
            <button type="submit" class="btn btn-primary mt-2 px-5">🔍 بحث</button>
            <a href="bankaccounts.php?do=Manage" class="btn btn-secondary mt-2 px-5">إعادة تعيين</a>
        </div>
    </form>


   <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex gap-2">
        <a href="bankaccounts.php?do=Add" class="btn btn-outline-primary btn-sm">
            <i class="fa fa-plus"></i> إضافة حساب جديد
        </a>
        <a href="schools.php?do=Manage" class="btn btn-outline-primary btn-sm">
            <i class="fa fa-eye"></i> المدارس
        </a>
    </div>
    <span class="badge bg-info fs-6">إجمالي: <?= $totalRecords ?> حساب</span>
</div>


    <?php if (empty($accounts)): ?>
        <p class="alert alert-warning text-center">❌ لا توجد حسابات .</p>
    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-striped text-center align-middle">
                <thead class="table-primary">
                    <tr>
                        <th>#</th>
                        <th>اسم المدرسة (إنجليزي)</th>
                        <th>رقم الحساب</th>
                        <th>رمز السويفت</th>
                        <th>البنك</th>
                        <th>المدرسة</th>
                        <th>العملية</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accounts as $i => $acc): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td><?= htmlspecialchars($acc['school_name']) ?></td>
                            <td><?= htmlspecialchars($acc['account']) ?></td>
                            <td><?= htmlspecialchars($acc['swift_code']) ?></td>
                            <td><?= htmlspecialchars($acc['bank_name']) ?></td>
                            <td><?= htmlspecialchars($acc['applicant_name']) ?></td>
                            <td>
                                <a href="bankaccounts.php?do=Edit&id=<?= $acc['id'] ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fa fa-pen"></i>
                                </a>
                                <!-- <a href="bankaccounts.php?do=Delete&id=<?= $acc['id'] ?>" class="btn btn-outline-danger btn-sm"
                                   onclick="return confirm('هل أنت متأكد من الحذف؟')">
                                    <i class="fa fa-trash"></i>
                                </a> -->
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- التصفح -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?do=Manage&page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>

    <?php endif; ?>

<?php

// ===================== Add =====================
}elseif ($do == 'Add') {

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
            <a href="bank_accounts.php?do=Manage" class="btn btn-secondary ms-3">عودة</a>
        </div>
    </form>

    <?php
}
 elseif ($do == 'Delete' && $id) {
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

require_once "./includes/footer.php";
?>