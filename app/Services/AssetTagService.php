<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\AssetCategory;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;

class AssetTagService
{
    public function next(?Branch $branch, ?AssetCategory $category): string
    {
        $format = (string) AppSetting::get('asset_tag_format', '{PREFIX}-{BRANCH}-{CATEGORY}-{YYYY}-{SEQ:4}');
        $scope = now()->format('Y').'-'.($branch?->code ?: 'HQ').'-'.($category?->code ?: 'AST');

        return DB::transaction(function () use ($scope, $format, $branch, $category) {
            DB::table('asset_tag_sequences')->insertOrIgnore([
                'scope' => $scope,
                'last_value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('asset_tag_sequences')->where('scope', $scope)->lockForUpdate()->increment('last_value');
            $next = (int) DB::table('asset_tag_sequences')->where('scope', $scope)->value('last_value');

            return $this->formatTag($format, (string) AppSetting::get('asset_prefix', 'AST'), $branch?->code ?: 'HQ', $category?->code ?: 'AST', $next);
        });
    }

    public function preview(?string $format = null, ?string $prefix = null): string
    {
        $format = $format ?: (string) AppSetting::get('asset_tag_format', '{PREFIX}-{BRANCH}-{CATEGORY}-{YYYY}-{SEQ:4}');
        $prefix = $prefix ?: (string) AppSetting::get('asset_prefix', 'AST');

        return $this->formatTag($format, $prefix, 'JKT', 'IT', 1);
    }

    private function formatTag(string $format, string $prefix, string $branchCode, string $categoryCode, int $sequence): string
    {
        $tokens = [
            '{PREFIX}' => strtoupper($prefix),
            '{BRANCH}' => strtoupper($branchCode),
            '{CABANG}' => strtoupper($branchCode),
            '{CATEGORY}' => strtoupper($categoryCode),
            '{KATEGORI}' => strtoupper($categoryCode),
            '{YYYY}' => now()->format('Y'),
            '{YY}' => now()->format('y'),
            '{MM}' => now()->format('m'),
        ];

        $tag = strtr($format, $tokens);
        $tag = preg_replace_callback('/\{SEQ(?::(\d+))?\}/', function ($matches) use ($sequence) {
            $pad = isset($matches[1]) ? min(12, max(1, (int) $matches[1])) : 4;

            return str_pad((string) $sequence, $pad, '0', STR_PAD_LEFT);
        }, $tag);

        return strtoupper(trim((string) $tag, '-'));
    }
}
