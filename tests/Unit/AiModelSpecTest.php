<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\AiModelSpec;
use PHPUnit\Framework\TestCase;

final class AiModelSpecTest extends TestCase
{
    public function test_filters_non_chat_openai_models(): void
    {
        $this->assertTrue(AiModelSpec::isChatworthy('openai', 'gpt-6-luna'));
        $this->assertTrue(AiModelSpec::isChatworthy('openai', 'gpt-5.6-luna'));
        $this->assertTrue(AiModelSpec::isChatworthy('openai', 'gpt-5.4-mini'));
        $this->assertFalse(AiModelSpec::isChatworthy('openai', 'text-embedding-3-large'));
        $this->assertFalse(AiModelSpec::isChatworthy('openai', 'whisper-1'));
        $this->assertFalse(AiModelSpec::isChatworthy('openai', 'gpt-image-1'));
    }

    public function test_sorts_openai_newest_first(): void
    {
        $sorted = AiModelSpec::sort([
            'openai:gpt-5.4-mini',
            'deepseek:deepseek-chat',
            'openai:gpt-5.6-luna',
            'openai:gpt-6-luna',
            'openai:gpt-5.5',
        ]);

        $this->assertSame('openai:gpt-6-luna', $sorted[0]);
        $this->assertSame('openai:gpt-5.6-luna', $sorted[1]);
        $this->assertSame('openai:gpt-5.5', $sorted[2]);
        $this->assertSame('openai:gpt-5.4-mini', $sorted[3]);
        $this->assertSame('openai:gpt-6-luna', AiModelSpec::newestOpenai($sorted));
    }
}
