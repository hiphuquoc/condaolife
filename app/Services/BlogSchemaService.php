<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Blog;
use App\Models\CategoryBlog;
use App\Models\Seo;
use Illuminate\Support\Str;

/**
 * JSON-LD chuẩn hoá dùng chung cho trang Chuyên mục Blog (CollectionPage + ItemList)
 * và Chi tiết Blog (Article + BreadcrumbList + Organization + WebSite).
 */
final class BlogSchemaService
{
    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    public function forArticle(Blog $blog, Seo $seo, string $url, array $crumbs = [], ?string $imageUrl = null): array
    {
        $site = rtrim((string) config('app.url'), '/');
        $locale = (string) ($seo->language ?: 'vi');
        $body = (string) ($seo->contents?->sortBy('ordering')->pluck('content')->implode("\n") ?? '');
        $plainBody = $this->plainText($body, 100000);
        $wordCount = $plainBody !== '' ? count(preg_split('/\s+/u', $plainBody, -1, PREG_SPLIT_NO_EMPTY) ?: []) : 0;
        $primaryCat = $blog->categories?->first()?->infoCategory?->seo?->title;

        $article = array_filter([
            '@type' => 'Article',
            '@id' => $url.'#article',
            'headline' => (string) ($seo->title ?? ''),
            'name' => (string) ($seo->title ?? ''),
            'description' => $this->plainText((string) ($seo->seo_description ?? $seo->description ?? ''), 320),
            'articleSection' => $primaryCat ?: null,
            'wordCount' => $wordCount > 0 ? $wordCount : null,
            'url' => $url,
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
            'inLanguage' => $locale,
            'isAccessibleForFree' => true,
            'author' => ['@id' => $site.'#organization'],
            'publisher' => ['@id' => $site.'#organization'],
            'datePublished' => optional($blog->published_at ?? $blog->created_at)?->toAtomString(),
            'dateModified' => optional($blog->updated_at ?? $blog->created_at)?->toAtomString(),
            'image' => $imageUrl ? [$imageUrl] : null,
        ], fn ($v) => $v !== null && $v !== '');

        return $this->pageGraph($url, (string) ($seo->seo_title ?? $seo->title ?? ''), (string) ($seo->seo_description ?? $seo->description ?? ''), $crumbs, $locale, $article, 'WebPage');
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @param  iterable<int, array{title: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public function forCategory(CategoryBlog $category, Seo $seo, string $url, array $crumbs = [], iterable $items = []): array
    {
        $locale = (string) ($seo->language ?: 'vi');
        $list = [];
        $pos = 1;
        foreach ($items as $item) {
            $itemUrl = (string) ($item['url'] ?? '');
            if ($itemUrl === '') {
                continue;
            }
            $list[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'url' => $itemUrl,
                'name' => (string) ($item['title'] ?? $itemUrl),
            ];
        }

        $itemList = [
            '@type' => 'ItemList',
            '@id' => $url.'#itemlist',
            'name' => (string) ($seo->title ?? ''),
            'description' => $this->plainText((string) ($seo->seo_description ?? $seo->description ?? ''), 320),
            'numberOfItems' => count($list),
            'itemListElement' => $list,
            'inLanguage' => $locale,
        ];

        return $this->pageGraph($url, (string) ($seo->seo_title ?? $seo->title ?? ''), (string) ($seo->seo_description ?? $seo->description ?? ''), $crumbs, $locale, $itemList, 'CollectionPage');
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @param  array<string, mixed>|null  $primaryEntity
     * @return array<string, mixed>
     */
    protected function pageGraph(
        string $url,
        string $name,
        string $description,
        array $crumbs,
        string $inLanguage,
        ?array $primaryEntity,
        string $webPageType,
    ): array {
        $site = rtrim((string) config('app.url'), '/');
        $orgName = (string) config('app.name', 'Website');

        $webPage = [
            '@type' => $webPageType,
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $name,
            'description' => $this->plainText($description, 320),
            'isPartOf' => ['@id' => $site.'#website'],
            'about' => ['@id' => $site.'#organization'],
            'inLanguage' => $inLanguage,
            'breadcrumb' => ['@id' => $url.'#breadcrumb'],
        ];
        if ($primaryEntity && isset($primaryEntity['@id'])) {
            $webPage['mainEntity'] = ['@id' => $primaryEntity['@id']];
        }

        $items = [];
        foreach (array_values($crumbs) as $i => $c) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c['name'],
                'item' => $c['url'],
            ];
        }

        $graph = [
            [
                '@type' => 'Organization',
                '@id' => $site.'#organization',
                'name' => $orgName,
                'url' => $site,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $site.'#website',
                'url' => $site,
                'name' => $orgName,
                'inLanguage' => $inLanguage,
                'publisher' => ['@id' => $site.'#organization'],
            ],
            $webPage,
            [
                '@type' => 'BreadcrumbList',
                '@id' => $url.'#breadcrumb',
                'itemListElement' => $items,
            ],
        ];

        if ($primaryEntity) {
            $graph[] = $primaryEntity;
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    protected function plainText(string $text, int $limit): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');

        return Str::limit($clean, $limit, '');
    }
}
