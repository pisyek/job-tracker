<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompany;
use App\Http\Requests\UpdateCompany;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    public function __construct(private CompanyService $companyService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $companies = $request->user()->companies()->get();

        return CompanyResource::collection($companies)->toResponse($request);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCompany $request): JsonResponse
    {
        $company = $this->companyService->create($request->user(), $request->validated());

        return (new CompanyResource($company))
            ->toResponse($request)
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Company $company): JsonResponse
    {
        Gate::authorize('view', $company);

        return (new CompanyResource($company))->toResponse($request);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCompany $request, Company $company): JsonResponse
    {
        $company = $this->companyService->update($company, $request->validated());

        return (new CompanyResource($company))->toResponse($request);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Company $company): Response
    {
        Gate::authorize('delete', $company);

        $this->companyService->delete($company);

        return response()->noContent();
    }
}
