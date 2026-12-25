<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Khiếu nại mới #{{ $complaint->id }}</title>
</head>
<body style="margin:0;background:#f1f5f9;color:#0f172a;font-family:Arial,sans-serif;line-height:1.6">
    <main style="max-width:640px;margin:24px auto;padding:28px;background:#fff;border:1px solid #e2e8f0;border-radius:16px">
        <p style="margin:0;color:#2563eb;font-size:12px;font-weight:bold;text-transform:uppercase">
            {{ $recipientType === 'super_admin' ? 'Quản trị viên tổng' : 'Quản trị viên cụm sân' }} · GoSport
        </p>
        <h1 style="margin:8px 0 20px;font-size:22px">Có khiếu nại mới cần xử lý</h1>
        <p><strong>Mã khiếu nại:</strong> #{{ $complaint->id }}</p>
        <p><strong>Cụm sân:</strong> {{ $complaint->venue?->name ?? 'Không xác định' }}</p>
        <p><strong>Khách hàng:</strong> {{ $complaint->user?->name ?? 'Khách hàng' }} ({{ $complaint->user?->email }})</p>
        <p><strong>Nhóm vấn đề:</strong> {{ ucfirst($complaint->category) }}</p>
        <p><strong>Tiêu đề:</strong> {{ $complaint->subject }}</p>
        <div style="margin-top:16px;padding:16px;background:#f8fafc;border-radius:12px;white-space:pre-wrap">{{ $complaint->message }}</div>
        <p style="margin-top:24px">
            <a href="{{ route('admin.complaints.index') }}" style="display:inline-block;padding:11px 18px;border-radius:10px;background:#2563eb;color:#fff;text-decoration:none;font-weight:bold">Mở trang xử lý khiếu nại</a>
        </p>
        <p style="margin:20px 0 0;color:#64748b;font-size:12px">Email tự động từ GoSport. Vui lòng đăng nhập bằng tài khoản được phân công để xem và phản hồi.</p>
    </main>
</body>
</html>
