<?php
header("Content-Type: application/json");

// Capture the incoming raw payload from Safaricom
$mpesaResponse = file_get_contents('php://input');

$logFile = "M_PESAConfirmationResponse.txt";
$log = fopen($logFile, "a");
fwrite($log, $mpesaResponse . "\n");
fclose($log);

$mpesaResponseData = json_decode($mpesaResponse, true);

if (isset($mpesaResponseData['Body']['stkCallback'])) {
    $callback = $mpesaResponseData['Body']['stkCallback'];
    $checkoutID = $callback['CheckoutRequestID'];
    $resultCode = $callback['ResultCode'];
    $resultDesc = $callback['ResultDesc'];
    
    // Determine status text
    $status = ($resultCode == 0) ? 'SUCCESS' : (($resultCode == 1032) ? 'CANCELLED' : 'FAILED');

    include("connection.php");
    $stmt = $connection->prepare("UPDATE mpesa_transactions SET status = ?, result_code = ?, result_desc = ? WHERE checkout_request_id = ?");
    $stmt->bind_param("siis", $status, $resultCode, $resultDesc, $checkoutID);
    $stmt->execute();
    $stmt->close();
    $connection->close();
}

echo json_encode(["ResultCode" => 0, "ResultDesc" => "Confirmation Received Successfully"]);
?>