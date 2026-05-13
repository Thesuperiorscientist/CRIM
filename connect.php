<?php

$dbconnection = mysqli_connect("localhost", "root", "", "pbl");

if (!$dbconnection) {
    die('Connection failed: ' . mysqli_connect_error());
}
?>
