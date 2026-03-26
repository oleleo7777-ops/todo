<?php
header('Content-Type: application/json');
// simple health check for local dev
echo json_encode(['success' => true, 'time' => date('c'), 'path' => __FILE__]);
?>