<?php

namespace SparkPHP;

/**
 * A robust, production-ready error and exception handler.
 *
 * Key features:
 * 1. Converts all PHP errors (warnings, notices) into ErrorException, making them catchable.
 * 2. Only handles errors and exceptions that are NOT caught by a try/catch block.
 * 3. Differentiates between development (detailed screen) and production (generic page).
 * 4. Sets the correct 500 HTTP status code for fatal errors.
 * 5. Logs all errors to the server log.
 * 6. Uses view files for error pages to separate logic from presentation.
 */
class ErrorHandler
{
    /**
     * If true, detailed error information will be displayed.
     * Set to false in production environments.
     */
    protected bool $displayErrors;

    public function __construct(bool $displayErrors = true)
    {
        $this->displayErrors = $displayErrors;
    }

    /**
     * Registers this class as the default error, exception, and shutdown handler.
     */
    public function register(): void
    {
        // Set a flag to ensure we don't try to handle errors during error handling.
        define('SPARK_HANDLING_ERROR', false);

        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
    }

    /**
     * Error handler. Converts all PHP errors to ErrorException.
     * This allows traditional errors (warnings, notices) to be caught with try/catch.
     *
     * @throws \ErrorException
     */
    public function handleError(int $severity, string $message, string $file, int $line): bool
    {
        // Respect the error_reporting level.
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new \ErrorException($message, 0, $severity, $file, $line);
    }

    /**
     * Exception handler. Catches any uncaught exceptions.
     * This is the global "safety net".
     */
    public function handleException(\Throwable $exception): void
    {
        // Prevent recursive errors
        if (defined('SPARK_HANDLING_ERROR') && SPARK_HANDLING_ERROR) {
            return;
        }
        define('SPARK_HANDLING_ERROR', true);

        $this->logException($exception);
        $this->renderErrorPage($exception);
        exit;
    }

    /**
     * Shutdown handler. Catches fatal errors that can't be handled by the other handlers.
     */
    public function handleShutdown(): void
    {
        // Prevent recursive errors or re-handling
        if ((defined('SPARK_HANDLING_ERROR') && SPARK_HANDLING_ERROR)) {
            return;
        }

        $error = error_get_last();

        if ($error && $this->isFatalError($error['type'])) {
            // Create an exception object to standardize handling
            $exception = new \ErrorException(
                $error['message'],
                0,
                $error['type'],
                $error['file'],
                $error['line']
            );
            $this->handleException($exception);
        }
    }

    protected function isFatalError(int $type): bool
    {
        return in_array($type, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE]);
    }

    protected function logException(\Throwable $exception): void
    {
        $logMessage = sprintf(
            "Uncaught %s: \"%s\" in %s:%d\nStack trace:\n%s",
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
        error_log($logMessage);
    }

    /**
     * Renders the final error page.
     */
    protected function renderErrorPage(\Throwable $exception): void
    {
        // Clear any previously buffered output
        if (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Set a 500 Internal Server Error status code. This is crucial.
        if (!headers_sent()) {
            http_response_code(500);
        }

        require __DIR__ . '/views/error.php';
    }
}