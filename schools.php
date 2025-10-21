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
    $where = ["a.applicant_type_id = 2"]; // عرض المدارس فقط
    $params = [];

    if ($filter_school !== '') {
        $where[] = "a.applicant_name LIKE ?";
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
    $countQuery = "SELECT COUNT(*) 
                   FROM applicants a
                   LEFT JOIN bank_accounts ba ON ba.applicant_id = a.id
                   LEFT JOIN banks b ON ba.bank_id = b.id
                   $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalRecords = $stmt->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);

    // جلب البيانات
    $query = "SELECT 
                a.id AS applicant_id,
                a.applicant_name,
                ba.account,
                ba.swift_code,
                b.bank_name
              FROM applicants a
              LEFT JOIN bank_accounts ba ON ba.applicant_id = a.id
              LEFT JOIN banks b ON ba.bank_id = b.id
              $whereClause
              ORDER BY a.applicant_name ASC
              LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $schools = $stmt->fetchAll();

    // جلب قائمة البنوك للفلاتر
    $banks = $pdo->query("SELECT * FROM banks ORDER BY bank_name ASC")->fetchAll();
?>

    <h2 class='text-center my-4'>المدارس</h2>

    <!-- نموذج البحث -->
    <form method="GET" class="row align-items-center g-2 mb-3 bg-light p-2 rounded">
        <input type="hidden" name="do" value="Manage">

        <div class="col-md-4 col-sm-6">
            <label class="form-label mb-1">اسم المدرسة (عربي)</label>
            <div class="input-group">
                <input type="text" name="school_name" class="form-control form-control"
                    placeholder="ابحث عن مدرسة..."
                    value="<?= htmlspecialchars($filter_school) ?>">
                <button type="submit" class="btn btn-primary ">🔍 بحث</button>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between mb-3">
        <a href="schools.php?do=AddSchool" class="btn btn-outline-primary btn-md"><i class="fa fa-plus"></i> إضافة مدرسة</a>
        <span class="badge bg-info fs-6">إجمالي: <?= $totalRecords ?> مدرسة</span>
    </div>

    <?php if (empty($schools)): ?>
        <p class="alert alert-warning text-center">❌ لا توجد مدارس .</p>
    <?php else: ?>
        <?php
        if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-success text-center mt-3">
                <?= htmlspecialchars($_SESSION['flash']) ?>
            </div>
        <?php
            unset($_SESSION['flash']);
        endif;
        ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover text-center align-middle">
                <thead class="table-primary">
                    <tr>
                        <th>#</th>
                        <th>اسم المدرسة</th>
                        <th>العملية</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schools as $i => $s): ?>
<tr>
    <td><?= $offset + $i + 1 ?></td>
    <td><?= htmlspecialchars($s['applicant_name']) ?></td>
    <td class="text-center">

        <!-- 🔵 زر التعديل -->
        <a href="schools.php?do=EditSchool&id=<?= $s['applicant_id'] ?>" 
           class="btn btn-sm btn-outline-primary" title='تعديل'>
            <i class="fa fa-pen"></i>
        </a>

        <!-- 🔴 زر الحذف -->
        <form action="schools.php?do=DeleteSchool&id=<?= $s['applicant_id'] ?>" 
              method="POST" 
              style="display:inline-block;" 
              onsubmit="return confirm('هل أنت متأكد من حذف هذه المدرسة؟');">
            <button type="submit" name="confirm_delete" 
                    class="btn btn-sm btn-outline-danger" title='حذف'>
                <i class="fa fa-trash"></i>
            </button>
        </form>

    </td>
</tr>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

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
} elseif ($do == 'AddSchool') {

    if ($_SERVER['REQUEST_METHOD'] === "POST") {
        $errors = [];

        // جمع البيانات من النموذج
        $applicant_name = $_POST['applicant_name'] ?? null;

        // ✅ التحقق من المدخلات المطلوبة
        if (empty($applicant_name)) {
            $errors['applicant_name'] = "اسم المدرسة مطلوب";
        }

        if (empty($errors)) {
            try {
                // إدخال المدرسة الجديدة في جدول applicants
                $stmt = $pdo->prepare("INSERT INTO applicants (applicant_name, applicant_type_id) VALUES (?, 2)");
                $stmt->execute([$applicant_name]);

                $_SESSION['flash'] = "✅ تم إضافة المدرسة بنجاح.";
                header("Location: schools.php?do=Manage");
                exit;
            } catch (Exception $e) {
                $errors['db'] = "حدث خطأ أثناء حفظ البيانات: " . $e->getMessage();
            }
        }
    }
?>

    <h2 class="text-center mb-4">إضافة مدرسة جديدة</h2>

    <form method="POST" class="mt-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">بيانات المدرسة</div>
            <div class="card-body row g-3">
                <div class="col-md-6 mx-auto">
                    <label>اسم المدرسة (إنجليزي)</label>
                    <input type="text" name="applicant_name" class="form-control"
                        value="<?= htmlspecialchars($_POST['applicant_name'] ?? '') ?>">
                    <?php if (isset($errors['applicant_name'])): ?>
                        <small class="text-danger"><?= $errors['applicant_name'] ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (isset($errors['db'])): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($errors['db']) ?></div>
        <?php endif; ?>

        <div class="text-center">
            <button type="submit" class="btn btn-lg btn-success px-5">💾 حفظ المدرسة</button>
            <a href="schools.php?do=Manage" class="btn btn-lg btn-secondary px-5">↩️ رجوع</a>
        </div>
    </form>

<?php
} elseif ($do == 'EditSchool') {

    // ✅ جلب رقم المدرسة المطلوب تعديلها
    $school_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    // ✅ التحقق من وجود المدرسة في قاعدة البيانات
    $stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ? AND applicant_type_id = 2");
    $stmt->execute([$school_id]);
    $school = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$school) {
        echo "<div class='alert alert-danger text-center mt-5'>❌ لم يتم العثور على المدرسة المطلوبة.</div>";
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === "POST") {
        $errors = [];
        $applicant_name = $_POST['applicant_name'] ?? null;

        // ✅ التحقق من المدخلات
        if (empty($applicant_name)) {
            $errors['applicant_name'] = "اسم المدرسة مطلوب";
        }

        if (empty($errors)) {
            try {
                // ✅ تحديث بيانات المدرسة
                $stmt = $pdo->prepare("UPDATE applicants SET applicant_name = ? WHERE id = ? AND applicant_type_id = 2");
                $stmt->execute([$applicant_name, $school_id]);

                $_SESSION['flash'] = "✅ تم تحديث بيانات المدرسة بنجاح.";
                header("Location: schools.php?do=Manage");
                exit;
            } catch (Exception $e) {
                $errors['db'] = "حدث خطأ أثناء تحديث البيانات: " . $e->getMessage();
            }
        }
    }
?>

    <h2 class="text-center mb-4">تعديل بيانات المدرسة</h2>

    <form method="POST" class="mt-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-warning text-dark fw-bold">بيانات المدرسة</div>
            <div class="card-body row g-3">
                <div class="col-md-6 mx-auto">
                    <label>اسم المدرسة (إنجليزي)</label>
                    <input type="text" name="applicant_name" class="form-control"
                        value="<?= htmlspecialchars($_POST['applicant_name'] ?? $school['applicant_name']) ?>">
                    <?php if (isset($errors['applicant_name'])): ?>
                        <small class="text-danger"><?= $errors['applicant_name'] ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (isset($errors['db'])): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($errors['db']) ?></div>
        <?php endif; ?>

        <div class="text-center">
            <button type="submit" class="btn btn-lg btn-success px-5">💾 حفظ التعديلات</button>
            <a href="schools.php?do=Manage" class="btn btn-lg btn-secondary px-5">↩️ رجوع</a>
        </div>
    </form>

<?php
} elseif ($do == 'DeleteSchool') {

    // ✅ جلب رقم المدرسة المطلوب حذفها
    $school_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    // ✅ التحقق من وجود المدرسة في قاعدة البيانات
    $stmt = $pdo->prepare("SELECT * FROM applicants WHERE id = ? AND applicant_type_id = 2");
    $stmt->execute([$school_id]);
    $school = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$school) {
        echo "<div class='alert alert-danger text-center mt-5'>❌ لم يتم العثور على المدرسة المطلوبة.</div>";
        exit;
    }

    // ✅ تأكيد الحذف (يمكن لاحقاً إضافة صفحة تأكيد)
    if (isset($_POST['confirm_delete'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM applicants WHERE id = ? AND applicant_type_id = 2");
            $stmt->execute([$school_id]);

            $_SESSION['flash'] = "🗑️ تم حذف المدرسة بنجاح.";
            header("Location: schools.php?do=Manage");
            exit;
        } catch (Exception $e) {
            echo "<div class='alert alert-danger text-center mt-5'>حدث خطأ أثناء الحذف: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
?>
    <div class="text-center mt-5">
        <div class="alert alert-warning mx-auto" style="max-width: 600px;">
            ⚠️ هل أنت متأكد من رغبتك في حذف المدرسة:
            <strong><?= htmlspecialchars($school['applicant_name']) ?></strong>؟
        </div>

        <form method="POST">
            <button type="submit" name="confirm_delete" class="btn btn-danger btn-lg px-5">نعم، احذف</button>
            <a href="schools.php?do=Manage" class="btn btn-secondary btn-lg px-5">إلغاء</a>
        </form>
    </div>
<?php
}




require_once "./includes/footer.php";
?>