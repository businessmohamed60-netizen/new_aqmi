<?php
$title = 'Gestion des Questions';
ob_start();
$typeLabels = [
    'rating_scale' => ['label' => 'Notation 1-5', 'color' => '#00d4ff'],
    'yes_no' => ['label' => 'Oui/Non', 'color' => '#00f5a0'],
    'multiple_choice' => ['label' => 'Choix multiple', 'color' => '#7c3aed'],
    'text_input' => ['label' => 'Texte libre', 'color' => '#ff8c00'],
    'numeric' => ['label' => 'Numérique', 'color' => '#ff3366'],
    'date_input' => ['label' => 'Date', 'color' => '#0891b2'],
];
$evalModels = [];
try {
    $evalModels = \App\Models\EvaluationModel::allActive();
    $evalModelsById = [];
    foreach ($evalModels as $em) $evalModelsById[$em['id']] = $em['name_fr'] ?: $em['name'];
} catch (\Exception $e) { $evalModelsById = []; }
?>
<style>
.auto-questions-header { margin-bottom: 1.5rem; }
.auto-questions-header h5 { color: var(--auto-text-primary); font-weight: 700; font-size: 0.95rem; margin-bottom: 0; }
.auto-questions-header .auto-input,
.auto-questions-header .auto-select { font-size: 0.75rem; padding: 0.35rem 0.7rem; }
.auto-questions-header .auto-select { min-width: 140px; }
.auto-table .q-title-cell { color: var(--auto-text-primary); font-weight: 500; font-size: 0.78rem; }
.auto-table .q-title-cell small { color: var(--auto-text-muted); font-size: 0.65rem; }
.auto-table .q-title-cell .model-badge { font-size: 0.6rem; color: var(--auto-purple); }
.form-switch .form-check-input { background-color: var(--auto-border); border-color: var(--auto-border); cursor: pointer; }
.form-switch .form-check-input:checked { background-color: var(--auto-green); border-color: var(--auto-green); }
.auto-table .btn-action {
  width: 28px; height: 28px;
  border-radius: var(--auto-radius-sm);
  border: 1px solid var(--auto-border);
  background: transparent;
  color: var(--auto-text-secondary);
  cursor: pointer;
  transition: var(--auto-transition);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  font-size: 0.7rem;
}
.auto-table .btn-action:hover { border-color: var(--auto-cyan-glow); color: var(--auto-cyan); background: var(--auto-cyan-dim); }
.auto-table .btn-action-danger:hover { border-color: var(--auto-red-glow); color: var(--auto-red); background: rgba(255,51,102,0.08); }
.auto-table .btn-action-duplicate:hover { border-color: var(--auto-purple-glow); color: var(--auto-purple); background: rgba(124,58,237,0.08); }
.auto-q-info-box {
  margin-top: 1.25rem;
  padding: 0.85rem 1rem;
  background: rgba(0,245,160,0.06);
  border: 1px solid rgba(0,245,160,0.15);
  border-radius: var(--auto-radius-sm);
}
.auto-q-info-box small { color: var(--auto-green); font-size: 0.7rem; font-weight: 500; }
.auto-q-info-box .type-chip {
  display: inline-block;
  padding: 0.15rem 0.5rem;
  border-radius: 100px;
  font-size: 0.6rem;
  font-weight: 600;
  margin: 0 0.25rem;
}
/* Modal dark */
.modal-content { background: var(--auto-bg-card-solid); border: 1px solid var(--auto-border); }
.modal-header { border-bottom-color: var(--auto-border); }
.modal-header h5 { color: var(--auto-text-primary); }
.modal-footer { border-top-color: var(--auto-border); }
.btn-close { filter: invert(0.8); }
@media (max-width: 768px) { .auto-questions-wrap { overflow-x: auto; } }
</style>

<div class="auto-questions-wrap auto-fade-in">
  <div class="auto-questions-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:0.75rem; margin-bottom:0.75rem;">
      <h5><i class="fas fa-filter me-1" style="color:var(--auto-cyan);"></i>Filtres multiples</h5>
      <div class="d-flex gap-2 flex-wrap">
        <button type="button" id="resetFilters" class="auto-btn auto-btn-secondary auto-btn-sm"><i class="fas fa-rotate-left me-1"></i>Réinitialiser</button>
        <a href="/admin/questions/export" class="auto-btn auto-btn-secondary auto-btn-sm"><i class="fas fa-file-export me-1"></i>Export</a>
        <button type="button" class="auto-btn auto-btn-secondary auto-btn-sm" data-bs-toggle="modal" data-bs-target="#importModal"><i class="fas fa-file-import me-1"></i>Import</button>
        <a href="/admin/questions/create" class="auto-btn auto-btn-primary auto-btn-sm"><i class="fas fa-plus me-1"></i>Nouvelle question</a>
      </div>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap auto-filter-bar" style="gap:0.5rem;">
      <div class="auto-filter-field" style="position:relative;">
        <i class="fas fa-search auto-filter-icon"></i>
        <input type="text" id="tableSearch" class="auto-input auto-filter-input" placeholder="Rechercher..." style="width:200px; padding-left:2rem;">
      </div>
      <select id="filterType" class="auto-select" data-filter="type">
        <option value="">Tous types</option>
        <option value="rating_scale">Notation 1-5</option>
        <option value="yes_no">Oui/Non</option>
        <option value="multiple_choice">Choix multiple</option>
        <option value="text_input">Texte libre</option>
        <option value="numeric">Numérique</option>
        <option value="date_input">Date</option>
      </select>
      <select id="filterDomain" class="auto-select" data-filter="domain">
        <option value="">Tous les domaines</option>
        <?php foreach ($domains ?? [] as $d): ?>
          <option value="<?= (int)$d['id'] ?>"><?= e($d['name_fr'] ?: $d['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="filterModel" class="auto-select" data-filter="model">
        <option value="">Tous les modèles</option>
        <?php foreach ($evalModels ?? [] as $em): ?>
          <option value="<?= (int)$em['id'] ?>"><?= e($em['name_fr'] ?: $em['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="filterActive" class="auto-select" data-filter="active">
        <option value="">Actif & inactif</option>
        <option value="1">Actif uniquement</option>
        <option value="0">Inactif uniquement</option>
      </select>
      <select id="filterRequired" class="auto-select" data-filter="required">
        <option value="">Requis & optionnel</option>
        <option value="1">Requis uniquement</option>
        <option value="0">Optionnel uniquement</option>
      </select>
      <span id="filterCount" class="auto-filter-count"></span>
    </div>
  </div>

  <span id="csrfHolder" style="display:none;"><?= csrf_field() ?></span>

  <!-- Import Modal -->
  <div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="POST" action="/admin/questions/import" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="modal-header"><h5 class="modal-title">Importer des questions (CSV)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="auto-label">Fichier CSV</label>
              <input type="file" name="import_file" class="auto-input" accept=".csv" required>
            </div>
            <small style="color:var(--auto-text-muted);font-size:0.7rem;">Format: Domaine, Question, Description, Poids, Ordre</small>
          </div>
          <div class="modal-footer">
            <button type="button" class="auto-btn auto-btn-secondary auto-btn-sm" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="auto-btn auto-btn-primary auto-btn-sm">Importer</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="auto-glass-card" style="overflow:hidden;">
    <div style="overflow-x:auto;">
      <table class="auto-table" id="questionsTable">
        <thead>
          <tr>
            <th style="width:40px;">#</th>
            <th>Question</th>
            <th>Type</th>
            <th>Domaine</th>
            <th class="text-center">Poids</th>
            <th class="text-center">Requis</th>
            <th class="text-center">Actif</th>
            <th class="text-center" style="width:140px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($questions)): ?>
            <?php foreach ($questions as $q): ?>
              <?php
              $qt = $q['question_type'] ?? 'rating_scale';
              $tc = $typeLabels[$qt]['color'] ?? '#486581';
              $tl = $typeLabels[$qt]['label'] ?? $qt;
              $modelName = isset($q['model_id']) && isset($evalModelsById[$q['model_id']]) ? $evalModelsById[$q['model_id']] : '';
              ?>
              <tr data-type="<?= e($qt) ?>" data-domain="<?= (int)($q['domain_id'] ?? 0) ?>" data-model="<?= (int)($q['model_id'] ?? 0) ?>" data-active="<?= (int)($q['is_active'] ?? 0) ?>" data-required="<?= (int)($q['is_required'] ?? 0) ?>">
                <td style="color:var(--auto-text-muted);font-size:0.7rem;"><?= $q['id'] ?></td>
                <td>
                  <div class="q-title-cell"><?= e($q['title_fr'] ?: $q['title']) ?></div>
                  <?php if ($modelName): ?>
                    <small class="model-badge"><i class="fas fa-layer-group me-1" style="font-size:0.55rem;"></i><?= e($modelName) ?></small>
                  <?php endif; ?>
                  <?php
                  $activityLabels = [
                    'all' => 'Toutes', 'fabricant' => 'Fabricant', 'sous-traitant' => 'Sous-traitant',
                    'distributeur' => 'Distributeur', 'importateur' => 'Importateur',
                    'equipementier' => 'Équipementier', 'prestation' => 'Prestation',
                  ];
                  $qAct = $q['activity_type'] ?? 'all';
                  $qActLabel = $activityLabels[$qAct] ?? ucfirst($qAct);
                  ?>
                  <small class="model-badge" style="background:#2EC4B618;color:#139488;"><i class="fas fa-industry me-1" style="font-size:0.55rem;"></i><?= e($qActLabel) ?></small>
                  <?php if ($q['description_fr']): ?>
                    <br><small style="color:var(--auto-text-muted);font-size:0.65rem;"><?= e(truncate($q['description_fr'], 60)) ?></small>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="auto-badge" style="background:<?= $tc ?>18;border-color:<?= $tc ?>35;color:<?= $tc ?>;"><?= $tl ?></span>
                </td>
                <td><span class="auto-badge auto-badge-cyan" style="font-size:0.6rem;"><?= e($q['domain_name_fr'] ?: $q['domain_name']) ?></span></td>
                <td class="text-center" style="color:var(--auto-text-secondary);font-family:var(--auto-font-mono);font-size:0.75rem;"><?= e($q['weight']) ?></td>
                <td class="text-center">
                  <?php if ($q['is_required'] ?? 1): ?>
                    <i class="fas fa-check-circle" style="color:var(--auto-green);"></i>
                  <?php else: ?>
                    <i class="fas fa-times-circle" style="color:var(--auto-text-muted);"></i>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <div class="form-check form-switch d-inline-block" style="padding-left:2.5rem;">
                    <input class="form-check-input toggle-status" type="checkbox" data-id="<?= $q['id'] ?>" data-url="/admin/questions/toggle/<?= $q['id'] ?>" <?= $q['is_active'] ? 'checked' : '' ?>>
                  </div>
                </td>
                <td class="text-center">
                  <div style="display:flex;justify-content:center;gap:0.3rem;">
                    <a href="/admin/questions/edit/<?= $q['id'] ?>" class="btn-action" title="Modifier"><i class="fas fa-edit"></i></a>
                    <a href="/admin/questions/duplicate/<?= $q['id'] ?>" class="btn-action btn-action-duplicate" title="Dupliquer"><i class="fas fa-copy"></i></a>
                    <a href="/admin/questions/delete/<?= $q['id'] ?>" class="btn-action btn-action-danger" data-confirm="Supprimer cette question ?" title="Supprimer"><i class="fas fa-trash"></i></a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="8" style="text-align:center;color:var(--auto-text-muted);padding:2rem;">Aucune question trouvée</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="auto-q-info-box">
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <i class="fas fa-info-circle" style="color:var(--auto-green);"></i>
      <small>
        <strong>Types de questions disponibles :</strong>
        <span class="type-chip" style="background:#00d4ff18;color:#00d4ff;">Notation 1-5</span> Évaluation par niveau de maturité
        <span class="type-chip" style="background:#00f5a018;color:#00f5a0;">Oui/Non</span> Réponse binaire
        <span class="type-chip" style="background:#7c3aed18;color:#7c3aed;">Choix multiple</span> Options prédéfinies
        <span class="type-chip" style="background:#ff8c0018;color:#ff8c00;">Texte libre</span> Réponse ouverte
        <span class="type-chip" style="background:#ff336618;color:#ff3366;">Numérique</span> Valeur chiffrée
      </small>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<SCRIPTS
<style>
.auto-filter-bar { padding: 0.6rem 0.8rem; background: var(--auto-bg-card-solid); border: 1px solid var(--auto-border); border-radius: var(--auto-radius-sm); }
.auto-filter-icon { position: absolute; left: 0.6rem; top: 50%; transform: translateY(-50%); color: var(--auto-text-muted); font-size: 0.7rem; }
.auto-filter-input { padding-left: 2rem !important; }
.auto-filter-count { font-size: 0.7rem; color: var(--auto-text-muted); font-weight: 500; margin-left: auto; white-space: nowrap; }
.auto-filter-count .count-num { color: var(--auto-cyan); font-weight: 700; }
#resetFilters:hover { color: var(--auto-cyan); border-color: var(--auto-cyan-glow); }
</style>
<script>
$(document).ready(function() {
    var filters = { type: '', domain: '', model: '', active: '', required: '', search: '' };

    function applyFilters() {
        var visible = 0;
        var total = 0;
        $('#questionsTable tbody tr[data-type]').each(function() {
            total++;
            var \$row = $(this);
            var show = true;
            if (filters.type && \$row.data('type') !== filters.type) show = false;
            if (show && filters.domain && String(\$row.data('domain')) !== String(filters.domain)) show = false;
            if (show && filters.model && String(\$row.data('model')) !== String(filters.model)) show = false;
            if (show && filters.active !== '' && String(\$row.data('active')) !== String(filters.active)) show = false;
            if (show && filters.required !== '' && String(\$row.data('required')) !== String(filters.required)) show = false;
            if (show && filters.search) {
                var text = \$row.find('.q-title-cell').text().toLowerCase();
                if (text.indexOf(filters.search) === -1) show = false;
            }
            if (show) { \$row.show(); visible++; } else { \$row.hide(); }
        });
        var \$count = $('#filterCount');
        if (total > 0) {
            \$count.html('<span class="count-num">' + visible + '</span> / ' + total + ' question(s)');
        } else {
            \$count.html('');
        }
    }

    $('#filterType, #filterDomain, #filterModel, #filterActive, #filterRequired').on('change', function() {
        var key = $(this).data('filter');
        filters[key] = $(this).val();
        applyFilters();
    });

    var searchTimer;
    $('#tableSearch').on('input', function() {
        clearTimeout(searchTimer);
        var val = $(this).val();
        searchTimer = setTimeout(function() {
            filters.search = val.toLowerCase().trim();
            applyFilters();
        }, 150);
    });

    $('#resetFilters').on('click', function() {
        filters = { type: '', domain: '', model: '', active: '', required: '', search: '' };
        $('#filterType, #filterDomain, #filterModel, #filterActive, #filterRequired').val('');
        $('#tableSearch').val('');
        applyFilters();
    });

    applyFilters();

    $(document).on('change', '.toggle-status', function() {
        var cb = $(this);
        var url = cb.data('url');
        var csrfInputEl = $('#csrfHolder input');
        var csrfData = {};
        if (csrfInputEl.length) { csrfData[csrfInputEl.attr('name')] = csrfInputEl.val(); }
        $.post(url, csrfData).fail(function(xhr) {
            console.error('Toggle question a échoué :', xhr.status, xhr.responseText);
            alert('La mise à jour a échoué (code ' + xhr.status + '). La page va se recharger.');
            location.reload();
        });
    });
});
</script>
SCRIPTS;
$content = ob_get_clean();
require BASE_PATH . '/resources/views/layouts/admin.php';
?>