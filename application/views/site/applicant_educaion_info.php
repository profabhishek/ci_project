<style type="text/css">
  /* Dec 2026: navy and white, one qualification per card, fields one under another */
  .edu-head { max-width:820px; margin:0 auto 16px; background:linear-gradient(135deg,#0a1f44,#163b78); color:#fff;
              border-radius:14px; padding:18px 22px; display:flex; gap:14px; align-items:center; }
  .edu-head img { height:52px; filter:brightness(0) invert(1); }
  .edu-head h3 { margin:0 0 2px; font-size:20px; font-weight:700; color:#fff; }
  .edu-head p { margin:0; color:#dfe8f6; font-size:13px; }
  #form-process-education-info { max-width:820px; margin:0 auto 30px; background:#fff; border:1px solid #d3dceb; border-radius:14px;
              box-shadow:0 10px 30px -14px rgba(10,31,68,.25); padding:18px 24px 10px; color:#0f1b2d; }
  #form-process-education-info .edu-intro { font-size:14px; color:#3d4b60; margin:0 0 14px; }
  #form-process-education-info .edu-alert { background:#fff8e6; border:1px solid #f5d48a; color:#7a4b00; border-radius:8px; padding:12px 14px; }
  #form-process-education-info .edu-card { border:1px solid #d3dceb; border-radius:12px; padding:14px 16px 4px; margin:0 0 16px; min-width:0; }
  #form-process-education-info .edu-card > legend { width:auto; border:0; margin:0; padding:0 6px; font-size:16px; font-weight:700; color:#0a1f44; }
  #form-process-education-info .edu-step { display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px; border-radius:50%;
              background:#0f2d5c; color:#fff; font-size:12px; margin-right:8px; vertical-align:middle; }
  #form-process-education-info .edu-req { color:#b42318; margin-left:3px; }
  #form-process-education-info .edu-opt { color:#52627a; font-weight:400; font-size:13px; margin-left:6px; }
  #form-process-education-info .edu-field { margin:0 0 12px; }
  #form-process-education-info .edu-field label { display:block; font-weight:600; font-size:14px; color:#0a1f44; margin:0 0 5px; }
  #form-process-education-info .form-control { height:auto; min-height:42px; padding:9px 12px; font-size:15px; border:1px solid #b9c6da; border-radius:8px; box-shadow:none; }
  #form-process-education-info .form-control:focus { border-color:#163b78; box-shadow:0 0 0 3px rgba(22,59,120,.18); outline:0; }
  #form-process-education-info .form-control.apf-invalid { border-color:#b42318; box-shadow:0 0 0 3px rgba(180,35,24,.12); }
  #form-process-education-info .edu-two { display:flex; gap:12px; }
  #form-process-education-info .edu-two .edu-field { flex:1 1 0; min-width:0; }
  #form-process-education-info .apf-err { color:#b42318; font-size:13px; margin-top:5px; }
  #form-process-education-info .apf-err:empty { display:none; }
  #form-process-education-info .apf-summary { background:#fef3f2; border:1px solid #fecdca; color:#b42318; border-radius:8px; padding:12px 14px; margin:0 0 16px; }
  #form-process-education-info .apf-summary ul { margin:6px 0 0 18px; padding:0; }
  #form-process-education-info .apf-summary li { display:list-item !important; list-style:disc; float:none; margin:2px 0; }
  #form-process-education-info .apf-summary a { color:inherit; text-decoration:underline; }
  #form-process-education-info .apf-restored { background:#fff8e6; border:1px solid #f5d48a; color:#7a4b00; border-radius:8px; padding:10px 14px; margin:0 0 16px; font-size:14px; }
  #form-process-education-info .edu-notes { font-size:13px; color:#3d4b60; background:#f2f6fc; border-radius:8px; padding:10px 12px; margin:4px 0 8px; }
  #form-process-education-info .edu-actions { display:flex; gap:12px; flex-wrap:wrap; margin:16px 0 6px; }
  #form-process-education-info .sbmt { background:#0f2d5c; color:#fff !important; border:0; border-radius:8px; padding:11px 26px; font-weight:600; min-width:120px; text-align:center; display:inline-block; text-decoration:none; }
  #form-process-education-info .sbmt:hover { background:#0a1f44; }
  #form-process-education-info .sbmt[disabled] { opacity:.5; cursor:not-allowed; }
  #form-process-education-info .edu-saved { font-size:13px; color:#52627a; margin:4px 0 10px; }
  @media (max-width:600px) { #form-process-education-info { padding:14px; } #form-process-education-info .edu-two { display:block; } }
</style>

<?php
// Dec 2026: rows, required rows and checks come from the validator so the page,
// the browser checks (assets/site/main/js/a2a-eduform.js) and the server agree.
$this->load->library('a2a_application_validator');
$eduE = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$programmeId = !empty($applicaitonStepOne[0]['programme']) ? (int) $applicaitonStepOne[0]['programme'] : 0;
$eduRows = A2a_application_validator::educationRows($programmeId);
$countries = $this->common_model->getCountries();
$eduCols = array(
    'secondary/high_school' => array('school_leaving_country_x', 'school_leaving_board_name_x', 'school_leaving_university_x', 'school_leaving_subjects_x', 'school_leaving_year_x', 'school_leaving_percentage_x'),
    'high_school/college'   => array('school_leaving_country', 'school_leaving_board_name', 'school_leaving_university', 'school_leaving_subjects', 'school_leaving_year', 'school_leaving_percentage'),
    'undergraduate'         => array('ug_leaving_country', 'ug_leaving_board_name', 'ug_leaving_university', 'ug_leaving_subjects', 'ug_leaving_year', 'ug_leaving_percentage'),
    'postgraduate'          => array('pg_leaving_country', 'pg_leaving_board_name', 'pg_leaving_university', 'pg_leaving_subjects', 'pg_leaving_year', 'pg_leaving_percentage'),
    'phd'                   => array('phd_leaving_country', 'phd_leaving_board_name', 'phd_leaving_university', 'phd_leaving_subjects', 'phd_leaving_year', 'phd_leaving_percentage'),
);
$saved = !empty($applicaitonStepTwo[0]) ? $applicaitonStepTwo[0] : array();
$thisYear = (int) date('Y');
$eduUser = $this->session->userdata('user_data');
?>
<section class="meacontent">
  <div class="edu-head">
    <img src="<?php echo base_url(); ?>assets/site/main/images/indian-embelam.png" alt="">
    <div>
      <h3>Educational Qualifications</h3>
      <p>Application Form for Scholarship through ICCR &middot; Item 25</p>
    </div>
  </div>

  <form id="form-process-education-info" method="post" novalidate>
    <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>" />
    <input type="hidden" name="appno" value="<?php echo $eduE(isset($applicaitonStepOne[0]['application_no']) ? $applicaitonStepOne[0]['application_no'] : ''); ?>" />

    <?php if (empty($eduRows)) { ?>
      <div class="edu-alert">Please fill in and save <strong>Personal Details</strong> first. The qualifications asked for here depend on the Level of Course you choose there.</div>
    <?php } else { ?>
      <p class="edu-intro">Fill in every qualification marked <span class="edu-req">*</span>. Rows marked <em>(optional)</em> may be left empty, but if you start one, complete all its fields. Years must be in order (10th, then 12th, then degree).</p>

      <?php $n = 0; foreach ($eduRows as $key => $r) { list($label, $required) = $r; $n++; $cols = $eduCols[$key];
        $val = function ($i) use ($saved, $cols) { return isset($saved[$cols[$i]]) ? $saved[$cols[$i]] : ''; }; ?>
      <fieldset class="edu-card" data-row="<?php echo $eduE($key); ?>" data-required="<?php echo $required ? '1' : '0'; ?>" data-label="<?php echo $eduE($label); ?>">
        <legend><span class="edu-step"><?php echo $n; ?></span><?php echo $eduE($label); ?>
          <?php echo $required ? '<span class="edu-req">*</span>' : '<em class="edu-opt">(optional)</em>'; ?></legend>

        <div class="edu-field">
          <label for="edu_country_<?php echo $n; ?>">Country</label>
          <select id="edu_country_<?php echo $n; ?>" name="country_<?php echo $eduE($key); ?>" class="form-control" data-f="country">
            <option value="">Select country</option>
            <?php foreach ($countries as $c) { ?>
              <option value="<?php echo $eduE($c['id']); ?>"<?php echo ((string) $val(0) === (string) $c['id']) ? ' selected' : ''; ?>><?php echo $eduE($c['country_name']); ?></option>
            <?php } ?>
          </select>
        </div>
        <div class="edu-field">
          <label for="edu_board_<?php echo $n; ?>">Exam Board / University</label>
          <input type="text" id="edu_board_<?php echo $n; ?>" name="board_<?php echo $eduE($key); ?>" class="form-control" maxlength="100" data-f="board" value="<?php echo $eduE($val(1)); ?>">
        </div>
        <div class="edu-field">
          <label for="edu_inst_<?php echo $n; ?>">Name of Institute / School</label>
          <input type="text" id="edu_inst_<?php echo $n; ?>" name="institute_<?php echo $eduE($key); ?>" class="form-control" maxlength="100" data-f="institute" value="<?php echo $eduE($val(2)); ?>">
        </div>
        <div class="edu-field">
          <label for="edu_subj_<?php echo $n; ?>">Subjects Covered</label>
          <input type="text" id="edu_subj_<?php echo $n; ?>" name="subjects_<?php echo $eduE($key); ?>" class="form-control" maxlength="100" data-f="subjects" placeholder="e.g. Physics, Chemistry, Biology" value="<?php echo $eduE($val(3)); ?>">
        </div>
        <div class="edu-two">
          <div class="edu-field">
            <label for="edu_year_<?php echo $n; ?>">Year of Passing</label>
            <select id="edu_year_<?php echo $n; ?>" name="year_<?php echo $eduE($key); ?>" class="form-control" data-f="year">
              <option value="">Select year</option>
              <?php $sv = (string) $val(4); for ($y = $thisYear; $y >= A2a_application_validator::EDU_MIN_YEAR; $y--) { ?>
                <option value="<?php echo $y; ?>"<?php echo $sv === (string) $y ? ' selected' : ''; ?>><?php echo $y; ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="edu-field">
            <label for="edu_pct_<?php echo $n; ?>">Percentage (%) / Grade</label>
            <input type="text" id="edu_pct_<?php echo $n; ?>" name="percentage_<?php echo $eduE($key); ?>" class="form-control" maxlength="15" data-f="percentage" placeholder="e.g. 78.5 or A+" value="<?php echo $eduE($val(5)); ?>">
          </div>
        </div>
      </fieldset>
      <?php } ?>

      <div class="edu-notes">
        <strong>Note:</strong> UG courses need at least 12 years of school/college education, PG courses at least 15 years and PhD at least 17 years.
      </div>
    <?php } ?>

    <div class="edu-actions">
      <button type="submit" class="sbmt edu-next"<?php echo empty($eduRows) ? ' disabled' : ''; ?>>Next &gt;&gt;</button>
      <?php if (!empty($applicaitonStepTwo)) { ?>
        <a class="sbmt edu-prev" href="<?php echo site_url(); ?>applicant/applicant_education_info_prev?appno=<?php echo $eduE($applicaitonStepTwo[0]['application_no']); ?>" target="_blank" rel="noopener">Preview</a>
      <?php } ?>
    </div>
    <div class="edu-saved" id="eduSaved">Your answers are saved in this browser as you type, so a refresh does not lose them. Press Next to save them to your application.</div>
  </form>
</section>
<script>window.A2A_EDUFORM = <?php echo json_encode(array(
  'uid' => isset($eduUser['userid']) ? (int) $eduUser['userid'] : 0,
  'minYear' => A2a_application_validator::EDU_MIN_YEAR,
  'maxYear' => $thisYear,
), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script src="<?php echo base_url(); ?>assets/site/main/js/a2a-eduform.js?v=20261201a"></script>