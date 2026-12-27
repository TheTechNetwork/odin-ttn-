<x-guest title="Set New Password" :action="route('password.update')">
    <input type="hidden" name="token" value="{{ $token }}">

    <x-field name="email" label="Email Address" type="email" :value="$email ?? null" required autocomplete="email" />
    <x-field name="password" label="New Password" type="password" required autocomplete="new-password" />
    <x-field name="password_confirmation" label="Confirm Password" type="password" required autocomplete="new-password" />

    <button class="button button-primary">Change Password</button>
</x-guest>
