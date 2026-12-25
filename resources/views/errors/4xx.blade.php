@php
    $status = $exception->getStatusCode();
    [$title, $message] = match ($status) {
        401 => ['Cần đăng nhập', 'Vui lòng đăng nhập để tiếp tục.'],
        403 => ['Không có quyền truy cập', 'Bạn không có quyền mở trang này.'],
        404 => ['Không tìm thấy trang', 'Trang bạn đang tìm không tồn tại hoặc đã được chuyển đi.'],
        405 => ['Thao tác không được hỗ trợ', 'Vui lòng quay lại và thực hiện thao tác từ giao diện GoSport.'],
        419 => ['Phiên làm việc đã hết hạn', 'Vui lòng tải lại trang và thử lại.'],
        429 => ['Quá nhiều yêu cầu', 'Vui lòng chờ một lúc rồi thử lại.'],
        default => ['Không thể thực hiện yêu cầu', 'Vui lòng kiểm tra thông tin và thử lại.'],
    };
@endphp
@include('errors.error')
