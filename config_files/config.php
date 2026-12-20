<?php
$servername = "localhost";
$username = "root";
$dbname = "farm";

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create connection function - using the exact method that worked in diagnostic
function createConnection() {
    global $servername, $username, $dbname;
    
    // Connect without specifying password parameter at all
    $conn = @mysqli_connect($servername, $username);
    
    // Check connection
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
    
    // Select database separately
    if (!mysqli_select_db($conn, $dbname)) {
        die("Database selection failed: " . mysqli_error($conn));
    }
    
    return $conn;
}

// Close connection function
function closeConnection($conn) {
    if ($conn) {
        mysqli_close($conn);
    }
}
?>
