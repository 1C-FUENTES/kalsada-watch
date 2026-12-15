<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
require_once __DIR__ . '/config/database.php';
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
        $statement = $pdo->prepare('INSERT INTO reports (report_code, location, description, status, reported_by, assigned_agency) VALUES (:code, :location, :description, :status, :reported_by, :agency)');
        try {
            $statement->execute(['code'=>$code,'location'=>$location,'description'=>$description,'status'=>$status,'reported_by'=>'Resident','agency'=>$agency ?: null]);
            header('Location: dashboard.php?created=1');
            exit;
        } catch (PDOException $exception) {
            $error = 'Unable to save report. The report code may already exist.';
        }
    }
}
$statuses = ['Pending','Verified','In Progress','Completed','Rejected'];
include __DIR__ . '/form.php';
