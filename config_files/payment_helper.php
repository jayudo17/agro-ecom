<?php
// Helper function to check if user has payment methods
function userHasPaymentMethods($user_id) {
    $conn = createConnection();
    
    $check_query = "SELECT mobile_money_phone, bank_account_number FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    closeConnection($conn);
    
    $has_mobile_money = !empty($user['mobile_money_phone']);
    $has_bank_account = !empty($user['bank_account_number']);
    
    return $has_mobile_money || $has_bank_account;
}
?>
