<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Página no encontrada | ObraSync</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <meta http-equiv="refresh" content="4;url=/">
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --gray-50: #f9fafb;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--gray-50);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .error-container {
            text-align: center;
            padding: 3rem 2rem;
            max-width: 480px;
        }

        .error-code {
            font-size: 6rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .error-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 1rem;
        }

        .error-message {
            font-size: 1rem;
            color: var(--gray-600);
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .redirect-notice {
            font-size: 0.875rem;
            color: var(--gray-600);
            margin-bottom: 1.5rem;
        }

        .redirect-notice span {
            font-weight: 600;
            color: var(--primary);
        }

        .btn-home {
            display: inline-block;
            padding: 0.75rem 2rem;
            background: var(--primary);
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.9375rem;
            font-weight: 500;
            transition: background 0.2s;
        }

        .btn-home:hover {
            background: var(--primary-hover);
        }

        .progress-bar {
            width: 100%;
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            margin-top: 2rem;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 2px;
            animation: fill 4s linear forwards;
        }

        @keyframes fill {
            from { width: 0%; }
            to { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code">404</div>
        <h1 class="error-title">Página no encontrada</h1>
        <p class="error-message">
            La ruta que intentas acceder no existe o no está disponible en el sistema.
        </p>
        <p class="redirect-notice">
            Serás redirigido al inicio en <span id="countdown">4</span> segundos...
        </p>
        <a href="/" class="btn-home">Ir al inicio ahora</a>
        <div class="progress-bar">
            <div class="progress-bar-fill"></div>
        </div>
    </div>

    <script>
        (function() {
            var seconds = 4;
            var countdown = document.getElementById('countdown');
            var timer = setInterval(function() {
                seconds--;
                countdown.textContent = seconds;
                if (seconds <= 0) {
                    clearInterval(timer);
                    window.location.href = '/';
                }
            }, 1000);
        })();
    </script>
</body>
</html>
