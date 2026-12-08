<?php
// Cierra la sesión y regresa al formulario de acceso.
session_start();
session_destroy();
header('Location: login.html');
exit();
?>
