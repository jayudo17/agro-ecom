<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: sign-in.php');
    exit();
}

// Include your database connection
require_once 'config_files/config.php';
require_once 'config_files/report_generator.php';

// Get the logged-in user's ID
$user_id = $_SESSION['user_id'];

// Create connection
$conn = createConnection();

// Handle report generation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['report_type'])) {
    try {
        $report_type = $_POST['report_type'];
        $year = isset($_POST['year']) ? intval($_POST['year']) : date('Y');
        $month = isset($_POST['month']) ? intval($_POST['month']) : date('n');
        
        $report_generator = new SellerReportGenerator($conn, $user_id);
        $report_generator->generatePDFReport($report_type, $year, $month);
        
        // Close connection before exiting
        closeConnection($conn);

        // The report generation will output directly and exit
        exit();
        
    } catch (Exception $e) {
        // Close connection before displaying error
        closeConnection($conn);

        echo '<!DOCTYPE html>
        <html>
        <head>
            <title>Report Generation Error</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; }
                .error { background: #fee; color: #c33; padding: 20px; border-radius: 8px; border: 1px solid #fcc; }
                .btn { background: #22c55e; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; display: inline-block; margin-top: 15px; }
            </style>
        </head>
        <body>
            <div class="error">
                <h2>Report Generation Error</h2>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <a href="seller-reports.php" class="btn">← Back to Reports</a>
            </div>
        </body>
        </html>';
        exit();
    }
} else {
    // Close connection before redirecting back if accessed directly
    closeConnection($conn);
    header('Location: seller-reports.php');
    exit();
}
