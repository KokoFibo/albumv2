<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title inertia>Album</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#14161B">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Album">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <script>try { var t = localStorage.getItem("theme") || "dark"; document.documentElement.dataset.theme = t; document.querySelector('meta[name="theme-color"]').setAttribute("content", t === "dark" ? "#14161B" : "#F8F9FB"); } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="min-h-screen">
    @inertia
</body>
</html>
