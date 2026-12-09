{{-- resources/views/components/toast.blade.php --}}
@php
    $toastData = null;
    if (session('success')) {
        $toastData = [
            'type'    => 'success',
            'title'   => 'Berhasil!',
            'message' => session('success'),
        ];
    } elseif (session('error')) {
        $toastData = [
            'type'    => 'error',
            'title'   => 'Terjadi Kesalahan',
            'message' => session('error'),
        ];
    } elseif (isset($errors) && $errors->any()) {
        $toastData = [
            'type'    => 'error',
            'title'   => 'Periksa Input Anda',
            'message' => $errors->first(),
            'errors'  => $errors->all(),
        ];
    } elseif (session('warning')) {
        $toastData = [
            'type'    => 'warning',
            'title'   => 'Perhatian',
            'message' => session('warning'),
        ];
    } elseif (session('info')) {
        $toastData = [
            'type'    => 'info',
            'title'   => 'Informasi',
            'message' => session('info'),
        ];
    }
@endphp

{{-- TOAST CONTAINER (FIXED TOP-RIGHT) --}}
<div id="global-toast-container" 
     style="position: fixed; top: 1.5rem; right: 1.5rem; z-index: 9999999; display: flex; flex-direction: column; gap: 0.75rem; max-width: 24rem; width: 100%; pointer-events: none;">

    {{-- SERVER-SIDE FLASH TOAST (VANILLA JS AUTO-DISMISS) --}}
    @if($toastData)
        @php
            $isSuccess = $toastData['type'] === 'success';
            $isError   = $toastData['type'] === 'error';
            $isWarning = $toastData['type'] === 'warning';
            $isInfo    = $toastData['type'] === 'info';

            $borderColor = $isSuccess ? '#a7f3d0' : ($isError ? '#fecdd3' : ($isWarning ? '#fde68a' : '#bae6fd'));
            $iconBg      = $isSuccess ? '#d1fae5' : ($isError ? '#ffe4e6' : ($isWarning ? '#fef3c7' : '#e0f2fe'));
            $iconColor   = $isSuccess ? '#059669' : ($isError ? '#e11d48' : ($isWarning ? '#d97706' : '#0284c7'));
            $titleColor  = $isSuccess ? '#064e3b' : ($isError ? '#881337' : ($isWarning ? '#78350f' : '#0c4a6e'));
            $barColor    = $isSuccess ? '#10b981' : ($isError ? '#f43f5e' : ($isWarning ? '#f59e0b' : '#0ea5e9'));
        @endphp

        <div id="flash-toast-notification"
             style="pointer-events: auto; position: relative; overflow: hidden; background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(12px); border-radius: 1rem; border: 1.5px solid {{ $borderColor }}; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1); padding: 1rem; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); opacity: 1; transform: translateY(0);">

            <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                {{-- Type Icon --}}
                <div style="width: 2rem; height: 2rem; border-radius: 0.75rem; background: {{ $iconBg }}; color: {{ $iconColor }}; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 0.125rem;">
                    @if($isSuccess)
                        <svg style="width: 1.125rem; height: 1.125rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    @elseif($isError)
                        <svg style="width: 1.125rem; height: 1.125rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    @elseif($isWarning)
                        <svg style="width: 1.125rem; height: 1.125rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    @else
                        <svg style="width: 1.125rem; height: 1.125rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    @endif
                </div>

                {{-- Content Body --}}
                <div style="flex: 1; min-width: 0; padding-right: 0.5rem;">
                    <h5 style="font-size: 0.8125rem; font-weight: 700; color: {{ $titleColor }}; margin: 0; line-height: 1.25;">
                        {{ $toastData['title'] }}
                    </h5>
                    
                    <p style="font-size: 0.75rem; color: #475569; margin: 0.25rem 0 0 0; line-height: 1.4;">
                        {{ $toastData['message'] }}
                    </p>

                    @if(!empty($toastData['errors']) && count($toastData['errors']) > 1)
                        <ul style="margin: 0.5rem 0 0 0; padding-left: 1rem; font-size: 0.6875rem; color: #be123c;">
                            @foreach($toastData['errors'] as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Dismiss Button --}}
                <button type="button"
                        onclick="closeFlashToast()"
                        style="color: #94a3b8; background: transparent; border: none; cursor: pointer; padding: 0.25rem; border-radius: 0.5rem; flex-shrink: 0; display: flex; align-items: center; justify-content: center;"
                        onmouseover="this.style.color='#334155'; this.style.background='#f1f5f9';"
                        onmouseout="this.style.color='#94a3b8'; this.style.background='transparent';">
                    <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Progress Bar Countdown --}}
            <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 3px; background: #f1f5f9; overflow: hidden;">
                <div id="flash-toast-progress" 
                     style="height: 100%; width: 100%; background: {{ $barColor }}; transition: width 0.05s linear;"></div>
            </div>
        </div>

        <script>
            (function() {
                var toastEl = document.getElementById('flash-toast-notification');
                var barEl = document.getElementById('flash-toast-progress');
                if (!toastEl) return;

                var totalMs = 5000;
                var stepMs = 50;
                var remaining = totalMs;
                var isPaused = false;

                toastEl.addEventListener('mouseenter', function() { isPaused = true; });
                toastEl.addEventListener('mouseleave', function() { isPaused = false; });

                var interval = setInterval(function() {
                    if (isPaused) return;
                    remaining -= stepMs;
                    if (barEl) {
                        var pct = Math.max(0, (remaining / totalMs) * 100);
                        barEl.style.width = pct + '%';
                    }
                    if (remaining <= 0) {
                        clearInterval(interval);
                        closeFlashToast();
                    }
                }, stepMs);

                window.closeFlashToast = function() {
                    clearInterval(interval);
                    if (!toastEl) return;
                    toastEl.style.opacity = '0';
                    toastEl.style.transform = 'translateY(-12px) scale(0.96)';
                    setTimeout(function() {
                        if (toastEl && toastEl.parentElement) {
                            toastEl.remove();
                        }
                    }, 300);
                };
            })();
        </script>
    @endif
</div>

<script>
// Dynamic showToast function for JavaScript calls
window.showToast = function(options, fallbackType) {
    if (typeof options === 'string') {
        options = { message: options, type: fallbackType || 'success' };
    }
    if (!options || !options.message) return;
    var container = document.getElementById('global-toast-container');
    if (!container) return;

    var type = options.type || 'success';
    var isSuccess = type === 'success';
    var isError   = type === 'error';
    var isWarning = type === 'warning';

    var borderColor = isSuccess ? '#a7f3d0' : (isError ? '#fecdd3' : (isWarning ? '#fde68a' : '#bae6fd'));
    var iconBg      = isSuccess ? '#d1fae5' : (isError ? '#ffe4e6' : (isWarning ? '#fef3c7' : '#e0f2fe'));
    var iconColor   = isSuccess ? '#059669' : (isError ? '#e11d48' : (isWarning ? '#d97706' : '#0284c7'));
    var titleColor  = isSuccess ? '#064e3b' : (isError ? '#881337' : (isWarning ? '#78350f' : '#0c4a6e'));
    var barColor    = isSuccess ? '#10b981' : (isError ? '#f43f5e' : (isWarning ? '#f59e0b' : '#0ea5e9'));
    var title       = options.title || (isSuccess ? 'Berhasil!' : (isError ? 'Terjadi Kesalahan' : (isWarning ? 'Perhatian' : 'Informasi')));

    var iconSvg = isSuccess 
        ? '<svg style="width: 1.125rem; height: 1.125rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>'
        : (isError 
            ? '<svg style="width: 1.125rem; height: 1.125rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>'
            : '<svg style="width: 1.125rem; height: 1.125rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>');

    var msgHtml = String(options.message || '').replace(/\n/g, '<br>');

    var toast = document.createElement('div');
    toast.style.cssText = 'pointer-events: auto; position: relative; overflow: hidden; background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(12px); border-radius: 1rem; border: 1.5px solid ' + borderColor + '; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1); padding: 1rem; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); opacity: 0; transform: translateY(-8px);';
    toast.innerHTML = '<div style="display: flex; align-items: flex-start; gap: 0.75rem;">'
        + '<div style="width: 2rem; height: 2rem; border-radius: 0.75rem; background: ' + iconBg + '; color: ' + iconColor + '; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 0.125rem;">' + iconSvg + '</div>'
        + '<div style="flex: 1; min-width: 0; padding-right: 0.5rem;"><h5 style="font-size: 0.8125rem; font-weight: 700; color: ' + titleColor + '; margin: 0; line-height: 1.25;">' + title + '</h5><p style="font-size: 0.75rem; color: #475569; margin: 0.25rem 0 0 0; line-height: 1.4;">' + msgHtml + '</p></div>'
        + '<button type="button" style="color: #94a3b8; background: transparent; border: none; cursor: pointer; padding: 0.25rem; border-radius: 0.5rem; flex-shrink: 0;"><svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>'
        + '</div>'
        + '<div style="position: absolute; bottom: 0; left: 0; right: 0; height: 3px; background: #f1f5f9; overflow: hidden;"><div class="toast-bar" style="height: 100%; width: 100%; background: ' + barColor + '; transition: width 0.05s linear;"></div></div>';

    container.appendChild(toast);
    setTimeout(function() {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    }, 10);

    var closeBtn = toast.querySelector('button');
    var bar = toast.querySelector('.toast-bar');
    var totalMs = options.duration || 5000;
    var stepMs = 50;
    var remaining = totalMs;
    var isPaused = false;

    toast.addEventListener('mouseenter', function() { isPaused = true; });
    toast.addEventListener('mouseleave', function() { isPaused = false; });

    var timer = setInterval(function() {
        if (isPaused) return;
        remaining -= stepMs;
        if (bar) bar.style.width = Math.max(0, (remaining / totalMs) * 100) + '%';
        if (remaining <= 0) {
            clearInterval(timer);
            dismiss();
        }
    }, stepMs);

    function dismiss() {
        clearInterval(timer);
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-12px) scale(0.96)';
        setTimeout(function() { toast.remove(); }, 300);
    }

    if (closeBtn) closeBtn.onclick = dismiss;
};

// Also listen to window event: window.dispatchEvent(new CustomEvent('toast', { detail: { ... } }))
window.addEventListener('toast', function(e) {
    if (e.detail) window.showToast(e.detail);
});
</script>
