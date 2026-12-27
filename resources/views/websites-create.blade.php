<x-layout title="Add Website" :breadcrumbs="['Websites' => route('websites.index')]">
    <form action="{{ route('websites.store') }}" method="POST" class="panel">
        @csrf
        @include('websites-form', ['entry' => null])

        <div class="mt-10 flex gap-3">
            <button class="button button-primary">Save</button>
            <a class="button" href="{{ route('websites.index') }}">Back</a>
        </div>
    </form>
</x-layout>
