<?php
/**
 * Bootstrap File for Cliff Reporting Application
 *
 * This file initializes the application environment by defining constants, global variables,
 * error handling functions, and logging utilities. It sets up the foundation that all other
 * parts of the application depend on.
 *
 * Key Features:
 * - Error and exception handling
 * - Logging system with multiple verbosity levels
 * - Environment detection (CLI vs Web)
 * - Application constants and directory structure
 *
 * @package CliffReporting
 * @author Chad Sheridan
 * @version 1.0.0
 */

/*
 * This file is used to define functions and globals that are used throughout the application that have no dependencies
 */

// region Log Level Constants
// Define numeric log levels for filtering (higher numbers = more critical)
define('LOG_LEVEL_ERROR', 4);
define('LOG_LEVEL_WARNING', 3);
define('LOG_LEVEL_INFO', 2);
define('LOG_LEVEL_DEBUG', 1);
// endregion

// region Global Variables and Environment Setup
// Configure PHP runtime settings for long-running processes
set_time_limit(3600);  // 1 hour timeout for git operations
ini_set('memory_limit', '1256M');  // Increased memory for large repositories

// Set timezone for consistent date/time handling
date_default_timezone_set('America/New_York');

// Enable comprehensive error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set up custom error handling system
set_error_handler('customErrorHandler');
set_exception_handler('customExceptionHandler');
register_shutdown_function('fatalErrorHandler');


// Define core application directories
define('ROOT_DIR', __DIR__);
define('LIB_DIR', ROOT_DIR . '/lib');

// Set up logging verbosity based on global LOG_LEVEL setting
$LOG_VERBOSITY = constant('LOG_LEVEL_' . strtoupper($GLOBALS['LOG_LEVEL'] ?? 'ERROR'));
define('LOG_VERBOSITY', $LOG_VERBOSITY);

// Create project-specific log directory
define('LOG_DIR', ROOT_DIR . '/logs/' . ($GLOBALS['project'] ?? 'General'));
if (!is_dir(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

// Date constants for consistent formatting
define('TODAY', date("Ymd"));
define('SQL_TODAY', date("Y-m-d"));

// Application metadata constants
define('APP_NAME', 'Cliff Reporting');
define('APP_SHORT', 'CR');
define('APP_VERSION', '1.0.0');
define('APP_AUTHOR', 'Chad Sheridan');

logger("ERROR log level enabled", "ERROR");
logger("WARNING log level enabled", "WARNING");
logger("INFO log level enabled", "INFO");
logger("DEBUG log level enabled", "DEBUG");
// endregion

// region Utility Functions
/**
 * Determine if the script is running in CLI/CRON mode
 *
 * @return bool True if running from command line, false if from web server
 */
function is_cron()
{
    return (php_sapi_name() === 'cli');
}

// Detect the execution environment for appropriate logging and behavior
if (php_sapi_name() == "cli") {
    // Called from the command line or cron
    $caller_source = "cli";
} else {
    // Called from a web server
    $caller_source = "web";
}

/**
 * Custom error handler to intercept and log PHP errors
 *
 * This function catches PHP errors and warnings, maps them to appropriate log levels,
 * and uses the unified logging system to record them with proper context.
 *
 * @param int $errno The error number/type
 * @param string $errstr The error message
 * @param string $errfile The file where the error occurred
 * @param int $errline The line number where the error occurred
 * @return void
 */
function customErrorHandler($errno, $errstr, $errfile, $errline): void
{
    // Map PHP error constants to our log levels
    $logLevel = match ($errno) {
        E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR => 'ERROR',
        E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING => 'WARNING',
        E_PARSE => 'ERROR', // Parse errors are critical
        E_NOTICE, E_USER_NOTICE => 'INFO',
        E_DEPRECATED, E_USER_DEPRECATED => 'DEBUG',
        default => 'ERROR'
    };

    // Transform the errno into a string for the message
    $errorType = match ($errno) {
        E_ERROR => 'Error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse Error',
        E_NOTICE => 'Notice',
        E_CORE_ERROR => 'Core Error',
        E_CORE_WARNING => 'Core Warning',
        E_COMPILE_ERROR => 'Compile Error',
        E_COMPILE_WARNING => 'Compile Warning',
        E_USER_ERROR => 'User Error',
        E_USER_WARNING => 'User Warning',
        E_USER_NOTICE => 'User Notice',
        E_RECOVERABLE_ERROR => 'Recoverable Error',
        E_DEPRECATED => 'Deprecated Notice',
        E_USER_DEPRECATED => 'User Deprecated Notice',
        default => 'Unknown Error'
    };

    // Format the error message
    $message = sprintf("PHP %s: %s in %s:%d", $errorType, $errstr, $errfile, $errline);

    // Use the unified logger function
    unifiedLogger($message, $logLevel, '', $errfile, $errline);
}

/**
 * Custom exception handler for uncaught exceptions
 *
 * This function handles any exceptions that are not caught elsewhere in the application,
 * logging them with full stack traces for debugging purposes.
 *
 * @param Exception $exception The uncaught exception
 * @return void
 */
function customExceptionHandler($exception): void
{
    $errorMessage = sprintf(
        "Uncaught %s: %s in %s:%d\nStack trace:\n%s",
        get_class($exception),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );

    logger($errorMessage, 'ERROR');


    echo "FATAL ERROR - Check logs for details: " . $exception->getMessage() . "\n";
}

/**
 * Fatal error handler executed on script shutdown
 *
 * This function catches fatal errors that would otherwise terminate the script
 * without any logging, ensuring all errors are recorded for debugging.
 *
 * @return void
 */
function fatalErrorHandler(): void
{
    $lastError = error_get_last();

    if ($lastError !== null && in_array($lastError['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $errorType = match ($lastError['type']) {
            E_ERROR => 'Fatal Error',
            E_PARSE => 'Parse Error',
            E_CORE_ERROR => 'Core Error',
            E_COMPILE_ERROR => 'Compile Error',
            default => 'Fatal Error'
        };

        $errorMessage = sprintf(
            "%s: %s in %s on line %d",
            $errorType,
            $lastError['message'],
            $lastError['file'],
            $lastError['line']
        );

        logger($errorMessage, 'ERROR');

        echo "FATAL ERROR - Check logs for details: " . $lastError['message'] . "\n";
    }
}

/**
 * Convenient logging function that automatically determines caller context
 *
 * This is the primary logging function used throughout the application. It automatically
 * captures the file and line number of the calling code using debug_backtrace.
 *
 * @param string $message The message to log
 * @param string $logLevel The severity level (ERROR, WARNING, INFO, DEBUG)
 * @param string $file_name_append Optional suffix for log filename
 * @return void
 */
function logger($message, $logLevel = "INFO", $file_name_append = ''): void
{
    // Get caller information from backtrace
    $backtrace = debug_backtrace();
    $file = $backtrace[0]['file'];
    $line = $backtrace[0]['line'];

    // Use the unified logger function
    unifiedLogger($message, $logLevel, $file_name_append, $file, $line);
}

/**
 * Core logging function that handles all log output formatting and filtering
 *
 * This function handles the actual log writing, including verbosity filtering,
 * timestamp formatting, and file organization. It supports both CLI and web contexts.
 *
 * @param string $message The message to log
 * @param string $logLevel The severity level (ERROR, WARNING, INFO, DEBUG)
 * @param string $file_name_append Optional suffix for log filename
 * @param string|null $file The source file (auto-detected if null)
 * @param int|null $line The source line number (auto-detected if null)
 * @return void
 */
function unifiedLogger($message, $logLevel = "INFO", $file_name_append = '', $file = null, $line = null): void
{
    // Convert string log level to numeric for filtering
    $numericLevel = match (strtoupper($logLevel)) {
        'ERROR' => LOG_LEVEL_ERROR,
        'WARNING' => LOG_LEVEL_WARNING,
        'INFO' => LOG_LEVEL_INFO,
        'DEBUG' => LOG_LEVEL_DEBUG,
        default => LOG_LEVEL_ERROR
    };

    // Skip logging if the log level is lower than the verbosity
    if ($numericLevel < LOG_VERBOSITY) {
        return;
    }

    // Determine runner type (CLI/CRON vs WEB)
    if (is_cron()) {
        $runner = "CRON";
    } else {
        $runner = "WEB";
    }

    if (!empty($file_name_append)) {
        $runner .= "_" . $file_name_append;
    }

    // Get file and line info if not provided (from backtrace)
    if ($file === null || $line === null) {
        $backtrace = debug_backtrace();
        // Skip this function and get the actual caller
        $caller = $backtrace[1] ?? $backtrace[0];
        $file = $caller['file'] ?? 'unknown';
        $line = $caller['line'] ?? 0;
    }

    // Format and write the log message
    $logLevel = strtoupper($logLevel);
    $date_obj = new DateTime();
    $date = $date_obj->format("Ymd");
    $timestamp = $date_obj->format("Y-m-d H:i:s");
    $logMessage = sprintf("[%s] [%s] [%s:%d]: %s\n", $timestamp, $logLevel, $file, $line, $message);

    $log_dir = LOG_DIR;
    file_put_contents($log_dir . "/" . APP_SHORT . "_" . $runner . "_" . $date . ".log", $logMessage, FILE_APPEND | LOCK_EX);
}

