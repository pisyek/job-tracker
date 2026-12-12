<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompany;
use App\Http\Requests\UpdateCompany;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __construct(private CompanyService $companyService) {}

    public function index(Request $request): View
    {
        $companies = $request->user()
            ->companies()
            ->withCount('jobApplications')
            ->orderBy('name')
            ->get();

        return view('companies.index', ['companies' => $companies]);
    }

    public function create(): View
    {
        return view('companies.create');
    }

    public function store(StoreCompany $request): RedirectResponse
    {
        $company = $this->companyService->create($request->user(), $request->validated());

        return redirect()
            ->route('companies.show', $company)
            ->with('status', 'Company added.');
    }

    public function show(Company $company): View
    {
        Gate::authorize('view', $company);

        $company->load('jobApplications');

        return view('companies.show', ['company' => $company]);
    }

    public function edit(Company $company): View
    {
        Gate::authorize('view', $company);

        return view('companies.edit', ['company' => $company]);
    }

    public function update(UpdateCompany $request, Company $company): RedirectResponse
    {
        $this->companyService->update($company, $request->validated());

        return redirect()
            ->route('companies.show', $company)
            ->with('status', 'Company updated.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        Gate::authorize('delete', $company);

        $this->companyService->delete($company);

        return redirect()
            ->route('companies.index')
            ->with('status', 'Company deleted.');
    }
}
