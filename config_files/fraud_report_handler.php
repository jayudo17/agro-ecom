<?php
require_once 'email_config_real.php';

/**
 * Send fraud report email to admin
 */
function sendFraudReportEmail($reporter_data, $report_details) {
    $admin_email = 'farm2doorshopping@gmail.com';
    $admin_name = 'Farm2Door Admin';
    
    $subject = "🚨 Fraud Report - " . date('Y-m-d H:i:s');
    
    $content = "
        <h2 style='color: #dc2626; margin-top: 0;'>🚨 Fraud Report Received</h2>
        <p>A user has reported fraudulent activity on the platform.</p>
        
        <div style='background: #fef2f2; border: 1px solid #fca5a5; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #991b1b; margin-top: 0;'>👤 Reporter Information</h3>
            <p><strong>Name:</strong> " . htmlspecialchars($reporter_data['first_name'] . ' ' . $reporter_data['last_name']) . "</p>
            <p><strong>Email:</strong> " . htmlspecialchars($reporter_data['email']) . "</p>
            <p><strong>User ID:</strong> " . htmlspecialchars($reporter_data['user_id']) . "</p>
            <p><strong>Phone:</strong> " . htmlspecialchars($reporter_data['phone'] ?? 'Not provided') . "</p>
            <p><strong>Report Date:</strong> " . date('Y-m-d H:i:s') . "</p>
        </div>
        
        <div style='background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #9a3412; margin-top: 0;'>📋 Report Details</h3>
            <p>" . nl2br(htmlspecialchars($report_details)) . "</p>
        </div>
        
        <div style='background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #0369a1; margin-top: 0;'>🔗 Quick Actions</h3>
            <p>
                <a href='" . SITE_URL . "/admin/users.php?user_id=" . $reporter_data['user_id'] . "' style='color: #0369a1; text-decoration: none; font-weight: 500;'>View Reporter Profile</a><br>
                <a href='" . SITE_URL . "/admin/fraud_reports.php' style='color: #0369a1; text-decoration: none; font-weight: 500;'>Manage Fraud Reports</a>
            </p>
        </div>
        
        <p style='color: #6b7280; font-size: 14px; margin-top: 30px;'>
            This is an automated email from the Farm2Door fraud reporting system.
            Please investigate this report as soon as possible.
        </p>
    ";
    
    $variables = array('subject' => $subject, 'content' => $content);
    $html_body = loadEmailTemplate('fraud_report', $variables);
    
    // Replace the content placeholder with our actual content
    $html_body = str_replace('{{content}}', $content, $html_body);
    
    return sendRealEmail($admin_email, $admin_name, $subject, $html_body);
}

/**
 * Send confirmation email to the user who reported fraud
 */
function sendFraudReportConfirmationEmail($reporter_data) {
    $subject = "✅ Fraud Report Received - Thank You";
    
    $content = "
        <h2 style='color: #16a34a; margin-top: 0;'>✅ Report Received</h2>
        <p>Hello " . htmlspecialchars($reporter_data['first_name']) . ",</p>
        <p>Thank you for reporting suspicious activity on our platform. Your report has been received and our team will investigate the matter.</p>
        
        <div style='background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #166534; margin-top: 0;'>📋 What Happens Next?</h3>
            <ul style='color: #166534; margin: 0; padding-left: 20px;'>
                <li>Our security team will review your report within 24-48 hours</li>
                <li>We will investigate the reported activity thoroughly</li>
                <li>If necessary, we will take appropriate action against the reported user/activity</li>
                <li>We may contact you if we need additional information</li>
            </ul>
        </div>
        
        <div style='background: #fffbeb; border: 1px solid #fed7aa; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #9a3412; margin-top: 0;'>🛡️ Your Safety</h3>
            <p style='color: #9a3412; margin: 0;'>
                If you feel unsafe or believe you are in immediate danger, please contact local authorities immediately.
                Our platform investigation is separate from any legal action you may need to take.
            </p>
        </div>
        
        <p>We take fraud and safety very seriously, and your vigilance helps keep our community safe.</p>
        
        <p style='text-align: center;'>
            <a href='" . SITE_URL . "/settings.php' class='btn'>Return to Settings</a>
        </p>
        
        <p style='color: #6b7280; font-size: 14px; margin-top: 30px;'>
            If you have any questions about this report or need immediate assistance, 
            please contact us at <a href='mailto:farm2doorshopping@gmail.com' style='color: #16a34a;'>farm2doorshopping@gmail.com</a>
        </p>
    ";
    
    $variables = array('subject' => $subject, 'content' => $content);
    $html_body = loadEmailTemplate('fraud_confirmation', $variables);
    
    // Replace the content placeholder with our actual content
    $html_body = str_replace('{{content}}', $content, $html_body);
    
    return sendRealEmail($reporter_data['email'], $reporter_data['first_name'] . ' ' . $reporter_data['last_name'], $subject, $html_body);
}

/**
 * Process fraud report - saves to database and sends emails
 */
function processFraudReport($user_id, $report_details, $conn) {
    try {
        // Create fraud_reports table if it doesn't exist
        $create_table_sql = "CREATE TABLE IF NOT EXISTS fraud_reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            details TEXT NOT NULL,
            status ENUM('pending', 'investigating', 'resolved', 'dismissed') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            admin_notes TEXT DEFAULT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_status (status),
            INDEX idx_created_at (created_at),
            INDEX idx_user_id (user_id)
        )";
        mysqli_query($conn, $create_table_sql);
        
        // Get user information
        $user_query = "SELECT id, first_name, last_name, email, phone FROM users WHERE id = ?";
        $stmt = mysqli_prepare($conn, $user_query);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if (!$user) {
            return array('success' => false, 'message' => 'User not found.');
        }
        
        // Add user_id to user data for email function
        $user['user_id'] = $user['id'];
        
        // Save report to database
        $report_stmt = mysqli_prepare($conn, "INSERT INTO fraud_reports (user_id, details, status, created_at) VALUES (?, ?, 'pending', NOW())");
        mysqli_stmt_bind_param($report_stmt, "is", $user_id, $report_details);
        
        if (!mysqli_stmt_execute($report_stmt)) {
            mysqli_stmt_close($report_stmt);
            return array('success' => false, 'message' => 'Error saving report to database: ' . mysqli_error($conn));
        }
        
        $report_id = mysqli_insert_id($conn);
        mysqli_stmt_close($report_stmt);
        
        // Send email to admin
        $admin_email_sent = sendFraudReportEmail($user, $report_details);
        
        // Send confirmation email to reporter
        $user_email_sent = sendFraudReportConfirmationEmail($user);
        
        // Log the email attempts
        $log_message = "Fraud report #$report_id processed. Admin email: " . ($admin_email_sent ? 'sent' : 'failed') . 
                      ", User confirmation: " . ($user_email_sent ? 'sent' : 'failed');
        logEmailAttempt('system', 'Fraud Report Processing', true, $log_message);
        
        return array(
            'success' => true, 
            'message' => 'Fraud report submitted successfully. Our team will investigate and contact you.',
            'report_id' => $report_id
        );
        
    } catch (Exception $e) {
        return array('success' => false, 'message' => 'Error processing fraud report: ' . $e->getMessage());
    }
}
?>
