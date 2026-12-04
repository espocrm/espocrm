<?php

namespace Espo\Custom\Tools\AiSummarizer;

use Espo\Core\HttpClient\ClientFactory;
use Espo\Core\HttpClient\ConnectErrorReason;
use Espo\Core\HttpClient\Exceptions\ConnectException;
use Espo\Core\HttpClient\Exceptions\TooManyRedirectsException;
use Espo\Core\HttpClient\Options;
use Espo\Core\HttpClient\Protocol;
use Espo\Core\HttpClient\RequestCreator;
use Espo\Core\HttpClient\Util;
use Espo\Core\Utils\Json;
use Espo\Core\Utils\Log;
use JsonException;
use Throwable;

/**
 * HTTP client wrapper for Groq's OpenAI-compatible Chat Completions API.
 */
class GroqClient
{
    private const int CONNECT_TIMEOUT_CAP_SECONDS = 10;
    private const float DEFAULT_TEMPERATURE = 0.2;
    private const int DEFAULT_MAX_TOKENS = 1200;

    public function __construct(
        private GroqConfig $config,
        private ClientFactory $httpClientFactory,
        private Log $log,
    ) {}

    /**
     * Execute a chat completion request expecting a JSON object string response.
     *
     * @throws SummarizationException
     */
    public function requestStructuredCompletion(string $systemPrompt, string $userPrompt): string
    {
        $apiKey = $this->config->getApiKey();

        if ($apiKey === '') {
            throw SummarizationException::notConfigured();
        }

        $apiUrl = $this->config->getApiUrl();
        $model = $this->config->getModel();
        $timeout = $this->config->getTimeoutSeconds();
        $connectTimeout = min($timeout, self::CONNECT_TIMEOUT_CAP_SECONDS);

        $payload = [
            'model' => $model,
            'temperature' => self::DEFAULT_TEMPERATURE,
            'max_tokens' => self::DEFAULT_MAX_TOKENS,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $systemPrompt,
                ],
                [
                    'role' => 'user',
                    'content' => $userPrompt,
                ],
            ],
        ];

        $request = RequestCreator::create('POST', $apiUrl)
            ->withHeader('Authorization', 'Bearer ' . $apiKey)
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody(Util::streamFor(Json::encode($payload)));

        $client = $this->httpClientFactory->create(
            new Options(
                protocols: [Protocol::https],
                timeout: $timeout,
                connectTimeout: $connectTimeout,
            )
        );

        try {
            $response = $client->send($request);
        } catch (ConnectException $e) {
            if ($e->getReason() === ConnectErrorReason::Timeout) {
                $this->log->warning('Groq API request timed out.');

                throw SummarizationException::timeout($e);
            }

            $this->log->error('Groq API connection error.');

            throw SummarizationException::serviceUnavailable($e);
        } catch (TooManyRedirectsException $e) {
            $this->log->error('Groq API endpoint rejected due to too many redirects.');

            throw SummarizationException::serviceUnavailable($e);
        } catch (Throwable $e) {
            $detail = $this->extractSafeExceptionDetail($e, $apiKey);
            $this->log->error(sprintf('Unexpected HTTP client failure while calling Groq API: %s', $detail));

            if (str_contains($detail, 'cURL error 60') || str_contains($detail, 'SSL certificate')) {
                throw SummarizationException::sslConfigurationError($e);
            }

            throw SummarizationException::serviceUnavailable($e);
        }

        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();

        if ($statusCode === 401 || $statusCode === 403) {
            $this->log->error(sprintf('Groq API authentication failed with HTTP %d.', $statusCode));

            throw SummarizationException::authFailure();
        }

        if ($statusCode === 429) {
            $this->log->warning('Groq API rate limit reached (HTTP 429).');

            throw SummarizationException::rateLimited();
        }

        if ($statusCode >= 500) {
            $this->log->error(sprintf('Groq API returned server error HTTP %d.', $statusCode));

            throw SummarizationException::serviceUnavailable();
        }

        if ($statusCode < 200 || $statusCode >= 300) {
            $providerDetail = $this->extractSafeProviderErrorMessage($body, $apiKey);
            $this->log->error(sprintf(
                'Groq API returned unexpected status HTTP %d%s',
                $statusCode,
                $providerDetail !== '' ? ': ' . $providerDetail : '.'
            ));

            $clientMessage = sprintf('AI provider rejected the request (HTTP %d).', $statusCode);

            if ($providerDetail !== '') {
                $clientMessage .= ' ' . $providerDetail;
            }

            throw SummarizationException::invalidResponse($clientMessage);
        }

        return $this->extractMessageContent($body);
    }

    /**
     * @throws SummarizationException
     */
    private function extractMessageContent(string $body): string
    {
        if (trim($body) === '') {
            throw SummarizationException::invalidResponse('AI provider returned an empty response.');
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->log->warning('Groq API returned non-JSON response payload.');

            throw SummarizationException::invalidResponse();
        }

        if (
            !is_array($decoded) ||
            !isset($decoded['choices']) ||
            !is_array($decoded['choices']) ||
            !isset($decoded['choices'][0]) ||
            !is_array($decoded['choices'][0]) ||
            !isset($decoded['choices'][0]['message']) ||
            !is_array($decoded['choices'][0]['message']) ||
            !isset($decoded['choices'][0]['message']['content']) ||
            !is_string($decoded['choices'][0]['message']['content'])
        ) {
            $this->log->warning('Groq API JSON response is missing choices[0].message.content.');

            throw SummarizationException::invalidResponse();
        }

        $content = trim($decoded['choices'][0]['message']['content']);

        if ($content === '') {
            throw SummarizationException::invalidResponse('AI provider returned an empty completion.');
        }

        return $content;
    }

    private function extractSafeExceptionDetail(Throwable $exception, string $apiKey): string
    {
        $raw = $exception->getMessage();
        $previous = $exception->getPrevious();

        if ($previous !== null && $previous->getMessage() !== '') {
            $raw = $raw !== '' ? $raw . ' | ' . $previous->getMessage() : $previous->getMessage();
        }

        if ($raw === '') {
            return $exception::class;
        }

        return $apiKey !== '' ? str_replace($apiKey, '[REDACTED]', $raw) : $raw;
    }

    private function extractSafeProviderErrorMessage(string $body, string $apiKey): string
    {
        if (trim($body) === '') {
            return '';
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '';
        }

        $message = $decoded['error']['message'] ?? null;

        if (!is_string($message) || trim($message) === '') {
            return '';
        }

        $trimmed = trim($message);

        return $apiKey !== '' ? str_replace($apiKey, '[REDACTED]', $trimmed) : $trimmed;
    }
}
