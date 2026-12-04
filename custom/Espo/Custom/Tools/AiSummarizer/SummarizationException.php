<?php

namespace Espo\Custom\Tools\AiSummarizer;

use RuntimeException;
use Throwable;

/**
 * Domain exception for AI conversation summarization failures with safe HTTP mapping.
 */
class SummarizationException extends RuntimeException
{
    public function __construct(
        string $message,
        private int $statusCode,
        private string $errorCode,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public static function invalidInput(string $message): self
    {
        return new self($message, 400, 'INVALID_INPUT');
    }

    public static function invalidConfiguration(string $message): self
    {
        return new self($message, 503, 'AI_NOT_CONFIGURED');
    }

    public static function notConfigured(): self
    {
        return new self(
            'Groq AI integration is not configured. Set GROQ_API_KEY on the server.',
            503,
            'AI_NOT_CONFIGURED'
        );
    }

    public static function authFailure(): self
    {
        return new self(
            'AI provider authentication failed. Please verify the configured Groq API key.',
            502,
            'AI_AUTH_ERROR'
        );
    }

    public static function rateLimited(): self
    {
        return new self(
            'AI provider rate limit exceeded. Please wait a moment and try again.',
            429,
            'AI_RATE_LIMITED'
        );
    }

    public static function timeout(?Throwable $previous = null): self
    {
        return new self(
            'AI summarization request timed out. Please try again.',
            504,
            'AI_TIMEOUT',
            $previous
        );
    }

    public static function invalidResponse(string $message = 'AI provider returned an invalid or unexpected response.'): self
    {
        return new self($message, 502, 'AI_INVALID_RESPONSE');
    }

    public static function serviceUnavailable(?Throwable $previous = null): self
    {
        return new self(
            'Unable to reach the AI summarization service. Please try again later.',
            503,
            'AI_SERVICE_UNAVAILABLE',
            $previous
        );
    }

    public static function sslConfigurationError(?Throwable $previous = null): self
    {
        return new self(
            'SSL certificate verification failed when connecting to Groq API. Configure curl.cainfo in php.ini.',
            503,
            'AI_SSL_ERROR',
            $previous
        );
    }
}
