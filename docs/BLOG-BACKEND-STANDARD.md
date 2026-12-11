# Chuẩn Backend Blog Đa Ngôn Ngữ & AI (Unified Standard)

Tài liệu chuẩn hoá dùng chung cho hệ thống dự án (`paracelislands`, `ninedashline`, `hoptackinhdoanh`, `zenpot`, và các dự án mới sau này).

## 1. Kiến trúc dữ liệu chuẩn (Blog v2)

| Bảng | Vai trò | Phạm vi |
|---|---|---|
| `languages` | Danh sách locale active (`vi` mặc định/gốc) | Toàn hệ thống |
| `article_categories` | Chuyên mục (`parent_id`, `flag_show`, `ordering`, `status`, `is_news_root`) | **Shared (chỉ sửa ở `vi`)** |
| `article_category_translations` | Bản dịch chuyên mục (`name`, `description`, `translation_status`) | Per-locale |
| `articles` | Bài viết (`status`, `outstanding`, `published_at`, `viewed`) | **Shared (chỉ sửa ở `vi`)** |
| `article_translations` | Bản dịch bài viết (`title`, `summary`, `body`, `translation_status`) | Per-locale |
| `article_category_article` | Pivot gắn chuyên mục (`is_primary` quyết định parent URL) | **Shared (chỉ sửa ở `vi`)** |
| `seo_entries` | URL Hub (`type`, `parent_id`, `level`, `is_indexable`, `og_image_id`) | **Shared (chỉ sửa ở `vi`)** |
| `seo_entry_translations` | SEO theo locale (`slug`, `slug_full`, `seo_title`, `seo_description`, `status`, `translation_status`) | Per-locale |
| `redirect_info` | 301 tự động khi đổi slug/cha (cascade toàn cây con theo locale) | Per-locale |
| `media_assets` + `mediables` | Thư viện media & ảnh gắn bài viết | **Shared (chỉ sửa ở `vi`)** |

> Với các dự án legacy có nhiều module dùng chung bảng `seo` (`hoptackinhdoanh`, `zenpot`), bảng `blog_info` / `category_blog` / `seo` được bổ sung migration idempotent các cột chuẩn (`translation_status`, `published_at`, `is_indexable`, `is_news_root`, `is_primary`) và map dữ liệu tương đương mà không phá vỡ các module khác.

## 2. Quy tắc khoá trường ở trang ngôn ngữ dịch (`locale !== vi`)

Bảo vệ đồng thời ở **cả UI (Blade)** và **Backend (Controller + Sync Service `translation_only => true`)**:
- **Được sửa theo từng ngôn ngữ**:
  - Bài viết: `title`, `summary`, `body`, `translation_status`, `seo_slug`, `seo_title`, `seo_description`.
  - Chuyên mục: `name`, `description`, `translation_status`, `seo_slug`, `seo_title`, `seo_description`.
- **Khoá cứng theo bản gốc `vi`** (hiển thị dạng box tóm tắt read-only kèm link *“Chỉnh ở bản gốc VI →”*, không render input, backend bỏ qua hoàn toàn):
  - Bài viết: `status`, `outstanding`, `category_ids[]`, `primary_category_id`, `parent_id` (Parent SEO), `is_indexable`, `Media`, `Xoá bài viết`.
  - Chuyên mục: `parent_id` (Chuyên mục cha), `status`, `ordering`, `flag_show`, `parent_seo_id`, `is_indexable`, `Xoá chuyên mục`.
- **Tạo mới**: luôn khởi tạo ở ngôn ngữ gốc `vi`.

## 3. Hệ thống AI dịch đa ngôn ngữ (Mặc định `openai:gpt-6-luna`)

- Cấu hình chuẩn trong `config/ai.php` và `.env`:
  - `AI_ENABLED=true`
  - `AI_DEFAULT_MODEL=openai:gpt-6-luna`
  - `AI_OPENAI_MODEL=gpt-6-luna`
  - Catalog live tự động cập nhật từ `GET {base_url}/models` (`AiModelCatalogService`, cache key `ai.model_catalog.v2`).
- 4 endpoint thống nhất cho Blog & Chuyên mục:
  - `POST /he-thong/entities/ai/translate-field` — dịch riêng 1 trường (giữ nguyên HTML cho `body`, tự tạo slug ASCII cho `seo_slug`).
  - `POST /he-thong/entities/ai/translate-entity` — dịch 1 lần toàn bộ nội dung + SEO và tự lưu (`translation_only`).
  - `POST /he-thong/entities/ai/translate-horizontal` — dịch ngang từ bản gốc `vi` sang nhiều locale cùng lúc (modal chọn *Chỉ chưa dịch / Tất cả / Bỏ chọn*, progress bar + bảng báo cáo realtime, tự lưu từng locale).
  - `POST /he-thong/entities/google/translate-field` — dịch nhanh bằng Google Translate.
- Giao diện dùng chung box chuyển ngôn ngữ `admin.lang-ui.partials.localeBanner` và panel `admin.entities._ai_translate_panel`.

## 4. Schema.org JSON-LD

- **Chuyên mục blog**: `CollectionPage` + `ItemList` + `BreadcrumbList` + `WebSite` + `Organization`.
- **Chi tiết blog**: `Article` (`headline`, `description`, `articleSection`, `wordCount`, `datePublished`, `dateModified`, `image`, `author`, `publisher`, `inLanguage`) + `BreadcrumbList` + `WebSite` + `Organization`.

## 5. Deploy VPS

`scripts/deploy-docker.sh` của tất cả dự án đều tự động chạy:
```bash
artisan optimize:clear
artisan migrate --force --no-interaction
```
> Không chạy `php artisan migrate` trực tiếp trên môi trường dev khi chuẩn bị migration map dữ liệu cho VPS; mọi migration đều viết idempotent (`Schema::hasTable` / `Schema::hasColumn`).
