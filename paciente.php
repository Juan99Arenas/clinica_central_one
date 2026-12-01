<?php
require __DIR__ . '/includes/auth.php';
exigirRol('paciente');

header('Location: portal_paciente.php');
exit;