<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#151A20">

    <title>@yield('title', 'HRZPLAY — Gaming Store')</title>
    <meta name="description" content="@yield('description', 'HRZPLAY — Gaming & Digital Store. Power Up Your Play.')">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @yield('content')
</body>
</html>
