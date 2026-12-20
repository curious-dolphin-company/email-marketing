<?php

use App\Models\Asset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component
{
    use WithFileUploads, WithPagination;

    protected string $paginationTheme = 'tailwind';

    public array $uploads = [];

    public array $altTexts = [];

    public string $search = '';

    protected function rules(): array
    {
        return [
            'uploads' => ['required', 'array', 'min:1', 'max:10'],
            'uploads.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'altTexts' => ['nullable', 'array', 'max:10'],
            'altTexts.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function uploadAsset(): void
    {
        $validated = $this->validate();
        $user = Auth::user();
        $storedPaths = [];
        $assetRecords = [];

        $directory = 'assets/' . $user->public_id;

        try {
            foreach ($validated['uploads'] as $index => $upload) {
                $filename = Str::uuid() . '.' . $upload->extension();
                $path = $upload->storeAs($directory, $filename, 'public');

                if (! $path) {
                    throw new \RuntimeException('The image could not be stored.');
                }

                $storedPaths[] = $path;
                $dimensions = getimagesize($upload->getRealPath());

                $assetRecords[] = [
                    'user_id' => $user->id,
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => mb_substr($upload->getClientOriginalName(), 0, 255),
                    'mime_type' => $upload->getMimeType() ?: 'application/octet-stream',
                    'size' => $upload->getSize(),
                    'width' => $dimensions[0] ?? null,
                    'height' => $dimensions[1] ?? null,
                    'alt_text' => ($validated['altTexts'][$index] ?? '') ?: null,
                ];
            }

            DB::transaction(function () use ($assetRecords): void {
                foreach ($assetRecords as $assetRecord) {
                    Asset::create($assetRecord);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            report($exception);
            $this->addError('uploads', 'The images could not be saved. Please try again.');
            return;
        }

        $uploadedCount = count($validated['uploads']);
        $this->reset(['uploads', 'altTexts']);
        $this->resetPage();
        session()->flash('asset_status', $uploadedCount . ' image' . ($uploadedCount === 1 ? '' : 's') . ' uploaded successfully.');
    }

    public function removeSelectedUpload(int $index): void
    {
        $upload = $this->uploads[$index] ?? null;

        if ($upload instanceof TemporaryUploadedFile) {
            $upload->delete();
        }

        unset($this->uploads[$index], $this->altTexts[$index]);
        $this->uploads = array_values($this->uploads);
        $this->altTexts = array_values($this->altTexts);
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
        <div role="status" class="mb-4 rounded-md bg-aqua-pale p-3 text-sm text-navy">{{ session('asset_status') }}</div>
    @endif
    @if (session('asset_error'))
        <div role="alert" class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-800">{{ session('asset_error') }}</div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow-card ring-1 ring-aqua-pale">
        <h3 class="font-heading text-lg font-semibold text-navy">Upload images</h3>
        <p class="mt-1 text-sm text-blue-grey">Select up to 10 images per batch. JPG, PNG, WebP, or GIF; maximum 10 MB per image.</p>

        <div x-data="{ dragging: false, uploading: false, progress: 0, selectionError: '', queue(files) {
            const selectedFiles = Array.from(files);
            this.selectionError = '';
            if (selectedFiles.length === 0) return;
            if (this.uploading) return;
            if (($wire.uploads?.length ?? 0) + selectedFiles.length > 10) {
                this.selectionError = 'Choose no more than 10 images in one batch.';
                return;
            }
            this.uploading = true;
            this.progress = 0;
            $wire.uploadMultiple('uploads', selectedFiles,
                () => { this.uploading = false; this.progress = 100; },
                () => { this.uploading = false; this.selectionError = 'One or more files could not be uploaded.'; },
                (event) => { this.progress = event.detail.progress; },
                () => { this.uploading = false; }
            );
        } }" class="mt-4">
            <label for="asset-uploads" tabindex="0"
                x-on:dragenter.prevent="dragging = true"
                x-on:dragover.prevent="dragging = true"
                x-on:dragleave.prevent="if (!$event.currentTarget.contains($event.relatedTarget)) dragging = false"
                x-on:drop.prevent="dragging = false; queue($event.dataTransfer.files)"
                x-bind:class="dragging ? 'border-aqua-dark bg-aqua-pale' : 'border-blue-grey/40 bg-mist'"
                class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed px-6 py-8 text-center transition focus-within:outline-none focus-within:ring-2 focus-within:ring-aqua-dark">
                <input id="asset-uploads" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif"
                    class="sr-only" x-on:change="queue($event.target.files); $event.target.value = ''">
                <span class="font-heading text-sm font-semibold text-navy">Click to select images or drag and drop them here</span>
                <span class="mt-1 text-xs text-blue-grey">Up to 10 images at a time</span>
            </label>

            <div x-cloak x-show="uploading" class="mt-2 text-sm text-blue-grey" role="status">
                Uploading files… <span x-text="Math.round(progress) + '%' "></span>
            </div>
            <p x-cloak x-show="selectionError" x-text="selectionError" class="mt-2 text-sm text-red-700" role="alert"></p>
            @error('uploads') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
            @foreach ($errors->getMessages() as $errorKey => $messages)
                @if (str_starts_with($errorKey, 'uploads.'))
                    <p class="mt-2 text-sm text-red-700">{{ $messages[0] }}</p>
                @endif
            @endforeach

            @if (count($uploads))
                <div class="mt-4 space-y-3">
                    <h4 class="font-heading text-sm font-semibold text-navy">{{ count($uploads) }} image{{ count($uploads) === 1 ? '' : 's' }} selected</h4>
                    @foreach ($uploads as $index => $upload)
                        <div wire:key="upload-{{ $upload->getFilename() }}" class="grid gap-3 rounded-md border border-aqua-pale p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-center">
                            <p class="truncate text-sm text-navy" title="{{ $upload->getClientOriginalName() }}">{{ $upload->getClientOriginalName() }}</p>
                            <div>
                                <label for="asset-alt-{{ $index }}" class="sr-only">Alt text for {{ $upload->getClientOriginalName() }}</label>
                                <input id="asset-alt-{{ $index }}" type="text" wire:model="altTexts.{{ $index }}" maxlength="255" placeholder="Optional alt text"
                                    class="block w-full rounded-md border-blue-grey/40 text-sm shadow-sm focus:border-aqua-dark focus:ring-aqua-dark">
                                @error('altTexts.' . $index) <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <button type="button" wire:click="removeSelectedUpload({{ $index }})" class="text-sm font-medium text-red-700 hover:text-red-800">Remove</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" wire:click="uploadAsset" wire:loading.attr="disabled" wire:target="uploadAsset" x-bind:disabled="uploading"
                    class="mt-4 inline-flex items-center justify-center rounded-lg bg-navy px-4 py-2 font-heading text-sm font-semibold text-white shadow-sm hover:bg-navy-light focus:outline-none focus:ring-2 focus:ring-aqua-dark focus:ring-offset-2 disabled:opacity-50">
                    Save {{ count($uploads) }} image{{ count($uploads) === 1 ? '' : 's' }}
                </button>
            @endif
        </div>
    </section>

    <section class="mt-8">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="font-heading text-lg font-semibold text-navy">Your assets</h3>
                <p class="text-sm text-blue-grey">Image links are public so recipients’ email apps can load them.</p>
            </div>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search filenames"
                aria-label="Search asset filenames"
                class="w-full rounded-md border-blue-grey/40 text-sm shadow-sm focus:border-aqua-dark focus:ring-aqua-dark sm:w-64">
        </div>

        @if ($assets->count())
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($assets as $asset)
                    <article wire:key="asset-{{ $asset->id }}" class="overflow-hidden rounded-xl bg-white shadow-card ring-1 ring-aqua-pale">
                        <div class="flex h-44 items-center justify-center bg-mist p-3">
                            <img src="{{ $asset->url }}" alt="{{ $asset->alt_text ?? '' }}" class="max-h-full max-w-full object-contain">
                        </div>
                        <div class="space-y-3 p-4">
                            <div>
                                <h4 class="truncate text-sm font-semibold text-navy" title="{{ $asset->original_name }}">{{ $asset->original_name }}</h4>
                                <p class="mt-1 text-xs text-blue-grey">
                                    {{ number_format($asset->size / 1024, 1) }} KB
                                    @if ($asset->width && $asset->height) · {{ $asset->width }} × {{ $asset->height }} px @endif
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <input type="text" readonly value="{{ $asset->url }}" aria-label="Public URL for {{ $asset->original_name }}"
                                    onclick="this.select()" class="min-w-0 flex-1 rounded-md border-blue-grey/40 bg-mist text-xs text-blue-grey">
                                <button type="button" x-data="{ copied: false }"
                                    x-on:click="navigator.clipboard.writeText($el.dataset.url).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
                                    data-url="{{ $asset->url }}" :aria-label="copied ? 'Copied image URL' : 'Copy image URL'"
                                    class="rounded-md border border-blue-grey/40 px-3 py-2 text-xs font-medium text-navy hover:bg-aqua-pale">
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
            <div class="rounded-lg border border-dashed border-blue-grey/40 bg-white px-6 py-12 text-center text-sm text-blue-grey">
                {{ $search ? 'No images match that filename.' : 'No images yet. Upload your first image above.' }}
            </div>
        @endif
    </section>
</div>
