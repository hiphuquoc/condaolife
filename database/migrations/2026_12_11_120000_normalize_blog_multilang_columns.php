<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chuẩn hoá các cột đa ngôn ngữ & workflow cho hệ thống blog về 1 format thống nhất
 * (tương thích hoàn toàn với bảng hiện hữu — idempotent, tự động map dữ liệu cũ).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blog_info')) {
            Schema::table('blog_info', function (Blueprint $table) {
                if (! Schema::hasColumn('blog_info', 'published_at')) {
                    $table->timestamp('published_at')->nullable()->after('status');
                }
            });

            DB::table('blog_info')
                ->where('status', 1)
                ->whereNull('published_at')
                ->update(['published_at' => DB::raw('COALESCE(created_at, NOW())')]);
        }

        if (Schema::hasTable('category_blog')) {
            Schema::table('category_blog', function (Blueprint $table) {
                if (! Schema::hasColumn('category_blog', 'is_news_root')) {
                    $table->boolean('is_news_root')->default(false)->after('flag_show');
                }
            });
        }

        if (Schema::hasTable('relation_category_blog_blog_info')) {
            Schema::table('relation_category_blog_blog_info', function (Blueprint $table) {
                if (! Schema::hasColumn('relation_category_blog_blog_info', 'is_primary')) {
                    $table->boolean('is_primary')->default(false);
                }
            });

            // Map dữ liệu cũ: đánh dấu chuyên mục đầu tiên gắn với mỗi blog là primary
            $firstIds = DB::table('relation_category_blog_blog_info')
                ->selectRaw('MIN(id) as first_id')
                ->groupBy('blog_info_id')
                ->pluck('first_id')
                ->all();
            if ($firstIds !== []) {
                DB::table('relation_category_blog_blog_info')
                    ->whereIn('id', $firstIds)
                    ->update(['is_primary' => true]);
            }
        }

        if (Schema::hasTable('seo')) {
            Schema::table('seo', function (Blueprint $table) {
                if (! Schema::hasColumn('seo', 'translation_status')) {
                    $table->string('translation_status', 20)->default('manual')->after('language');
                }
                if (! Schema::hasColumn('seo', 'is_indexable')) {
                    $table->boolean('is_indexable')->default(true)->after('translation_status');
                }
            });
        }
    }

    public function down(): void
    {
        // Giữ nguyên dữ liệu để tránh mất mát khi rollback
    }
};
