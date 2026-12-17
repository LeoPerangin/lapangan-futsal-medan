/**
 * FutsalMedan Frontend Application Logic
 * Direktori & Rekomendasi Lapangan Futsal Medan, Filter Kategori Harga/Jam,
 * Blur Gate Kontak, & Peta Leaflet Medan.
 */
(function (global) {
  'use strict';

  const cfg = global.FUTSAL_CONFIG || {};
  let allCourts = Array.isArray(cfg.initialCourts) ? cfg.initialCourts : [];
  let activePriceCategory = 'ALL';
  let mapInstance = null;
  let mapLayerGroup = null;
  let cardRevealObserver = null;
  let modalCloseTimer = null;

  const els = {};

  function formatIdr(num) {
    return 'Rp' + Number(num || 0).toLocaleString('id-ID');
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function googleMapsUrl(c) {
    const query = [c.venue_name, c.address, 'Medan'].filter(Boolean).join(', ');
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query)}`;
  }

  function courtImageUrl(c) {
    const base = String(cfg.assetBaseUrl || '/assets').replace(/\/$/, '');
    return `${base}/img/courts/${encodeURIComponent(c.court_code)}.jpg?v=2`;
  }

  function fallbackCourtImageUrl() {
    const base = String(cfg.assetBaseUrl || '/assets').replace(/\/$/, '');
    return `${base}/img/hero_futsal.jpg`;
  }

  function priceCategoryBadgeColor(categoryName) {
    const lower = String(categoryName || '').toLowerCase();
    if (lower.includes('ekonomis')) return '#059669';
    if (lower.includes('standar')) return '#0284C7';
    if (lower.includes('premium')) return '#D97706';
    return '#059669';
  }

  function getFilteredCourts() {
    const q = (els.filterSearch?.value || '').trim().toLowerCase();
    const districtId = els.filterDistrict?.value || 'ALL';
    const surfaceId = els.filterSurface?.value || 'ALL';
    const sort = els.filterSort?.value || 'rating_desc';

    let list = allCourts.filter((c) => {
      if (activePriceCategory !== 'ALL' && String(c.price_category_detail?.id) !== String(activePriceCategory)) {
        return false;
      }
      if (districtId !== 'ALL' && String(c.district_detail?.id) !== String(districtId)) {
        return false;
      }
      if (surfaceId !== 'ALL' && String(c.surface_detail?.id) !== String(surfaceId)) {
        return false;
      }
      if (q) {
        const hay = [
          c.court_code,
          c.court_name,
          c.venue_name,
          c.address,
          c.district,
          c.surface,
          c.price_category,
          c.facilities_text,
        ].join(' ').toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    list.sort((a, b) => {
      if (sort === 'price_asc') return (a.hourly_rate_idr || 0) - (b.hourly_rate_idr || 0);
      if (sort === 'price_desc') return (b.hourly_rate_idr || 0) - (a.hourly_rate_idr || 0);
      if (sort === 'reviews_desc') return (b.gmaps_review_count || 0) - (a.gmaps_review_count || 0);
      if (sort === 'name_asc') return String(a.venue_name || '').localeCompare(String(b.venue_name || ''));
      return (b.gmaps_rating || 0) - (a.gmaps_rating || 0) || (b.gmaps_review_count || 0) - (a.gmaps_review_count || 0);
    });

    return list;
  }

  function renderCourts() {
    const list = getFilteredCourts();
    if (els.resultCount) els.resultCount.textContent = String(list.length);

    if (els.courtsGrid) {
      if (list.length === 0) {
        els.courtsGrid.innerHTML = `
          <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center">
            <div class="text-base font-extrabold text-ink">Tidak ada lapangan futsal yang cocok</div>
            <p class="text-xs text-muted mt-1">Coba ubah filter kecamatan, kategori harga, atau kata kunci pencarian.</p>
          </div>`;
      } else {
        const fallbackImg = fallbackCourtImageUrl();
        els.courtsGrid.innerHTML = list.map((c) => {
          const facs = Array.isArray(c.facility_names) ? c.facility_names.slice(0, 4) : [];
          const phoneHtml = c.phone_number
            ? `<span class="blur-locked font-mono font-bold text-ink">${escapeHtml(c.phone_number)}</span>`
            : '<span class="italic text-muted">Belum tersedia di Google Maps</span>';
          return `
            <article data-court-card="${escapeHtml(c.court_code)}" tabindex="0" role="button" aria-label="Lihat detail ${escapeHtml(c.venue_name)}" class="court-card card-reveal-pending bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm flex flex-col justify-between focus:outline-none focus:ring-2 focus:ring-lokale">
              <div>
                <div class="relative h-44 w-full overflow-hidden bg-slate-100">
                  <img src="${courtImageUrl(c)}" alt="${escapeHtml(c.venue_name)}" loading="lazy" onerror="this.onerror=null;this.src='${fallbackImg}'" class="court-card-img w-full h-full object-cover" />
                  <div class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-white/95 backdrop-blur-sm text-xs font-extrabold text-amber-600 shadow-sm">
                    &#9733; ${Number(c.gmaps_rating || 0).toFixed(1)} <span class="text-[10px] font-semibold text-muted">(${Number(c.gmaps_review_count || 0)})</span>
                  </div>
                </div>

                <div class="p-5 pb-4 space-y-3">
                  <div>
                    <span class="text-[11px] font-bold text-lokale uppercase tracking-wider">${escapeHtml(c.court_code)} &bull; ${escapeHtml(c.district)}</span>
                    <h3 class="text-base font-extrabold text-ink leading-snug mt-0.5">${escapeHtml(c.venue_name)}</h3>
                    <div class="text-xs font-semibold text-slate-600">${escapeHtml(c.court_name)}</div>
                  </div>

                  <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-lokalesoft text-lokale border border-lokaleborder">${escapeHtml(c.price_category)}</span>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">${escapeHtml(c.surface)}</span>
                  </div>

                  <div class="text-xs text-slate-600 space-y-1">
                    <div>
                      <strong>Alamat:</strong> ${escapeHtml(c.address)}
                      <a href="${googleMapsUrl(c)}" target="_blank" rel="noopener noreferrer" class="ml-1.5 text-lokale font-bold hover:underline">Buka di Google Maps</a>
                    </div>
                    <div><strong>Jam Buka:</strong> ${escapeHtml(c.open_time)} – ${escapeHtml(c.close_time)} WIB</div>
                    <div>
                      <strong>No. HP / WA:</strong>
                      ${phoneHtml}
                    </div>
                  </div>

                  <div class="flex flex-wrap gap-1.5">
                    ${facs.map((f) => `<span class="px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200 text-[10px] font-semibold text-slate-600">${escapeHtml(f)}</span>`).join('')}
                  </div>
                </div>
              </div>

              <div class="px-5 pb-5 pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                <div>
                  <div class="text-[10px] font-bold uppercase text-muted">${escapeHtml(c.price_category)}</div>
                  <div class="text-lg font-extrabold text-lokale">${formatIdr(c.hourly_rate_idr)}<span class="text-xs font-semibold text-muted">/jam</span></div>
                </div>
                <button type="button" data-open-court="${escapeHtml(c.court_code)}" class="px-4 py-2 rounded-xl bg-lokale hover:bg-lokaledark text-white text-xs font-extrabold shadow-sm transition-transform duration-200 hover:scale-[1.03] active:scale-[0.96]">
                  Lihat Detail
                </button>
              </div>
            </article>`;
        }).join('');

        els.courtsGrid.querySelectorAll('[data-court-card]').forEach((cardEl) => {
          const code = cardEl.dataset.courtCard;
          cardEl.addEventListener('click', (e) => {
            if (e.target && e.target.closest('a')) return;
            const selected = global.getSelection ? String(global.getSelection() || '').trim() : '';
            if (selected.length > 0) return;
            triggerCardClickEffect(cardEl, e, () => openCourtModal(code));
          });
          cardEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
              if (e.target && e.target.closest('button, a')) return;
              e.preventDefault();
              triggerCardClickEffect(cardEl, null, () => openCourtModal(code));
            }
          });
        });

        observeCardReveals();
      }
    }

    renderMapMarkers(list);
  }

  function observeCardReveals() {
    if (!els.courtsGrid) return;
    const cards = Array.from(els.courtsGrid.querySelectorAll('.court-card'));
    if (cards.length === 0) return;

    const reduceMotion = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || typeof global.IntersectionObserver === 'undefined') {
      cards.forEach((card) => {
        card.classList.remove('card-reveal-pending');
        card.classList.add('card-revealed');
      });
      return;
    }

    if (cardRevealObserver) {
      cardRevealObserver.disconnect();
    }

    cardRevealObserver = new global.IntersectionObserver((entries, observer) => {
      let batchIndex = 0;
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const target = entry.target;
        const delay = Math.min(batchIndex * 45, 225);
        batchIndex += 1;
        global.setTimeout(() => {
          target.classList.remove('card-reveal-pending');
          target.classList.add('card-revealed');
        }, delay);
        observer.unobserve(target);
      });
    }, {
      threshold: 0.08,
      rootMargin: '0px 0px -24px 0px',
    });

    cards.forEach((card) => cardRevealObserver.observe(card));
  }

  function triggerCardClickEffect(cardEl, event, onReady) {
    if (!cardEl) {
      if (typeof onReady === 'function') onReady();
      return;
    }

    const reduceMotion = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion) {
      if (typeof onReady === 'function') onReady();
      return;
    }

    const rect = cardEl.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const hasCoords = event && typeof event.clientX === 'number' && typeof event.clientY === 'number' && (event.clientX !== 0 || event.clientY !== 0);
    const x = hasCoords ? (event.clientX - rect.left) : (rect.width / 2);
    const y = hasCoords ? (event.clientY - rect.top) : (rect.height / 2);

    const ripple = document.createElement('span');
    ripple.className = 'court-ripple';
    ripple.style.width = `${size}px`;
    ripple.style.height = `${size}px`;
    ripple.style.left = `${x}px`;
    ripple.style.top = `${y}px`;
    cardEl.appendChild(ripple);

    cardEl.classList.add('court-card-pressed');
    global.setTimeout(() => {
      cardEl.classList.remove('court-card-pressed');
      if (typeof onReady === 'function') onReady();
    }, 160);
    global.setTimeout(() => {
      ripple.remove();
    }, 540);
  }

  function initSmoothWheelScroll() {
    if (!global.addEventListener || !global.requestAnimationFrame) return;
    const reduceMotion = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion) return;

    const isTouchOnly = global.matchMedia && global.matchMedia('(pointer: coarse)').matches;
    if (isTouchOnly) return;

    let currentY = global.scrollY || global.pageYOffset || 0;
    let targetY = currentY;
    let rafId = null;

    function maxScrollY() {
      return Math.max(0, document.documentElement.scrollHeight - global.innerHeight);
    }

    function step() {
      const diff = targetY - currentY;
      if (Math.abs(diff) < 0.6) {
        currentY = targetY;
        global.scrollTo(0, currentY);
        rafId = null;
        return;
      }
      currentY += diff * 0.14;
      global.scrollTo(0, currentY);
      rafId = global.requestAnimationFrame(step);
    }

    global.addEventListener('scroll', () => {
      if (rafId === null) {
        currentY = global.scrollY || global.pageYOffset || 0;
        targetY = currentY;
      }
    }, { passive: true });

    global.addEventListener('wheel', (e) => {
      if (e.defaultPrevented || e.ctrlKey || e.metaKey) return;
      const target = e.target;
      if (target && target.closest && target.closest('#futsalMap, .custom-scroll, select, textarea')) {
        return;
      }
      const detailModal = document.getElementById('courtDetailModal');
      const authModal = document.getElementById('authModal');
      if ((detailModal && !detailModal.classList.contains('hidden')) || (authModal && !authModal.classList.contains('hidden'))) {
        return;
      }
      const limit = maxScrollY();
      if (limit <= 0) return;

      e.preventDefault();
      let delta = e.deltaY;
      if (e.deltaMode === 1) delta *= 32;
      if (e.deltaMode === 2) delta *= global.innerHeight;

      if (rafId === null) {
        currentY = global.scrollY || global.pageYOffset || 0;
        targetY = currentY;
      }
      targetY = Math.max(0, Math.min(limit, targetY + delta));
      if (rafId === null) {
        rafId = global.requestAnimationFrame(step);
      }
    }, { passive: false });
  }

  function initMap() {
    const mapEl = document.getElementById('futsalMap');
    if (!mapEl || typeof global.L === 'undefined') return;

    mapInstance = global.L.map(mapEl).setView([3.5896, 98.6738], 12);
    global.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 19,
    }).addTo(mapInstance);

    mapLayerGroup = global.L.layerGroup().addTo(mapInstance);
    renderMapMarkers(allCourts);
  }

  function renderMapMarkers(list) {
    if (!mapInstance || !mapLayerGroup || typeof global.L === 'undefined') return;
    mapLayerGroup.clearLayers();

    list.forEach((c) => {
      if (!c.lat || !c.lng) return;
      const color = priceCategoryBadgeColor(c.price_category);

      const marker = global.L.circleMarker([c.lat, c.lng], {
        radius: 9,
        fillColor: color,
        color: '#ffffff',
        weight: 2,
        opacity: 1,
        fillOpacity: 0.9,
      });

      const fallbackImg = fallbackCourtImageUrl();
      marker.bindPopup(`
        <div style="min-width:210px;max-width:240px;font-family:Plus Jakarta Sans,sans-serif;">
          <img src="${courtImageUrl(c)}" alt="${escapeHtml(c.venue_name)}" onerror="this.onerror=null;this.src='${fallbackImg}'" style="width:100%;height:96px;object-fit:cover;border-radius:8px;margin-bottom:8px;background:#F1F5F9;" />
          <div style="font-weight:800;font-size:13px;color:#0F172A;">${escapeHtml(c.venue_name)}</div>
          <div style="font-size:11px;color:#475569;">${escapeHtml(c.court_name)}</div>
          <div style="font-size:11px;font-weight:700;color:#D97706;margin-top:2px;">&#9733; ${Number(c.gmaps_rating || 0).toFixed(1)} (${Number(c.gmaps_review_count || 0)} ulasan)</div>
          <div style="font-weight:800;font-size:13px;color:#059669;margin-top:4px;">${formatIdr(c.hourly_rate_idr)}/jam</div>
          <div style="font-size:11px;margin-top:2px;">Lantai: <strong>${escapeHtml(c.surface)}</strong></div>
          <div style="font-size:11px;color:#64748B;margin-top:2px;">${escapeHtml(c.address)}</div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:8px;">
            <button type="button" onclick="window.openFutsalCourtModal('${escapeHtml(c.court_code)}')" style="padding:5px 10px;border-radius:8px;background:#059669;color:#ffffff;font-size:11px;font-weight:700;border:none;cursor:pointer;">Lihat Detail</button>
            <a href="${googleMapsUrl(c)}" target="_blank" rel="noopener noreferrer" style="font-size:11px;font-weight:700;color:#059669;text-decoration:underline;">Google Maps</a>
          </div>
        </div>
      `);

      marker.addTo(mapLayerGroup);
    });
  }

  function openCourtModal(courtCode) {
    const c = allCourts.find((item) => item.court_code === courtCode);
    if (!c) return;

    document.getElementById('modalCourtCode').textContent = `${c.court_code} • ${c.district}`;
    document.getElementById('modalCourtTitle').textContent = `${c.venue_name} — ${c.court_name}`;

    const bodyEl = document.getElementById('modalCourtBody');
    const modalPhoneHtml = c.phone_number
      ? `<span class="blur-locked font-mono font-bold">${escapeHtml(c.phone_number)}</span>
         <a href="https://wa.me/${escapeHtml(c.phone_number)}" target="_blank" rel="noopener" class="blur-locked ml-2 text-lokale font-bold underline">Chat WA</a>`
      : '<span class="italic text-muted">Belum tersedia di Google Maps</span>';
    const fallbackImg = fallbackCourtImageUrl();
    bodyEl.innerHTML = `
      <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
        <img src="${courtImageUrl(c)}" alt="${escapeHtml(c.venue_name)}" onerror="this.onerror=null;this.src='${fallbackImg}'" class="w-full h-48 sm:h-56 object-cover" />
      </div>
      <div class="grid sm:grid-cols-2 gap-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
        <div><strong>Kategori Harga:</strong> <span class="font-bold text-lokale">${escapeHtml(c.price_category)}</span></div>
        <div><strong>Tarif/Jam:</strong> <span class="font-extrabold text-lokale">${formatIdr(c.hourly_rate_idr)}</span></div>
        <div>
          <strong>Alamat:</strong> ${escapeHtml(c.address)}
          <a href="${googleMapsUrl(c)}" target="_blank" rel="noopener noreferrer" class="ml-1.5 text-lokale font-bold underline">Buka di Google Maps</a>
        </div>
        <div><strong>Jam Operasional:</strong> ${escapeHtml(c.open_time)} – ${escapeHtml(c.close_time)} WIB</div>
        <div><strong>Jenis Lantai:</strong> ${escapeHtml(c.surface)}</div>
        <div>
          <strong>Kontak Pengelola:</strong>
          ${modalPhoneHtml}
        </div>
      </div>
      <div class="text-xs text-slate-600">
        <strong>Fasilitas:</strong> ${escapeHtml(c.facilities_text || '-')}
      </div>
    `;

    const modal = document.getElementById('courtDetailModal');
    if (modal) {
      if (modalCloseTimer) {
        global.clearTimeout(modalCloseTimer);
        modalCloseTimer = null;
      }
      modal.classList.remove('hidden');
      global.requestAnimationFrame(() => {
        global.requestAnimationFrame(() => {
          modal.classList.add('modal-open');
        });
      });
    }
  }

  function closeCourtModal() {
    const modal = document.getElementById('courtDetailModal');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.remove('modal-open');
    if (modalCloseTimer) global.clearTimeout(modalCloseTimer);
    modalCloseTimer = global.setTimeout(() => {
      modal.classList.add('hidden');
      modalCloseTimer = null;
    }, 220);
  }

  function formatWeatherTime(waktu) {
    if (!waktu) return 'Waktu baca tidak tersedia';
    return `Update: ${String(waktu).replace('T', ' ')} WIB`;
  }

  function weatherBadgeClasses(kategori) {
    switch (kategori) {
      case 'clear':
        return 'bg-emerald-50 text-emerald-700 border-emerald-200';
      case 'hot':
        return 'bg-amber-50 text-amber-800 border-amber-200';
      case 'light_rain':
        return 'bg-sky-50 text-sky-700 border-sky-200';
      case 'heavy_rain':
        return 'bg-rose-50 text-rose-700 border-rose-200';
      default:
        return 'bg-slate-100 text-slate-700 border-slate-200';
    }
  }

  function renderWeatherWidget(summary) {
    const widget = document.getElementById('medanWeatherWidget');
    if (!widget || !summary || !summary.medan) return;

    const m = summary.medan;
    const badgeEl = document.getElementById('weatherConditionBadge');
    const tempEl = document.getElementById('weatherTemp');
    const rainEl = document.getElementById('weatherRain');
    const recEl = document.getElementById('weatherRecommendation');
    const timeEl = document.getElementById('weatherUpdatedAt');
    const nearbyEl = document.getElementById('weatherNearbyList');
    const statusNoteEl = document.getElementById('weatherStatusNote');

    if (badgeEl) {
      badgeEl.className = `inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border ${weatherBadgeClasses(m.kategori)}`;
      badgeEl.textContent = m.kondisi || 'Cerah / Berawan';
    }
    if (tempEl) {
      tempEl.textContent = m.suhu !== null && m.suhu !== undefined ? `${Number(m.suhu).toFixed(1)}°C` : '--°C';
    }
    if (rainEl) {
      rainEl.textContent = m.hujan !== null && m.hujan !== undefined ? `${Number(m.hujan)} mm` : '-- mm';
    }
    if (recEl) {
      recEl.textContent = m.rekomendasi_futsal || '';
    }
    if (timeEl) {
      timeEl.textContent = formatWeatherTime(m.waktu);
    }
    if (nearbyEl) {
      const nearby = Array.isArray(summary.nearby) ? summary.nearby : [];
      nearbyEl.innerHTML = nearby.map((item) => {
        const shortName = String(item.nama || '')
          .replace(/^KOTA\s+/i, '')
          .replace(/^KABUPATEN\s+/i, '');
        const tempText = item.suhu !== null && item.suhu !== undefined ? `${Number(item.suhu).toFixed(1)}°C` : '--°C';
        const rainText = item.hujan !== null && item.hujan !== undefined ? `${Number(item.hujan)} mm` : '-- mm';
        return `<span class="px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200 font-semibold">${escapeHtml(shortName)}: ${escapeHtml(tempText)} &bull; ${escapeHtml(rainText)}</span>`;
      }).join('');
    }
    if (statusNoteEl) {
      statusNoteEl.classList.add('hidden');
      statusNoteEl.textContent = '';
    }
  }

  async function refreshWeather(forceRefresh = false) {
    const btn = document.getElementById('btnRefreshWeather');
    const statusNoteEl = document.getElementById('weatherStatusNote');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Memuat...';
    }

    try {
      const resp = await global.FutsalApi.weather.medan(forceRefresh ? { refresh: '1' } : {});
      if (resp && resp.data && resp.data.medan) {
        renderWeatherWidget(resp.data);
      }
    } catch (err) {
      if (statusNoteEl) {
        statusNoteEl.textContent = (err && err.message) || 'Gagal memuat pembaruan cuaca saat ini.';
        statusNoteEl.classList.remove('hidden');
      }
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'Perbarui Cuaca';
      }
    }
  }

  function bindEvents() {
    els.filterSearch = document.getElementById('filterSearch');
    els.filterDistrict = document.getElementById('filterDistrict');
    els.filterSurface = document.getElementById('filterSurface');
    els.filterSort = document.getElementById('filterSort');
    els.resultCount = document.getElementById('resultCount');
    els.courtsGrid = document.getElementById('courtsGrid');

    [els.filterSearch, els.filterDistrict, els.filterSurface, els.filterSort].forEach((el) => {
      if (!el) return;
      el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', renderCourts);
    });

    document.querySelectorAll('.price-cat-pill').forEach((pill) => {
      pill.addEventListener('click', () => {
        activePriceCategory = pill.dataset.priceCat || 'ALL';
        document.querySelectorAll('.price-cat-pill').forEach((p) => {
          const isActive = p === pill;
          p.className = isActive
            ? 'price-cat-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-lokale text-white border border-lokale'
            : 'price-cat-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:border-lokale';
        });
        renderCourts();
      });
    });

    document.getElementById('btnResetFilters')?.addEventListener('click', () => {
      if (els.filterSearch) els.filterSearch.value = '';
      if (els.filterDistrict) els.filterDistrict.value = 'ALL';
      if (els.filterSurface) els.filterSurface.value = 'ALL';
      if (els.filterSort) els.filterSort.value = 'rating_desc';
      activePriceCategory = 'ALL';
      document.querySelectorAll('.price-cat-pill').forEach((p, idx) => {
        p.className = idx === 0
          ? 'price-cat-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-lokale text-white border border-lokale'
          : 'price-cat-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:border-lokale';
      });
      renderCourts();
    });

    document.getElementById('btnCloseDetailModal')?.addEventListener('click', closeCourtModal);
    document.getElementById('courtDetailModal')?.addEventListener('click', (e) => {
      if (e.target && e.target.id === 'courtDetailModal') {
        closeCourtModal();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeCourtModal();
      }
    });

    document.getElementById('btnRefreshWeather')?.addEventListener('click', () => refreshWeather(true));
  }

  global.openFutsalCourtModal = openCourtModal;

  document.addEventListener('DOMContentLoaded', () => {
    bindEvents();
    initSmoothWheelScroll();
    initMap();
    renderCourts();
    if (cfg.initialWeather && cfg.initialWeather.medan) {
      renderWeatherWidget(cfg.initialWeather);
    } else {
      refreshWeather(false);
    }
    if (global.FutsalAuth) {
      global.FutsalAuth.subscribe((_user, _authed, meta) => {
        if (meta?.pendingAction && typeof meta.pendingAction === 'function') {
          meta.pendingAction();
        }
      });
      global.FutsalAuth.init();
    }
  });
})(window);
