<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · NABA RESTO</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#0b3b2e;color:#111827;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
        .brand{color:#fff;font-weight:800;font-size:1.25rem;letter-spacing:-.01em;margin-bottom:1.5rem}
        .brand span{color:#e3a72f;font-weight:500}
        .weave{position:fixed;left:0;right:0;bottom:0;height:10px;background:repeating-linear-gradient(90deg,#e3a72f 0 14px,#0b3b2e 14px 18px,#c2410c 18px 30px,#22304f 30px 34px,#065f46 34px 52px,#0b3b2e 52px 56px)}
        main{max-width:28rem;margin:1rem;padding:2rem;background:#fff;border:1px solid #e5e7eb;border-radius:.75rem;text-align:center}
        .code{font-size:.875rem;font-weight:600;color:#c2410c}
        h1{font-size:1.375rem;margin:.5rem 0}
        p{color:#4b5563;line-height:1.5}
        a{display:inline-block;margin-top:1rem;padding:.75rem 1.25rem;background:#065f46;color:#fff;border-radius:.5rem;text-decoration:none;font-weight:500}
    </style>
</head>
<body>
    <div class="brand" aria-label="NABA RESTO">NABA <span>RESTO</span></div>
    <main data-testid="error-page">
        <div class="code">Erreur @yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ auth()->check() ? url('/app') : url('/') }}">Retour à l'accueil</a>
    </main>
    <div class="weave" aria-hidden="true"></div>
</body>
</html>
