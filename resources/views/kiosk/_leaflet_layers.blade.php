<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
    .leaflet-map-pseudo-fullscreen {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 99999 !important;
        border-radius: 0 !important;
        margin: 0 !important;
    }
    .leaflet-control-fullscreen-btn {
        background: #fff;
        color: #333;
        width: 34px;
        height: 34px;
        display: flex !important;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        text-decoration: none;
    }
    .leaflet-control-fullscreen-btn:hover {
        background: #f4f4f4;
        color: #000;
    }
    .kiosk-map-search-control {
        position: relative;
        width: 280px;
        max-width: calc(100vw - 115px);
        font-family: inherit;
    }
    .kiosk-map-search-box {
        display: flex;
        align-items: center;
        background: #fff;
        border: 2px solid rgba(0, 0, 0, 0.15);
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
        overflow: hidden;
    }
    .kiosk-map-search-input {
        flex: 1;
        border: none;
        outline: none;
        padding: 6px 10px;
        font-size: 13px;
        min-width: 0;
        color: #222;
        background: #fff;
    }
    .kiosk-map-search-btn {
        border: none;
        background: #0d6efd;
        color: #fff;
        padding: 6px 10px;
        cursor: pointer;
        font-size: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .kiosk-map-search-btn:hover {
        background: #0b5ed7;
    }
    .kiosk-map-clear-btn {
        border: none;
        background: transparent;
        color: #888;
        padding: 4px 6px;
        cursor: pointer;
        font-size: 13px;
        display: none;
    }
    .kiosk-map-search-results {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.16);
        max-height: 230px;
        overflow-y: auto;
        z-index: 1000;
        display: none;
    }
    .kiosk-map-search-item {
        padding: 8px 10px;
        border-bottom: 1px solid #f1f3f5;
        cursor: pointer;
        font-size: 12px;
        line-height: 1.35;
    }
    .kiosk-map-search-item:hover {
        background: #f0f7ff;
    }
    .kiosk-map-search-item:last-child {
        border-bottom: none;
    }
</style>
<script>
    window.createKioskLeafletMap = function (elementId, lat, lng, zoom, options = {}) {
        const osmStreet = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        });

        const satelliteHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            attribution: '© Google Satellite'
        });

        const esriSatellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles © Esri'
        });

        const mapInstance = L.map(elementId, {
            center: [lat, lng],
            zoom: zoom,
            layers: [osmStreet]
        });

        L.control.layers({
            '🗺️ แผนที่ถนน (Street)': osmStreet,
            '🛰️ ภาพถ่ายดาวเทียม (Hybrid)': satelliteHybrid,
            '🌍 ดาวเทียม (Esri)': esriSatellite
        }, null, { position: 'topright', collapsed: true }).addTo(mapInstance);

        // ปุ่มขยายแผนที่เต็มจอ (Fullscreen Toggle)
        const FullscreenControl = L.Control.extend({
            options: { position: 'topleft' },
            onAdd: function (map) {
                const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
                const btn = L.DomUtil.create('a', 'leaflet-control-fullscreen-btn', container);
                btn.href = '#';
                btn.title = 'ขยายเต็มจอ / ย่อกลับ';
                btn.innerHTML = '⛶';

                const mapEl = map.getContainer();
                let isPseudoFs = false;

                const syncUi = (active) => {
                    btn.innerHTML = active ? '✕' : '⛶';
                    btn.title = active ? 'ออกจากโหมดเต็มจอ' : 'ขยายเต็มจอ';
                    setTimeout(() => map.invalidateSize(), 150);
                };

                L.DomEvent.disableClickPropagation(container);
                L.DomEvent.on(btn, 'click', function (e) {
                    L.DomEvent.preventDefault(e);

                    if (document.fullscreenElement === mapEl) {
                        document.exitFullscreen().catch(() => {});
                        return;
                    }
                    if (isPseudoFs) {
                        isPseudoFs = false;
                        mapEl.classList.remove('leaflet-map-pseudo-fullscreen');
                        syncUi(false);
                        return;
                    }

                    if (mapEl.requestFullscreen) {
                        mapEl.requestFullscreen().catch(() => {
                            isPseudoFs = true;
                            mapEl.classList.add('leaflet-map-pseudo-fullscreen');
                            syncUi(true);
                        });
                    } else {
                        isPseudoFs = true;
                        mapEl.classList.add('leaflet-map-pseudo-fullscreen');
                        syncUi(true);
                    }
                });

                document.addEventListener('fullscreenchange', function () {
                    syncUi(document.fullscreenElement === mapEl);
                });

                document.addEventListener('keydown', function (ev) {
                    if (ev.key === 'Escape' && isPseudoFs) {
                        isPseudoFs = false;
                        mapEl.classList.remove('leaflet-map-pseudo-fullscreen');
                        syncUi(false);
                    }
                });

                return container;
            }
        });

        mapInstance.addControl(new FullscreenControl());

        // ค้นหาพิกัดจากชื่อสถานที่ / พิกัด (ฟรี 100% ผ่าน Nominatim & Photon OpenStreetMap)
        if (options.enableSearch !== false) {
            let searchPinMarker = null;

            const escHtml = (str) => String(str ?? '').replace(/[&<>"']/g, s => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[s]));

            const selectSearchLocation = (rLat, rLng, label) => {
                mapInstance.setView([rLat, rLng], 17, { animate: true });

                if (typeof options.onSelectPlace === 'function') {
                    options.onSelectPlace({ lat: rLat, lng: rLng, label });
                } else {
                    if (searchPinMarker) {
                        mapInstance.removeLayer(searchPinMarker);
                    }
                    const coordText = `${rLat.toFixed(6)}, ${rLng.toFixed(6)}`;
                    searchPinMarker = L.marker([rLat, rLng]).addTo(mapInstance);
                    searchPinMarker.bindPopup(`
                        <div style="min-width: 190px;">
                            <div class="fw-bold text-primary mb-1" style="font-size:13px;">📍 ${escHtml(label)}</div>
                            <div class="text-muted mb-2" style="font-size:12px;">พิกัด: <code>${coordText}</code></div>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2"
                                onclick="navigator.clipboard?.writeText('${coordText}'); this.innerText='✓ คัดลอกแล้ว';">
                                📋 คัดลอกพิกัด
                            </button>
                        </div>
                    `).openPopup();
                }
            };

            const geocodeFree = async (query) => {
                // 1. รองรับการวางพิกัดโดยตรง เช่น 16.9541, 104.1422
                const coordMatch = query.match(/^\s*([-+]?\d{1,2}\.\d+)\s*[,\s]\s*([-+]?\d{1,3}\.\d+)\s*$/);
                if (coordMatch) {
                    const pLat = parseFloat(coordMatch[1]);
                    const pLng = parseFloat(coordMatch[2]);
                    if (pLat >= -90 && pLat <= 90 && pLng >= -180 && pLng <= 180) {
                        return [{
                            lat: pLat,
                            lng: pLng,
                            title: `พิกัด ${pLat.toFixed(6)}, ${pLng.toFixed(6)}`,
                            subtitle: 'ตำแหน่งพิกัด GPS โดยตรง'
                        }];
                    }
                }

                const results = [];
                const seen = new Set();

                const pushItem = (rLat, rLng, title, subtitle) => {
                    const key = `${rLat.toFixed(4)},${rLng.toFixed(4)},${title}`;
                    if (seen.has(key)) return;
                    seen.add(key);
                    results.push({ lat: rLat, lng: rLng, title, subtitle });
                };

                // 2. Photon (Komoot OpenStreetMap) - ไวและรองรับคำค้นภาษาไทยดี
                try {
                    const photonUrl = `https://photon.komoot.io/api/?q=${encodeURIComponent(query)}&limit=6&bbox=97.3,5.6,105.7,20.5`;
                    const pRes = await fetch(photonUrl);
                    if (pRes.ok) {
                        const pData = await pRes.json();
                        (pData.features || []).forEach(f => {
                            const coords = f.geometry?.coordinates;
                            const props = f.properties || {};
                            if (Array.isArray(coords) && coords.length >= 2) {
                                const name = props.name || props.street || props.district || query;
                                const subParts = [props.district, props.city, props.county, props.state, props.country]
                                    .filter(Boolean);
                                pushItem(parseFloat(coords[1]), parseFloat(coords[0]), name, subParts.join(', '));
                            }
                        });
                    }
                } catch (_) {}

                // 3. OpenStreetMap Nominatim (Fallback / เติมรายการในประเทศไทย)
                if (results.length < 3) {
                    try {
                        const nomUrl = `https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&countrycodes=th&accept-language=th&limit=6&q=${encodeURIComponent(query)}`;
                        const nRes = await fetch(nomUrl);
                        if (nRes.ok) {
                            const nData = await nRes.json();
                            if (Array.isArray(nData)) {
                                nData.forEach(item => {
                                    const fullName = item.display_name || query;
                                    const firstComma = fullName.indexOf(',');
                                    const title = firstComma > 0 ? fullName.slice(0, firstComma).trim() : fullName;
                                    const subtitle = firstComma > 0 ? fullName.slice(firstComma + 1).trim() : '';
                                    pushItem(parseFloat(item.lat), parseFloat(item.lon), title, subtitle);
                                });
                            }
                        }
                    } catch (_) {}
                }

                return results;
            };

            const SearchControl = L.Control.extend({
                options: { position: 'topleft' },
                onAdd: function () {
                    const wrapper = L.DomUtil.create('div', 'kiosk-map-search-control leaflet-control');
                    wrapper.innerHTML = `
                        <div class="kiosk-map-search-box">
                            <input type="text" class="kiosk-map-search-input"
                                placeholder="ค้นหาชื่อสถานที่ / พิกัด เช่น รพ.เต่างอย">
                            <button type="button" class="kiosk-map-clear-btn" title="ล้าง">✕</button>
                            <button type="button" class="kiosk-map-search-btn" title="ค้นหาพิกัดฟรี">🔍</button>
                        </div>
                        <div class="kiosk-map-search-results"></div>
                    `;

                    L.DomEvent.disableClickPropagation(wrapper);
                    L.DomEvent.disableScrollPropagation(wrapper);

                    const input = wrapper.querySelector('.kiosk-map-search-input');
                    const searchBtn = wrapper.querySelector('.kiosk-map-search-btn');
                    const clearBtn = wrapper.querySelector('.kiosk-map-clear-btn');
                    const resultsBox = wrapper.querySelector('.kiosk-map-search-results');

                    const doSearch = async () => {
                        const q = input.value.trim();
                        if (!q) return;

                        searchBtn.disabled = true;
                        searchBtn.innerText = '⏳';
                        resultsBox.style.display = 'block';
                        resultsBox.innerHTML = `<div class="p-2 text-center text-muted" style="font-size:12px;">กำลังค้นหา "${escHtml(q)}"...</div>`;

                        const items = await geocodeFree(q);
                        searchBtn.disabled = false;
                        searchBtn.innerText = '🔍';

                        if (items.length === 0) {
                            resultsBox.innerHTML = `
                                <div class="p-2 text-muted text-center" style="font-size:12px;">
                                    ไม่พบสถานที่นี้ในฐานข้อมูล OpenStreetMap
                                    <div class="mt-1">
                                        <a href="https://www.google.com/maps/search/${encodeURIComponent(q)}" target="_blank" class="text-primary text-decoration-underline">
                                            เปิดค้นหาใน Google Maps ↗
                                        </a>
                                    </div>
                                </div>
                            `;
                            return;
                        }

                        resultsBox.innerHTML = items.map((it, idx) => `
                            <div class="kiosk-map-search-item" data-idx="${idx}">
                                <div class="fw-bold text-dark">📍 ${escHtml(it.title)}</div>
                                ${it.subtitle ? `<div class="text-muted text-truncate" style="font-size:11px;">${escHtml(it.subtitle)}</div>` : ''}
                                <div class="text-primary" style="font-size:11px;">${it.lat.toFixed(6)}, ${it.lng.toFixed(6)}</div>
                            </div>
                        `).join('');

                        resultsBox.querySelectorAll('.kiosk-map-search-item').forEach(row => {
                            row.addEventListener('click', () => {
                                const picked = items[parseInt(row.getAttribute('data-idx'), 10)];
                                if (picked) {
                                    resultsBox.style.display = 'none';
                                    input.value = picked.title;
                                    clearBtn.style.display = 'block';
                                    selectSearchLocation(picked.lat, picked.lng, picked.title);
                                }
                            });
                        });
                    };

                    input.addEventListener('input', () => {
                        clearBtn.style.display = input.value.trim() ? 'block' : 'none';
                    });

                    // สำคัญ: ป้องกัน Enter ไป submit ฟอร์มหลักเวลาใช้งานในหน้า create/edit
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            e.stopPropagation();
                            doSearch();
                        }
                    });

                    searchBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        doSearch();
                    });

                    clearBtn.addEventListener('click', (e) => {
                        e.preventDefault();
                        input.value = '';
                        clearBtn.style.display = 'none';
                        resultsBox.style.display = 'none';
                        if (searchPinMarker) {
                            mapInstance.removeLayer(searchPinMarker);
                            searchPinMarker = null;
                        }
                    });

                    mapInstance.on('click', () => {
                        resultsBox.style.display = 'none';
                    });

                    return wrapper;
                }
            });

            mapInstance.addControl(new SearchControl());
        }

        return mapInstance;
    };
</script>
