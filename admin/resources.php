<?php
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit; }
header('Location: ../admin.php?'.http_build_query($_GET).'#resources',true,303);
exit;
