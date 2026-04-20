<?php
$file = 'ajax_expenses.php';
$content = file_get_contents($file);
$content = preg_replace('/echo json_encode\((.*?)\);\s*(?:exit;|break;)?/', 'send_json($1);', $content);
// restore exception handler echo json_encode
$content = str_replace('send_json([\'success\' => false, \'message\' => \'Server error: \' . $e->getMessage()]);', "echo json_encode(['success' => false, 'message' => 'Server error: ' . \$e->getMessage()]);\n    exit;", $content);
// restore send_json itself
$content = str_replace('send_json($data);', "echo json_encode(\$data);\n    exit;", $content);

file_put_contents($file, $content);
echo "Replaced echo json_encode with send_json.";
