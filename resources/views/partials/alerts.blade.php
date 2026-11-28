@if (session('success'))
    <div class="alert alert-success mb-4 rounded-md border border-success/30 bg-success/10 px-4 py-3 text-success">
        <div class="flex items-center gap-2">
            <i class="ri-checkbox-circle-line text-lg"></i>
            <span>{{ session('success') }}</span>
        </div>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger mb-4 rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-danger">
        <div class="flex items-center gap-2">
            <i class="ri-error-warning-line text-lg"></i>
            <span>{{ session('error') }}</span>
        </div>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger mb-4 rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-danger">
        <p class="font-semibold mb-1">Please fix the following errors:</p>
        <ul class="mb-0 list-disc ps-5 text-sm">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
