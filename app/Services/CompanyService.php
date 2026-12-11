<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;

class CompanyService
{
    /**
     * Create a company owned by the given user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Company
    {
        return $user->companies()->create($data);
    }

    /**
     * Update the given company.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Company $company, array $data): Company
    {
        $company->update($data);

        return $company;
    }

    /**
     * Delete the given company. Related applications are removed by the
     * database's cascade-on-delete constraint.
     */
    public function delete(Company $company): void
    {
        $company->delete();
    }
}
