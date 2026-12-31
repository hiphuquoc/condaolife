<?php

return [
    // Google cho tối đa 50000 URL và 50MB. 10000 giữ file nhẹ và vẫn đủ ít file cho index.
    'max_urls' => (int) env('SITEMAP_MAX_URLS', 10000),

    // hitravel đang tắt sitemap locale chưa mở. Các site khác để false.
    'default_locale_only' => (bool) env('SITEMAP_DEFAULT_LOCALE_ONLY', false),

    // Site nhỏ có thể tự tạo khi chưa có file. Site dữ liệu lớn phải để false.
    'generate_on_miss' => (bool) env('SITEMAP_GENERATE_ON_MISS', true),

    'static_paths' => ['/'],

    // Chỉ loại trang RoutingController render được. Loại giá và lịch nội bộ không có trang public.
    'public_types' => [
        'tour_location',
        'tour_info',
        'tour_continent',
        'tour_country',
        'tour_info_foreign',
        'ship_location',
        'ship_partner',
        'ship_info',
        'guide_info',
        'service_info',
        'service_location',
        'carrental_location',
        'air_location',
        'air_info',
        'combo_location',
        'combo_info',
        'hotel_location',
        'hotel_info',
        'category_info',
        'blog_info',
        'page_info',
        'feedback_info',
    ],
];
