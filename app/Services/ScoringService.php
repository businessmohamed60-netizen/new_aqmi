<?php
namespace App\Services;

use App\Helpers\Database;
use App\Models\Assessment;
use App\Models\Answer;
use App\Models\Domain;
use App\Models\EvaluationModel;
use App\Models\ScoreLevel;

/**
 * Scoring AQMI.
 *
 * - Version 1 (legacy) : moyenne pondérée simple, conservée telle quelle pour
 *   les évaluations déjà terminées (assessments.scoring_version = 1).
 * - Version 2 : poids de questions réels x coefficient de criticité, poids de
 *   domaines par modèle, réponses manquantes = 0, N/A justifié exclu, plafonds
 *   (question critique, qualité de saisie, couverture), alertes de qualité.
 *
 * Toute évaluation EN COURS ou nouvellement terminée est calculée en v2.
 * Si la migration SQL n'est pas passée, le calcul retombe sur la v1.
 */
class ScoringService
{
    private string $lang;
    private ?array $rules = null;
    private ?array $levels = null;

    /** Valeurs par défaut ; surchargées par la table scoring_rules. */
    private const RULE_DEFAULTS = [
        'missing_answer_score'       => '0',
        'critical_low_threshold'     => '1',
        'critical_cap_level'         => 'DEVELOPING',
        'high_low_threshold'         => '1',
        'high_cap_level'             => 'STRUCTURED',
        'min_avg_seconds_per_answer' => '10',
        'max_same_answer_ratio'      => '70',
        'suspect_cap_level'          => 'STRUCTURED',
        'evidence_enforced'          => '0',   // passer à 1 quand l'interface collecte les preuves
        'evidence_missing_cap_score' => '3',
        'min_coverage_percent'       => '90',
        'na_max_percent'             => '20',
        'speed_gap_max_seconds'      => '900', // écarts plus longs = pause, ignorés
        'speed_min_gaps'             => '5',
        'uniform_min_answers'        => '10',
        'crit_coef_low'              => '1',
        'crit_coef_medium'           => '1',
        'crit_coef_high'             => '1.25',
        'crit_coef_critical'         => '1.5',
    ];

    public function __construct()
    {
        $this->lang = $_SESSION['lang'] ?? 'fr';
    }

    /* ------------------------------------------------------------------
     *  Libellés
     * ------------------------------------------------------------------ */

    private function domainName(array $domain): string
    {
        if ($this->lang === 'ar' && !empty($domain['name_ar'])) {
            return $domain['name_ar'];
        }
        if (!empty($domain['name_fr'])) {
            return $domain['name_fr'];
        }
        return $domain['name'];
    }

    private function levelName(?array $level): ?string
    {
        if ($level === null) {
            return null;
        }
        if ($this->lang === 'ar' && !empty($level['name_ar'])) {
            return $level['name_ar'];
        }
        if (!empty($level['name_fr'])) {
            return $level['name_fr'];
        }
        return $level['name'];
    }

    /* ------------------------------------------------------------------
     *  Règles et niveaux
     * ------------------------------------------------------------------ */

    private function rules(): array
    {
        if ($this->rules !== null) {
            return $this->rules;
        }
        $rules = self::RULE_DEFAULTS;
        try {
            foreach (Database::fetchAll("SELECT rule_key, rule_value FROM scoring_rules") as $r) {
                $rules[$r['rule_key']] = $r['rule_value'];
            }
        } catch (\Throwable $e) {
            // table absente : valeurs par défaut
        }
        return $this->rules = $rules;
    }

    private function rule(string $key): string
    {
        return (string)($this->rules()[$key] ?? self::RULE_DEFAULTS[$key] ?? '');
    }

    private function levels(): array
    {
        if ($this->levels !== null) {
            return $this->levels;
        }
        try {
            $this->levels = Database::fetchAll("SELECT * FROM score_levels WHERE is_active = 1 ORDER BY sort_order") ?: [];
        } catch (\Throwable $e) {
            $this->levels = [];
        }
        return $this->levels;
    }

    /** Plafond (en %) correspondant à « niveau X au maximum ». */
    private function capLimitForLevel(string $levelCode): ?float
    {
        foreach ($this->levels() as $l) {
            if (strtoupper((string)($l['code'] ?? '')) === strtoupper($levelCode)) {
                return max(0.0, (float)$l['max_percent'] - 0.1);
            }
        }
        return null;
    }

    /* ------------------------------------------------------------------
     *  Point d'entrée
     * ------------------------------------------------------------------ */

    public function analyzeAssessment(int $assessmentId): array
    {
        $assessment = Assessment::find($assessmentId);
        if ($this->usesV2($assessment)) {
            try {
                return $this->analyzeV2($assessmentId, $assessment);
            } catch (\Throwable $e) {
                error_log('[AQMI scoring v2] ' . $e->getMessage() . ' -> retour sur la v1');
            }
        }
        return $this->analyzeLegacy($assessmentId);
    }

    private function usesV2(?array $assessment): bool
    {
        if (!$assessment) {
            return false;
        }
        if (($assessment['status'] ?? '') !== 'completed') {
            return true; // évaluation en cours ou en cours de finalisation
        }
        return (int)($assessment['scoring_version'] ?? 1) >= 2;
    }

    /* ==================================================================
     *  VERSION 2
     * ================================================================== */

    private function modelDomains(int $modelId): array
    {
        $domains = $modelId ? EvaluationModel::getDomains($modelId) : Domain::allActive();
        $seen = [];
        $unique = [];
        foreach ($domains as $d) {
            if (isset($seen[$d['id']])) continue;
            $seen[$d['id']] = true;
            $unique[] = $d;
        }
        return $unique;
    }

    /** domain_id => poids (model_domain_weights, sinon domains.weight). */
    private function domainWeights(int $modelId, array $domains): array
    {
        $weights = [];
        foreach ($domains as $d) {
            $weights[(int)$d['id']] = (float)($d['weight'] ?? 1);
        }
        if ($modelId) {
            try {
                $rows = Database::fetchAll(
                    "SELECT domain_id, weight_percent FROM model_domain_weights WHERE model_id = ?",
                    [$modelId]
                );
                foreach ($rows as $r) {
                    if (isset($weights[(int)$r['domain_id']])) {
                        $weights[(int)$r['domain_id']] = (float)$r['weight_percent'];
                    }
                }
            } catch (\Throwable $e) {
                // table absente : poids de domains.weight
            }
        }
        return $weights;
    }

    private function critCoef(?string $criticality): float
    {
        $c = strtolower((string)$criticality);
        if (!in_array($c, ['low', 'medium', 'high', 'critical'], true)) {
            return 1.0;
        }
        return max(0.0, (float)$this->rule('crit_coef_' . $c));
    }

    private function analyzeV2(int $assessmentId, array $assessment): array
    {
        $modelId = (int)($assessment['model_id'] ?? 0);
        $domains = $this->modelDomains($modelId);
        if (!$domains) {
            throw new \RuntimeException('Aucun domaine pour le modèle ' . $modelId);
        }
        $domainWeights = $this->domainWeights($modelId, $domains);

        $domainIds = array_map(fn($d) => (int)$d['id'], $domains);
        $ph = implode(',', array_fill(0, count($domainIds), '?'));
        $rows = Database::fetchAll(
            "SELECT q.id, q.domain_id, q.question_code, q.weight, q.criticality, q.evidence_required,
                    q.max_score, aa.score, aa.is_na, aa.na_justification, aa.evidence_ref,
                    aa.created_at AS answered_at
             FROM questions q
             LEFT JOIN assessment_answers aa
                    ON aa.question_id = q.id AND aa.assessment_id = ?
             WHERE q.is_active = 1 AND q.domain_id IN ($ph)",
            array_merge([$assessmentId], $domainIds)
        );

        // Une seule ligne par question (la dernière réponse l'emporte)
        $byQuestion = [];
        foreach ($rows as $r) {
            $byQuestion[(int)$r['id']] = $r;
        }

        $missingScore  = (float)$this->rule('missing_answer_score');
        $critThreshold = (float)$this->rule('critical_low_threshold');
        $highThreshold = (float)$this->rule('high_low_threshold');
        $evidenceOn    = $this->rule('evidence_enforced') === '1';
        $evidenceCap   = (float)$this->rule('evidence_missing_cap_score');

        // Accumulateurs par domaine
        $acc = [];
        foreach ($domainIds as $id) {
            $acc[$id] = ['sum' => 0.0, 'w' => 0.0, 'applicable' => 0, 'answered' => 0, 'na' => 0, 'missing' => 0];
        }

        $criticalHits = [];
        $highHits = [];
        $naUnjustified = 0;
        $evidenceMissing = 0;
        $answeredScores = [];
        $answeredRows = [];
        $totalQuestions = count($byQuestion);
        $naTotal = 0;

        foreach ($byQuestion as $q) {
            $did = (int)$q['domain_id'];
            if (!isset($acc[$did])) continue;

            $max = (float)($q['max_score'] ?? 5);
            if ($max <= 0) $max = 5.0;

            // Non applicable : seulement si justifié
            if (!empty($q['is_na'])) {
                if (trim((string)($q['na_justification'] ?? '')) !== '') {
                    $acc[$did]['na']++;
                    $naTotal++;
                    continue;
                }
                $naUnjustified++; // N/A sans justification : traité comme non répondu
                $q['score'] = null;
            }

            $answered = $q['score'] !== null;
            $raw = $answered ? min((float)$q['score'], $max) : min($missingScore, $max);
            $ratio = $raw / $max;

            if ($answered) {
                $acc[$did]['answered']++;
                $answeredScores[] = (int)$q['score'];
                $answeredRows[] = $q;
            } else {
                $acc[$did]['missing']++;
            }

            if ($evidenceOn && !empty($q['evidence_required']) && trim((string)($q['evidence_ref'] ?? '')) === '') {
                $evidenceMissing++;
                $ratio = min($ratio, $evidenceCap / $max);
            }

            $w = (float)($q['weight'] ?? 1);
            if ($w <= 0) $w = 1.0;
            $w *= $this->critCoef($q['criticality'] ?? null);
            if ($w <= 0) continue;

            $acc[$did]['sum'] += $ratio * $w;
            $acc[$did]['w'] += $w;
            $acc[$did]['applicable']++;

            $crit = strtolower((string)($q['criticality'] ?? ''));
            $label = $q['question_code'] ?: ('Q' . $q['id']);
            if ($crit === 'critical' && $raw <= $critThreshold) $criticalHits[] = $label;
            if ($crit === 'high' && $raw <= $highThreshold) $highHits[] = $label;
        }

        // Scores de domaines (même structure que la v1)
        $domainScores = [];
        foreach ($domains as $domain) {
            $id = (int)$domain['id'];
            $a = $acc[$id];
            $base = [
                'domain_id' => $domain['id'],
                'domain_name' => $domain['name'],
                'domain_name_fr' => $domain['name_fr'],
                'domain_name_ar' => $domain['name_ar'] ?? '',
                'domain_label' => $this->domainName($domain),
                'icon' => $domain['icon'],
                'weight' => (float)$domainWeights[$id],
                'max_score' => 5,
                'answered_count' => $a['answered'],
                'na_count' => $a['na'],
                'missing_count' => $a['missing'],
            ];
            if ($a['w'] > 0) {
                $percent = $a['sum'] / $a['w'] * 100;
                $level = ScoreLevel::findByScore($percent);
                $domainScores[] = $base + [
                    'avg_score' => round($percent / 100 * 5, 2),
                    'percent_score' => round($percent, 1),
                    'level' => $level,
                    'level_label' => $this->levelName($level),
                    'question_count' => $a['applicable'],
                ];
            } else {
                $domainScores[] = $base + [
                    'avg_score' => 0,
                    'percent_score' => 0,
                    'level' => null,
                    'level_label' => null,
                    'question_count' => 0,
                ];
            }
        }

        // Score global brut
        $totalW = 0.0;
        $sum = 0.0;
        foreach ($domainScores as $d) {
            if ($d['question_count'] < 1 || $d['weight'] <= 0) continue;
            $totalW += $d['weight'];
            $sum += $d['percent_score'] * $d['weight'];
        }
        $rawScore = $totalW > 0 ? round($sum / $totalW, 1) : 0.0;

        // Qualité de saisie
        $applicable = array_sum(array_column($acc, 'applicable'));
        $answeredCount = array_sum(array_column($acc, 'answered'));
        $coverage = $applicable > 0 ? round($answeredCount / $applicable * 100, 1) : 0.0;
        $naPercent = $totalQuestions > 0 ? round($naTotal / $totalQuestions * 100, 1) : 0.0;
        $medianSeconds = $this->medianSecondsPerAnswer($answeredRows);
        $sameRatio = $this->sameAnswerRatio($answeredScores);

        $flags = [];
        $needsVerification = false;

        if ($medianSeconds !== null && $medianSeconds < (float)$this->rule('min_avg_seconds_per_answer')) {
            $flags[] = ['code' => 'FAST_ANSWERS', 'severity' => 'warning',
                'message' => sprintf('Réponses très rapides (médiane %.1f s par question) : auto-évaluation à vérifier.', $medianSeconds)];
            $needsVerification = true;
        }
        if ($sameRatio !== null && $sameRatio > (float)$this->rule('max_same_answer_ratio')) {
            $flags[] = ['code' => 'UNIFORM_ANSWERS', 'severity' => 'warning',
                'message' => sprintf('%.0f %% des réponses sont identiques : auto-évaluation à vérifier.', $sameRatio)];
            $needsVerification = true;
        }
        if ($coverage < (float)$this->rule('min_coverage_percent')) {
            $flags[] = ['code' => 'LOW_COVERAGE', 'severity' => 'warning',
                'message' => sprintf('Couverture insuffisante : %.0f %% des questions applicables ont une réponse (les manquantes comptent %s).', $coverage, $this->rule('missing_answer_score'))];
            $needsVerification = true;
        }
        if ($naPercent > (float)$this->rule('na_max_percent')) {
            $flags[] = ['code' => 'HIGH_NA', 'severity' => 'warning',
                'message' => sprintf('%.0f %% des questions sont « non applicable » : exclusions à valider.', $naPercent)];
            $needsVerification = true;
        }
        if ($naUnjustified > 0) {
            $flags[] = ['code' => 'NA_UNJUSTIFIED', 'severity' => 'warning',
                'message' => $naUnjustified . ' réponse(s) « N/A » sans justification ont été comptées comme non répondues.'];
        }
        if ($evidenceMissing > 0) {
            $flags[] = ['code' => 'EVIDENCE_MISSING', 'severity' => 'warning',
                'message' => $evidenceMissing . ' question(s) exigent une preuve : note limitée à ' . $this->rule('evidence_missing_cap_score') . '/5.'];
        }

        // Plafonds : on retient le plus strict
        $caps = [];
        if ($criticalHits) {
            $caps[] = ['level' => $this->rule('critical_cap_level'),
                'reason' => 'Question(s) critique(s) notée(s) ' . (int)$critThreshold . ' ou moins : ' . implode(', ', $criticalHits) . ' (CRIT_01).'];
        }
        if ($highHits) {
            $caps[] = ['level' => $this->rule('high_cap_level'),
                'reason' => 'Question(s) à criticité élevée notée(s) ' . (int)$highThreshold . ' ou moins : ' . implode(', ', $highHits) . ' (HIGH_01).'];
        }
        if ($needsVerification) {
            $caps[] = ['level' => $this->rule('suspect_cap_level'),
                'reason' => 'Auto-évaluation à vérifier (alertes de qualité) : niveau limité tant qu\'aucune preuve n\'est fournie.'];
        }

        $finalScore = $rawScore;
        $capReasons = [];
        foreach ($caps as $cap) {
            $limit = $this->capLimitForLevel($cap['level']);
            if ($limit !== null && $rawScore > $limit) {
                $capReasons[] = $cap['reason'];
                $finalScore = min($finalScore, $limit);
            }
        }
        $finalScore = round($finalScore, 1);

        $level = $this->getMaturityLevel($finalScore);

        return [
            'scoring_version' => 2,
            'domain_scores' => $domainScores,
            'global_score' => $finalScore,
            'raw_score' => $rawScore,
            'cap_applied' => $finalScore < $rawScore,
            'cap_reason' => $capReasons ? implode(' ', $capReasons) : null,
            'maturity_level' => $level,
            'quality' => [
                'coverage_percent' => $coverage,
                'na_percent' => $naPercent,
                'median_seconds_per_answer' => $medianSeconds,
                'same_answer_ratio' => $sameRatio,
                'needs_verification' => $needsVerification,
                'critical_hits' => $criticalHits,
                'high_hits' => $highHits,
                'flags' => $flags,
            ],
            'benchmark' => $this->getBenchmark($domainScores),
            'strengths' => $this->getTopStrengths($domainScores, 3),
            'weaknesses' => $this->getTopWeaknesses($domainScores, 3),
            'priorities' => $this->getPriorityAxes($domainScores),
        ];
    }

    /** Médiane des écarts entre réponses (pauses longues ignorées). */
    private function medianSecondsPerAnswer(array $answeredRows): ?float
    {
        $ts = [];
        foreach ($answeredRows as $r) {
            $t = !empty($r['answered_at']) ? strtotime($r['answered_at']) : false;
            if ($t) $ts[] = $t;
        }
        sort($ts);
        $maxGap = (int)$this->rule('speed_gap_max_seconds');
        $gaps = [];
        for ($i = 1; $i < count($ts); $i++) {
            $g = $ts[$i] - $ts[$i - 1];
            if ($g <= $maxGap) $gaps[] = $g;
        }
        if (count($gaps) < (int)$this->rule('speed_min_gaps')) {
            return null;
        }
        sort($gaps);
        $n = count($gaps);
        $mid = intdiv($n, 2);
        return (float)($n % 2 ? $gaps[$mid] : ($gaps[$mid - 1] + $gaps[$mid]) / 2);
    }

    /** Part (en %) de la note la plus fréquente. */
    private function sameAnswerRatio(array $scores): ?float
    {
        $n = count($scores);
        if ($n < (int)$this->rule('uniform_min_answers')) {
            return null;
        }
        $counts = array_count_values($scores);
        return round(max($counts) / $n * 100, 1);
    }

    /**
     * Enregistre le résultat v2 dans assessments.
     * À appeler dans AssessmentController::complete() après analyzeAssessment().
     */
    public function persistV2(int $assessmentId, array $analysis): void
    {
        if ((int)($analysis['scoring_version'] ?? 1) < 2) {
            return;
        }
        $q = $analysis['quality'];
        $levelCode = $analysis['maturity_level']['code']
            ?? (isset($analysis['maturity_level']['name']) ? strtoupper($analysis['maturity_level']['name']) : null);

        $this->writeSql(
            "UPDATE assessments SET scoring_version = 2, score_v2 = ?, score_raw_v2 = ?, level_code = ?,
                    cap_reason = ?, coverage_percent = ?, avg_seconds_per_answer = ?,
                    same_answer_ratio = ?, needs_verification = ?, quality_flags = ?
             WHERE id = ?",
            [
                $analysis['global_score'], $analysis['raw_score'], $levelCode,
                $analysis['cap_reason'], $q['coverage_percent'], $q['median_seconds_per_answer'],
                $q['same_answer_ratio'], $q['needs_verification'] ? 1 : 0,
                json_encode($q['flags'], JSON_UNESCAPED_UNICODE), $assessmentId,
            ]
        );
    }

    /**
     * Adaptateur d'écriture : j'ignore le nom exact de la méthode d'écriture de
     * App\Helpers\Database. À remplacer par l'appel réel dès que Database.php est connu.
     */
    private function writeSql(string $sql, array $params): void
    {
        foreach (['execute', 'query', 'run', 'update'] as $method) {
            if (method_exists(Database::class, $method)) {
                Database::$method($sql, $params);
                return;
            }
        }
        error_log('[AQMI scoring v2] Aucune méthode d\'écriture trouvée dans Database');
    }

    /* ==================================================================
     *  VERSION 1 (legacy) — inchangée
     * ================================================================== */

    public function calculateDomainScores(int $assessmentId): array
    {
        $assessment = Assessment::find($assessmentId);
        $modelId = $assessment ? (int)$assessment['model_id'] : 0;

        $scores = Answer::getScoresByDomain($assessmentId);

        if ($modelId) {
            $domains = EvaluationModel::getDomains($modelId);
        } else {
            $domains = Domain::allActive();
        }

        // Deduplicate by domain id in case the pivot table has duplicate rows.
        $seen = [];
        $uniqueDomains = [];
        foreach ($domains as $domain) {
            if (in_array($domain['id'], $seen)) continue;
            $seen[] = $domain['id'];
            $uniqueDomains[] = $domain;
        }
        $domains = $uniqueDomains;

        $result = [];

        foreach ($domains as $domain) {
            $domainScore = null;
            foreach ($scores as $score) {
                if ($score['domain_id'] == $domain['id']) { $domainScore = $score; break; }
            }

            if ($domainScore && $domainScore['weighted_score'] !== null) {
                $avgScore = (float)$domainScore['weighted_score'];
                $maxScore = 5;
                $percentScore = ($maxScore > 0) ? ($avgScore / $maxScore) * 100 : 0;
                $level = ScoreLevel::findByScore($percentScore);
                $result[] = [
                    'domain_id' => $domain['id'],
                    'domain_name' => $domain['name'],
                    'domain_name_fr' => $domain['name_fr'],
                    'domain_name_ar' => $domain['name_ar'] ?? '',
                    'domain_label' => $this->domainName($domain),
                    'icon' => $domain['icon'],
                    'weight' => (float)($domain['weight'] ?? 1),
                    'avg_score' => round($avgScore, 2),
                    'max_score' => $maxScore,
                    'percent_score' => round($percentScore, 1),
                    'level' => $level,
                    'level_label' => $this->levelName($level),
                    'question_count' => (int)$domainScore['question_count'],
                ];
            } else {
                $result[] = [
                    'domain_id' => $domain['id'],
                    'domain_name' => $domain['name'],
                    'domain_name_fr' => $domain['name_fr'],
                    'domain_name_ar' => $domain['name_ar'] ?? '',
                    'domain_label' => $this->domainName($domain),
                    'icon' => $domain['icon'],
                    'weight' => (float)($domain['weight'] ?? 1),
                    'avg_score' => 0,
                    'max_score' => 5,
                    'percent_score' => 0,
                    'level' => null,
                    'level_label' => null,
                    'question_count' => 0,
                ];
            }
        }
        return $result;
    }

    public function calculateGlobalScore(array $domainScores): float
    {
        $totalWeight = 0; $weightedSum = 0;
        foreach ($domainScores as $domain) {
            if ($domain['question_count'] < 1) continue;
            $w = (float)($domain['weight'] ?? 1);
            if ($w <= 0) $w = 1;
            $totalWeight += $w;
            $weightedSum += $domain['percent_score'] * $w;
        }
        return $totalWeight > 0 ? round($weightedSum / $totalWeight, 1) : 0;
    }

    public function getMaturityLevel(float $globalScore): ?array
    {
        return ScoreLevel::findByScore($globalScore);
    }

    private function analyzeLegacy(int $assessmentId): array
    {
        $domainScores = $this->calculateDomainScores($assessmentId);
        $globalScore = $this->calculateGlobalScore($domainScores);
        return [
            'domain_scores' => $domainScores,
            'global_score' => $globalScore,
            'maturity_level' => $this->getMaturityLevel($globalScore),
            'benchmark' => $this->getBenchmark($domainScores),
            'strengths' => $this->getTopStrengths($domainScores, 3),
            'weaknesses' => $this->getTopWeaknesses($domainScores, 3),
            'priorities' => $this->getPriorityAxes($domainScores),
        ];
    }

    public function getBenchmark(array $domainScores): array
    {
        $globalAvg = Assessment::getAverageScore();
        $domainAverages = Database::fetchAll(
            "SELECT d.id, AVG(ds.avg_percent) as avg FROM (
                SELECT q.domain_id, AVG(aa.score) / 5 * 100 as avg_percent
                FROM assessment_answers aa JOIN questions q ON aa.question_id = q.id
                JOIN assessments a ON aa.assessment_id = a.id
                WHERE a.status = 'completed' AND aa.score IS NOT NULL
                GROUP BY q.domain_id, aa.assessment_id
            ) ds JOIN domains d ON ds.domain_id = d.id GROUP BY d.id"
        );
        $domainBenchmark = [];
        foreach ($domainAverages as $avg) { $domainBenchmark[$avg['id']] = round((float)$avg['avg'], 1); }
        return ['global_avg' => round($globalAvg, 1), 'domain_avgs' => $domainBenchmark];
    }

    public function getTopStrengths(array $domainScores, int $count = 3): array
    {
        $sorted = $domainScores;
        usort($sorted, fn($a, $b) => $b['percent_score'] <=> $a['percent_score']);
        return array_slice($sorted, 0, $count);
    }

    public function getTopWeaknesses(array $domainScores, int $count = 3): array
    {
        $sorted = $domainScores;
        usort($sorted, fn($a, $b) => $a['percent_score'] <=> $b['percent_score']);
        $sorted = array_filter($sorted, fn($d) => $d['percent_score'] > 0);
        return array_slice(array_values($sorted), 0, $count);
    }

    public function getPriorityAxes(array $domainScores): array
    {
        $weaknesses = $this->getTopWeaknesses($domainScores, 5);
        $priorities = [];
        foreach ($weaknesses as $w) {
            $priorities[] = [
                'domain_id' => $w['domain_id'],
                'domain_name' => $w['domain_name'],
                'domain_name_fr' => $w['domain_name_fr'],
                'domain_label' => $w['domain_label'],
                'score' => $w['percent_score'],
                'gap' => round(100 - $w['percent_score'], 1),
                'priority' => $w['percent_score'] < 30 ? 'critical' : ($w['percent_score'] < 50 ? 'high' : 'medium'),
            ];
        }
        return $priorities;
    }
}
