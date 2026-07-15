<?php
// Lightweight notification helper
// Tries to log messages and returns a WhatsApp deeplink for manual send

function notifyUserComposeMessage(string $userName, string $status): string {
    $statusText = strtolower($status) === 'approved' ? 'approved' : (strtolower($status) === 'rejected' ? 'rejected' : $status);
    if ($statusText === 'approved') {
        return "Dear $userName, your review has been approved. Thank you for sharing your experience with Khavane Kayaks!";
    }
    if ($statusText === 'rejected') {
        return "Dear $userName, unfortunately your review could not be approved at this time. You may edit and resubmit. Thank you.";
    }
    return "Dear $userName, your review status has been updated to: $statusText.";
}

function notifyUserLog(string $phone, string $message): void {
    $logDir = __DIR__ . '/../uploads';
    if (!is_dir($logDir)) { @mkdir($logDir, 0777, true); }
    $logFile = $logDir . '/notifications.log';
    @file_put_contents($logFile, sprintf("[%s] %s => %s\n", date('c'), $phone, $message), FILE_APPEND);
}

function notifyUserWhatsAppLink(string $phone, string $message): string {
    $digits = preg_replace('/\D+/', '', $phone);
    // Assume India if 10 digits
    if (strlen($digits) === 10) { $digits = '91' . $digits; }
    $text = urlencode($message);
    return 'https://wa.me/' . $digits . '?text=' . $text;
}

?>


