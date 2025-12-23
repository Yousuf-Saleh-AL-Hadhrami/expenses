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
    // جلب قائمة البنوك للفلاتر
    $banks = $pdo->query("SELECT * FROM banks ORDER BY bank_name ASC")->fetchAll();
?>

    <div class="container-fluid">
        <!-- Header -->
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

        <!-- نموذج البحث -->
        <div class="card shadow-sm mt-3">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-search"></i> بحث الحسابات
            </div>
            <div class="card-body">
                <form id="searchForm" class="row g-3">
                    <input type="hidden" name="do" value="Manage">

                    <div class="col-md-3">
                        <label class="form-label">المدرسة</label>
                        <input type="text" name="school_name_arabic" class="form-control"
                            placeholder="أدخل أسماء المدارس وافصل بينها -">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">البنك</label>
                        <select name="bank_id" class="form-select">
                            <option value="">الكل</option>
                            <?php foreach ($banks as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['bank_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">اسم المدرسة (إنجليزي)</label>
                        <input type="text" name="school_name_english" class="form-control"
                            placeholder="أدخل أسماء المدارس بالإنجليزية وافصل بينها بـ -">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">رقم الحساب والسويفت</label>
                        <div class="row">
                            <div class="col-6">
                                <input type="text" name="account" class="form-control" placeholder="رقم الحساب">
                            </div>
                            <div class="col-6">
                                <input type="text" name="swift_code" class="form-control" placeholder="رمز السويفت">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Excel Export Button -->
        <div class="card shadow-sm mt-3">
            <div class="card-body">
                <button type="button" class="btn btn-success btn-sm" onclick="exportToExcel('accountsTable')">
                    <i class="fas fa-file-excel"></i> تصدير إلى إكسل
                </button>
            </div>
        </div>


        <!-- جدول النتائج -->
        <div class="card shadow-sm mt-3">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="accountsTable">
                        <thead class="bg-primary text-white">
                            <tr class="text-center">
                                <th>#</th>
                                <th>المدرسة</th>
                                <th>البنك</th>
                                <th>اسم المدرسة (إنجليزي)</th>
                                <th>رمز السويفت</th>
                                <th>رقم الحساب</th>
                                <th>العمليات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- سيتم إدراج النتائج هنا -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        function fetchData() {
            const formData = new FormData(document.getElementById('searchForm'));

            fetch('search_bank_accounts.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    document.querySelector('#accountsTable tbody').innerHTML = data;
                })
                .catch(error => console.error('Error:', error));
        }

        // تحميل كل البيانات عند فتح الصفحة
        document.addEventListener('DOMContentLoaded', fetchData);

        // فلترة عند الكتابة أو تغيير أي حقل
        document.querySelectorAll('#searchForm input, #searchForm select').forEach(element => {
            element.addEventListener('input', fetchData);
        });
    </script>

<?php } elseif ($do == "Add") { ?>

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
    // function exportToExcel(tableID) {
    //     var table = document.getElementById(tableID);
    //     var wb = XLSX.utils.table_to_book(table, {
    //         sheet: "الحسابات البنكية"
    //     });
    //     XLSX.writeFile(wb, 'bank_accounts.xlsx');
    // }

    function exportToExcel(tableID) {
    var table = document.getElementById(tableID);

    var wb = XLSX.utils.table_to_book(table, {
        sheet: "الحسابات البنكية",
        raw: true   // مهم جدًا
    });

    var ws = wb.Sheets["الحسابات البنكية"];

    // افترض أن رقم الحساب هو العمود F
    var range = XLSX.utils.decode_range(ws['!ref']);

    for (var R = range.s.r + 1; R <= range.e.r; ++R) {
        var cellAddress = XLSX.utils.encode_cell({ r: R, c: 5 }); // العمود السادس
        if (ws[cellAddress]) {
            ws[cellAddress].t = 's'; // تحويل إلى نص
        }
    }

    XLSX.writeFile(wb, 'bank_accounts.xlsx');
}

</script>

<?php
require_once "./includes/footer.php";
?>