<div class="mx-auto flex min-h-[calc(100vh-8rem)] max-w-md items-center px-4 py-12">
    <x-card class="w-full" title="Sign In to Rural Electrification Decision Support System" subtitle="Federal & State Electrification Planning Portal">
        <form wire:submit="authenticate" class="space-y-4">
            <x-input
                label="Official Email Address"
                name="email"
                type="email"
                wire:model="email"
                placeholder="name@remp.com.ng"
                required
                autofocus
            />

            <x-input
                label="Password"
                name="password"
                type="password"
                wire:model="password"
                required
            />

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-xs text-muted">
                    <input type="checkbox" wire:model="remember" class="rounded border-border text-power-800 focus:ring-power-600">
                    <span>Keep me signed in</span>
                </label>
            </div>

            <x-button type="submit" class="w-full" wire:loading.attr="disabled">
                <span wire:loading.remove>Sign In</span>
                <span wire:loading>Authenticating...</span>
            </x-button>
        </form>
    </x-card>
</div>
