<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobApplication;
use App\Http\Requests\UpdateJobApplication;
use App\Http\Resources\JobApplicationResource;
use App\Models\JobApplication;
use App\Services\JobApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class JobApplicationController extends Controller
{
    public function __construct(private JobApplicationService $jobApplicationService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $applications = $request->user()->jobApplications()
            ->with('company')
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return JobApplicationResource::collection($applications)->toResponse($request);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreJobApplication $request): JsonResponse
    {
        $application = $this->jobApplicationService->create($request->user(), $request->validated());

        return (new JobApplicationResource($application))
            ->toResponse($request)
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, JobApplication $application): JsonResponse
    {
        Gate::authorize('view', $application);

        $application->load('company');

        return (new JobApplicationResource($application))->toResponse($request);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateJobApplication $request, JobApplication $application): JsonResponse
    {
        $application = $this->jobApplicationService->update($application, $request->validated());

        $application->load('company');

        return (new JobApplicationResource($application))->toResponse($request);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(JobApplication $application): Response
    {
        Gate::authorize('delete', $application);

        $this->jobApplicationService->delete($application);

        return response()->noContent();
    }
}
