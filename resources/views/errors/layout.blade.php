<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · RestoGest</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f5f6f7;color:#111827;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
        main{max-width:28rem;margin:1rem;padding:2rem;background:#fff;border:1px solid #e5e7eb;border-radius:.75rem;text-align:center}
        .code{font-size:.875rem;font-weight:600;color:#c2410c;letter-spacing:.05em}
        h1{font-size:1.375rem;margin:.5rem 0}
        p{color:#4b5563;line-height:1.5}
        a{display:inline-block;margin-top:1rem;padding:.75rem 1.25rem;background:#065f46;color:#fff;border-radius:.5rem;text-decoration:none;font-weight:500}
    </style>
</head>
<body>
    <main data-testid="error-page">
        <div class="code">ERREUR @yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ auth()->check() ? url('/app') : url('/') }}">Retour à l'accueil</a>
    </main>
</body>
</html>
