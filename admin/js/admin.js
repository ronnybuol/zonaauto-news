/* ZonAuto News v3 — Admin JS */
jQuery(function($){

  /* ── Run Now (normal & test mode) ─────────────────────────── */
  $(document).on('click', '.zonauto-run-btn', function(){
    var mode  = $(this).data('mode');
    var test  = parseInt($(this).data('test') || 0);
    var $st   = $('#zon-status');
    var $sp   = $('#zon-spin');
    var $lbl  = $('#zon-spin-label');

    $('.zonauto-run-btn').prop('disabled', true);
    $st.addClass('hidden').removeClass('error');
    $sp.removeClass('hidden');
    $lbl.text((test ? '[UJI COBA] ' : '') + 'Memproses ' + mode + '… mohon tunggu 1–5 menit');

    $.post(ZonAuto.ajaxurl, {
      action:    'zonauto_run_now',
      nonce:     ZonAuto.nonce,
      mode:      mode,
      test_mode: test
    }, function(r){
      $sp.addClass('hidden');
      $('.zonauto-run-btn').prop('disabled', false);

      if (r.success) {
        var s = r.data.stats || {};
        $st.html(
          '✅ <strong>' + r.data.message + '</strong><br>'
          + '<small>Artikel baru: '  + (s.articles_new || 0)
          + ' | WP posted: '  + (s.posted_wp    || 0)
          + ' | FB posted: '  + (s.posted_fb    || 0)
          + ' | Error: '      + (s.errors       || 0)
          + ' | Durasi: '     + (s.duration_sec || 0) + 's</small>'
        ).removeClass('hidden error');
      } else {
        $st.html('❌ ' + (r.data || 'Error tidak diketahui. Cek debug.log WordPress.'))
           .addClass('error').removeClass('hidden');
      }
    }).fail(function(){
      $sp.addClass('hidden');
      $('.zonauto-run-btn').prop('disabled', false);
      $st.html('❌ Request timeout atau server error. Cek error log.')
         .addClass('error').removeClass('hidden');
    });
  });

  /* ── Verify Facebook Token ─────────────────────────────────── */
  $('#btn-verify-fb').on('click', function(){
    var $b = $(this).prop('disabled', true).text('⏳ Verifikasi...');
    var $r = $('#fb-result');
    $.post(ZonAuto.ajaxurl, { action: 'zonauto_verify_fb', nonce: ZonAuto.nonce }, function(r){
      $b.prop('disabled', false).text('🔍 Verifikasi Token');
      $r.html(r.message || '').css('color', r.ok ? 'green' : 'red');
    });
  });

  /* ── Test RSS Feed ─────────────────────────────────────────── */
  $('#btn-test-rss').on('click', function(){
    var url = $('#rss_url').val();
    if (!url) { alert('Isi URL RSS terlebih dahulu.'); return; }
    var $b = $(this).prop('disabled', true).text('⏳ Mengecek...');
    var $r = $('#rss-result');
    $.post(ZonAuto.ajaxurl, { action: 'zonauto_test_rss', nonce: ZonAuto.nonce, rss_url: url }, function(r){
      $b.prop('disabled', false).text('🔍 Test RSS');
      if (r.success) {
        $r.html('✅ ' + r.data.count + ' entri. Contoh: "' + r.data.sample + '"').css('color','green');
      } else {
        $r.html('❌ ' + r.data).css('color','red');
      }
    });
  });

  /* ── Filter tabel ──────────────────────────────────────────── */
  $(document).on('click', '.zon-filter-btn', function(){
    var $b = $(this);
    var f  = $b.data('status') || $b.data('region');
    var at = $b.data('status') ? 'data-status' : 'data-region';
    $b.closest('.zon-filter').find('.zon-filter-btn').removeClass('active');
    $b.addClass('active');
    $b.closest('.zonauto-card').find('table tbody tr').each(function(){
      $(this).toggle(f === 'all' || $(this).attr(at) === f);
    });
  });

  /* ── Disclaimer preview ────────────────────────────────────── */
  $('[name="zonauto_disclaimer_bg"], [name="zonauto_disclaimer_border"]').on('input', function(){
    $('#disclaimer-preview').css({
      'background':       $('[name="zonauto_disclaimer_bg"]').val(),
      'border-left-color':$('[name="zonauto_disclaimer_border"]').val()
    });
  });
});

  /* ── Reset prompt ke default ─────────────────────────────── */
  $('#btn-reset-rewrite').on('click', function(){
    if (!confirm('Reset prompt Rewrite ke default? Teks kustom akan hilang.')) return;
    $('#prompt_rewrite').val('');
    $('#reset-rewrite-msg').text('✅ Dikosongkan — akan pakai default saat disimpan');
  });
  $('#btn-reset-summary').on('click', function(){
    if (!confirm('Reset prompt Rangkuman ke default? Teks kustom akan hilang.')) return;
    $('#prompt_summary').val('');
    $('#reset-summary-msg').text('✅ Dikosongkan — akan pakai default saat disimpan');
  });
