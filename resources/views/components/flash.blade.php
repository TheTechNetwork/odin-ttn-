@if ($message = session('flash') ?? session('status'))
    <div role="status" class="mb-6 rounded-md border border-green-300 bg-green-50 px-4 py-3 text-green-800">{{ $message }}</div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-md border border-red-300 bg-red-50 px-4 py-3 text-red-800">
        @foreach ($errors->all() as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif
