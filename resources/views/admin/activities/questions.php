<?php
$title = 'Questions associées — ' . ($activity['name_fr'] ?? '');
ob_start();
?>
<div class="auto-fade-in">
  <div class="auto-domain-header d-flex justify-content-between align-items-center mb-4">
    <div>
      <h5><i class="fas fa-industry me-2" style="color:var(--auto-cyan);"></i>Questions associées</h5>
      <p class="text-muted mb-0" style="font-size:0.8rem;"><?= e($activity['name_fr'] ?? '') ?> — <code><?= e($activity['code'] ?? '') ?></code></p>
    </div>
    <a href="/admin/activities" class="auto-btn auto-btn-secondary auto-btn-sm"><i class="fas fa-arrow-left me-1"></i>Retour</a>
  </div>

  <?php if (empty($questions)): ?>
    <div class="auto-glass-card p-4 text-center">
      <p class="text-muted mb-0"><i class="fas fa-info-circle me-1"></i>Aucune question n'est actuellement associée à cette activité.</p>
      <p class="text-muted" style="font-size:0.75rem;">Les questions communes (activity_type = 'all') sont affichées à tous les utilisateurs, indépendamment de l'activité.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover" style="color:var(--auto-text-primary);">
        <thead>
          <tr>
            <th style="font-size:0.75rem;">Domaine</th>
            <th style="font-size:0.75rem;">Question (FR)</th>
            <th style="font-size:0.75rem;">Question (EN)</th>
            <th style="font-size:0.75rem;">Activity type</th>
            <th style="font-size:0.75rem;">Actif</th>
            <th style="font-size:0.75rem;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($questions as $q): ?>
            <tr>
              <td style="font-size:0.8rem;"><?= e($q['domain_name_fr'] ?? $q['domain_name'] ?? '') ?></td>
              <td style="font-size:0.8rem;"><?= e($q['title_fr'] ?? $q['title'] ?? '') ?></td>
              <td style="font-size:0.8rem;"><?= e($q['title'] ?? '') ?></td>
              <td style="font-size:0.75rem;"><code><?= e($q['activity_type'] ?? '') ?></code></td>
              <td>
                <?php if ($q['is_active']): ?>
                  <span class="auto-badge auto-badge-green" style="font-size:0.6rem;">Oui</span>
                <?php else: ?>
                  <span class="auto-badge auto-badge-red" style="font-size:0.6rem;">Non</span>
                <?php endif; ?>
              </td>
              <td>
                <a href="/admin/questions/edit/<?= (int)$q['id'] ?>" class="auto-btn auto-btn-secondary auto-btn-sm" style="font-size:0.65rem;"><i class="fas fa-edit"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require BASE_PATH . '/resources/views/layouts/admin.php';
