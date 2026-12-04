<?php defined('BASEPATH') OR exit('No direct script access allowed');
$filters = array('pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', '' => 'All');
?>
<style>
.rq-sugg{margin:6px 0 0;font-size:12.5px}
.rq-form{display:grid;gap:8px;min-width:280px}
.rq-form .row{display:flex;gap:6px;flex-wrap:wrap}
</style>

<?php if (!$ready['requests']) { ?>
<div class="ap-alert ap-alert--warn"><i class="fa fa-exclamation-triangle"></i>
	<div><b>Setup needed.</b> Run <span class="mono">application/sql/scholarship_sections_setup.sql</span> once.</div></div>
<?php } ?>

<div class="ap-alert ap-alert--info"><i class="fa fa-info-circle"></i>
	<div>Universities ask here to offer a course. A request either picks a name from the course master or proposes a new name.
	<b>Approve</b> maps the university to the course at once (a new name is added to the master list, or matched to an existing identical name).
	When a proposed name is really an existing course, choose that course in &ldquo;Use existing&rdquo; before approving.</div></div>

<div class="ap-card">
	<div class="ap-card__head">
		<div class="btn-group">
			<?php foreach ($filters as $k => $label) { ?>
				<a class="btn btn-sm<?php echo $status === $k ? ' btn-primary' : ''; ?>" href="<?php echo site_url('adminpanel/course_requests?status=' . $k); ?>"><?php echo $label; ?></a>
			<?php } ?>
		</div>
		<a class="btn btn-sm" href="<?php echo site_url('adminpanel/courses'); ?>"><i class="fa fa-book"></i> Course master</a>
	</div>
	<?php if (!$rows) { ?>
		<div class="empty">No requests here.</div>
	<?php } else { ?>
	<div class="tbl-wrap"><table class="tbl">
		<thead><tr><th class="num">#</th><th>University</th><th>Level / stream</th><th>Course</th><th>Status</th><th class="actions">Decision</th></tr></thead>
		<tbody>
		<?php foreach ($rows as $r) { $pending = $r['status'] === 'pending'; $sug = isset($suggest[$r['id']]) ? $suggest[$r['id']] : array(); ?>
			<tr>
				<td class="num"><?php echo (int) $r['id']; ?><br><small class="muted"><?php echo html_escape(substr($r['created_at'], 0, 10)); ?></small></td>
				<td><?php echo html_escape($r['university_name']); ?></td>
				<td><?php echo html_escape($r['programme_name']); ?><br><small class="muted"><?php echo html_escape($r['course_type_name']); ?></small></td>
				<td>
					<?php if (!empty($r['nomenclature_id']) && $r['course_title'] !== null) { ?>
						<?php echo html_escape($r['course_title']); ?> <span class="badge">master #<?php echo (int) $r['nomenclature_id']; ?></span>
					<?php } else { ?>
						<b><?php echo html_escape($r['proposed_title']); ?></b> <span class="badge badge--warn">new name</span>
						<?php if ($sug) { ?><div class="rq-sugg muted">Possible existing matches:
							<?php foreach (array_slice($sug, 0, 4) as $sx) { echo '<br>&middot; ' . html_escape($sx['title']) . ' (#' . (int) $sx['id'] . (isset($sx['score']) ? ', ' . (int) $sx['score'] . '%' : ', same') . ')'; } ?></div><?php } ?>
					<?php } ?>
				</td>
				<td><?php echo $pending ? '<span class="badge badge--warn">Pending</span>' : ($r['status'] === 'approved' ? '<span class="badge badge--ok">Approved</span>' : '<span class="badge badge--off">Rejected</span>'); ?>
					<?php if (!$pending) { ?><br><small class="muted"><?php echo html_escape($r['reviewed_by'] . ' ' . $r['reviewed_at']); ?></small>
						<?php if ($r['admin_note'] !== '') { ?><br><small><?php echo html_escape($r['admin_note']); ?></small><?php } } ?></td>
				<td class="actions">
					<?php if ($pending) { echo form_open('adminpanel/course_request_decide/' . (int) $r['id'], array('class' => 'rq-form')); ?>
						<?php if (empty($r['nomenclature_id'])) { ?>
						<select class="inp" name="use_course_id" aria-label="Use an existing course instead">
							<option value="">Add &ldquo;<?php echo html_escape(mb_strimwidth($r['proposed_title'], 0, 40, '…')); ?>&rdquo; as new</option>
							<?php foreach ($sug as $sx) { ?><option value="<?php echo (int) $sx['id']; ?>"<?php echo !isset($sx['score']) ? ' selected' : ''; ?>>Use existing: <?php echo html_escape(mb_strimwidth($sx['title'], 0, 50, '…')); ?></option><?php } ?>
						</select>
						<?php } ?>
						<input class="inp" name="note" maxlength="500" placeholder="Note to the university (required to reject)">
						<div class="row">
							<button class="btn btn-sm btn-primary" name="decision" value="approve" type="submit"><i class="fa fa-check"></i> Approve</button>
							<button class="btn btn-sm btn-danger" name="decision" value="reject" type="submit" data-confirm="Reject this request?"><i class="fa fa-times"></i> Reject</button>
						</div>
					<?php echo form_close(); } ?>
				</td>
			</tr>
		<?php } ?>
		</tbody>
	</table></div>
	<?php $this->load->view('adminpanel/_pager', array('pager' => $pager, 'base' => 'adminpanel/course_requests', 'params' => array('status' => $status))); ?>
	<?php } ?>
</div>
