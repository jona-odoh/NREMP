<div>
    <x-page-header
        title="Bulk Field Visits Import"
        subtitle="Upload completed Excel field sheets (.xlsx, max 5MB). Imported rows are created as submitted visits awaiting verification."
    >
        <x-slot:actions>
            <x-button variant="secondary" wire:click="downloadTemplate">
                Download Excel Template
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Upload Field Workbook" class="mb-6 max-w-3xl">
        <div class="space-y-4">
            <div>
                <label for="import-file" class="block text-sm font-medium text-ink dark:text-white/90">Excel Workbook (.xlsx, max 5MB)</label>
                <input id="import-file" type="file" wire:model="file" accept=".xlsx" class="mt-1.5 block w-full rounded-button border border-border bg-card px-3 py-2 text-sm dark:border-night-700 dark:bg-night-800">
                @error('file')
                    <p class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap gap-3">
                <x-button type="button" variant="secondary" wire:click="validateUpload" wire:loading.attr="disabled">
                    Validate &amp; Preview
                </x-button>
                @if(count($preview) > 0)
                    <x-button type="button" variant="accent" wire:click="confirmImport" wire:loading.attr="disabled">
                        Confirm Import ({{ $previewTotal }} Rows)
                    </x-button>
                @endif
            </div>
        </div>
    </x-card>

    @if(count($preview) > 0)
        <x-card title="Preview (First 10 Rows)" class="mb-6" :padding="false">
            <x-table class="border-0 shadow-none">
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">Row</th>
                        <th class="px-4 py-3">State / LGA</th>
                        <th class="px-4 py-3">Community</th>
                        <th class="px-4 py-3">Visit Date</th>
                        <th class="px-4 py-3">Households</th>
                        <th class="px-4 py-3">Validation</th>
                    </tr>
                </x-slot:head>
                @foreach($preview as $row)
                    <tr class="{{ $row['error'] ? 'bg-danger/10' : '' }}">
                        <td class="px-4 py-3 text-xs font-mono">{{ $row['row'] }}</td>
                        <td class="px-4 py-3 text-xs">{{ $row['state'] }} / {{ $row['lga'] }}</td>
                        <td class="px-4 py-3 text-sm font-medium">{{ $row['community'] }}</td>
                        <td class="px-4 py-3 text-xs">{{ $row['visit_date'] }}</td>
                        <td class="px-4 py-3 text-xs">{{ $row['households'] }}</td>
                        <td class="px-4 py-3 text-xs">
                            @if($row['error'])
                                <span class="font-semibold text-danger">{{ $row['error'] }}</span>
                            @else
                                <x-badge variant="success">Valid</x-badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    @endif

    @if($importResult)
        <x-card title="Import Summary">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat label="Created (Submitted)" :value="number_format($importResult['created'])" accent="power" />
                <x-stat label="Skipped (Duplicates)" :value="number_format($importResult['skipped'])" accent="sun" />
                <x-stat label="Errors" :value="number_format(count($importResult['errors']))" accent="danger" />
            </div>

            @if(!empty($importResult['errors']))
                <ul class="mt-4 space-y-1 text-xs text-danger">
                    @foreach($importResult['errors'] as $err)
                        <li>Row {{ $err['row'] }}: {{ $err['message'] }}</li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif
</div>
