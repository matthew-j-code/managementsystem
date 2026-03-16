<?php
//logout of current session
session_start();
session_unset();
session_destroy();

header("Location: ../loginPage/loginPage.php");
exit;
