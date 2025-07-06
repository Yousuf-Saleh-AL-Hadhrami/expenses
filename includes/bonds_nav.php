<?php
// Navigation for bonds pages
$current_page = isset($_GET['do']) ? $_GET['do'] : 'Bonds';

$nav_items = [
    'Bonds' => 'السندات المصروفة',
    'EmptyBonds' => 'السندات الفارغة',
    'ViewSentBonds' => 'السندات المطبوعة',
    'MyBookedBonds' => 'سنداتي المحجوزة',
    'AddBonds' => 'إضافة سندات',
    'BookBonds' => 'حجز سندات'
];

echo "<div class='mb-3 mb-heading'>";

foreach ($nav_items as $page => $title) {
    $class = ($current_page == $page) ? 'btn-primary' : 'btn-secondary';
    echo "<a href='bonds.php?do=$page' class='btn $class btn-sm me-1'>$title</a>";
}

echo "</div>";
?> 