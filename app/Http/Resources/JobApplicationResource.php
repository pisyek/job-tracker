<?php

namespace App\Http\Resources;

use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin JobApplication
 */
class JobApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'application_id' => $this->id,
            'role_title' => $this->role_title,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'applied_on' => $this->applied_on?->format('Y-m-d'),
            'notes' => $this->notes,
            'company' => CompanyResource::make($this->whenLoaded('company')),
        ];
    }
}
