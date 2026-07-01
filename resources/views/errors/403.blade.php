<!DOCTYPE html>
<html lang="zh-TW">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>訂閱到期</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>

<body class="bg-gray-100 flex items-center justify-center min-h-screen">

    <div class="bg-white shadow-lg rounded-lg p-8 max-w-md text-center">
        <h1 class="text-3xl font-semibold text-red-600 mb-4">您的訂閱已到期</h1>
        <p class="text-gray-700 mb-6">
            尊敬的用戶，您的訂閱方案已到期。
            請續訂以繼續享受我們的服務。
        </p>

        <div class="mb-6">
            {{-- <a href="{{ route('subscription.renew') }}" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition duration-200">
                立即續訂
            </a> --}}
        </div>

        <div class="text-gray-600">
            如果您有任何問題，請聯絡我們的管理員
            {{-- <a href="mailto:admin@example.com" class="text-blue-500 underline">admin@example.com</a> --}}
        </div>
    </div>

</body>

</html>
