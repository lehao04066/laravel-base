<div id="{{ $pickerId }}"
     data-endpoint="{{ $availabilityUrl }}"
     data-initial-court="{{ $currentCourtId }}"
     class="space-y-2">
    <label class="block text-xs font-semibold text-slate-700">
        Ngày muốn đổi
        <input type="date" name="booking_date" value="{{ $currentDate }}" min="{{ now()->toDateString() }}" required
               class="mt-1 w-full rounded-xl border-slate-200 text-sm">
    </label>
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
        <label class="block text-xs font-semibold text-slate-700">
            Sân con còn trống
            <select name="court_id" required class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                <option value="">Đang tải sân trống...</option>
            </select>
        </label>
        <label class="block text-xs font-semibold text-slate-700">
            Khung giờ còn trống
            <select name="start_time" required class="mt-1 w-full rounded-xl border-slate-200 text-sm">
                <option value="">Chọn sân và ngày trước</option>
            </select>
        </label>
    </div>
    <p data-status role="status" aria-live="polite" class="min-h-4 text-xs text-slate-500">Đang tải lịch trống...</p>
    <p data-summary class="text-xs font-semibold text-emerald-700"></p>
</div>

<script>
(() => {
    const root = document.getElementById(@js($pickerId));
    if (!root) return;

    const form = root.closest('form');
    const dateInput = root.querySelector('[name="booking_date"]');
    const courtInput = root.querySelector('[name="court_id"]');
    const timeInput = root.querySelector('[name="start_time"]');
    const status = root.querySelector('[data-status]');
    const summary = root.querySelector('[data-summary]');
    let options = [];
    let requestVersion = 0;

    const setSubmitDisabled = (disabled) => {
        const submit = form?.querySelector('[data-reschedule-submit]');
        if (submit) submit.disabled = disabled;
    };

    const setMessage = (message, isError = false) => {
        status.textContent = message;
        status.className = `min-h-4 text-xs ${isError ? 'text-rose-600' : 'text-slate-500'}`;
    };

    const updateSummary = () => {
        const selected = options.find(option =>
            String(option.court_id) === courtInput.value && option.start_time.slice(0, 5) === timeInput.value
        );
        summary.textContent = selected
            ? `${selected.display_time} · Giá sân dự kiến: ${selected.formatted_price}`
            : '';
        setSubmitDisabled(!selected);
    };

    const renderTimes = (preferredStart = '') => {
        const available = options.filter(option => String(option.court_id) === courtInput.value);
        timeInput.replaceChildren(new Option(available.length ? 'Chọn khung giờ' : 'Không còn giờ trống', ''));
        available.forEach(option => {
            const value = option.start_time.slice(0, 5);
            timeInput.add(new Option(`${option.display_time} · ${option.formatted_price}`, value));
        });
        timeInput.disabled = available.length === 0;
        if (available.some(option => option.start_time.slice(0, 5) === preferredStart)) {
            timeInput.value = preferredStart;
        }
        updateSummary();
    };

    const loadOptions = async (preserveSelection = true) => {
        const currentRequest = ++requestVersion;
        const preferredCourt = preserveSelection ? (courtInput.value || root.dataset.initialCourt) : '';
        const preferredStart = preserveSelection ? timeInput.value : '';
        options = [];
        courtInput.disabled = true;
        timeInput.disabled = true;
        setSubmitDisabled(true);
        summary.textContent = '';
        setMessage('Đang kiểm tra lịch trống...');

        try {
            const response = await fetch(`${root.dataset.endpoint}?date=${encodeURIComponent(dateInput.value)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (currentRequest !== requestVersion) return;
            if (!response.ok) throw new Error(payload.message || 'Không tải được lịch trống.');

            options = Array.isArray(payload.options) ? payload.options : [];
            const courts = [...new Map(options.map(option => [String(option.court_id), option])).values()];
            courtInput.replaceChildren(new Option(courts.length ? 'Chọn sân con' : 'Không có sân trống', ''));
            courts.forEach(court => courtInput.add(new Option(court.court_name, String(court.court_id))));
            courtInput.disabled = courts.length === 0;

            if (courts.length) {
                courtInput.value = courts.some(court => String(court.court_id) === preferredCourt)
                    ? preferredCourt
                    : String(courts[0].court_id);
                renderTimes(preferredStart);
                setMessage(`${options.length} khung giờ còn trống. Lịch sẽ được kiểm tra lại khi xác nhận.`);
            } else {
                renderTimes();
                setMessage('Ngày này không có sân hoặc khung giờ trống. Hãy chọn ngày khác.', true);
            }
        } catch (error) {
            if (currentRequest !== requestVersion) return;
            courtInput.replaceChildren(new Option('Không tải được sân trống', ''));
            timeInput.replaceChildren(new Option('Thử chọn lại ngày', ''));
            courtInput.disabled = true;
            timeInput.disabled = true;
            setSubmitDisabled(true);
            setMessage(error.message || 'Không tải được lịch trống. Vui lòng thử lại.', true);
        }
    };

    dateInput.addEventListener('change', () => loadOptions(false));
    courtInput.addEventListener('change', () => renderTimes());
    timeInput.addEventListener('change', updateSummary);
    loadOptions();
})();
</script>
