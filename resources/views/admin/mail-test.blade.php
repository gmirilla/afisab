<x-layout title="Mail test">
    <h1 class="mb-1 text-2xl font-black text-brand-700">Mail test</h1>
    <p class="mb-4 text-sm text-gray-600">Send a test email to check that this installation can deliver mail. Payment confirmations, receipts, agreements and profit notices all depend on it.</p>

    @foreach($warnings as $w)<p class="mb-3 rounded bg-amber-50 p-3 text-sm text-amber-800">{{ $w }}</p>@endforeach
    @error('mail')<p class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    @error('to')<p class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror

    <div class="grid gap-6 lg:grid-cols-2">
        <x-card>
            <h2 class="mb-3 font-black text-brand-700">Current settings</h2>
            <dl class="grid grid-cols-3 gap-x-3 gap-y-2 text-sm">
                @foreach($settings as $label => $value)
                    @if($value !== null)<dt class="text-gray-500">{{ $label }}</dt><dd class="col-span-2 break-words">{{ $value }}</dd>@endif
                @endforeach
            </dl>
            <p class="mt-3 text-xs text-gray-500">These come from the environment file on the server. To change them, edit it and run <code>php artisan config:clear</code> (or <code>config:cache</code>).</p>
        </x-card>

        <x-card>
            <h2 class="mb-3 font-black text-brand-700">Send a test email</h2>
            <form method="POST" action="{{ route('admin.mail-test.send') }}" class="space-y-3">@csrf
                <x-field name="to" label="Send to" type="email" :value="$defaultTo" required />
                <div class="flex flex-wrap gap-2">
                    <button name="mode" value="now" class="rounded bg-brand-700 px-4 py-2 text-sm font-bold text-white">Send now</button>
                    <button name="mode" value="queue" class="rounded border border-brand-700 px-4 py-2 text-sm font-bold text-brand-700">Send through the queue</button>
                </div>
            </form>
            <p class="mt-3 text-xs text-gray-500"><strong>Send now</strong> goes out during this request and shows the mail server's exact error if it refuses. <strong>Send through the queue</strong> takes the route every real email takes, so it also proves the queue worker is running.</p>
        </x-card>
    </div>
</x-layout>
