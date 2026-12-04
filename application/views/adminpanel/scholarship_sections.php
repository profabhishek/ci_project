<?php defined('BASEPATH') OR exit('No direct script access allowed');
$accent = array('general' => '#1d4f91', 'arts' => '#a0306a', 'ayush' => '#1f7a52');
$cname = array();
foreach ($countries as $c) { $cname[(int) $c['id']] = $c['country_name']; }
?>
<style>
.sec-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:18px}
.sec-card{border-top:4px solid var(--sc)}
.sec-head{display:flex;align-items:flex-start;gap:14px;padding:18px 20px;border-bottom:1px solid var(--line)}
.sec-ico{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:var(--sc);color:#fff;font-size:19px;flex:0 0 44px}
.sec-head h2{margin:0;font-size:16px}
.sec-head p{margin:3px 0 0;color:var(--muted);font-size:13px}
.sec-switch{margin-left:auto;text-align:right}
.sw{position:relative;display:inline-flex;align-items:center;gap:10px;cursor:pointer;border:0;background:none;padding:0;font:600 13px var(--font);color:var(--ink)}
.sw__track{width:52px;height:28px;border-radius:999px;background:#d0d5dd;position:relative;transition:background .2s}
.sw__track:after{content:"";position:absolute;top:3px;left:3px;width:22px;height:22px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:transform .2s}
.sw[aria-checked="true"] .sw__track{background:#12b76a}
.sw[aria-checked="true"] .sw__track:after{transform:translateX(24px)}
.sw:focus-visible .sw__track{outline:3px solid rgba(47,99,181,.35);outline-offset:2px}
.sec-state{display:block;font-size:12px;margin-top:6px}
.sec-meta{display:grid;grid-template-columns:auto 1fr;gap:6px 14px;padding:14px 20px;font-size:13px;border-bottom:1px solid var(--line);background:#fbfcfe}
.sec-meta dt{color:var(--muted);font-weight:600}
.sec-meta dd{margin:0}
.ms{height:150px!important;padding:6px!important}
details.sec-edit summary{cursor:pointer;padding:12px 20px;font-weight:600;color:var(--n700);list-style:none}
details.sec-edit summary::-webkit-details-marker{display:none}
details.sec-edit[open] summary{border-bottom:1px solid var(--line)}
</style>

<?php if (!$ready['sections'] || !$ready['student']) { ?>
<div class="ap-alert ap-alert--warn"><i class="fa fa-exclamation-triangle"></i>
	<div><b>Setup needed.</b> Run <span class="mono">application/sql/scholarship_sections_setup.sql</span> once on this database.
	Until then all three registration forms stay open and the switches below cannot be saved.</div></div>
<?php } ?>

<div class="ap-alert ap-alert--info"><i class="fa fa-info-circle"></i>
	<div>Each scholarship has its own registration form at <span class="mono">home/register/&lt;section&gt;</span>. Switch a form <b>off</b> to stop new
	registrations for that scholarship only &mdash; students who already registered can still sign in and complete their application.
	The windows may overlap, so every switch works on its own. Every change is written to the audit log.</div></div>

<div class="sec-grid">
<?php foreach ($sections as $code => $s) { $on = (bool) $s['is_open']; ?>
	<section class="ap-card sec-card" id="sec-<?php echo html_escape($code); ?>" style="--sc:<?php echo isset($accent[$code]) ? $accent[$code] : '#1d4f91'; ?>">
		<div class="sec-head">
			<span class="sec-ico" aria-hidden="true"><i class="fa <?php echo html_escape($s['icon']); ?>"></i></span>
			<div>
				<h2><?php echo html_escape($s['title']); ?></h2>
				<p><?php echo html_escape(implode(' · ', $s['programmes'])); ?></p>
			</div>
			<div class="sec-switch">
				<?php echo form_open('adminpanel/section_toggle/' . $code); ?>
					<button type="submit" class="sw" role="switch" aria-checked="<?php echo $on ? 'true' : 'false'; ?>" <?php echo $ready['sections'] ? '' : 'disabled'; ?>
						aria-label="<?php echo html_escape($s['title']); ?> registration"
						data-confirm="<?php echo $on ? 'CLOSE registration for ' . html_escape($s['title']) . '? New students will not be able to register for it.' : 'OPEN registration for ' . html_escape($s['title']) . '?'; ?>">
						<span class="sw__track" aria-hidden="true"></span>
					</button>
				<?php echo form_close(); ?>
				<span class="sec-state"><?php echo $on ? '<span class="badge badge--ok">Open</span>' : '<span class="badge badge--off">Closed</span>'; ?></span>
			</div>
		</div>
		<dl class="sec-meta">
			<dt>Form link</dt><dd><a class="mono" href="<?php echo site_url('home/register/' . $code); ?>" target="_blank" rel="noopener"><?php echo html_escape('home/register/' . $code); ?></a></dd>
			<dt>Age limits</dt><dd><?php echo html_escape($s['age_text']); ?></dd>
			<dt>Nationalities</dt><dd><?php
				if (!$s['allowed_countries']) { echo 'All countries'; }
				else { $n = array(); foreach ($s['allowed_countries'] as $cid) { $n[] = isset($cname[$cid]) ? $cname[$cid] : '#' . $cid; } echo html_escape(implode(', ', $n)); } ?></dd>
			<dt>Last change</dt><dd class="muted"><?php echo $s['updated_at'] ? html_escape($s['updated_at'] . ' by ' . $s['updated_by']) : '—'; ?></dd>
		</dl>
		<details class="sec-edit">
			<summary><i class="fa fa-pencil"></i> Edit card text and nationalities</summary>
			<?php echo form_open('adminpanel/section_save/' . $code); ?>
			<div class="ap-card__body">
				<div class="fgrid fgrid--2">
					<div class="f full"><label for="t-<?php echo $code; ?>">Title on the card</label>
						<input class="inp" id="t-<?php echo $code; ?>" name="title" maxlength="150" required value="<?php echo html_escape($s['title']); ?>"></div>
					<div class="f full"><label for="g-<?php echo $code; ?>">Short line under the title</label>
						<input class="inp" id="g-<?php echo $code; ?>" name="tagline" maxlength="255" value="<?php echo html_escape($s['tagline']); ?>"></div>
					<div class="f full"><label for="d-<?php echo $code; ?>">Description</label>
						<textarea class="inp" id="d-<?php echo $code; ?>" name="description" rows="3" maxlength="1000" style="height:auto;padding:8px 11px"><?php echo html_escape($s['description']); ?></textarea></div>
					<div class="f full"><label for="c-<?php echo $code; ?>">Message while closed</label>
						<input class="inp" id="c-<?php echo $code; ?>" name="closed_message" maxlength="255" value="<?php echo html_escape($s['closed_message']); ?>"></div>
					<div class="f full"><label for="n-<?php echo $code; ?>">Open only to these nationalities</label>
						<select class="inp ms" id="n-<?php echo $code; ?>" name="allowed_countries[]" multiple>
							<?php foreach ($countries as $c) { ?>
							<option value="<?php echo (int) $c['id']; ?>"<?php echo in_array((int) $c['id'], $s['allowed_countries'], TRUE) ? ' selected' : ''; ?>><?php echo html_escape($c['country_name']); ?></option>
							<?php } ?>
						</select>
						<span class="hint">Leave nothing selected for <b>all countries</b>. Hold Ctrl (Cmd on Mac) to pick several.</span></div>
				</div>
			</div>
			<div class="form-actions"><button class="btn btn-primary" type="submit" <?php echo $ready['sections'] ? '' : 'disabled'; ?>><i class="fa fa-check"></i> Save</button></div>
			<?php echo form_close(); ?>
		</details>
	</section>
<?php } ?>
</div>

<div class="ap-card" style="margin-top:18px">
	<div class="ap-card__head"><div><h2>Courses &amp; universities</h2><p>Students only see course streams of their own scholarship, and only universities that offer the chosen course for their level.</p></div>
		<div class="btn-group">
			<a class="btn" href="<?php echo site_url('adminpanel/courses'); ?>"><i class="fa fa-book"></i> Course master</a>
			<a class="btn" href="<?php echo site_url('adminpanel/course_requests'); ?>"><i class="fa fa-inbox"></i> University requests<?php echo $pending ? ' <span class="badge badge--warn">' . (int) $pending . '</span>' : ''; ?></a>
		</div>
	</div>
</div>
