<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;


$n = isset($_GET['n']) ? (int) $_GET['n'] : 200;
$lines = [];
$fp = fopen($logFile, 'r');
if (!$fp) {
    $resp['error'] = 'Could not open log file';
    echo json_encode($resp, JSON_PRETTY_PRINT);
    exit;
}

$buffer = '';
$pos = -1;
$lineCount = 0;

// Read backwards until we have enough lines
while ($lineCount < $n) {
    if (fseek($fp, $pos, SEEK_END) !== 0)
        break;
    $char = fgetc($fp);
    if ($char === "\n" && $buffer !== '') {
        $lines[] = strrev($buffer);
        $buffer = '';
        $lineCount++;
    } elseif ($char !== false) {
        $buffer .= $char;
    } else {
        // start of file
        if ($buffer !== '') {
            $lines[] = strrev($buffer);
        }
        break;
    }
    $pos--;
}

fclose($fp);
$lines = array_reverse($lines);
$resp['lines_returned'] = count($lines);
$resp['lines'] = $lines;

echo json_encode($resp, JSON_PRETTY_PRINT);
exit;