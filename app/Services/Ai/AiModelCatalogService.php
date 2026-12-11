<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Support\AiModelSpec;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Catalog model AI: seed tĩnh + GET /models (OpenAI-compatible) khi có key.
 * Cache TTL để admin luôn thấy model mới (vd. gpt-6-luna) mà không sửa .env mỗi lần.
 */
final class AiModelCatalogService
{
    public const CACHE_KEY = 'ai.model_catalog.v2';

    /**
     * @return array{
     *   models: list<string>,
     *   default_model: string,
     *   source: string,
     *   refreshed_at: string|null
     * }
     */
    public function snapshot(bool $refresh = false): array
    {
        if ($refresh) {
            Cache::forget(self::CACHE_KEY);
        }

        $ttl = max(60, (int) config('ai.catalog_ttl', 21600));
        $cached = Cache::remember(self::CACHE_KEY, $ttl, fn () => $this->build());

        if (! is_array($cached) || ! isset($cached['models']) || ! is_array($cached['models'])) {
            $cached = $this->fallbackSnapshot();
        }

        $models = array_values(array_filter($cached['models'], static fn ($m) => is_string($m) && $m !== ''));
        if ($models === []) {
            $cached = $this->fallbackSnapshot();
            $models = $cached['models'];
        }

        return [
            'models' => $models,
            'default_model' => $this->resolveDefault($models),
            'source' => (string) ($cached['source'] ?? 'fallback'),
            'refreshed_at' => isset($cached['refreshed_at']) && is_string($cached['refreshed_at'])
                ? $cached['refreshed_at']
                : null,
        ];
    }

    /** @return list<string> */
    public function list(bool $refresh = false): array
    {
        return $this->snapshot($refresh)['models'];
    }

    public function defaultModel(bool $refresh = false): string
    {
        return $this->snapshot($refresh)['default_model'];
    }

    /**
     * @return array{models: list<string>, source: string, refreshed_at: string}
     */
    private function build(): array
    {
        $seed = $this->seedModels();
        $live = [];
        $anyLive = false;

        if (config('ai.live_catalog', true)) {
            foreach ($this->liveProviders() as $provider) {
                $ids = $this->fetchProviderModels($provider);
                if ($ids === []) {
                    continue;
                }
                $anyLive = true;
                foreach ($ids as $id) {
                    if (AiModelSpec::isChatworthy($provider, $id)) {
                        $live[] = $provider . ':' . $id;
                    }
                }
            }
        }

        $merged = AiModelSpec::sort(array_merge($seed, $live));

        return [
            'models' => $merged,
            'source' => $anyLive ? 'live' : 'fallback',
            'refreshed_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{models: list<string>, source: string, refreshed_at: string}
     */
    private function fallbackSnapshot(): array
    {
        return [
            'models' => $this->seedModels(),
            'source' => 'fallback',
            'refreshed_at' => now()->toIso8601String(),
        ];
    }

    /** @return list<string> */
    private function seedModels(): array
    {
        $models = config('ai.models', []);
        if (! is_array($models)) {
            return [];
        }

        $out = [];
        foreach ($models as $spec) {
            if (! is_string($spec) || trim($spec) === '') {
                continue;
            }
            $out[] = trim($spec);
        }

        return AiModelSpec::sort($out);
    }

    /** @return list<string> */
    private function liveProviders(): array
    {
        return ['openai', 'deepseek', 'qwen', 'xai'];
    }

    /** @return list<string> */
    private function fetchProviderModels(string $provider): array
    {
        $profile = config('ai.providers.' . $provider, []);
        if (! is_array($profile)) {
            return [];
        }

        $baseUrl = rtrim((string) ($profile['base_url'] ?? ''), '/');
        $apiKey = trim((string) ($profile['api_key'] ?? ''));
        if ($baseUrl === '' || $apiKey === '') {
            return [];
        }

        $timeout = max(5, (int) config('ai.catalog_timeout', 20));

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout($timeout)
                ->get($baseUrl . '/models');

            if (! $response->successful()) {
                Log::notice('AI model catalog fetch failed', [
                    'provider' => $provider,
                    'status' => $response->status(),
                ]);

                return [];
            }

            $data = $response->json('data');
            if (! is_array($data)) {
                return [];
            }

            $ids = [];
            foreach ($data as $row) {
                $id = is_array($row) ? ($row['id'] ?? null) : null;
                if (is_string($id) && $id !== '') {
                    $ids[] = $id;
                }
            }

            return $ids;
        } catch (Throwable $e) {
            Log::notice('AI model catalog fetch error', [
                'provider' => $provider,
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /** @param  list<string>  $models */
    private function resolveDefault(array $models): string
    {
        $configured = trim((string) config('ai.default_model', ''));
        if ($configured === 'auto' || $configured === '') {
            return AiModelSpec::newestOpenai($models) ?? ($models[0] ?? 'openai:gpt-6-luna');
        }

        if (in_array($configured, $models, true)) {
            return $configured;
        }

        $openaiModel = trim((string) config('ai.providers.openai.model', ''));
        $openaiSpec = $openaiModel !== '' ? 'openai:' . $openaiModel : '';
        if ($openaiSpec !== '' && in_array($openaiSpec, $models, true)) {
            return $openaiSpec;
        }

        return AiModelSpec::newestOpenai($models) ?? ($models[0] ?? $configured);
    }
}
