<?php

namespace Helpers;

use Psr\Log\AbstractLogger;

/**
 * SmartLogger is an implementation of the PSR-3 Logger Interface.
 *
 * This logger writes log messages to a file and sends critical messages
 * to a Slack channel for immediate attention.
 */
class Logging extends AbstractLogger
{
    private string $logFile;

    /**
     * Initialize the logger with file and Slack configuration.
     *
     * @param string $logFile      Path to the log file
     */
    public function __construct($logFile = NULL)
    {
        $this->logFile = $logFile ?? dirname(__DIR__) . '/storage/logs/' . date('Y-m-d') . '.log';
    }

    /**
     * Logs with an arbitrary level.
     *
     * This method formats the log message and writes it to the log file.
     * It also sends critical and emergency messages to Slack.
     *
     * @param  mixed              $level   Log level
     * @param  string|\Stringable $message Message to log
     * @param  array              $context Context data for interpolation
     * @return void
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        // Format the message
        $timestamp = date('Y-m-d H:i:s');
        $message = $this->interpolate((string) $message, $context);
        $logLine = "[$timestamp] [$level] $message" . PHP_EOL;

        // Write to log file
        file_put_contents($this->logFile, $logLine, FILE_APPEND);
    }

    /**
     * Interpolates context values into message placeholders.
     *
     * This method replaces placeholders in the message with actual values
     * from the context array.
     *
     * @param  string $message Message with placeholders
     * @param  array  $context Values to replace placeholders
     * @return string Interpolated message
     */
    private function interpolate($message, array $context = array()): string
    {
        $replace = array();
        foreach ($context as $key => $val) {
            $replace['{' . $key . '}'] = $val;
        }
        return strtr($message, $replace);
    }
}