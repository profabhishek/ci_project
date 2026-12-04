<?php
/*
 * Student registration form - Dec 2026 redesign.
 * Step-by-step wizard (Programme > Personal & family > Contact & passport >
 * Password > Review), draft kept in this browser (localStorage, never the
 * password, captcha or passport image), review page with Edit links, and a
 * final "cannot be changed later" confirmation. Field names are unchanged,
 * so User::register() receives exactly what it did before.
 */
$this->load->helper('a2a_eligibility');
$a2aRefLabel = a2a_ref_label();
$a2aAccent = array('general' => '#0b3a75', 'arts' => '#7a1d4f', 'ayush' => '#0f5b3a');
$a2aC = isset($a2aAccent[$section['code']]) ? $a2aAccent[$section['code']] : '#0b3a75';
$a2aDone = ($this->session->flashdata('message_type') == 'success');
$a2aGuidePdf = base_url() . 'assets/site/docs/Policy_Guidelines.pdf';
?>
<style>
  /* ---------- page shell ---------- */
  .a2r-page { background: linear-gradient(180deg, #eef2f8 0, #f6f8fb 320px, #f6f8fb 100%); padding: 28px 12px 56px; }
  .a2r { max-width: 880px; margin: 0 auto; color: #1d2939; font-size: 15px; line-height: 1.5; text-align: left; }
  .a2r *, .a2r *::before, .a2r *::after { box-sizing: border-box; min-width: 0; }
  .a2r [hidden] { display: none !important; }
  .a2r h1, .a2r h2, .a2r h3, .a2r-modal h2 { font-family: inherit; }
  .a2r-head { text-align: center; margin-bottom: 18px; }
  .a2r-head img { height: 64px; width: auto; margin-bottom: 6px; }
  .a2r-head__eyebrow { font-size: 12px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #667085; }
  .a2r-head h1 { margin: 4px 0 2px; font-size: 26px; font-weight: 800; color: #101828; letter-spacing: -.01em; }
  .a2r-head p { margin: 0; color: #475467; font-size: 14.5px; }

  .a2r-secbar { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 14px 16px; background: #fff; border: 1px solid #e4e7ec;
    border-left: 5px solid var(--sc); border-radius: 14px; box-shadow: 0 8px 24px -18px rgba(16,24,40,.45); }
  .a2r-secbar__ico { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; background: var(--sc); color: #fff; font-size: 19px; flex: 0 0 44px; }
  .a2r-secbar__txt { flex: 1; min-width: 200px; line-height: 1.35; }
  .a2r-secbar__txt small { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .09em; color: #667085; font-weight: 700; }
  .a2r-secbar__txt b { display: block; font-size: 17px; color: var(--sc); }
  .a2r-secbar__txt em { display: block; font-style: normal; font-size: 13px; color: #475467; }
  .a2r-link-btn { font-weight: 700; font-size: 13.5px; color: var(--sc); white-space: nowrap; border: 1px solid currentColor; border-radius: 10px; padding: 7px 12px; background: #fff; cursor: pointer; }
  .a2r-link-btn:hover, .a2r-link-btn:focus { background: var(--sc); color: #fff; text-decoration: none; }

  .a2r-note { display: flex; gap: 12px; align-items: flex-start; margin-top: 12px; padding: 12px 14px; border-radius: 12px; background: #fffaeb; border: 1px solid #fedf89; color: #7a2e0e; font-size: 13.5px; }
  .a2r-note i { color: #dc6803; font-size: 17px; margin-top: 1px; }
  .a2r-note button { background: none; border: 0; padding: 0; color: #b54708; font-weight: 700; text-decoration: underline; cursor: pointer; }

  .a2r-flash { margin-top: 14px; padding: 13px 16px; border-radius: 12px; font-size: 14px; display: flex; gap: 12px; align-items: flex-start; }
  .a2r-flash i { font-size: 18px; margin-top: 1px; }
  .a2r-flash--err { background: #fef3f2; border: 1px solid #fecdca; color: #912018; }
  .a2r-flash--draft { background: #eff8ff; border: 1px solid #b2ddff; color: #194185; }
  .a2r-flash__body { flex: 1; }
  .a2r-flash__body b { display: block; margin-bottom: 2px; }
  .a2r-flash .a2r-mini { background: none; border: 0; padding: 0; font-weight: 700; text-decoration: underline; color: inherit; cursor: pointer; }

  /* ---------- stepper ---------- */
  .a2r-steps { list-style: none; margin: 20px 0 0; padding: 0; display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; counter-reset: s; }
  .a2r-steps li { position: relative; }
  .a2r-steps button { width: 100%; background: none; border: 0; padding: 0 2px; text-align: center; cursor: default; color: #98a2b3; font-size: 12.5px; font-weight: 600; line-height: 1.3; }
  .a2r-steps button::before { counter-increment: s; content: counter(s); display: grid; place-items: center; width: 32px; height: 32px; margin: 0 auto 6px; border-radius: 50%;
    background: #fff; border: 2px solid #d0d5dd; color: #667085; font-weight: 800; font-size: 13.5px; position: relative; z-index: 1; transition: all .2s; }
  .a2r-steps li:not(:last-child)::after { content: ""; position: absolute; top: 15px; left: calc(50% + 20px); right: calc(-50% + 20px); height: 2px; background: #d0d5dd; }
  .a2r-steps li.is-done:not(:last-child)::after { background: var(--sc); }
  .a2r-steps li.is-done button { color: #344054; cursor: pointer; }
  .a2r-steps li.is-done button::before { content: "\2713"; background: var(--sc); border-color: var(--sc); color: #fff; }
  .a2r-steps li.is-current button { color: var(--sc); }
  .a2r-steps li.is-current button::before { border-color: var(--sc); color: var(--sc); box-shadow: 0 0 0 4px color-mix(in srgb, var(--sc) 15%, transparent); }

  /* ---------- card ---------- */
  .a2r-card { margin-top: 16px; background: #fff; border: 1px solid #e4e7ec; border-radius: 18px; box-shadow: 0 18px 40px -28px rgba(16,24,40,.45); overflow: hidden; }
  .a2r-step { padding: 26px 28px 8px; border: 0; margin: 0; }
  .a2r-step[hidden] { display: none !important; }
  .a2r-step__title { display: flex; align-items: center; gap: 12px; margin: 0 0 4px; font-size: 19px; font-weight: 800; color: #101828; }
  .a2r-step__title i { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; font-size: 15px; color: var(--sc); background: color-mix(in srgb, var(--sc) 10%, #fff); }
  .a2r-step__sub { margin: 0 0 20px; color: #667085; font-size: 13.5px; }
  .a2r-sub { grid-column: 1 / -1; margin: 6px 0 -4px; padding-top: 14px; border-top: 1px dashed #e4e7ec; font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #667085; }

  .a2r-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 16px 18px; }
  .a2r-f { grid-column: span 6; }
  .a2r-f.c3 { grid-column: span 3; }
  .a2r-f.c2 { grid-column: span 2; }
  .a2r-cond { display: contents; }
  .a2r-f label, .a2r-lbl { display: block; margin: 0 0 6px; font-size: 13.5px; font-weight: 700; color: #344054; }
  .a2r-f label .req, .a2r-lbl .req { color: #d92d20; margin-left: 2px; }
  .a2r-f label .opt { color: #98a2b3; font-weight: 500; font-size: 12px; margin-left: 4px; }
  .a2r-in { display: block; width: 100%; height: 44px; padding: 9px 13px; font-size: 15px; color: #101828; background: #fff; border: 1px solid #d0d5dd; border-radius: 10px;
    box-shadow: 0 1px 2px rgba(16,24,40,.05); transition: border-color .15s, box-shadow .15s; -webkit-appearance: none; appearance: none; }
  select.a2r-in { padding-right: 36px; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='none' stroke='%23667085' stroke-width='1.8' d='M1 1.5l5 5 5-5'/%3E%3C/svg%3E") no-repeat right 14px center; }
  .a2r-in:focus { outline: none; border-color: var(--sc); box-shadow: 0 0 0 4px color-mix(in srgb, var(--sc) 14%, transparent); }
  .a2r-in:disabled { background: #f2f4f7; color: #98a2b3; cursor: not-allowed; }
  .a2r-in.capitalLetter { text-transform: uppercase; }
  .a2r-in.capitalLetter::placeholder { text-transform: none; }
  .a2r-hint { display: block; margin-top: 6px; font-size: 12.5px; color: #667085; line-height: 1.45; }
  .a2r-hint i { margin-right: 3px; }
  .a2r-err { display: block; margin-top: 6px; font-size: 12.5px; font-weight: 700; color: #b42318; }
  .a2r-err:empty { display: none; }
  .a2r-f.has-error .a2r-in, .a2r-f.has-error .a2r-file { border-color: #f04438; }
  .a2r-f.has-error .a2r-in:focus { box-shadow: 0 0 0 4px rgba(240,68,56,.14); }

  .a2r-choice { display: flex; gap: 10px; flex-wrap: wrap; }
  .a2r-choice label { flex: 1 1 120px; display: flex; align-items: center; gap: 9px; margin: 0; padding: 10px 14px; border: 1px solid #d0d5dd; border-radius: 10px; font-weight: 600; cursor: pointer; }
  .a2r-choice input { margin: 0; accent-color: var(--sc); width: 17px; height: 17px; }
  .a2r-choice label:has(input:checked) { border-color: var(--sc); background: color-mix(in srgb, var(--sc) 7%, #fff); color: var(--sc); }

  .a2r-file { position: relative; display: flex; align-items: center; gap: 14px; padding: 14px; border: 1.5px dashed #d0d5dd; border-radius: 12px; background: #fcfcfd; cursor: pointer; transition: border-color .15s, background .15s; }
  .a2r-file:hover, .a2r-file.is-drag { border-color: var(--sc); background: color-mix(in srgb, var(--sc) 5%, #fff); }
  .a2r-file input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
  .a2r-file__ico { width: 48px; height: 48px; border-radius: 10px; flex: 0 0 48px; display: grid; place-items: center; background: color-mix(in srgb, var(--sc) 10%, #fff); color: var(--sc); font-size: 20px; overflow: hidden; }
  .a2r-file__ico img { width: 100%; height: 100%; object-fit: cover; }
  .a2r-file__txt b { display: block; font-size: 14px; color: #101828; word-break: break-all; }
  .a2r-file__txt span { font-size: 12.5px; color: #667085; }

  .a2r-pw { position: relative; }
  .a2r-pw .a2r-in { padding-right: 46px; }
  .a2r-pw__eye { position: absolute; right: 6px; top: 6px; width: 34px; height: 32px; border: 0; background: none; color: #667085; border-radius: 8px; cursor: pointer; }
  .a2r-pw__eye:hover { background: #f2f4f7; }
  .a2r-rules { list-style: none; margin: 10px 0 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 4px 12px; font-size: 12.5px; }
  .a2r-rules li { color: #667085; }
  .a2r-rules li::before { content: "\25CB"; display: inline-block; width: 16px; color: #98a2b3; font-weight: 700; }
  .a2r-rules li.ok { color: #067647; }
  .a2r-rules li.ok::before { content: "\2713"; color: #079455; }

  .a2r-captcha { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
  .a2r-captcha img { height: 44px; width: auto; border: 1px solid #e4e7ec; border-radius: 10px; background: #fff; }
  .a2r-captcha .a2r-in { max-width: 170px; letter-spacing: .12em; }
  .a2r-icon-btn { width: 44px; height: 44px; border: 1px solid #d0d5dd; border-radius: 10px; background: #fff; color: #475467; cursor: pointer; }
  .a2r-icon-btn:hover { border-color: var(--sc); color: var(--sc); }
  .a2r-f .a2r-check { display: flex; gap: 10px; align-items: flex-start; margin: 0; font-weight: 500 !important; font-size: 14px; color: #344054; cursor: pointer; }
  .a2r-check input { margin: 3px 0 0; width: 18px; height: 18px; flex: 0 0 18px; accent-color: var(--sc); }

  /* ---------- review ---------- */
  .a2r-rv { border: 1px solid #e4e7ec; border-radius: 14px; margin-bottom: 14px; overflow: hidden; }
  .a2r-rv__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 16px; background: #f9fafb; border-bottom: 1px solid #e4e7ec; }
  .a2r-rv__head h3 { margin: 0; font-size: 14.5px; font-weight: 800; color: #101828; }
  .a2r-rv__edit { border: 0; background: none; color: var(--sc); font-weight: 700; font-size: 13.5px; cursor: pointer; padding: 4px 6px; border-radius: 6px; }
  .a2r-rv__edit:hover { background: color-mix(in srgb, var(--sc) 9%, #fff); }
  .a2r-rv dl { margin: 0; display: grid; grid-template-columns: repeat(2, 1fr); }
  .a2r-rv dl div { padding: 10px 16px; border-bottom: 1px solid #f2f4f7; }
  .a2r-rv dl div.full { grid-column: 1 / -1; }
  .a2r-rv dt { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #667085; }
  .a2r-rv dd { margin: 2px 0 0; font-size: 14.5px; font-weight: 600; color: #101828; word-break: break-word; }
  .a2r-rv dd.up { text-transform: uppercase; }
  .a2r-rv dd img { display: block; margin-top: 6px; max-height: 120px; max-width: 100%; border-radius: 8px; border: 1px solid #e4e7ec; }
  .a2r-final { margin-top: 6px; padding: 16px; border-radius: 14px; background: #f9fafb; border: 1px solid #e4e7ec; display: grid; gap: 16px; }

  /* ---------- footer nav ---------- */
  .a2r-nav { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 16px 28px; margin-top: 18px; border-top: 1px solid #eaecf0; background: #fcfcfd; }
  .a2r-nav__save { margin-right: auto; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 12.5px; color: #667085; }
  .a2r-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 44px; padding: 0 20px; border-radius: 10px; font-size: 15px; font-weight: 700; border: 1px solid transparent; cursor: pointer; transition: all .15s; text-decoration: none !important; }
  .a2r-btn--primary { background: var(--sc); color: #fff; box-shadow: 0 6px 16px -8px var(--sc); }
  .a2r-btn--primary:hover, .a2r-btn--primary:focus { filter: brightness(1.12); color: #fff; }
  .a2r-btn--ghost { background: #fff; color: #344054; border-color: #d0d5dd; }
  .a2r-btn--ghost:hover { background: #f9fafb; color: #101828; }
  .a2r-btn--quiet { height: 34px; padding: 0 12px; font-size: 13px; background: #fff; color: #344054; border-color: #d0d5dd; }
  .a2r-btn--success { background: #067647; color: #fff; }
  .a2r-btn[disabled] { opacity: .6; cursor: not-allowed; }

  /* ---------- success ---------- */
  .a2r-done { padding: 44px 28px; text-align: center; }
  .a2r-done__ico { width: 72px; height: 72px; margin: 0 auto 14px; border-radius: 50%; display: grid; place-items: center; background: #dcfae6; color: #067647; font-size: 32px; }
  .a2r-done h2 { margin: 0 0 6px; font-size: 24px; font-weight: 800; color: #101828; }
  .a2r-done p { max-width: 520px; margin: 0 auto 20px; color: #475467; }

  /* ---------- dialogs ---------- */
  .a2r-modal { position: fixed; inset: 0; z-index: 10050; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(16,24,40,.55); backdrop-filter: blur(3px); }
  .a2r-modal.is-open { display: flex; animation: a2rFade .2s ease-out; }
  .a2r-modal__box { --sc: <?php echo $a2aC; ?>; width: 100%; max-width: 600px; max-height: calc(100vh - 32px); overflow: auto; background: #fff; border-radius: 20px; box-shadow: 0 30px 70px -20px rgba(16,24,40,.5);
    padding: 28px 28px 22px; text-align: left; color: #1d2939; font-size: 14.5px; line-height: 1.55; animation: a2rRise .25s ease-out; }
  .a2r-modal__badge { width: 52px; height: 52px; border-radius: 14px; display: grid; place-items: center; font-size: 22px; margin-bottom: 14px; }
  .a2r-modal__badge--info { background: color-mix(in srgb, var(--sc) 11%, #fff); color: var(--sc); }
  .a2r-modal__badge--warn { background: #fef0c7; color: #b54708; }
  .a2r-modal h2 { margin: 0 0 6px; font-size: 21px; font-weight: 800; color: #101828; }
  .a2r-modal__lead { margin: 0 0 18px; color: #475467; }
  .a2r-rule { display: flex; gap: 14px; padding: 13px 0; border-top: 1px solid #f2f4f7; }
  .a2r-rule__n { flex: 0 0 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; background: #f2f4f7; color: #344054; font-weight: 800; font-size: 13px; }
  .a2r-rule b { display: block; color: #101828; margin-bottom: 1px; }
  .a2r-rule span { color: #475467; font-size: 13.5px; }
  .a2r-modal__foot { display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; margin-top: 18px; padding-top: 16px; border-top: 1px solid #f2f4f7; }
  .a2r-modal__foot a { margin-right: auto; align-self: center; font-weight: 700; font-size: 13.5px; color: var(--sc); }
  .a2r-keylist { margin: 0 0 4px; padding: 12px 14px; list-style: none; border-radius: 12px; background: #f9fafb; border: 1px solid #eaecf0; display: grid; gap: 6px; }
  .a2r-keylist li { display: flex; justify-content: space-between; gap: 12px; font-size: 13.5px; }
  .a2r-keylist span { color: #667085; }
  .a2r-keylist b { color: #101828; text-align: right; word-break: break-all; }

  .a2r-busy { position: fixed; inset: 0; z-index: 10060; display: none; align-items: center; justify-content: center; background: rgba(255,255,255,.88); backdrop-filter: blur(2px); }
  .a2r-busy.is-open { display: flex; }
  .a2r-busy__box { text-align: center; max-width: 360px; padding: 20px; color: #344054; }
  .a2r-spin { width: 46px; height: 46px; margin: 0 auto 14px; border-radius: 50%; border: 4px solid #e4e7ec; border-top-color: <?php echo $a2aC; ?>; animation: a2rSpin .8s linear infinite; }
  .a2r-busy__box b { display: block; font-size: 17px; color: #101828; margin-bottom: 4px; }

  @keyframes a2rFade { from { opacity: 0; } to { opacity: 1; } }
  @keyframes a2rRise { from { opacity: 0; transform: translateY(12px) scale(.98); } to { opacity: 1; transform: none; } }
  @keyframes a2rSpin { to { transform: rotate(360deg); } }
  .a2r-step.is-entering { animation: a2rRise .25s ease-out; }

  @media (max-width: 720px) {
    .a2r-page { padding: 18px 8px 40px; }
    .a2r-head h1 { font-size: 21px; }
    .a2r-step { padding: 22px 16px 4px; }
    .a2r-nav { padding: 14px 16px; }
    .a2r-f.c3, .a2r-f.c2 { grid-column: span 6; }
    .a2r-steps button { font-size: 0; }
    .a2r-steps li.is-current button { font-size: 11.5px; }
    .a2r-rv dl { grid-template-columns: 1fr; }
    .a2r-rules { grid-template-columns: 1fr; }
    .a2r-nav .a2r-btn { flex: 1 1 auto; }
    .a2r-nav__save { flex-basis: 100%; }
  }
  /* Dec 2026: whole date box opens the calendar; captcha in capitals; OTP dialog */
  #dob:not(:disabled) { cursor: pointer; }
  #dob::-webkit-calendar-picker-indicator { cursor: pointer; }
  .a2r-dobwrap.is-locked { cursor: not-allowed; }
  #userCaptcha { text-transform: uppercase; font-weight: 700; }
  #userCaptcha::placeholder { text-transform: none; font-weight: 500; letter-spacing: normal; }
  .a2r-reject { color: #b42318; font-weight: 800; text-transform: uppercase; letter-spacing: .02em; }
  .a2r-otp-mail { display: block; margin: 4px 0 14px; padding: 10px 14px; border-radius: 10px; background: #f9fafb; border: 1px solid #eaecf0; font-weight: 700; word-break: break-all; }
  .a2r-otp-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
  .a2r-otp-row .a2r-in { max-width: 210px; font-size: 22px; font-weight: 800; letter-spacing: .5em; text-align: center; }
  .a2r-otp-msg { display: block; margin-top: 10px; font-size: 13.5px; }
  .a2r-otp-msg.is-err { color: #b42318; font-weight: 700; }
  .a2r-otp-msg.is-ok { color: #067647; font-weight: 700; }
  .a2r-linkbtn { background: none; border: 0; padding: 0; color: var(--sc); font-weight: 700; text-decoration: underline; cursor: pointer; }
  .a2r-linkbtn[disabled] { color: #98a2b3; text-decoration: none; cursor: default; }
  @media (prefers-reduced-motion: reduce) { .a2r *, .a2r-modal *, .a2r-modal { animation: none !important; transition: none !important; } }
</style>

<section class="meacontent a2r-page" style="--sc:<?php echo $a2aC; ?>">
<div class="a2r">

  <div class="a2r-head">
    <img src="<?php echo site_url(); ?>assets/site/main/images/indian-embelam.png" alt="Emblem of India">
    <div class="a2r-head__eyebrow">ICCR Scholarship Programme 2026-27</div>
    <h1>Student Registration</h1>
    <p>Welcome to the A2A Portal. It takes about 10 minutes, and your progress is saved on this device as you go.</p>
  </div>

  <div class="a2r-secbar">
    <span class="a2r-secbar__ico" aria-hidden="true"><i class="fa <?php echo html_escape($section['icon']); ?>"></i></span>
    <span class="a2r-secbar__txt"><small>You are registering for</small><b><?php echo html_escape($section['title']); ?></b>
      <em>Age limit as on <?php echo html_escape($a2aRefLabel); ?>: <?php echo html_escape($section['age_text']); ?></em></span>
    <a class="a2r-link-btn" href="<?php echo site_url('home/register'); ?>"><i class="fa fa-exchange" aria-hidden="true"></i> Change scholarship</a>
  </div>

<?php if ($a2aDone) { ?>
  <div class="a2r-card">
    <div class="a2r-done" role="status">
      <div class="a2r-done__ico"><i class="fa fa-check" aria-hidden="true"></i></div>
      <h2>Registration successful</h2>
      <p><?php echo $this->session->flashdata('success'); ?> A confirmation has been sent to your email address.</p>
      <a class="a2r-btn a2r-btn--primary" href="<?php echo base_url(); ?>#myLogin"><i class="fa fa-sign-in" aria-hidden="true"></i> Go to login</a>
    </div>
  </div>
  <script>
  // Registration saved on the server: the draft on this device is no longer needed
  try { localStorage.removeItem('a2aRegDraft:v1:<?php echo html_escape($section['code']); ?>'); } catch (e) {}
  </script>
<?php } else { ?>

  <div class="a2r-note">
    <i class="fa fa-shield" aria-hidden="true"></i>
    <div>Enter every detail exactly as in your passport and documents. Wrong information or more than one application leads to <b class="a2r-reject">rejection</b>.
      <button type="button" data-open-guide>Read the guidelines</button></div>
  </div>

  <?php if ($this->session->flashdata('message_type') == 'error') { ?>
  <div class="a2r-flash a2r-flash--err" role="alert" tabindex="-1" id="formErrorBox">
    <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
    <div class="a2r-flash__body"><b>Your registration was not saved. Please correct the following:</b><?php echo $this->session->flashdata('error'); ?>
      <div style="margin-top:6px;font-size:13px;">Your details have been kept. Please select the passport image, enter the password and the captcha again.</div></div>
  </div>
  <?php } ?>

  <div class="a2r-flash a2r-flash--draft" id="a2rDraftBanner" hidden>
    <i class="fa fa-history" aria-hidden="true"></i>
    <div class="a2r-flash__body"><b>Welcome back! Your saved draft has been restored.</b>
      <span id="a2rDraftWhen"></span> For your security, the passport image and password are never saved, so please add them again.
      <button type="button" class="a2r-mini" id="a2rDraftDiscard">Start over with an empty form</button></div>
  </div>

  <ol class="a2r-steps" id="a2rSteps" aria-label="Registration steps">
    <li><button type="button" data-goto="1">Programme</button></li>
    <li><button type="button" data-goto="2">Personal &amp; family</button></li>
    <li><button type="button" data-goto="3">Contact &amp; passport</button></li>
    <li><button type="button" data-goto="4">Password</button></li>
    <li><button type="button" data-goto="5">Review &amp; submit</button></li>
  </ol>

  <div class="a2r-card">
  <form id="identicalForm" action="<?php echo site_url(); ?>index.php/user/register" enctype="multipart/form-data" method="post" novalidate autocomplete="on">
    <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
    <input type="hidden" name="scholarship_section" value="<?php echo html_escape($section['code']); ?>">
    <input type="hidden" id="applicant_date" name="applicant_date">
    <input type="hidden" id="applicant_month" name="applicant_month">
    <input type="hidden" id="applicant_year" name="applicant_year">
    <input type="hidden" id="password_hash" name="password">
    <input type="hidden" id="cpassword_hash" name="cpassword">

    <!-- ================= STEP 1 ================= -->
    <fieldset class="a2r-step" data-step="1">
      <h2 class="a2r-step__title"><i class="fa fa-graduation-cap" aria-hidden="true"></i> Programme &amp; eligibility</h2>
      <p class="a2r-step__sub">Choose your level first. The date of birth calendar then shows only the dates allowed for that level.</p>
      <div class="a2r-grid">
        <div class="a2r-f">
          <label for="apply_course_type">Apply for<span class="req">*</span></label>
          <select class="a2r-in" name="apply_course_type" id="apply_course_type" required>
            <option value="">Select the level you are applying for</option>
            <?php foreach ($levels as $pid => $lv) { ?>
            <option value="<?php echo (int) $pid; ?>"><?php echo html_escape($lv['label']) . ' (' . ($lv['max_age'] === null ? (int) $lv['min_age'] . '+ years' : (int) $lv['min_age'] . '-' . (int) $lv['max_age'] . ' years') . ')'; ?></option>
            <?php } ?>
          </select>
          <small class="a2r-hint"><i class="fa fa-info-circle" aria-hidden="true"></i>Only levels of the <?php echo html_escape($section['title']); ?> are shown.</small>
          <small class="a2r-err" id="err-apply_course_type"></small>
        </div>
        <div class="a2r-f c3">
          <label for="country">Nationality<span class="req">*</span></label>
          <select class="a2r-in" name="country" id="country" required>
            <option value="">Select your nationality</option>
            <?php foreach ($countries as $country) {
              echo '<option value="' . (int) $country['id'] . '">' . html_escape($country['country_name']) . '</option>';
            } ?>
          </select>
          <small class="a2r-err" id="err-country"></small>
        </div>
        <div class="a2r-f c3 a2r-dobwrap" id="dobWrap">
          <label for="dob">Date of birth<span class="req">*</span></label>
          <input type="date" class="a2r-in" id="dob" name="dob" min="1900-01-01" max="<?php echo html_escape(max(array_column($levels, 'dob_max'))); ?>" aria-describedby="dobHint dobError" required>
          <small id="dobHint" class="a2r-hint"><i class="fa fa-info-circle" aria-hidden="true"></i><span>Age limit as on <?php echo html_escape($a2aRefLabel); ?>: <?php echo html_escape($section['age_text']); ?>.</span></small>
          <small id="dobError" class="a2r-err" role="alert" aria-live="assertive"></small>
        </div>
      </div>
    </fieldset>

    <!-- ================= STEP 2 ================= -->
    <fieldset class="a2r-step" data-step="2" hidden>
      <h2 class="a2r-step__title"><i class="fa fa-user" aria-hidden="true"></i> Personal &amp; family details</h2>
      <p class="a2r-step__sub">Names must be in English letters, exactly as printed in your passport.</p>
      <div class="a2r-grid">
        <div class="a2r-f c3">
          <label for="student_title">Title<span class="req">*</span></label>
          <select id="student_title" name="student_title" class="a2r-in" required>
            <option value="">Select</option>
            <option value="1">Mr</option>
            <option value="2">Ms</option>
          </select>
          <small class="a2r-err" id="err-student_title"></small>
        </div>
        <div class="a2r-f c3">
          <label for="gender">Gender<span class="req">*</span></label>
          <select class="a2r-in" name="gender" id="gender" required>
            <option value="">Select</option>
            <option value="1">Male</option>
            <option value="2">Female</option>
          </select>
          <small class="a2r-err" id="err-gender"></small>
        </div>
        <div class="a2r-f c2">
          <label for="student_fname">First name<span class="req">*</span></label>
          <input class="a2r-in capitalLetter" id="student_fname" name="student_fname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15" required autocomplete="given-name" placeholder="As in passport">
          <small class="a2r-err" id="err-student_fname"></small>
        </div>
        <div class="a2r-f c2">
          <label for="student_mname">Middle name<span class="opt">(optional)</span></label>
          <input class="a2r-in capitalLetter" id="student_mname" name="student_mname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15" autocomplete="additional-name">
          <small class="a2r-err" id="err-student_mname"></small>
        </div>
        <div class="a2r-f c2">
          <label for="student_lname">Last name<span class="req">*</span></label>
          <input class="a2r-in capitalLetter" id="student_lname" name="student_lname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15" required autocomplete="family-name" placeholder="Surname / family name">
          <small class="a2r-err" id="err-student_lname"></small>
        </div>
        <div class="a2r-f">
          <label for="unique_id">Citizenship / local / domestic ID number<span class="req">*</span></label>
          <input type="text" class="a2r-in capitalLetter" id="unique_id" name="unique_id" maxlength="20" pattern="^[A-Za-z0-9\/\-]{3,20}$" required placeholder="National ID issued by your country">
          <small class="a2r-hint">Letters, digits, - and /, 3 to 20 characters. Do not enter your passport number here.</small>
          <small class="a2r-err" id="err-unique_id"></small>
        </div>

        <div class="a2r-sub">Parent / guardian</div>
        <div class="a2r-f">
          <label for="parentdetail">Whose details will you give?<span class="req">*</span></label>
          <select class="a2r-in" name="parent_type" id="parentdetail" required>
            <option value="">Select</option>
            <option value="1">Father</option>
            <option value="2">Mother</option>
            <option value="3">Father &amp; Mother</option>
            <option value="4">Guardian</option>
          </select>
          <small class="a2r-err" id="err-parentdetail"></small>
        </div>
        <div class="a2r-cond" id="father_section" style="display:none">
          <div class="a2r-f c2"><label for="father_fname">Father's first name<span class="req">*</span></label>
            <input class="a2r-in capitalLetter" id="father_fname" name="father_fname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-father_fname"></small></div>
          <div class="a2r-f c2"><label for="father_mname">Father's middle name<span class="opt">(optional)</span></label>
            <input class="a2r-in capitalLetter" id="father_mname" name="father_mname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-father_mname"></small></div>
          <div class="a2r-f c2"><label for="father_lname">Father's last name<span class="req">*</span></label>
            <input class="a2r-in capitalLetter" id="father_lname" name="father_lname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-father_lname"></small></div>
        </div>
        <div class="a2r-cond" id="mother_section" style="display:none">
          <div class="a2r-f c2"><label for="mother_fname">Mother's first name<span class="req">*</span></label>
            <input class="a2r-in capitalLetter" id="mother_fname" name="mother_fname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-mother_fname"></small></div>
          <div class="a2r-f c2"><label for="mother_mname">Mother's middle name<span class="opt">(optional)</span></label>
            <input class="a2r-in capitalLetter" id="mother_mname" name="mother_mname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-mother_mname"></small></div>
          <div class="a2r-f c2"><label for="mother_lname">Mother's last name<span class="req">*</span></label>
            <input class="a2r-in capitalLetter" id="mother_lname" name="mother_lname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-mother_lname"></small></div>
        </div>
        <div class="a2r-cond" id="guardian_section" style="display:none">
          <div class="a2r-f c2"><label for="guardian_fname">Guardian's first name<span class="req">*</span></label>
            <input class="a2r-in capitalLetter" id="guardian_fname" name="gurdian_fname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-guardian_fname"></small></div>
          <div class="a2r-f c2"><label for="gurdian_mname">Guardian's middle name<span class="opt">(optional)</span></label>
            <input class="a2r-in capitalLetter" id="gurdian_mname" name="gurdian_mname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-gurdian_mname"></small></div>
          <div class="a2r-f c2"><label for="gurdian_lname">Guardian's last name<span class="req">*</span></label>
            <input class="a2r-in capitalLetter" id="gurdian_lname" name="gurdian_lname" pattern="^[A-Za-z]+( [A-Za-z]+)*$" maxlength="15"><small class="a2r-err" id="err-gurdian_lname"></small></div>
        </div>
      </div>
    </fieldset>

    <!-- ================= STEP 3 ================= -->
    <fieldset class="a2r-step" data-step="3" hidden>
      <h2 class="a2r-step__title"><i class="fa fa-envelope-o" aria-hidden="true"></i> Contact &amp; passport</h2>
      <p class="a2r-step__sub">All updates are sent to this email address. It cannot be changed after registration.</p>
      <div class="a2r-grid">
        <div class="a2r-f c3">
          <label for="emailId">Email address<span class="req">*</span></label>
          <input type="email" class="a2r-in" id="emailId" name="emailId" maxlength="40" required autocomplete="email" placeholder="name@example.com">
          <small class="a2r-err" id="err-emailId"></small>
        </div>
        <div class="a2r-f c3">
          <label for="mobile_no">Mobile number<span class="req">*</span></label>
          <input type="tel" inputmode="tel" class="a2r-in" id="mobile_no" name="mobile_no" maxlength="15" pattern="^\+?[0-9]{6,15}$" required autocomplete="tel" placeholder="+919876543210">
          <small class="a2r-hint">With country code, digits only (max 15 characters).</small>
          <small class="a2r-err" id="err-mobile_no"></small>
        </div>
        <div class="a2r-f c3">
          <label for="passport_no">Passport number<span class="req">*</span></label>
          <input type="text" class="a2r-in capitalLetter" id="passport_no" name="passport_no" maxlength="10" pattern="^[A-Za-z0-9]{6,10}$" required placeholder="6 to 10 letters / digits">
          <small class="a2r-hint">Passport only. Do not enter a local ID here.</small>
          <small class="a2r-err" id="err-passport_no"></small>
        </div>
        <div class="a2r-f c3">
          <span class="a2r-lbl" id="isindian_label">Currently staying in India?<span class="req">*</span></span>
          <div class="a2r-choice" role="radiogroup" aria-labelledby="isindian_label">
            <label><input type="radio" name="isindian" value="1" required> Yes</label>
            <label><input type="radio" name="isindian" value="2" checked required> No</label>
          </div>
          <small class="a2r-err" id="err-isindian"></small>
        </div>
        <div class="a2r-f">
          <label for="fileInput">Passport image (photo page)<span class="req">*</span></label>
          <div class="a2r-file" id="a2rFileBox">
            <span class="a2r-file__ico" id="a2rFileIco"><i class="fa fa-cloud-upload" aria-hidden="true"></i></span>
            <span class="a2r-file__txt"><b id="a2rFileName">Choose or drop your passport image</b><span id="a2rFileMeta">JPG, JPEG or PNG, up to 1 MB</span></span>
            <input type="file" name="passport" id="fileInput" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
          </div>
          <small class="a2r-err" id="err-fileInput"></small>
        </div>
      </div>
    </fieldset>

    <!-- ================= STEP 4 ================= -->
    <fieldset class="a2r-step" data-step="4" hidden>
      <h2 class="a2r-step__title"><i class="fa fa-lock" aria-hidden="true"></i> Create your password</h2>
      <p class="a2r-step__sub">You will log in with your email address and this password. It is never saved in the draft.</p>
      <div class="a2r-grid">
        <div class="a2r-f c3">
          <label for="password">Password<span class="req">*</span></label>
          <div class="a2r-pw">
            <input class="a2r-in" type="password" id="password" maxlength="40" required autocomplete="new-password" aria-describedby="a2rPwRules">
            <button type="button" class="a2r-pw__eye" data-eye="password" aria-label="Show password"><i class="fa fa-eye" aria-hidden="true"></i></button>
          </div>
          <ul class="a2r-rules" id="a2rPwRules" aria-live="polite">
            <li data-rule="len">At least 8 characters</li>
            <li data-rule="low">One small letter</li>
            <li data-rule="up">One capital letter</li>
            <li data-rule="num">One number</li>
            <li data-rule="spc">One of ! @ # $ % ^ &amp; * ( ) _</li>
          </ul>
          <small class="a2r-err" id="err-password"></small>
        </div>
        <div class="a2r-f c3">
          <label for="cpassword">Confirm password<span class="req">*</span></label>
          <div class="a2r-pw">
            <input class="a2r-in" type="password" id="cpassword" maxlength="40" required autocomplete="new-password">
            <button type="button" class="a2r-pw__eye" data-eye="cpassword" aria-label="Show password"><i class="fa fa-eye" aria-hidden="true"></i></button>
          </div>
          <small class="a2r-err" id="err-cpassword"></small>
        </div>
      </div>
    </fieldset>

    <!-- ================= STEP 5: REVIEW ================= -->
    <fieldset class="a2r-step" data-step="5" hidden>
      <h2 class="a2r-step__title"><i class="fa fa-check-square-o" aria-hidden="true"></i> Review your details</h2>
      <p class="a2r-step__sub">Please check everything carefully against your passport. Use <b>Edit</b> to correct anything.</p>
      <div id="a2rReview"></div>
      <div class="a2r-final">
        <div class="a2r-f">
          <label class="a2r-check" for="guidelines_ack">
            <input type="checkbox" id="guidelines_ack" name="guidelines_ack" value="1" required>
            <span>I have read the <a href="<?php echo $a2aGuidePdf; ?>" target="_blank" rel="noopener noreferrer">Scholarship Guidelines (PDF, opens in a new tab)</a> and confirm that all the information above is correct.<span class="req" style="color:#d92d20">*</span></span>
          </label>
          <small class="a2r-err" id="err-guidelines_ack"></small>
        </div>
        <div class="a2r-f">
          <label for="userCaptcha">Type the text shown in the image<span class="req">*</span></label>
          <div class="a2r-captcha">
            <img id="captchid" src="<?php echo $captcha['image_src']; ?>" alt="Captcha: type the letters shown in this image">
            <button type="button" class="a2r-icon-btn" id="refreshImg" aria-label="Show a new captcha image"><i class="fa fa-refresh" aria-hidden="true"></i></button>
            <input type="text" class="a2r-in" name="userCaptcha" id="userCaptcha" maxlength="5" autocomplete="off" autocapitalize="characters" spellcheck="false" required placeholder="5 characters">
          </div>
          <small class="a2r-hint">Capital letters and numbers only. Your typing is shown in capitals automatically.</small>
          <small class="a2r-err" id="err-userCaptcha"></small>
        </div>
      </div>
    </fieldset>

    <div class="a2r-nav">
      <div class="a2r-nav__save">
        <button type="button" class="a2r-btn a2r-btn--quiet" id="a2rSaveDraft"><i class="fa fa-floppy-o" aria-hidden="true"></i> Save draft</button>
        <span id="a2rSaveState" aria-live="polite">Drafts are saved only in this browser.</span>
      </div>
      <button type="button" class="a2r-btn a2r-btn--ghost" id="a2rBack" hidden><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</button>
      <button type="button" class="a2r-btn a2r-btn--primary" id="a2rNext">Continue <i class="fa fa-arrow-right" aria-hidden="true"></i></button>
      <button type="button" class="a2r-btn a2r-btn--success" id="a2rSubmit" hidden><i class="fa fa-paper-plane" aria-hidden="true"></i> Save &amp; register</button>
    </div>
  </form>
  </div>
<?php } ?>

</div>
</section>

<!-- Guidelines dialog -->
<div class="a2r-modal" id="a2rGuide" role="dialog" aria-modal="true" aria-labelledby="a2rGuideTitle">
  <div class="a2r-modal__box">
    <div class="a2r-modal__badge a2r-modal__badge--info"><i class="fa fa-file-text-o" aria-hidden="true"></i></div>
    <h2 id="a2rGuideTitle">Before you begin</h2>
    <p class="a2r-modal__lead">Please read these guidelines carefully. They apply at every stage of the ICCR scholarship process.</p>
    <div class="a2r-rule"><span class="a2r-rule__n">1</span><div><b>Your information must be correct</b>
      <span>Everything you enter on the A2A Portal must match the supporting documents you upload. These are verified by the Indian Mission and the University/Institution at the time of award of scholarship and admission at the time of joining.</span></div></div>
    <div class="a2r-rule"><span class="a2r-rule__n">2</span><div><b>Incorrect information means rejection</b>
      <span>If any information is found to be incorrect in any manner whatsoever, at any stage of the scholarship, the application will be rejected immediately without any intimation.</span></div></div>
    <div class="a2r-rule"><span class="a2r-rule__n">3</span><div><b>One honest application only</b>
      <span>Falsification of data or multiple applications will lead to automatic rejection of the application at any stage of the scholarship process.</span></div></div>
    <div class="a2r-modal__foot">
      <a href="<?php echo $a2aGuidePdf; ?>" target="_blank" rel="noopener noreferrer"><i class="fa fa-download" aria-hidden="true"></i> Full guidelines (PDF)</a>
      <button type="button" class="a2r-btn a2r-btn--primary" data-close-guide>I understand, continue</button>
    </div>
  </div>
</div>

<!-- Final confirmation dialog -->
<div class="a2r-modal" id="a2rConfirm" role="alertdialog" aria-modal="true" aria-labelledby="a2rConfirmTitle" aria-describedby="a2rConfirmText">
  <div class="a2r-modal__box">
    <div class="a2r-modal__badge a2r-modal__badge--warn"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i></div>
    <h2 id="a2rConfirmTitle">Submit your registration?</h2>
    <p class="a2r-modal__lead" id="a2rConfirmText"><b>You cannot change these details after you submit.</b> Please make sure they match your passport exactly. Wrong details or more than one application lead to <b class="a2r-reject">rejection</b> at any stage.</p>
    <ul class="a2r-keylist" id="a2rKeyList"></ul>
    <div class="a2r-modal__foot">
      <button type="button" class="a2r-btn a2r-btn--ghost" data-close-confirm><i class="fa fa-pencil" aria-hidden="true"></i> Go back and check</button>
      <button type="button" class="a2r-btn a2r-btn--success" id="a2rConfirmGo"><i class="fa fa-check" aria-hidden="true"></i> Yes, verify email &amp; submit</button>
    </div>
  </div>
</div>

<!-- Email OTP dialog (Dec 2026) -->
<div class="a2r-modal" id="a2rOtp" role="dialog" aria-modal="true" aria-labelledby="a2rOtpTitle">
  <div class="a2r-modal__box">
    <div class="a2r-modal__badge a2r-modal__badge--info"><i class="fa fa-envelope-o" aria-hidden="true"></i></div>
    <h2 id="a2rOtpTitle">Verify your email address</h2>
    <p class="a2r-modal__lead">We have sent a 6-digit code to:</p>
    <span class="a2r-otp-mail" id="a2rOtpMail"></span>
    <label for="a2rOtpCode" class="a2r-lbl">Enter the 6-digit code</label>
    <div class="a2r-otp-row">
      <input type="text" class="a2r-in" id="a2rOtpCode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" aria-describedby="a2rOtpMsg">
      <button type="button" class="a2r-btn a2r-btn--primary" id="a2rOtpVerify"><i class="fa fa-check" aria-hidden="true"></i> Verify &amp; submit</button>
    </div>
    <span class="a2r-otp-msg" id="a2rOtpMsg" role="status" aria-live="polite"></span>
    <p class="a2r-hint" style="margin-top:12px">Did not get it? Check the spam / junk folder.
      <button type="button" class="a2r-linkbtn" id="a2rOtpResend" disabled>Send a new code</button> <span id="a2rOtpTimer"></span>
      &middot; <button type="button" class="a2r-linkbtn" id="a2rOtpChange">Change email address</button></p>
    <div class="a2r-modal__foot">
      <button type="button" class="a2r-btn a2r-btn--ghost" data-close-otp>Cancel</button>
    </div>
  </div>
</div>

<div class="a2r-busy" id="a2rBusy" role="status" aria-live="assertive">
  <div class="a2r-busy__box"><div class="a2r-spin"></div><b>Uploading and saving your registration...</b>Please wait and do not close or refresh this page.</div>
</div>

<!-- Bangladesh Info Modal (unchanged behaviour) -->
<div class="modal fade" id="bangladeshModal" tabindex="-1" role="dialog" aria-labelledby="bangladeshModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius:16px;">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="bangladeshModalLabel">Important notice</h4>
      </div>
      <div class="modal-body">
        Applicants from Bangladesh are requested to kindly first register at <strong>Suborno Jayanti Portal</strong>
        (<a href="https://sjsdhaka.gov.in" target="_blank" rel="noopener noreferrer">https://sjsdhaka.gov.in</a>) and thereafter on A2A Portal for the ICCR Scholarship.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
        <a href="https://sjsdhaka.gov.in" target="_blank" rel="noopener noreferrer" class="btn btn-primary">Go to portal</a>
      </div>
    </div>
  </div>
</div>

<script type="text/javascript" src="<?php echo base_url(); ?>assets/site/main/js/sha.js"></script>
<script>
(function () {
  'use strict';
  /* ------------------------------------------------------------------
   * Shared data (same rules as the server: a2a_age_limits / a2a_dob_bounds)
   * ------------------------------------------------------------------ */
  var A2A_LEVELS = <?php echo json_encode($levels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var A2A_REF_LABEL = <?php echo json_encode($a2aRefLabel); ?>;
  var A2A_SECTION_AGE = <?php echo json_encode($section['age_text']); ?>;
  var SECTION = <?php echo json_encode($section['code']); ?>;
  var SECTION_TITLE = <?php echo json_encode($section['title']); ?>;
  var DRAFT_KEY = 'a2aRegDraft:v1:' + SECTION;
  var DRAFT_DAYS = 30;
  var HAS_SERVER_OLD = <?php $regOld = $this->session->flashdata('reg_old'); echo is_array($regOld) ? 'true' : 'false'; ?>;
  var SERVER_OLD = <?php echo is_array($regOld) ? json_encode($regOld, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null'; ?>;
  var NEVER_SAVE = { password: 1, cpassword: 1, userCaptcha: 1, passport: 1, guidelines_ack: 1, scholarship_section: 1,
                     applicant_date: 1, applicant_month: 1, applicant_year: 1 };
  NEVER_SAVE[<?php echo json_encode($this->security->get_csrf_token_name()); ?>] = 1;
  var NAME_RE = /^[A-Za-z]+( [A-Za-z]+)*$/;
  var CSRF_NAME = <?php echo json_encode($this->security->get_csrf_token_name()); ?>;
  var URL_CAPTCHA = <?php echo json_encode(site_url('user/reg_captcha')); ?>;
  var URL_CHECK = <?php echo json_encode(site_url('user/reg_check')); ?>;
  var URL_OTP_SEND = <?php echo json_encode(site_url('user/reg_otp_send')); ?>;
  var URL_OTP_VERIFY = <?php echo json_encode(site_url('user/reg_otp_verify')); ?>;
  var MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

  var form = document.getElementById('identicalForm');
  if (!form) { return; }   // success screen
  var $ = window.jQuery;
  var byId = function (id) { return document.getElementById(id); };
  var steps = [].slice.call(form.querySelectorAll('.a2r-step'));
  var TOTAL = steps.length;
  var current = 1, furthest = 1;

  /* ---------------- Date of birth ---------------- */
  function fmt(iso) { var p = iso.split('-'); return parseInt(p[2], 10) + ' ' + MONTHS[parseInt(p[1], 10) - 1] + ' ' + p[0]; }
  function level() { var v = byId('apply_course_type').value; return A2A_LEVELS[v] || null; }
  function applyDobLimits() {
    var dob = byId('dob'), hint = document.querySelector('#dobHint span'), lv = level();
    byId('dobWrap').classList.toggle('is-locked', !lv);
    byId('dobWrap').title = lv ? '' : 'Fill the Apply For in the form first';
    if (!lv) {
      dob.disabled = true;
      hint.textContent = 'Age limit as on ' + A2A_REF_LABEL + ': ' + A2A_SECTION_AGE + '. Select “Apply for” first to choose your date of birth.';
      return;
    }
    dob.disabled = false;
    dob.min = lv.dob_min; dob.max = lv.dob_max;
    hint.textContent = lv.max_age === null
      ? lv.label + ': ' + lv.min_age + ' years or above as on ' + A2A_REF_LABEL + ' (no upper age limit). Born on or before ' + fmt(lv.dob_max) + '.'
      : lv.label + ': ' + lv.min_age + ' to ' + lv.max_age + ' years as on ' + A2A_REF_LABEL + '. Born between ' + fmt(lv.dob_min) + ' and ' + fmt(lv.dob_max) + '.';
  }
  /** Returns an error message, or '' when the DOB is fine. Also fills the hidden D/M/Y fields. */
  function dobProblem() {
    var dob = byId('dob'), v = dob.value, lv = level();
    byId('applicant_date').value = ''; byId('applicant_month').value = ''; byId('applicant_year').value = '';
    if (!lv) { return 'Please choose “Apply for” first.'; }
    if (!v) { return 'Please select your date of birth.'; }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(v) || isNaN(new Date(v + 'T00:00:00').getTime())) { return 'Please enter a valid date.'; }
    if (v > lv.dob_max) { return 'You must be at least ' + lv.min_age + ' years old as on ' + A2A_REF_LABEL + ' (born on or before ' + fmt(lv.dob_max) + ').'; }
    if (v < lv.dob_min) {
      return lv.max_age === null ? 'Please check the year of birth - this date is not valid.'
        : 'For ' + lv.label + ' the maximum age is ' + lv.max_age + ' years as on ' + A2A_REF_LABEL + ' (born on or after ' + fmt(lv.dob_min) + ').';
    }
    var p = v.split('-');
    byId('applicant_date').value = p[2]; byId('applicant_month').value = p[1]; byId('applicant_year').value = p[0];
    return '';
  }
  // Dec 2026: a click anywhere in the date box opens the calendar (not only the icon)
  byId('dob').addEventListener('click', function () {
    if (this.disabled || typeof this.showPicker !== 'function') { return; }
    try { this.showPicker(); } catch (e) { /* older browsers: normal behaviour */ }
  });
  byId('dob').addEventListener('keydown', function (e) {
    if ((e.key === 'Enter' || e.key === ' ') && !this.disabled && typeof this.showPicker === 'function') {
      e.preventDefault(); try { this.showPicker(); } catch (e2) {}
    }
  });
  // While locked, a click on the box says why
  byId('dobWrap').addEventListener('click', function (e) {
    if (!byId('dob').disabled) { return; }
    byId('dobError').textContent = 'Please choose “Apply for” first. The calendar then opens with the dates allowed for that level.';
    byId('dobWrap').classList.add('has-error');
    byId('apply_course_type').focus();
  });
  // Kept for other scripts that call the old names
  window.a2aApplyDobLimits = applyDobLimits;
  window.a2aCheckDob = function () { return dobProblem() === ''; };

  /* ---------------- Parent / guardian sections ---------------- */
  function toggleParents(v) {
    var show = { father_section: v === '1' || v === '3', mother_section: v === '2' || v === '3', guardian_section: v === '4' };
    Object.keys(show).forEach(function (id) {
      var box = byId(id);
      box.style.display = show[id] ? '' : 'none';
      [].forEach.call(box.querySelectorAll('input'), function (i) { i.required = show[id] && !/_mname$/.test(i.id); });
    });
  }
  window.toggleParentSections = toggleParents;

  /* ---------------- Passport image ---------------- */
  var fileUrl = null;
  function fileProblem() {
    var f = byId('fileInput').files && byId('fileInput').files[0];
    if (!f) { return 'Please choose your passport image.'; }
    if (!/\.(jpe?g|png)$/i.test(f.name) || (f.type && !/^image\/(jpeg|png)$/.test(f.type))) { return 'Passport image must be a JPG, JPEG or PNG file.'; }
    if (f.size <= 0) { return 'This file is empty. Please choose another copy.'; }
    if (f.size > 1048576) { return 'Passport image must be 1 MB or smaller (this one is ' + (f.size / 1048576).toFixed(2) + ' MB).'; }
    return '';
  }
  function showFile() {
    var f = byId('fileInput').files && byId('fileInput').files[0], ico = byId('a2rFileIco');
    if (fileUrl) { URL.revokeObjectURL(fileUrl); fileUrl = null; }
    if (!f) {
      byId('a2rFileName').textContent = 'Choose or drop your passport image';
      byId('a2rFileMeta').textContent = 'JPG, JPEG or PNG, up to 1 MB';
      ico.innerHTML = '<i class="fa fa-cloud-upload" aria-hidden="true"></i>';
      return;
    }
    byId('a2rFileName').textContent = f.name;
    byId('a2rFileMeta').textContent = (f.size / 1024).toFixed(0) + ' KB · click to change';
    if (/^image\/(jpeg|png)$/.test(f.type)) {
      fileUrl = URL.createObjectURL(f);
      ico.innerHTML = '';
      var img = new Image(); img.alt = ''; img.src = fileUrl; ico.appendChild(img);
    }
  }

  /* ---------------- Password ---------------- */
  var PW_RULES = { len: function (p) { return p.length >= 8; }, low: function (p) { return /[a-z]/.test(p); }, up: function (p) { return /[A-Z]/.test(p); },
                   num: function (p) { return /\d/.test(p); }, spc: function (p) { return /[!@#$%^&*()_]/.test(p); } };
  function paintPwRules() {
    var p = byId('password').value;
    [].forEach.call(document.querySelectorAll('#a2rPwRules li'), function (li) { li.classList.toggle('ok', PW_RULES[li.getAttribute('data-rule')](p)); });
  }
  function pwProblem() {
    var p = byId('password').value;
    if (!p) { return 'Please create a password.'; }
    for (var k in PW_RULES) { if (!PW_RULES[k](p)) { return 'Your password does not meet all the rules below.'; } }
    return '';
  }

  /* ---------------- Field validation ---------------- */
  var LABEL_MSG = {
    student_fname: 'First name', student_mname: 'Middle name', student_lname: 'Last name',
    father_fname: "Father's first name", father_mname: "Father's middle name", father_lname: "Father's last name",
    mother_fname: "Mother's first name", mother_mname: "Mother's middle name", mother_lname: "Mother's last name",
    guardian_fname: "Guardian's first name", gurdian_mname: "Guardian's middle name", gurdian_lname: "Guardian's last name"
  };
  function isActive(el) {
    var cond = el.closest('.a2r-cond');
    return !(cond && cond.style.display === 'none');
  }
  function problemOf(el) {
    var id = el.id, v = (el.value || '').trim();
    if (id === 'dob') { return dobProblem(); }
    if (id === 'fileInput') { return fileProblem(); }
    if (id === 'password') { return pwProblem(); }
    if (id === 'cpassword') {
      if (!el.value) { return 'Please type the password again.'; }
      return el.value === byId('password').value ? '' : 'The two passwords do not match.';
    }
    if (el.type === 'radio') { return form.querySelector('input[name="' + el.name + '"]:checked') ? '' : 'Please choose one option.'; }
    if (el.type === 'checkbox') { return el.checked ? '' : 'Please tick this box to continue.'; }
    if (!v) { return el.required ? (el.tagName === 'SELECT' ? 'Please select an option.' : 'This field is required.') : ''; }
    if (LABEL_MSG[id]) { return NAME_RE.test(v) ? '' : LABEL_MSG[id] + ' may contain only English letters and single spaces.'; }
    switch (id) {
      case 'emailId':
        return /^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/.test(v) && v.length <= 40 ? '' : 'Please enter a valid email address (max 40 characters).';
      case 'mobile_no':
        return /^\+?[0-9]{6,15}$/.test(v) && v.length <= 15 ? '' : 'Enter digits only with country code, e.g. +919876543210 (max 15 characters).';
      case 'passport_no':
        return /^[A-Za-z0-9]{6,10}$/.test(v) ? '' : 'Passport number must be 6 to 10 letters or digits, no spaces.';
      case 'unique_id':
        return /^[A-Za-z0-9\/\-]{3,20}$/.test(v) ? '' : 'Use 3 to 20 letters, digits, - or / (no spaces).';
      case 'gender': case 'student_title':
        var t = byId('student_title').value, g = byId('gender').value;
        return (t && g && t !== g) ? 'Title and gender do not match (Mr = Male, Ms = Female).' : '';
      case 'userCaptcha':
        return /^[A-Z0-9]{5}$/.test(v.toUpperCase()) ? '' : 'Please type the 5 characters shown in the image.';
    }
    return '';
  }
  function setError(el, msg) {
    var errId = el.type === 'radio' ? 'err-' + el.name : 'err-' + el.id;
    var box = el.id === 'dob' ? byId('dobError') : byId(errId);
    var f = el.closest('.a2r-f');
    if (box) { box.textContent = msg || ''; }
    if (f) { f.classList.toggle('has-error', !!msg); }
    if (el.type !== 'radio') { el.setAttribute('aria-invalid', msg ? 'true' : 'false'); }
  }
  function fieldsOf(n) {
    return [].slice.call(steps[n - 1].querySelectorAll('input, select')).filter(function (el) {
      return el.type !== 'hidden' && isActive(el);
    });
  }
  /** Check one step; show=true paints messages and focuses the first bad field. */
  function checkStep(n, show) {
    var first = null, seenRadio = {};
    fieldsOf(n).forEach(function (el) {
      if (el.type === 'radio') { if (seenRadio[el.name]) { return; } seenRadio[el.name] = 1; }
      var msg = problemOf(el);
      if (show) { setError(el, msg); }
      if (msg && !first) { first = el; }
    });
    if (show && first) {
      var target = first.closest('.a2r-f') || first;
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      setTimeout(function () { try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); } }, 250);
    }
    return !first;
  }

  /* ---------------- Steps ---------------- */
  function paintStepper() {
    [].forEach.call(document.querySelectorAll('#a2rSteps li'), function (li, i) {
      var n = i + 1;
      li.classList.toggle('is-current', n === current);
      li.classList.toggle('is-done', n < current || (n <= furthest && n !== current));
      li.querySelector('button').setAttribute('aria-current', n === current ? 'step' : 'false');
    });
    byId('a2rBack').hidden = current === 1;
    byId('a2rNext').hidden = current === TOTAL;
    byId('a2rSubmit').hidden = current !== TOTAL;
    byId('a2rNext').innerHTML = (current === TOTAL - 1 ? 'Review details' : 'Continue') + ' <i class="fa fa-arrow-right" aria-hidden="true"></i>';
  }
  function go(n, opts) {
    n = Math.max(1, Math.min(TOTAL, n));
    steps.forEach(function (s, i) { s.hidden = (i + 1) !== n; s.classList.remove('is-entering'); });
    current = n; furthest = Math.max(furthest, n);
    if (n === TOTAL) { buildReview(); }
    steps[n - 1].classList.add('is-entering');
    paintStepper();
    if (!opts || !opts.quiet) {
      document.querySelector('.a2r-steps').scrollIntoView({ behavior: 'smooth', block: 'start' });
      saveDraft(true);
    }
  }
  function next() {
    if (!checkStep(current, true)) { return; }
    if (current === 3) { return alreadyRegisteredCheck(function () { go(current + 1); }); }
    go(current + 1);
  }

  /* ---------------- Server calls (Dec 2026) ----------------
   * The CSRF token changes after every POST, so each answer brings the new
   * one and it is put back into the form before the next request / submit. */
  function csrfInput() { return form.querySelector('input[name="' + CSRF_NAME + '"]'); }
  function api(url, data) {
    var opts = { method: data ? 'POST' : 'GET', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
    if (data) {
      var body = new URLSearchParams();
      Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
      body.append(CSRF_NAME, csrfInput().value);
      opts.body = body;
      opts.headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
    }
    return fetch(url, opts).then(function (res) {
      return res.text().then(function (t) {
        var j = null;
        try { j = JSON.parse(t); } catch (e) { j = null; }
        if (j && j.csrf) { csrfInput().value = j.csrf; }
        if (!j) {
          j = { ok: false, message: res.status === 403
            ? 'This page has expired for security reasons. Please reload the page - your answers are kept in the draft.'
            : 'The server could not be reached. Please check your connection and try again.' };
        }
        j.httpStatus = res.status;
        return j;
      });
    }, function () { return { ok: false, message: 'The server could not be reached. Please check your connection and try again.' }; });
  }

  /** Step 3 -> 4: is this email / passport / ID already registered? (The server checks again on submit.) */
  var checking = false;
  function alreadyRegisteredCheck(done) {
    if (checking) { return; }
    checking = true;
    var btn = byId('a2rNext'), label = btn.innerHTML;
    btn.disabled = true; btn.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Checking...';
    api(URL_CHECK, { email: val('emailId').toLowerCase(), passport_no: val('passport_no').toUpperCase(),
                     unique_id: val('unique_id').toUpperCase(), country: byId('country').value }).then(function (r) {
      checking = false; btn.disabled = false; btn.innerHTML = label;
      var errs = (r && r.errors) || {};
      var keys = Object.keys(errs);
      if (r.ok || (!keys.length && r.httpStatus !== 403)) { done(); return; }   // network trouble: the server checks on submit
      if (!keys.length) { alert(r.message); return; }
      var firstStep = 0;
      keys.forEach(function (k) {
        var el = byId(k); if (!el) { return; }
        setError(el, errs[k]);
        var st = parseInt(el.closest('.a2r-step').getAttribute('data-step'), 10);
        if (!firstStep || st < firstStep) { firstStep = st; }
      });
      if (firstStep && firstStep !== current) { go(firstStep); }
      var first = byId(keys[0]);
      if (first) { setTimeout(function () { (first.closest('.a2r-f') || first).scrollIntoView({ behavior: 'smooth', block: 'center' }); first.focus(); }, 120); }
    });
  }
  byId('a2rNext').addEventListener('click', next);
  byId('a2rBack').addEventListener('click', function () { go(current - 1); });
  [].forEach.call(document.querySelectorAll('#a2rSteps button'), function (b) {
    b.addEventListener('click', function () {
      var n = parseInt(b.getAttribute('data-goto'), 10);
      if (n === current) { return; }
      if (n < current) { go(n); return; }
      if (n > furthest) { return; }
      for (var i = current; i < n; i++) { if (!checkStep(i, true)) { go(i); checkStep(i, true); return; } }
      go(n);
    });
  });
  // Enter key: move forward instead of submitting the form early
  form.addEventListener('submit', function (e) { e.preventDefault(); if (current < TOTAL) { next(); } else { openConfirm(); } });

  /* ---------------- Review ---------------- */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function optText(id) { var s = byId(id); return s.selectedIndex > 0 ? s.options[s.selectedIndex].text : ''; }
  function val(id) { return (byId(id).value || '').trim(); }
  function fullName(a, b, c) { return [val(a), val(b), val(c)].filter(Boolean).join(' ').toUpperCase(); }
  function ageOn(iso) {
    var lv = level(); if (!iso || !lv) { return ''; }
    var ref = <?php echo json_encode(defined('A2A_AGE_REFERENCE_DATE') ? A2A_AGE_REFERENCE_DATE : '2027-07-01'); ?>;
    var b = iso.split('-').map(Number), r = ref.split('-').map(Number);
    var age = r[0] - b[0] - ((r[1] < b[1] || (r[1] === b[1] && r[2] < b[2])) ? 1 : 0);
    return ' (' + age + ' years on ' + A2A_REF_LABEL + ')';
  }
  function row(label, value, cls) { return '<div class="' + (cls || '') + '"><dt>' + esc(label) + '</dt><dd' + (cls === 'up' ? ' class="up"' : '') + '>' + (value === '' ? '<span style="color:#98a2b3">Not given</span>' : value) + '</dd></div>'; }
  function block(title, step, rows) {
    return '<section class="a2r-rv"><div class="a2r-rv__head"><h3>' + esc(title) + '</h3><button type="button" class="a2r-rv__edit" data-edit="' + step +
      '"><i class="fa fa-pencil" aria-hidden="true"></i> Edit</button></div><dl>' + rows.join('') + '</dl></section>';
  }
  function buildReview() {
    var pt = byId('parentdetail').value, fam = [row('Details given for', esc(optText('parentdetail')))];
    if (pt === '1' || pt === '3') { fam.push(row("Father's name", esc(fullName('father_fname', 'father_mname', 'father_lname')))); }
    if (pt === '2' || pt === '3') { fam.push(row("Mother's name", esc(fullName('mother_fname', 'mother_mname', 'mother_lname')))); }
    if (pt === '4') { fam.push(row("Guardian's name", esc(fullName('guardian_fname', 'gurdian_mname', 'gurdian_lname')))); }
    var f = byId('fileInput').files[0];
    var fileHtml = f ? esc(f.name) + ' <span style="color:#667085;font-weight:500">(' + (f.size / 1024).toFixed(0) + ' KB)</span>' + (fileUrl ? '<img src="' + fileUrl + '" alt="Passport image you selected">' : '') : '';
    var isIn = form.querySelector('input[name="isindian"]:checked');
    byId('a2rReview').innerHTML =
      block('Programme & eligibility', 1, [
        row('Scholarship', esc(SECTION_TITLE), 'full'),
        row('Applying for', esc(optText('apply_course_type'))),
        row('Nationality', esc(optText('country'))),
        row('Date of birth', val('dob') ? esc(fmt(val('dob')) + ageOn(val('dob'))) : '', 'full')
      ]) +
      block('Personal & family', 2, [
        row('Full name', esc(optText('student_title') + ' ' + fullName('student_fname', 'student_mname', 'student_lname')), 'full'),
        row('Gender', esc(optText('gender'))),
        row('Citizenship / local ID', esc(val('unique_id').toUpperCase()))
      ].concat(fam)) +
      block('Contact & passport', 3, [
        row('Email address', esc(val('emailId').toLowerCase())),
        row('Mobile number', esc(val('mobile_no'))),
        row('Passport number', esc(val('passport_no').toUpperCase())),
        row('Currently staying in India', isIn ? (isIn.value === '1' ? 'Yes' : 'No') : ''),
        row('Passport image', fileHtml, 'full')
      ]) +
      block('Password', 4, [row('Password', byId('password').value ? '•••••••• <span style="color:#067647;font-weight:600">(set)</span>' : '', 'full')]);
    [].forEach.call(byId('a2rReview').querySelectorAll('[data-edit]'), function (b) {
      b.addEventListener('click', function () { go(parseInt(b.getAttribute('data-edit'), 10)); });
    });
  }

  /* ---------------- Final confirmation + submit ---------------- */
  var lastFocus = null;
  function openModal(id) { lastFocus = document.activeElement; var m = byId(id); m.classList.add('is-open'); var b = m.querySelector('.a2r-btn'); if (b) { setTimeout(function () { b.focus(); }, 30); } }
  function closeModal(id) { byId(id).classList.remove('is-open'); if (lastFocus && lastFocus.focus) { lastFocus.focus(); } }
  function firstBadStep() { for (var i = 1; i <= TOTAL; i++) { if (!checkStep(i, false)) { return i; } } return 0; }
  function openConfirm() {
    var bad = firstBadStep();
    if (bad) { go(bad); setTimeout(function () { checkStep(bad, true); }, 50); return; }
    var items = [
      ['Name', optText('student_title') + ' ' + fullName('student_fname', 'student_mname', 'student_lname')],
      ['Date of birth', fmt(val('dob'))], ['Nationality', optText('country')], ['Applying for', optText('apply_course_type')],
      ['Email', val('emailId').toLowerCase()], ['Passport number', val('passport_no').toUpperCase()]
    ];
    byId('a2rKeyList').innerHTML = items.map(function (r) { return '<li><span>' + esc(r[0]) + '</span><b>' + esc(r[1]) + '</b></li>'; }).join('');
    openModal('a2rConfirm');
  }
  byId('a2rSubmit').addEventListener('click', openConfirm);
  [].forEach.call(document.querySelectorAll('[data-close-confirm]'), function (b) { b.addEventListener('click', function () { closeModal('a2rConfirm'); }); });

  function sha1(s) { var o = new jsSHA('SHA-1', 'TEXT'); o.update(s); return o.getHash('HEX'); }
  var submitting = false;

  /* ---------------- Email OTP (Dec 2026) ---------------- */
  // Email already verified in this session (e.g. the server sent the form back for another reason)
  var verifiedEmail = <?php $a2aOtp = $this->session->userdata('reg_otp_ok'); echo json_encode((is_array($a2aOtp) && !empty($a2aOtp['email']) && time() - (int) $a2aOtp['at'] < 1500) ? (string) $a2aOtp['email'] : ''); ?>, otpTimer = null;
  function otpMsg(text, kind) { var m = byId('a2rOtpMsg'); m.textContent = text || ''; m.className = 'a2r-otp-msg' + (kind ? ' is-' + kind : ''); }
  function otpCountdown(sec) {
    var b = byId('a2rOtpResend'), t = byId('a2rOtpTimer');
    clearInterval(otpTimer); b.disabled = true;
    otpTimer = setInterval(function () {
      sec -= 1;
      if (sec <= 0) { clearInterval(otpTimer); b.disabled = false; t.textContent = ''; return; }
      t.textContent = '(in ' + sec + ' s)';
    }, 1000);
    t.textContent = '(in ' + sec + ' s)';
  }
  function otpSend() {
    var email = val('emailId').toLowerCase();
    byId('a2rOtpMail').textContent = email;
    byId('a2rOtpCode').value = '';
    otpMsg('Sending the code...', '');
    byId('a2rOtpResend').disabled = true;
    return api(URL_OTP_SEND, { email: email }).then(function (r) {
      if (r.ok) {
        otpMsg(r.message + (r.dev_code ? '  [Local test copy - code: ' + r.dev_code + ']' : ''), 'ok');
        otpCountdown(r.resend_after || 60);
        byId('a2rOtpCode').focus();
      } else {
        otpMsg(r.message, 'err');
        otpCountdown(15);
      }
    });
  }
  function openOtp() {
    lastFocus = document.activeElement;
    byId('a2rOtp').classList.add('is-open');
    otpSend();
  }
  byId('a2rOtpResend').addEventListener('click', otpSend);
  byId('a2rOtpChange').addEventListener('click', function () { closeModal('a2rOtp'); go(3); setTimeout(function () { byId('emailId').focus(); }, 200); });
  [].forEach.call(document.querySelectorAll('[data-close-otp]'), function (b) { b.addEventListener('click', function () { closeModal('a2rOtp'); }); });
  byId('a2rOtpCode').addEventListener('input', function () {
    var v = this.value.replace(/\D/g, '').slice(0, 6); if (v !== this.value) { this.value = v; }
    if (v.length === 6) { otpMsg('', ''); }
  });
  byId('a2rOtpCode').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); byId('a2rOtpVerify').click(); } });
  byId('a2rOtpVerify').addEventListener('click', function () {
    var code = byId('a2rOtpCode').value, btn = this;
    if (!/^\d{6}$/.test(code)) { otpMsg('Please enter the 6-digit code from the email.', 'err'); byId('a2rOtpCode').focus(); return; }
    btn.disabled = true;
    otpMsg('Checking the code...', '');
    api(URL_OTP_VERIFY, { email: val('emailId').toLowerCase(), otp: code }).then(function (r) {
      btn.disabled = false;
      if (!r.ok) { otpMsg(r.message, 'err'); byId('a2rOtpCode').select(); return; }
      verifiedEmail = val('emailId').toLowerCase();
      otpMsg('Email verified. Submitting your registration...', 'ok');
      closeModal('a2rOtp');
      reallySubmit();
    });
  });

  byId('a2rConfirmGo').addEventListener('click', function () {
    if (submitting) { return; }
    var bad = firstBadStep();
    if (bad) { closeModal('a2rConfirm'); go(bad); setTimeout(function () { checkStep(bad, true); }, 50); return; }
    if (typeof jsSHA === 'undefined') { alert('A page file did not load. Please refresh the page and try again.'); return; }
    closeModal('a2rConfirm');
    if (verifiedEmail && verifiedEmail === val('emailId').toLowerCase()) { reallySubmit(); } else { openOtp(); }
  });
  function reallySubmit() {
    if (submitting) { return; }
    // The typed passwords never leave the page; only the SHA-1 hash is sent (as before)
    byId('password_hash').value = sha1(byId('password').value);
    byId('cpassword_hash').value = sha1(byId('cpassword').value);
    // Normalise text before sending
    ['emailId', 'mobile_no', 'passport_no', 'unique_id'].forEach(function (id) { byId(id).value = val(id); });
    submitting = true;
    byId('a2rConfirmGo').disabled = true;
    byId('a2rBusy').classList.add('is-open');
    saveDraft(true);   // removed only after the server confirms success
    HTMLFormElement.prototype.submit.call(form);
  }
  // Returning with the browser Back button: unlock the page again
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) { submitting = false; byId('a2rConfirmGo').disabled = false; byId('a2rBusy').classList.remove('is-open'); byId('password_hash').value = ''; byId('cpassword_hash').value = ''; }
  });

  /* ---------------- Draft (this browser only) ---------------- */
  var saveTimer = null;
  function collect() {
    var data = {};
    [].forEach.call(form.elements, function (el) {
      if (!el.name || NEVER_SAVE[el.name] || el.type === 'file' || el.type === 'hidden' || el.type === 'button') { return; }
      if (el.type === 'radio') { if (el.checked) { data[el.name] = el.value; } return; }
      if (el.type === 'checkbox') { return; }
      data[el.name] = el.value;
    });
    return data;
  }
  function hasContent(d) { for (var k in d) { if (d[k] && k !== 'isindian') { return true; } } return false; }
  function stamp(ts) { var d = new Date(ts); return d.getDate() + ' ' + MONTHS[d.getMonth()] + ', ' + ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
  function saveDraft(silent) {
    try {
      var fields = collect();
      if (!hasContent(fields)) { return; }
      var now = Date.now();
      localStorage.setItem(DRAFT_KEY, JSON.stringify({ v: 1, savedAt: now, step: Math.min(current, TOTAL - 1), fields: fields }));
      byId('a2rSaveState').innerHTML = '<i class="fa fa-check-circle" style="color:#079455" aria-hidden="true"></i> Draft saved on this device at ' + esc(stamp(now).split(', ')[1]);
      if (!silent) { byId('a2rSaveState').innerHTML += ' · <b>you can close this page and continue later</b>'; }
    } catch (e) {
      byId('a2rSaveState').textContent = 'This browser does not allow saving a draft (private mode?).';
    }
  }
  function scheduleSave() { clearTimeout(saveTimer); saveTimer = setTimeout(function () { saveDraft(true); }, 700); }
  function readDraft() {
    try {
      var d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
      if (!d || d.v !== 1 || !d.fields) { return null; }
      if (Date.now() - d.savedAt > DRAFT_DAYS * 864e5) { localStorage.removeItem(DRAFT_KEY); return null; }
      return d;
    } catch (e) { return null; }
  }
  /** Put saved values back without firing change handlers (no popups). */
  function fill(fields) {
    if (fields.apply_course_type != null && A2A_LEVELS[fields.apply_course_type]) { byId('apply_course_type').value = fields.apply_course_type; }
    applyDobLimits();
    Object.keys(fields).forEach(function (name) {
      if (name === 'apply_course_type' || name === 'dob' || NEVER_SAVE[name]) { return; }
      var els = form.querySelectorAll('[name="' + name.replace(/"/g, '') + '"]');
      if (!els.length || fields[name] == null) { return; }
      if (els[0].type === 'radio') { [].forEach.call(els, function (r) { r.checked = (r.value === String(fields[name])); }); return; }
      var el = els[0];
      if (el.tagName === 'SELECT' && !el.querySelector('option[value="' + String(fields[name]).replace(/"/g, '') + '"]')) { return; }
      el.value = fields[name];
    });
    toggleParents(byId('parentdetail').value);
    if (fields.dob && !byId('dob').disabled) { byId('dob').value = fields.dob; }
  }
  byId('a2rSaveDraft').addEventListener('click', function () { saveDraft(false); });
  byId('a2rDraftDiscard').addEventListener('click', function () {
    if (!confirm('Clear the saved draft and start with an empty form?')) { return; }
    try { localStorage.removeItem(DRAFT_KEY); } catch (e) {}
    window.location.reload();
  });

  /* ---------------- Live behaviour ---------------- */
  form.addEventListener('input', function (e) {
    var el = e.target;
    if (el.id === 'mobile_no') { var c = el.value.replace(/[^\d+]/g, '').replace(/(?!^)\+/g, ''); if (c !== el.value) { el.value = c; } }
    if (el.id === 'passport_no') { var p = el.value.replace(/[^A-Za-z0-9]/g, ''); if (p !== el.value) { el.value = p; } }
    if (el.id === 'password') { paintPwRules(); }
    var f = el.closest('.a2r-f');
    if (f && f.classList.contains('has-error')) { setError(el, problemOf(el)); }
    if (el.id === 'password' && byId('cpassword').value) { setError(byId('cpassword'), problemOf(byId('cpassword'))); }
    scheduleSave();
  });
  form.addEventListener('change', function (e) {
    var el = e.target;
    if (el.id === 'apply_course_type') { applyDobLimits(); if (byId('dob').value) { setError(byId('dob'), dobProblem()); } }
    if (el.id === 'parentdetail') { toggleParents(el.value); }
    if (el.id === 'student_title' && el.value) { byId('gender').value = el.value; setError(byId('gender'), ''); }
    if (el.id === 'fileInput') { showFile(); setError(el, fileProblem()); }
    if (el.id === 'country' && el.value === '10' && $ && $.fn.modal) { $('#bangladeshModal').modal('show'); }
    if (el.type !== 'file') { setError(el, problemOf(el)); }
    scheduleSave();
  });
  form.addEventListener('focusout', function (e) {
    var el = e.target;
    if (!el.matches || !el.matches('input:not([type=hidden]):not([type=radio]):not([type=checkbox]):not([type=file])')) { return; }
    if (el.value) { setError(el, problemOf(el)); }
  });
  [].forEach.call(document.querySelectorAll('[data-eye]'), function (b) {
    b.addEventListener('click', function () {
      var i = byId(b.getAttribute('data-eye')), show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      b.innerHTML = '<i class="fa fa-eye' + (show ? '-slash' : '') + '" aria-hidden="true"></i>';
    });
  });
  var fileBox = byId('a2rFileBox');
  ['dragenter', 'dragover'].forEach(function (t) { fileBox.addEventListener(t, function () { fileBox.classList.add('is-drag'); }); });
  ['dragleave', 'drop'].forEach(function (t) { fileBox.addEventListener(t, function () { fileBox.classList.remove('is-drag'); }); });
  // Captcha: always capitals (the image uses capitals and digits only)
  byId('userCaptcha').addEventListener('input', function () {
    var pos = this.selectionStart, v = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    if (v !== this.value) { this.value = v; try { this.setSelectionRange(pos, pos); } catch (e) {} }
  });
  function newCaptcha() {
    byId('userCaptcha').value = '';
    return api(URL_CAPTCHA, null).then(function (r) { if (r.ok && r.src) { byId('captchid').setAttribute('src', r.src); } });
  }
  byId('refreshImg').addEventListener('click', function () { newCaptcha(); byId('userCaptcha').focus(); });

  /* ---------------- Guidelines dialog ---------------- */
  [].forEach.call(document.querySelectorAll('[data-open-guide]'), function (b) { b.addEventListener('click', function () { openModal('a2rGuide'); }); });
  [].forEach.call(document.querySelectorAll('[data-close-guide]'), function (b) {
    b.addEventListener('click', function () { try { sessionStorage.setItem('a2aGuideSeen', '1'); } catch (e) {} closeModal('a2rGuide'); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    if (byId('a2rOtp').classList.contains('is-open')) { closeModal('a2rOtp'); }
    else if (byId('a2rConfirm').classList.contains('is-open')) { closeModal('a2rConfirm'); }
    else if (byId('a2rGuide').classList.contains('is-open')) { try { sessionStorage.setItem('a2aGuideSeen', '1'); } catch (e2) {} closeModal('a2rGuide'); }
  });

  /* ---------------- Start ---------------- */
  applyDobLimits();
  var startStep = 1;
  if (HAS_SERVER_OLD && SERVER_OLD) {
    // Server rejected the form: refill what was typed, then open the first step that needs attention
    fill(SERVER_OLD);
    furthest = TOTAL;
    startStep = firstBadStep() || TOTAL;
  } else {
    var d = readDraft();
    if (d) {
      fill(d.fields);
      byId('a2rDraftWhen').textContent = 'Last saved ' + stamp(d.savedAt) + '.';
      byId('a2rDraftBanner').hidden = false;
      var bad = firstBadStep();
      startStep = Math.max(1, Math.min(d.step || 1, bad || TOTAL));
      furthest = Math.max(startStep, (bad || TOTAL));
    }
  }
  go(startStep, { quiet: true });
  if (HAS_SERVER_OLD) { saveDraft(true); }
  if (HAS_SERVER_OLD) {
    setTimeout(function () { checkStep(startStep, true); var b = byId('formErrorBox'); if (b) { b.scrollIntoView({ block: 'center' }); b.focus(); } }, 80);
  }
  var seen = false;
  try { seen = sessionStorage.getItem('a2aGuideSeen') === '1'; } catch (e) {}
  if (!seen && !HAS_SERVER_OLD) { openModal('a2rGuide'); }
})();
</script>
