<?php
require_once 'config.php';

// Hapus session di Flask
api_request('POST', '/api/logout');

// Hapus cookie session di browser
setcookie('session', '', time() - 3600, '/');

header('Location: login.php');
exit;