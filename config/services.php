<?php

declare(strict_types=1);

use App\Domain\AllPreferences;
use App\Infrastructure\Postgres\Connection;
use App\Infrastructure\Postgres\PostgresPreferences;
use App\Infrastructure\SystemClock;
use App\Presentation\Cli\Cli;
use App\Presentation\Http\Api;
use App\Presentation\Http\Middleware;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use PersonalHub\Sdk\Correlation\CorrelationId;
use PersonalHub\Sdk\Logging\LogContext;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Tkotosz\Container\Container;
use Turnout\Application;
use Turnout\Console\Commands;
use Turnout\Environment;
use Turnout\Http\Middlewares;

// What autowiring can't handle: every other class is created from its constructor. The settings
// come from environment variables (personal-hub's bin/add-service writes DATABASE_URL into
// .env.docker; compose.yaml passes it on).

// a setting the service cannot run without
$required = static fn (Container $c, string $name): string => $c->get(Environment::class)->variable($name)
    ?? throw new LogicException("$name is not set (personal-hub's bin/add-service writes it; make setup)");

return [
    // the service over HTTP, the middleware every request goes through first, its console commands
    Application::class => Api::class,
    Middlewares::class => Middleware::class,
    Commands::class => Cli::class,

    // its database: the settings documents
    PDO::class => static fn (Container $c): PDO => Connection::fromUrl($required($c, 'DATABASE_URL')),
    AllPreferences::class => PostgresPreferences::class,
    ClockInterface::class => SystemClock::class,

    // log lines: JSON on the error output, with service, level, correlationId and traceId
    // (personal-hub contract); LOG_LEVEL sets the lowest level written (info by default)
    CorrelationId::class => static fn (): CorrelationId => new CorrelationId(),
    LoggerInterface::class => static fn (Container $c): LoggerInterface => new Logger(
        'preferences',
        [new StreamHandler('php://stderr', match ($c->get(Environment::class)->variable('LOG_LEVEL')) {
            'debug' => Level::Debug,
            'notice' => Level::Notice,
            'warning' => Level::Warning,
            'error' => Level::Error,
            default => Level::Info,
        })->setFormatter(new JsonFormatter())],
        [new LogContext($c->get(CorrelationId::class), 'preferences')],
    ),
];
