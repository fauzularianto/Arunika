<?php
$host = "sql204.infinityfree.com";
$username = "if0_42794264";
$password = "papope098";
$database = "if0_42794264_Arunika";
$conn = mysqli_connect($host, $username, $password, $database);
if (!$conn) { die("Connection failed: " . mysqli_connect_error()); }
?> 