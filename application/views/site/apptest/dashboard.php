<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Test dashboard for /apptest_a2a7k - shows the new Application Form pages. */
$u = $this->session->userdata('user_data');
?>
<style>
  .at-wrap { max-width:900px; margin:24px auto 40px; padding:0 16px; float:none; }
  .at-banner { background:linear-gradient(135deg,#0a1f44,#163b78); color:#fff; border-radius:14px; padding:16px 20px; margin-bottom:14px; }
  .at-banner h2 { margin:0 0 4px; font-size:20px; color:#fff; }
  .at-banner p { margin:0; color:#dfe8f6; font-size:13px; }
  .at-badge { display:inline-block; background:#f2b134; color:#06142e; font-size:11px; font-weight:700; border-radius:20px; padding:2px 10px; margin-left:6px; vertical-align:middle; }
  .at-tabs { display:flex; gap:8px; flex-wrap:wrap; margin:0 0 16px; padding:0; list-style:none; }
  .at-tabs a { display:inline-block; padding:10px 18px; border-radius:8px; border:1px solid #c5d1e3; background:#fff; color:#0f2d5c; font-weight:600; text-decoration:none; }
  .at-tabs a.active { background:#0f2d5c; color:#fff; border-color:#0f2d5c; }
  .at-done { background:#ecfdf3; border:1px solid #abefc6; color:#067647; border-radius:10px; padding:14px 16px; }
</style>
<section class="meacontent">
<div class="at-wrap">
  <div class="at-banner">
    <h2>Application Form <span class="at-badge">TEST PAGES</span></h2>
    <p>Logged in as <?php echo html_escape(isset($u['email']) ? $u['email'] : ''); ?>. These are the new pages; they save to this student's own application, like the real ones.</p>
  </div>
  <ul class="at-tabs" role="tablist">
    <li><a href="#" id="atPersonal" class="active" role="tab">1. Personal Details</a></li>
    <li><a href="#" id="edus" role="tab">2. Education Details</a></li>
    <li><a href="#" id="otherinfo" role="tab">3. Next steps</a></li>
  </ul>
  <div id="atPanel" aria-live="polite"></div>
  <div id="loader" style="display:none;text-align:center;padding:20px;">Loading&hellip;</div>
</div>
</section>
<script>
(function ($) {
  var base = <?php echo json_encode(site_url('apptest_a2a7k')); ?>;
  var load;
  // Each loaded page brings its own copy of jQuery, and custom.js moves to the next
  // tab with that copy (.trigger('click') on #edus / #otherinfo). Bind the tab
  // handlers on every jQuery copy present so the move always works.
  function done(tab) {
    $('.at-tabs a').removeClass('active'); $(tab).addClass('active');
    $('#atPanel').html('<div class="at-done"><strong>Saved.</strong> Personal and Education details are saved to this student\'s application. The remaining steps (Other Details, Documents) are still the current pages - open them from the <a href="<?php echo site_url('applicant/dashboard'); ?>">normal dashboard</a>.</div>');
  }
  function bindTabs(jq) {
    jq('#atPersonal').off('click.at').on('click.at', function (e) { e.preventDefault(); load(this, base + '/personal'); });
    jq('#edus').off('click.at').on('click.at', function (e) { e.preventDefault(); load(this, base + '/education'); });
    jq('#otherinfo').off('click.at').on('click.at', function (e) { e.preventDefault(); done(this); });
  }
  bindTabs($);
  load = function (tab, url) {
    $('.at-tabs a').removeClass('active'); $(tab).addClass('active');
    $('#loader').show();
    $.ajax({ url: url, type: 'get', cache: false }).done(function (html) {
      $('#atPanel').html(html); $('#loader').hide();
      if (window.jQuery && window.jQuery !== $) { bindTabs(window.jQuery); }
      window.scrollTo(0, $('.at-tabs').offset().top - 10);
    }).fail(function () { $('#atPanel').html('<p>Could not load the page. Please refresh.</p>'); $('#loader').hide(); });
  };
  load($('#atPersonal')[0], base + '/personal');
})(jQuery);
</script>
