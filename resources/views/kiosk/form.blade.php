@php
    $defaultOrgLat = old('lat', $kiosk->lat ?? ($org?->lat ?? '13.756300'));
    $defaultOrgLng = old('lng', $kiosk->lng ?? ($org?->lng ?? '100.501800'));
@endphp
<div class="row">
    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="lat" class="form-label fw-semibold">Latitude (ละติจูด) <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="lat" name="lat"
                   value="{{ $defaultOrgLat }}" placeholder="เลือกจุดบนแผนที่" required>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="lng" class="form-label fw-semibold">Longitude (ลองจิจูด) <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="lng" name="lng"
                   value="{{ $defaultOrgLng }}" placeholder="เลือกจุดบนแผนที่" required>
        </div>
    </div>
</div>

<div class="row mt-2">
    <div class="col-12">
        <div class="card border shadow-none">
            <div class="card-header bg-light pb-2 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">📍 ระบุตำแหน่งบนแผนที่ (คลิก หรือ ลากหมุดเพื่อปรับพิกัด)</h6>
                <button type="button" class="btn btn-xs btn-outline-primary mb-0" onclick="useCurrentGpsLocation()">
                    <i class="fas fa-crosshairs me-1"></i> ใช้พิกัด GPS ปัจจุบัน
                </button>
            </div>
            <div class="card-body p-2">
                <div id="editKioskMap" style="height: 380px; width: 100%; border-radius: 8px;"></div>
            </div>
        </div>
    </div>
</div>

@include('kiosk._leaflet_layers')

<script>
    let editMap, editMarker;

    document.addEventListener('DOMContentLoaded', function () {
        const latEl = document.getElementById('lat');
        const lngEl = document.getElementById('lng');
        const initLat = parseFloat(latEl.value) || {{ is_numeric($org?->lat) ? (float) $org->lat : 13.7563 }};
        const initLng = parseFloat(lngEl.value) || {{ is_numeric($org?->lng) ? (float) $org->lng : 100.5018 }};

        editMap = createKioskLeafletMap('editKioskMap', initLat, initLng, 17, {
            onSelectPlace: function ({ lat, lng }) {
                if (editMarker) {
                    editMarker.setLatLng([lat, lng]);
                }
                latEl.value = lat.toFixed(6);
                lngEl.value = lng.toFixed(6);
            }
        });

        editMarker = L.marker([initLat, initLng], { draggable: true }).addTo(editMap);
        editMarker.on('dragend', function () {
            const pos = editMarker.getLatLng();
            latEl.value = pos.lat.toFixed(6);
            lngEl.value = pos.lng.toFixed(6);
        });

        editMap.on('click', function (e) {
            editMarker.setLatLng(e.latlng);
            latEl.value = e.latlng.lat.toFixed(6);
            lngEl.value = e.latlng.lng.toFixed(6);
        });

        const syncFromInputs = () => {
            const lt = parseFloat(latEl.value);
            const lg = parseFloat(lngEl.value);
            if (!isNaN(lt) && !isNaN(lg)) {
                editMarker.setLatLng([lt, lg]);
                editMap.panTo([lt, lg]);
            }
        };
        latEl.addEventListener('change', syncFromInputs);
        lngEl.addEventListener('change', syncFromInputs);
    });

    function useCurrentGpsLocation() {
        if (!navigator.geolocation) {
            alert('เบราว์เซอร์ไม่รองรับ Geolocation');
            return;
        }
        navigator.geolocation.getCurrentPosition(pos => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            document.getElementById('lat').value = lat.toFixed(6);
            document.getElementById('lng').value = lng.toFixed(6);
            if (editMarker && editMap) {
                editMarker.setLatLng([lat, lng]);
                editMap.setView([lat, lng], 18);
            }
        }, () => alert('ไม่สามารถดึงพิกัด GPS ได้'));
    }
</script>
