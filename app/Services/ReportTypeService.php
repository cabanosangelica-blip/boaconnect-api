<?php

namespace App\Services;

use App\Models\ReportType;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReportTypeService
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        return ReportType::query()
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(
                        'report_type',
                        'like',
                        "%{$search}%"
                    );
                }
            )
            ->orderBy(
                $filters['sort'] ?? 'report_type',
                $filters['direction'] ?? 'asc'
            )
            ->paginate(
                $filters['per_page'] ?? 10
            );
    }

    public function store(array $data): ReportType
    {
        return ReportType::create($data);
    }

    public function update(ReportType $reportType, array $data): ReportType
    {
        $reportType->update($data);

        return $reportType->refresh();
    }

    public function destroy(ReportType $reportType): void
    {
        $reportType->delete();
    }
}
