<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#166534">
    <title inertia>{{ config('app.name') }} · Admin</title>
    @viteReactRefresh
    @vite(['resources/css/admin.css', 'resources/js/admin/app.tsx'])
    <x-inertia::head />
</head>
<body>
    <x-inertia::app />
</body>
</html>
