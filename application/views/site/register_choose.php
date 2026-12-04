<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Step 0 of registration (Dec 2026): choose the scholarship.
 * $sections - Scholarship_model::sections(); $countryNames - id => name
 */
$accent = array(
    'general' => array('#0b3a75', '#1d63c4', '#e8f0fc'),
    'arts'    => array('#7a1d4f', '#c0367d', '#fbeaf3'),
    'ayush'   => array('#0f5b3a', '#1f9461', '#e6f5ee'),
);
$refLabel = a2a_ref_label();
$anyOpen = false;
foreach ($sections as $s) { if ($s['is_open']) { $anyOpen = true; } }
?>
<style>
.a2c{--ink:#14213d;--muted:#5b6475;--line:#e3e8f0;max-width:1180px;margin:0 auto;padding:34px 18px 64px;font-family:inherit;color:var(--ink)}
.a2c-head{text-align:center;max-width:760px;margin:0 auto 30px;background:none}
.a2c *{min-width:0}
.a2c-head img{height:64px;margin-bottom:10px}
.a2c-kicker{display:inline-block;font-size:12.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#b45309;background:#fff4e0;border:1px solid #fde3b5;border-radius:999px;padding:5px 14px;margin-bottom:12px}
.a2c-head h1{font-size:30px;line-height:1.2;font-weight:800;margin:0 0 10px;color:#0b2e59}
.a2c-head p{font-size:15.5px;color:var(--muted);margin:0}
.a2c-steps{display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin:18px 0 0;padding:0;list-style:none;font-size:13px;color:var(--muted)}
.a2c-steps li{display:flex;align-items:center;gap:7px;background:#fff;border:1px solid var(--line);border-radius:999px;padding:6px 13px}
.a2c-steps b{display:grid;place-items:center;width:20px;height:20px;border-radius:50%;background:#0b2e59;color:#fff;font-size:11px}
.a2c-steps li.on{border-color:#0b2e59;color:#0b2e59;font-weight:700}
.a2c-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px;margin-top:28px}
@media (max-width:991px){.a2c-grid{grid-template-columns:1fr;max-width:560px;margin-left:auto;margin-right:auto}}
.a2c-card{position:relative;display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;box-shadow:0 1px 2px rgba(16,24,40,.05),0 8px 24px -12px rgba(16,24,40,.18);transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease}
.a2c-card.is-open:hover,.a2c-card.is-open:focus-within{transform:translateY(-4px);box-shadow:0 2px 4px rgba(16,24,40,.06),0 22px 40px -18px rgba(16,24,40,.35);border-color:var(--c2)}
.a2c-top{position:relative;padding:24px 24px 20px;background:linear-gradient(135deg,var(--c1),var(--c2));color:#fff;min-height:150px}
.a2c-top:after{content:"";position:absolute;right:-40px;top:-40px;width:170px;height:170px;border-radius:50%;background:rgba(255,255,255,.08)}
.a2c-ico{position:relative;z-index:1;width:50px;height:50px;border-radius:14px;background:rgba(255,255,255,.16);display:grid;place-items:center;font-size:22px;margin-bottom:14px;border:1px solid rgba(255,255,255,.25)}
.a2c-top h2{position:relative;z-index:1;font-size:20px;line-height:1.25;font-weight:800;margin:0 0 6px;color:#fff}
.a2c-top .tag{position:relative;z-index:1;font-size:13.5px;opacity:.9}
.a2c-status{position:absolute;z-index:2;top:16px;right:16px;font-size:11.5px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;padding:5px 10px;border-radius:999px;display:inline-flex;align-items:center;gap:6px}
.a2c-status.open{background:#ecfdf3;color:#067647}
.a2c-status.open i{width:7px;height:7px;border-radius:50%;background:#17b26a;box-shadow:0 0 0 3px rgba(23,178,106,.25)}
.a2c-status.closed{background:#f2f4f7;color:#475467}
.a2c-body{padding:20px 24px 6px;flex:1}
.a2c-body p{font-size:14px;line-height:1.6;color:var(--muted);margin:0 0 16px}
.a2c-meta{list-style:none;margin:0 0 14px;padding:0;display:grid;gap:10px}
.a2c-meta li{display:flex;gap:11px;align-items:flex-start;font-size:13.5px;line-height:1.45}
.a2c-meta .fa{flex:0 0 28px;height:28px;border-radius:8px;display:grid;place-items:center;background:var(--c3);color:var(--c1);font-size:13px}
.a2c-meta b{display:block;font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;color:#98a2b3;font-weight:700}
.a2c-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:3px}
.a2c-chips span{font-size:12.5px;font-weight:600;background:var(--c3);color:var(--c1);border-radius:999px;padding:3px 10px}
.a2c-foot{padding:16px 24px 22px}
.a2c-btn{display:flex;align-items:center;justify-content:center;gap:9px;width:100%;height:48px;border-radius:12px;font-size:15px;font-weight:700;text-decoration:none!important;transition:background .15s,box-shadow .15s}
.a2c-btn.go{background:var(--c1);color:#fff!important;box-shadow:0 6px 16px -8px var(--c1)}
.a2c-btn.go:hover,.a2c-btn.go:focus{background:var(--c2);color:#fff}
.a2c-btn.go:focus-visible{outline:3px solid #f59e0b;outline-offset:2px}
.a2c-btn.off{background:#f2f4f7;color:#667085!important;cursor:not-allowed}
.a2c-closed{font-size:13px;color:#475467;background:#f9fafb;border:1px dashed #d0d5dd;border-radius:10px;padding:10px 12px;margin-bottom:12px}
.a2c-card.is-closed .a2c-top{filter:grayscale(.55) brightness(.92)}
.a2c-note{margin:30px auto 0;max-width:920px;background:#fffaf0;border:1px solid #fde3b5;border-radius:14px;padding:16px 20px;font-size:14px;line-height:1.6;color:#7a4b06;display:flex;gap:14px}
.a2c-note .fa{font-size:20px;margin-top:2px}
.a2c-login{text-align:center;margin-top:20px;font-size:14.5px;color:var(--muted)}
.a2c-alert{max-width:920px;margin:0 auto 18px;border-radius:12px;padding:13px 16px;font-size:14.5px}
.a2c-alert.err{background:#fef3f2;border:1px solid #fecdca;color:#b42318}
.a2c-alert.ok{background:#ecfdf3;border:1px solid #abefc6;color:#067647}
</style>

<section class="meacontent">
<div class="a2c">
	<?php if ($this->session->flashdata('message_type') === 'error') { ?>
		<div class="a2c-alert err" role="alert"><i class="fa fa-exclamation-circle" aria-hidden="true"></i> <?php echo $this->session->flashdata('error'); ?></div>
	<?php } elseif ($this->session->flashdata('message_type') === 'success') { ?>
		<div class="a2c-alert ok" role="status"><i class="fa fa-check-circle" aria-hidden="true"></i> <?php echo $this->session->flashdata('success'); ?></div>
	<?php } ?>

	<div class="a2c-head">
		<img src="<?php echo site_url(); ?>assets/site/main/images/indian-embelam.png" alt="Emblem of India">
		<div><span class="a2c-kicker">ICCR Scholarship Programme 2026-27</span></div>
		<h1>Choose the scholarship you want to apply for</h1>
		<p>Each scholarship has its own registration form, eligible courses and age limits. Pick one to continue &mdash; you can register for only one scholarship.</p>
		<ol class="a2c-steps" aria-label="Registration steps">
			<li class="on"><b>1</b> Choose scholarship</li>
			<li><b>2</b> Register</li>
			<li><b>3</b> Fill application form</li>
		</ol>
	</div>

	<div class="a2c-grid">
	<?php foreach ($sections as $code => $s) {
		$c = isset($accent[$code]) ? $accent[$code] : $accent['general'];
		$open = (bool) $s['is_open'];
		$countries = array();
		foreach ($s['allowed_countries'] as $cid) { if (isset($countryNames[$cid])) { $countries[] = $countryNames[$cid]; } }
		$headingId = 'a2c-h-' . $code;
	?>
		<article class="a2c-card <?php echo $open ? 'is-open' : 'is-closed'; ?>" style="--c1:<?php echo $c[0]; ?>;--c2:<?php echo $c[1]; ?>;--c3:<?php echo $c[2]; ?>" aria-labelledby="<?php echo $headingId; ?>">
			<div class="a2c-top">
				<span class="a2c-status <?php echo $open ? 'open' : 'closed'; ?>"><?php echo $open ? '<i aria-hidden="true"></i> Open' : 'Closed'; ?></span>
				<div class="a2c-ico" aria-hidden="true"><i class="fa <?php echo html_escape($s['icon']); ?>"></i></div>
				<h2 id="<?php echo $headingId; ?>"><?php echo html_escape($s['title']); ?></h2>
				<?php if ($s['tagline'] !== '') { ?><div class="tag"><?php echo html_escape($s['tagline']); ?></div><?php } ?>
			</div>
			<div class="a2c-body">
				<?php if ($s['description'] !== '') { ?><p><?php echo html_escape($s['description']); ?></p><?php } ?>
				<ul class="a2c-meta">
					<li><i class="fa fa-book" aria-hidden="true"></i><div><b>Levels</b>
						<div class="a2c-chips"><?php foreach ($s['programmes'] as $label) { ?><span><?php echo html_escape(preg_replace('/ - AYUSH$/', '', $label)); ?></span><?php } ?></div></div></li>
					<li><i class="fa fa-birthday-cake" aria-hidden="true"></i><div><b>Age limit (as on <?php echo html_escape($refLabel); ?>)</b><?php echo html_escape($s['age_text']); ?></div></li>
					<?php if ($countries) { ?>
					<li><i class="fa fa-globe" aria-hidden="true"></i><div><b>Open to nationals of</b><?php echo html_escape(implode(', ', $countries)); ?></div></li>
					<?php } ?>
				</ul>
			</div>
			<div class="a2c-foot">
				<?php if ($open) { ?>
					<a class="a2c-btn go" href="<?php echo site_url('home/register/' . $code); ?>" aria-describedby="<?php echo $headingId; ?>">Register for this scholarship <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
				<?php } else { ?>
					<div class="a2c-closed"><i class="fa fa-lock" aria-hidden="true"></i> <?php echo html_escape($s['closed_message']); ?></div>
					<span class="a2c-btn off" aria-disabled="true">Registration closed</span>
				<?php } ?>
			</div>
		</article>
	<?php } ?>
	</div>

	<?php if (!$anyOpen) { ?>
		<p class="a2c-login" role="status"><b>Registration is closed for all scholarships at present.</b> Please check the announcements on the home page for the next window.</p>
	<?php } ?>

	<div class="a2c-note">
		<i class="fa fa-info-circle" aria-hidden="true"></i>
		<div>Please read the <a href="<?php echo base_url(); ?>assets/site/docs/Policy_Guidelines.pdf" target="_blank" rel="noopener noreferrer">Scholarship Guidelines (PDF, opens in a new tab)</a> before you register.
		The information you give must match your passport and documents. Wrong information or more than one registration leads to rejection at any stage.</div>
	</div>
	<p class="a2c-login">Already registered? <a href="<?php echo site_url(); ?>">Sign in from the home page</a>.</p>
</div>
</section>
