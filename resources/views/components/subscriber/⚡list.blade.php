<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Subscriber;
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

    public function getSubscribersProperty()
    {
        return Subscriber::where('user_id', Auth::id())
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%');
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
        Subscriber::where('id', $id)
            ->where('user_id', Auth::id())
            ->delete();

        session()->flash('success', 'Subscriber deleted successfully.');
    }

    public function unsubscribe(int $id): void
    {
        Subscriber::where('id', $id)
            ->where('user_id', Auth::id())
            ->update(['status' => Subscriber::STATUS_UNSUBSCRIBED]);

        session()->flash('success', 'Subscriber unsubscribe successfully.');
    }

};
?>

<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-blue-grey">{{ __('Manage your subscribers.') }}</p>

        <div class="flex flex-wrap items-center gap-2">
        <form wire:submit="applySearch" class="flex w-full items-center gap-2 sm:w-auto">
            <x-input.text
                type="text"
                wire:model.defer="search"
                placeholder="Search subscribers..."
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

        <x-button.primary
            href="{{ route('subscribers.create') }}"
        >
                {{ __('New Subscriber') }}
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
            <th class="py-3 pe-3">Email</th>
            <th class="py-3 pe-3">Status</th>
            <th class="py-3"><span class="sr-only">Actions</span></th>
        </tr>
        </thead>

        <tbody>
        @forelse ($this->subscribers as $subscriber)
            <tr class="border-b border-aqua-pale transition-colors hover:bg-mist">
                <td class="py-3 pe-3">
                    <a href="{{ route('subscribers.edit', $subscriber->id) }}" class="text-navy underline decoration-aqua decoration-2 underline-offset-4 hover:decoration-navy">
                        {{ empty($subscriber->name) ? '[Empty Name]' : $subscriber->name }}
                    </a>
                </td>

                <td class="py-3 pe-3">{{ $subscriber->email }}</td>

                <td>
                    <x-status-badge :status="$subscriber->status" >
                        {{ ucfirst($subscriber->status) }}
                    </x-status-badge>
                </td>

                <td class="py-3 text-right whitespace-nowrap space-x-1 [&>button]:rounded-md [&>button]:px-2 [&>button]:py-1 [&>button]:font-medium [&>button]:hover:bg-mist">
                    @if ($subscriber->isActive())
                        <button
                            wire:click="unsubscribe({{ $subscriber->id }})"
                            wire:confirm="Are you sure?"
                            class="text-amber-700 hover:text-amber-800">
                            Unsubscribe
                        </button>
                    @else
                    @endif
                    <button
                        wire:click="delete({{ $subscriber->id }})"
                        wire:confirm="Are you sure?"
                        class="text-red-700">
                        Delete
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="py-8 text-center text-blue-grey">
                    No subscribers yet.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="mt-4">
        {{ $this->subscribers->links() }}
    </div>
</div>
