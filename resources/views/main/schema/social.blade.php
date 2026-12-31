@php
    $data = is_object($data ?? null) ? $data : null;
    $title = $data?->seo_title ?? $data?->title ?? config('schema.name', config('main.description'));
    $description = $data?->seo_description ?? $data?->description ?? config('schema.description');
    $url = !empty($data?->link_canonical) ? $data->link_canonical : ($data?->slug_full ?? '');
    $canonical = rtrim((string) config('app.url'), '/').'/'.ltrim((string) $url, '/');
    $image = !empty($data?->image) ? $data->image : (config('schema.image') ?: config('main.avatar_home'));
    $share = \App\Support\Share\ShareMeta::build([
        'title' => $title,
        'description' => $description,
        'canonical' => $canonical,
        'image' => $image,
        'type' => $ogType ?? 'website',
        'seo_type' => $data?->type ?? '',
        'locale' => 'vi_VN',
        'site_name' => config('schema.name', config('main.webname')),
        'published' => !empty($data?->created_at) ? date('c', strtotime($data->created_at)) : '',
        'modified' => !empty($data?->updated_at) ? date('c', strtotime($data->updated_at)) : '',
    ]);
@endphp
@include('share.meta', ['share' => $share])
