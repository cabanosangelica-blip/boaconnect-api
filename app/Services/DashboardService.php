<?php

namespace App\Services;

use App\Constants\Roles;
use App\Enums\ComplaintStatus;
use App\Enums\DocumentRequestStatus;
use App\Enums\HighestEducationalAttainment;
use App\Enums\CivilStatus;
use App\Enums\BloodType;
use App\Enums\GovtAssistinceProgram;
use App\Models\Complaint;
use App\Models\DocumentRequest;
use App\Models\DocumentPayment;
use App\Models\Household;
use App\Models\Resident;
use App\Models\ResidentSector;
use App\Models\Sector;
use App\Models\User;
use App\Models\PrenatalRecord;
use App\Models\ChildNutritionMonitoring;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getDashboard(
        User $user,
        array $filters = []
    ): array {
        $year = (int) ($filters['year'] ?? now()->year);

        $month = isset($filters['month']) && $filters['month'] !== ''
            ? (int) $filters['month']
            : null;

        /*
        |--------------------------------------------------------------------------
        | Dashboard Scope
        |--------------------------------------------------------------------------
        */

        $isMunicipal = $user->hasAnyRole([
            Roles::SUPER_ADMIN,
            Roles::ADMINISTRATOR,
        ]);

        if ($isMunicipal) {

            // Super Administrator / Administrator
            // may optionally filter by barangay.
            $barangayId = !empty($filters['barangay_id'])
                ? (int) $filters['barangay_id']
                : null;

        } else {

            // Chairperson / Secretary / Staff
            // are always restricted to their own barangay.
            $barangayId = $user->barangay_id;
        }

        /*
        |--------------------------------------------------------------------------
        | Base Queries
        |--------------------------------------------------------------------------
        |
        | Households / Residents
        | ----------------------
        | These represent the currently recorded population/household data.
        | They are intentionally NOT filtered by year/month.
        |
        | Complaints / Documents
        | ----------------------
        | These are activity-based statistics and are filtered by the
        | selected year and optional period.
        |
        */

        $householdQuery = Household::query();

        $residentQuery = Resident::query();

        $complaintQuery = Complaint::query()
            ->whereYear(
                'complaints.created_at',
                $year
            );

        $documentQuery = DocumentRequest::query()
            ->whereYear(
                'document_requests.requested_at',
                $year
            );

        $paymentCollectionQuery = DocumentPayment::query()
            ->paid()
            ->whereYear('paid_at', $year);

        /*
        |--------------------------------------------------------------------------
        | Monthly Queries
        |--------------------------------------------------------------------------
        |
        | These are intentionally separate from the filtered activity queries.
        |
        | If the user selects "March", the summary cards show March data,
        | but the monthly chart still shows January through December for
        | the selected year.
        |
        */

        $monthlyComplaintQuery = Complaint::query()
            ->whereYear(
                'complaints.created_at',
                $year
            );

        $monthlyDocumentQuery = DocumentRequest::query()
            ->whereYear(
                'document_requests.requested_at',
                $year
            );

        /*
        |--------------------------------------------------------------------------
        | Period Filter
        |--------------------------------------------------------------------------
        */

        if ($month) {

            $complaintQuery->whereMonth(
                'complaints.created_at',
                $month
            );

            $documentQuery->whereMonth(
                'document_requests.requested_at',
                $month
            );

            $paymentCollectionQuery->whereMonth(
                'paid_at',
                $month
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Barangay Scope
        |--------------------------------------------------------------------------
        */

        if ($barangayId) {

            $householdQuery->where(
                'households.barangay_id',
                $barangayId
            );

            $residentQuery->where(
                'residents.barangay_id',
                $barangayId
            );

            $complaintQuery->where(
                'complaints.barangay_id',
                $barangayId
            );

            $documentQuery->where(
                'document_requests.barangay_id',
                $barangayId
            );

            $monthlyComplaintQuery->where(
                'complaints.barangay_id',
                $barangayId
            );

            $monthlyDocumentQuery->where(
                'document_requests.barangay_id',
                $barangayId
            );

            $paymentCollectionQuery->whereHas(
                'documentRequest',
                fn ($query) => $query->where(
                    'barangay_id',
                    $barangayId
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Return Dashboard
        |--------------------------------------------------------------------------
        */

        return [

            'scope' => [
                'type' => $barangayId
                    ? 'barangay'
                    : 'municipal',

                'barangay_id' => $barangayId,
            ],

            'filters' => [
                'year' => $year,
                'month' => $month,
                'barangay_id' => $barangayId,
            ],

            'households' =>
                $this->householdStatistics(
                    $householdQuery
                ),

            'residents' =>
                $this->residentStatistics(
                    $residentQuery,
                    $barangayId
                ),

            'complaints' =>
                $this->complaintStatistics(
                    $complaintQuery,
                    $monthlyComplaintQuery,
                    $barangayId,
                    $year,
                    $month
                ),

            'document_requests' => array_merge(
                $this->documentRequestStatistics(
                    $documentQuery,
                    $monthlyDocumentQuery
                ),
                [
                    'total_collections' => (float) $paymentCollectionQuery->sum('amount'),
                ]
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Household Statistics
    |--------------------------------------------------------------------------
    */

    protected function householdStatistics(
        $query
    ): array {

        $householdIds = (clone $query)->select('id');

        return [

            'total' => (clone $query)->count(),

            'total_families' => (clone $query)->sum('no_of_family'),

            // 'total_members' => (clone $query)->sum('no_of_hh_member'),

            'total_members' => Resident::query()
                ->whereIn('household_id', $householdIds)
                ->count(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Resident Statistics
    |--------------------------------------------------------------------------
    */

    protected function residentStatistics(
        $residentQuery,
        ?int $barangayId
    ): array {

        $totalResidents =
            (clone $residentQuery)->count();

        $currentYear = now()->year;

        $prenatalMonitoringCount = PrenatalRecord::query()
            ->whereYear('registration_date', $currentYear)
            ->when(
                $barangayId,
                fn ($query) => $query->where('barangay_id', $barangayId)
            )
            ->count();

        $childNutritionMonitoringCount = ChildNutritionMonitoring::query()
            ->where('monitoring_year', $currentYear)
            ->when(
                $barangayId,
                fn ($query) => $query->where('barangay_id', $barangayId)
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Prenatal Maternal Age Distribution
        |--------------------------------------------------------------------------
        */

        $prenatalAgeCounts = [
            'below_20' => 0,
            '20_34' => 0,
            '35_plus' => 0,
        ];

        $prenatalRecords = PrenatalRecord::query()
            ->join(
                'residents',
                'residents.id',
                '=',
                'prenatal_records.resident_id'
            )
            ->whereYear('prenatal_records.registration_date', $currentYear)
            ->whereNotNull('residents.date_of_birth')
            ->whereNotNull('prenatal_records.registration_date')
            ->when(
                $barangayId,
                fn ($query) => $query->where(
                    'prenatal_records.barangay_id',
                    $barangayId
                )
            )
            ->get([
                'residents.date_of_birth',
                'prenatal_records.registration_date',
            ]);

        foreach ($prenatalRecords as $record) {
            $age = \Carbon\Carbon::parse($record->date_of_birth)
                ->diffInYears(
                    \Carbon\Carbon::parse($record->registration_date)
                );

            if ($age < 20) {
                $prenatalAgeCounts['below_20']++;
            } elseif ($age <= 34) {
                $prenatalAgeCounts['20_34']++;
            } else {
                $prenatalAgeCounts['35_plus']++;
            }
        }

        $prenatalAgeStatistics = [
            [
                'key' => 'below_20',
                'label' => 'Below 20',
                'total' => $prenatalAgeCounts['below_20'],
            ],
            [
                'key' => '20_34',
                'label' => '20–34',
                'total' => $prenatalAgeCounts['20_34'],
            ],
            [
                'key' => '35_plus',
                'label' => '35 and above',
                'total' => $prenatalAgeCounts['35_plus'],
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Child Birthweight Distribution
        |--------------------------------------------------------------------------
        */

        $birthweightCounts = ChildNutritionMonitoring::query()
            ->where('monitoring_year', $currentYear)
            ->whereNotNull('birthweight')
            ->when(
                $barangayId,
                fn ($query) => $query->where('barangay_id', $barangayId)
            )
            ->selectRaw('
                SUM(CASE WHEN birthweight < 2.5 THEN 1 ELSE 0 END)
                    as low_birth_weight,
                SUM(CASE WHEN birthweight >= 2.5 THEN 1 ELSE 0 END)
                    as normal_birth_weight
            ')
            ->first();

        $childBirthweightStatistics = [
            [
                'key' => 'low_birth_weight',
                'label' => 'Low Birth Weight (< 2.5 kg)',
                'total' => (int) ($birthweightCounts->low_birth_weight ?? 0),
            ],
            [
                'key' => 'normal_birth_weight',
                'label' => 'Normal Birth Weight (≥ 2.5 kg)',
                'total' => (int) ($birthweightCounts->normal_birth_weight ?? 0),
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Sector Statistics
        |--------------------------------------------------------------------------
        */

        $sectorCounts = ResidentSector::query()
            ->join(
                'sectors',
                'sectors.id',
                '=',
                'resident_sectors.sector_id'
            )
            ->where('sectors.is_active', true)
            ->whereHas(
                'resident',
                function ($query) use ($barangayId) {
                    $query->when(
                        $barangayId,
                        fn ($query) => $query->where(
                            'barangay_id',
                            $barangayId
                        )
                    );
                }
            )
            ->select(
                'sectors.sector_code',
                DB::raw(
                    'COUNT(DISTINCT resident_sectors.resident_id) as total'
                )
            )
            ->groupBy('sectors.sector_code')
            ->pluck('total', 'sectors.sector_code');

        $sectorStatistics = Sector::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function ($sector) use ($sectorCounts) {
                return [
                    'sector_code' => $sector->sector_code,
                    'sector' => $sector->sector,
                    'total' => (int) ($sectorCounts[$sector->sector_code] ?? 0),
                ];
            })
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Sex Statistics
        |--------------------------------------------------------------------------
        */

        $sexCounts =
            (clone $residentQuery)

                ->whereNotNull('sex')

                ->select(
                    'sex',
                    DB::raw('COUNT(*) as total')
                )

                ->groupBy('sex')

                ->get()

                ->mapWithKeys(function ($item) {

                    $value = $item->sex;

                    if ($value instanceof \BackedEnum) {
                        $value = $value->value;
                    }

                    return [
                        strtolower((string) $value) =>
                            (int) $item->total,
                    ];

                });

        /*
        |--------------------------------------------------------------------------
        | Age Group Statistics
        |--------------------------------------------------------------------------
        */

        $ageGroups = [

            [
                'key' => '0_5',
                'label' => '0–5',
                'min' => 0,
                'max' => 5,
            ],

            [
                'key' => '6_12',
                'label' => '6–12',
                'min' => 6,
                'max' => 12,
            ],

            [
                'key' => '13_17',
                'label' => '13–17',
                'min' => 13,
                'max' => 17,
            ],

            [
                'key' => '18_24',
                'label' => '18–24',
                'min' => 18,
                'max' => 24,
            ],

            [
                'key' => '25_34',
                'label' => '25–34',
                'min' => 25,
                'max' => 34,
            ],

            [
                'key' => '35_44',
                'label' => '35–44',
                'min' => 35,
                'max' => 44,
            ],

            [
                'key' => '45_59',
                'label' => '45–59',
                'min' => 45,
                'max' => 59,
            ],

            [
                'key' => '60_plus',
                'label' => '60+',
                'min' => 60,
                'max' => null,
            ],

        ];

        $today = now()->startOfDay();

        $ageStatistics =
            collect($ageGroups)
                ->map(function ($group) use (
                    $residentQuery,
                    $today
                ) {

                    $query = clone $residentQuery;

                    /*
                    |--------------------------------------------------------------------------
                    | Maximum DOB for minimum age
                    |--------------------------------------------------------------------------
                    |
                    | Example:
                    | Age 18 today means DOB <= today - 18 years.
                    |
                    */

                    $maxDateOfBirth =
                        $today->copy()->subYears(
                            $group['min']
                        );

                    if ($group['max'] !== null) {

                        /*
                        |--------------------------------------------------------------------------
                        | Minimum DOB for maximum age
                        |--------------------------------------------------------------------------
                        |
                        | Example:
                        | Age 18–24:
                        |
                        | DOB > today - 25 years
                        | DOB <= today - 18 years
                        |
                        */

                        $minDateOfBirth =
                            $today->copy()->subYears(
                                $group['max'] + 1
                            );

                        $query
                            ->where(
                                'date_of_birth',
                                '>',
                                $minDateOfBirth
                            )
                            ->where(
                                'date_of_birth',
                                '<=',
                                $maxDateOfBirth
                            );

                    } else {

                        /*
                        |--------------------------------------------------------------------------
                        | 60+
                        |--------------------------------------------------------------------------
                        */

                        $query->where(
                            'date_of_birth',
                            '<=',
                            $maxDateOfBirth
                        );
                    }

                    return [
                        'key' => $group['key'],
                        'label' => $group['label'],
                        'total' => (int) $query->count(),
                    ];
                })
                ->values();

        /*
        |--------------------------------------------------------------------------
        | Educational Attainment
        |--------------------------------------------------------------------------
        */

        $educationalAttainment =
            collect(HighestEducationalAttainment::cases())
                ->map(function (
                    HighestEducationalAttainment $attainment
                ) use ($residentQuery) {

                    $total =
                        (clone $residentQuery)
                            ->where(
                                'highest_educ_attainment',
                                $attainment->value
                            )
                            ->count();

                    return [
                        'value' => $attainment->value,
                        'label' => $attainment->label(),
                        'total' => (int) $total,
                    ];
                })
                ->values();

        /*
        |--------------------------------------------------------------------------
        | Civil Status Distribution
        |--------------------------------------------------------------------------
        */

        $civilStatusCounts = (clone $residentQuery)
            ->selectRaw("
                CASE
                    WHEN civil_status IS NULL OR TRIM(civil_status) = ''
                        THEN 'not_specified'
                    ELSE civil_status
                END as status,
                COUNT(*) as total
            ")
            ->groupBy('status')
            ->pluck('total', 'status');

        $civilStatuses = collect(CivilStatus::cases())
            ->map(fn (CivilStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
                'total' => (int) ($civilStatusCounts[$status->value] ?? 0),
            ])
            ->push([
                'value' => 'not_specified',
                'label' => 'Not Specified',
                'total' => (int) ($civilStatusCounts['not_specified'] ?? 0),
            ])
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Blood Type Distribution
        |--------------------------------------------------------------------------
        */

        $bloodTypeCounts = (clone $residentQuery)
            ->selectRaw("
                CASE
                    WHEN blood_type IS NULL OR TRIM(blood_type) = ''
                        THEN 'not_specified'
                    ELSE blood_type
                END as blood_type,
                COUNT(*) as total
            ")
            ->groupBy('blood_type')
            ->pluck('total', 'blood_type');

        $bloodTypes = collect(BloodType::cases())
            ->map(fn (BloodType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
                'total' => (int) ($bloodTypeCounts[$type->value] ?? 0),
            ])
            ->push([
                'value' => 'not_specified',
                'label' => 'Not Specified',
                'total' => (int) ($bloodTypeCounts['not_specified'] ?? 0),
            ])
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Voter Information
        |--------------------------------------------------------------------------
        */

        $voterCounts = (clone $residentQuery)
            ->selectRaw("
                CASE
                    WHEN registered_voter = 1 THEN 'registered'
                    ELSE 'not_registered'
                END as voter_status,
                COUNT(*) as total
            ")
            ->groupBy('voter_status')
            ->pluck('total', 'voter_status');

        $voterInformation = [
            [
                'key' => 'registered',
                'label' => 'Registered',
                'total' => (int) ($voterCounts['registered'] ?? 0),
            ],
            [
                'key' => 'not_registered',
                'label' => 'Non-registered',
                'total' => (int) ($voterCounts['not_registered'] ?? 0),
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Government Assistance Distribution
        |--------------------------------------------------------------------------
        */

        $governmentAssistanceCounts = (clone $residentQuery)
            ->selectRaw("
                CASE
                    WHEN govt_asst_progam IS NULL OR TRIM(govt_asst_progam) = ''
                        THEN 'not_specified'
                    ELSE govt_asst_progam
                END as program,
                COUNT(*) as total
            ")
            ->groupBy('program')
            ->pluck('total', 'program');

        $governmentAssistance = collect(GovtAssistinceProgram::cases())
            ->map(fn (GovtAssistinceProgram $program) => [
                'value' => $program->value,
                'label' => $program->label(),
                'total' => (int) ($governmentAssistanceCounts[$program->value] ?? 0),
            ])
            ->push([
                'value' => 'not_specified',
                'label' => 'Not Specified',
                'total' => (int) ($governmentAssistanceCounts['not_specified'] ?? 0),
            ])
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Ethnicity Distribution
        |--------------------------------------------------------------------------
        */

        $ethnicities =
            (clone $residentQuery)

                ->whereNotNull('ethnicity_id')

                ->join(
                    'ethnicities',
                    'ethnicities.id',
                    '=',
                    'residents.ethnicity_id'
                )

                ->select(
                    'ethnicities.id',
                    'ethnicities.ethnicity',
                    DB::raw('COUNT(*) as total')
                )

                ->groupBy(
                    'ethnicities.id',
                    'ethnicities.ethnicity'
                )

                ->orderByDesc('total')
                ->orderBy('ethnicities.ethnicity')

                ->get()

                ->map(function ($item) {

                    return [
                        'id' => $item->id,
                        'name' => $item->ethnicity,
                        'total' => (int) $item->total,
                    ];

                })

                ->values();

        /*
        |--------------------------------------------------------------------------
        | Return
        |--------------------------------------------------------------------------
        */

        return [

            'total' => $totalResidents,

            'sex' => [

                'male' =>
                    (int) (
                        $sexCounts['male'] ?? 0
                    ),

                'female' =>
                    (int) (
                        $sexCounts['female'] ?? 0
                    ),

            ],

            'age_groups' => $ageStatistics,
            'sectors' => $sectorStatistics,
            'educational_attainment' => $educationalAttainment,
            'ethnicities' => $ethnicities,
            'prenatal_monitoring' => $prenatalMonitoringCount,
            'prenatal_age_groups' => $prenatalAgeStatistics,
            'child_nutrition_monitoring' => $childNutritionMonitoringCount,
            'child_birthweight_groups' => $childBirthweightStatistics,
            'civil_statuses' => $civilStatuses,
            'blood_types' => $bloodTypes,
            'voter_information' => $voterInformation,
            'government_assistance' => $governmentAssistance,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Complaint Statistics
    |--------------------------------------------------------------------------
    */

    protected function complaintStatistics(
        $query,
        $monthlyQuery,
        ?int $barangayId,
        int $year,
        ?int $month
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Summary Statistics
        |--------------------------------------------------------------------------
        */

        $total =
            (clone $query)->count();

        $resolved =
            (clone $query)
                ->where(
                    'status',
                    ComplaintStatus::RESOLVED
                )
                ->count();

        $closed =
            (clone $query)
                ->where(
                    'status',
                    ComplaintStatus::CLOSED
                )
                ->count();

        $unresolved =
            (clone $query)
                ->whereNotIn(
                    'status',
                    [
                        ComplaintStatus::RESOLVED,
                        ComplaintStatus::CLOSED,
                        ComplaintStatus::REJECTED,
                        ComplaintStatus::CANCELLED,
                    ]
                )
                ->count();

        /*
        |--------------------------------------------------------------------------
        | By Status
        |--------------------------------------------------------------------------
        */

        $byStatus =
            (clone $query)

                ->select(
                    'status',
                    DB::raw('COUNT(*) as total')
                )

                ->groupBy('status')

                ->get()

                ->map(function ($item) {

                    $status =
                        $item->status;

                    return [

                        'status' =>
                            $status instanceof \BackedEnum
                                ? $status->value
                                : $status,

                        'label' =>
                            $status instanceof \BackedEnum
                                && method_exists(
                                    $status,
                                    'label'
                                )
                                ? $status->label()
                                : $status,

                        'total' =>
                            (int) $item->total,

                    ];

                })

                ->values();

        /*
        |--------------------------------------------------------------------------
        | By Complaint Type
        |--------------------------------------------------------------------------
        */

        $byType =
            DB::table('complaint_types')
                ->leftJoin(
                    'complaints',
                    function ($join) use (
                        $barangayId,
                        $year,
                        $month
                    ) {

                        $join->on(
                            'complaint_types.id',
                            '=',
                            'complaints.complaint_type_id'
                        );

                        $join->whereNull(
                            'complaints.deleted_at'
                        );

                        $join->whereYear(
                            'complaints.created_at',
                            $year
                        );

                        if ($month) {
                            $join->whereMonth(
                                'complaints.created_at',
                                $month
                            );
                        }

                        if ($barangayId) {
                            $join->where(
                                'complaints.barangay_id',
                                $barangayId
                            );
                        }
                    }
                )
                ->select(
                    'complaint_types.id',
                    'complaint_types.name',
                    DB::raw(
                        'COUNT(complaints.id) as total'
                    )
                )
                ->groupBy(
                    'complaint_types.id',
                    'complaint_types.name'
                )
                ->orderByDesc('total')
                ->orderBy('complaint_types.name')
                ->get()
                ->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'total' => (int) $item->total,
                ])
                ->values();

        /*
        |--------------------------------------------------------------------------
        | Monthly Statistics
        |--------------------------------------------------------------------------
        */

        $monthly = collect(range(1, 12))

            ->map(function ($month) use ($monthlyQuery) {

                $total =
                    (clone $monthlyQuery)
                        ->whereMonth(
                            'complaints.created_at',
                            $month
                        )
                        ->count();

                return [

                    'month' =>
                        $month,

                    'label' =>
                        Carbon::create()
                            ->month($month)
                            ->format('F'),

                    'total' =>
                        $total,

                ];
            })

            ->values();

        /*
        |--------------------------------------------------------------------------
        | Return
        |--------------------------------------------------------------------------
        */

        return [

            'total' =>
                $total,

            'resolved' =>
                $resolved,

            'closed' =>
                $closed,

            'unresolved' =>
                $unresolved,

            'resolution_rate' =>
                $total > 0

                    ? round(
                        (($resolved + $closed) / $total) * 100,
                        2
                    )

                    : 0,

            'by_status' =>
                $byStatus,

            'by_type' =>
                $byType,

            'monthly' =>
                $monthly,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Document Request Statistics
    |--------------------------------------------------------------------------
    */

    protected function documentRequestStatistics(
        $query,
        $monthlyQuery
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Total
        |--------------------------------------------------------------------------
        */

        $total =
            (clone $query)->count();

        /*
        |--------------------------------------------------------------------------
        | Status Statistics
        |--------------------------------------------------------------------------
        */

        $statuses = [];

        foreach (
            DocumentRequestStatus::cases()
            as $status
        ) {

            $statuses[$status->value] = [

                'label' =>
                    $status->label(),

                'total' =>
                    (clone $query)
                        ->where(
                            'status',
                            $status
                        )
                        ->count(),

            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Most Requested Documents
        |--------------------------------------------------------------------------
        */

        $byDocumentType =
            (clone $query)

                ->join(
                    'document_types',
                    'document_types.id',
                    '=',
                    'document_requests.document_type_id'
                )

                ->select(
                    'document_types.id',
                    'document_types.name',
                    DB::raw('COUNT(*) as total')
                )

                ->groupBy(
                    'document_types.id',
                    'document_types.name'
                )

                ->orderByDesc('total')

                ->get()

                ->map(fn ($item) => [

                    'id' =>
                        $item->id,

                    'name' =>
                        $item->name,

                    'total' =>
                        (int) $item->total,

                ])

                ->values();

        /*
        |--------------------------------------------------------------------------
        | Document Requests by Barangay
        |--------------------------------------------------------------------------
        */

        $byBarangay =
            (clone $query)

                ->join(
                    'barangays',
                    'barangays.id',
                    '=',
                    'document_requests.barangay_id'
                )

                ->select(
                    'barangays.id',
                    'barangays.barangay',
                    DB::raw('COUNT(*) as total')
                )

                ->groupBy(
                    'barangays.id',
                    'barangays.barangay'
                )

                ->orderByDesc('total')

                ->get()

                ->map(fn ($item) => [

                    'id' =>
                        $item->id,

                    'name' =>
                        $item->barangay,

                    'total' =>
                        (int) $item->total,

                ])

                ->values();

        /*
        |--------------------------------------------------------------------------
        | Monthly Statistics
        |--------------------------------------------------------------------------
        */

        $monthly = collect(range(1, 12))

            ->map(function ($month) use ($monthlyQuery) {

                $total =
                    (clone $monthlyQuery)
                        ->whereMonth(
                            'document_requests.requested_at',
                            $month
                        )
                        ->count();

                return [

                    'month' =>
                        $month,

                    'label' =>
                        Carbon::create()
                            ->month($month)
                            ->format('F'),

                    'total' =>
                        $total,

                ];
            })

            ->values();

        /*
        |--------------------------------------------------------------------------
        | Return
        |--------------------------------------------------------------------------
        */

        return [

            'total' =>
                $total,

            'statuses' =>
                $statuses,

            'by_document_type' =>
                $byDocumentType,

            'by_barangay' =>
                $byBarangay,

            'monthly' =>
                $monthly,

        ];
    }
}