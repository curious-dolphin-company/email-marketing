<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Campaign;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    public string $search = '';

    public function applySearch(): void
    {
        // Reset pagination when search changes
        $this->resetPage();
    }

    public function getCampaignsProperty()
    {
        return Campaign::where('user_id', Auth::id())
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('subject', 'like', '%' . $this->search . '%')
                      ->orWhere('body', 'like', '%' . $this->search . '%');
                });
            })
            ->latest()
            ->paginate(10);
    }

    public function clearSearch(): void
    {
        $this->search = '';
    }

    public function delete(int $id): void
    {
        Campaign::where('id', $id)
            ->where('user_id', Auth::id())
            ->delete();

        session()->flash('success', 'Campaign deleted successfully.');
    }

};
?>

<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-blue-grey">{{ __('Manage your email campaigns.') }}</p>

        <div class="flex flex-wrap items-center gap-2">
        <form wire:submit="applySearch" class="flex w-full items-center gap-2 sm:w-auto">
            <x-input.text
                type="text"
                wire:model.defer="search"
                placeholder="Search campaigns..."
                class="w-full sm:w-64"
            />

            <x-button.primary>
                    {{ __('Search') }}
            </x-button.primary>
            @if ($search)
                <x-button.secondary
                    wire:click="clearSearch"
                >
                        {{ __('Clear') }}
                </x-button.secondary>
            @endif
        </form>


        <x-button.primary href="{{ route('campaigns.create') }}">
            {{ __('New Campaign') }}
        </x-button.primary>
        </div>
    </div>

    @if (session('success'))
        <x-message severity="success" class="mb-4">
            {{ session('success') }}
        </x-message>
    @endif

    <table class="w-full border-collapse">
        <thead>
        <tr class="border-b border-aqua-pale text-left font-heading text-xs font-semibold uppercase tracking-wide text-blue-grey">
            <th class="py-3 pe-3">Name</th>
            <th class="py-3 pe-3">Status</th>
            <th class="py-3 pe-3">Scheduled At</th>
            <th class="py-3"><span class="sr-only">Actions</span></th>
        </tr>
        </thead>

        <tbody>
        @forelse ($this->campaigns as $campaign)
            <tr class="border-b border-aqua-pale transition-colors hover:bg-mist">
                <td class="py-3 pe-3">
                    <a href="{{ route('campaigns.edit', $campaign->id) }}"
                       class="text-navy underline decoration-aqua decoration-2 underline-offset-4 hover:decoration-navy">
                       {{ $campaign->name }}
                    </a>
                </td>

                <td>
                    <x-status-badge :status="$campaign->status" >
                        {{ ucfirst($campaign->status) }}
                    </x-status-badge>
                </td>

                <td class="py-3 pe-3">
                    @if($campaign->scheduled_at)
                        {{ $campaign->scheduled_at }} 
                        ({{ $campaign->scheduled_at->diffForHumans(now(), ['parts' => 2]) }})
                    @endif
                </td>

                <td class="py-3 text-right whitespace-nowrap space-x-1 [&>button]:rounded-md [&>button]:px-2 [&>button]:py-1 [&>button]:font-medium [&>button]:hover:bg-mist">

                    <button
                        wire:click="delete({{ $campaign->id }})"
                        wire:confirm="Are you sure?"
                        class="text-red-700">
                        Delete
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="py-8 text-center text-blue-grey">
                    No campaigns yet.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="mt-4">
        {{ $this->campaigns->links() }}
    </div>
</div>
