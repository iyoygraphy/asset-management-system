<?php

namespace App\Imports;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetEvent;
use App\Models\AssetStatus;
use App\Models\Branch;
use App\Models\Employee;
use App\Services\AssetTagService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AssetsImport implements ToCollection, WithHeadingRow
{
    public array $errors = [];

    public int $created = 0;

    public function collection(Collection $rows): void
    {
        $user = auth()->user();

        foreach ($rows as $index => $row) {
            try {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '' && empty($row['category_code'])) {
                    continue;
                }

                $category = AssetCategory::where('code', trim((string) ($row['category_code'] ?? '')))->first();
                $branch = filled($row['branch_code'] ?? null)
                    ? Branch::where('code', trim((string) $row['branch_code']))->first()
                    : $user->branch;

                if (! $branch && filled($row['branch_code'] ?? null)) {
                    throw new \RuntimeException('Kode cabang "'.$row['branch_code'].'" tidak ditemukan.');
                }

                $statusKey = trim((string) ($row['status_key'] ?? 'available')) ?: 'available';
                $status = AssetStatus::where('key', $statusKey)->first();

                if ($name === '' || ! $category || ! $status) {
                    throw new \RuntimeException('Kolom name, category_code valid, dan status_key valid wajib diisi.');
                }

                if (! $user->hasRole('Super Admin')) {
                    if ($user->branch_id && (int) $branch?->id !== (int) $user->branch_id) {
                        throw new \RuntimeException('Baris berada di luar scope cabang Anda.');
                    }
                    $allowed = $user->assetCategoryScopes()->pluck('asset_categories.id');
                    if ($allowed->isNotEmpty() && ! $allowed->contains($category->id)) {
                        throw new \RuntimeException('Kategori berada di luar scope akses Anda.');
                    }
                }

                $employee = filled($row['employee_no'] ?? null)
                    ? Employee::where('employee_no', trim((string) $row['employee_no']))->first()
                    : null;

                $tag = trim((string) ($row['asset_tag'] ?? '')) ?: app(AssetTagService::class)->next($branch, $category);

                $asset = Asset::create([
                    'asset_tag' => $tag,
                    'name' => $name,
                    'serial_number' => filled($row['serial_number'] ?? null) ? trim((string) $row['serial_number']) : null,
                    'barcode' => filled($row['barcode'] ?? null) ? trim((string) $row['barcode']) : $tag,
                    'category_id' => $category->id,
                    'status_id' => $status->id,
                    'branch_id' => $branch?->id,
                    'employee_id' => $employee?->id,
                    'invoice_number' => filled($row['invoice_number'] ?? null) ? trim((string) $row['invoice_number']) : null,
                    'purchase_date' => filled($row['purchase_date'] ?? null) ? $row['purchase_date'] : null,
                    'purchase_cost' => (float) ($row['purchase_cost'] ?? 0),
                    'warranty_until' => filled($row['warranty_until'] ?? null) ? $row['warranty_until'] : null,
                    'created_by' => $user->id,
                ]);

                AssetEvent::create([
                    'asset_id' => $asset->id,
                    'user_id' => $user->id,
                    'event_type' => 'imported',
                    'summary' => 'Aset diimpor massal ('.$asset->asset_tag.')',
                ]);

                $this->created++;
            } catch (\Throwable $exception) {
                $this->errors[] = [
                    'row' => $index + 2,
                    'message' => $exception->getMessage(),
                ];
            }
        }
    }
}
