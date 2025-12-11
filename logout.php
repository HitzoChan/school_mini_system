<?php
// logout.php
session_start();
session_unset();
session_destroy();
header('Location: /school_mini_system/login.php');
exit;
