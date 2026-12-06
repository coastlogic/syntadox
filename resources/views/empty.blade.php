<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            color: #6b7280;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        .empty {
            max-width: 28rem;
            padding: 1.5rem;
            text-align: center;
        }

        .empty-name {
            margin: 0 0 1rem;
            color: #111827;
            font-size: 1.25rem;
            font-weight: 600;
            letter-spacing: 0.02em;
        }

        .empty-title {
            margin: 0;
            font-size: 1.125rem;
            letter-spacing: 0.01em;
        }

        .empty-hint {
            margin: 0.5rem 0 0;
            font-size: 1rem;
        }
    </style>
</head>
<body>
<div class="empty">
    <p class="empty-name">{{ config('app.name') }}</p>
    <p class="empty-title">There's nothing to see here yet.</p>
    <p class="empty-hint">Make great documentation.</p>
</div>
</body>
</html>
