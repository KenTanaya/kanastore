<?php
session_start();
session_destroy();
header("Location: /KanaStore/login.php");
exit;
