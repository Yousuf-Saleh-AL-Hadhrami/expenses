<?php
ob_start();
session_start();

if (!isset($_SESSION['is_logged'])) {
    header("location:logout.php");
    exit;
}

require './includes/dbconnect.php';
require 'vendor/autoload.php';
use PhpOffice\PhpWord\TemplateProcessor;

// التحقق من وجود كل من id و fyear
if (!isset($_GET['id']) || !isset($_GET['fyear'])) {
    die("الرجاء تحديد رقم السلفة والسنة المالية.");
}

$loanId = (int) $_GET['id'];
$fyear = (int) $_GET['fyear'];

// جلب السلفة بناءً على المفتاح المركب
$stmt = $pdo->prepare("SELECT * FROM loans WHERE id = ? AND fyear = ?");
$stmt->execute([$loanId, $fyear]);
$loan = $stmt->fetch();

if (!$loan) {
    die("السلفة غير موجودة.");
}

// تحميل القالب
$templatePath = 'uploads/receipt.docx';
if (!file_exists($templatePath)) {
    die("ملف القالب غير موجود.");
}

$template = new TemplateProcessor($templatePath);

// تعبئة الحقول
// 🟢 تعبئة القيم بحسب placeholders الموجود في ملف Word بالضبط
$template->setValue('date_taken', $loan['date_taken']);
$template->setValue('id', $loan['ref_no'] ?? $loan['id']);
$template->setValue('money_lent', number_format($loan['money_lent'], 3));
$template->setValue('reason', $loan['reason']);
$template->setValue('phone', $loan['phone'] ?? '');
$template->setValue('receiver_name', $loan['receiver_name']);


// حفظ الملف الجاهز
$outputFileName = 'receipt_' . $loan['id'] . '_' . $loan['fyear'] . '.docx';
$outputPath = 'uploads/' . $outputFileName;

$template->saveAs($outputPath);

// تنظيف أي مخرجات سابقة
ob_end_clean();

// إرسال الملف للتحميل
header("Content-Disposition: attachment; filename=" . basename($outputPath));
header("Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document");
header("Content-Length: " . filesize($outputPath));
readfile($outputPath);

// حذف الملف بعد التحميل (اختياري)
unlink($outputPath);
exit;
