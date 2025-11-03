<?php
session_start();
session_unset();
session_destroy();
header("Location: http://localhost/voiceit/html/homepage.html"); // or homepage.html if you prefer
exit();
?>