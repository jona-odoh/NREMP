<div class="space-y-6">
    <x-page-header
        title="Billing"
        :subtitle="$tenant->name"
    />

    @if(session('status'))
        <div class="rounded-card border border-power-600 bg-power-50 px-4 py-3 text-sm text-power-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-card border border-danger bg-surface px-4 py-3 text-sm text-danger">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-card class="space-y-3">
            <h3 class="font-display text-base font-semibold text-ink dark:text-white">Request Refund</h3>
            <p class="text-xs text-muted">
                Submit a refund enquiry for our team to review.
                <a href="{{ route('refund-policy') }}" class="font-medium text-power-800 underline dark:text-power-100">Read Refund Policy</a>.
            </p>
            <form wire:submit="requestRefund" class="flex flex-col gap-3 sm:flex-row">
                <label for="billing_refund_reason" class="sr-only">Reason for refund enquiry</label>
                <x-input id="billing_refund_reason" type="text" wire:model="refundReason" placeholder="Details of your refund enquiry..." class="flex-1" required />
                <x-button type="submit" variant="secondary">Request Refund</x-button>
            </form>
            @error('refundReason')
                <p class="text-xs text-danger">{{ $message }}</p>
            @enderror
        </x-card>

        <x-card class="space-y-3">
            <h3 class="font-display text-base font-semibold text-ink dark:text-white">Request Data Deletion</h3>
            <p class="text-xs text-muted">
                Request anonymisation of your personal account details. Community planning audit records are retained in anonymised form.
            </p>
            <form wire:submit="requestDataDeletion" class="flex flex-col gap-3 sm:flex-row">
                <label for="billing_deletion_reason" class="sr-only">Reason for data deletion request</label>
                <x-input id="billing_deletion_reason" type="text" wire:model="deletionReason" placeholder="Optional reason for deletion request..." class="flex-1" />
                <x-button type="submit" variant="danger">Request Data Deletion</x-button>
            </form>
        </x-card>
    </div>

    <x-card class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted">Questions?</p>
        <x-button variant="primary" :href="route('contact')">
            Contact Us
        </x-button>
    </x-card>
</div>
