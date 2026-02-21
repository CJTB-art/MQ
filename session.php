<?php
if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        'lifetime' => 0,                 // until browser closes
        'path' => '/',
        'domain' => '',                  // current domain
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'               // IMPORTANT
    ]);

    session_start();
}
