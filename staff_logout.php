<?php
require_once "config.php";
unset($_SESSION["staff_id"], $_SESSION["staff_username"], $_SESSION["staff_name"]);
header("Location: staff_login.php");
exit;