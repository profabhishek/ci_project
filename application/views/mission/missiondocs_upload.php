<?php defined('BASEPATH') OR exit('No direct script access allowed');
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
?>
<div class="container" style="max-width:820px;margin:24px auto;padding:0 16px;">
  <h2 style="font-size:22px;margin-bottom:6px;">Upload missing Mission documents</h2>
  <p style="color:#444;">Use this page only to add a <strong>Medical Fitness Certificate</strong> or <strong>Undertaking Form</strong> that is missing for a student who has already been confirmed to your Mission or awarded. It does not change the student's status, reference number or award details.</p>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert"><?php echo $e($error); ?></div>
  <?php endif; ?>
  <?php foreach ($errors as $m): ?>
    <div class="alert alert-danger" role="alert"><?php echo $e($m); ?></div>
  <?php endforeach; ?>
  <?php foreach ($messages as $m): ?>
    <div class="alert alert-success" role="status"><?php echo $e($m); ?></div>
  <?php endforeach; ?>

  <?php if ($mode === 'lookup'): ?>
    <?php echo form_open('missiondocs', array('class' => 'form-inline', 'style' => 'margin-top:16px;')); ?>
      <label for="application_no" style="margin-right:8px;">Application number</label>
      <input type="text" id="application_no" name="application_no" class="form-control" maxlength="20" required pattern="[A-Za-z0-9]{6,20}" style="margin-right:8px;" placeholder="e.g. UP9665073164229">
      <button type="submit" class="btn btn-primary">Continue</button>
    <?php echo form_close(); ?>
  <?php else: ?>
    <?php
      $name = trim($app['fullname'] . ' ' . $app['middlename'] . ' ' . $app['familyname']);
      $docs = array(
        array('col' => 'mission_medical_fitness',  'input' => 'medical_fitness_doc',  'label' => 'Medical Fitness Certificate'),
        array('col' => 'mission_undertaking_form', 'input' => 'undertaking_form_doc', 'label' => 'Undertaking Form'),
      );
      $missing = 0;
      foreach ($docs as $d) { if (trim((string) $app[$d['col']]) === '') { $missing++; } }
    ?>
    <table class="table table-bordered" style="margin-top:12px;">
      <tr><th style="width:35%;">Application number</th><td><?php echo $e($app['application_no']); ?></td></tr>
      <tr><th>Student</th><td><?php echo $e($name); ?></td></tr>
      <?php foreach ($docs as $d): ?>
        <tr><th><?php echo $e($d['label']); ?></th><td>
          <?php if (trim((string) $app[$d['col']]) !== ''): ?>
            <a href="<?php echo $e($docUrl . rawurlencode($app[$d['col']])); ?>" target="_blank" rel="noopener">Already uploaded &ndash; view</a>
          <?php else: ?>
            <span style="color:#b45309;">Not uploaded</span>
          <?php endif; ?>
        </td></tr>
      <?php endforeach; ?>
    </table>

    <?php if ($missing > 0): ?>
      <?php echo form_open_multipart('missiondocs/upload/' . rawurlencode($app['application_no'])); ?>
        <?php foreach ($docs as $d): if (trim((string) $app[$d['col']]) !== '') { continue; } ?>
          <div class="form-group">
            <label for="<?php echo $d['input']; ?>"><?php echo $e($d['label']); ?> (PDF, max 2 MB)</label>
            <input type="file" id="<?php echo $d['input']; ?>" name="<?php echo $d['input']; ?>" accept="application/pdf,.pdf" class="form-control">
          </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary">Upload</button>
        <a href="<?php echo site_url('missiondocs'); ?>" class="btn btn-default">Another application</a>
      <?php echo form_close(); ?>
    <?php else: ?>
      <div class="alert alert-info">Both documents are on file. To replace a document, please write to ICCR HQ.</div>
      <a href="<?php echo site_url('missiondocs'); ?>" class="btn btn-default">Another application</a>
    <?php endif; ?>
  <?php endif; ?>
</div>
