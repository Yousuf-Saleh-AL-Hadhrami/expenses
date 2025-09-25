<?php
require './includes/dbconnect.php';

$type_id = $_GET['type_id'] ?? 0;

$stmt = $pdo->prepare("SELECT id, applicant_name FROM applicants WHERE applicant_type_id=?");
$stmt->execute([$type_id]);
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($applicants);
