<?php
// Setup
session_start();
require 'includes/header.php';
require 'includes/navbar.php';
require 'includes/dbconnect.php'; // database connection
require 'includes/functions.php'; // e.g., clearInput()

$do = $_GET['do'] ?? 'Manage'; // default action

// Shared variables
$errors = [];
$data = [
    'date_taken' => '',
    'reason' => '',
    'money_lent' => '',
    'money_status' => 'taken',
    'date_returned' => '',
    'note' => ''
];
?>

<div class="container">

    <?php if ($do === 'Manage'): ?>
        <h2 class="text-center mb-4"> السلف المالية</h2>

        <?php if (isset($_SESSION['flash'])): ?>
            <div class="alert alert-success"><?= $_SESSION['flash'] ?></div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <!-- Enhanced Search Form -->
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-body bg-light">
                <form method="GET" class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <label for="searchId" class="form-label">رقم السلفة</label>
                        <input type="text" id="searchId" name="search_id" class="form-control" placeholder="ابحث برقم السلفة" 
                            value="<?= isset($_GET['search_id']) ? htmlspecialchars($_GET['search_id']) : '' ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="searchReason" class="form-label">البيان</label>
                        <input type="text" id="searchReason" name="search_reason" class="form-control" placeholder="ابحث في البيان" 
                            value="<?= isset($_GET['search_reason']) ? htmlspecialchars($_GET['search_reason']) : '' ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fa fa-search me-2"></i>بحث
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Filter Links -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="btn-group" role="group" aria-label="Loan filters">
                    <a href="?filter=all" class="btn <?= (!isset($_GET['filter']) || $_GET['filter'] === 'all') ? 'btn-primary' : 'btn-outline-primary' ?>">
                        جميع السلف
                    </a>
                    <a href="?filter=taken" class="btn <?= (isset($_GET['filter']) && $_GET['filter'] === 'taken') ? 'btn-danger' : 'btn-outline-danger' ?>">
                        السلف غير مستعاضه
                    </a>
                    <a href="?filter=returned" class="btn <?= (isset($_GET['filter']) && $_GET['filter'] === 'returned') ? 'btn-success' : 'btn-outline-success' ?>">
                        السلف المستعاضه
                    </a>
                </div>
            </div>
        </div>

        <a href="?do=Add" class="btn btn-primary btn-sm mb-3"><i class="fa-solid fa-plus me-1"></i>إضافة سلفه</a>

        <?php
        // Build the SQL query based on filters and search
        $sql = "SELECT 
                loans.id,
                loans.date_taken,
                loans.reason,
                loans.money_lent,
                COALESCE(expenses.money_expensed, '---') as money_returned,
                COALESCE(expenses.computer_id, '---') as voucher_no,
                COALESCE(expenses.last_expensed, '---') as return_date,
                CASE 
                    WHEN loans.expense_id IS NOT NULL THEN 'returned'
                    ELSE 'taken'
                END as money_status
                FROM loans
                LEFT JOIN expenses ON loans.expense_id = expenses.id 
                AND loans.fyear = expenses.fyear
                WHERE 1=1";
        
        $params = [];

        // Apply status filter
        if (isset($_GET['filter']) && $_GET['filter'] !== 'all') {
            $sql .= " AND money_status = ?";
            $params[] = $_GET['filter'];
        }

        // Apply ID search
        if (isset($_GET['search_id']) && !empty($_GET['search_id'])) {
            $searchId = trim($_GET['search_id']);
            $sql .= " AND loans.id = ?";
            $params[] = $searchId;
        }

        // Apply reason search
        if (isset($_GET['search_reason']) && !empty($_GET['search_reason'])) {
            $searchReason = trim($_GET['search_reason']);
            $sql .= " AND loans.reason LIKE ?";
            $params[] = "%$searchReason%";
        }

        $sql .= " ORDER BY loans.fyear DESC, loans.id ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $loans = $stmt->fetchAll();
        $count = $stmt->rowCount();

        if($count === 0){ 
            // Enhanced alert message
            $searchTerms = [];
            if (!empty($_GET['search_id'])) $searchTerms[] = "رقم السلفة: " . htmlspecialchars($_GET['search_id']);
            if (!empty($_GET['search_reason'])) $searchTerms[] = "البيان: " . htmlspecialchars($_GET['search_reason']);
            
            $searchMessage = !empty($searchTerms) 
                ? " للبحث عن (" . implode(" و ", $searchTerms) . ")"
                : "";
        ?>
            <div class="alert alert-warning d-flex align-items-center" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <div>
                    لا توجد سلف مالية مطابقة<?= $searchMessage ?>
                </div>
            </div>
        <?php } else { ?>

        <table class="table table-bordered text-center">
            <thead style="background-color:#C4E17F">
                <tr class="align-middle">
                    <th>رقم السلفة</th>
                    <th>تاريخ السلفه</th>
                    <th>البيان</th>
                    <th>المبلغ</th>
                    <th>المبلغ المستعاض</th>
                    <th>رقم السند</th>
                    <th>تاريخ الإرجاع</th>
                    <th>الحالة</th>
                    <th>العملية</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($loans as $loan): ?>
                    <tr class="align-middle">
                        <td><?= htmlspecialchars($loan['id']) ?></td>
                        <td><?= printGoodDate(htmlspecialchars($loan['date_taken'])) ?></td>
                        <td><?= htmlspecialchars($loan['reason']) ?></td>
                        <td><?= htmlspecialchars($loan['money_lent']) ?></td>
                        <td><?= htmlspecialchars($loan['money_returned']) ?></td>
                        <td><?= htmlspecialchars($loan['voucher_no']) ?></td>
                        <td><?= $loan['return_date'] !== '---' ? printGoodDate(htmlspecialchars($loan['return_date'])) : '---' ?></td>
                        <td>
                            <span class="badge <?= $loan['money_status'] === 'returned' ? 'bg-success' : 'bg-danger' ?>">
                                <?= $loan['money_status'] === 'returned' ? 'تم السداد' : 'لم يتم السداد' ?>
                            </span>
                        </td>
                        <td>
                            <a href="?do=Edit&id=<?= $loan['id'] ?>" class="btn btn-sm btn-primary" title="تعديل">
                                <i class='fa fa-edit'></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php } ?>
    <?php endif; ?>


<?php if ($do === 'Add'):


    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data['date_taken'] = $_POST['date_taken'];
        $data['fyear'] = date('Y', strtotime($data['date_taken'])); // استخراج السنة من التاريخ المُدخل
        $data['reason'] = clearInput($_POST['reason']);
        $data['money_lent'] = $_POST['money_lent'];
        $data['created_by'] = $_SESSION['username'];
        $data['note'] = clearInput($_POST['note']);

        if (empty($data['date_taken'])) $errors['date_taken'] = 'تاريخ السلفة مطلوب.';
        // Prevent future date
        elseif (strtotime($data['date_taken']) > strtotime(date('Y-m-d'))) {
            $errors['date_taken'] = 'لا يمكن اختيار تاريخ في المستقبل.';
        }
        if (empty($data['reason'])) $errors['reason'] = 'البيان مطلوب.';
        if (!is_numeric($data['money_lent']) || $data['money_lent'] <= 0) $errors['money_lent'] = 'المبلغ غير صالح.';

        if (empty($errors)) {
            // ✅ جلب آخر رقم سلفة لنفس السنة المالية
            $stmt = $pdo->prepare("SELECT MAX(id) FROM loans WHERE fyear = ?");
            $stmt->execute([$data['fyear']]);
            $lastId = $stmt->fetchColumn();
            $newId = $lastId ? $lastId + 1 : 1;

            // ✅ إدراج السلفة مع رقمها السنوي
            $stmt = $pdo->prepare("INSERT INTO loans (id, fyear, date_taken, reason, money_lent, created_by, note)
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $newId,
                $data['fyear'],
                $data['date_taken'],
                $data['reason'],
                $data['money_lent'],
                $data['created_by'],
                $data['note']
            ]);

            $_SESSION['flash'] = "تمت إضافة السلفة بنجاح. رقمها في السنة {$data['fyear']} هو: $newId";
            header('Location: loans.php');
            exit;
        }
    }
?>

<h2 class="text-center mb-4">إضافة سلفة</h2>
<?php include 'loan_form.php'; ?>
<?php endif; ?>


    <?php if ($do === 'Edit'):

        $id = intval($_GET['id']);
        $stmt = $pdo->prepare("SELECT * FROM loans WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            echo "<div class='alert alert-danger'>السلفه غير موجودة.</div>";
            exit;
        }
        $data = $stmt->fetch();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data['date_taken'] = $_POST['date_taken'];
            $data['reason'] = clearInput($_POST['reason']);
            $data['money_lent'] = $_POST['money_lent'];
            $data['date_returned'] = $_POST['date_returned'];
            $data['note'] = clearInput($_POST['note']);

            if (empty($data['date_taken'])) $errors['date_taken'] = 'تاريخ السلفه مطلوب.';
            // Prevent future date
            elseif (strtotime($data['date_taken']) > strtotime(date('Y-m-d'))) {
                $errors['date_taken'] = 'لا يمكن اختيار تاريخ في المستقبل.';
            }
            if (empty($data['reason'])) $errors['reason'] = 'السبب مطلوب.';
            if (!is_numeric($data['money_lent']) || $data['money_lent'] <= 0) $errors['money_lent'] = 'المبلغ غير صالح.';

            $dateReturned = empty($data['date_returned']) ? null : $data['date_returned'];

            if (empty($errors)) {
                $stmt = $pdo->prepare("UPDATE loans SET date_taken = ?, reason = ?, money_lent = ?, date_returned = ?, note = ? WHERE id = ?");
                $stmt->execute([
                    $data['date_taken'],
                    $data['reason'],
                    $data['money_lent'],
                    $dateReturned,
                    $data['note'],
                    $id
                ]);

      
                $_SESSION['flash'] = 'تم تحديث السلفه بنجاح.';
                header('Location: loans.php');
                exit;
            }
        }
    ?>

        <h2 class="text-center mb-4">تعديل السلفه</h2>
        <?php include 'loan_form.php'; ?>
    <?php endif; ?>

        <?php if ($do === 'Expense'):

        $id = intval($_GET['id']);

        echo "dddd";

        endif;



    if ($do === 'Delete'):

        $id = intval($_GET['id']);
        $stmt = $pdo->prepare("SELECT * FROM loans WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            echo "<div class='alert alert-danger'>السلفه غير موجودة.</div>";
        } else {
            $pdo->prepare("DELETE FROM loans WHERE id = ?")->execute([$id]);
            $_SESSION['flash'] = 'تم حذف السلفه بنجاح.';
            header('Location: loans.php');
            exit;
        }
    ?>
    <?php endif; ?>