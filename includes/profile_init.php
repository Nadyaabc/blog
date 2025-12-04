<?php
require_once __DIR__ . '/db_functions.php';

session_start();

$is_guest = empty($_SESSION['user_id']);

$viewer_id = $is_guest ? 0 : intval($_SESSION['user_id']);

$user_id = isset($_GET['id']) ? intval($_GET['id']) : $viewer_id;

if ($user_id === 0) {
    header('Location: login.php'); 
    exit;
}

$user = getUserById($user_id);
$is_owner = $viewer_id == $user_id;


require_once __DIR__ . '/get_user_posts.php';
