@php
    $status = $exception->getStatusCode();
    $title = 'Hệ thống đang gặp sự cố';
    $message = 'Vui lòng thử lại sau hoặc liên hệ GoSport nếu lỗi tiếp diễn.';
@endphp
@include('errors.error')
