<?php
// db_connect.php

function connect_db() {
    $servername = "localhost";
    $username = "root"; // Your database username
    $password = "SriG@nesh"; // Your database password
    $dbname = "montfort_erp"; // Your database name

    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}
?>