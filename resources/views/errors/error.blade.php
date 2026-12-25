<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - GoSport</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f1f5f9;color:#17243a;font-family:system-ui,sans-serif}
        main{box-sizing:border-box;width:min(90%,520px);padding:36px;background:white;border:1px solid #dbe3ee;border-radius:20px;text-align:center}
        small{color:#2563eb;font-weight:700}h1{font-size:1.7rem}p{line-height:1.6;color:#475569}
        a{display:inline-block;padding:12px 20px;border-radius:10px;background:#2563eb;color:white;text-decoration:none;font-weight:600}
    </style>
</head>
<body>
    <main>
        <small>GoSport · {{ $status }}</small>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a href="{{ url('/') }}">Về trang chủ</a>
    </main>
</body>
</html>
