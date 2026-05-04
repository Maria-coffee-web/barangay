<?php
echo "Current directory: " . __DIR__ . "<br>";
echo "Document root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Script name: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "PHP self: " . $_SERVER['PHP_SELF'] . "<br>";
echo "Directory name: " . basename(dirname($_SERVER['PHP_SELF'])) . "<br>";
?>