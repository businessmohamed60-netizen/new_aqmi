<?php
namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Database;
use App\Models\Assessment;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Domain;
use App\Models\EvaluationModel;
use App\Services\ScoringService;
use App\Services\EmailService;
use App\Models\Lead;

class AssessmentController
{
    private ScoringService $scoringService;
    public function __construct() { $this->scoringService = new ScoringService(); }

    public function start(): void
    {
        Auth::requireAuth();
        $sessionId = session_id();

        // Check if there's an existing in-progress assessment
        $existing = Database::fetch(
            "SELECT id, model_id FROM assessments WHERE session_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1",
            [$sessionId]
        );

        if ($existing && $existing['model_id']) {
            redirect('/assessment/' . $existing['id']);
            return;
        }

        if ($existing && !$existing['model_id']) {
            redirect('/assessment/' . $existing['id']);
            return;
        }

        $userId = Auth::id();
        $limit = \App\Models\User::getAssessmentLimit($userId);
        if ($limit !== null) {
            $count = Assessment::countByUser($userId);
            if ($count >= $limit) {
                $_SESSION['error'] = $limit === 0
                    ? 'Les nouvelles évaluations sont désactivées pour votre compte. Contactez l\'administrateur.'
                    : 'Vous avez atteint votre limite de ' . $limit . ' évaluation(s). Contactez l\'administrateur pour l\'augmenter.';
                redirect('/dashboard');
                return;
            }
        }

        $assessmentId = Assessment::create([
            'session_id' => $sessionId,
            'user_id' => $userId,
        ]);
        redirect('/assessment/' . $assessmentId);
    }

    public function selectModel(): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($_POST['assessment_id'] ?? 0);
        $modelId = (int)($_POST['model_id'] ?? 0);
        $activityType = trim($_POST['activity_type'] ?? '');

        $assessment = Assessment::find($assessmentId);
        if (!$assessment || $assessment['status'] !== 'in_progress') {
            jsonResponse(['success' => false, 'error' => 'Invalid assessment'], 400);
            return;
        }

        $model = EvaluationModel::find($modelId);
        if (!$model || !$model['is_active']) {
            jsonResponse(['success' => false, 'error' => 'Invalid model'], 400);
            return;
        }

        // If no explicit activity chosen, fall back to the user's profile activity.
        if ($activityType === '' || $activityType === 'all') {
            $user = \App\Models\User::find((int) Auth::user()['id']);
            $userActivityId = (int)($user['activity_id'] ?? 0);
            if ($userActivityId > 0) {
                $ia = \App\Models\IndustrialActivity::find($userActivityId);
                if ($ia) {
                    $activityType = $ia['code'];
                }
            }
        }

        Assessment::setModel($assessmentId, $modelId, $activityType !== '' ? $activityType : null);
        jsonResponse(['success' => true, 'redirect' => '/assessment/' . $assessmentId]);
    }

    public function show(array $params): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($params['id'] ?? 0);
        $assessment = Assessment::find($assessmentId);
        if (!$assessment) { redirect('/'); return; }

        // If no model selected yet, show model selection screen
        if (!$assessment['model_id']) {
            $models = EvaluationModel::allActive();
            $user = \App\Models\User::find((int) Auth::user()['id']);
            $userActivity = $user['activity_category'] ?? '';
            $activityOptions = self::getActivityOptions($userActivity);

            // Resolve the user's main industrial activity from the structured
            // profile (activity_id → industrial_activities.code). This becomes
            // the default selected activity on the selection screen.
            $userActivityCode = '';
            $userActivityId = (int)($user['activity_id'] ?? 0);
            if ($userActivityId > 0) {
                $ia = \App\Models\IndustrialActivity::find($userActivityId);
                if ($ia) {
                    $userActivityCode = $ia['code'];
                    // Ensure the user's activity is available in the options
                    if (!isset($activityOptions[$ia['code']])) {
                        $langCode = $_SESSION['lang'] ?? 'fr';
                        $activityOptions[$ia['code']] = \App\Models\IndustrialActivity::localizedLabel($ia, $langCode);
                    }
                }
            }

            view('assessment.index', compact('assessment', 'models', 'userActivity', 'activityOptions', 'userActivityCode'));
            return;
        }

        $modelId = (int)$assessment['model_id'];
        $assessmentActivity = $assessment['activity_type'] ?? null;
        $modelDomains = EvaluationModel::getDomains($modelId);
        $domainIds = array_values(array_unique(array_column($modelDomains, 'id')));

        if (empty($domainIds)) {
            $domains = Domain::allActive();
        } else {
            $placeholders = implode(',', array_fill(0, count($domainIds), '?'));
            $domains = Database::fetchAll(
                "SELECT * FROM domains WHERE id IN ($placeholders) AND is_active = 1 ORDER BY sort_order",
                $domainIds
            );
        }

        $answers = Answer::findByAssessment($assessmentId);
        $answeredQuestionIds = array_column($answers, 'question_id');

        // Build domain progress
        $domainQuestions = [];
        $totalQuestions = 0;
        $totalAnswered = count($answeredQuestionIds);
        $currentDomainIndex = 0;

        foreach ($domains as $i => $domain) {
            $questions = Question::getByDomainAndModel($domain['id'], $modelId, $assessmentActivity);
            if (empty($questions)) continue;

            $domainTotal = count($questions);
            $domainAnswered = 0;
            foreach ($questions as $q) {
                if (in_array($q['id'], $answeredQuestionIds)) $domainAnswered++;
            }

            $unanswered = [];
            foreach ($questions as $q) {
                if (!in_array($q['id'], $answeredQuestionIds)) {
                    $unanswered[] = $q;
                }
            }

            // If current domain is complete, find next incomplete
            if ($domainAnswered === $domainTotal && $currentDomainIndex === $i && $i < count($domains) - 1) {
                $currentDomainIndex = $i + 1;
            }

            $domainQuestions[] = [
                'domain' => $domain,
                'questions' => $questions,
                'total' => $domainTotal,
                'answered' => $domainAnswered,
                'unanswered' => $unanswered,
                'is_complete' => $domainAnswered === $domainTotal,
            ];
            $totalQuestions += $domainTotal;
        }

        $completionPercent = $totalQuestions > 0 ? round(($totalAnswered / $totalQuestions) * 100) : 0;
        $currentDomain = $domains[$currentDomainIndex] ?? null;

        view('assessment.index', compact(
            'assessment', 'domains', 'domainQuestions', 'answers',
            'totalQuestions', 'totalAnswered', 'completionPercent',
            'currentDomainIndex', 'currentDomain'
        ));
    }

    public function saveAnswer(): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($_GET['assessment_id'] ?? 0);
        $questionId = (int)($_GET['question_id'] ?? 0);
        $rawScore = $_GET['score'] ?? '';
        $score = ($rawScore !== '' && $rawScore !== null) ? (int)$rawScore : null;
        $answerText = $_GET['answer_text'] ?? '';
        $answerValue = $_GET['answer_value'] ?? '';

        if ($score !== null && ($score < 0 || $score > 5)) {
            jsonResponse(['success' => false, 'error' => 'Invalid score'], 400);
            return;
        }

        Answer::save($assessmentId, $questionId, $score, $answerText, $answerValue);
        jsonResponse(['success' => true]);
    }

    public function complete(array $params): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($params['id'] ?? 0);
        $assessment = Assessment::find($assessmentId);
        if (!$assessment) { redirect('/'); return; }

        // Calculate final scores
        $analysis = $this->scoringService->analyzeAssessment($assessmentId);
        Assessment::updateScore($assessmentId, $analysis['global_score'], $analysis['maturity_level']['name'] ?? 'N/A');
        Assessment::complete($assessmentId);

        // Le score est affiché immédiatement ; le formulaire lead n'est
        // proposé que si l'utilisateur demande un rapport certifié.
        redirect('/assessment/' . $assessmentId . '/results');
    }

    public function showLeadForm(array $params): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($params['id'] ?? 0);
        $assessment = Assessment::find($assessmentId);
        if (!$assessment || $assessment['status'] !== 'completed') { redirect('/'); return; }

        $analysis = $this->scoringService->analyzeAssessment($assessmentId);
        $user = \App\Models\User::find((int) Auth::user()['id']);
        view('assessment.lead', compact('assessment', 'analysis', 'user'));
    }

    public function saveLead(): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($_POST['assessment_id'] ?? 0);
        $assessment = Assessment::find($assessmentId);
        if (!$assessment) { redirect('/'); return; }

        $requiredFields = [
            'company', 'sector', 'activity_category', 'oem_tier', 'product_category',
            'country', 'company_size', 'founded_year', 'website', 'annual_revenue',
            'export_percentage', 'main_clients', 'production_sites', 'workforce_production',
            'workforce_engineering', 'job_title',
            'production_type', 'production_capacity', 'machine_count', 'machine_types',
            'main_materials', 'process_technologies', 'certifications', 'ppm_target',
            'otd_rate', 'fta_rate', 'scrap_rate', 'traceability_system',
            'logistics_system', 'rd_budget_percent', 'current_erp',
        ];
        $missing = [];
        foreach ($requiredFields as $field) {
            $val = $_POST[$field] ?? '';
            if ($val === '' || $val === null) {
                $missing[] = $field;
            }
        }
        if (!empty($missing)) {
            $_SESSION['error'] = 'Tous les champs du formulaire sont obligatoires. Veuillez compléter tous les champs marqués d\'un astérisque (*).';
            redirect('/assessment/' . $assessmentId . '/lead');
            return;
        }

        $consentContact = $_POST['consent_contact'] ?? '';
        $consentShare = $_POST['consent_share_industry'] ?? '';

        if ($consentContact !== 'yes' || $consentShare !== 'yes') {
            $_SESSION['error'] = 'Vous devez accepter les deux consentements pour transmettre votre demande.';
            redirect('/assessment/' . $assessmentId . '/lead');
            return;
        }

        $userId = (int) Auth::user()['id'];
        $currentUser = \App\Models\User::find($userId);

        $data = [
            'assessment_id' => $assessmentId,
            'firstname' => $currentUser['firstname'] ?? '',
            'lastname' => $currentUser['lastname'] ?? '',
            'company' => $_POST['company'] ?? '',
            'sector' => $_POST['sector'] ?? '',
            'activity_category' => $_POST['activity_category'] ?? '',
            'oem_tier' => $_POST['oem_tier'] ?? '',
            'product_category' => $_POST['product_category'] ?? '',
            'main_clients' => $_POST['main_clients'] ?? '',
            'annual_revenue' => $_POST['annual_revenue'] ?? '',
            'export_percentage' => $_POST['export_percentage'] ?? '',
            'production_sites' => $_POST['production_sites'] ?? '',
            'workforce_production' => $_POST['workforce_production'] ?? '',
            'workforce_engineering' => $_POST['workforce_engineering'] ?? '',
            'job_title' => $_POST['job_title'] ?? '',
            'phone' => $currentUser['phone'] ?? '',
            'email' => $currentUser['email'] ?? '',
            'country' => $_POST['country'] ?? '',
            'company_size' => $_POST['company_size'] ?? '',
            'website' => $_POST['website'] ?? '',
            'certifications' => $_POST['certifications'] ?? '',
            'founded_year' => $_POST['founded_year'] ?? '',
            'production_type' => $_POST['production_type'] ?? '',
            'production_capacity' => $_POST['production_capacity'] ?? '',
            'machine_count' => $_POST['machine_count'] ?? null,
            'machine_types' => $_POST['machine_types'] ?? '',
            'main_materials' => $_POST['main_materials'] ?? '',
            'process_technologies' => $_POST['process_technologies'] ?? '',
            'ppm_target' => $_POST['ppm_target'] ?? '',
            'otd_rate' => $_POST['otd_rate'] ?? '',
            'fta_rate' => $_POST['fta_rate'] ?? '',
            'scrap_rate' => $_POST['scrap_rate'] ?? '',
            'traceability_system' => $_POST['traceability_system'] ?? '',
            'logistics_system' => $_POST['logistics_system'] ?? '',
            'rd_budget_percent' => $_POST['rd_budget_percent'] ?? '',
            'current_erp' => $_POST['current_erp'] ?? '',
            'consent_contact' => $consentContact === 'yes' ? 1 : 0,
            'consent_share_industry' => $consentShare === 'yes' ? 1 : 0,
        ];

        $leadId = \App\Models\Lead::create($data);

        // Save custom field values
        if (isset($_POST['custom_fields']) && is_array($_POST['custom_fields'])) {
            \App\Models\LeadCustomField::saveValues($leadId, $_POST['custom_fields']);
        }

        // Create a pending report record for admin validation.
        // Aucun PDF n'est généré ici : seul l'administrateur génère,
        // signe et publie le rapport certifié depuis son espace.
        \App\Models\Report::create([
            'assessment_id' => $assessmentId,
            'lead_id' => $leadId,
            'status' => 'certification_requested',
        ]);

        // Notifier l'administrateur du nouveau lead
        $leadName = ($currentUser['firstname'] ?? '') . ' ' . ($currentUser['lastname'] ?? '');
        $leadEmail = $currentUser['email'] ?? '';
        $leadPhone = $currentUser['phone'] ?? '';
        $leadCompany = $_POST['company'] ?? '';
        $adminLeadBody = Mailer::adminNewLeadTemplate($leadName, $leadCompany, $leadEmail, $leadPhone, $assessmentId);
        Mailer::notifyAdmin('Nouveau lead - ' . $leadCompany, $adminLeadBody);

        $_SESSION['lead_id'] = $leadId;
        $_SESSION['success'] = 'Votre demande a été transmise à l\'administrateur.';

        redirect('/assessment/' . $assessmentId . '/results');
    }

    public function results(array $params): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($params['id'] ?? 0);
        $assessment = Assessment::find($assessmentId);
        if (!$assessment || $assessment['status'] !== 'completed') { redirect('/'); return; }

        $analysis = $this->scoringService->analyzeAssessment($assessmentId);
        $recommendations = (new \App\Services\RecommendationService())->generate($assessmentId);
        $report = \App\Models\Report::findByAssessment($assessmentId);

        view('assessment.results', compact('assessment', 'analysis', 'recommendations', 'report'));
    }

    /**
     * Rapport AQMI final complet — généré automatiquement à partir
     * des données réelles de l'évaluation sélectionnée.
     * Accessible dès que l'évaluation est terminée (statut 'completed').
     */
    public function finalReport(array $params): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($params['id'] ?? 0);
        $assessment = Assessment::find($assessmentId);
        if (!$assessment || $assessment['status'] !== 'completed') { redirect('/'); return; }

        $reportService = new \App\Services\AqmiReportService();
        $reportData = $reportService->build($assessmentId);
        if (!$reportData) { redirect('/assessment/' . $assessmentId . '/results'); return; }

        view('reportstudio.final_report', ['reportData' => $reportData, 'assessmentId' => $assessmentId]);
    }

    public function requestReport(array $params): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($params['id'] ?? 0);
        $assessment = Assessment::find($assessmentId);
        if (!$assessment || $assessment['status'] !== 'completed') { redirect('/'); return; }

        $lead = Lead::findByAssessment($assessmentId);
        if (!$lead) { redirect('/assessment/' . $assessmentId . '/results'); return; }

        $report = \App\Models\Report::findByAssessment($assessmentId);
        if ($report) {
            \App\Models\Report::updateStatus($report['id'], 'certification_requested');
        }

        $leadName = ($lead['firstname'] ?? '') . ' ' . ($lead['lastname'] ?? '');
        $company = $lead['company'] ?? 'Entreprise';
        $adminUrl = rtrim((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), '/') . '/admin/reports';

        try {
            $emailService = new EmailService();
            $emailService->sendAdminReportRequest($leadName, $company, $assessmentId, $adminUrl);
            $_SESSION['success'] = 'Votre demande de rapport a été envoyée. Un administrateur validera votre rapport sous peu.';
        } catch (\Exception $e) {
            $_SESSION['success'] = 'Votre demande a été enregistrée. Un administrateur traitera votre rapport sous peu.';
        }

        redirect('/assessment/' . $assessmentId . '/results');
    }

    public function cancel(array $params): void
    {
        Auth::requireAuth();
        $assessmentId = (int)($params['id'] ?? 0);
        $assessment = Assessment::find($assessmentId);
        if (!$assessment || $assessment['user_id'] != Auth::id()) {
            $_SESSION['error'] = 'Évaluation introuvable.';
            redirect('/user/dashboard');
            return;
        }

        Assessment::delete($assessmentId);
        $_SESSION['success'] = 'Évaluation supprimée avec succès.';
        redirect('/user/dashboard');
    }

    private static function getActivityOptions(string $userActivity): array
    {
        $distinct = Question::getDistinctActivityTypes();
        $values = array_filter(array_unique(array_merge(
            array_column($distinct, 'activity_type'),
            $userActivity !== '' ? [$userActivity] : []
        )), fn($v) => $v !== '' && $v !== null);

        $labels = [
            'fabricant'    => 'Fabricant de pièces',
            'sous-traitant' => 'Sous-traitant',
            'distributeur'  => 'Distributeur',
            'importateur'   => 'Importateur',
            'equipementier'  => 'Équipementier',
            'prestation'     => 'Prestation de services',
        ];

        $options = [];
        foreach ($values as $v) {
            $options[$v] = $labels[$v] ?? ucfirst($v);
        }
        return $options;
    }

    }