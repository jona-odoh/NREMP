<?php

namespace App\Livewire\Field;

use App\Exports\FieldVisitTemplateExport;
use App\Models\FieldVisit;
use App\Models\User;
use App\Services\BulkImportService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Layout('layouts.app')]
#[Title('Bulk Field Import — Rural Electrification Decision Support System')]
class BulkImport extends Component
{
    use WithFileUploads;

    /** @var mixed */
    public $file = null;

    /** @var list<array<string, mixed>> */
    public array $preview = [];

    /** @var list<array{row: int, message: string}> */
    public array $previewErrors = [];

    public int $previewTotal = 0;

    /** @var array{total: int, created: int, skipped: int, errors: list<array{row: int, message: string}>}|null */
    public ?array $importResult = null;

    public function mount(): void
    {
        $this->authorize('create', FieldVisit::class);
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(new FieldVisitTemplateExport, 'remp-field-visits-template.xlsx');
    }

    public function validateUpload(BulkImportService $bulkImportService, TenantContext $tenantContext): void
    {
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $path = is_object($this->file) && method_exists($this->file, 'getRealPath')
            ? (string) $this->file->getRealPath()
            : '';

        $parsed = $bulkImportService->parseAndValidate($path, $actor, $tenantContext->id());
        $this->preview = $parsed['preview'];
        $this->previewErrors = $parsed['errors'];
        $this->previewTotal = $parsed['total'];
        $this->importResult = null;
    }

    public function confirmImport(BulkImportService $bulkImportService, TenantContext $tenantContext): void
    {
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $path = is_object($this->file) && method_exists($this->file, 'getRealPath')
            ? (string) $this->file->getRealPath()
            : '';

        $this->importResult = $bulkImportService->importFile($path, $actor, $tenantContext->id());
        $this->preview = [];
        $this->previewErrors = [];
        $this->previewTotal = 0;
        $this->file = null;

        session()->flash(
            'status',
            "Import complete: {$this->importResult['created']} created, {$this->importResult['skipped']} duplicate(s) skipped.",
        );
    }

    public function render(TenantContext $tenantContext): View
    {
        return view('livewire.field.bulk-import', [
            'tenant' => $tenantContext->get(),
        ]);
    }
}
