<?php
function checkSchoolWifi() {
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = ['192.168.', '10.0.', '172.16.', '127.0.0.1', '::1'];
    foreach ($allowed as $range) {
        if (strpos($clientIp, $range) === 0) return;
    }
    http_response_code(403);
    die("<h2 style='text-align:center;color:red;margin-top:100px;'>❌ Access Denied<br><br>This system can only be accessed while connected to School WiFi.</h2>");
}
