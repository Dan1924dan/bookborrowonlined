<?php
function aes_encrypt($text) {
    $key = "my-secret-16byte"; // MUST be 16 bytes
    $iv  = "1234567890123456"; // MUST be 16 bytes

    return base64_encode(openssl_encrypt($text, "AES-128-CBC", $key, OPENSSL_RAW_DATA, $iv));
}

function aes_decrypt($enc) {
    $key = "my-secret-16byte";
    $iv  = "1234567890123456";

    return openssl_decrypt(base64_decode($enc), "AES-128-CBC", $key, OPENSSL_RAW_DATA, $iv);
}
?>
