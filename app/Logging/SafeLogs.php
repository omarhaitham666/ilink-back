<?php

declare(strict_types=1);

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\LogRecord;
use Throwable;

final class SafeLogs
{
    public function __invoke(Logger $logger): void
    {
        $logger->pushProcessor(static function (LogRecord $record): LogRecord {
            $context = [];
            if (app()->bound('request')) {
                $context['request_id'] = request()->attributes->get('request_id');
            }

            $exception = $record->context['exception'] ?? null;
            if ($exception instanceof Throwable) {
                $context['exception_type'] = $exception::class;
                $context['source'] = basename($exception->getFile()).':'.$exception->getLine();
            }

            return $record->with(
                message: $exception instanceof Throwable ? 'Application exception' : 'Application event',
                context: array_filter($context),
                extra: [],
            );
        });
    }
}
