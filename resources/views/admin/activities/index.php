<?php
$title = 'Activités industrielles';
ob_start();
?>
<style>
.auto-domain-header { margin-bottom: 1.5rem; }
.auto-domain-header h5 { color: var(--auto-text-primary); font-weight: 700; font-size: 0.95rem; margin-bottom: 0; }
.auto-activity-card {
  background: var(--auto-bg-card);
  backdrop-filter: blur(20px);
  border: 1px solid var(--auto-border);
  border-radius: var(--auto-radius-lg);
  padding: 1.25rem;
  transition: var(--auto-transition);
}
.auto-activity-card:hover { border-color: var(--auto-border-glow); box-shadow: var(--auto-shadow-glow); transform: translateY(-2px); }
.auto-activity-card .activity-icon {
  width: 44px; height: 44px;
  background: var(--auto-cyan-dim);
  border: 1px solid var(--auto-border-glow);
  border-radius: var(--auto-radius-md);
  display: flex; align-items: center; justify-content: center;
  color: var(--auto-cyan); flex-shrink: 0;
}
.auto-activity-card h6 { color: var(--auto-text-primary); font-weight: 600; font-size: 0.85rem; margin-bottom: 0.2rem; }
.auto-activity-card .activity-code { color: var(--auto-text-muted); font-size: 0.7rem; margin-bottom: 0.3rem; font-family: monospace; }
.auto-activity-card .activity-family { color: var(--auto-text-secondary); font-size: 0.7rem; margin-bottom: 0.4rem; }
.auto-activity-actions { display: flex; gap: 0.35rem; flex-shrink: 0; }
.auto-activity-actions a {
  width: 30px; height: 30px;
  border-radius: var(--auto-radius-sm);
  border: 1px solid var(--auto-border);
  background: transparent;
  color: var(--auto-text-secondary);
  cursor: pointer;
  transition: var(--auto-transition);
  display: inline-flex; align-items: center; justify-content: center;
  text-decoration: none; font-size: 0.75rem;
}
.auto-activity-actions a:hover { border-color: var(--auto-cyan-glow); color: var(--auto-cyan); background: var(--auto-cyan-dim); }
.auto-activity-actions .danger:hover { border-color: var(--auto-red-glow); color: var(--auto-red); background: rgba(255,51,102,0.08); }
.auto-family-group { margin-bottom: 1.5rem; }
.auto-family-group > h5 { font-size: 0.8rem; font-weight: 700; color: var(--auto-cyan); margin-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
</style>

<div class="auto-fade-in">
  <div class="auto-domain-header d-flex justify-content-between align-items-center">
    <h5><i class="fas fa-industry me-2" style="color:var(--auto-cyan);"></i><?= count($activities) ?> activité(s) industrielle(s)</h5>
    <a href="/admin/activities/create" class="auto-btn auto-btn-primary auto-btn-sm"><i class="fas fa-plus me-1"></i>Nouvelle activité</a>
  </div>

  <?php
  $grouped = [];
  foreach ($activities as $a) {
      $grouped[$a['family']][] = $a;
  }
  foreach ($grouped as $family => $famActivities):
  ?>
    <div class="auto-family-group">
      <h5><?= e($family) ?></h5>
      <div class="row g-3">
        <?php foreach ($famActivities as $a): ?>
          <div class="col-md-6 col-lg-4">
            <div class="auto-activity-card">
              <div class="d-flex align-items-start gap-3">
                <div class="activity-icon">
                  <i class="fas fa-industry"></i>
                </div>
                <div style="flex:1;min-width:0;">
                  <h6><?= e($a['name_fr']) ?></h6>
                  <div class="activity-code"><?= e($a['code']) ?></div>
                  <div class="activity-family">
                    EN: <?= e($a['name_en']) ?><br>
                    ES: <?= e($a['name_es']) ?><br>
                    AR: <?= e($a['name_ar']) ?>
                  </div>
                  <div style="display:flex;gap:0.35rem;flex-wrap:wrap;align-items:center;">
                    <span class="auto-badge" style="font-size:0.6rem;">Ordre: <?= (int)$a['sort_order'] ?></span>
                    <span class="auto-badge <?= $a['is_active'] ? 'auto-badge-green' : 'auto-badge-red' ?>">
                      <?= $a['is_active'] ? 'Actif' : 'Inactif' ?>
                    </span>
                    <a href="/admin/activities/<?= (int)$a['id'] ?>/questions" class="auto-badge auto-badge-cyan" style="font-size:0.6rem;text-decoration:none;">
                      <i class="fas fa-question-circle me-1"></i>Questions
                    </a>
                  </div>
                </div>
                <div class="auto-activity-actions">
                  <a href="/admin/activities/edit/<?= (int)$a['id'] ?>" title="Modifier"><i class="fas fa-edit"></i></a>
                  <a href="/admin/activities/delete/<?= (int)$a['id'] ?>" class="danger" data-confirm="Supprimer cette activité ?" title="Supprimer"><i class="fas fa-trash"></i></a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php
$content = ob_get_clean();
require BASE_PATH . '/resources/views/layouts/admin.php';
