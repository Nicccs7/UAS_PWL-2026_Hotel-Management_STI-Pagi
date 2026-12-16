<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:300,400,500,600,700" rel="stylesheet" />

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            --color-palatin: #c39a7a;
            --color-palatin-dark: #885e43;
            --color-palatin-bg-dark2: #0f0f10;
            --color-palatin-ink: #dbd0c5;
            --color-palatin-bg-light: #dbd0c5;
            --color-palatin-bg-dark: #885e43;
            --color-palatin-bg-elevated: #0f0f10;
            --color-palatin-text-dark: #0f0f10;
            --color-palatin-text-light: #dbd0c5;
            --color-palatin-button-light: #c39a7a;
            --color-palatin-button-dark: #885e43;
        }
    </style>
    @if (! empty($withBackdrop))
        <style>
            .palatin-backdrop {
                background-color: #0f0f10;
                background-image:
                    radial-gradient(circle at 20% 20%, rgba(195, 154, 122, 0.18), transparent 45%),
                    radial-gradient(circle at 80% 80%, rgba(195, 154, 122, 0.14), transparent 50%),
                    linear-gradient(160deg, #0f0f10 0%, #885e43 55%, #0f0f10 100%);
            }
        </style>
    @endif
@endif
