<?php
session_start();
ob_start();

if (!isset($_SESSION['is_logged'])) {
    header("Location: logout.php");
    exit;
}

require './includes/dbconnect.php';
require 'vendor/autoload.php';

use Mpdf\Mpdf;

// التحقق من وجود id و fyear
if (!isset($_GET['id']) || !isset($_GET['fyear'])) {
    die("الرجاء تحديد رقم السلفة والسنة المالية.");
}

$loanId = (int) $_GET['id'];
$fyear = (int) $_GET['fyear'];

// جلب بيانات السلفة
$stmt = $pdo->prepare("SELECT * FROM loans WHERE id = ? AND fyear = ?");
$stmt->execute([$loanId, $fyear]);
$loan = $stmt->fetch();


if (!$loan) {
    die("السلفة غير موجودة.");
}

// جلب أرقام سندات الاستعاضة
$stmtRepl = $pdo->prepare("
    SELECT expense_id 
    FROM replacements 
    WHERE loan_id = ? 
      AND fyear = ?
      AND expense_id IS NOT NULL
    ORDER BY id ASC
");

$stmtRepl->execute([$loanId, $fyear]);

$replacementExpenses = $stmtRepl->fetchAll(PDO::FETCH_COLUMN);

// إزالة التكرار
$replacementExpenses = array_values(array_unique($replacementExpenses));

// تحويلها إلى نص للعرض
$expenseIdsText = implode(' - ', $replacementExpenses);

// تنسيق التاريخ
setlocale(LC_TIME, 'ar_SA.utf8', 'ar_EG.utf8', 'ar.utf8');
$dateFormatted = strftime('%e %B %Y', strtotime($loan['date_taken']));
if (!$dateFormatted || trim($dateFormatted) === '') {
    $dateFormatted = date('Y-m-d', strtotime($loan['date_taken']));
}

// البيانات
$ref = $loan['ref_no'] ?? '';
$amount = number_format($loan['money_lent'], 3);
$reason = htmlspecialchars($loan['reason']);
$receiver = htmlspecialchars($loan['receiver_name']);
$phone = htmlspecialchars($loan['phone'] ?? '');
$claim = htmlspecialchars($loan['claim_type'] ?? '');

// محتوى HTML للإيصال
$html = <<<HTML
<!DOCTYPE html>
<html lang='ar' dir='rtl'>
<head>
    <meta charset='utf-8'>
    <style>
        body {
            direction: rtl;
            text-align: right;
            line-height: 1.8;
            font-size: 14px;
            font-family: 'Amiri', 'Traditional Arabic', 'Arial', sans-serif;
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        .info-line {
            margin-bottom: 10px;
        }
        .bold { font-weight: bold; }

        .boxes-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .boxes-table td {
            border: 1px solid #000;
            padding: 10px 20px;
            text-align: center;
            font-weight: bold;
            width: 33%;
        }
        .black-bg {
            background-color: black;
            color: white;
        }
    </style>
</head>
<body>
    <br><br><br><br>
    <h2>إيصــــــــــــــــال تعهــــــــــــــــــد</h2>

    <table class='boxes-table'>
        <tr>
            <td></td>
            <td class='black-bg'>{$claim}</td>
            <td></td>
        </tr>
    </table>

    <p class='info-line'>
        التاريخ: <span class='bold'>{$dateFormatted}</span> &nbsp;&nbsp;&nbsp;&nbsp;
        رقم السلفة/الدعم: <span class='bold'>{$loan['id']}/{$loan['fyear']}</span>
    </p>
    <p class='info-line'>
        المبلغ: <span class='bold'>{$amount}</span> &nbsp;&nbsp;&nbsp;&nbsp;
        البيان: <span class='bold'>{$reason}</span>
    </p>
    <p class='info-line'>
    رقم الهاتف: <span class='bold'>{$phone}</span>
    </p>
    <p class='info-line'>
    رقم سند الاستعاضة: <span class='bold'>{$expenseIdsText}</span>
</p>
    <br>
    <p>
        أتعهد أنا <span class='bold'>{$receiver}</span> (مستلم الشيك) بتسليم جميع مؤيدات الصرف من موافقات وفواتير وكشوف أسماء وغيرها، معتمدا ومختوما، في مدة لا تتجاوز الشهر من تاريخ الفعالية، مع تسليم هذا الإيصال مع مؤيدات صرف المبلغ لقسم الإيرادات والمصروفات.
    </p>
    <br><br>
    <p style='text-align:left;'>: Ref No <span class='bold'>{$ref}</span></p>
</body>
</html>
HTML;

// تنظيف أي مخرجات في الـ buffer لتجنب تلف الملف
if (ob_get_length()) {
    ob_end_clean();
}

// إعداد mPDF
$mpdf = new Mpdf([
    'default_font' => 'Amiri',
    'mode' => 'utf-8',
    'format' => 'A4',
    'margin_right' => 15,
    'margin_left' => 15,
    'margin_top' => 10,
    'margin_bottom' => 10
]);

// كتابة HTML إلى PDF
$mpdf->WriteHTML($html);

// عرض الملف في المتصفح كتحميل مباشر
$mpdf->Output("receipt_{$loan['id']}_{$loan['fyear']}.pdf", 'I');

exit;
