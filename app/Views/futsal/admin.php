<?php
/**
 * @var string $title
 * @var array<int, array<string, mixed>> $courts
 * @var array<string, mixed> $stats
 * @var array<int, array<string, mixed>> $price_categories
 * @var array<int, array<string, mixed>> $districts
 * @var array<int, array<string, mixed>> $surface_types
 * @var array<int, array<string, mixed>> $facilities
 */
$courts = $courts ?? [];
$stats = $stats ?? [];
$priceCategories = $price_categories ?? [];
$districts = $districts ?? [];
$surfaceTypes = $surface_types ?? [];
$facilities = $facilities ?? [];
?>
<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= esc($title ?? 'FutsalMedan | Portal Admin & Manajemen Lapangan') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    html { scroll-behavior: smooth; scroll-padding-top: 80px; }
    body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #F8FAFC; color: #0F172A; }
    .custom-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
    .custom-scroll::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 999px; }

    .admin-court-row {
      transition: background-color 0.2s ease, transform 0.18s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .admin-court-row:hover {
      background-color: #F0FDF4;
    }
    .admin-court-row:active {
      transform: scale(0.996);
    }

    .modal-backdrop {
      opacity: 0;
      transition: opacity 220ms ease;
    }
    .modal-backdrop.modal-open {
      opacity: 1;
    }
    .modal-panel {
      opacity: 0;
      transform: translate3d(0, 18px, 0) scale(0.96);
      transition: transform 280ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease;
    }
    .modal-backdrop.modal-open .modal-panel {
      opacity: 1;
      transform: translate3d(0, 0, 0) scale(1);
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      .admin-court-row, .modal-backdrop, .modal-panel { transition: none; transform: none; opacity: 1; }
    }
  </style>
</head>
<body class="antialiased">
  <script>
    window.FUTSAL_CONFIG = {
      apiV1BaseUrl: <?= json_encode(base_url('api/v1')) ?>,
      master: {
        price_categories: <?= json_encode($priceCategories) ?>,
        districts: <?= json_encode($districts) ?>,
        surface_types: <?= json_encode($surfaceTypes) ?>,
        facilities: <?= json_encode($facilities) ?>
      }
    };
  </script>

  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <a href="<?= base_url('/') ?>" class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-extrabold">FM</a>
        <div>
          <div class="font-extrabold text-sm">FutsalMedan Admin Portal</div>
          <div class="text-[11px] text-slate-500">Manajemen Data Lapangan Futsal &amp; Verifikasi Akun</div>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <a href="<?= base_url('/') ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold border border-slate-200 hover:bg-slate-100">Kembali ke Beranda</a>
        <button type="button" id="btnAdminLoginDemo" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white">Login Admin Demo</button>
      </div>
    </div>
  </header>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <!-- KPI Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white p-4 rounded-2xl border border-slate-200">
        <div class="text-xs text-slate-500 font-semibold">Total Lapangan</div>
        <div id="adminKpiTotal" class="text-2xl font-extrabold mt-1"><?= (int) ($stats['total_courts'] ?? count($courts)) ?></div>
      </div>
      <div class="bg-white p-4 rounded-2xl border border-slate-200">
        <div class="text-xs text-slate-500 font-semibold">Rata-rata Tarif/Jam</div>
        <div id="adminKpiAvgRate" class="text-2xl font-extrabold mt-1 text-emerald-600">Rp<?= number_format((int) ($stats['avg_rate_idr'] ?? 130000), 0, ',', '.') ?></div>
      </div>
      <div class="bg-white p-4 rounded-2xl border border-slate-200">
        <div class="text-xs text-slate-500 font-semibold">Rata-rata Rating</div>
        <div id="adminKpiAvgRating" class="text-2xl font-extrabold mt-1 text-amber-600"><?= number_format((float) ($stats['avg_rating'] ?? 4.7), 1) ?> &#9733;</div>
      </div>
      <div class="bg-white p-4 rounded-2xl border border-slate-200">
        <div class="text-xs text-slate-500 font-semibold">Total Kecamatan</div>
        <div class="text-2xl font-extrabold mt-1"><?= count($districts) ?></div>
      </div>
    </div>

    <div id="adminFeedback" class="hidden p-3 rounded-xl text-xs font-semibold"></div>

    <!-- Tabs -->
    <div class="flex flex-wrap gap-2">
      <button type="button" data-admin-tab="courts" class="admin-tab px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white">Daftar Lapangan</button>
      <button type="button" data-admin-tab="users" class="admin-tab px-4 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700">Verifikasi Pengguna</button>
    </div>

    <section id="adminContent" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
      <div class="text-xs text-slate-500">Klik <strong>Login Admin Demo</strong> atau masuk terlebih dahulu untuk mengelola data.</div>
    </section>
  </main>

  <!-- Modal Tambah / Edit Lapangan Futsal -->
  <div id="courtFormModal" class="hidden modal-backdrop fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="modal-panel bg-white rounded-2xl max-w-2xl w-full max-h-[92vh] overflow-y-auto custom-scroll shadow-2xl border border-slate-200">
      <div class="sticky top-0 bg-white/95 backdrop-blur border-b border-slate-100 px-6 py-4 flex items-center justify-between">
        <div>
          <div id="courtFormSubtitle" class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Tambah Data Real Google Maps</div>
          <h3 id="courtFormTitle" class="text-lg font-extrabold text-slate-900">Tambah Lapangan Futsal</h3>
        </div>
        <button type="button" id="btnCloseCourtModal" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-500 font-bold">&times;</button>
      </div>

      <form id="courtAdminForm" class="p-6 space-y-4">
        <input type="hidden" id="courtFormId" />
        <input type="hidden" id="courtFormVersion" />

        <!-- Helper Ekstrak Koordinat dari Link Google Maps -->
        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-3.5 space-y-2">
          <label for="gmapsUrlInput" class="block text-xs font-bold text-emerald-900">Paste Link Google Maps (Opsional — untuk ambil koordinat otomatis)</label>
          <div class="flex flex-col sm:flex-row gap-2">
            <input type="url" id="gmapsUrlInput" placeholder="https://www.google.com/maps/place/..." class="flex-1 px-3 py-2 rounded-xl border border-emerald-200 bg-white text-xs" />
            <button type="button" id="btnParseGmapsUrl" class="shrink-0 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
              Ambil Koordinat
            </button>
          </div>
          <div id="gmapsParseMsg" class="hidden text-[11px] font-semibold"></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="courtVenueName" class="block text-xs font-bold text-slate-600 mb-1">Nama GOR / Venue *</label>
            <input type="text" id="courtVenueName" required placeholder="Contoh: DELIMA FUTSAL" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
          <div>
            <label for="courtNameInput" class="block text-xs font-bold text-slate-600 mb-1">Nama Lapangan *</label>
            <input type="text" id="courtNameInput" required placeholder="Contoh: Lapangan 1 (Sintetis)" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
        </div>

        <div>
          <label for="courtAddressInput" class="block text-xs font-bold text-slate-600 mb-1">Alamat Lengkap (sesuai Google Maps) *</label>
          <textarea id="courtAddressInput" rows="2" required placeholder="Jl. Ternak No.103/235, Polonia, Kec. Medan Polonia..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm"></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="courtDistrictId" class="block text-xs font-bold text-slate-600 mb-1">Kecamatan *</label>
            <select id="courtDistrictId" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white"></select>
          </div>
          <div>
            <label for="courtPriceCatId" class="block text-xs font-bold text-slate-600 mb-1">Kategori Harga *</label>
            <select id="courtPriceCatId" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white"></select>
          </div>
          <div>
            <label for="courtHourlyRate" class="block text-xs font-bold text-slate-600 mb-1">Tarif per Jam (Rp) *</label>
            <input type="number" id="courtHourlyRate" required min="10000" step="5000" placeholder="120000" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="courtSurfaceId" class="block text-xs font-bold text-slate-600 mb-1">Jenis Lantai *</label>
            <select id="courtSurfaceId" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white"></select>
          </div>
          <div>
            <label for="courtOpenTime" class="block text-xs font-bold text-slate-600 mb-1">Jam Buka</label>
            <input type="time" id="courtOpenTime" value="08:00" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
          <div>
            <label for="courtCloseTime" class="block text-xs font-bold text-slate-600 mb-1">Jam Tutup</label>
            <input type="time" id="courtCloseTime" value="23:00" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="courtPhoneInput" class="block text-xs font-bold text-slate-600 mb-1">No. HP / WA (Opsional)</label>
            <input type="text" id="courtPhoneInput" placeholder="Kosongkan jika tidak ada di Maps" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
          <div>
            <label for="courtRatingInput" class="block text-xs font-bold text-slate-600 mb-1">Rating Google Maps</label>
            <input type="number" id="courtRatingInput" step="0.1" min="0" max="5" value="4.5" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
          <div>
            <label for="courtReviewCountInput" class="block text-xs font-bold text-slate-600 mb-1">Jumlah Ulasan</label>
            <input type="number" id="courtReviewCountInput" min="0" value="0" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="courtLat" class="block text-xs font-bold text-slate-600 mb-1">Latitude</label>
            <input type="number" id="courtLat" step="0.000001" value="3.589600" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-mono" />
          </div>
          <div>
            <label for="courtLng" class="block text-xs font-bold text-slate-600 mb-1">Longitude</label>
            <input type="number" id="courtLng" step="0.000001" value="98.673800" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm font-mono" />
          </div>
        </div>

        <div>
          <div class="block text-xs font-bold text-slate-600 mb-1.5">Fasilitas Lapangan</div>
          <div id="courtFacilitiesWrap" class="grid grid-cols-2 sm:grid-cols-4 gap-2"></div>
        </div>

        <div id="courtFormFeedback" class="hidden p-3 rounded-xl text-xs font-semibold"></div>

        <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
          <button type="button" id="btnCancelCourtModal" class="px-4 py-2 rounded-xl text-xs font-bold border border-slate-200 hover:bg-slate-100">Batal</button>
          <button type="submit" id="btnSaveCourt" class="px-5 py-2 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white shadow">Simpan Lapangan</button>
        </div>
      </form>
    </div>
  </div>

  <script src="<?= base_url('assets/js/api.js') ?>"></script>
  <script>
    (function () {
      const cfg = window.FUTSAL_CONFIG || {};
      const master = cfg.master || {};
      let currentTab = 'courts';
      let cachedCourts = [];

      const contentEl = document.getElementById('adminContent');
      const feedbackEl = document.getElementById('adminFeedback');
      const modalEl = document.getElementById('courtFormModal');

      function escapeHtml(str) {
        return String(str ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function showFeedback(msg, ok = true) {
        feedbackEl.className = ok
          ? 'p-3 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200'
          : 'p-3 rounded-xl text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200';
        feedbackEl.textContent = msg;
        feedbackEl.classList.remove('hidden');
      }

      function populateMasterOptions() {
        const dSel = document.getElementById('courtDistrictId');
        const pSel = document.getElementById('courtPriceCatId');
        const sSel = document.getElementById('courtSurfaceId');
        const fWrap = document.getElementById('courtFacilitiesWrap');

        if (dSel) {
          dSel.innerHTML = (master.districts || []).map((d) =>
            `<option value="${d.district_id}">${escapeHtml(d.district_name)}</option>`
          ).join('');
        }
        if (pSel) {
          pSel.innerHTML = (master.price_categories || []).map((p) =>
            `<option value="${p.category_id}">${escapeHtml(p.category_name)}</option>`
          ).join('');
        }
        if (sSel) {
          sSel.innerHTML = (master.surface_types || []).map((s) =>
            `<option value="${s.surface_id}">${escapeHtml(s.surface_name)}</option>`
          ).join('');
        }
        if (fWrap) {
          fWrap.innerHTML = (master.facilities || []).map((f) =>
            `<label class="flex items-center gap-1.5 text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 cursor-pointer">
              <input type="checkbox" name="facility_ids" value="${f.facility_id}" class="rounded text-emerald-600" />
              <span>${escapeHtml(f.facility_name)}</span>
            </label>`
          ).join('');
        }
      }

      function parseGoogleMapsCoords(url) {
        const str = String(url || '').trim();
        const pinMatch = str.match(/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/);
        if (pinMatch) {
          return { lat: Number(pinMatch[1]).toFixed(6), lng: Number(pinMatch[2]).toFixed(6) };
        }
        const atMatch = str.match(/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/);
        if (atMatch) {
          return { lat: Number(atMatch[1]).toFixed(6), lng: Number(atMatch[2]).toFixed(6) };
        }
        return null;
      }

      async function refreshKpiStats() {
        try {
          const res = await window.FutsalApi.stats();
          const s = res.data || {};
          document.getElementById('adminKpiTotal').textContent = s.total_courts ?? 0;
          const avgRateEl = document.getElementById('adminKpiAvgRate');
          if (avgRateEl) {
            avgRateEl.textContent = 'Rp' + Number(s.avg_rate_idr ?? 130000).toLocaleString('id-ID');
          }
          const avgRatingEl = document.getElementById('adminKpiAvgRating');
          if (avgRatingEl) {
            avgRatingEl.textContent = `${Number(s.avg_rating ?? 4.7).toFixed(1)} \u2605`;
          }
        } catch (_) {
          // Ignore KPI sync errors
        }
      }

      function openCourtFormModal(court = null) {
        const isEdit = Boolean(court);
        document.getElementById('courtFormTitle').textContent = isEdit
          ? `Edit Lapangan: ${court.court_code}`
          : 'Tambah Lapangan Futsal';
        document.getElementById('courtFormSubtitle').textContent = isEdit
          ? `Perbarui data ${court.venue_name} (v${court.version})`
          : 'Masukkan data real sesuai Google Maps';

        document.getElementById('courtFormId').value = isEdit ? court.court_id : '';
        document.getElementById('courtFormVersion').value = isEdit ? court.version : '';
        document.getElementById('gmapsUrlInput').value = '';
        document.getElementById('gmapsParseMsg').classList.add('hidden');
        document.getElementById('courtFormFeedback').classList.add('hidden');

        document.getElementById('courtVenueName').value = isEdit ? (court.venue_name || '') : '';
        document.getElementById('courtNameInput').value = isEdit ? (court.court_name || '') : '';
        document.getElementById('courtAddressInput').value = isEdit ? (court.address || '') : '';

        if (isEdit && court.district_detail?.id) {
          document.getElementById('courtDistrictId').value = String(court.district_detail.id);
        }
        if (isEdit && court.price_category_detail?.id) {
          document.getElementById('courtPriceCatId').value = String(court.price_category_detail.id);
        }
        if (isEdit && court.surface_detail?.id) {
          document.getElementById('courtSurfaceId').value = String(court.surface_detail.id);
        }

        document.getElementById('courtHourlyRate').value = isEdit ? (court.hourly_rate_idr || 100000) : 120000;
        document.getElementById('courtOpenTime').value = isEdit ? (court.open_time || '08:00') : '08:00';
        document.getElementById('courtCloseTime').value = isEdit ? (court.close_time || '23:00') : '23:00';
        document.getElementById('courtPhoneInput').value = isEdit ? (court.phone_number || '') : '';
        document.getElementById('courtRatingInput').value = isEdit ? (court.gmaps_rating ?? 4.5) : 4.5;
        document.getElementById('courtReviewCountInput').value = isEdit ? (court.gmaps_review_count ?? 0) : 0;
        document.getElementById('courtLat').value = isEdit ? (court.latitude ?? 3.5896) : 3.5896;
        document.getElementById('courtLng').value = isEdit ? (court.longitude ?? 98.6738) : 98.6738;

        const selectedFacs = new Set(isEdit && Array.isArray(court.facility_ids) ? court.facility_ids.map(Number) : []);
        document.querySelectorAll('#courtFacilitiesWrap input[name="facility_ids"]').forEach((chk) => {
          chk.checked = selectedFacs.has(Number(chk.value));
        });

        modalEl.classList.remove('hidden');
        window.requestAnimationFrame(() => {
          window.requestAnimationFrame(() => modalEl.classList.add('modal-open'));
        });
      }

      function closeCourtFormModal() {
        modalEl.classList.remove('modal-open');
        window.setTimeout(() => modalEl.classList.add('hidden'), 200);
      }

      async function loadTab(tab) {
        currentTab = tab;
        document.querySelectorAll('.admin-tab').forEach((b) => {
          const active = b.dataset.adminTab === tab;
          b.className = active
            ? 'admin-tab px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white'
            : 'admin-tab px-4 py-2 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700';
        });

        if (!window.FutsalApi.getToken()) {
          contentEl.innerHTML = '<div class="text-xs text-slate-500">Belum login. Klik tombol <strong>Login Admin Demo</strong> di kanan atas untuk masuk sebagai <code>admin@futsalmedan.id</code>.</div>';
          return;
        }

        contentEl.innerHTML = '<div class="text-xs text-slate-500">Memuat data...</div>';
        try {
          if (tab === 'courts') {
            const res = await window.FutsalApi.courts.list({ per_page: 200 });
            const rows = res.data || [];
            cachedCourts = rows;

            contentEl.innerHTML = `
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                  <h2 class="text-sm font-extrabold text-slate-900">Daftar Lapangan Futsal Medan (${rows.length})</h2>
                  <p class="text-xs text-slate-500">Tambah lapangan baru atau ubah data alamat, koordinat, rating, dan nomor HP sesuai Google Maps.</p>
                </div>
                <button type="button" id="btnAddCourt" class="shrink-0 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm">
                  + Tambah Lapangan Baru
                </button>
              </div>
              <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                  <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                      <th class="py-2 pr-3">Kode</th>
                      <th class="pr-3">GOR &amp; Lapangan</th>
                      <th class="pr-3">Kecamatan</th>
                      <th class="pr-3">Tarif/Jam</th>
                      <th class="pr-3">Rating Maps</th>
                      <th class="pr-3">No. HP</th>
                      <th class="text-right">Aksi</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-100">
                    ${rows.map((c) => {
                      const mapsHref = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent([c.venue_name, c.address, 'Medan'].filter(Boolean).join(', '))}`;
                      return `
                        <tr class="admin-court-row">
                          <td class="py-2.5 pr-3 font-mono font-bold text-emerald-700">${escapeHtml(c.court_code)}</td>
                          <td class="pr-3">
                            <div class="font-bold text-slate-900">${escapeHtml(c.venue_name)}</div>
                            <div class="text-slate-500">${escapeHtml(c.court_name)}</div>
                          </td>
                          <td class="pr-3">${escapeHtml(c.district)}</td>
                          <td class="pr-3 font-bold">Rp${Number(c.hourly_rate_idr).toLocaleString('id-ID')}</td>
                          <td class="pr-3 font-semibold text-amber-600">&#9733; ${Number(c.gmaps_rating || 0).toFixed(1)} (${Number(c.gmaps_review_count || 0)})</td>
                          <td class="pr-3 font-mono">${escapeHtml(c.phone_number || '-')}</td>
                          <td class="py-2 text-right whitespace-nowrap space-x-1">
                            <a href="${mapsHref}" target="_blank" rel="noopener noreferrer" class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Maps</a>
                            <button type="button" data-edit-court="${c.court_id}" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold border border-emerald-200">Edit</button>
                            <button type="button" data-del-court="${c.court_id}" data-del-name="${escapeHtml(c.venue_name)}" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold border border-rose-200">Hapus</button>
                          </td>
                        </tr>`;
                    }).join('')}
                  </tbody>
                </table>
              </div>`;

            document.getElementById('btnAddCourt')?.addEventListener('click', () => openCourtFormModal(null));

            contentEl.querySelectorAll('[data-edit-court]').forEach((btn) => {
              btn.addEventListener('click', () => {
                const found = cachedCourts.find((item) => String(item.court_id) === String(btn.dataset.editCourt));
                if (found) openCourtFormModal(found);
              });
            });

            contentEl.querySelectorAll('[data-del-court]').forEach((btn) => {
              btn.addEventListener('click', async () => {
                const name = btn.dataset.delName || 'lapangan ini';
                if (!window.confirm(`Hapus ${name}?`)) return;
                try {
                  await window.FutsalApi.courts.remove(btn.dataset.delCourt);
                  showFeedback(`Lapangan ${name} berhasil dihapus.`);
                  refreshKpiStats();
                  loadTab('courts');
                } catch (err) {
                  showFeedback(err.message || 'Gagal menghapus lapangan.', false);
                }
              });
            });
          } else if (tab === 'users') {
            const res = await window.FutsalApi.users.list({ per_page: 50 });
            const rows = res.data || [];
            contentEl.innerHTML = `<div class="space-y-2">${rows.map((u) => `
              <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                <div>
                  <div class="font-bold">${escapeHtml(u.full_name)} (${escapeHtml(u.role)})</div>
                  <div class="text-slate-500">${escapeHtml(u.email)} • ${escapeHtml(u.phone_number || '-')}</div>
                </div>
                <button data-verify-user="${u.user_id}" data-next="${u.is_verified ? 'false' : 'true'}" class="px-3 py-1.5 rounded-lg font-bold ${u.is_verified ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'}">
                  ${u.is_verified ? 'Terverifikasi' : 'Verifikasi Sekarang'}
                </button>
              </div>`).join('')}</div>`;

            contentEl.querySelectorAll('[data-verify-user]').forEach((btn) => {
              btn.addEventListener('click', async () => {
                try {
                  await window.FutsalApi.users.verify(btn.dataset.verifyUser, {
                    is_verified: btn.dataset.next === 'true',
                  });
                  showFeedback('Status verifikasi pengguna diperbarui.');
                  loadTab('users');
                } catch (err) {
                  showFeedback(err.message, false);
                }
              });
            });
          }
        } catch (err) {
          contentEl.innerHTML = `<div class="text-xs text-rose-700 font-semibold">${escapeHtml(err.message)}</div>`;
        }
      }

      document.getElementById('btnParseGmapsUrl')?.addEventListener('click', () => {
        const url = document.getElementById('gmapsUrlInput')?.value || '';
        const msgEl = document.getElementById('gmapsParseMsg');
        const coords = parseGoogleMapsCoords(url);
        if (coords) {
          document.getElementById('courtLat').value = coords.lat;
          document.getElementById('courtLng').value = coords.lng;
          msgEl.className = 'text-[11px] font-semibold text-emerald-700';
          msgEl.textContent = `Koordinat berhasil diambil: ${coords.lat}, ${coords.lng}`;
        } else {
          msgEl.className = 'text-[11px] font-semibold text-rose-700';
          msgEl.textContent = 'Format koordinat tidak ditemukan di link. Pastikan URL Google Maps mengandung @lat,lng atau !3d...!4d...';
        }
        msgEl.classList.remove('hidden');
      });

      document.getElementById('courtAdminForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formId = document.getElementById('courtFormId').value;
        const isEdit = formId !== '';
        const feedbackBox = document.getElementById('courtFormFeedback');
        const btn = document.getElementById('btnSaveCourt');

        const facilityIds = Array.from(document.querySelectorAll('#courtFacilitiesWrap input[name="facility_ids"]:checked'))
          .map((chk) => Number(chk.value));

        const payload = {
          venue_name: document.getElementById('courtVenueName').value.trim(),
          court_name: document.getElementById('courtNameInput').value.trim(),
          address: document.getElementById('courtAddressInput').value.trim(),
          district_id: Number(document.getElementById('courtDistrictId').value),
          price_category_id: Number(document.getElementById('courtPriceCatId').value),
          hourly_rate_idr: Number(document.getElementById('courtHourlyRate').value),
          surface_id: Number(document.getElementById('courtSurfaceId').value),
          availability_status: 'Tersedia',
          open_time: document.getElementById('courtOpenTime').value || '08:00',
          close_time: document.getElementById('courtCloseTime').value || '23:00',
          phone_number: document.getElementById('courtPhoneInput').value.trim(),
          gmaps_rating: Number(document.getElementById('courtRatingInput').value || 0),
          gmaps_review_count: Number(document.getElementById('courtReviewCountInput').value || 0),
          latitude: Number(document.getElementById('courtLat').value || 3.5896),
          longitude: Number(document.getElementById('courtLng').value || 98.6738),
          facility_ids: facilityIds,
        };

        if (isEdit) {
          payload.version = Number(document.getElementById('courtFormVersion').value);
        }

        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
        feedbackBox.classList.add('hidden');

        try {
          if (isEdit) {
            await window.FutsalApi.courts.update(formId, payload);
            showFeedback(`Data lapangan ${payload.venue_name} berhasil diperbarui.`);
          } else {
            await window.FutsalApi.courts.create(payload);
            showFeedback(`Lapangan baru ${payload.venue_name} berhasil ditambahkan.`);
          }
          closeCourtFormModal();
          refreshKpiStats();
          loadTab('courts');
        } catch (err) {
          feedbackBox.className = 'p-3 rounded-xl text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200';
          feedbackBox.textContent = err.message || 'Gagal menyimpan data lapangan.';
          feedbackBox.classList.remove('hidden');
        } finally {
          btn.disabled = false;
          btn.textContent = 'Simpan Lapangan';
        }
      });

      document.getElementById('btnCloseCourtModal')?.addEventListener('click', closeCourtFormModal);
      document.getElementById('btnCancelCourtModal')?.addEventListener('click', closeCourtFormModal);

      document.querySelectorAll('.admin-tab').forEach((btn) => {
        btn.addEventListener('click', () => loadTab(btn.dataset.adminTab));
      });

      document.getElementById('btnAdminLoginDemo').addEventListener('click', async () => {
        try {
          const res = await window.FutsalApi.auth.login({
            email: 'admin@futsalmedan.id',
            password: 'Password123!',
          });
          window.FutsalApi.setToken(res.data.token);
          window.FutsalApi.setStoredUser(res.data.user);
          showFeedback('Login admin berhasil!');
          refreshKpiStats();
          loadTab(currentTab);
        } catch (err) {
          showFeedback(err.message, false);
        }
      });

      document.addEventListener('DOMContentLoaded', () => {
        populateMasterOptions();
        loadTab('courts');
      });
    })();
  </script>
</body>
</html>
