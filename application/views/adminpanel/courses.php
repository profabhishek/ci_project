<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tabs = array('all' => 'All courses', 'duplicates' => 'Duplicates', 'unused' => 'Not offered anywhere', 'hidden' => 'Hidden', 'merged' => 'Merged');
?>
<style>
.ctabs{display:flex;gap:4px;flex-wrap:wrap;padding:0 20px;border-bottom:1px solid var(--line)}
.ctabs a{padding:12px 14px;font-weight:600;color:var(--muted);border-bottom:2px solid transparent;margin-bottom:-1px}
.ctabs a.on{color:var(--n700);border-color:var(--n700)}
.ctabs a:hover{text-decoration:none;color:var(--ink)}
.dupcheck{margin-top:8px;font-size:13px}
.dupcheck ul{margin:6px 0 0;padding-left:18px}
.dupcheck .x{color:var(--err);font-weight:700}
.dupcheck .w{color:var(--warn);font-weight:700}
.dgroup{border:1px solid var(--line);border-radius:12px;margin:0 20px 14px;overflow:hidden}
.dgroup__head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 14px;background:#fbfcfe;border-bottom:1px solid var(--line);flex-wrap:wrap}
.dgroup table td,.dgroup table th{padding:8px 14px}
</style>

<?php if (!$ready['master']) { ?>
<div class="ap-alert ap-alert--warn"><i class="fa fa-exclamation-triangle"></i>
	<div><b>Setup needed.</b> Run <span class="mono">application/sql/scholarship_sections_setup.sql</span> once. Until then duplicate detection and merging are off.</div></div>
<?php } ?>

<div class="ap-card">
	<div class="ap-card__head">
		<div><h2>Add a course name</h2><p>One master list for every university. The name is checked against existing names first (B.Tech = Bachelor of Technology, B.Pharm = Bachelor of Pharmacy &hellip;).</p></div>
		<a class="btn" href="<?php echo site_url('adminpanel/course_requests'); ?>"><i class="fa fa-inbox"></i> University requests<?php echo $pending ? ' <span class="badge badge--warn">' . (int) $pending . '</span>' : ''; ?></a>
	</div>
	<?php echo form_open('adminpanel/course_add', array('id' => 'addCourse')); ?>
	<div class="ap-card__body">
		<div class="f">
			<label for="ctitle">Full course name (degree + subject)</label>
			<input class="inp" id="ctitle" name="title" maxlength="200" required autocomplete="off"
				placeholder="e.g. B.Tech Computer Science and Engineering" value="<?php echo $check ? html_escape($check['title']) : ''; ?>" aria-describedby="dupBox">
			<span class="hint">Write the degree first, then the subject. Abbreviations and full forms are treated as the same name.</span>
			<div id="dupBox" class="dupcheck" aria-live="polite">
			<?php if ($check && !empty($check['similar'])) { ?>
				<span class="w"><i class="fa fa-exclamation-triangle"></i> Similar names already exist:</span>
				<ul><?php foreach ($check['similar'] as $r) { ?><li><?php echo html_escape($r['title']); ?> <span class="muted">(ID <?php echo (int) $r['id']; ?>, <?php echo (int) $r['score']; ?>% match)</span></li><?php } ?></ul>
			<?php } ?>
			</div>
		</div>
		<label class="chk" style="margin-top:10px"><input type="checkbox" name="confirm_similar" value="1"> None of the similar names is the same course &mdash; add it anyway</label>
	</div>
	<div class="form-actions"><button class="btn btn-primary" type="submit"><i class="fa fa-plus"></i> Add course</button></div>
	<?php echo form_close(); ?>
</div>

<div class="ap-card">
	<nav class="ctabs" aria-label="Course lists">
		<?php foreach ($tabs as $k => $label) { ?>
			<a href="<?php echo site_url('adminpanel/courses?tab=' . $k); ?>" class="<?php echo $tab === $k ? 'on' : ''; ?>"<?php echo $tab === $k ? ' aria-current="page"' : ''; ?>><?php echo $label; ?><?php if ($k === 'duplicates' && $dup_count) { ?> <span class="badge badge--warn"><?php echo (int) $dup_count; ?></span><?php } ?></a>
		<?php } ?>
	</nav>

<?php if ($tab === 'duplicates') { ?>
	<div class="ap-card__body">
		<p class="muted" style="margin:0">Each group below contains names that mean the same course. Choose the name to <b>keep</b> (the most-used one is pre-selected),
		tick the copies to merge, and press Merge. Universities mapped to a copy move to the kept name; old applications keep showing their original name.</p>
	</div>
	<?php if (!$groups) { ?>
		<div class="empty"><i class="fa fa-check-circle" style="color:var(--ok)"></i> No duplicate groups found.</div>
	<?php } else { $gi = 0; foreach ($groups as $key => $g) { $gi++; ?>
		<?php echo form_open('adminpanel/course_merge', array('class' => 'dgroup')); ?>
			<input type="hidden" name="back" value="adminpanel/courses?tab=duplicates">
			<div class="dgroup__head"><span><b><?php echo count($g); ?> names</b> &middot; key <span class="mono"><?php echo html_escape($key); ?></span></span>
				<button class="btn btn-sm btn-primary" type="submit" data-confirm="Merge the ticked names into the one marked Keep? This cannot be undone from here."><i class="fa fa-compress"></i> Merge</button></div>
			<table class="tbl"><thead><tr><th style="width:70px">Keep</th><th style="width:80px">Merge</th><th>Name</th><th class="num">ID</th><th class="num">Mappings</th></tr></thead><tbody>
			<?php foreach ($g as $i => $r) { ?>
				<tr>
					<td><input type="radio" name="keep_id" value="<?php echo (int) $r['id']; ?>" <?php echo $i === 0 ? 'checked' : ''; ?> aria-label="Keep <?php echo html_escape($r['title']); ?>"></td>
					<td><input type="checkbox" name="dup_ids[]" value="<?php echo (int) $r['id']; ?>" <?php echo $i > 0 ? 'checked' : ''; ?> aria-label="Merge <?php echo html_escape($r['title']); ?>"></td>
					<td><a href="<?php echo site_url('adminpanel/course_edit/' . (int) $r['id']); ?>"><?php echo html_escape($r['title']); ?></a><?php echo (string) $r['status'] !== '1' ? ' <span class="badge badge--off">Hidden</span>' : ''; ?></td>
					<td class="num"><?php echo (int) $r['id']; ?></td>
					<td class="num"><?php echo (int) $r['used']; ?></td>
				</tr>
			<?php } ?>
			</tbody></table>
		<?php echo form_close(); ?>
	<?php } } ?>
<?php } else { ?>
	<div class="ap-card__head">
		<form class="ap-toolbar" method="get" action="<?php echo site_url('adminpanel/courses'); ?>">
			<input type="hidden" name="tab" value="<?php echo html_escape($tab); ?>">
			<label class="ap-search"><span class="sr-only">Search</span><i class="fa fa-search"></i>
				<input class="inp" name="q" value="<?php echo html_escape($q); ?>" placeholder="Search course name or ID"></label>
			<button class="btn" type="submit">Search</button>
			<?php if ($q !== '') { ?><a class="btn" href="<?php echo site_url('adminpanel/courses?tab=' . $tab); ?>">Clear</a><?php } ?>
		</form>
	</div>
	<?php if (!$rows) { ?>
		<div class="empty">Nothing found.</div>
	<?php } else { ?>
	<div class="tbl-wrap"><table class="tbl">
		<thead><tr><th class="num">ID</th><th>Course name</th><th class="num">Universities</th><th class="num">Mappings</th><th>Status</th><th class="actions">Actions</th></tr></thead>
		<tbody>
		<?php foreach ($rows as $r) { $back = 'adminpanel/courses?tab=' . $tab . ($q !== '' ? '&q=' . rawurlencode($q) : ''); ?>
			<tr>
				<td class="num"><?php echo (int) $r['id']; ?></td>
				<td><?php echo html_escape($r['title']); ?>
					<?php if (!empty($r['merged_into'])) { ?><br><small class="muted">Merged into ID <?php echo (int) $r['merged_into']; ?></small><?php } ?>
					<?php if (!empty($r['created_source'])) { ?> <span class="badge"><?php echo html_escape($r['created_source']); ?></span><?php } ?></td>
				<td class="num"><?php echo (int) $r['unis']; ?></td>
				<td class="num"><?php echo (int) $r['used']; ?></td>
				<td><?php echo (string) $r['status'] === '1' ? '<span class="badge badge--ok">Shown</span>' : '<span class="badge badge--off">Hidden</span>'; ?></td>
				<td class="actions">
					<a class="btn btn-sm" href="<?php echo site_url('adminpanel/course_edit/' . (int) $r['id']); ?>"><i class="fa fa-pencil"></i> Edit</a>
					<?php if (empty($r['merged_into'])) { echo form_open('adminpanel/course_status/' . (int) $r['id'], array('class' => 'inline')); ?>
						<input type="hidden" name="back" value="<?php echo html_escape($back); ?>">
						<button class="btn btn-sm" data-confirm="<?php echo (string) $r['status'] === '1' ? 'Hide this course? Students will no longer see it in any university list.' : 'Show this course to students again?'; ?>"><?php echo (string) $r['status'] === '1' ? 'Hide' : 'Show'; ?></button>
					<?php echo form_close(); } ?>
				</td>
			</tr>
		<?php } ?>
		</tbody>
	</table></div>
	<?php $this->load->view('adminpanel/_pager', array('pager' => $pager, 'base' => 'adminpanel/courses', 'params' => array('tab' => $tab, 'q' => $q))); ?>
	<?php } ?>
<?php } ?>
</div>

<script>
// Live duplicate check while typing a new course name
(function () {
	var inp = document.getElementById('ctitle'), box = document.getElementById('dupBox'), t = null;
	if (!inp || !window.fetch) { return; }
	function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
	inp.addEventListener('input', function () {
		clearTimeout(t);
		var v = inp.value.trim();
		if (v.length < 3) { box.innerHTML = ''; return; }
		t = setTimeout(function () {
			fetch(<?php echo json_encode(site_url('adminpanel/course_check')); ?> + '?title=' + encodeURIComponent(v), {credentials: 'same-origin'})
				.then(function (r) { return r.json(); })
				.then(function (d) {
					var h = '';
					if (d.exact.length) {
						h += '<span class="x"><i class="fa fa-times-circle"></i> Already exists:</span><ul>';
						d.exact.forEach(function (r) { h += '<li>' + esc(r.title) + ' <span class="muted">(ID ' + r.id + ')</span></li>'; });
						h += '</ul>';
					} else if (d.similar.length) {
						h += '<span class="w"><i class="fa fa-exclamation-triangle"></i> Similar names:</span><ul>';
						d.similar.forEach(function (r) { h += '<li>' + esc(r.title) + ' <span class="muted">(ID ' + r.id + ', ' + r.score + '% match)</span></li>'; });
						h += '</ul>';
					} else if (d.key) {
						h = '<span style="color:var(--ok)"><i class="fa fa-check-circle"></i> No similar course name found.</span>';
					}
					box.innerHTML = h;
				}).catch(function () {});
		}, 350);
	});
})();
</script>
