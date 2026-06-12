<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backend Monitor</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-black text-green-400 font-sans">

    <!-- HEADER -->
    <div class="p-4 border-b border-green-500">
        <h1 class="text-lg md:text-xl font-bold text-green-400">
            Backend Absensi SMKN 8 Medan Ready
        </h1>
    </div>

    <!-- TERMINAL -->
    <div id="logs" class="p-4 space-y-2 text-sm md:text-base font-mono overflow-y-auto h-[90vh]">
        <!-- log masuk sini -->
    </div>

</body>
</html>
