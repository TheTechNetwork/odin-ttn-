<x-guest title="Reset Password" :action="route('password.email')">
    <x-field name="email" label="Email Address" type="email" required autocomplete="email" />

    <button class="button button-primary">Send Reset Email</button>

    <p><a href="{{ route('login') }}">Login</a></p>
</x-guest>
