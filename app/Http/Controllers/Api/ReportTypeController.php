<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportType\ReportTypeIndexRequest;
use App\Http\Requests\ReportType\StoreReportTypeRequest;
use App\Http\Requests\ReportType\UpdateReportTypeRequest;
use App\Http\Resources\ReportTypeResource;
use App\Models\ReportType;
use App\Services\ReportTypeService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ReportTypeController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected ReportTypeService $service
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(ReportTypeIndexRequest $request)
    {
        $reportTypes = $this->service->paginate(
            $request->validated()
        );

        return $this->paginated(
            $reportTypes,
            ReportTypeResource::collection($reportTypes),
            'Report Types retrieved successfully.'

        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreReportTypeRequest $reportType)
    {
        $ethnicity = $this->service->store(

            $reportType->validated()

        );

        return $this->success(

            new ReportTypeResource($reportType),

            'Report Type created successfully.'

        );
    }

    /**
     * Display the specified resource.
     */
    public function show(ReportType $reportType)
    {
        return $this->success(

            new ReportTypeResource(

                $this->service->show($reportType)

            )

        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateReportTypeRequest $request, ReportType $reportType)
    {
        $reportType = $this->service->update(

            $reportType,

            $request->validated()

        );

        return $this->success(

            new ReportTypeResource($reportType),

            'Report Type updated successfully.'

        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ReportType $reportType)
    {
        $this->service->destroy($reportType);

        return $this->success(

            [],

            'Report Type deleted successfully.'

        );
    }
}
