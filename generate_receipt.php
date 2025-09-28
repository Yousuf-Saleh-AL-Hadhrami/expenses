<?php
session_start();
ob_start();

if (!isset($_SESSION['is_logged'])) {
    header("location:logout.php");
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

// determine which claim type to highlight
$claim = $loan['claim_type'] ?? '';
$isDamn = ($claim === 'دعم') ? 'highlight' : '';
$isWithDoc = ($claim === 'سلفه بسند') ? 'highlight' : '';
$isWithoutDoc = ($claim === 'سلفه بغير سند') ? 'highlight' : '';

// محتوى HTML للإيصال
$html = "<!DOCTYPE html>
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

        /* تنسيق المستطيلات (table-based for reliable PDF rendering) */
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
        .boxes-table td.highlight {
            background: white; /* soft highlight */
            color:black;
        }
    </style>
</head>
<body>
    <br>
    <br>
    <br>
    <br>
    <h2>إيصــــــــــــــــال تعهــــــــــــــــــد</h2>
";

// build the boxes table separately so we can inject dynamic classes safely
$html .= "<table class='boxes-table'>
    <tr>
        <td></td>"; // الخلية اليمنى

if (isset($isDamn) && $isDamn) {
    $html .= "<td style='background-color:black; color:white;' class='$isDamn'>دعم</td>";
} elseif (isset($isWithDoc) && $isWithDoc) {
    $html .= "<td class='$isWithDoc'>سلفه بسند</td>";
} elseif (isset($isWithoutDoc) && $isWithoutDoc) {
    $html .= "<td class='$isWithoutDoc'>سلفه بغير سند</td>";
} else {
    $html .= "<td></td>"; // إذا لم يكن هناك نوع سلفة
}

$html .= "<td></td> <!-- الخلية اليسرى -->
    </tr>
</table>";




$html .= "    <p class='info-line'>التاريخ: <span class='bold'>{$dateFormatted}</span> &nbsp;&nbsp;&nbsp;&nbsp; رقم السلفة/الدعم: <span class='bold'>{$loan['id']}/{$loan['fyear']}</span></p>
    <p class='info-line'>المبلغ: <span class='bold'>{$amount}</span> &nbsp;&nbsp;&nbsp;&nbsp; البيان: <span class='bold'>{$reason}</span></p>
    <p class='info-line'>رقم الهاتف: <span class='bold'>{$phone}</span></p>
    <br>
    <p>
        أتعهد أنا <span class='bold'>{$receiver}</span> (مستلم الشيك) بتسليم جميع مؤيدات الصرف من موافقات وفواتير وكشوف أسماء وغيرها، معتمدا ومختوما، في مدة لا تتجاوز الشهر من تاريخ الفعالية، مع تسليم هذا الإيصال مع مؤيدات صرف المبلغ لقسم الإيرادات والمصروفات.
    </p>
    <br><br>
    <p style='text-align:left;'> : Ref No <span class='bold'>{$ref}</span></p>
</body>
</html>";

// توليد ملف PDF وعرضه مباشرة
$mpdf = new Mpdf([
    'default_font' => 'Amiri', // أو 'TraditionalArabic' أو 'XB Riyaz' حسب المتوفر
    'mode' => 'utf-8',
    'format' => 'A4',
    'margin_right' => 15,
    'margin_left' => 15,
    'margin_top' => 10,
    'margin_bottom' => 10
]);


$mpdf->WriteHTML($html);
$mpdf->Output("receipt_{$loan['id']}_{$loan['fyear']}.pdf", 'I'); // I = عرض في المتصفح
exit;
