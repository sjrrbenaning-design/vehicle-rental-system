@if (session('success'))
    <div class="mb-5 rounded-xl border px-4 py-3 text-sm font-medium flex items-center gap-2.5" style="background-color: var(--df-emerald-soft); border-color: rgba(5, 150, 105, 0.25); color: var(--df-emerald);">
        <i class="ri-checkbox-circle-fill text-lg shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-5 rounded-xl border px-4 py-3 text-sm font-medium flex items-center gap-2.5" style="background-color: var(--df-danger-soft); border-color: rgba(220, 38, 38, 0.25); color: var(--df-danger);">
        <i class="ri-error-warning-fill text-lg shrink-0"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 rounded-xl border px-4 py-3 text-sm" style="background-color: var(--df-danger-soft); border-color: rgba(220, 38, 38, 0.25); color: var(--df-danger);">
        <p class="font-semibold mb-1 flex items-center gap-2">
            <i class="ri-error-warning-fill text-base"></i>
            Please fix the following errors:
        </p>
        <ul class="mb-0 list-disc ps-6 space-y-0.5 text-[0.82rem]">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
