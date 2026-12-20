@php
    $chatTopics = [
        ['label' => 'Đặt sân', 'keywords' => ['dat san', 'tim san', 'lich trong', 'gia san', 'khung gio'], 'answer' => 'Vào Khám phá sân, chọn cụm sân, ngày chơi và khung giờ còn trống. Bạn sẽ thấy tổng tiền trước khi xác nhận.', 'link' => route('explore'), 'action' => 'Khám phá sân'],
        ['label' => 'Thanh toán', 'keywords' => ['thanh toan', 'vnpay', 'momo', 'zalopay', 'dat coc', 'hoa don'], 'answer' => 'Mở đơn đặt sân để xem khoản cọc, số đã trả và số còn lại. Nếu đã trả qua cổng thanh toán, hãy chờ trạng thái đơn cập nhật trước khi thử lại.', 'link' => route('my-bookings'), 'action' => 'Xem đơn đặt sân'],
        ['label' => 'Hủy hoặc đổi lịch', 'keywords' => ['huy', 'doi lich', 'doi gio', 'doi san', 'hoan tien'], 'answer' => 'Mở chi tiết đơn để xem điều kiện hủy và khoản hoàn dự kiến. Nếu cần đổi giờ hoặc sân, hãy liên hệ bộ phận hỗ trợ và cung cấp mã đơn.', 'link' => route('my-bookings'), 'action' => 'Mở đơn của tôi'],
        ['label' => 'Liên hệ hỗ trợ', 'keywords' => ['ho tro', 'lien he', 'khieu nai', 'hotline'], 'answer' => 'Bạn có thể gửi yêu cầu hỗ trợ trong GoSport hoặc gọi 1900 6868 từ 06:00 đến 23:00.', 'link' => route('support.index'), 'action' => 'Gửi yêu cầu hỗ trợ'],
    ];
@endphp

<div class="fixed bottom-4 right-4 z-50 flex flex-col items-end gap-2"
     x-data="{
        open: false,
        question: '',
        reply: null,
        topics: @js($chatTopics),
        answer(topic) {
            this.reply = topic;
        },
        send() {
            const text = this.question.trim().toLowerCase().normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, ' ').trim();
            if (!text) return;
            const topic = this.topics.find(topic => topic.keywords.some(keyword => (' ' + text + ' ').includes(' ' + keyword + ' ')));
            this.answer(topic ?? {
                answer: 'Mình chưa có câu trả lời cho câu hỏi này. Bạn có thể chọn một chủ đề bên dưới hoặc gửi yêu cầu hỗ trợ.',
                link: this.topics[3].link,
                action: this.topics[3].action,
            });
            this.question = '';
        },
        close() {
            this.open = false;
            this.$refs.launcher.focus();
        }
     }"
     @keydown.escape.stop="if (open) close()">
    <section id="gosport-support-chat" x-show="open" style="display: none; width: min(24rem, calc(100vw - 2rem)); max-height: 75vh;"
             aria-labelledby="gosport-support-title"
             class="overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-xl">
        <header class="flex items-center justify-between gap-3 bg-blue-700 px-4 py-3 text-white">
            <h2 id="gosport-support-title" class="text-sm font-bold">Trợ lý GoSport</h2>
            <button type="button" @click="close()" aria-label="Đóng trợ lý" class="rounded-lg px-2 py-1 hover:bg-blue-600">✕</button>
        </header>
        <div class="space-y-3 p-4">
            <div class="rounded-xl bg-slate-50 p-3 text-sm text-slate-700" role="status">
                <p x-text="reply?.answer ?? 'Xin chào! Bạn muốn hỏi về đặt sân, thanh toán hay đổi lịch?'"></p>
                <a x-show="reply?.link" :href="reply?.link" x-text="reply?.action" class="mt-2 inline-block font-semibold text-blue-700 underline"></a>
            </div>
            <div class="flex flex-wrap gap-2">
                <template x-for="topic in topics" :key="topic.label">
                    <button type="button" @click="answer(topic)" x-text="topic.label"
                            class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50"></button>
                </template>
            </div>
            <form @submit.prevent="send()" class="flex gap-2">
                <input x-ref="question" x-model="question" type="text" maxlength="200" autocomplete="off"
                       aria-label="Câu hỏi của bạn" placeholder="Nhập câu hỏi..."
                       class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <button type="submit" class="rounded-xl bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Gửi</button>
            </form>
        </div>
    </section>
    <button type="button" x-ref="launcher" aria-controls="gosport-support-chat" :aria-expanded="open"
            @click="if (open) close(); else { open = true; $nextTick(() => $refs.question.focus()); }"
            class="flex items-center gap-2 rounded-full bg-blue-700 px-4 py-3 text-sm font-bold text-white shadow-lg hover:bg-blue-800">
        <span class="material-symbols-outlined text-lg" aria-hidden="true">chat</span> Trợ lý GoSport
    </button>
</div>
