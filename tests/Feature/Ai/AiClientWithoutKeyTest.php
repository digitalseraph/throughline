<?php

namespace Tests\Feature\Ai;

use App\Services\Ai\AiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AiClientWithoutKeyTest extends TestCase
{
    use RefreshDatabase;

    public static function calls(): array
    {
        return [
            'embed' => [fn (AiClient $ai) => $ai->embed('resume text', 'resume')],
            'parse' => [fn (AiClient $ai) => $ai->parseResume('resume text')],
            'rerank' => [fn (AiClient $ai) => $ai->rerank('resume text', [['id' => 1]])],
        ];
    }

    #[DataProvider('calls')]
    public function test_nothing_is_sent_without_a_key(callable $call): void
    {
        config(['services.openai.api_key' => '', 'services.anthropic.api_key' => '']);
        Http::fake();

        try {
            $call(app(AiClient::class));
            $this->fail('expected an exception');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('No API key', $e->getMessage());
        }

        Http::assertNothingSent();
    }
}
