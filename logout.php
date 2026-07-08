<?php
require './assets/db.php';
require './assets/config.php';
session_unset();
session_destroy();
header("Location: " . BASE_PATH . "/login.php");
exit();
?>
