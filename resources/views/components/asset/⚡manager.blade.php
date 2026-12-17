<?php

use App\Models\Asset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component
{
    use WithFileUploads, WithPagination;

    protected string $paginationTheme = 'tailwind';

    public $upload = null;

    public string $altText = '';

    public string $search = '';

    protected function rules(): array
    {
        return [
            'upload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'altText' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function uploadAsset(): void
    {
        $this->validate();

        $user = Auth::user();
        $extension = $this->upload->extension();
        $filename = Str::uuid() . '.' . $extension;
        $directory = 'assets/' . $user->public_id;
        $path = $this->upload->storeAs($directory, $filename, 'public');

        if (! $path) {
            $this->addError('upload', 'The image could not be stored. Please try again.');
            return;
        }

        try {
            $dimensions = getimagesize($this->upload->getRealPath());

            Asset::create([
                'user_id' => $user->id,
                'disk' => 'public',
                'path' => $path,
                'original_name' => mb_substr($this->upload->getClientOriginalName(), 0, 255),
                'mime_type' => $this->upload->getMimeType() ?: 'application/octet-stream',
                'size' => $this->upload->getSize(),
                'width' => $dimensions[0] ?? null,
                'height' => $dimensions[1] ?? null,
                'alt_text' => $this->altText ?: null,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        $this->reset(['upload', 'altText']);
        $this->resetPage();
        session()->flash('asset_status', 'Image uploaded successfully.');
    }

    public function delete(int $id): void
    {
        $asset = Asset::where('user_id', Auth::id())->findOrFail($id);
        $disk = Storage::disk($asset->disk);

        if ($disk->exists($asset->path) && ! $disk->delete($asset->path)) {
            session()->flash('asset_error', 'The image could not be deleted. Please try again.');
            return;
        }

        $asset->delete();
        session()->flash('asset_status', 'Image deleted. Any newsletter using it will no longer display it.');
    }

    public function getAssetsProperty()
    {
        return Asset::where('user_id', Auth::id())
            ->when($this->search, fn ($query) => $query->where('original_name', 'like', '%' . $this->search . '%'))
            ->latest()
            ->paginate(12);
    }
};
?>

<div>
    @php($assets = $this->assets)

    @if (session('asset_status'))
        <div role="status" class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('asset_status') }}</div>
    @endif
    @if (session('asset_error'))
        <div role="alert" class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-800">{{ session('asset_error') }}</div>
    @endif

    <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">Upload an image</h3>
        <p class="mt-1 text-sm text-gray-600">JPG, PNG, WebP, or GIF. Maximum file size: 10 MB.</p>

        <form wire:submit="uploadAsset" class="mt-4 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div>
                <label for="asset-upload" class="block text-sm font-medium text-gray-700">Choose image</label>
                <input id="asset-upload" type="file" wire:model="upload" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif"
                    class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-medium">
                @error('upload') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                <div wire:loading wire:target="upload" class="mt-1 text-sm text-gray-500">Uploading file…</div>
            </div>
            <div>
                <label for="asset-alt-text" class="block text-sm font-medium text-gray-700">Alt text <span class="font-normal text-gray-500">(optional)</span></label>
                <input id="asset-alt-text" type="text" wire:model="altText" maxlength="255" placeholder="Describe the image"
                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('altText') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="upload,uploadAsset"
                class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-50">
                Save image
            </button>
        </form>
    </section>

    <section class="mt-8">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Your assets</h3>
                <p class="text-sm text-gray-600">Image links are public so recipients’ email apps can load them.</p>
            </div>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search filenames"
                aria-label="Search asset filenames"
                class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-64">
        </div>

        @if ($assets->count())
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($assets as $asset)
                    <article wire:key="asset-{{ $asset->id }}" class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-200">
                        <div class="flex h-44 items-center justify-center bg-gray-50 p-3">
                            <img src="{{ $asset->url }}" alt="{{ $asset->alt_text ?? '' }}" class="max-h-full max-w-full object-contain">
                        </div>
                        <div class="space-y-3 p-4">
                            <div>
                                <h4 class="truncate text-sm font-semibold text-gray-900" title="{{ $asset->original_name }}">{{ $asset->original_name }}</h4>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ number_format($asset->size / 1024, 1) }} KB
                                    @if ($asset->width && $asset->height) · {{ $asset->width }} × {{ $asset->height }} px @endif
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <input type="text" readonly value="{{ $asset->url }}" aria-label="Public URL for {{ $asset->original_name }}"
                                    onclick="this.select()" class="min-w-0 flex-1 rounded-md border-gray-300 bg-gray-50 text-xs text-gray-600">
                                <button type="button" x-data="{ copied: false }"
                                    x-on:click="navigator.clipboard.writeText($el.dataset.url).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
                                    data-url="{{ $asset->url }}" :aria-label="copied ? 'Copied image URL' : 'Copy image URL'"
                                    class="rounded-md border border-gray-300 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                    <span x-text="copied ? 'Copied' : 'Copy URL'"></span>
                                </button>
                            </div>
                            <button type="button" wire:click="delete({{ $asset->id }})"
                                wire:confirm="Delete this image? Newsletters using it will no longer display it."
                                class="text-sm font-medium text-red-700 hover:text-red-800">Delete image</button>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-6">{{ $assets->links() }}</div>
        @else
            <div class="rounded-lg border border-dashed border-gray-300 bg-white px-6 py-12 text-center text-sm text-gray-600">
                {{ $search ? 'No images match that filename.' : 'No images yet. Upload your first image above.' }}
            </div>
        @endif
    </section>
</div>
