<?php

namespace Espo\Custom\Tools\AiSummarizer;

use Espo\Core\Utils\Config;

/**
 * Resolves Groq API configuration from environment variables, an optional local .env file,
 * or EspoCRM's internal server-side configuration. Never exposes secrets to the client.
 */
class GroqConfig
{
    public const string DEFAULT_API_URL = 'https://api.groq.com/openai/v1/chat/completions';
    public const string DEFAULT_MODEL = 'llama-3.3-70b-versatile';
    public const int DEFAULT_TIMEOUT_SECONDS = 30;
    public const int MIN_TIMEOUT_SECONDS = 5;
    public const int MAX_TIMEOUT_SECONDS = 120;

    private const array PLACEHOLDER_KEYS = [
        'your_groq_api_key_here',
        'changeme',
        'replace_me',
    ];

    private string $envFilePath;

    /** @var ?array<string, string> */
    private ?array $parsedEnvCache = null;

    public function __construct(
        private Config $config,
    ) {
        $this->envFilePath = dirname(__DIR__, 5) . DIRECTORY_SEPARATOR . '.env';
    }

    /**
     * Return a clone reading a custom .env file path (useful for unit testing).
     */
    public function withEnvFilePath(string $envFilePath): self
    {
        $clone = clone $this;
        $clone->envFilePath = $envFilePath;
        $clone->parsedEnvCache = null;

        return $clone;
    }

    public function hasApiKey(): bool
    {
        return $this->getApiKey() !== '';
    }

    public function getApiKey(): string
    {
        $key = $this->resolveValue('GROQ_API_KEY', 'groqApiKey');

        if ($key === null) {
            return '';
        }

        $trimmed = trim($key);

        if ($trimmed === '' || in_array(strtolower($trimmed), self::PLACEHOLDER_KEYS, true)) {
            return '';
        }

        return $trimmed;
    }

    public function getModel(): string
    {
        $model = $this->resolveValue('GROQ_MODEL', 'groqModel');

        if ($model === null || trim($model) === '') {
            return self::DEFAULT_MODEL;
        }

        return trim($model);
    }

    public function getApiUrl(): string
    {
        $url = $this->resolveValue('GROQ_API_URL', 'groqApiUrl');

        if ($url === null || trim($url) === '') {
            return self::DEFAULT_API_URL;
        }

        $trimmed = trim($url);

        if (!filter_var($trimmed, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($trimmed), 'https://')) {
            throw SummarizationException::invalidConfiguration('Groq API endpoint URL must be a valid HTTPS URL.');
        }

        return $trimmed;
    }

    public function getTimeoutSeconds(): int
    {
        $raw = $this->resolveValue('GROQ_TIMEOUT_SECONDS', 'groqTimeoutSeconds');

        if ($raw === null || trim($raw) === '' || !ctype_digit(trim($raw))) {
            return self::DEFAULT_TIMEOUT_SECONDS;
        }

        $seconds = intval(trim($raw));

        return max(self::MIN_TIMEOUT_SECONDS, min(self::MAX_TIMEOUT_SECONDS, $seconds));
    }

    private function resolveValue(string $envKey, string $configKey): ?string
    {
        $fromEnv = getenv($envKey);

        if (is_string($fromEnv) && $fromEnv !== '') {
            return $fromEnv;
        }

        if (isset($_ENV[$envKey]) && is_string($_ENV[$envKey]) && $_ENV[$envKey] !== '') {
            return $_ENV[$envKey];
        }

        if (isset($_SERVER[$envKey]) && is_string($_SERVER[$envKey]) && $_SERVER[$envKey] !== '') {
            return $_SERVER[$envKey];
        }

        $envMap = $this->loadEnvFile();

        if (array_key_exists($envKey, $envMap) && $envMap[$envKey] !== '') {
            return $envMap[$envKey];
        }

        $fromConfig = $this->config->get($configKey);

        if (is_string($fromConfig) || is_int($fromConfig)) {
            return (string) $fromConfig;
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function loadEnvFile(): array
    {
        if ($this->parsedEnvCache !== null) {
            return $this->parsedEnvCache;
        }

        $this->parsedEnvCache = [];

        if ($this->envFilePath === '' || !is_file($this->envFilePath) || !is_readable($this->envFilePath)) {
            return $this->parsedEnvCache;
        }

        $lines = file($this->envFilePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return $this->parsedEnvCache;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = trim(substr($trimmed, 7));
            }

            $pos = strpos($trimmed, '=');

            if ($pos === false) {
                continue;
            }

            $name = trim(substr($trimmed, 0, $pos));
            $value = trim(substr($trimmed, $pos + 1));

            if ($name === '') {
                continue;
            }

            if (
                strlen($value) >= 2 &&
                (
                    (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                    (str_starts_with($value, "'") && str_ends_with($value, "'"))
                )
            ) {
                $value = substr($value, 1, -1);
            }

            $this->parsedEnvCache[$name] = $value;
        }

        return $this->parsedEnvCache;
    }
}
