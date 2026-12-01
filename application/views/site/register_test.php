<?php
defined('BASEPATH') OR exit('No direct script access allowed');
/*
 * TEST COPY of the student registration form (Dec 2026) - unlisted page
 * /regtest_a2a7k. Same field names and the same server handler
 * (user/register) as the live form; only the layout and the browser-side
 * checks are new. Every rule checked here is checked again on the server.
 *
 * - Single-column (vertical) layout, navy and white theme.
 * - "Apply For" is the 4th field. The Date of Birth calendar stays locked
 *   until Apply For is chosen, and only offers dates inside that
 *   programme's age band (same table as helpers/a2a_eligibility_helper.php).
 * - Changing Apply For clears the Date of Birth (and a DOB outside the band
 *   clears Apply For), so a stale combination can never be submitted.
 * - The DOB box cannot be typed into: the calendar opens on click.
 * - "Save draft" keeps the answers in this browser only (localStorage),
 *   so half-filled forms never reach the database. Passwords, captcha and
 *   the passport image are never saved in a draft.
 */
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$ageLimits  = isset($age_limits) ? $age_limits : array();
$ageRefDate = isset($age_ref_date) ? $age_ref_date : A2A_AGE_REFERENCE_DATE;
$refLabel   = date('d M Y', strtotime($ageRefDate));
$regOld     = $this->session->flashdata('reg_old');
$msgType    = $this->session->flashdata('message_type');
$countries  = $this->common_model->getCountriesByIdNotInCurrent();
$programmes = array(
    1  => 'UG (Ayush Scholarship)',
    2  => 'PG (Ayush Scholarship)',
    4  => 'PhD',
    8  => 'PhD (Ayush Scholarship)',
    12 => 'Diploma (Languages and Performing Arts only)',
    13 => 'Certificate (Languages and Performing Arts only)',
);
?>
<style>
  /* ---------- Theme: navy and white (this page only) ---------- */
  :root {
    --rg-navy-950:#06142e; --rg-navy-900:#0a1f44; --rg-navy-800:#0f2d5c; --rg-navy-700:#163b78;
    --rg-navy-100:#dfe8f6; --rg-navy-50:#f2f6fc; --rg-ink:#0f1b2d; --rg-muted:#52627a;
    --rg-line:#d3dceb; --rg-err:#b42318; --rg-err-bg:#fef3f2; --rg-ok:#067647; --rg-ok-bg:#ecfdf3;
    --rg-warn-bg:#fff8e6; --rg-gold:#f2b134;
  }
  body { background:#f4f7fb; }
  /* Site header / footer polish on this page */
  .a2a-utility { background:var(--rg-navy-950) !important; }
  .a2a-brand   { background:#fff !important; border-bottom:3px solid var(--rg-gold); }
  .a2a-nav     { background:linear-gradient(180deg,var(--rg-navy-800),var(--rg-navy-900)) !important; }
  .a2a-footer  { background:var(--rg-navy-950) !important; color:#fff; border-top:3px solid var(--rg-gold); }
  /* Menu no longer pushes the page sideways on 992-1200px screens */
  @media (min-width:992px) {
    .a2a-nav__collapse { min-width:0; flex-wrap:wrap; row-gap:0; }
  }
  @media (min-width:992px) and (max-width:1199px) {
    .a2a-menu > li > a { padding:0 8px; font-size:13.5px; }
    .a2a-actions .a2a-btn { padding-left:10px; padding-right:10px; }
  }

  .rg-page { max-width:760px; margin:28px auto 40px; padding:0 16px; color:var(--rg-ink); font-size:15px; float:none; }
  .rg-hero { background:linear-gradient(135deg,var(--rg-navy-900),var(--rg-navy-700)); color:#fff;
             border-radius:14px 14px 0 0; padding:22px 24px; display:flex; gap:16px; align-items:center; }
  .rg-hero img { height:64px; width:auto; filter:brightness(0) invert(1); opacity:.95; }
  .rg-hero h1 { font-size:21px; margin:0 0 4px; font-weight:700; color:#fff; letter-spacing:.2px; }
  .rg-hero p  { margin:0; color:#dfe8f6; font-size:14px; }
  .rg-badge   { display:inline-block; background:var(--rg-gold); color:var(--rg-navy-950); font-size:11px;
                font-weight:700; border-radius:20px; padding:2px 10px; margin-left:6px; vertical-align:middle; }
  .rg-card    { background:#fff; border:1px solid var(--rg-line); border-top:0; border-radius:0 0 14px 14px;
                box-shadow:0 10px 30px -14px rgba(10,31,68,.25); padding:8px 24px 0; }
  .rg-notice  { background:var(--rg-navy-50); border-left:4px solid var(--rg-navy-700); padding:12px 14px;
                border-radius:6px; margin:16px 0 4px; font-size:13.5px; line-height:1.55; }
  .rg-notice strong { color:var(--rg-navy-900); }
  .rg-alert   { border-radius:8px; padding:12px 14px; margin:16px 0 0; font-size:14px; line-height:1.5; }
  .rg-alert--err  { background:var(--rg-err-bg); border:1px solid #fecdca; color:var(--rg-err); }
  .rg-alert--ok   { background:var(--rg-ok-bg); border:1px solid #abefc6; color:var(--rg-ok); }
  .rg-alert--info { background:var(--rg-warn-bg); border:1px solid #f5d48a; color:#7a4b00; }
  .rg-alert a { color:inherit; text-decoration:underline; }
  .rg-alert ul { margin:6px 0 0 18px; padding:0; }

  .rg-section { border:0; margin:22px 0 0; padding:0; min-width:0; }
  .rg-section > legend { width:100%; border:0; font-size:16px; font-weight:700; color:var(--rg-navy-900);
                         margin:0 0 12px; padding:0 0 8px; border-bottom:2px solid var(--rg-navy-100); }
  .rg-step { display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px;
             border-radius:50%; background:var(--rg-navy-800); color:#fff; font-size:12px; margin-right:8px; }
  .rg-field { margin:0 0 16px; }
  .rg-field > label, .rg-label { display:block; font-weight:600; font-size:14px; color:var(--rg-navy-900); margin:0 0 6px; }
  .rg-req { color:var(--rg-err); margin-left:2px; }
  .rg-input, .rg-page select.rg-input {
    display:block; width:100%; height:44px; padding:9px 12px; font-size:15px; color:var(--rg-ink);
    background:#fff; border:1px solid #b9c6da; border-radius:8px; box-shadow:none;
    transition:border-color .15s, box-shadow .15s; }
  .rg-input:focus { outline:0; border-color:var(--rg-navy-700); box-shadow:0 0 0 3px rgba(22,59,120,.18); }
  .rg-input[disabled] { background:#eef2f8; color:#8a97ab; cursor:not-allowed; }
  .rg-input.is-invalid { border-color:var(--rg-err); box-shadow:0 0 0 3px rgba(180,35,24,.12); }
  .rg-input.is-valid   { border-color:#7fb89b; }
  .rg-upper { text-transform:uppercase; }
  .rg-help { font-size:12.5px; color:var(--rg-muted); margin-top:5px; line-height:1.45; }
  .rg-err  { font-size:13px; color:var(--rg-err); margin-top:5px; }
  .rg-err:empty { display:none; }
  .rg-date-wrap { position:relative; }
  .rg-date-wrap .fa { position:absolute; right:13px; top:13px; color:var(--rg-navy-700); pointer-events:none; }
  .rg-date-wrap .rg-input { cursor:pointer; padding-right:38px; }
  .rg-date-wrap .rg-input[disabled] { cursor:not-allowed; }
  .rg-age { margin-top:6px; font-size:13px; color:var(--rg-navy-800); background:var(--rg-navy-50);
            border-radius:6px; padding:6px 10px; display:none; }
  .rg-radios label { font-weight:400; margin-right:22px; cursor:pointer; }
  .rg-radios input { margin-right:6px; }
  .rg-pwlist { list-style:none; margin:8px 0 0; padding:10px 12px; background:var(--rg-navy-50);
               border-radius:8px; font-size:13px; display:none; }
  .rg-pwlist li { padding:2px 0 2px 22px; position:relative; color:var(--rg-err); }
  .rg-pwlist li::before { content:"\2715"; position:absolute; left:4px; }
  .rg-pwlist li.ok { color:var(--rg-ok); }
  .rg-pwlist li.ok::before { content:"\2713"; }
  .rg-captcha { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
  .rg-captcha img { height:46px; border:1px solid var(--rg-line); border-radius:6px; background:#fff; }
  .rg-captcha .rg-input { max-width:200px; }
  .rg-linkbtn { background:none; border:0; color:var(--rg-navy-700); font-weight:600; padding:4px 6px; cursor:pointer; }
  .rg-check { display:flex; gap:10px; align-items:flex-start; font-weight:400 !important; color:var(--rg-ink) !important; }
  .rg-check input { margin-top:4px; flex:0 0 auto; }
  .rg-actions { position:sticky; bottom:0; background:#fff; border-top:1px solid var(--rg-line);
                margin:20px -24px 0; padding:14px 24px; border-radius:0 0 14px 14px;
                display:flex; gap:10px; flex-wrap:wrap; justify-content:space-between; align-items:center; z-index:5; }
  .rg-btn { border-radius:8px; padding:11px 22px; font-size:15px; font-weight:600; border:1px solid transparent; cursor:pointer; }
  .rg-btn--primary { background:var(--rg-navy-800); color:#fff; }
  .rg-btn--primary:hover, .rg-btn--primary:focus { background:var(--rg-navy-950); color:#fff; }
  .rg-btn--primary[disabled] { opacity:.6; cursor:wait; }
  .rg-btn--ghost { background:#fff; color:var(--rg-navy-800); border-color:var(--rg-navy-700); }
  .rg-btn--ghost:hover { background:var(--rg-navy-50); }
  .rg-draftmsg { font-size:13px; color:var(--rg-muted); width:100%; }
  .rg-hidden { display:none !important; }
  /* jQuery UI calendar in navy */
  .ui-datepicker { z-index:2000 !important; font-size:14px; border:1px solid var(--rg-line) !important;
                   border-radius:10px; box-shadow:0 14px 34px -12px rgba(10,31,68,.35); padding:6px; background:#fff; }
  .ui-datepicker .ui-datepicker-header { background:var(--rg-navy-800); color:#fff; border:0; border-radius:8px; }
  .ui-datepicker select.ui-datepicker-month, .ui-datepicker select.ui-datepicker-year { color:var(--rg-ink); font-size:13px; padding:2px; }
  .ui-datepicker .ui-state-active, .ui-datepicker .ui-state-hover { background:var(--rg-navy-700) !important; color:#fff !important; border-color:var(--rg-navy-700) !important; }
  .ui-datepicker .ui-state-disabled { opacity:.3; }
  @media (max-width:520px) {
    .rg-hero { padding:18px 16px; } .rg-hero img { height:48px; }
    .rg-card { padding:4px 16px 0; } .rg-actions { position:static; margin:20px -16px 0; padding:12px 16px; }
    .rg-actions .rg-btn { flex:1 1 auto; }
  }
</style>

<section class="meacontent">
<div class="rg-page">
  <div class="rg-hero">
    <img src="<?php echo base_url(); ?>assets/site/main/images/indian-embelam.png" alt="">
    <div>
      <h1>ICCR Scholarship Programme 2026-27 <span class="rg-badge">TEST COPY</span></h1>
      <p>Student Registration Form &middot; A2A Portal</p>
    </div>
  </div>

  <div class="rg-card">
    <div class="rg-notice" role="note">
      <strong>Please read before you register.</strong> The information you give must match the documents you upload later;
      they are checked by the Indian Mission and the University. Incorrect information, falsified data or more than one
      application will lead to <strong>rejection at any stage</strong>.
      <a href="<?php echo base_url(); ?>assets/site/docs/Policy_Guidelines.pdf" target="_blank" rel="noopener noreferrer">Scholarship Guidelines (PDF)</a>
    </div>

    <?php if ($msgType === 'success') { ?>
      <div class="rg-alert rg-alert--ok" role="status" id="rgServerOk"><strong>Registered.</strong> <?php echo $this->session->flashdata('success'); ?></div>
    <?php } elseif ($msgType === 'error') { ?>
      <div class="rg-alert rg-alert--err" role="alert" tabindex="-1" id="rgServerErr">
        <strong>Please correct the following:</strong><br><?php echo $this->session->flashdata('error'); ?>
        <div style="margin-top:6px;font-size:13px;">Your other answers are kept. Please enter the password, confirm password, captcha and passport image again.</div>
      </div>
    <?php } ?>
    <div class="rg-alert rg-alert--err rg-hidden" role="alert" tabindex="-1" id="rgSummary"></div>
    <div class="rg-alert rg-alert--info rg-hidden" role="status" id="rgDraftBanner"></div>

    <form id="rgForm" action="<?php echo site_url('user/register'); ?>" method="post" enctype="multipart/form-data" novalidate autocomplete="off">
      <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
      <input type="hidden" name="reg_return" value="regtest_a2a7k">

      <!-- 1. Basic details -->
      <fieldset class="rg-section">
        <legend><span class="rg-step">1</span>Basic details</legend>

        <!-- Title (Mr/Ms) is not asked: it is set from Gender below and sent with the form -->
        <input type="hidden" id="student_title" name="student_title" value="">

        <div class="rg-field">
          <label for="gender">Gender<span class="rg-req">*</span></label>
          <select id="gender" name="gender" class="rg-input" required>
            <option value="">Select gender</option>
            <option value="1">Male</option>
            <option value="2">Female</option>
          </select>
          <div class="rg-err" id="err_gender"></div>
        </div>

        <div class="rg-field">
          <label for="country">Nationality<span class="rg-req">*</span></label>
          <select id="country" name="country" class="rg-input" required>
            <option value="">Select nationality</option>
            <?php foreach ($countries as $c) { ?>
              <option value="<?php echo $e($c['id']); ?>"><?php echo $e($c['country_name']); ?></option>
            <?php } ?>
          </select>
          <div class="rg-err" id="err_country"></div>
        </div>

        <div class="rg-field">
          <span class="rg-label" id="isindian_label">Currently staying in India<span class="rg-req">*</span></span>
          <div class="rg-radios" role="radiogroup" aria-labelledby="isindian_label">
            <label><input type="radio" name="isindian" value="1">Yes</label>
            <label><input type="radio" name="isindian" value="2" checked>No</label>
          </div>
          <div class="rg-err" id="err_isindian"></div>
        </div>

        <div class="rg-field">
          <label for="apply_course_type">Apply For<span class="rg-req">*</span></label>
          <select id="apply_course_type" name="apply_course_type" class="rg-input" required>
            <option value="">Select programme</option>
            <?php foreach ($programmes as $id => $label) {
              $lim = isset($ageLimits[$id]) ? $ageLimits[$id] : array('min' => 18, 'max' => null);
              $band = $lim['max'] === null ? $lim['min'] . '+ yrs' : $lim['min'] . '-' . $lim['max'] . ' yrs'; ?>
              <option value="<?php echo (int) $id; ?>"><?php echo $e($label . ' (' . $band . ')'); ?></option>
            <?php } ?>
          </select>
          <div class="rg-help">Age is counted as on <?php echo $e($refLabel); ?>. Changing this clears the Date of Birth.</div>
          <div class="rg-err" id="err_apply_course_type"></div>
        </div>

        <div class="rg-field">
          <label for="dob_display">Date of Birth (as in passport)<span class="rg-req">*</span></label>
          <div class="rg-date-wrap" id="dobWrap" title="Fill the Apply For in the form first">
            <input type="text" id="dob_display" class="rg-input" readonly disabled
                   placeholder="Fill the Apply For in the form first" aria-describedby="dobHelp err_dob">
            <i class="fa fa-calendar" aria-hidden="true"></i>
          </div>
          <input type="hidden" id="dob" name="dob">
          <input type="hidden" id="applicant_date" name="applicant_date">
          <input type="hidden" id="applicant_month" name="applicant_month">
          <input type="hidden" id="applicant_year" name="applicant_year">
          <div class="rg-help" id="dobHelp">Click the box to open the calendar. Only dates allowed for the selected programme can be picked.</div>
          <div class="rg-age" id="dobAge" aria-live="polite"></div>
          <div class="rg-err" id="err_dob"></div>
        </div>

      </fieldset>

      <!-- 2. Applicant name -->
      <fieldset class="rg-section">
        <legend><span class="rg-step">2</span>Applicant name (as in passport)</legend>
        <div class="rg-field">
          <label for="student_fname">First Name<span class="rg-req">*</span></label>
          <input type="text" id="student_fname" name="student_fname" class="rg-input rg-upper" maxlength="15" required data-rule="name" data-label="First Name">
          <div class="rg-err" id="err_student_fname"></div>
        </div>
        <div class="rg-field">
          <label for="student_mname">Middle Name</label>
          <input type="text" id="student_mname" name="student_mname" class="rg-input rg-upper" maxlength="15" data-rule="name" data-label="Middle Name">
          <div class="rg-help">Leave blank if not applicable.</div>
          <div class="rg-err" id="err_student_mname"></div>
        </div>
        <div class="rg-field">
          <label for="student_lname">Last Name<span class="rg-req">*</span></label>
          <input type="text" id="student_lname" name="student_lname" class="rg-input rg-upper" maxlength="15" required data-rule="name" data-label="Last Name">
          <div class="rg-err" id="err_student_lname"></div>
        </div>
      </fieldset>

      <!-- 3. Contact and identity -->
      <fieldset class="rg-section">
        <legend><span class="rg-step">3</span>Contact and identity</legend>
        <div class="rg-field">
          <label for="mobile_no">Mobile Number (with country code)<span class="rg-req">*</span></label>
          <input type="tel" id="mobile_no" name="mobile_no" class="rg-input" maxlength="16" placeholder="e.g. +8801712345678" required>
          <div class="rg-err" id="err_mobile_no"></div>
        </div>
        <div class="rg-field">
          <label for="emailId">Email Address<span class="rg-req">*</span></label>
          <input type="email" id="emailId" name="emailId" class="rg-input" maxlength="40" required>
          <div class="rg-help">All updates are sent here. It cannot be changed later.</div>
          <div class="rg-err" id="err_emailId"></div>
        </div>
        <div class="rg-field">
          <label for="unique_id">Citizenship / Local / Domestic ID Number<span class="rg-req">*</span></label>
          <input type="text" id="unique_id" name="unique_id" class="rg-input rg-upper" maxlength="20" required>
          <div class="rg-help">Letters, digits, - and / only (3 to 20 characters).</div>
          <div class="rg-err" id="err_unique_id"></div>
        </div>
        <div class="rg-field">
          <label for="passport_no">Passport Number<span class="rg-req">*</span></label>
          <input type="text" id="passport_no" name="passport_no" class="rg-input rg-upper" maxlength="10" required>
          <div class="rg-help">Letters and digits only (6 to 10 characters). Do not enter a local ID here.</div>
          <div class="rg-err" id="err_passport_no"></div>
        </div>
        <div class="rg-field">
          <label for="fileInput">Passport Image (JPG, JPEG or PNG, max 1 MB)<span class="rg-req">*</span></label>
          <input type="file" id="fileInput" name="passport" class="rg-input" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required style="height:auto;">
          <div class="rg-err" id="err_passport"></div>
        </div>
      </fieldset>

      <!-- 4. Parent / guardian -->
      <fieldset class="rg-section">
        <legend><span class="rg-step">4</span>Parent / guardian details</legend>
        <div class="rg-field">
          <label for="parentdetail">Details given for<span class="rg-req">*</span></label>
          <select id="parentdetail" name="parent_type" class="rg-input" required>
            <option value="">Select</option>
            <option value="1">Father</option>
            <option value="2">Mother</option>
            <option value="3">Father and Mother</option>
            <option value="4">Guardian</option>
          </select>
          <div class="rg-err" id="err_parent_type"></div>
        </div>
        <?php
        $people = array(
          'father'   => array('father',  "Father's"),
          'mother'   => array('mother',  "Mother's"),
          'guardian' => array('gurdian', "Guardian's"),
        );
        foreach ($people as $sec => $p) { ?>
        <div id="<?php echo $sec; ?>_section" class="rg-hidden">
          <?php foreach (array('fname' => 'First Name', 'mname' => 'Middle Name', 'lname' => 'Last Name') as $k => $lbl) {
            $n = $p[0] . '_' . $k; ?>
          <div class="rg-field">
            <label for="<?php echo $n; ?>"><?php echo $e($p[1] . ' ' . $lbl); ?><?php if ($k !== 'mname') { ?><span class="rg-req">*</span><?php } ?></label>
            <input type="text" id="<?php echo $n; ?>" name="<?php echo $n; ?>" class="rg-input rg-upper" maxlength="15"
                   data-rule="name" data-label="<?php echo $e($p[1] . ' ' . $lbl); ?>" <?php echo $k !== 'mname' ? 'data-need="1"' : ''; ?>>
            <div class="rg-err" id="err_<?php echo $n; ?>"></div>
          </div>
          <?php } ?>
        </div>
        <?php } ?>
      </fieldset>

      <!-- 5. Login password -->
      <fieldset class="rg-section">
        <legend><span class="rg-step">5</span>Create your login password</legend>
        <div class="rg-field">
          <label for="password">Password<span class="rg-req">*</span></label>
          <input type="password" id="password" name="password" class="rg-input" maxlength="40" autocomplete="new-password" required aria-describedby="pwRules err_password">
          <ul class="rg-pwlist" id="pwRules" aria-live="polite">
            <li data-r="len">At least 8 characters</li>
            <li data-r="low">One small letter</li>
            <li data-r="cap">One capital letter</li>
            <li data-r="num">One number</li>
            <li data-r="spe">One special character: ! @ # $ % ^ &amp; * ( ) _</li>
          </ul>
          <div class="rg-err" id="err_password"></div>
        </div>
        <div class="rg-field">
          <label for="cpassword">Confirm Password<span class="rg-req">*</span></label>
          <input type="password" id="cpassword" name="cpassword" class="rg-input" maxlength="40" autocomplete="new-password" required>
          <div class="rg-err" id="err_cpassword"></div>
        </div>
      </fieldset>

      <!-- 6. Verification -->
      <fieldset class="rg-section">
        <legend><span class="rg-step">6</span>Verification</legend>
        <div class="rg-field">
          <label for="userCaptcha">Type the text shown in the image<span class="rg-req">*</span></label>
          <div class="rg-captcha">
            <img id="captchid" src="<?php echo $e($captcha['image_src']); ?>" alt="Captcha image: type the letters shown">
            <button type="button" class="rg-linkbtn" id="refreshImg" aria-label="Show a new captcha image"><i class="fa fa-refresh" aria-hidden="true"></i> New image</button>
            <input type="text" id="userCaptcha" name="userCaptcha" class="rg-input" maxlength="5" autocomplete="off" required>
          </div>
          <div class="rg-help">Letters are case-sensitive.</div>
          <div class="rg-err" id="err_userCaptcha"></div>
        </div>
        <div class="rg-field">
          <label class="rg-check" for="guidelines_ack">
            <input type="checkbox" id="guidelines_ack" name="guidelines_ack" value="1" required>
            <span>I have read the <a href="<?php echo base_url(); ?>assets/site/docs/Policy_Guidelines.pdf" target="_blank" rel="noopener noreferrer">Scholarship Guidelines</a> and confirm that the information I give is correct.<span class="rg-req">*</span></span>
          </label>
          <div class="rg-err" id="err_guidelines_ack"></div>
        </div>
      </fieldset>

      <div class="rg-actions">
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <button type="button" class="rg-btn rg-btn--ghost" id="rgSaveDraft"><i class="fa fa-floppy-o" aria-hidden="true"></i> Save draft</button>
          <button type="button" class="rg-btn rg-btn--ghost rg-hidden" id="rgDiscardDraft">Clear form</button>
        </div>
        <button type="submit" class="rg-btn rg-btn--primary" id="rgSubmit">Submit registration</button>
        <div class="rg-draftmsg" id="rgDraftMsg" aria-live="polite">Your answers are saved automatically in this browser as you type, so a refresh does not lose them. Nothing is sent to ICCR until you press Submit. Passwords, captcha and passport image are never saved.</div>
      </div>
    </form>
  </div>
</div>
</section>

<!-- Bangladesh notice (unchanged behaviour) -->
<div class="modal fade" id="bangladeshModal" tabindex="-1" role="dialog" aria-labelledby="bangladeshModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title" id="bangladeshModalLabel">Important notice</h4></div>
    <div class="modal-body">Applicants from Bangladesh are requested to first register at the <strong>Suborno Jayanti Portal</strong>
      (<a href="https://sjsdhaka.gov.in" target="_blank" rel="noopener">https://sjsdhaka.gov.in</a>) and thereafter on the A2A Portal for the ICCR Scholarship.</div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button></div>
  </div></div>
</div>

<script src="<?php echo base_url(); ?>assets/site/main/js/sha.js"></script>
<script>
(function ($) {
  'use strict';
  var LIMITS    = <?php echo json_encode($ageLimits); ?>;
  var REF_ISO   = <?php echo json_encode($ageRefDate); ?>;
  var REF_TXT   = <?php echo json_encode($refLabel); ?>;
  var OLD       = <?php echo json_encode(is_array($regOld) ? $regOld : null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var SERVER_OK = <?php echo $msgType === 'success' ? 'true' : 'false'; ?>;
  var DRAFT_KEY = 'a2a_regtest_draft_v1';
  var NEVER_SAVE = ['password', 'cpassword', 'userCaptcha', 'passport', 'guidelines_ack', 'reg_return'];
  var LOCK_MSG  = 'Fill the Apply For in the form first';

  var $form = $('#rgForm'), $ct = $('#apply_course_type'), $dobShow = $('#dob_display');
  var refParts = REF_ISO.split('-');
  var REF = new Date(+refParts[0], +refParts[1] - 1, +refParts[2]);

  /* ---------- small helpers ---------- */
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function dmy(d) { return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); }
  function parseIso(s) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); if (!m) return null;
    var d = new Date(+m[1], +m[2] - 1, +m[3]);
    return (d.getFullYear() === +m[1] && d.getMonth() === +m[2] - 1 && d.getDate() === +m[3]) ? d : null;
  }
  function yearsBefore(n) { return new Date(REF.getFullYear() - n, REF.getMonth(), REF.getDate()); }
  function ageOn(d) {
    var a = REF.getFullYear() - d.getFullYear();
    if (REF.getMonth() < d.getMonth() || (REF.getMonth() === d.getMonth() && REF.getDate() < d.getDate())) a--;
    return a;
  }
  function clean(v) { return $.trim(String(v || '').replace(/\s+/g, ' ')); }
  function setErr(name, msg) {
    var $box = $('#err_' + name), $in = $form.find('[name="' + name + '"]');
    if (name === 'dob') $in = $dobShow;
    $box.text(msg || '');
    if ($in.is(':radio,:checkbox')) return;
    $in.toggleClass('is-invalid', !!msg).toggleClass('is-valid', !msg && clean($in.val()) !== '')
       .attr('aria-invalid', msg ? 'true' : 'false');
  }

  /* ---------- age band for the chosen programme ---------- */
  function band() {
    var ct = $ct.val(); if (!ct || !LIMITS[ct]) return null;
    var lim = LIMITS[ct], today = new Date(); today.setHours(0, 0, 0, 0);
    var latest = yearsBefore(lim.min); if (latest > today) latest = today;
    var earliest = lim.max === null ? yearsBefore(100) : yearsBefore(lim.max);
    return { min: lim.min, max: lim.max, earliest: earliest, latest: latest };
  }

  /* ---------- Date of Birth ---------- */
  function setDob(d) {
    if (!d) {
      $('#dob,#applicant_date,#applicant_month,#applicant_year').val('');
      $dobShow.val(''); $('#dobAge').hide().text('');
      return;
    }
    $('#dob').val(iso(d));
    $('#applicant_year').val(d.getFullYear());
    $('#applicant_month').val(pad(d.getMonth() + 1));
    $('#applicant_date').val(pad(d.getDate()));
    $dobShow.val(dmy(d));
    var b = band();
    $('#dobAge').text('Age as on ' + REF_TXT + ': ' + ageOn(d) + ' years' +
      (b ? '  (allowed: ' + b.min + (b.max === null ? '+' : ' to ' + b.max) + ' years)' : '')).show();
  }
  function lockDob(locked) {
    $dobShow.prop('disabled', locked)
      .attr('placeholder', locked ? LOCK_MSG : 'Click to choose your date of birth');
    $('#dobWrap').attr('title', locked ? LOCK_MSG : 'Click to open the calendar');
  }
  function applyBand() {
    var b = band();
    if ($dobShow.hasClass('hasDatepicker')) $dobShow.datepicker('destroy');
    if (!b) { lockDob(true); return; }
    lockDob(false);
    $dobShow.datepicker({
      dateFormat: 'dd/mm/yy', changeMonth: true, changeYear: true, showOn: 'focus',
      minDate: b.earliest, maxDate: b.latest, defaultDate: b.latest,
      yearRange: b.earliest.getFullYear() + ':' + b.latest.getFullYear(),
      onSelect: function () { setDob($dobShow.datepicker('getDate')); checkField('dob'); autoSave(); }
    });
  }
  // Never allow typing / pasting into the date box - the calendar is the only way in
  $dobShow.on('keydown', function (ev) {
    if (ev.key === 'Tab' || ev.key === 'Escape') return;
    if (ev.key === 'Enter' || ev.key === ' ' || ev.key === 'ArrowDown') { ev.preventDefault(); $dobShow.datepicker('show'); return; }
    ev.preventDefault();
  }).on('paste drop cut', function (ev) { ev.preventDefault(); })
    .on('click', function () { if (!this.disabled) $dobShow.datepicker('show'); });
  $('#dobWrap').on('click', function () {
    if ($dobShow.prop('disabled')) { setErr('apply_course_type', LOCK_MSG + '.'); $ct.focus(); }
  });

  // Apply For changed -> DOB is reset (the old date may be outside the new band)
  $ct.on('change', function () {
    var had = $('#dob').val() !== '';
    setDob(null);
    applyBand();
    setErr('dob', '');
    if (had) $('#err_dob').text('Date of Birth was cleared because Apply For changed. Please select it again.');
  });

  /* ---------- rules (same as user/register on the server) ---------- */
  var NAME_RE = /^[A-Za-z]+( [A-Za-z]+)*$/;
  function nameRule(v, label, required) {
    if (v === '') return required ? label + ' is required.' : '';
    if (v.length > 15) return label + ' can be at most 15 characters.';
    if (!NAME_RE.test(v)) return label + ' may contain only English letters and spaces.';
    return '';
  }
  function pwState(p) {
    return { len: p.length >= 8, low: /[a-z]/.test(p), cap: /[A-Z]/.test(p), num: /\d/.test(p), spe: /[!@#$%^&*()_]/.test(p) };
  }
  var RULES = {
    gender: function (v) { return /^[12]$/.test(v) ? '' : 'Gender is required.'; },
    country: function (v) { return v ? '' : 'Nationality is required.'; },
    apply_course_type: function (v) { return (v && LIMITS[v]) ? '' : 'Apply For is required.'; },
    dob: function () {
      if (!$ct.val()) return LOCK_MSG + '.';
      var d = parseIso($('#dob').val()); if (!d) return 'Date of Birth is required.';
      var b = band();
      if (d > b.latest) return 'Applicant must be at least ' + b.min + ' years old as on ' + REF_TXT + '.';
      if (b.max !== null && d < b.earliest) return 'For the selected programme the maximum age is ' + b.max + ' years as on ' + REF_TXT + '.';
      return '';
    },
    isindian: function () { return $form.find('[name="isindian"]:checked').length ? '' : 'Please choose Yes or No.'; },
    mobile_no: function (v) {
      if (v === '') return 'Mobile Number is required.';
      return /^\+?[0-9]{6,15}$/.test(v) ? '' : 'Use digits only with an optional leading +, 6 to 15 digits.';
    },
    emailId: function (v) {
      if (v === '') return 'Email address is required.';
      return (v.length <= 40 && /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) ? '' : 'Please enter a valid email address (max 40 characters).';
    },
    unique_id: function (v) {
      if (v === '') return 'Citizenship/Local/Domestic Number is required.';
      return /^[A-Za-z0-9\/-]{3,20}$/.test(v) ? '' : 'Only letters, digits, - and /, 3 to 20 characters.';
    },
    passport_no: function (v) {
      if (v === '') return 'Passport No. is required.';
      return /^[A-Za-z0-9]{6,10}$/.test(v) ? '' : 'Only letters and digits, 6 to 10 characters.';
    },
    passport: function () {
      var f = document.getElementById('fileInput').files[0];
      if (!f) return 'Passport image is required.';
      if (!/\.(jpe?g|png)$/i.test(f.name)) return 'Passport image must be a JPG, JPEG or PNG file.';
      if (f.size > 1048576) return 'Passport image must be 1 MB or smaller.';
      return '';
    },
    parent_type: function (v) { return /^[1-4]$/.test(v) ? '' : 'Please choose whose details you are giving.'; },
    password: function (v) {
      if (v === '') return 'Password is required.';
      var s = pwState(v);
      return (s.len && s.low && s.cap && s.num && s.spe) ? '' : 'Password does not meet all the rules below.';
    },
    cpassword: function (v) {
      if (v === '') return 'Confirm Password is required.';
      return v === $('#password').val() ? '' : 'Password and Confirm Password do not match.';
    },
    userCaptcha: function (v) { return v === '' ? 'Please enter the captcha text.' : (v.length === 5 ? '' : 'The captcha has 5 characters.'); },
    guidelines_ack: function () { return $('#guidelines_ack').is(':checked') ? '' : 'Please confirm that you have read the Scholarship Guidelines.'; }
  };

  function checkField(name) {
    var $in = $form.find('[name="' + name + '"]');
    var msg;
    if ($in.data('rule') === 'name') {
      if ($in.closest('.rg-hidden').length) { setErr(name, ''); return ''; }
      msg = nameRule(clean($in.val()), $in.data('label'), !!$in.data('need') || $in.prop('required'));
    } else if (RULES[name]) {
      msg = RULES[name]($in.is(':radio,:checkbox,:file') ? '' : clean($in.val()));
    } else { return ''; }
    setErr(name, msg);
    return msg;
  }
  function allFieldNames() {
    var names = [];
    $form.find('[name]').each(function () {
      var n = this.name;
      if (names.indexOf(n) === -1 && this.type !== 'hidden') names.push(n);
    });
    names.splice(names.indexOf('apply_course_type') + 1, 0, 'dob');
    return names;
  }

  // Live checks: after leaving a field, and while correcting a field already marked wrong
  $form.on('blur change', 'input,select', function () {
    if (this.id === 'dob_display' || !this.name || this.type === 'file') return;
    checkField(this.name);
  });
  $form.on('input', 'input', function () {
    if (this.name && $(this).hasClass('is-invalid')) checkField(this.name);
  });
  $('#fileInput').on('change', function () {
    var msg = checkField('passport');
    if (msg && this.files[0]) { this.value = ''; setErr('passport', msg); } // only the wrong file is removed
  });

  // Gender sets the Title the server stores: Male -> Mr (1), Female -> Ms (2)
  function syncTitle() {
    var g = $('#gender').val();
    $('#student_title').val(g === '1' || g === '2' ? g : '');
  }
  $('#gender').on('change', syncTitle);
  // Bangladesh notice
  $('#country').on('change', function () { if (this.value === '10') $('#bangladeshModal').modal('show'); });

  // Parent sections
  function toggleParents(v) {
    $('#father_section').toggleClass('rg-hidden', !(v === '1' || v === '3'));
    $('#mother_section').toggleClass('rg-hidden', !(v === '2' || v === '3'));
    $('#guardian_section').toggleClass('rg-hidden', v !== '4');
    $form.find('.rg-hidden [data-rule="name"]').each(function () { setErr(this.name, ''); });
  }
  $('#parentdetail').on('change', function () { toggleParents(this.value); });

  // Password rule list
  $('#password').on('focus input', function () {
    var s = pwState(this.value);
    $('#pwRules').show().find('li').each(function () { $(this).toggleClass('ok', !!s[$(this).data('r')]); });
    if ($('#cpassword').val()) checkField('cpassword');
  });

  // Captcha refresh
  $('#refreshImg').on('click', function () {
    $.ajax({ url: baseURL + 'home/refreshCaptcha', dataType: 'html', cache: false })
      .done(function (src) { $('#captchid').attr('src', src); $('#userCaptcha').val('').focus(); });
  });

  /* ---------- fill values (server error refill, or draft) ---------- */
  function fill(data) {
    if (!data) return;
    // Apply For first (without the reset), then the DOB that belongs to it
    if (data.apply_course_type && LIMITS[data.apply_course_type]) { $ct.val(String(data.apply_course_type)); }
    applyBand();
    $.each(data, function (k, v) {
      if (v === null || v === '' || k === 'apply_course_type' || k === 'dob' || NEVER_SAVE.indexOf(k) !== -1) return;
      var $f = $form.find('[name="' + k + '"]'); if (!$f.length) return;
      if ($f.is(':radio')) $f.filter('[value="' + v + '"]').prop('checked', true);
      else if ($f.is('select')) { if ($f.find('option[value="' + v + '"]').length) $f.val(String(v)); }
      else if (!$f.is(':file') && $f.attr('type') !== 'hidden') $f.val(v);
    });
    toggleParents($('#parentdetail').val());
    syncTitle();
    // "Vice versa": a saved DOB outside the band of the saved programme resets the programme too
    var d = parseIso(data.dob);
    if (d && $ct.val()) {
      var b = band();
      if (d > b.latest || (b.max !== null && d < b.earliest)) {
        $ct.val(''); applyBand(); setDob(null);
        $('#err_apply_course_type').text('Apply For and Date of Birth did not match, so both were cleared. Please choose them again.');
      } else { setDob(d); $dobShow.datepicker('setDate', d); }
    }
  }

  /* ---------- drafts: this browser only ---------- */
  function store() { try { return window.localStorage; } catch (e) { return null; } }
  function collect() {
    var out = {};
    $form.find('[name]').each(function () {
      var n = this.name;
      if (NEVER_SAVE.indexOf(n) !== -1 || this.type === 'file') return;
      if (this.type === 'hidden' && n !== 'dob') return;
      if (this.type === 'radio') { if (this.checked) out[n] = this.value; return; }
      out[n] = $(this).val();
    });
    return out;
  }
  function showDraftButtons() {
    var s = store(), has = false;
    try { has = !!(s && s.getItem(DRAFT_KEY)); } catch (e) {}
    $('#rgDiscardDraft').toggleClass('rg-hidden', !has);
  }
  function saveDraft(quiet) {
    var s = store();
    if (!s) { $('#rgDraftMsg').text('Drafts cannot be saved in this browser (private mode or storage blocked).'); return; }
    try {
      s.setItem(DRAFT_KEY, JSON.stringify({ savedAt: new Date().toISOString(), data: collect() }));
      if (!quiet) {
        var t = new Date();
        $('#rgDraftMsg').text('Draft saved in this browser at ' + pad(t.getHours()) + ':' + pad(t.getMinutes()) +
          '. Nothing is sent to ICCR until you press Submit. Passwords, captcha and passport image are not saved.');
      }
    } catch (e) { $('#rgDraftMsg').text('Draft could not be saved: browser storage is full or blocked.'); }
    showDraftButtons();
  }
  $('#rgSaveDraft').on('click', function () { saveDraft(false); });

  // Auto-save: every keystroke / selection is written to this browser's storage at once,
  // so a normal or hard refresh (Ctrl+F5) brings the answers back.
  var autoReady = false; // stays off until the page has restored any earlier answers
  function autoSave() {
    if (!autoReady || submitting) return;
    saveDraft(true);
    var t = new Date();
    $('#rgDraftMsg').text('Saved automatically in this browser at ' + pad(t.getHours()) + ':' + pad(t.getMinutes()) + ':' + pad(t.getSeconds()) +
      '. Nothing is sent to ICCR until you press Submit. Passwords, captcha and passport image are never saved.');
  }
  $form.on('input change', 'input,select', function () {
    if (this.type === 'password' || this.type === 'file' || this.name === 'userCaptcha') return;
    autoSave();
  });
  // Last save when the page is closed or refreshed (covers anything not yet saved)
  $(window).on('pagehide beforeunload', function () { autoSave(); });

  $('#rgDiscardDraft').on('click', function () {
    if (!window.confirm('Clear all answers on this form and the copy saved in this browser?')) return;
    autoReady = false;
    var s = store(); try { if (s) s.removeItem(DRAFT_KEY); } catch (e) {}
    $form[0].reset();
    $form.find('.is-invalid,.is-valid').removeClass('is-invalid is-valid');
    $form.find('.rg-err').text('');
    setDob(null); applyBand(); toggleParents(''); syncTitle();
    $('#rgDraftBanner').addClass('rg-hidden');
    $('#rgDraftMsg').text('Form cleared.');
    showDraftButtons();
    autoReady = true;
  });

  /* ---------- submit: everything must pass before anything is sent ---------- */
  var submitting = false;
  $form.on('submit', function (ev) {
    if (submitting) { ev.preventDefault(); return; }
    var errs = [];
    $.each(allFieldNames(), function (_, n) {
      var m = checkField(n);
      if (m) errs.push({ name: n, msg: m });
    });
    if (errs.length) {
      ev.preventDefault();
      var html = '<strong>Please correct ' + errs.length + (errs.length === 1 ? ' item' : ' items') + ':</strong><ul>';
      $.each(errs, function (_, x) { html += '<li><a href="#" data-go="' + x.name + '">' + $('<i>').text(x.msg).html() + '</a></li>'; });
      $('#rgSummary').html(html + '</ul>').removeClass('rg-hidden');
      $('#rgSummary')[0].scrollIntoView({ block: 'start' });
      $('#rgSummary').focus();
      return; // nothing is cleared - the applicant only fixes the marked fields
    }
    $('#rgSummary').addClass('rg-hidden').empty();
    syncTitle();
    saveDraft(true); // keeps the answers in case the server rejects something (e.g. duplicate email)
    // Send only SHA-1 hashes of the passwords (as the live form does)
    var h1 = new jsSHA('SHA-1', 'TEXT'); h1.update($('#password').val());
    var h2 = new jsSHA('SHA-1', 'TEXT'); h2.update($('#cpassword').val());
    $('#password').val(h1.getHash('HEX')); $('#cpassword').val(h2.getHash('HEX'));
    submitting = true;
    $('#rgSubmit').prop('disabled', true).text('Submitting...');
  });
  $('#rgSummary').on('click', 'a[data-go]', function (ev) {
    ev.preventDefault();
    var n = $(this).data('go');
    var $t = n === 'dob' ? $dobShow : $form.find('[name="' + n + '"]').first();
    if ($t.is(':disabled')) $t = $ct;
    $t[0].scrollIntoView({ block: 'center' }); $t.focus();
  });

  /* ---------- start ---------- */
  $(function () {
    applyBand();
    toggleParents($('#parentdetail').val());
    var s = store(), saved = null;
    if (SERVER_OK) {
      try { if (s) s.removeItem(DRAFT_KEY); } catch (e) {}     // registered: the saved copy is no longer needed
    } else {
      // The browser copy is always the newest (it is saved on every keystroke and just before
      // Submit), so it wins over the server's refill; the server refill is the fallback.
      try { var raw = s ? s.getItem(DRAFT_KEY) : null; if (raw) saved = JSON.parse(raw); } catch (e) { saved = null; }
      if (saved && saved.data) {
        fill(saved.data);
        if (!OLD) {
          $('#rgDraftBanner').html('Your answers from <strong>' + $('<i>').text(new Date(saved.savedAt).toLocaleString()).html() +
            '</strong> have been restored. Please enter the password, captcha and passport image before you submit.').removeClass('rg-hidden');
        }
      } else if (OLD) {
        fill(OLD);
      }
      var $b = $('#rgServerErr'); if ($b.length) { $b[0].scrollIntoView({ block: 'start' }); $b.focus(); }
    }
    showDraftButtons();
    autoReady = true;
  });
})(jQuery);
</script>
