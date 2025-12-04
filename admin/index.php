<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$page = $_GET['page'] ?? "dashboard";

include "header.php";
echo "<div class='admin-layout'>";
    include "sidebar.php";
    echo "<main class='admin-content'>";
        include "$page.php";
    echo "</main>";
echo "</div>";

include "footer.php";
?>