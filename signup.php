<?php
// signup.php — Routes /signup directly to login.php in signup mode
$_GET['mode'] = 'signup';
require_once __DIR__ . '/login.php';
