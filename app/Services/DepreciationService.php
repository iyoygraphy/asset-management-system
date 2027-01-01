<?php

namespace App\Services;

use App\Models\Asset;
use Carbon\Carbon;

class DepreciationService
{
    public function resolveRule(Asset $asset): array
    {
        if (! feature_enabled('depreciation', true)) {
            return [
                'enabled' => false,
                'method' => 'none',
                'useful_life_months' => 0,
                'salvage_value' => 0.0,
                'source' => 'disabled',
            ];
        }

        $category = $asset->category;
        $useGlobal = ! $category || (bool) $category->use_global_depreciation;

        if ($useGlobal) {
            $method = (string) app_setting('depreciation_method', 'straight_line');
            $life = max(1, (int) app_setting('depreciation_useful_life_months', 60));
            $salvagePercent = max(0, min(100, (float) app_setting('depreciation_salvage_percent', 0)));
            $salvage = round((float) $asset->purchase_cost * ($salvagePercent / 100), 2);
            $source = 'global';
        } else {
            $method = (string) ($category->depreciation_method ?: 'straight_line');
            $life = max(1, (int) ($category->useful_life_months ?: 60));
            $salvage = (float) ($category->salvage_value ?? 0);
            $source = 'category';
        }

        $cost = (float) $asset->purchase_cost;

        return [
            'enabled' => $method !== 'none',
            'method' => $method,
            'useful_life_months' => $life,
            'salvage_value' => min($cost, max(0.0, $salvage)),
            'source' => $source,
        ];
    }

    public function bookValue(Asset $asset, ?\DateTimeInterface $asOf = null): float
    {
        $cost = (float) $asset->purchase_cost;
        $rule = $this->resolveRule($asset);

        if (! $rule['enabled'] || ! $asset->purchase_date || $cost <= 0) {
            return round($cost, 2);
        }

        $targetDate = $asOf ? Carbon::instance($asOf) : now();
        if ($targetDate->lessThanOrEqualTo($asset->purchase_date)) {
            return round($cost, 2);
        }

        $life = max(1, (int) $rule['useful_life_months']);
        $salvage = (float) $rule['salvage_value'];
        $monthsElapsed = (int) min($life, floor($asset->purchase_date->diffInMonths($targetDate)));

        if ($monthsElapsed <= 0) {
            return round($cost, 2);
        }

        if ($rule['method'] === 'declining_balance') {
            $annualRate = min(1.0, (2.0 / max(1.0, $life / 12.0)));
            $monthlyRate = $annualRate / 12.0;
            $value = $cost * ((1.0 - $monthlyRate) ** $monthsElapsed);
        } else {
            $monthlyDep = ($cost - $salvage) / $life;
            $value = $cost - ($monthlyDep * $monthsElapsed);
        }

        return max($salvage, round($value, 2));
    }

    public function accumulatedDepreciation(Asset $asset, ?\DateTimeInterface $asOf = null): float
    {
        return max(0.0, round((float) $asset->purchase_cost - $this->bookValue($asset, $asOf), 2));
    }

    public function schedule(Asset $asset): array
    {
        $cost = (float) $asset->purchase_cost;
        $rule = $this->resolveRule($asset);

        if (! $rule['enabled'] || ! $asset->purchase_date || $cost <= 0) {
            return [];
        }

        $life = max(1, (int) $rule['useful_life_months']);
        $salvage = (float) $rule['salvage_value'];
        $totalYears = (int) ceil($life / 12);
        $start = $asset->purchase_date->copy();
        $rows = [];
        $opening = $cost;
        $currentYear = now()->year;

        for ($yearIndex = 1; $yearIndex <= $totalYears; $yearIndex++) {
            $monthsUpTo = min($life, $yearIndex * 12);
            $periodEnd = $start->copy()->addMonths($monthsUpTo);
            $closing = $this->bookValue($asset, $periodEnd);
            if ($yearIndex === $totalYears && $rule['method'] === 'straight_line') {
                $closing = $salvage;
            }
            $depreciation = max(0.0, round($opening - $closing, 2));
            $accumulated = max(0.0, round($cost - $closing, 2));

            $rows[] = [
                'year_no' => $yearIndex,
                'period_label' => $periodEnd->format('Y').' (Bln '.$monthsUpTo.')',
                'period_date' => $periodEnd,
                'opening_value' => round($opening, 2),
                'depreciation' => $depreciation,
                'accumulated' => $accumulated,
                'closing_value' => round($closing, 2),
                'is_current' => $periodEnd->year === $currentYear,
            ];

            $opening = $closing;
            if ($closing <= $salvage && $yearIndex < $totalYears) {
                break;
            }
        }

        return $rows;
    }
}
