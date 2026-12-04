<?php

namespace tests\unit\Espo\Custom\Tools\AiSummarizer;

use Espo\Core\HttpClient\Client;
use Espo\Core\HttpClient\ClientFactory;
use Espo\Core\HttpClient\ConnectErrorReason;
use Espo\Core\HttpClient\Exceptions\ConnectException;
use Espo\Core\Utils\Log;
use Espo\Custom\Tools\AiSummarizer\GroqClient;
use Espo\Custom\Tools\AiSummarizer\GroqConfig;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use GuzzleHttp\Psr7\Response as Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

class GroqClientTest extends TestCase
{
    private const string MOCK_SECRET_KEY = 'gsk_mock_secret_never_expose';

    private function createConfig(string $apiKey = self::MOCK_SECRET_KEY): GroqConfig
    {
        $config = $this->createMock(GroqConfig::class);
        $config->method('getApiKey')->willReturn($apiKey);
        $config->method('getApiUrl')->willReturn(GroqConfig::DEFAULT_API_URL);
        $config->method('getModel')->willReturn(GroqConfig::DEFAULT_MODEL);
        $config->method('getTimeoutSeconds')->willReturn(25);

        return $config;
    }

    public function testThrowsWhenApiKeyIsNotConfigured(): void
    {
        $factory = $this->createMock(ClientFactory::class);
        $factory->expects($this->never())->method('create');

        $client = new GroqClient(
            $this->createConfig(''),
            $factory,
            $this->createMock(Log::class),
        );

        try {
            $client->requestStructuredCompletion('sys', 'user');
            $this->fail('Expected SummarizationException was not thrown.');
        } catch (SummarizationException $e) {
            $this->assertSame(503, $e->getStatusCode());
            $this->assertSame('AI_NOT_CONFIGURED', $e->getErrorCode());
        }
    }

    public function testReturnsCompletionContentOnValidResponse(): void
    {
        $httpClient = $this->createMock(Client::class);
        $httpClient
            ->expects($this->once())
            ->method('send')
            ->with($this->callback(function (RequestInterface $request): bool {
                $authHeader = $request->getHeaderLine('Authorization');
                $body = json_decode((string) $request->getBody(), true);

                return $request->getMethod() === 'POST'
                    && (string) $request->getUri() === GroqConfig::DEFAULT_API_URL
                    && $authHeader === 'Bearer ' . self::MOCK_SECRET_KEY
                    && ($body['model'] ?? null) === GroqConfig::DEFAULT_MODEL
                    && ($body['response_format']['type'] ?? null) === 'json_object';
            }))
            ->willReturn(new Psr7Response(
                200,
                ['Content-Type' => 'application/json'],
                json_encode([
                    'choices' => [
                        [
                            'message' => [
                                'content' => '{"conversationSummary":"Customer asked for SSO."}',
                            ],
                        ],
                    ],
                ], JSON_THROW_ON_ERROR)
            ));

        $factory = $this->createMock(ClientFactory::class);
        $factory->method('create')->willReturn($httpClient);

        $client = new GroqClient($this->createConfig(), $factory, $this->createMock(Log::class));

        $content = $client->requestStructuredCompletion('system prompt', 'user prompt');

        $this->assertSame('{"conversationSummary":"Customer asked for SSO."}', $content);
    }

    public function testHandlesGroqAuthenticationFailureWithoutExposingSecret(): void
    {
        $httpClient = $this->createMock(Client::class);
        $httpClient
            ->method('send')
            ->willReturn(new Psr7Response(
                401,
                ['Content-Type' => 'application/json'],
                '{"error":{"message":"Invalid API key ' . self::MOCK_SECRET_KEY . '"}}'
            ));

        $factory = $this->createMock(ClientFactory::class);
        $factory->method('create')->willReturn($httpClient);

        $client = new GroqClient($this->createConfig(), $factory, $this->createMock(Log::class));

        try {
            $client->requestStructuredCompletion('sys', 'user');
            $this->fail('Expected SummarizationException was not thrown.');
        } catch (SummarizationException $e) {
            $this->assertSame(502, $e->getStatusCode());
            $this->assertSame('AI_AUTH_ERROR', $e->getErrorCode());
            $this->assertStringNotContainsString(self::MOCK_SECRET_KEY, $e->getMessage());
        }
    }

    public function testHandlesGroqTimeout(): void
    {
        $httpClient = $this->createMock(Client::class);
        $httpClient
            ->method('send')
            ->willThrowException(ConnectException::create(previous: null, reason: ConnectErrorReason::Timeout));

        $factory = $this->createMock(ClientFactory::class);
        $factory->method('create')->willReturn($httpClient);

        $client = new GroqClient($this->createConfig(), $factory, $this->createMock(Log::class));

        try {
            $client->requestStructuredCompletion('sys', 'user');
            $this->fail('Expected SummarizationException was not thrown.');
        } catch (SummarizationException $e) {
            $this->assertSame(504, $e->getStatusCode());
            $this->assertSame('AI_TIMEOUT', $e->getErrorCode());
        }
    }

    public function testHandlesGroqRateLimit(): void
    {
        $httpClient = $this->createMock(Client::class);
        $httpClient
            ->method('send')
            ->willReturn(new Psr7Response(
                429,
                ['Content-Type' => 'application/json'],
                '{"error":{"message":"Rate limit exceeded"}}'
            ));

        $factory = $this->createMock(ClientFactory::class);
        $factory->method('create')->willReturn($httpClient);

        $client = new GroqClient($this->createConfig(), $factory, $this->createMock(Log::class));

        try {
            $client->requestStructuredCompletion('sys', 'user');
            $this->fail('Expected SummarizationException was not thrown.');
        } catch (SummarizationException $e) {
            $this->assertSame(429, $e->getStatusCode());
            $this->assertSame('AI_RATE_LIMITED', $e->getErrorCode());
        }
    }

    public function testHandlesMalformedGroqHttpPayload(): void
    {
        $httpClient = $this->createMock(Client::class);
        $httpClient
            ->method('send')
            ->willReturn(new Psr7Response(200, [], 'not-json-at-all'));

        $factory = $this->createMock(ClientFactory::class);
        $factory->method('create')->willReturn($httpClient);

        $client = new GroqClient($this->createConfig(), $factory, $this->createMock(Log::class));

        try {
            $client->requestStructuredCompletion('sys', 'user');
            $this->fail('Expected SummarizationException was not thrown.');
        } catch (SummarizationException $e) {
            $this->assertSame(502, $e->getStatusCode());
            $this->assertSame('AI_INVALID_RESPONSE', $e->getErrorCode());
        }
    }

    public function testHandlesSslCertificateErrorWithoutExposingSecret(): void
    {
        $httpClient = $this->createMock(Client::class);
        $httpClient
            ->method('send')
            ->willThrowException(new \RuntimeException(
                'previous',
                0,
                new \RuntimeException('cURL error 60: SSL certificate problem with ' . self::MOCK_SECRET_KEY)
            ));

        $factory = $this->createMock(ClientFactory::class);
        $factory->method('create')->willReturn($httpClient);

        $log = $this->createMock(Log::class);
        $log->expects($this->once())
            ->method('error')
            ->with($this->callback(function (string $msg): bool {
                return str_contains($msg, 'cURL error 60')
                    && !str_contains($msg, self::MOCK_SECRET_KEY);
            }));

        $client = new GroqClient($this->createConfig(), $factory, $log);

        try {
            $client->requestStructuredCompletion('sys', 'user');
            $this->fail('Expected SummarizationException was not thrown.');
        } catch (SummarizationException $e) {
            $this->assertSame(503, $e->getStatusCode());
            $this->assertSame('AI_SSL_ERROR', $e->getErrorCode());
            $this->assertStringNotContainsString(self::MOCK_SECRET_KEY, $e->getMessage());
        }
    }
}
