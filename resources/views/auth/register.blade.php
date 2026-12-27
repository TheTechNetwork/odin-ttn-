<x-guest title="Register" :action="route('register')">
    <x-field name="name" label="Team Name" required autocomplete="organization" />
    <x-field name="email" label="Email Address" type="email" required autocomplete="email" />
    <x-field name="password" label="Password" type="password" required autocomplete="new-password" />
    <x-field name="password_confirmation" label="Confirm Password" type="password" required autocomplete="new-password" />

    <button class="button button-primary">Register</button>

    <p><a href="{{ route('login') }}">Login</a></p>
</x-guest>
