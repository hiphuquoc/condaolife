# Quy trình Chuẩn hóa Dự án Laravel (Blog · AI · `.env` · Dev/Deploy · BaseOS)

Tài liệu chuẩn dùng chung cho toàn bộ hệ sinh thái website (`paracelislands`, `ninedashline`, `hoptackinhdoanh`, `zenpot`, `name`, `wrpfvietnam`, `condaolife`, `hitravel`, `websitekiengiang`, và các dự án mới sau này).

---

## 1. Chuẩn Backend Chuyên mục Blog & Chi tiết Blog

Chi tiết kỹ thuật đầy đủ xem tại `docs/BLOG-BACKEND-STANDARD.md` trong từng dự án. Tóm tắt các nguyên tắc bất biến:

1. **Khóa trường dùng chung trên bản dịch (`locale !== 'vi'`)**:
   - Tạo mới chỉ thực hiện ở bản gốc tiếng Việt (`vi`).
   - Lưu bản dịch (`en`, `fr`, `zh`, ...) **chỉ cập nhật** các trường đa ngôn ngữ: `title`/`name`, `summary`/`description`, `body`, `seo_title`, `seo_description`, `slug`, `keywords`, `canonical_url`.
   - Tuyệt đối **không ghi đè** các trường dùng chung (`status`, `outstanding`, `categories`, `primary_category_id`, `parent_id`, `ordering`, `flag_show`, `is_indexable`, ảnh đại diện).
   - Giao diện admin dùng thanh chuyển ngôn ngữ chung `admin.lang-ui.partials.localeBanner` và khung `.entitySharedBox` read-only dẫn về bản gốc `vi`.
2. **Schema JSON-LD chuẩn Google**:
   - Chi tiết bài viết: `NewsArticle` / `BlogPosting` (đủ `headline`, `description`, `image`, `datePublished`, `dateModified`, `author`, `publisher`, `articleSection`, `wordCount`, `mainEntityOfPage`).
   - Chuyên mục: `CollectionPage` + `ItemList` + `BreadcrumbList`.
   - Service chuẩn: `App\Services\SchemaService` (Blog v2) hoặc `App\Services\BlogSchemaService` (Blog v1).
3. **Migration dữ liệu an toàn**:
   - Mọi migration thêm cột / chuẩn hóa bảng phải **idempotent** (`Schema::hasTable` / `Schema::hasColumn`).
   - **Không chạy `php artisan migrate` trên máy dev** khi chưa cần; để `scripts/deploy-docker.sh` trên VPS tự chạy `artisan migrate --force --no-interaction`.

---

## 2. Tích hợp AI Đa ngôn ngữ (OpenAI mặc định `openai:gpt-6-luna`)

- **File cấu hình**: `config/ai.php` + `app/Support/AiModelSpec.php` + `app/Services/Ai/AiGatewayService.php` + `app/Services/Ai/AiModelCatalogService.php`.
- **Chỉ cần đúng 3 dòng trong `.env`** (tất cả `base_url`, `timeout`, `live_catalog`, `catalog_ttl`, `models` fallback đã có mặc định trong `config/ai.php`):
  ```dotenv
  AI_ENABLED=true
  AI_DEFAULT_MODEL=openai:gpt-6-luna
  AI_OPENAI_API_KEY=sk-proj-...
  ```
- **4 luồng dịch chuẩn trên Admin Blog** (`admin.entities._ai_translate_panel`):
  1. Dịch 1 trường bằng AI (`admin.entities.ai.translate`).
  2. Dịch toàn trang hiện tại bằng AI (`admin.entities.ai.translate-entity`).
  3. Dịch ngang từ bản gốc `vi` sang nhiều ngôn ngữ cùng lúc (`admin.entities.ai.translate-horizontal`).
  4. Dịch nhanh 1 trường qua Google Translate (`admin.entities.google.translate-field`).
- **Live catalog**: Tự kéo danh sách model từ `GET https://api.openai.com/v1/models` (cache 6 giờ, nút Làm mới trên UI).

---

## 3. Chuẩn Cấu trúc File `.env` (7 mục thống nhất)

Mọi dự án sắp xếp `.env` và `.env.example` theo đúng **7 mục** sau để dễ đọc, dễ so sánh và copy lên VPS không bị nhầm:

| Mục | Nhãn triển khai | Nội dung |
| :--- | :--- | :--- |
| **1. APP & MÔI TRƯỜNG** | `[KHÁC GIỮA DEV / VPS PUBLIC]` | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`, cấu hình cache/minify HTML nếu dự án dùng. |
| **2. DATABASE** | `[KHÁC GIỮA DEV / VPS PUBLIC]` | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. |
| **3. SESSION · CACHE · QUEUE · LOG** | `[CHUNG — ít thay đổi]` | `LOG_CHANNEL`, `LOG_LEVEL`, `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE`, `CACHE_DRIVER`/`CACHE_STORE`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK`. |
| **4. AI (Dùng chung toàn hệ thống)** | `[COPY NGUYÊN LÊN SERVER PUBLIC]` | `AI_ENABLED=true`, `AI_DEFAULT_MODEL=openai:gpt-6-luna`, và toàn bộ key provider thật đồng bộ từ BaseOS (`AI_OPENAI_API_KEY`, `AI_DEEPSEEK_API_KEY`, `AI_ANTHROPIC_API_KEY`, `AI_QWEN_API_KEY`, `AI_XAI_API_KEY`, `AI_DEEPINFRA_API_KEY`, `GEMINI_API_KEY`, `GOOGLE_TRANSLATE_API_KEY`) + `4.2 Legacy AI aliases` nếu module cũ cần. |
| **5. MAIL** | `[COPY NGUYÊN LÊN SERVER PUBLIC]` | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, (và `MAUTIC_*` / `AWS_*` SES nếu dùng). |
| **6. BASEOS CONNECT** | `[KHÁC GIỮA DEV / VPS PUBLIC]` | `BASEOS_CONNECT_API`, `BASEOS_CONNECTION_ID`, `BASEOS_CONNECT_SECRET`, `BASEOS_CONNECT_PROTOCOL`, `BASEOS_CONNECT_MODEL` (do `php artisan baseos:connect` tự ghi). Mục `6.2 Legacy SEO-OS v1` (`SEO_OS_*`) là tên cũ trước khi đổi sang BaseOS — có thể xóa sau khi chuyển hẳn sang `baseos/connect`. |
| **7A–7F. TÍCH HỢP RIÊNG (tách từng cụm)** | `[COPY NGUYÊN LÊN SERVER PUBLIC]` / `[THEO DOMAIN]` | **7A** Storage & CDN (GCS / Google Drive / HTML Cache) · **7B** Meilisearch/Scout · **7C** PayPal & Facebook OAuth · **7D** Analytics / DMCA / TinyMCE *(theo domain)* · **7E** Crawl / Proxy / Cron Job · **7F** Cấu hình đặc thù của riêng dự án. |

> **Quy tắc dọn rác `.env`**: Bỏ toàn bộ boilerplate không dùng (`PUSHER_*`, `VITE_PUSHER_*`, `MEMCACHED_HOST`, `AWS_*` rỗng, `AI_API_KEY`, `replace_with_*_key`, các biến trùng default trong `config/ai.php`).

---

## 4. Quy trình Dev & Deploy Docker (`dev-refresh.sh` · `deploy-docker.sh`)

### 4.1. Làm mới môi trường Dev (`scripts/dev-refresh.sh`)
Chạy khi đổi code, đổi `.env`, cài package hoặc build frontend trên dev:
```bash
bash scripts/dev-refresh.sh
```
Script tự dọn cache Laravel (`optimize:clear`), đồng bộ quyền `storage/` & `bootstrap/cache/`, và build lại assets khi cần.

### 4.2. Deploy lên VPS Production (`scripts/deploy-docker.sh`)
Trên VPS, sau khi cập nhật `.env` (nếu có mục `[COPY NGUYÊN LÊN SERVER PUBLIC]` mới), chỉ cần chạy:
```bash
git pull origin <branch>
bash scripts/deploy-docker.sh
```
`scripts/deploy-docker.sh` chuẩn trên tất cả dự án đều tự động thực hiện:
1. Sync code & cài `composer install --no-dev --optimize-autoloader` (khi cần).
2. `artisan optimize:clear` + **`artisan migrate --force --no-interaction`** (tự áp dụng migration chuẩn hóa dữ liệu).
3. Rebuild cache config/route/view & reload PHP-FPM / queue workers.
4. **Docker Disk Hygiene (bắt buộc nếu script có build image Docker)**:
   ```bash
   docker image prune -f >/dev/null || true
   docker builder prune -af >/dev/null || true
   ```
   *(Chi tiết xem `/home/dev/projects/server/DOCKER-DISK-HYGIENE.md` — `image prune` đơn lẻ KHÔNG dọn BuildKit cache.)*

---

## 5. Cài đặt Composer Package kết nối BaseOS (`baseos/connect`)

1. Khai báo repository / cài package qua Composer:
   ```bash
   composer require baseos/connect
   ```
2. Chạy lệnh kết nối tương tác (chạy riêng trên từng môi trường dev và VPS production):
   ```bash
   php artisan baseos:connect
   ```
3. Lệnh trên sẽ tự ghi mục **6. BASEOS CONNECT** vào `.env` (`BASEOS_CONNECT_API`, `BASEOS_CONNECTION_ID`, `BASEOS_CONNECT_SECRET`, `BASEOS_CONNECT_PROTOCOL`, `BASEOS_CONNECT_MODEL`).
4. Sau khi kết nối, chạy `php artisan config:clear` để nạp cấu hình mới.

---

## 6. Checklist nhanh khi nhân bản sang dự án mới

- [ ] Copy bộ AI (`config/ai.php`, `app/Support/AiModelSpec.php`, `app/Services/Ai/*`, `LangUiGoogleTranslateService.php`).
- [ ] Copy bộ Blog chuẩn (`paracelislands-web` nếu Blog v2 mới; `hoptackinhdoanh-web` nếu nâng cấp Blog v1 có sẵn `blog_info`/`category_blog`/`seo`).
- [ ] Sắp xếp `.env` & `.env.example` theo đúng 7 mục chuẩn; copy `AI_OPENAI_API_KEY` từ `baseos-web/.env`.
- [ ] Cài `baseos/connect` và chạy `php artisan baseos:connect`.
- [ ] Kiểm tra `scripts/deploy-docker.sh` có `artisan migrate --force --no-interaction`.
- [ ] Chạy `php -l`, `php artisan view:cache && php artisan view:clear`, và `php artisan test tests/Unit/AiModelSpecTest.php tests/Unit/BlogMultilangContractTest.php`.
