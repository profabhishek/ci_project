<?php defined('BASEPATH') OR exit('No direct script access allowed');
$merged = !empty($row['merged_into']);
?>
<p><a href="<?php echo site_url('adminpanel/courses'); ?>"><i class="fa fa-angle-left"></i> Back to course master</a></p>

<?php if ($merged) { ?>
<div class="ap-alert ap-alert--info"><i class="fa fa-compress"></i>
	<div>This name was merged into <a href="<?php echo site_url('adminpanel/course_edit/' . (int) $row['merged_into']); ?>">course ID <?php echo (int) $row['merged_into']; ?></a>.
	It is kept only so that old applications still show the name they chose.</div></div>
<?php } ?>

<div class="ap-card">
	<div class="ap-card__head"><div><h2>Course #<?php echo (int) $row['id']; ?></h2>
		<p>Renaming changes the name everywhere it is used, including existing applications.</p></div>
		<?php echo (string) $row['status'] === '1' ? '<span class="badge badge--ok">Shown to students</span>' : '<span class="badge badge--off">Hidden</span>'; ?>
	</div>
	<?php echo form_open('adminpanel/course_save/' . (int) $row['id']); ?>
	<div class="ap-card__body">
		<div class="fgrid fgrid--2">
			<div class="f full"><label for="ct">Course name</label>
				<input class="inp" id="ct" name="title" maxlength="200" required value="<?php echo html_escape($row['title']); ?>" <?php echo $merged ? 'readonly' : ''; ?>></div>
			<?php if (isset($row['normalized_key'])) { ?>
			<div class="f"><span class="lbl">Duplicate-check key</span><span class="mono"><?php echo html_escape($row['normalized_key']); ?></span></div>
			<div class="f"><span class="lbl">Added</span><?php echo html_escape(trim(($row['created_source'] ?: 'old data') . ' ' . ($row['created_at'] ?: ''))); ?></div>
			<?php } ?>
		</div>
	</div>
	<?php if (!$merged) { ?><div class="form-actions"><button class="btn btn-primary" type="submit"><i class="fa fa-check"></i> Save name</button></div><?php } ?>
	<?php echo form_close(); ?>
</div>

<?php if (!$merged && $ready['master']) { ?>
<div class="ap-card">
	<div class="ap-card__head"><div><h2>Merge other names into this one</h2><p>Type the IDs of duplicate names (comma separated). Their university mappings move here.</p></div></div>
	<?php echo form_open('adminpanel/course_merge'); ?>
		<input type="hidden" name="keep_id" value="<?php echo (int) $row['id']; ?>">
		<input type="hidden" name="back" value="adminpanel/course_edit/<?php echo (int) $row['id']; ?>">
		<div class="ap-card__body"><div class="f" style="max-width:420px"><label for="dl">Duplicate course IDs</label>
			<input class="inp mono" id="dl" name="dup_list" placeholder="e.g. 733, 818" pattern="[0-9 ,]+" required></div></div>
		<div class="form-actions"><button class="btn btn-primary" type="submit" data-confirm="Merge these IDs into &quot;<?php echo html_escape($row['title']); ?>&quot;?"><i class="fa fa-compress"></i> Merge into this course</button></div>
	<?php echo form_close(); ?>
</div>
<?php } ?>

<div class="ap-card">
	<div class="ap-card__head"><div><h2>Offered by</h2><p><?php echo count($usage); ?> university mapping(s)<?php echo count($usage) >= 300 ? ' (first 300 shown)' : ''; ?>.</p></div></div>
	<?php if (!$usage) { ?><div class="empty">No university offers this course yet.</div><?php } else { ?>
	<div class="tbl-wrap"><table class="tbl">
		<thead><tr><th>University</th><th>Level</th><th>Stream</th><th>Visible</th></tr></thead>
		<tbody><?php foreach ($usage as $u) { ?>
			<tr><td><?php echo html_escape($u['uni']); ?></td><td><?php echo html_escape($u['programme']); ?></td><td><?php echo html_escape($u['course_type']); ?></td>
				<td><?php echo (string) $u['view'] === '1' ? '<span class="badge badge--ok">Yes</span>' : '<span class="badge badge--off">No</span>'; ?></td></tr>
		<?php } ?></tbody>
	</table></div>
	<?php } ?>
</div>
