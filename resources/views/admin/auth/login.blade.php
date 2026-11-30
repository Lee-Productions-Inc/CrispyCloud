<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administrator sign in • CrispyCloud</title>
    @vite('resources/css/cc-admin.css')
    <script src="{{ asset('js/admin-login.js') }}" defer></script>
</head>
<body class="a-login-body">
    <main class="a-login-card">
        <aside class="a-login-brand">
            <div class="a-login-logo">CHICK'S POPS</div>

            <h1>CrispyCloud Admin</h1>

            <small>Authorized administrators only</small>
        </aside>
        <section class="a-login-form-area" aria-labelledby="login-heading">

            <h2 id="login-heading">Sign in</h2>

            @if($errors->any()) <div class="a-alert a-alert-error" role="alert">{{ $errors->first() }}</div> @endif
            <form action="{{ route('admin.login') }}" method="POST" class="a-login-form">
                @csrf
                <label for="admin-email">Email address</label>
                <input type="email" id="admin-email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="admin@example.com" autofocus>
                <label for="admin-password">Password</label>
                <div class="a-password-wrap">
                    <input type="password" id="admin-password" name="password" required autocomplete="current-password" placeholder="Enter your password">
                    <button id="a-toggle-password" type="button" aria-label="Show password" aria-pressed="false">Show</button>
                </div>
                <button class="a-login-submit" type="submit">Sign in</button>
            </form>
            <p class="a-login-footer">Customer ordering? <a href="{{ route('customer.menu') }}">View the customer menu</a></p>
        </section>
    </main>
</body>
</html>
