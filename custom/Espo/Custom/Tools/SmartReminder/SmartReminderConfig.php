<?php

namespace Espo\Custom\Tools\SmartReminder;

use DateTimeZone;
use Espo\Core\Utils\Config;
use Throwable;

/**
 * Resolves configuration for automated Smart Lead Reminders without touching core config files.
 */
class SmartReminderConfig
{
    public const int DEFAULT_INACTIVITY_DAYS = 3;
    public const int MIN_INACTIVITY_DAYS = 1;
    public const int MAX_INACTIVITY_DAYS = 365;
    public const int DEFAULT_MAX_RETRIES = 2;
    public const int DEFAULT_BATCH_SIZE = 50;

    public function __construct(
        private Config $config,
    ) {}

    public function getInactivityDays(): int
    {
        $raw = getenv('SMART_REMINDER_INACTIVITY_DAYS');

        if (is_string($raw) && ctype_digit(trim($raw))) {
            return $this->clampDays((int) trim($raw));
        }

        $fromConfig = $this->config->get('smartReminderInactivityDays');

        if (is_int($fromConfig) || (is_string($fromConfig) && ctype_digit(trim($fromConfig)))) {
            return $this->clampDays((int) $fromConfig);
        }

        return self::DEFAULT_INACTIVITY_DAYS;
    }

    public function getMaxRetries(): int
    {
        $fromConfig = $this->config->get('smartReminderMaxRetries');

        if (is_int($fromConfig) && $fromConfig >= 0 && $fromConfig <= 5) {
            return $fromConfig;
        }

        return self::DEFAULT_MAX_RETRIES;
    }

    public function getBatchSize(): int
    {
        $fromConfig = $this->config->get('smartReminderBatchSize');

        if (is_int($fromConfig) && $fromConfig >= 1 && $fromConfig <= 500) {
            return $fromConfig;
        }

        return self::DEFAULT_BATCH_SIZE;
    }

    public function getSiteUrl(): string
    {
        $siteUrl = $this->config->get('siteUrl');

        if (!is_string($siteUrl) || trim($siteUrl) === '') {
            return 'http://localhost';
        }

        return rtrim(trim($siteUrl), '/');
    }

    public function getTimeZone(): DateTimeZone
    {
        $tzName = $this->config->get('timeZone');

        if (is_string($tzName) && trim($tzName) !== '') {
            try {
                return new DateTimeZone(trim($tzName));
            } catch (Throwable) {
                // Fall back safely to UTC if configured timezone is invalid.
            }
        }

        return new DateTimeZone('UTC');
    }

    private function clampDays(int $days): int
    {
        return max(self::MIN_INACTIVITY_DAYS, min(self::MAX_INACTIVITY_DAYS, $days));
    }
}
