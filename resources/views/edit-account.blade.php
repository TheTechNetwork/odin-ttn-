<x-layout title="Edit Account">
    <form action="{{ route('account.update') }}" method="POST" class="panel max-w-xl space-y-6">
        @csrf
        @method('PUT')

        <x-field name="name" label="Name" :value="$entry->name" required />
        <x-field name="email" label="Email Address" type="email" :value="$entry->email" required />
        <x-field name="new_password" label="New Password" type="password" autocomplete="new-password" help="Leave this empty to keep your current password." />

        <button class="button button-primary">Save</button>
    </form>
</x-layout>
