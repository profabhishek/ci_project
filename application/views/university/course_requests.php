<?php defined('BASEPATH') OR exit('No direct script access allowed');
$uname = (isset($universityData[0]['name']) && $universityData[0]['name'] !== '') ? $universityData[0]['name'] : '';
$msg = $this->session->flashdata('cr_msg');
$old = is_array($old) ? $old : array();
$ov = function ($k, $d = '') use ($old) { return isset($old[$k]) ? $old[$k] : $d; };
$statusBadge = array('pending' => array('#b54708', '#fffaeb', 'Pending with ICCR'), 'approved' => array('#067647', '#ecfdf3', 'Approved'), 'rejected' => array('#b42318', '#fef3f2', 'Rejected'));
?>
<style>
.cr{max-width:1100px;margin:28px auto 60px;padding:0 15px;color:#14213d}
.cr h2{font-size:24px;color:#0b2e59;margin:0 0 4px;font-weight:800}
.cr .sub{color:#5b6475;font-size:14px;margin:0 0 18px}
.cr-card{background:#fff;border:1px solid #e3e8f0;border-radius:14px;box-shadow:0 8px 24px -16px rgba(16,24,40,.25);margin-bottom:20px}
.cr-card h3{font-size:16px;margin:0;padding:15px 20px;border-bottom:1px solid #e3e8f0;color:#0b2e59;font-weight:700}
.cr-body{padding:20px}
.cr-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
@media(max-width:767px){.cr-grid{grid-template-columns:1fr}}
.cr label{display:block;font-weight:700;font-size:13px;margin:0 0 6px}
.cr .ctl{width:100%;height:40px;border:1px solid #cfd6e2;border-radius:9px;padding:0 11px;font-size:14px;background:#fff}
.cr .ctl:focus{outline:none;border-color:#2f63b5;box-shadow:0 0 0 3px rgba(47,99,181,.15)}
.cr select.ctl[size]{height:auto;padding:6px}
.cr .hint{display:block;font-size:12.5px;color:#667085;margin-top:5px}
.cr-mode{display:flex;gap:10px;flex-wrap:wrap;margin:4px 0 14px}
.cr-mode label{display:flex;gap:8px;align-items:center;border:1px solid #cfd6e2;border-radius:10px;padding:10px 14px;cursor:pointer;font-weight:600;margin:0}
.cr-mode input{accent-color:#0b2e59}
.cr-mode label:has(input:checked){border-color:#0b2e59;background:#f2f6fc}
.cr-alert{border-radius:10px;padding:12px 15px;margin-bottom:16px;font-size:14px}
.cr-alert.error{background:#fef3f2;border:1px solid #fecdca;color:#b42318}
.cr-alert.success{background:#ecfdf3;border:1px solid #abefc6;color:#067647}
.cr-dup{font-size:13px;margin-top:8px}
.cr-dup ul{margin:5px 0 0;padding-left:18px}
.cr-btn{height:42px;padding:0 20px;border-radius:10px;border:0;background:#0b2e59;color:#fff;font-weight:700;font-size:14.5px}
.cr-btn:hover{background:#1d4f91}
.cr-tbl{width:100%;border-collapse:collapse}
.cr-tbl th,.cr-tbl td{border-bottom:1px solid #edf1f7;padding:10px 12px;font-size:13.5px;text-align:left;vertical-align:top}
.cr-tbl th{background:#fbfcfe;font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:#667085}
.cr-badge{display:inline-block;border-radius:999px;padding:3px 10px;font-size:12px;font-weight:700}
.hidden-x{display:none!important}
</style>

<div class="cr">
	<h2>Add a course your university offers</h2>
	<p class="sub"><?php if ($uname) { ?>University: <b><?php echo html_escape($uname); ?></b> &middot; <?php } ?>Requests are reviewed by ICCR. Students see the course only after approval.
		<a href="<?php echo site_url('university/myCourses'); ?>">See my mapped courses</a></p>

	<?php if (is_array($msg)) { ?><div class="cr-alert <?php echo $msg[0] === 'success' ? 'success' : 'error'; ?>" role="<?php echo $msg[0] === 'success' ? 'status' : 'alert'; ?>"><?php echo html_escape($msg[1]); ?>
		<?php if (!empty($check)) { ?><div class="cr-dup"><b>Similar names in the ICCR list:</b><ul><?php foreach ($check as $c) { ?><li><?php echo html_escape($c['title']); ?></li><?php } ?></ul></div><?php } ?>
	</div><?php } ?>

	<?php if (!$ready['requests']) { ?>
		<div class="cr-alert error">This page is not set up yet. Please contact ICCR.</div>
	<?php } else { ?>
	<div class="cr-card">
		<h3>1. Level and stream</h3>
		<?php echo form_open('university/courseRequestSave', array('id' => 'crForm', 'novalidate' => 'novalidate')); ?>
		<div class="cr-body">
			<div class="cr-grid">
				<div><label for="crProg">Level of course</label>
					<select class="ctl" id="crProg" name="programme_id" required>
						<option value="">Select level</option>
						<?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $ov('programme_id') === (int) $p['id'] ? ' selected' : ''; ?>><?php echo html_escape($p['name']); ?></option><?php } ?>
					</select></div>
				<div><label for="crCt">Course stream</label>
					<select class="ctl" id="crCt" name="course_type" required>
						<option value="">Select stream</option>
						<?php foreach ($courseTypes as $c) { ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $ov('course_type') === (int) $c['id'] ? ' selected' : ''; ?>><?php echo html_escape($c['course_type']); ?></option><?php } ?>
					</select>
					<span class="hint">AYUSH PhD takes only the AYUSH stream; Diploma / Certificate take arts and language streams.</span></div>
			</div>
		</div>
		<h3>2. Course name</h3>
		<div class="cr-body">
			<div class="cr-mode" role="radiogroup" aria-label="How to give the course name">
				<label><input type="radio" name="mode" value="existing" <?php echo $ov('mode', 'existing') !== 'new' ? 'checked' : ''; ?>> Choose from the ICCR course list (recommended)</label>
				<label><input type="radio" name="mode" value="new" <?php echo $ov('mode') === 'new' ? 'checked' : ''; ?>> My course is not in the list</label>
			</div>

			<div id="crExisting">
				<label for="crSearch">Search the ICCR course list</label>
				<input class="ctl" id="crSearch" type="search" placeholder="Type to filter, e.g. computer science" autocomplete="off" disabled>
				<select class="ctl" id="crNomen" name="nomenclature_id" size="8" style="margin-top:8px" aria-label="ICCR course list" disabled>
				</select>
				<span class="hint" id="crListHint">Choose a level and stream first.</span>
			</div>

			<div id="crNew" class="hidden-x">
				<label for="crTitle">Full course name</label>
				<input class="ctl" id="crTitle" name="proposed_title" maxlength="200" placeholder="e.g. M.Sc Physics" value="<?php echo html_escape($ov('proposed_title')); ?>" aria-describedby="crDup">
				<span class="hint">Degree first, then subject. Use the official name on your university website.</span>
				<div id="crDup" class="cr-dup" aria-live="polite"></div>
				<label style="font-weight:600;margin-top:10px;display:flex;gap:8px;align-items:center"><input type="checkbox" name="confirm_new" value="1"> My course is different from the similar names shown</label>
			</div>
		</div>
		<div class="cr-body" style="border-top:1px solid #e3e8f0;text-align:right"><button class="cr-btn" type="submit"><i class="fa fa-paper-plane" aria-hidden="true"></i> Send request to ICCR</button></div>
		<?php echo form_close(); ?>
	</div>

	<div class="cr-card">
		<h3>My requests</h3>
		<?php if (!$requests) { ?><div class="cr-body" style="color:#667085">No requests yet.</div><?php } else { ?>
		<div style="overflow-x:auto"><table class="cr-tbl">
			<thead><tr><th>Date</th><th>Level / stream</th><th>Course</th><th>Status</th><th>ICCR note</th></tr></thead>
			<tbody><?php foreach ($requests as $r) { $b = isset($statusBadge[$r['status']]) ? $statusBadge[$r['status']] : $statusBadge['pending']; ?>
				<tr><td><?php echo html_escape(substr($r['created_at'], 0, 10)); ?></td>
					<td><?php echo html_escape($r['programme_name']); ?><br><small style="color:#667085"><?php echo html_escape($r['course_type_name']); ?></small></td>
					<td><?php echo html_escape($r['course_title'] !== null && $r['course_title'] !== '' ? $r['course_title'] : $r['proposed_title']); ?></td>
					<td><span class="cr-badge" style="color:<?php echo $b[0]; ?>;background:<?php echo $b[1]; ?>"><?php echo $b[2]; ?></span></td>
					<td><?php echo html_escape($r['admin_note']); ?></td></tr>
			<?php } ?></tbody>
		</table></div>
		<?php } ?>
	</div>
	<?php } ?>
</div>

<script>
(function () {
	var prog = document.getElementById('crProg'), ct = document.getElementById('crCt'), sel = document.getElementById('crNomen'),
	    search = document.getElementById('crSearch'), hint = document.getElementById('crListHint'),
	    boxE = document.getElementById('crExisting'), boxN = document.getElementById('crNew'),
	    title = document.getElementById('crTitle'), dup = document.getElementById('crDup'), all = [], keep = <?php echo (int) $ov('nomenclature_id', 0); ?>, t = null;
	if (!prog || !window.fetch) { return; }
	function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
	function mode() { var m = document.querySelector('input[name="mode"]:checked'); return m ? m.value : 'existing'; }
	function showMode() {
		var n = mode() === 'new';
		boxN.classList.toggle('hidden-x', !n); boxE.classList.toggle('hidden-x', n);
		title.required = n; sel.required = !n;
	}
	function render() {
		var q = search.value.trim().toLowerCase(), fit = '', other = '', nf = 0, no = 0;
		all.forEach(function (c) {
			if (q && c.title.toLowerCase().indexOf(q) === -1) { return; }
			var o = '<option value="' + c.id + '"' + (c.id === keep ? ' selected' : '') + '>' + esc(c.title) + '</option>';
			if (c.fits) { if (nf < 400) { fit += o; } nf++; } else { if (no < 400) { other += o; } no++; }
		});
		sel.innerHTML = (fit ? '<optgroup label="Already used for this level and stream">' + fit + '</optgroup>' : '')
			+ (other ? '<optgroup label="Other names in the ICCR list">' + other + '</optgroup>' : '');
		hint.textContent = (nf + no) ? (nf + no) + ' matching course name(s)' + ((nf > 400 || no > 400) ? ' - type more to narrow the list' : '') + '.' : 'No match. Try another word, or choose "My course is not in the list".';
	}
	function load() {
		sel.disabled = search.disabled = true; sel.innerHTML = ''; all = [];
		if (!prog.value || !ct.value) { hint.textContent = 'Choose a level and stream first.'; return; }
		hint.textContent = 'Loading...';
		fetch(<?php echo json_encode(site_url('university/courseRequestOptions')); ?> + '?programme=' + prog.value + '&course_type=' + ct.value, {credentials: 'same-origin'})
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (!d.ok) { hint.textContent = 'This stream cannot be used for the chosen level.'; return; }
				all = d.courses; sel.disabled = search.disabled = false; render();
			}).catch(function () { hint.textContent = 'Could not load the list. Please reload the page.'; });
	}
	function check() {
		clearTimeout(t);
		var v = title.value.trim();
		if (v.length < 3) { dup.innerHTML = ''; return; }
		t = setTimeout(function () {
			fetch(<?php echo json_encode(site_url('university/courseRequestCheck')); ?> + '?title=' + encodeURIComponent(v), {credentials: 'same-origin'})
				.then(function (r) { return r.json(); })
				.then(function (d) {
					if (d.exact.length) { dup.innerHTML = '<b style="color:#b42318">Already in the ICCR list as "' + esc(d.exact[0].title) + '".</b> Please choose it from the list instead.'; }
					else if (d.similar.length) { dup.innerHTML = '<b style="color:#b54708">Similar names in the ICCR list:</b><ul>' + d.similar.slice(0, 8).map(function (r) { return '<li>' + esc(r.title) + '</li>'; }).join('') + '</ul>'; }
					else { dup.innerHTML = '<span style="color:#067647">No similar name found.</span>'; }
				}).catch(function () {});
		}, 350);
	}
	prog.addEventListener('change', load); ct.addEventListener('change', load);
	search.addEventListener('input', render);
	title.addEventListener('input', check);
	Array.prototype.forEach.call(document.querySelectorAll('input[name="mode"]'), function (r) { r.addEventListener('change', showMode); });
	document.getElementById('crForm').addEventListener('submit', function (e) {
		if (!prog.value || !ct.value) { e.preventDefault(); alert('Please choose the level and the stream.'); return; }
		if (mode() === 'existing' && !sel.value) { e.preventDefault(); alert('Please choose a course from the list.'); return; }
		if (mode() === 'new' && title.value.trim().length < 3) { e.preventDefault(); alert('Please write the full course name.'); }
	});
	showMode(); load(); if (title.value) { check(); }
})();
</script>
