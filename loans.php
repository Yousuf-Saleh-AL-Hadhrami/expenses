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

        <a href="?do=Add" class="btn btn-primary btn-sm mb-3"><i class="fa-solid fa-plus me-1"></i>إضافة سلفه</a>

        <?php
        $stmt = $pdo->query("
                    SELECT 
                    loans.*,
                       CONCAT(creator.fname, ' ', creator.tname) AS created_by_name,
                       CONCAT(returner.fname, ' ', returner.tname) AS returned_by_name
                    FROM loans
                    LEFT JOIN staffs AS creator ON loans.created_by = creator.staff_id
                    LEFT JOIN staffs AS returner ON loans.returned_by = returner.staff_id
                    ORDER BY loans.fyear DESC , loans.id ASC

                    ");
        $loans = $stmt->fetchAll();
        $count = $stmt->rowCount();

        if($count === 0){ ?>

            <div class="alert alert-danger">لا توجد سلف مالية مسجلة.</div>
            
        <?php }else { ?>



        <table class="table table-bordered text-center">
            <thead style="background-color:#C4E17F">
                <tr class="align-middle">
                    <th>رقم السلفة</th>
                    <th>تاريخ السلفه</th>
                    <th>البيان</th>
                    <th>المبلغ</th>
                    <th>الحالة</th>
                    <th>إعداد</th>
                    <th>إرجاع</th>
                    <th>تاريخ السداد</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($loans as $loan): ?>
                    <tr class="align-middle">
                        <td style="width:30px;"><?= htmlspecialchars($loan['id']) ?></td>
                        <td style="width: 100px;"><?= printGoodDate(htmlspecialchars($loan['date_taken'])) ?></td>
                        <td style="min-width:100px; max-width:200px;"><?= htmlspecialchars($loan['reason']) ?></td>
                        <td><?= htmlspecialchars($loan['money_lent']) ?></td>
                        <td>
                            <span class="badge <?= $loan['money_status'] === 'returned' ? 'bg-success' : 'bg-danger' ?>">
                                <?= $loan['money_status'] === 'returned' ? 'تم السداد' : 'لم يتم السداد' ?>
                            </span>
                        </td>


                        <td>
                            <?= empty($loan['created_by']) ? '---' : htmlspecialchars($loan['created_by_name']) ?>
                        </td>

                        <td>
                            <?= empty($loan['returned_by']) ? '---' : htmlspecialchars($loan['returned_by_name']) ?>
                        </td>

                        <td>
                            <?= empty($loan['date_returned']) ? '---' : printGoodDate(htmlspecialchars($loan['date_returned'])) ?>
                        </td>

                        <td>
                            <a href="?do=Edit&id=<?= $loan['id'] ?>" class="btn btn-sm btn-primary" title="تعديل"><i class='fa fa-edit'></i></a>
                            <!-- <a href="?do=Delete&id=<?= $loan['id'] ?>" class="btn btn-sm btn-danger" title="حذف" onclick="return confirm('هل أنت متأكد؟')"><i class='fa fa-trash'></i></a> -->
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php } ?>
    <?php endif; ?>


<?php if ($do === 'Add'):

echo "nooh";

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