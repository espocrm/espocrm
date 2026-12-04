<?php

namespace tests\unit\Espo\Custom\Tools\AiSummarizer;

use Espo\Core\Utils\Config;
use Espo\Custom\Tools\AiSummarizer\GroqConfig;
use Espo\Custom\Tools\AiSummarizer\SummarizationException;
use PHPUnit\Framework\TestCase;

class GroqConfigTest extends TestCase
{
    private ?string $tempEnvFile = null;

    protected function tearDown(): void
    {
        if ($this->tempEnvFile !== null && is_file($this->tempEnvFile)) {
            @unlink($this->tempEnvFile);
        }
    }

    public function testLoadsValuesFromEnvFileAndIgnoresComments(): void
    {
        $this->tempEnvFile = tempnam(sys_get_temp_dir(), 'espo_env_');
        $this->assertIsString($this->tempEnvFile);

        file_put_contents(
            $this->tempEnvFile,
            "# Comment line\n" .
            "GROQ_API_KEY=\"gsk_test_mock_key_12345\"\n" .
            "GROQ_MODEL=llama-3.1-8b-instant\n" .
            "GROQ_API_URL=https://api.groq.com/openai/v1/chat/completions\n" .
            "GROQ_TIMEOUT_SECONDS=45\n"
        );

        $config = $this->createMock(Config::class);
        $groqConfig = (new GroqConfig($config))->withEnvFilePath($this->tempEnvFile);

        $this->assertTrue($groqConfig->hasApiKey());
        $this->assertSame('gsk_test_mock_key_12345', $groqConfig->getApiKey());
        $this->assertSame('llama-3.1-8b-instant', $groqConfig->getModel());
        $this->assertSame('https://api.groq.com/openai/v1/chat/completions', $groqConfig->getApiUrl());
        $this->assertSame(45, $groqConfig->getTimeoutSeconds());
    }

    public function testRejectsPlaceholderApiKey(): void
    {
        $this->tempEnvFile = tempnam(sys_get_temp_dir(), 'espo_env_');
        $this->assertIsString($this->tempEnvFile);

        file_put_contents($this->tempEnvFile, "GROQ_API_KEY=your_groq_api_key_here\n");

        $config = $this->createMock(Config::class);
        $groqConfig = (new GroqConfig($config))->withEnvFilePath($this->tempEnvFile);

        $this->assertFalse($groqConfig->hasApiKey());
        $this->assertSame('', $groqConfig->getApiKey());
    }

    public function testFallsBackToEspoInternalConfigAndClampsTimeout(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('get')->willReturnMap([
            ['groqApiKey', null, 'gsk_from_internal_config'],
            ['groqModel', null, null],
            ['groqApiUrl', null, null],
            ['groqTimeoutSeconds', null, '999'],
        ]);

        $groqConfig = (new GroqConfig($config))->withEnvFilePath(sys_get_temp_dir() . '/nonexistent_env_file');

        $this->assertSame('gsk_from_internal_config', $groqConfig->getApiKey());
        $this->assertSame(GroqConfig::DEFAULT_MODEL, $groqConfig->getModel());
        $this->assertSame(GroqConfig::DEFAULT_API_URL, $groqConfig->getApiUrl());
        $this->assertSame(GroqConfig::MAX_TIMEOUT_SECONDS, $groqConfig->getTimeoutSeconds());
    }

    public function testThrowsOnNonHttpsApiUrl(): void
    {
        $this->tempEnvFile = tempnam(sys_get_temp_dir(), 'espo_env_');
        $this->assertIsString($this->tempEnvFile);

        file_put_contents($this->tempEnvFile, "GROQ_API_URL=http://insecure.example.com/v1\n");

        $config = $this->createMock(Config::class);
        $groqConfig = (new GroqConfig($config))->withEnvFilePath($this->tempEnvFile);

        $this->expectException(SummarizationException::class);
        $groqConfig->getApiUrl();
    }
}
