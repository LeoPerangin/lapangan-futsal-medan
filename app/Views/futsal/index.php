<?php
/**
 * @var string $title
 * @var string $activePage
 * @var array<int, array<string, mixed>> $courts
 * @var array<string, mixed> $stats
 * @var array<int, array<string, mixed>> $price_categories
 * @var array<int, array<string, mixed>> $districts
 * @var array<int, array<string, mixed>> $surface_types
 * @var array<int, array<string, mixed>> $facilities
 * @var array<string, mixed>|null $medanWeather
 */
$activePage = $activePage ?? 'directory';
$courts = $courts ?? [];
$stats = $stats ?? [];
$priceCategories = $price_categories ?? [];
$districts = $districts ?? [];
$surfaceTypes = $surface_types ?? [];
$facilities = $facilities ?? [];
$medanWeather = $medanWeather ?? null;
$medanCurrent = is_array($medanWeather['medan'] ?? null) ? $medanWeather['medan'] : null;
?>
<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= esc($title ?? 'FutsalMedan | Direktori & Rekomendasi Lapangan Futsal Kota Medan') ?></title>
  <meta name="description" content="Cari, bandingkan harga per jam, lihat fasilitas lengkap, dan temukan rekomendasi lapangan futsal terbaik di Kota Medan." />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui'] },
          colors: {
            lokale: '#059669',
            lokaledark: '#047857',
            lokalesoft: '#ECFDF5',
            lokaleborder: '#A7F3D0',
            ink: '#0F172A',
            muted: '#64748B',
            surface: '#F8FAFC',
          }
        }
      }
    };
  </script>

  <?php if ($activePage === 'map'): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <?php endif; ?>

  <style>
    html { scroll-behavior: smooth; scroll-padding-top: 84px; }
    body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #0F172A; background: #F8FAFC; }
    .nav-blur { background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(12px); }
    .blur-locked {
      filter: blur(5.5px);
      -webkit-filter: blur(5.5px);
      user-select: none;
      pointer-events: none;
      transition: filter 0.25s ease;
    }
    body.auth-authenticated .blur-locked {
      filter: none;
      -webkit-filter: none;
      user-select: auto;
      pointer-events: auto;
    }
    .custom-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
    .custom-scroll::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 999px; }

    /* Interactive Futsal Court Cards */
    .court-card {
      position: relative;
      cursor: pointer;
      transition:
        transform 0.32s cubic-bezier(0.22, 1, 0.36, 1),
        box-shadow 0.32s cubic-bezier(0.22, 1, 0.36, 1),
        border-color 0.25s ease,
        opacity 0.45s cubic-bezier(0.22, 1, 0.36, 1);
      will-change: transform, opacity;
    }
    .court-card.card-reveal-pending {
      opacity: 0;
      transform: translate3d(0, 22px, 0) scale(0.98);
    }
    .court-card.card-revealed {
      opacity: 1;
      transform: translate3d(0, 0, 0) scale(1);
    }
    .court-card.card-revealed:hover {
      transform: translate3d(0, -6px, 0);
      border-color: #6EE7B7;
      box-shadow: 0 18px 34px -12px rgba(5, 150, 105, 0.22), 0 6px 14px -6px rgba(15, 23, 42, 0.08);
    }
    .court-card.card-revealed:active,
    .court-card.court-card-pressed {
      transform: translate3d(0, -1px, 0) scale(0.975);
      box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.28), 0 10px 24px -8px rgba(5, 150, 105, 0.25);
      border-color: #10B981;
    }
    .court-card .court-card-img {
      transition: transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
      will-change: transform;
    }
    .court-card:hover .court-card-img {
      transform: scale(1.06);
    }

    @keyframes courtRipple {
      0% { transform: translate(-50%, -50%) scale(0); opacity: 0.75; }
      100% { transform: translate(-50%, -50%) scale(2.8); opacity: 0; }
    }
    .court-ripple {
      position: absolute;
      border-radius: 9999px;
      background: radial-gradient(circle, rgba(16, 185, 129, 0.28) 0%, rgba(16, 185, 129, 0.14) 60%, transparent 100%);
      pointer-events: none;
      z-index: 20;
      animation: courtRipple 520ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    /* Smooth Modal Backdrop & Panel */
    .modal-backdrop {
      opacity: 0;
      transition: opacity 240ms ease;
    }
    .modal-backdrop.modal-open {
      opacity: 1;
    }
    .modal-panel {
      opacity: 0;
      transform: translate3d(0, 22px, 0) scale(0.95);
      transition:
        transform 300ms cubic-bezier(0.22, 1, 0.36, 1),
        opacity 240ms ease;
      will-change: transform, opacity;
    }
    .modal-backdrop.modal-open .modal-panel {
      opacity: 1;
      transform: translate3d(0, 0, 0) scale(1);
    }

    @keyframes heroKenBurns {
      0% { transform: scale(1.04) translate3d(0%, 0%, 0); }
      50% { transform: scale(1.15) translate3d(-2.5%, -1.5%, 0); }
      100% { transform: scale(1.08) translate3d(2%, 1%, 0); }
    }
    @keyframes heroGlowMove {
      0% { transform: translate3d(-6%, -4%, 0) scale(1); opacity: 0.45; }
      100% { transform: translate3d(6%, 4%, 0) scale(1.12); opacity: 0.7; }
    }
    .hero-bg-motion {
      animation: heroKenBurns 18s ease-in-out infinite alternate;
      will-change: transform;
    }
    .hero-glow-layer {
      background: radial-gradient(circle at 30% 40%, rgba(16, 185, 129, 0.25), transparent 55%),
                  radial-gradient(circle at 75% 65%, rgba(245, 158, 11, 0.16), transparent 50%);
      animation: heroGlowMove 12s ease-in-out infinite alternate;
      will-change: transform, opacity;
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      .hero-bg-motion, .hero-glow-layer, .court-ripple { animation: none; transform: none; }
      .court-card, .court-card .court-card-img, .modal-backdrop, .modal-panel { transition: none; transform: none; opacity: 1; }
    }
  </style>
</head>
<body class="antialiased">
  <script>
    window.FUTSAL_CONFIG = {
      apiV1BaseUrl: <?= json_encode(base_url('api/v1')) ?>,
      assetBaseUrl: <?= json_encode(rtrim(base_url('assets'), '/')) ?>,
      activePage: <?= json_encode($activePage) ?>,
      initialCourts: <?= json_encode($courts) ?>,
      initialWeather: <?= json_encode($medanWeather) ?>,
      master: {
        price_categories: <?= json_encode($priceCategories) ?>,
        districts: <?= json_encode($districts) ?>,
        surface_types: <?= json_encode($surfaceTypes) ?>,
        facilities: <?= json_encode($facilities) ?>
      }
    };
  </script>

  <!-- Toast Notification -->
  <div id="futsalToast" class="hidden fixed bottom-5 right-5 z-[90] max-w-sm">
    <div id="futsalToastCard" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-900 shadow-xl flex items-center gap-2.5">
      <span id="futsalToastDot" class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
      <span id="futsalToastMsg"></span>
    </div>
  </div>

  <!-- Navbar -->
  <header class="sticky top-0 z-40 nav-blur border-b border-slate-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
      <a href="<?= base_url('/') ?>" class="flex items-center gap-2.5 shrink-0">
        <div class="w-9 h-9 rounded-xl bg-lokale text-white flex items-center justify-center font-extrabold text-lg shadow-sm">FM</div>
        <div>
          <span class="font-extrabold text-base tracking-tight text-ink">FutsalMedan</span>
          <span class="hidden sm:inline-block ml-1.5 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full bg-lokalesoft text-lokale border border-lokaleborder">Kota Medan</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-1 text-sm font-semibold">
        <a href="<?= base_url('/') ?>" class="px-3.5 py-2 rounded-lg <?= $activePage === 'directory' ? 'bg-lokalesoft text-lokale' : 'text-slate-600 hover:bg-slate-100' ?>">Cari Lapangan</a>
        <a href="<?= base_url('peta') ?>" class="px-3.5 py-2 rounded-lg <?= $activePage === 'map' ? 'bg-lokalesoft text-lokale' : 'text-slate-600 hover:bg-slate-100' ?>">Peta Medan</a>
        <a href="<?= base_url('admin') ?>" id="navAdminQuickLink" class="hidden px-3.5 py-2 rounded-lg text-slate-600 hover:bg-slate-100">Portal Admin</a>
      </nav>

      <div class="flex items-center gap-2.5">
        <div id="navAuthGuest" class="flex items-center gap-2">
          <button type="button" id="btnNavLogin" data-open-auth="login" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-100">Masuk</button>
          <button type="button" id="btnNavRegister" data-open-auth="register" class="px-4 py-2 rounded-xl text-sm font-bold bg-lokale hover:bg-lokaledark text-white shadow-sm">Daftar</button>
        </div>

        <div id="navAuthUser" class="hidden relative flex items-center gap-2">
          <button type="button" id="btnUserMenuToggle" class="flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50">
            <span id="navUserAvatar" class="w-7 h-7 rounded-lg bg-lokale text-white text-xs font-extrabold flex items-center justify-center">U</span>
            <span id="navUserName" class="hidden sm:inline text-xs font-bold text-ink max-w-[120px] truncate">Pengguna</span>
          </button>

          <div id="userDropdownMenu" class="hidden absolute right-0 top-12 w-56 bg-white rounded-2xl shadow-xl border border-slate-200 p-2 z-50">
            <div class="px-3 py-2 border-b border-slate-100 mb-1">
              <div class="text-xs font-semibold text-muted">Status Akun</div>
              <span id="navUserRoleBadge" class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide border">penyewa</span>
            </div>
            <div id="navAdminSection" class="hidden">
              <a href="<?= base_url('admin') ?>" class="block px-3 py-2 rounded-xl text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Buka Portal Admin</a>
            </div>
            <button type="button" id="btnNavLogout" class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 mt-1">Keluar</button>
          </div>
        </div>
      </div>
    </div>
  </header>

  <?php if ($activePage === 'directory'): ?>
  <!-- Hero Section -->
  <section class="relative overflow-hidden bg-slate-950 text-white py-12 sm:py-16">
    <div class="hero-bg-motion absolute inset-0 bg-cover bg-center" style="background-image: url('<?= base_url('assets/img/hero_futsal.jpg') ?>');" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-gradient-to-r from-slate-950/80 via-emerald-950/60 to-slate-950/75" aria-hidden="true"></div>
    <div class="hero-glow-layer absolute inset-0 pointer-events-none" aria-hidden="true"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-12 gap-8 items-center">
      <div class="lg:col-span-7 space-y-4">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/25 border border-emerald-400/40 text-emerald-100 text-xs font-bold backdrop-blur-sm">
          Direktori &amp; Rekomendasi Lapangan Futsal Kota Medan
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight drop-shadow-sm">
          Temukan Rekomendasi Lapangan Futsal Medan Sesuai Budget &amp; Lokasimu
        </h1>
        <p class="text-slate-100/90 text-sm sm:text-base max-w-2xl">
          Bandingkan tarif per jam (Ekonomis, Standar, hingga Premium), lihat fasilitas lengkap, rating Google Maps, lokasi di peta Medan, dan cuaca terkini sebelum bermain.
        </p>
        <div class="flex flex-wrap gap-3 pt-1">
          <a href="#direktori" class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-sm shadow">Lihat Rekomendasi Lapangan</a>
          <a href="<?= base_url('peta') ?>" class="px-5 py-2.5 rounded-xl bg-slate-950/50 hover:bg-slate-900/70 backdrop-blur-sm border border-white/25 text-white font-bold text-sm">Buka Peta Medan</a>
        </div>
      </div>

      <div class="lg:col-span-5 grid grid-cols-2 gap-3">
        <div class="bg-slate-950/45 backdrop-blur-md border border-white/20 rounded-2xl p-4 shadow-lg">
          <div class="text-xs text-emerald-200 font-semibold">Total Lapangan</div>
          <div class="text-2xl font-extrabold mt-1" id="kpiTotal"><?= (int) ($stats['total_courts'] ?? count($courts)) ?></div>
          <div class="text-[11px] text-slate-200/80 mt-1">Lapangan real di Kota Medan</div>
        </div>
        <div class="bg-slate-950/45 backdrop-blur-md border border-white/20 rounded-2xl p-4 shadow-lg">
          <div class="text-xs text-emerald-200 font-semibold">Kecamatan Tercakup</div>
          <div class="text-2xl font-extrabold mt-1 text-emerald-300"><?= count($districts) ?></div>
          <div class="text-[11px] text-slate-200/80 mt-1">Tersebar di Kota Medan</div>
        </div>
        <div class="bg-slate-950/45 backdrop-blur-md border border-white/20 rounded-2xl p-4 shadow-lg">
          <div class="text-xs text-emerald-200 font-semibold">Kategori Harga</div>
          <div class="text-2xl font-extrabold mt-1 text-amber-300"><?= count($priceCategories) ?></div>
          <div class="text-[11px] text-slate-200/80 mt-1">Ekonomis, Standar &amp; Premium</div>
        </div>
        <div class="bg-slate-950/45 backdrop-blur-md border border-white/20 rounded-2xl p-4 shadow-lg">
          <div class="text-xs text-emerald-200 font-semibold">Rata-rata Tarif/Jam</div>
          <div class="text-2xl font-extrabold mt-1">Rp<?= number_format((int) ($stats['avg_rate_idr'] ?? 130000), 0, ',', '.') ?></div>
          <div class="text-[11px] text-slate-200/80 mt-1">Rating rata-rata <?= number_format((float) ($stats['avg_rating'] ?? 4.7), 1) ?> ★</div>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Main Directory / Map Content -->
  <main id="direktori" class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">

    <?php if ($activePage === 'map'): ?>
    <section class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <span class="inline-block px-2.5 py-0.5 rounded-full bg-lokalesoft text-lokale border border-lokaleborder text-[11px] font-bold uppercase tracking-wider mb-2">Peta Interaktif Kota Medan</span>
        <h1 class="text-2xl font-extrabold text-ink tracking-tight">Peta Sebaran Lapangan Futsal Kota Medan</h1>
        <p class="text-xs sm:text-sm text-muted mt-1">Klik marker pada peta untuk melihat foto lokasi, tarif per jam, fasilitas, dan rute Google Maps.</p>
      </div>
      <a href="<?= base_url('/') ?>" class="shrink-0 px-4 py-2.5 rounded-xl bg-lokale hover:bg-lokaledark text-white text-xs font-extrabold shadow-sm text-center">
        Lihat Daftar Lapangan
      </a>
    </section>
    <?php endif; ?>

    <!-- Mobile Quick Page Switcher -->
    <div class="flex md:hidden items-center gap-2">
      <a href="<?= base_url('/') ?>" class="flex-1 text-center px-3 py-2 rounded-xl text-xs font-bold border <?= $activePage === 'directory' ? 'bg-lokale text-white border-lokale' : 'bg-white text-slate-700 border-slate-200' ?>">Cari Lapangan</a>
      <a href="<?= base_url('peta') ?>" class="flex-1 text-center px-3 py-2 rounded-xl text-xs font-bold border <?= $activePage === 'map' ? 'bg-lokale text-white border-lokale' : 'bg-white text-slate-700 border-slate-200' ?>">Peta Medan</a>
    </div>

    <!-- Medan Weather Widget (App Cuaca) -->
    <section id="medanWeatherWidget" class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-2">
          <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-lokalesoft text-lokale border border-lokaleborder text-[11px] font-bold uppercase tracking-wider">
              <span class="w-1.5 h-1.5 rounded-full bg-lokale"></span>
              Cuaca Real-Time &bull; Kota Medan
            </span>
            <span id="weatherConditionBadge" class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border bg-slate-100 text-slate-700 border-slate-200">
              <?= esc($medanCurrent['kondisi'] ?? 'Memuat cuaca...') ?>
            </span>
            <span id="weatherUpdatedAt" class="text-[11px] font-semibold text-muted">
              <?= $medanCurrent && ! empty($medanCurrent['waktu']) ? 'Update: ' . esc(str_replace('T', ' ', (string) $medanCurrent['waktu'])) . ' WIB' : '' ?>
            </span>
          </div>

          <p id="weatherRecommendation" class="text-xs sm:text-sm font-semibold text-slate-700">
            <?= esc($medanCurrent['rekomendasi_futsal'] ?? 'Mengambil informasi cuaca terkini dari layanan telemetri Sumatera...') ?>
          </p>

          <div id="weatherNearbyList" class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-600"></div>
          <div id="weatherStatusNote" class="hidden text-[11px] font-semibold text-amber-700"></div>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
          <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-center min-w-[88px]">
            <div class="text-[10px] font-bold uppercase tracking-wider text-muted">Suhu</div>
            <div id="weatherTemp" class="text-lg font-extrabold text-ink">
              <?= isset($medanCurrent['suhu']) && $medanCurrent['suhu'] !== null ? esc(number_format((float) $medanCurrent['suhu'], 1)) . '°C' : '--°C' ?>
            </div>
          </div>
          <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-center min-w-[96px]">
            <div class="text-[10px] font-bold uppercase tracking-wider text-muted">Curah Hujan</div>
            <div id="weatherRain" class="text-lg font-extrabold text-ink">
              <?= isset($medanCurrent['hujan']) && $medanCurrent['hujan'] !== null ? esc((string) $medanCurrent['hujan']) . ' mm' : '-- mm' ?>
            </div>
          </div>
          <button type="button" id="btnRefreshWeather" class="px-3.5 py-2.5 rounded-xl border border-lokaleborder bg-lokalesoft hover:bg-emerald-100 text-lokale text-xs font-extrabold transition">
            Perbarui Cuaca
          </button>
        </div>
      </div>
    </section>

    <!-- Price Category Quick Pills -->
    <div class="flex flex-wrap items-center gap-2">
      <span class="text-xs font-bold text-muted mr-1">Kategori Harga/Jam:</span>
      <button type="button" data-price-cat="ALL" class="price-cat-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-lokale text-white border border-lokale">Semua Harga</button>
      <?php foreach ($priceCategories as $pc): ?>
        <button type="button" data-price-cat="<?= (int) $pc['category_id'] ?>" class="price-cat-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-white text-slate-700 border border-slate-200 hover:border-lokale">
          <?= esc($pc['category_name']) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Filter Panel -->
    <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm">
      <div class="grid grid-cols-1 sm:grid-cols-2 <?= $activePage === 'map' ? 'lg:grid-cols-4' : 'lg:grid-cols-5' ?> gap-3">
        <div class="lg:col-span-2">
          <label for="filterSearch" class="block text-[11px] font-bold uppercase tracking-wider text-muted mb-1">Cari GOR / Alamat / Fasilitas</label>
          <input id="filterSearch" type="text" placeholder="Contoh: Village, Terminal, MEGA, Medan Selayang..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-lokale" />
        </div>

        <div>
          <label for="filterDistrict" class="block text-[11px] font-bold uppercase tracking-wider text-muted mb-1">Kecamatan</label>
          <select id="filterDistrict" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-lokale">
            <option value="ALL">Semua Kecamatan</option>
            <?php foreach ($districts as $d): ?>
              <option value="<?= (int) $d['district_id'] ?>"><?= esc($d['district_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="filterSurface" class="block text-[11px] font-bold uppercase tracking-wider text-muted mb-1">Jenis Lantai</label>
          <select id="filterSurface" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-lokale">
            <option value="ALL">Semua Lantai</option>
            <?php foreach ($surfaceTypes as $st): ?>
              <option value="<?= (int) $st['surface_id'] ?>"><?= esc($st['surface_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($activePage === 'directory'): ?>
        <div>
          <label for="filterSort" class="block text-[11px] font-bold uppercase tracking-wider text-muted mb-1">Urutkan</label>
          <select id="filterSort" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-lokale">
            <option value="rating_desc">Rekomendasi (Rating Tertinggi)</option>
            <option value="price_asc">Harga Termurah / Jam</option>
            <option value="price_desc">Harga Termahal / Jam</option>
            <option value="reviews_desc">Ulasan Terbanyak</option>
            <option value="name_asc">Nama GOR (A-Z)</option>
          </select>
        </div>
        <?php endif; ?>
      </div>

      <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
        <div>Menampilkan <strong id="resultCount" class="text-ink"><?= count($courts) ?></strong> <?= $activePage === 'map' ? 'titik lokasi lapangan di peta Medan' : 'lapangan futsal di Medan' ?></div>
        <button type="button" id="btnResetFilters" class="font-bold text-lokale hover:underline">Reset Filter</button>
      </div>
    </section>

    <?php if ($activePage === 'directory'): ?>
    <!-- Court Cards Grid -->
    <section id="courtsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5"></section>
    <?php endif; ?>

    <?php if ($activePage === 'map'): ?>
    <!-- Interactive Medan Map -->
    <section id="peta-section" class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-sm space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
          <h2 class="text-lg font-extrabold text-ink">Peta Lokasi Lapangan Futsal Medan</h2>
          <p class="text-xs text-muted">Hijau = Ekonomis &bull; Biru = Standar &bull; Oranye = Premium</p>
        </div>
        <span class="text-xs font-semibold text-slate-600">Klik marker untuk foto lokasi, tarif &amp; info lengkap</span>
      </div>
      <div id="futsalMap" class="w-full h-[540px] sm:h-[620px] rounded-2xl border border-slate-200 z-10"></div>
    </section>
    <?php endif; ?>
  </main>

  <footer class="border-t border-slate-200 bg-white mt-12 py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-muted">
      <div>&copy; <?= date('Y') ?> FutsalMedan — Direktori &amp; Rekomendasi Lapangan Futsal Kota Medan.</div>
      <div class="flex items-center gap-4">
        <a href="<?= base_url('admin') ?>" id="footerAdminLink" class="hidden font-semibold text-lokale hover:underline">Portal Admin</a>
        <span>PostgreSQL + CodeIgniter 4</span>
      </div>
    </div>
  </footer>

  <!-- Modal Detail Lapangan -->
  <div id="courtDetailModal" class="hidden modal-backdrop fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="modal-panel bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto custom-scroll shadow-2xl border border-slate-200">
      <div class="sticky top-0 bg-white/95 backdrop-blur border-b border-slate-100 px-6 py-4 flex items-center justify-between">
        <div>
          <span id="modalCourtCode" class="text-[11px] font-bold text-lokale uppercase tracking-wider">FUT-001</span>
          <h3 id="modalCourtTitle" class="text-lg font-extrabold text-ink">Detail Lapangan</h3>
        </div>
        <button type="button" id="btnCloseDetailModal" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-500 font-bold">&times;</button>
      </div>

      <div class="p-6 space-y-5">
        <div id="modalCourtBody" class="space-y-4"></div>
      </div>
    </div>
  </div>

  <!-- Auth Modal (Login & Register) -->
  <div id="authModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 p-6 space-y-4">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h3 id="authModalTitle" class="text-lg font-extrabold text-ink">Masuk ke FutsalMedan</h3>
          <p id="authModalSubtitle" class="text-xs text-muted mt-0.5">Gunakan email dan password akun FutsalMedan Anda.</p>
        </div>
        <button type="button" id="btnCloseAuthModal" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-500 font-bold shrink-0">&times;</button>
      </div>

      <div id="authContextNotice" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold"></div>

      <div class="grid grid-cols-2 gap-1 bg-lokalesoft p-1 rounded-full">
        <button type="button" id="btnAuthTabLogin" class="py-2 rounded-full text-xs font-bold transition bg-lokale text-white shadow-sm">Masuk</button>
        <button type="button" id="btnAuthTabRegister" class="py-2 rounded-full text-xs font-semibold transition text-lokale hover:text-lokaledark">Daftar Akun</button>
      </div>

      <!-- Login Panel -->
      <div id="authLoginPanel" class="space-y-4">
        <form id="loginForm" class="space-y-3" novalidate>
          <div>
            <label for="loginEmail" class="block text-xs font-bold text-muted mb-1">Email</label>
            <input type="email" id="loginEmail" required placeholder="email@contoh.com" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-lokale" />
          </div>
          <div>
            <div class="flex items-center justify-between mb-1">
              <label for="loginPassword" class="block text-xs font-bold text-muted">Password</label>
              <button type="button" data-toggle-pw="loginPassword" class="text-[11px] font-bold text-lokale hover:underline">Lihat</button>
            </div>
            <input type="password" id="loginPassword" required placeholder="Masukkan password Anda" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-lokale" />
          </div>

          <div id="loginFeedback" class="hidden"></div>

          <button type="submit" id="btnLoginSubmit" class="w-full py-2.5 rounded-xl bg-lokale hover:bg-lokaledark text-white font-extrabold text-sm shadow-sm">
            Masuk Sekarang
          </button>
        </form>
      </div>

      <!-- Register Panel -->
      <div id="authRegisterPanel" class="hidden space-y-3">
        <form id="registerForm" class="space-y-3" novalidate>
          <div>
            <label for="regFullName" class="block text-xs font-bold text-muted mb-1">Nama Lengkap</label>
            <input type="text" id="regFullName" required placeholder="Nama lengkap Anda" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-lokale" />
          </div>
          <div>
            <label for="regEmail" class="block text-xs font-bold text-muted mb-1">Email</label>
            <input type="email" id="regEmail" required placeholder="email@contoh.com" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-lokale" />
          </div>
          <div>
            <label for="regPhoneNumber" class="block text-xs font-bold text-muted mb-1">Nomor HP / WhatsApp</label>
            <input type="text" id="regPhoneNumber" required placeholder="081234567890" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-lokale" />
          </div>
          <div>
            <div class="flex items-center justify-between mb-1">
              <label for="regPassword" class="block text-xs font-bold text-muted">Password</label>
              <button type="button" data-toggle-pw="regPassword" class="text-[11px] font-bold text-lokale hover:underline">Lihat</button>
            </div>
            <input type="password" id="regPassword" required placeholder="Minimal 8 karakter" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-lokale" />
          </div>
          <div>
            <label for="regPasswordConfirm" class="block text-xs font-bold text-muted mb-1">Konfirmasi Password</label>
            <input type="password" id="regPasswordConfirm" required placeholder="Ulangi password" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-lokale" />
          </div>

          <div id="registerFeedback" class="hidden"></div>

          <button type="submit" id="btnRegisterSubmit" class="w-full py-2.5 rounded-xl bg-lokale hover:bg-lokaledark text-white font-extrabold text-sm shadow-sm">
            Daftar &amp; Masuk
          </button>
        </form>
      </div>
    </div>
  </div>

  <script src="<?= base_url('assets/js/api.js') ?>"></script>
  <script src="<?= base_url('assets/js/auth.js') ?>"></script>
  <script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
