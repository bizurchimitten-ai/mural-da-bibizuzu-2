<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbf4ee">

    <title>@yield('title', config('campaign.title'))</title>
    <meta name="description" content="@yield('description', config('campaign.summary'))">

    {{-- Preview ao compartilhar no WhatsApp, Instagram, Facebook etc. --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:title" content="@yield('og_title', config('campaign.title'))">
    <meta property="og:description" content="@yield('description', config('campaign.summary'))">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="@yield('og_image', asset('images/og-image.jpg'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">

    {{-- A tela do Pix não deve aparecer em buscadores --}}
    @hasSection('noindex')
        <meta name="robots" content="noindex, nofollow">
    @endif

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/campaign.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-camp-bg font-sans text-camp-ink antialiased">
    @yield('content')

    @hasSection('footer')
        @yield('footer')
    @else
        <footer class="border-t border-camp-line">
            <div class="mx-auto max-w-5xl px-5 py-10 text-sm text-camp-muted">
                <p class="font-medium text-camp-ink">Campanha independente organizada por amigos da {{ config('campaign.beneficiary') }}.</p>
                <p class="mt-2 max-w-2xl">
                    Os pagamentos são processados pelo Mercado Pago e caem direto na conta da {{ config('campaign.beneficiary') }}.
                    Seu e-mail é usado só para gerar o Pix e nunca aparece no site. Nome, mensagem e valor só aparecem no mural
                    com o seu consentimento, e você pode doar anonimamente ou esconder o valor.
                </p>
            </div>
        </footer>
    @endif
</body>
</html>
