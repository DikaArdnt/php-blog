<?php


namespace Helpers;

use Exception as BaseException;
use Helpers\Logging;

class Exception extends BaseException
{
   private $logger;

   public function __construct($message = "", $code = 0, ?BaseException $previous = null)
   {
      parent::__construct($message, $code, $previous);
      $this->logger = new Logging();
      $this->logException();
   }

   private function logException()
   {
      $logMessage = sprintf(
         "Exception: %s | Code: %d | File: %s | Line: %d",
         $this->getMessage(),
         $this->getCode(),
         $this->getFile(),
         $this->getLine()
      );

      $this->logger->error($logMessage);
   }

   public function logCustomMessage($message, $level = 'error')
   {
      $this->logger->log($level, $message);
   }
}