<?php
$title = $activity ? 'Modifier l\'activité' : 'Nouvelle activité industrielle';
ob_start();
?>
<style>
.auto-form-wrap { max-width: 800px; }
.auto-form-header { margin-bottom: 1.5rem; }
.auto-form-header h5 { color: var(--auto-text-primary); font-weight: 700; font-size: 0.95rem; margin-bottom: 0; }
.form-switch .form-check-input { background-color: var(--auto-border); border-color: var(--auto-border); cursor: pointer; }
.form-switch .form-check-input:checked { background-color: var(--auto-cyan); border-color: var(--auto-cyan); }
.form-switch .form-check-label { color: var(--auto-text-secondary); font-size: 0.8rem; }
</style>

<div class="auto-form-wrap auto-fade-in">
  <div class="auto-form-header">
    <h5><i class="fas fa-industry me-2" style="color:var(--auto-cyan);"></i><?= $activity ? 'Modifier l\'activité industrielle' : 'Nouvelle activité industrielle' ?></h5>
  </div>

  <div class="auto-glass-card p-4">
    <form method="POST" action="/admin/activities/save">
      <?= csrf_field() ?>
      <?php if ($activity): ?><input type="hidden" name="id" value="<?= (int)$activity['id'] ?>"><?php endif; ?>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="auto-label">Code (unique) *</label>
          <input type="text" name="code" class="auto-input" value="<?= e($activity['code'] ?? '') ?>" required placeholder="ex: parts-machining">
        </div>
        <div class="col-md-6">
          <label class="auto-label">Famille industrielle *</label>
          <input type="text" name="family" class="auto-input" list="activity_families" value="<?= e($activity['family'] ?? '') ?>" required placeholder="ex: Fabrication de pièces">
          <datalist id="activity_families">
            <?php foreach ($families as $fam): ?>
              <option value="<?= e($fam) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="auto-label">Libellé (FR) *</label>
          <input type="text" name="name_fr" class="auto-input" value="<?= e($activity['name_fr'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="auto-label">Libellé (EN) *</label>
          <input type="text" name="name_en" class="auto-input" value="<?= e($activity['name_en'] ?? '') ?>" required>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="auto-label">Libellé (ES)</label>
          <input type="text" name="name_es" class="auto-input" value="<?= e($activity['name_es'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="auto-label">Libellé (AR)</label>
          <input type="text" name="name_ar" class="auto-input" value="<?= e($activity['name_ar'] ?? '') ?>" dir="rtl">
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="auto-label">Ordre d'affichage</label>
          <input type="number" name="sort_order" class="auto-input" value="<?= e($activity['sort_order'] ?? '0') ?>">
        </div>
      </div>

      <div class="mb-4">
        <div class="form-check form-switch">
          <input type="hidden" name="is_active" value="0">
          <input class="form-check-input" type="checkbox" name="is_active" value="1" <?= !isset($activity['is_active']) || $activity['is_active'] ? 'checked' : '' ?>>
          <label class="form-check-label">Actif</label>
        </div>
      </div>

      <div style="border-top:1px solid var(--auto-border);padding-top:1.25rem;">
        <div class="d-flex gap-2">
          <button type="submit" class="auto-btn auto-btn-primary"><i class="fas fa-save me-1"></i>Enregistrer</button>
          <a href="/admin/activities" class="auto-btn auto-btn-secondary"><i class="fas fa-times me-1"></i>Annuler</a>
        </div>
      </div>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require BASE_PATH . '/resources/views/layouts/admin.php';
