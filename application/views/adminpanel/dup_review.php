<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tabs = array(0 => 'To review', 1 => 'Genuine', 2 => 'Duplicate');
$appWords = array(1 => 'Submitted', 4 => 'Recommended', 5 => 'Rejected', 10 => 'Confirmed to Mission', 11 => 'Awarded / accepted',
                  12 => 'Declined', 13 => 'Visa / travel', 14 => 'Arrived', 15 => 'Withdrawn');
$personRow = function ($p, $label) use ($appWords) {
	if (!$p) { return '<tr><th>' . html_escape($label) . '</th><td colspan="7" class="muted">Record not found</td></tr>'; }
	$st = $p['app_status'] === null ? '' : (int) $p['app_status'];
	return '<tr><th>' . html_escape($label) . '<br><a href="' . site_url('adminpanel/student/' . (int) $p['id']) . '">#' . (int) $p['id'] . '</a></th>'
		. '<td>' . html_escape(trim($p['username'] . ' ' . $p['student_mname'] . ' ' . $p['student_lname'])) . '<br><small class="muted">' . html_escape($p['email_id']) . '</small></td>'
		. '<td class="mono">' . html_escape($p['date_of_birth']) . '</td>'
		. '<td>' . html_escape($p['country_name']) . '</td>'
		. '<td class="mono">' . html_escape($p['passport_no']) . '<br><small class="muted">ID ' . html_escape($p['unique_id']) . '</small></td>'
		. '<td><small>F: ' . html_escape(trim($p['father_fname'] . ' ' . $p['father_lname'])) . '<br>M: ' . html_escape(trim($p['mother_fname'] . ' ' . $p['mother_lname'])) . '</small></td>'
		. '<td class="mono">' . html_escape($p['mobile_no']) . '</td>'
		. '<td>' . html_escape(substr((string) $p['created'], 0, 10)) . '<br><small>' . ($p['application_no'] ? html_escape($p['application_no']) . ' &middot; ' . html_escape(isset($appWords[$st]) ? $appWords[$st] : 'status ' . $st) : '<span class="muted">no application</span>') . '</small>'
		. ((string) $p['login_status'] !== '1' ? '<br><span class="badge badge--off">login off</span>' : '') . '</td></tr>';
};
?>
<style>
.dr-card{margin-bottom:16px}
.dr-why{margin:0 0 10px;padding-left:18px}
.dr-why li{margin:3px 0}
.dr-tbl th{white-space:nowrap;vertical-align:top}
.dr-tbl td{vertical-align:top}
.dr-form{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:10px}
.dr-form .inp{flex:1;min-width:240px}
</style>

<?php if (!$ready) { ?>
<div class="ap-alert ap-alert--warn"><i class="fa fa-exclamation-triangle"></i>
	<div><b>Setup needed.</b> Run <span class="mono">application/sql/reg_otp_duplicate_setup.sql</span> once. Until then email OTP and this review list do not work.</div></div>
<?php } ?>

<div class="ap-alert ap-alert--info"><i class="fa fa-info-circle"></i>
	<div>Registrations that <b>look like</b> a repeat applicant are saved and listed here for a decision.
	Certain repeats (a passport or national ID that has already taken an ICCR scholarship) are blocked on the registration form and never reach this list.
	<b>Genuine</b> changes nothing. <b>Duplicate</b> switches off the student's login (it can be switched on again under Students); nothing is deleted.</div></div>

<div class="ap-card">
	<div class="ap-card__head">
		<div class="btn-group">
			<?php foreach ($tabs as $k => $label) { ?>
				<a class="btn btn-sm<?php echo $status === $k ? ' btn-primary' : ''; ?>" href="<?php echo site_url('adminpanel/dup_review?status=' . $k); ?>"><?php echo $label; ?> (<?php echo (int) $counts[$k]; ?>)</a>
			<?php } ?>
		</div>
	</div>
	<?php if (!$rows) { ?>
		<div class="empty">Nothing here.</div>
	<?php } ?>
</div>

<?php foreach ($rows as $r) {
	$flags = (array) json_decode($r['reasons'], TRUE);
	$matchIds = array();
	foreach ($flags as $f) { if (!empty($f['match_uid'])) { $matchIds[(int) $f['match_uid']] = true; } } ?>
<div class="ap-card dr-card">
	<div class="ap-card__head">
		<div><b><?php echo html_escape($r['full_name']); ?></b> &middot; <?php echo html_escape($r['email']); ?> &middot; <?php echo html_escape($r['country_name']); ?>
			<?php echo $r['level'] === 'high' ? '<span class="badge badge--warn">High</span>' : '<span class="badge">Medium</span>'; ?>
			<br><small class="muted">Flagged <?php echo html_escape($r['created_at']); ?> &middot; entry #<?php echo (int) $r['id']; ?></small></div>
	</div>
	<div style="padding:12px 16px">
		<b>Why it was flagged</b>
		<ul class="dr-why">
			<?php foreach ($flags as $f) { ?><li><?php echo html_escape(isset($f['text']) ? $f['text'] : ''); ?></li><?php } ?>
		</ul>
		<div class="tbl-wrap"><table class="tbl dr-tbl">
			<thead><tr><th></th><th>Name / email</th><th>DOB</th><th>Nationality</th><th>Passport / ID</th><th>Parents</th><th>Mobile</th><th>Registered / application</th></tr></thead>
			<tbody>
				<?php echo $personRow(isset($people[(int) $r['uid']]) ? $people[(int) $r['uid']] : null, 'New'); ?>
				<?php foreach (array_keys($matchIds) as $mid) { echo $personRow(isset($people[$mid]) ? $people[$mid] : null, 'Matched'); } ?>
			</tbody>
		</table></div>
		<?php if ((int) $r['status'] === 0) { echo form_open('adminpanel/dup_review_decide/' . (int) $r['id'], array('class' => 'dr-form')); ?>
			<input class="inp" name="note" maxlength="500" placeholder="Reason / note (required for Duplicate)">
			<button class="btn btn-sm" name="decision" value="genuine"><i class="fa fa-check"></i> Genuine</button>
			<button class="btn btn-sm btn-danger" name="decision" value="duplicate" onclick="return confirm('Mark as duplicate and switch off this student\'s login?');"><i class="fa fa-ban"></i> Duplicate</button>
		<?php echo form_close(); } else { ?>
			<p class="muted" style="margin-top:10px">Decided by <?php echo html_escape($r['reviewed_by']); ?> on <?php echo html_escape($r['reviewed_at']); ?><?php echo $r['admin_note'] !== '' ? ' &middot; ' . html_escape($r['admin_note']) : ''; ?></p>
		<?php } ?>
	</div>
</div>
<?php } ?>

<?php if ($rows) { $base = 'adminpanel/dup_review'; $params = array('status' => $status); $this->load->view('adminpanel/_pager', array('pager' => $pager, 'base' => $base, 'params' => $params)); } ?>
