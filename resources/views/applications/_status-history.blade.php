<flux:card class="mt-4 p-6">
    <flux:heading size="lg">{{ __('Status history') }}</flux:heading>

    @if ($application->statusChanges->isEmpty())
        <flux:text class="mt-3">{{ __('No status changes recorded yet.') }}</flux:text>
    @else
        <ul class="mt-4 flex flex-col gap-4">
            @foreach ($application->statusChanges as $change)
                <li class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    @if ($change->from_status === null)
                        <flux:text inline>{{ __('Added as') }}</flux:text>
                        <x-status-badge :status="$change->to_status" />
                    @else
                        <x-status-badge :status="$change->from_status" />
                        <flux:text inline>→</flux:text>
                        <x-status-badge :status="$change->to_status" />
                    @endif

                    <flux:text inline class="ms-auto">{{ $change->created_at?->format('j M Y') }}</flux:text>

                    @if ($change->note)
                        <flux:text class="w-full">{{ $change->note }}</flux:text>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</flux:card>
