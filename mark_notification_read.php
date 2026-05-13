<?php
session_start();
include("connect.php");

if (!isset($_SESSION['user_id'])) {
    header("HTTP/1.1 401 Unauthorized");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $type = isset($_POST['type']) ? $_POST['type'] : '';
    
    if ($id > 0 && !empty($type)) {
        if ($type === 'application') {
            $sql = "UPDATE application SET notification_read = 1 
                    WHERE application_id = $id AND user_id = $user_id";
        } elseif ($type === 'grant') {
            $sql = "UPDATE grant_form SET notification_read = 1 
                    WHERE id = $id AND user_id = $user_id";
        }
        
        if (isset($sql)) {
            if (mysqli_query($dbconnection, $sql)) {
                echo "SUCCESS";
            } else {
                echo "ERROR: " . mysqli_error($dbconnection);
            }
        } else {
            echo "ERROR: Invalid type";
        }
    } else {
        echo "ERROR: Invalid parameters";
    }
} else {
    echo "ERROR: Invalid request method";
}
?>