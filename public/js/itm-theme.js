/* ==========================================================================
   ITM Soft Theme — perilaku global
   Dimuat SETELAH jQuery + DataTables, SEBELUM script halaman (@yield('custom_js')).
   ========================================================================== */
(function ($) {
  'use strict';

  /* ---------- 1. Default DataTables untuk SEMUA tabel ---------- */
  if ($ && $.fn && $.fn.dataTable) {
    $.extend(true, $.fn.dataTable.defaults, {
      pageLength: 10,
      lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
      autoWidth: false,
      language: {
        decimal: ',',
        thousands: '.',
        emptyTable: 'Belum ada data',
        info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
        infoEmpty: 'Tidak ada data',
        infoFiltered: '(disaring dari _MAX_ data)',
        lengthMenu: 'Tampilkan _MENU_',
        loadingRecords: 'Memuat…',
        processing: 'Memproses…',
        search: '',
        searchPlaceholder: 'Cari data…',
        zeroRecords: 'Data tidak ditemukan',
        paginate: { first: '«', last: '»', next: '›', previous: '‹' },
        select: { rows: { _: '%d baris dipilih', 0: '', 1: '1 baris dipilih' } },
        buttons: { copy: 'Salin', print: 'Cetak', colvis: 'Kolom' }
      }
    });

    // Rapikan tombol export & pastikan tabel punya class standar setiap kali DT dibuat
    $(document).on('preInit.dt', function (e, settings) {
      var $t = $(settings.nTable);
      $t.addClass('table table-hover align-middle itm-dt');
    });
    // Jika tabel sempat dibungkus .itm-table-wrap sebelum jadi DataTable, lepas bungkusnya
    // agar kotak pencarian & paging tidak ikut tergeser horizontal.
    $(document).on('init.dt', function (e, settings) {
      var c = settings.nTableWrapper;
      var w = c && c.parentElement;
      if (w && w.classList.contains('itm-table-wrap')) {
        w.parentElement.insertBefore(c, w);
        w.remove();
      }
    });

    // Sesuaikan ulang lebar kolom saat tab / modal / sidebar berubah
    var adjustAll = function () {
      try { $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust(); } catch (err) {}
    };
    $(document).on('shown.bs.tab shown.bs.modal shown.bs.collapse', adjustAll);
    $(window).on('resize', function () { clearTimeout(window.__itmAdj); window.__itmAdj = setTimeout(adjustAll, 150); });
    $(document).on('click', '.burger-btn, .sidebar-hide', function () { setTimeout(adjustAll, 550); });
  }

  /* ---------- 2. Seragamkan tabel non-DataTables ---------- */
  function normalizeTables(root) {
    var tables = (root || document).querySelectorAll('#main-content table, .modal-body table');
    tables.forEach(function (t) {
      if (t.classList.contains('table-plain') || t.classList.contains('itm-raw')) return;
      t.classList.add('table');
      // perbaiki typo class lama
      ['table-stripped', 'table-striiped', 'tabel-stripped'].forEach(function (c) {
        if (t.classList.contains(c)) { t.classList.remove(c); t.classList.add('table-striped'); }
      });
      // bungkus agar bisa digeser horizontal kalau belum ada pembungkus
      var p = t.parentElement;
      if (!p) return;
      var wrapped = p.classList.contains('table-responsive') || p.classList.contains('itm-table-wrap') ||
                    p.classList.contains('dt-layout-cell') || p.classList.contains('dt-scroll-body') ||
                    p.classList.contains('dt-scroll-headInner') || p.classList.contains('dt-scroll-footInner') ||
                    t.closest('table') !== t; // tabel di dalam tabel
      if (t.parentElement && t.parentElement.closest('td')) wrapped = true;
      if (!wrapped) {
        var w = document.createElement('div');
        w.className = 'itm-table-wrap';
        p.insertBefore(w, t);
        w.appendChild(t);
      }
    });
  }

  /* ---------- 3. Sapaan & tanggal di topbar ---------- */
  function fillDateChip() {
    var el = document.getElementById('itm-today');
    if (!el) return;
    try {
      el.textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    } catch (e) {}
  }

  document.addEventListener('DOMContentLoaded', function () {
    normalizeTables(document);
    fillDateChip();
    // tooltip Bootstrap 5 (tanpa jQuery plugin)
    if (window.bootstrap && bootstrap.Tooltip) {
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        try { bootstrap.Tooltip.getOrCreateInstance(el); } catch (e) {}
      });
    }
  });

  window.itmNormalizeTables = normalizeTables;
})(window.jQuery);
