<?php
session_start();
session_unset();
session_destroy();
header("Location: http://voiceit.space/voiceit/html/index.html"); // or homepage.html if you prefer
exit();
?>