<?php

namespace Tests\Unit;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Services\AssetTagService;
use App\Services\DepreciationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_tag_preview_replaces_tokens(): void
    {
        $service = new AssetTagService;
        $tag = $service->preview('{PREFIX}-{BRANCH}-{CATEGORY}-{YYYY}-{SEQ:4}', 'ast');

        $this->assertSame('AST-JKT-IT-'.now()->format('Y').'-0001', $tag);
    }

    public function test_straight_line_depreciation_and_salvage_floor(): void
    {
        $category = AssetCategory::create([
            'code' => 'IT',
            'name' => 'Perangkat IT',
            'depreciation_method' => 'straight_line',
            'useful_life_months' => 48,
            'salvage_value' => 2000000,
            'use_global_depreciation' => false,
            'is_active' => true,
        ]);

        $asset = new Asset([
            'purchase_date' => Carbon::create(2025, 1, 1),
            'purchase_cost' => 14000000,
        ]);
        $asset->setRelation('category', $category);

        $service = new DepreciationService;

        // After 24 months (half life): 14M - ((14M - 2M) / 48 * 24) = 8M
        $this->assertSame(8000000.0, $service->bookValue($asset, Carbon::create(2027, 1, 1)));
        $this->assertSame(6000000.0, $service->accumulatedDepreciation($asset, Carbon::create(2027, 1, 1)));

        // Beyond useful life: never drops below salvage value (2M)
        $this->assertSame(2000000.0, $service->bookValue($asset, Carbon::create(2032, 1, 1)));
    }

    public function test_declining_balance_depreciation_decreases_value(): void
    {
        $category = AssetCategory::create([
            'code' => 'MCH',
            'name' => 'Mesin',
            'depreciation_method' => 'declining_balance',
            'useful_life_months' => 60,
            'salvage_value' => 1000000,
            'use_global_depreciation' => false,
            'is_active' => true,
        ]);

        $asset = new Asset([
            'purchase_date' => Carbon::create(2025, 1, 1),
            'purchase_cost' => 10000000,
        ]);
        $asset->setRelation('category', $category);

        $service = new DepreciationService;
        $valueAfterYear = $service->bookValue($asset, Carbon::create(2026, 1, 1));

        $this->assertLessThan(10000000.0, $valueAfterYear);
        $this->assertGreaterThanOrEqual(1000000.0, $valueAfterYear);
    }
}
