<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Lọc / sắp xếp spec model dạng provider:id — không phụ thuộc HTTP.
 */
final class AiModelSpec
{
    /** @var list<string> */
    private const EXCLUDE_NEEDLES = [
        'embedding',
        'whisper',
        'tts',
        'dall-e',
        'dall.e',
        'realtime',
        'transcribe',
        'moderation',
        'davinci',
        'babbage',
        'ada-',
        'computer-use',
        'sora',
        'gpt-image',
        'omni-moderation',
        'text-search',
        'audio',
        'image-1',
        'search-preview',
        'codex',
    ];

    public static function isChatworthy(string $provider, string $modelId): bool
    {
        $id = strtolower(trim($modelId));
        if ($id === '') {
            return false;
        }

        foreach (self::EXCLUDE_NEEDLES as $needle) {
            if (str_contains($id, $needle)) {
                return false;
            }
        }

        return match ($provider) {
            'openai' => (bool) preg_match('/^(gpt-|chatgpt-|o[1-9])/', $id),
            'deepseek' => str_starts_with($id, 'deepseek'),
            'qwen' => str_contains($id, 'qwen'),
            'xai' => str_starts_with($id, 'grok'),
            'anthropic' => str_starts_with($id, 'claude'),
            'deepinfra' => true,
            default => true,
        };
    }

    /**
     * @param  list<string>  $specs
     * @return list<string>
     */
    public static function sort(array $specs): array
    {
        $specs = array_values(array_unique($specs));
        usort($specs, self::compare(...));

        return $specs;
    }

    public static function compare(string $a, string $b): int
    {
        $ka = self::sortKey($a);
        $kb = self::sortKey($b);
        foreach ($ka as $i => $va) {
            $vb = $kb[$i] ?? 0;
            if ($va === $vb) {
                continue;
            }
            if (is_string($va) || is_string($vb)) {
                return strcmp((string) $va, (string) $vb);
            }

            return $va <=> $vb;
        }

        return 0;
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: int, 4: string}
     */
    public static function sortKey(string $spec): array
    {
        [$provider, $model] = self::split($spec);
        $providerOrder = [
            'openai' => 0,
            'anthropic' => 1,
            'deepseek' => 2,
            'qwen' => 3,
            'xai' => 4,
            'deepinfra' => 5,
        ];

        $major = 0;
        $minor = 0;
        if (preg_match('/gpt-(\d+)(?:\.(\d+))?/', $model, $m) === 1) {
            $major = (int) $m[1];
            $minor = (int) ($m[2] ?? 0);
        } elseif (preg_match('/^o(\d+)/', $model, $m) === 1) {
            $major = 4;
            $minor = (int) $m[1] * 10;
        } elseif (preg_match('/(\d+)\.(\d+)/', $model, $m) === 1) {
            $major = (int) $m[1];
            $minor = (int) $m[2];
        }

        $isMini = str_contains(strtolower($model), 'mini') ? 1 : 0;

        return [
            $providerOrder[$provider] ?? 9,
            -$major,
            -$minor,
            $isMini,
            $model,
        ];
    }

    /** @return array{0: string, 1: string} */
    public static function split(string $spec): array
    {
        $spec = trim($spec);
        if (! str_contains($spec, ':')) {
            return ['openai', $spec];
        }

        [$provider, $model] = explode(':', $spec, 2);

        return [trim($provider), trim($model)];
    }

    /**
     * @param  list<string>  $specs
     */
    public static function newestOpenai(array $specs): ?string
    {
        foreach (self::sort($specs) as $spec) {
            if (str_starts_with($spec, 'openai:')) {
                return $spec;
            }
        }

        return $specs[0] ?? null;
    }
}
