<?php

namespace App\Exports;

use App\Models\Asset;
use App\Models\User;
use App\Services\AssetScopeService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AssetsExport implements FromCollection, WithHeadings
{
    public function __construct(private ?User $user = null, private array $filters = []) {}

    public function collection(): Collection
    {
        $query = app(AssetScopeService::class)->apply(
            Asset::with(['category', 'status', 'branch', 'department', 'room', 'employee', 'maintenanceTickets']),
            $this->user
        );

        foreach (['branch_id', 'department_id', 'category_id', 'status_id'] as $field) {
            if (! empty($this->filters[$field])) {
                $query->where($field, (int) $this->filters[$field]);
            }
        }

        return $query->orderBy('asset_tag')->get()->map(fn (Asset $asset) => [
            $asset->asset_tag,
            $asset->name,
            $asset->serial_number,
            $asset->category?->name,
            $asset->status?->name,
            $asset->branch?->name,
            $asset->department?->name,
            $asset->room?->name,
            $asset->employee?->name,
            $asset->purchase_date?->format('Y-m-d'),
            (float) $asset->purchase_cost,
            $asset->accumulatedDepreciation(),
            $asset->bookValue(),
            $asset->totalMaintenanceCost(),
            $asset->totalCostOfOwnership(),
            $asset->warranty_until?->format('Y-m-d'),
        ]);
    }

    public function headings(): array
    {
        return [
            'Asset Tag', 'Asset Name', 'Serial Number', 'Category', 'Status',
            'Branch', 'Department', 'Room', 'Holder', 'Purchase Date',
            'Purchase Cost', 'Accumulated Depreciation', 'Current Book Value',
            'Maintenance Cost', 'Total Cost of Ownership (TCO)', 'Warranty Until',
        ];
    }
}
