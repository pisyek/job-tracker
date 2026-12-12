@extends('layouts.app')

@section('title', 'Edit company')

@section('content')
    <flux:heading size="xl">{{ __('Edit company') }}</flux:heading>
    <flux:subheading class="mt-1">{{ __('Update the details of this company.') }}</flux:subheading>

    <flux:card class="mt-6 max-w-xl p-6">
        <form method="POST" action="{{ route('companies.update', $company) }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')

            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name', $company->name)"
                type="text"
                :placeholder="__('e.g. Acme Sdn Bhd')"
            />

            <flux:input
                name="website"
                :label="__('Website')"
                :value="old('website', $company->website)"
                type="url"
                placeholder="https://example.com"
            />

            <flux:input
                name="location"
                :label="__('Location')"
                :value="old('location', $company->location)"
                type="text"
                :placeholder="__('e.g. Kuala Lumpur')"
            />

            <div class="flex items-center justify-end gap-3">
                <flux:button variant="ghost" :href="route('companies.show', $company)">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save changes') }}</flux:button>
            </div>
        </form>
    </flux:card>
@endsection
