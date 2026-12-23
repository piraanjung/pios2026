{{-- JS ร่วมของแผนที่ถังขยะ (MapLibre Earth-style) ต้องใส่ใน section script (หลัง jQuery/select2/bootstrap) --}}
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script>
    (() => {
        if (typeof maplibregl === 'undefined') return;

        const cfg = @json($mapCfg);
        const NONE = 'none';
        const NORMAL_COLOR = '#167d69';
        const PAID_COLOR = '#16a34a';
        const PENDING_COLOR = '#f59e0b';
        const byId = id => document.getElementById(id);
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]);
        const TRASH_BIN_SVG = `<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5.5 7h13l-1.1 12a2 2 0 0 1-2 1.8H8.6A2 2 0 0 1 6.6 19L5.5 7Z" fill="currentColor" stroke="none"/><path d="M4.5 5h15" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><path d="M9.3 5V3.7h5.4V5" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M10.3 10.5v6.8M13.7 10.5v6.8" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" opacity=".45"/></svg>`;

        const mapEl = byId('map');
        const lat = parseFloat(mapEl.dataset.latitude), lng = parseFloat(mapEl.dataset.longitude);
        const DEFAULT_CENTER = Number.isFinite(lat) && Number.isFinite(lng) ? [lng, lat] : [100.5018, 13.7563];

        const stage = byId('mapStage'), hint = byId('mapHint');
        const placeTool = byId('placeBinTool');
        const fitBtn = byId('fitAllBinsButton');
        const modalEl = byId('binModal');
        // ย้าย modal เข้าไปใน map-stage เพื่อให้แสดงได้ตอนเปิด fullscreen (top layer)
        if (stage && modalEl && modalEl.parentElement !== stage) {
            stage.appendChild(modalEl);
        }
        const modal = (window.bootstrap && bootstrap.Modal)
            ? new bootstrap.Modal(modalEl)
            : { show: () => { $('#binModal').modal('show'); }, hide: () => { $('#binModal').modal('hide'); } };
        const toastEl = byId('mapToast');
        let toastTimer = null;

        function showToast(text) {
            if (!toastEl) return;
            toastEl.textContent = text;
            toastEl.classList.add('show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2200);
        }
        function showHint(text) { hint.textContent = text; hint.hidden = !text; }

        // ---------- MapLibre Earth-style map ----------
        const map = new maplibregl.Map({
            container: 'map',
            style: {
                version: 8,
                sources: {
                    'tile-hybrid': { type: 'raster', tiles: ['https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}'], tileSize: 256, maxzoom: 20, attribution: 'Google Satellite Hybrid' },
                    'tile-esri': { type: 'raster', tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'], tileSize: 256, maxzoom: 19, attribution: 'Esri World Imagery' },
                    'tile-osm': { type: 'raster', tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'], tileSize: 256, maxzoom: 19, attribution: '© OpenStreetMap' },
                    'terrain-dem': { type: 'raster-dem', tiles: ['https://s3.amazonaws.com/elevation-tiles-prod/terrarium/{z}/{x}/{y}.png'], encoding: 'terrarium', tileSize: 256, maxzoom: 15 }
                },
                layers: [
                    { id: 'layer-hybrid', type: 'raster', source: 'tile-hybrid', layout: { visibility: 'visible' } },
                    { id: 'layer-esri', type: 'raster', source: 'tile-esri', layout: { visibility: 'none' } },
                    { id: 'layer-osm', type: 'raster', source: 'tile-osm', layout: { visibility: 'none' } }
                ]
            },
            center: DEFAULT_CENTER,
            zoom: 17,
            pitch: 40,
            bearing: 0,
            maxPitch: 75,
            antialias: true
        });
        map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'bottom-right');
        map.addControl(new maplibregl.ScaleControl({ maxWidth: 120, unit: 'metric' }), 'bottom-left');
        map.on('load', () => { if (map.getCanvas()) map.getCanvas().style.cursor = 'crosshair'; });
        let is3DEnabled = true;
        const TERRAIN_EXAGGERATION = 1.8;

        function applyTerrain() {
            if (!map.getSource('terrain-dem')) return;
            try {
                if (is3DEnabled) {
                    map.setTerrain({ source: 'terrain-dem', exaggeration: TERRAIN_EXAGGERATION });
                } else {
                    map.setTerrain(null);
                }
            } catch (err) {}
        }
        map.on('load', () => applyTerrain());
        map.on('mousemove', e => {
            const el = byId('mapCursorLatLng');
            if (el) el.textContent = `${e.lngLat.lat.toFixed(6)}, ${e.lngLat.lng.toFixed(6)}`;
        });
        map.on('zoom', () => {
            const el = byId('mapZoomVal');
            if (el) el.textContent = map.getZoom().toFixed(1);
        });
        map.on('pitch', () => {
            const el = byId('mapPitchVal');
            if (el) el.textContent = `${Math.round(map.getPitch())}°`;
        });

        function setTileMode(mode) {
            const layerByMode = { satlabel: 'layer-hybrid', sat: 'layer-esri', street: 'layer-osm' };
            const activeLayer = layerByMode[mode] || layerByMode.satlabel;
            Object.values(layerByMode).forEach(layerId => {
                if (map.getLayer(layerId)) {
                    map.setLayoutProperty(layerId, 'visibility', layerId === activeLayer ? 'visible' : 'none');
                }
            });
            const buttons = { satlabel: byId('btnTileSatLabel'), sat: byId('btnTileSat'), street: byId('btnTileStreet') };
            Object.entries(buttons).forEach(([key, btn]) => {
                if (!btn) return;
                btn.classList.toggle('btn-primary', key === mode);
                btn.classList.toggle('btn-outline-secondary', key !== mode);
                btn.classList.toggle('active', key === mode);
            });
        }
        byId('btnTileSatLabel')?.addEventListener('click', () => setTileMode('satlabel'));
        byId('btnTileSat')?.addEventListener('click', () => setTileMode('sat'));
        byId('btnTileStreet')?.addEventListener('click', () => setTileMode('street'));

        byId('btnMap3D')?.addEventListener('click', function () {
            is3DEnabled = !is3DEnabled;
            applyTerrain();
            map.easeTo({ pitch: is3DEnabled ? 40 : 0, duration: 500 });
            const lbl = byId('lblMap3D');
            if (lbl) lbl.textContent = is3DEnabled ? 'เปิด' : 'ปิด';
            this.classList.toggle('btn-dark', is3DEnabled);
            this.classList.toggle('btn-outline-dark', !is3DEnabled);
        });

        // ---------- ตัวกรองตามเหตุแจ้ง ----------
        const types = new Map();
        types.set(NONE, { name: 'ปกติ (ไม่มีเหตุแจ้ง)', color: NORMAL_COLOR });
        (cfg.issueTypes || []).forEach(t => types.set('i' + t.id, { name: t.name, color: t.color || '#dc2626' }));
        const active = new Set(types.keys());
        let entries = [];      // {marker, key, point:[lng,lat], bin}
        let currentBins = [];

        const keyOf = bin => bin.issue ? 'i' + bin.issue.type_id : NONE;

        // สถานะค่าธรรมเนียม: paid = ชำระแล้ว (เขียว), อื่นๆ/pending = ยังไม่ชำระ (เหลือง)
        const paymentStatusOf = bin => {
            const sub = Array.isArray(bin.subscriptions) ? (bin.subscriptions[0] || null) : null;
            if (!sub) return 'pending';
            const status = String(sub.status || '').toLowerCase();
            if (status === 'paid') return 'paid';
            const annual = Number(sub.annual_fee || 0);
            const paidAmt = Number(sub.total_paid_amt || 0);
            if (annual > 0 && paidAmt >= annual) return 'paid';
            return 'pending';
        };

        const colorPinElement = (color, label) => {
            const el = document.createElement('div');
            el.className = 'map-bin-pin';
            el.style.setProperty('--pin-color', color);
            el.innerHTML = `<span class="pin-badge"><span class="pin-emoji">${TRASH_BIN_SVG}</span></span>${label ? `<span class="pin-label">${esc(label)}</span>` : ''}`;
            return el;
        };
        const newPinElement = () => {
            const el = document.createElement('div');
            el.className = 'map-bin-pin is-new';
            el.innerHTML = `<span class="pin-badge"><span class="pin-emoji">${TRASH_BIN_SVG}</span></span><span class="pin-label">ถังใหม่</span>`;
            return el;
        };

        const renderFilter = () => {
            const counts = {};
            entries.forEach(e => counts[e.key] = (counts[e.key] || 0) + 1);
            byId('issueFilter').innerHTML = [...types].map(([k, t]) => `
                <span class="map-chip ${active.has(k) ? '' : 'off'}" data-key="${esc(k)}" role="button" title="กดเพื่อแสดง/ซ่อน">
                    <span class="dot" style="background:${esc(t.color)}"></span>${esc(t.name)} <span class="cnt">${counts[k] || 0}</span>
                </span>`).join('');
        };
        const applyFilter = () => {
            entries.forEach(e => active.has(e.key) ? e.marker.addTo(map) : e.marker.remove());
            renderFilter();
        };
        byId('issueFilter').addEventListener('click', ev => {
            const chip = ev.target.closest('.map-chip');
            if (!chip) return;
            const k = chip.dataset.key;
            active.has(k) ? active.delete(k) : active.add(k);
            applyFilter();
        });

        // ---------- โหลดถัง ----------
        const loadBins = () => fetch(cfg.mapUrl, { headers: { Accept: 'application/json' } })
            .then(r => { if (!r.ok) throw new Error('โหลดตำแหน่งถังไม่สำเร็จ'); return r.json(); })
            .then(bins => {
                currentBins = Array.isArray(bins) ? bins : [];
                entries.forEach(e => e.marker.remove());
                entries = [];
                currentBins.forEach(bin => {
                    const latNum = Number(bin.latitude), lngNum = Number(bin.longitude);
                    if (bin.latitude === null || bin.longitude === null || !Number.isFinite(latNum) || !Number.isFinite(lngNum)) return;
                    const key = keyOf(bin);
                    if (!types.has(key)) { types.set(key, { name: bin.issue.name, color: bin.issue.color || '#dc2626' }); active.add(key); }
                    const t = types.get(key);
                    const u = bin.user || {};
                    const name = `${u.firstname ?? ''} ${u.lastname ?? ''}`.trim() || 'ไม่พบข้อมูลสมาชิก';
                    const addr = [u.address, u.user_subzone?.subzone_name && 'บ้าน ' + u.user_subzone.subzone_name, u.user_zone?.zone_name && 'หมู่ ' + u.user_zone.zone_name].filter(Boolean).join(' ');

                    // สีหมุด: เหตุแจ้ง > (มีข้อมูล subscriptions ? สถานะชำระ : สีปกติ)
                    const hasSubscriptionsInfo = Array.isArray(bin.subscriptions);
                    const payStatus = paymentStatusOf(bin);
                    const paymentColor = payStatus === 'paid' ? PAID_COLOR : PENDING_COLOR;
                    const pinColor = bin.issue ? t.color : (hasSubscriptionsInfo ? paymentColor : t.color);
                    const payText = payStatus === 'paid' ? 'ชำระแล้ว' : 'ยังไม่ชำระ';
                    const payDot = `<span class="d-inline-block rounded-circle me-1" style="width:9px;height:9px;background:${paymentColor};"></span>`;

                    const issueHtml = bin.issue
                        ? `<div class="mt-1"><span class="badge" style="background:${esc(t.color)}">${esc(bin.issue.name)}</span> <small>(${esc(bin.issue.status)})</small>${bin.issue.description ? '<div><small>' + esc(bin.issue.description) + '</small></div>' : ''}</div>`
                        : '';
                    const extra = typeof window.binMapPopupExtra === 'function' ? window.binMapPopupExtra(bin, esc) : '';
                    const html = `<strong>${esc(bin.bin_code)}</strong>
                        <div>สมาชิก: ${esc(name)}</div>
                        <div>ที่อยู่: ${esc(addr || '-')}</div>
                        <div>สถานะถัง: ${esc(bin.status)}</div>
                        <div>ค่าธรรมเนียมปีนี้: ${payDot}<span style="color:${paymentColor};font-weight:700;">${payText}</span></div>${extra}${issueHtml}`;
                    const marker = new maplibregl.Marker({ element: colorPinElement(pinColor, bin.bin_code), anchor: 'bottom' })
                        .setLngLat([lngNum, latNum])
                        .setPopup(new maplibregl.Popup({ offset: 24 }).setHTML(html))
                        .addTo(map);
                    entries.push({ marker, key, point: [lngNum, latNum], bin });
                });
                fitBtn.disabled = entries.length === 0;
                applyFilter();
            })
            .catch(e => showHint(e.message));

        fitBtn.addEventListener('click', () => {
            const pts = entries.filter(e => active.has(e.key)).map(e => e.point);
            if (!pts.length) return;
            if (pts.length === 1) {
                map.flyTo({ center: pts[0], zoom: 17, pitch: is3DEnabled ? 40 : 0 });
                return;
            }
            const bounds = new maplibregl.LngLatBounds();
            pts.forEach(p => bounds.extend(p));
            map.fitBounds(bounds, { padding: 50, maxZoom: 18, pitch: is3DEnabled ? 40 : 0 });
        });

        // ---------- ปักหมุดอัตโนมัติเมื่อคลิกแผนที่ → modal ----------
        let placing = true, pin = null, saved = false;
        stage.classList.add('placing');
        const setPlacing = on => {
            placing = !!on;
            placeTool?.classList.toggle('active', placing);
            placeTool?.setAttribute('aria-pressed', String(placing));
            stage.classList.toggle('placing', placing);
            if (map.getCanvas()) map.getCanvas().style.cursor = placing ? 'crosshair' : '';
            if (placing) {
                showHint('คลิกบนแผนที่เพื่อปักหมุดตำแหน่งถัง');
            } else {
                showHint('');
            }
        };
        placeTool?.addEventListener('click', () => setPlacing(!placing));

        const memberSel = $('#member_id'), binSel = $('#bin_ids');
        memberSel.select2({ dropdownParent: $('#binModal'), width: '100%', placeholder: 'ค้นหา / เลือกสมาชิก', data: cfg.members || [] });
        binSel.select2({ dropdownParent: $('#binModal'), width: '100%', placeholder: 'เลือกรหัสถัง', closeOnSelect: false, data: [] });
        byId('noMemberNote').hidden = (cfg.members || []).length > 0;

        const loadBinOptions = async () => {
            binSel.empty().trigger('change');
            if (cfg.optionsNeedMember && !memberSel.val()) return;
            const url = cfg.optionsUrl + (cfg.optionsNeedMember ? '?member_id=' + encodeURIComponent(memberSel.val()) : '');
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const opts = res.ok ? await res.json() : [];
            const ownedIds = [];
            const add = o => {
                if (o.children) {
                    const g = $('<optgroup>').attr('label', o.text);
                    o.children.forEach(c => {
                        g.append(new Option(c.text, c.id));
                        if (String(c.id).startsWith('bin:')) ownedIds.push(String(c.id));
                    });
                    binSel.append(g);
                } else {
                    binSel.append(new Option(o.text, o.id));
                }
            };
            opts.forEach(add);

            // default เลือกถังที่ผูกอยู่แล้วของสมาชิก (ถ้ามี)
            if (ownedIds.length) {
                binSel.val(ownedIds).trigger('change');
            } else {
                binSel.val(null).trigger('change');
            }

            byId('binOptEmpty')?.remove();
            if (!binSel.find('option').length) {
                byId('binOptNote').insertAdjacentHTML('beforebegin', '<div class="text-warning text-xs mb-1" id="binOptEmpty">ไม่มีถังที่ลงทะเบียนไว้และยังไม่ได้ผูก</div>');
            }
        };
        memberSel.on('change', () => {
            const selectedId = memberSel.val();
            const member = (cfg.members || []).find(m => String(m.id) === String(selectedId));
            const locInput = byId('location_description');
            if (member && locInput) {
                locInput.value = member.address || '';
            }
            if (cfg.optionsNeedMember) loadBinOptions();
        });

        const removePin = () => { if (pin) { pin.remove(); pin = null; } };
        map.on('click', ev => {
            const target = ev.originalEvent && ev.originalEvent.target;
            if (target && target.closest && target.closest('.maplibregl-marker, .map-bin-pin')) return;

            // คลิกแผนที่ = ปักหมุดถังขยะ + เปิด modal ผูกสมาชิกทันที (auto)
            removePin();
            const pinLat = ev.lngLat.lat, pinLng = ev.lngLat.lng;
            pin = new maplibregl.Marker({ element: newPinElement(), anchor: 'bottom' })
                .setLngLat([pinLng, pinLat])
                .addTo(map);
            saved = false;
            showHint('');
            byId('binFormError').hidden = true;
            memberSel.val('').trigger('change');
            byId('location_description').value = '';
            byId('pin_lat').value = pinLat.toFixed(7);
            byId('pin_lng').value = pinLng.toFixed(7);
            loadBinOptions();
            modal.show();
            // เปิด dropdown ค้นหาสมาชิกของ Select2 หลัง modal แสดงเสร็จ
            setTimeout(() => { try { memberSel.select2('open'); } catch (err) {} }, 350);
        });
        modalEl.addEventListener('shown.bs.modal', () => {
            try { memberSel.select2('open'); } catch (err) {}
            setTimeout(() => { try { memberSel.select2('open'); } catch (err) {} }, 250);
        });
        modalEl.addEventListener('hidden.bs.modal', () => { if (!saved) removePin(); });

        byId('mapBinForm').addEventListener('submit', async () => {
            const err = byId('binFormError'), btn = byId('binSubmit');
            const refs = binSel.val() || [];
            const savedPoint = [parseFloat(byId('pin_lng').value), parseFloat(byId('pin_lat').value)];
            if (!memberSel.val()) { err.textContent = 'กรุณาเลือกสมาชิก'; err.hidden = false; return; }
            if (!refs.length) { err.textContent = 'กรุณาเลือกถังอย่างน้อย 1 ใบ'; err.hidden = false; return; }
            btn.disabled = true;
            try {
                const res = await fetch(cfg.storeUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                    body: JSON.stringify({
                        member_id: memberSel.val(), refs,
                        latitude: byId('pin_lat').value, longitude: byId('pin_lng').value,
                        location_description: byId('location_description').value || null
                    })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const first = data.errors ? Object.values(data.errors).flat()[0] : null;
                    throw new Error(first || data.message || 'บันทึกไม่สำเร็จ');
                }
                saved = true;
                removePin();
                modal.hide();
                await loadBins();
                if (Number.isFinite(savedPoint[0]) && Number.isFinite(savedPoint[1])) {
                    map.flyTo({ center: savedPoint, zoom: Math.max(map.getZoom(), 18), pitch: is3DEnabled ? 40 : 0 });
                }
                showHint(data.message || 'บันทึกเรียบร้อย');
                showToast(data.message || 'บันทึกเรียบร้อย');
                setTimeout(() => !placing && showHint(''), 4000);
            } catch (e) {
                err.textContent = e.message; err.hidden = false;
            } finally {
                btn.disabled = false;
            }
        });

        // ---------- View controls (fullscreen / reset / my location) ----------
        const fsBtn = byId('fullscreenMapButton');
        const fsIcon = byId('fullscreenMapIcon');
        const fsLabel = byId('fullscreenMapLabel');

        function refreshMapSize() {
            if (!map) return;
            map.resize();
            setTimeout(() => map.resize(), 120);
            setTimeout(() => map.resize(), 350);
        }
        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(() => requestAnimationFrame(() => map && map.resize())).observe(stage);
        }
        function setStageFullscreen(on) {
            stage.classList.toggle('is-fullscreen', !!on);
            if (fsIcon) fsIcon.className = on ? 'fas fa-compress' : 'fas fa-expand';
            if (fsLabel) fsLabel.textContent = on ? 'ออกเต็มจอ' : 'เต็มจอ';
            refreshMapSize();
        }
        function handleFullscreenChange() {
            const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
            setStageFullscreen(fsEl === stage);
        }
        fsBtn?.addEventListener('click', function () {
            const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
            const currentlyFullscreen = fsEl === stage || stage.classList.contains('is-fullscreen');
            if (currentlyFullscreen) {
                if (fsEl === stage) {
                    try {
                        const exitFn = document.exitFullscreen || document.webkitExitFullscreen;
                        if (exitFn) exitFn.call(document);
                    } catch (err) {}
                }
                setStageFullscreen(false);
                return;
            }
            setStageFullscreen(true);
            try {
                if (stage.requestFullscreen) {
                    const p = stage.requestFullscreen();
                    if (p && p.catch) p.catch(() => {});
                } else if (stage.webkitRequestFullscreen) {
                    stage.webkitRequestFullscreen();
                }
            } catch (err) {}
        });
        document.addEventListener('fullscreenchange', handleFullscreenChange);
        document.addEventListener('webkitfullscreenchange', handleFullscreenChange);
        window.addEventListener('resize', refreshMapSize);

        byId('btnMapResetView')?.addEventListener('click', function () {
            map.flyTo({ center: DEFAULT_CENTER, zoom: 17, pitch: is3DEnabled ? 40 : 0, bearing: 0 });
        });

        let myLocationMarker = null;
        byId('btnMapMyLocation')?.addEventListener('click', function () {
            if (!navigator.geolocation) { showToast('เบราว์เซอร์ไม่รองรับ GPS'); return; }
            navigator.geolocation.getCurrentPosition(function (pos) {
                const latV = pos.coords.latitude, lngV = pos.coords.longitude;
                map.flyTo({ center: [lngV, latV], zoom: 17, pitch: is3DEnabled ? 40 : 0 });
                if (myLocationMarker) myLocationMarker.remove();
                const locEl = document.createElement('div');
                locEl.style.cssText = 'width:18px;height:18px;border-radius:50%;background:#3b82f6;border:3px solid #fff;box-shadow:0 0 0 4px rgba(59,130,246,.35);';
                myLocationMarker = new maplibregl.Marker({ element: locEl })
                    .setLngLat([lngV, latV])
                    .setPopup(new maplibregl.Popup({ offset: 16 }).setHTML('คุณอยู่ที่นี่ (ความแม่นยำ ±' + Math.round(pos.coords.accuracy) + ' ม.)'))
                    .addTo(map);
                myLocationMarker.togglePopup();
            }, function (err) {
                showToast('ไม่สามารถระบุตำแหน่งได้: ' + err.message);
            }, { enableHighAccuracy: true, timeout: 10000 });
        });

        // ---------- ค้นหาสถานที่ / รหัสถัง / ชื่อสมาชิก ----------
        async function performSearch(query) {
            const q = (query || '').trim();
            const box = byId('mapSearchResults');
            if (!box) return;
            if (!q) { box.classList.remove('show'); return; }

            const results = [];
            currentBins.forEach(bin => {
                const u = bin.user || {};
                const haystack = `${bin.bin_code || ''} ${u.firstname || ''} ${u.lastname || ''}`.toLowerCase();
                if (haystack.includes(q.toLowerCase()) && bin.latitude !== null && bin.longitude !== null) {
                    results.push({
                        label: '🗑️ ' + bin.bin_code + ' - ' + `${u.firstname || ''} ${u.lastname || ''}`.trim(),
                        lng: Number(bin.longitude), lat: Number(bin.latitude), zoom: 18
                    });
                }
            });
            try {
                const url = `https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=th&q=${encodeURIComponent(q)}`;
                const res = await fetch(url, { headers: { 'Accept-Language': 'th,en' } });
                const places = await res.json();
                (places || []).forEach(p => results.push({
                    label: '📍 ' + p.display_name, lng: parseFloat(p.lon), lat: parseFloat(p.lat), zoom: 16.5
                }));
            } catch (err) {}

            if (!results.length) {
                box.innerHTML = `<div class="map-search-item text-muted">ไม่พบผลลัพธ์สำหรับ "${esc(q)}"</div>`;
            } else {
                box.innerHTML = results.map((r, idx) => `<div class="map-search-item" data-idx="${idx}">${esc(r.label)}</div>`).join('');
                box.querySelectorAll('.map-search-item[data-idx]').forEach(el => {
                    el.addEventListener('click', () => {
                        const item = results[parseInt(el.dataset.idx, 10)];
                        if (!item) return;
                        map.flyTo({ center: [item.lng, item.lat], zoom: item.zoom, pitch: is3DEnabled ? 40 : 0 });
                        box.classList.remove('show');
                    });
                });
            }
            box.classList.add('show');
        }
        const searchInput = byId('mapPlaceSearch');
        byId('btnMapPlaceSearch')?.addEventListener('click', () => performSearch(searchInput ? searchInput.value : ''));
        searchInput?.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); performSearch(this.value); }
        });

        renderFilter();
        loadBins();
    })();
</script>

