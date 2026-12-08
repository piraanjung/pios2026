@php
    $isSuperAdmin = auth()->check() && auth()->user()->hasRole('Super Admin');
    $tourManifest = \App\Models\PageTour::cachedManifest();
@endphp

{{-- ปุ่มช่วยแนะนำหน้าจอแบบ Lazy-Load (ไม่โหลด JS จนกว่าจะกดหรือมี ?tour= ใน URL) --}}
<div id="envsogoHelpFloating" class="d-flex align-items-center flex-wrap gap-1 justify-content-end" style="position: fixed; right: 16px; bottom: 16px; z-index: 1040;">
    @if($isSuperAdmin)
        <button type="button" id="btnRecordPageTour" class="btn btn-sm btn-danger rounded-pill shadow-sm px-3 mb-0" onclick="launchEnvsogoRecorder('record')" title="อัดขั้นตอนการใช้งานหน้านี้สำหรับทำคู่มือสอน">
            <i class="fas fa-circle me-1" style="font-size:9px;"></i> อัดวิธีใช้หน้านี้
        </button>
        <button type="button" id="btnEditPageTour" class="btn btn-sm btn-warning text-dark rounded-pill shadow-sm px-3 mb-0 fw-bold" onclick="launchEnvsogoRecorder('edit')" title="แก้ไข / เพิ่ม / ลบ ขั้นตอนการสอนหน้านี้">
            <i class="fas fa-sliders-h me-1"></i> แก้ไขสอน
        </button>
        <a href="{{ route('admin.tours.index') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark bg-white rounded-pill shadow-sm px-2 mb-0" title="จัดการทัวร์สอนใช้งานทุกหน้า">
            <i class="fas fa-cog"></i>
        </a>
    @endif

    <button type="button" id="btnStartPageTour" class="btn btn-sm btn-dark rounded-pill shadow-sm px-3 mb-0 d-none" onclick="launchEnvsogoTour()" title="แนะนำการใช้งานหน้านี้ทีละขั้น">
        <i class="fas fa-compass text-info me-1"></i> สอนใช้หน้านี้
    </button>
    <a href="{{ route('manual.index') }}" target="_blank" rel="noopener" class="btn btn-sm btn-white border rounded-pill shadow-sm px-3 mb-0 text-primary fw-bold" title="เปิดคู่มือระบบแบบเว็บไซต์">
        <i class="fas fa-book-open me-1"></i> คู่มือ
    </a>
</div>

<script>
    (function () {
        var tourRoutes = [
            /\/invoice\/zone_create\//,
            /\/invoice\/?$/,
            /\/owepaper\/index/,
            /\/cutmeter\/?$/,
            /\/tabwater\/members(\/add)?\/?$/,
            /\/tabwater\/adjustments\/?$/,
            /\/reports\/owe/,
            /\/admin\/users(\/create|\/\d+\/edit)?\/?$/,
            /\/admin\/budgetyear/,
            /\/admin\/invoice_period/,
            /\/admin\/settings/,
            /\/admin\/metertype\/?$/,
            /\/admin\/meter_rates\/?$/,
            /\/admin\/zone\/?$/,
            /\/admin\/undertaker_subzone\/?$/,
            /\/admin\/workflows\/?$/,
            /\/payment\/?$/,
            /\/admin\/welfare\/(dashboard|config|collections|members\/add)/,
            /\/keptkayas\/(kiosks\/dashboard|tbank\/prices|settings|purchase\/select-route|sell\/form|batches|annual-payments)/
        ];
        var customPatterns = @json($tourManifest['active_patterns'] ?? []);
        var path = window.location.pathname;
        var normPath = '/' + path.replace(/^\/+|\/+$/g, '').replace(/\/\d+(?=\/|$)/g, '/*');

        function matchesCustomPattern(pattern, p) {
            var escaped = pattern.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '[^/]+');
            return new RegExp('^' + escaped + '$').test(p);
        }

        var hasTour = tourRoutes.some(function (rx) { return rx.test(path); }) ||
            customPatterns.some(function (pat) { return matchesCustomPattern(pat, normPath); });

        if (hasTour) {
            var btn = document.getElementById('btnStartPageTour');
            if (btn) btn.classList.remove('d-none');
        }

        window.launchEnvsogoTour = function (forcedKey) {
            if (window.EnvsogoTour) {
                window.EnvsogoTour.start(forcedKey);
                return;
            }
            var s = document.createElement('script');
            s.src = "{{ asset('js/envsogo-tour.js') }}?v=4";
            s.onload = function () {
                if (window.EnvsogoTour) window.EnvsogoTour.start(forcedKey);
            };
            document.body.appendChild(s);
        };

        @if($isSuperAdmin)
        window.launchEnvsogoRecorder = function (action) {
            function runAction() {
                if (!window.EnvsogoTourRecorder) return;
                if (action === 'edit') window.EnvsogoTourRecorder.openEditor();
                else window.EnvsogoTourRecorder.startRecording();
            }
            if (window.EnvsogoTourRecorder) {
                runAction();
                return;
            }
            var s = document.createElement('script');
            s.src = "{{ asset('js/envsogo-tour-recorder.js') }}?v=2";
            s.onload = runAction;
            document.body.appendChild(s);
        };

        // กรณีกำลังอัดค้างไว้แล้วหน้าโหลดใหม่ ให้โหลด recorder กลับมาแสดง Dock ต่ออัตโนมัติ
        try {
            var recRaw = sessionStorage.getItem('eg_rec_state::' + (normPath || '/'));
            if (recRaw && JSON.parse(recRaw).recording) {
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', function () { window.launchEnvsogoRecorder('resume'); });
                } else {
                    window.launchEnvsogoRecorder('resume');
                }
            }
        } catch (_) {}
        @endif

        var qs = new URLSearchParams(window.location.search);
        if (qs.get('tour') || sessionStorage.getItem('envsogo_active_tour')) {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () { window.launchEnvsogoTour(qs.get('tour')); });
            } else {
                window.launchEnvsogoTour(qs.get('tour'));
            }
        }
    })();
</script>
