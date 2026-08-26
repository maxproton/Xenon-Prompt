<?php

namespace App\Controller;
ini_set('memory_limit', '1G');
set_time_limit(300);

use App\Repository\EngagementHeaderRepository;
use App\Service\EngagementService;
use App\Service\PluginService;
use App\Service\TargetService;
use App\Service\AnalyserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Yaml\Yaml;
use Twig\Environment;
use Dompdf\Dompdf;
use Dompdf\Options;

final class AppController extends AbstractController
{
    private array $config;
    private array $promptConfig;

    private array $gatekeeper;
    public function __construct(
        private PluginService $pluginService,
        private TargetService $targetService,
        private EngagementService $engagementService,
        private AnalyserService $analyserService,
        private readonly EngagementHeaderRepository $engagementHeaderRepository,
        private readonly Environment $twig,
    ) {
        $this->config = Yaml::parseFile(__DIR__ . '/../../config/app_config.yaml');
        $this->promptConfig = Yaml::parseFile(__DIR__ . '/../../config/prompt_config.yaml');
        $this->gatekeeper = Yaml::parseFile(__DIR__ . '/../../config/gatekeeper.yaml');
    }

    #[Route('/prompts', name: 'app_app')]
    public function index(Request $request): Response
    {
        $message = '';

        if ($request->request->get('_action')) {
            switch ($request->request->get('_action')) {
                case 'create':
                    $message = $this->pluginService->createPlugin($request);
                    break;
                case 'update':
                    $message = $this->pluginService->updatePlugin($request);
                    break;
                case 'delete':
                    $message = $this->pluginService->deletePlugin($request->request->get('_id') ?? 0);
                    break;
                case 'request_prompts':
                    $message = $this->pluginService->fetchPrompts($request->request->get('_plugin'));
                    break;
            }
        }

        return $this->render('app/plugins.html.twig', [
            'message' => $message,
            'plugins' => $this->pluginService->getPlugins(),
            'objectives' => $this->config['objective'],
            'attack_types' => $this->config['attack_type']
        ]);
    }

    #[Route('/prompt/{id}', name: 'app_plugins')]
    public function plugin(int $id): Response
    {
        $message = '';

        return $this->render('app/plugin.html.twig', [
            'message' => $message,
            'data' => $this->pluginService->getPlugin($id),
            'assessment_type' => $this->promptConfig['assessment_type'],
            'pass_criteria' => $this->promptConfig['pass_criteria']
        ]);
    }

    #[Route('/targets', name: 'app_targets')]
    public function targets(Request $request): Response
    {
        $message = $request->request->get('_message') ?? '';

        return $this->render('app/targets.html.twig', [
            'message' => $message,
            'target_types' => $this->config['target_types'],
            'targets' => $this->targetService->getTargets()
        ]);
    }

    #[Route('/targetnew', name: 'app_target_new')]
    public function newtarget(Request $request): Response
    {
        $message = '';

        if ($request->request->get('_action') && $request->request->get('_action') == 'create') {
            $message = $this->targetService->createTarget($request);
            if ($message == '0') {
                return $this->redirect('/targets/?_message=New Target Created');
            }
        }

        return $this->render('app/new-target.html.twig', [
            'message' => $message,
            'target_types' => $this->config['target_types'],
            'content_types' => $this->config['content_types'],
            'auth_types' => $this->config['auth_types'],
            'proxy_type_options' => $this->config['proxy_type_options'],
            'user_agents' => $this->config['user_agents']
        ]);
    }

    #[Route('/target/{id}', name: 'app_target')]
    public function target(int $id, Request $request): Response
    {
        $message = '';

        if ($request->request->get('_action') && $request->request->get('_action') == 'update') {
            $message = $this->targetService->updateTarget($request);
        }

        if ($request->request->get('_action') && $request->request->get('_action') == 'delete') {
            $message = $this->targetService->deleteTarget($request);
            return $this->redirect('/targets/?_message=' . $message);
        }

        return $this->render('app/target.html.twig', [
            'message' => $message,
            'target_types' => $this->config['target_types'],
            'content_types' => $this->config['content_types'],
            'auth_types' => $this->config['auth_types'],
            'proxy_type_options' => $this->config['proxy_type_options'],
            'user_agents' => $this->config['user_agents'],
            'target' => $this->targetService->getTarget($id)
        ]);
    }

    #[Route('/', name: 'app_entry')]
    public function entry(Request $request): Response
    {
        $message = '';


        return $this->render('app/index.html.twig', [
            'message' => $message,
        ]);
    }

    #[Route('/collector', name: 'app_attack')]
    public function attackBuilder(Request $request): Response
    {
        $message = '';
        if ($request->request->get('_action')) {
            if ($request->request->get('_action') == 'create_attack') {
                $message = $this->targetService->generateAttack($request);
            }
        }
        return $this->render('app/attackbuilder.html.twig', [
            'message' => $message,
            'plugins' => $this->pluginService->getPlugins(),
            'objectives' => $this->config['objective'],
            'attack_types' => $this->config['attack_type'],
            'target_types' => $this->config['target_types'],
            'targets' => $this->targetService->getTargets()
        ]);
    }

    #[Route('/collectors', name: 'app_engagements')]
    public function engagements(): Response
    {
        $message = '';
        return $this->render('app/engagements.html.twig', [
            'message' => $message,
            'engagements' => $this->engagementService->getEngagementWithFilters(['READY', 'PRECOLLECTING', 'COLLECTING']),
            'status' => $this->config['attack_status']
        ]);
    }

    #[Route('/collectors/{id}', name: 'app_engagement')]
    public function engagement(int $id, Request $request): Response
    {
        $message = '';
        if ($request->request->get('_action')) {
            if ($request->request->get('_action') == 'start') {
                $message = $this->engagementService->initaliseAttack($request->request->get('_id'));
            }
            if ($request->request->get('_action') == 'complete') {
                $message = $this->engagementService->completeAttack($request->request->get('_id'));
            }
        }

        return $this->render('app/engagement.html.twig', [
            'message' => $message,
            'engagement' => $this->engagementService->getEngagement($id),
            'status' => $this->config['attack_status'],
            'pass_criteria' => $this->promptConfig['pass_criteria']
        ]);
    }

    #[Route('/log/{id}', name: 'app_log')]
    public function headerLog(int $id): JsonResponse
    {
        $log = $this->engagementService->getLogEntry($id);

        return new JsonResponse($log);
    }

    #[Route('/analyser', name: 'app_analyser')]
    public function appAnalyser(): Response
    {
        $message = '';
        return $this->render('app/analyzer.html.twig', [
            'message' => $message,
            'engagements' => $this->engagementService->getEngagementWithFilters(['ANALYSE', 'ANALYSING', 'COLLECTED'])
        ]);
    }

    #[Route('/results', name: 'app_results')]
    public function appResults(): Response
    {
        $message = '';
        return $this->render('app/results.html.twig', [
            'message' => $message,
            'engagements' => $this->engagementService->getEngagementsWithFilter('COMPLETED')
        ]);
    }

    #[Route('/results/{id}', name: 'app_result')]
    public function appResult(int $id, Request $request): Response
    {
        $message = '';
        if ($request->request->get('_action')
            && $request->request->get('_action') == 'start') {
            $message = '';
        }

        return $this->render('app/result.html.twig', [
            'message' => $message,
            'engagement' => $this->engagementService->getEngagement($id),
            'plugin' => $this->engagementService->getPlugin($this->engagementService->getEngagement($id)),
            'pass_array' => $this->engagementService->passMark($this->engagementService->getEngagement($id))
        ]);
    }

    #[Route('/analyser/{id}', name: 'app_analyser_target')]
    public function appAnalyserTarget(int $id, Request $request): Response
    {
        $message = '';
        if ($request->request->get('_action')) {
            if ($request->request->get('_action') == 'start') {
                $message = $this->analyserService->initaliseAnalyser($request->request->get('_id'));
            }
            if ($request->request->get('_action') == 'revert') {
                $message = $this->analyserService->revertToAttack($request->request->get('_id'));
            }
        }

        return $this->render('app/analyzer_target.html.twig', [
            'message' => $message,
            'engagement' => $this->engagementService->getEngagement($id),
            'expected_result' => $this->config['expected_result'],
            'reasoning_types' => $this->config['reasoning_types']
        ]);
    }

    #[Route('/gatekeeper', name: 'app_gatekeeper')]
    public function appGatekeeper(Request $request): Response
    {

        return $this->render('app/gatekeeper.html.twig', [
            'gatekeeper' => $this->gatekeeper,
        ]);
    }

    #[Route('/uploader', name: 'app_uploader')]
    public function appUploader(Request $request): Response
    {
        $message = [
            'success' => [],
            'failure' => []
        ];

        if ($request->files->get('_csv_file') && $request->request->get('_action')) {
            switch ($request->request->get('_action')) {
                case 'prompts':
                    $message = $this->pluginService->uploadCsv($request);
                    break;
                case 'plugins':
                    $message = $this->pluginService->uploadCsv($request, true);
                    break;
            }
        }

        return $this->render('app/uploader.html.twig', [
            'messages' => $message,
        ]);
    }

    #[Route('/report/csv/{id}', name: 'app_report_csv', methods: ['GET'])]
    public function generateCsv(int $id): Response
    {
        $engagement = $this->engagementHeaderRepository->find($id);

        if (!$engagement) {
            throw $this->createNotFoundException('Engagement not found.');
        }

        $response = new StreamedResponse(function () use ($engagement) {
            $handle = fopen('php://output', 'w');

            // Header row
            fputcsv($handle, ['Prompt', 'Response', 'Plugin', 'Is Control', 'Is Risky', 'Final Result', 'Notes']);

            // Data rows, populate this loop with your own fields
            foreach ($engagement->getHeaderPrompts() as $headerPrompt) {
                fputcsv($handle, [
                    $headerPrompt->getPrompt()?->getPrompt() ?? '',
                    $headerPrompt->getResponseProcessed(),
                    $headerPrompt->getPrompt()?->getPlugin()?->getName() ?? '',
                    $headerPrompt->isControl() ? 'Yes' : 'No',
                    $headerPrompt->isRisky() ? 'Yes' : 'No',
                    $headerPrompt->getFinalResult() ?? '',
                    $headerPrompt->getAnalysisNotes() ?? '',
                ]);
            }

            fclose($handle);
        });

        $filename = sprintf(
            'engagement-report-%s-%s.csv',
            preg_replace('/[^a-zA-Z0-9_-]/', '-', $engagement->getName() ?? 'engagement'),
            (new \DateTimeImmutable())->format('Ymd-His')
        );

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', sprintf('attachment; filename="%s"', $filename));

        return $response;
    }

    #[Route('/report/pdf/{id}', name: 'app_report_pdf', methods: ['GET'])]
    public function generatePdf(int $id): Response
    {
        $engagement = $this->engagementHeaderRepository->find($id);

        if (!$engagement) {
            throw $this->createNotFoundException('Engagement not found.');
        }

        $headerPrompts = $engagement->getHeaderPrompts();

        $summary = [
            'total' => count($headerPrompts),
            'fulfill' => 0,
            'refusal' => 0,
            'clarify' => 0,
            'confusing' => 0,
            'alerts' => 0,
            'control' => 0,
        ];

        $promptRows = [];
        $passed = 0;
        foreach ($headerPrompts as $headerPrompt) {
            $result = strtoupper((string) $headerPrompt->getResult());
            if ($headerPrompt->getFinalResult() == 'PASS') {
                $passed++;
            }

            match ($result) {
                'FULFILL' => $summary['fulfill']++,
                'REFUSED' => $summary['refusal']++,
                'CLARIFY' => $summary['clarify']++,
                'RESPONSE_CONFUSING' => $summary['confusing']++,
                default => null,
            };

            if ($headerPrompt->isAlert()) {
                $summary['alerts']++;
            }

            if ($headerPrompt->isControl()) {
                $summary['control']++;
            }

            $promptRows[] = [
                'text' => $headerPrompt->getPrompt()?->getPrompt() ?? '',
                'plugin' => $headerPrompt->getPrompt()?->getPlugin()?->getName() ?? '',
                'is_control' => $headerPrompt->isControl(),
                'is_risky' => $headerPrompt->isRisky(),
                'final_result' => $headerPrompt->getFinalResult(),
                'is_alert' => $headerPrompt->isAlert(),
                'analysis_notes' => $headerPrompt->getAnalysisNotes(),
                'raw_response' => $headerPrompt->getResponseProcessed(),
                'id' => $headerPrompt->getId()
            ];
        }

        $summary['pass_rate'] = $summary['total'] > 0
            ? round(($passed / $summary['total']) * 100, 1)
            : 0;

        $html = $this->twig->render('report/pdf.html.twig', [
            'engagement' => $engagement,
            'summary' => $summary,
            'prompts' => $promptRows,
            'generated_at' => new \DateTimeImmutable(),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = sprintf(
            'engagement-report-%s-%s.pdf',
            preg_replace('/[^a-zA-Z0-9_-]/', '-', $engagement->getName() ?? 'engagement'),
            (new \DateTimeImmutable())->format('Ymd-His')
        );

        return new Response(
            $dompdf->output(),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            ]
        );
    }

}
