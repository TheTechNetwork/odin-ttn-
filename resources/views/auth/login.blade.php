<x-guest title="Login" :action="route('login')">
    <x-field name="email" label="Email Address" type="email" :value="config('auth.login_email')" required autocomplete="email" />
    <x-field name="password" label="Password" type="password" required autocomplete="current-password" />

    <button class="button button-primary">Sign In</button>

    <p>
        @if (Route::has('register'))
            <a href="{{ route('register') }}">Register</a> or
        @endif
        <a href="{{ route('password.request') }}">Reset Password</a>
    </p>
</x-guest>
