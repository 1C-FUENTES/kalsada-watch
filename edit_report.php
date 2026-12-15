<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
require_once __DIR__ . '/config/database.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = $pdo->prepare('SELECT * FROM reports WHERE id = :id');
$statement->execute(['id'=>$id]);
$report = $statement->fetch();
if (!$report) { http_response_code(404); die('Report not found.'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['report_code'] ?? ''));
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'Pending';
    $agency = trim($_POST['assigned_agency'] ?? '');
    if (!$code || !$location) {
        $error = 'Report code and location are required.';
    } else {
        $statement = $pdo->prepare('UPDATE reports SET report_code=:code, location=:location, description=:description, status=:status, assigned_agency=:agency WHERE id=:id');
        try {
            $statement->execute(['code'=>$code,'location'=>$location,'description'=>$description,'status'=>$status,'agency'=>$agency ?: null,'id'=>$id]);
            header('Location: dashboard.php?updated=1');
            exit;
        } catch (PDOException $exception) {
            $error = 'Unable to update report.';
        }
    }
}
$statuses = ['Pending','Verified','In Progress','Completed','Rejected'];
include __DIR__ . '/form.php';
