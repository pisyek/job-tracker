<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateJobApplication extends StoreJobApplication
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('application'));

        return true;
    }
}
