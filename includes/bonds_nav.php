<?php
function activeBtn($page) {
    // إذا كان do موجود ومساوي للصفحة
    return (isset($_GET['do']) && $_GET['do'] == $page) ? 'active-btn' : '';
}

$nav_items = [
    'Bonds' => 'السندات المصروفة',
    'EmptyBonds' => 'السندات الفارغة',
    'ViewSentBonds' => 'السندات المطبوعة',
    'MyBookedBonds' => 'سنداتي المحجوزة',
    'AddBonds' => 'إضافة سندات',
    'BookBonds' => 'حجز سندات'
];
?>

<div class="mb-3 mb-heading">
    <?php foreach ($nav_items as $page => $title): ?>
        <a href="bonds.php?do=<?= $page ?>"
           class="btn btn-sm me-1 btn-white <?= activeBtn($page) ?>">
            <?= $title ?>
        </a>
    <?php endforeach; ?>
</div>
