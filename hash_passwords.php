<?php
// hash_passwords.php
echo 'studentpass: ' . password_hash('studentpass', PASSWORD_DEFAULT) . "\n";
echo 'teacherpass: ' . password_hash('teacherpass', PASSWORD_DEFAULT) . "\n";
echo 'adminpass: ' . password_hash('adminpass', PASSWORD_DEFAULT) . "\n";
?>