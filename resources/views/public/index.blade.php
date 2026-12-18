<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/public.css', 'resources/js/public.ts'])
</head>
<body>
    <main class="mx-auto max-w-2xl p-4">
        <h1 class="text-2xl font-bold text-brand-800">{{ config('app.name') }}</h1>
    </main>
</body>
</html>
