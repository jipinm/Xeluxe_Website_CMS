<?php
/**
 * Simple logging utility for debugging
 */

function writeLog($message, $level = 'INFO') {
    $logFile = __DIR__ . '/../logs/app.log';
    $logDir = dirname($logFile);
    
    // Create logs directory if it doesn't exist
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    // Format: [2024-11-18 10:30:45] [INFO] Message here
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] $message" . PHP_EOL;
    
    // Append to log file
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

function logDebug($message) {
    writeLog($message, 'DEBUG');
}

function logInfo($message) {
    writeLog($message, 'INFO');
}

function logError($message) {
    writeLog($message, 'ERROR');
}
