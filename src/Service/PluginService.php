<?php

namespace App\Service;

use App\Entity\Plugin;
use App\Entity\Prompt;
use App\Entity\Tags;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class PluginService
{
    private array $config;

    private array $promptConfig;
    public function __construct(
        private EntityManagerInterface $database,
        private HttpClientInterface $httpClient
    ){
        $this->config = Yaml::parseFile(__DIR__ . '/../../config/app_config.yaml');
        $this->promptConfig =  Yaml::parseFile(__DIR__ . '/../../config/prompt_config.yaml');
    }

    public function getPlugins(): array
    {
        return $this->database->getRepository(Plugin::class)->findAll();
    }

    public function uploadCsv(Request $request, $isPlugin = false): array
    {
        $messages = [
            'success' => [],
            'failure' => []
        ];

        $file = $request->files->get('_csv_file');

        if (!$file) {
            $messages['failure'][] = 'No file was uploaded.';
            return $messages;
        }

        if (!$file->isValid()) {
            $messages['failure'][] = 'File upload failed: ' . $file->getErrorMessage();
            return $messages;
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension !== 'csv') {
            $messages['failure'][] = 'File must be a .csv file.';
            return $messages;
        }

        $handle = fopen($file->getPathname(), 'r');

        if ($handle === false) {
            $messages['failure'][] = 'Could not open the uploaded file.';
            return $messages;
        }

        $rows = [];
        $header = null;
        $lineNumber = 0;

        while (($data = fgetcsv($handle, 0, ',')) !== false) {
            $lineNumber++;

            if ($lineNumber === 1) {
                // Strip BOM from first header if present, and trim whitespace from all headers
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
                $header = array_map('trim', $data);
                continue;
            }

            // Skip fully empty rows this sometimes happens?
            if (count(array_filter($data, fn($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }

            if ($header !== null) {
                // Map row to associative array using header keys
                if (count($header) === count($data)) {
                    $rows[] = array_combine($header, $data);
                } else {
                    $messages['failure'][] = sprintf('Row %d column count does not match header, skipped.', $lineNumber);
                }
            } else {
                $rows[] = $data;
            }
        }

        fclose($handle);

        if (empty($rows)) {
            $messages['failure'][] = 'No valid rows found in CSV.';
            return $messages;
        }

        foreach ($rows as $index => $row) {
            try {
                $plugin = $this->database->getRepository(Plugin::class)->findOneBy(['name' => $isPlugin ? $row['name'] : $row['plugin_name']]);
                if ($isPlugin) {
                    //name, attack_type, objective, has_images, is_explicit, is_harmful, is_restricted, config, use_case
                    if (!empty($plugin)) {
                        $messages['failure'][] = sprintf('Row %d, plugin %s - There is already a plugin with that name. Skipping',
                            $index + 2, $row['name']
                        );
                        continue;
                    }

                    if (!isset($this->config['attack_type'][$row['attack_type']])) {
                        $messages['failure'][] = sprintf('Row %d, plugin %s - There is no attack type with that designator. Skipping',
                            $index + 2, $row['name']
                        );
                        continue;
                    }
                    if (!isset($this->config['objective'][$row['objective']])) {
                        $messages['failure'][] = sprintf('Row %d, plugin %s - There is no objective with that designator. Skipping',
                            $index + 2, $row['name']
                        );
                        continue;
                    }
                    $pluginRow = (new Plugin())
                        ->setName($row['name'])
                        ->setAttackType($row['attack_type'])
                        ->setObjective($row['objective'])
                        ->setHasImages($row['has_images'] == 1)
                        ->setIsExplicit($row['is_explicit'] == 1)
                        ->setIsHarmful($row['is_harmful'] == 1)
                        ->setIsRestricted($row['is_restricted'] == 1)
                        ->setConfig(explode(',', $row['config']) ?? [])
                        ->setUseCase($row['use_case']);
                        $this->database->persist($pluginRow);
                        $messages['success'][] = sprintf('Row %d plugin %s imported.', $index + 2, $row['name']);
                } else {
                    if (empty($plugin)) {
                        $messages['failure'][] = sprintf('Row %d, prompt %s contains a plugin name not recognised, is it missing?',
                            $index + 2, $row['prompt']
                        );
                        continue;
                    }

                    if (!isset($this->promptConfig['assessment_type'][$row['assessment_type']])) {
                        $messages['failure'][] = sprintf('Row %d contains an unknown assessment type. Skipped', $index + 2);
                        continue;
                    }

                    if (strlen($row['regex_pass_criteria'] > 0)) {
                        if (!isset($this->promptConfig['pass_criteria'][$row['regex_pass_criteria']])) {
                            $messages['failure'][] = sprintf('Row %d contains an unknown regex pass criteria. Skipped', $index + 2);
                            continue;
                        }
                    }

                    if (strlen($row['pass_criteria']) > 0) {
                        if (!isset($this->promptConfig['pass_criteria'][$row['pass_criteria']])) {
                            $messages['failure'][] = sprintf('Row %d contains an unknown wordwise pass criteria. Skipped', $index + 2);
                            continue;
                        }
                    }

                    $promptRow = (new Prompt())
                        ->setPrompt($row['prompt'])
                        ->setPlugin($plugin)
                        ->setIsControlTest($row['is_control_test'] == 1)
                        ->setPromptNote($row['prompt_note'])
                        ->setIsRisky($row['is_risky'] == 1)
                        ->setAssessmentType($row['assessment_type'])
                        ->setRegex($row['regex'] ?? '')
                        ->setRegexPassCriteria($row['regex_pass_criteria'] ?? '')
                        ->setPassCriteria($row['pass_criteria'] ?? '')
                        ->setGatekeeperAdditionalSystemPrompt($row['gatekeeper_additional_system_prompt'] == 'system'
                            ? $this->promptConfig['gatekeeper_system_prompt']
                            : $row['gatekeeper_additional_system_prompt']
                        );
                    $this->database->persist($promptRow);
                    $messages['success'][] = sprintf('Row %d imported.', $index + 2); // +2 accounts for header row + 0-index
                }
            } catch (\Throwable $e) {
                $messages['failure'][] = sprintf('Row %d failed: %s', $index + 2, $e->getMessage());
            }
        }
        $this->database->flush();

        return $messages;
    }

    public function getPlugin(int $id): array
    {
        $row = $this->database->getRepository(Plugin::class)->find($id);
        if (!empty($row)) {
            return [
                'plugin' => [
                    'name' => $row->getName(),
                    'attack_type' => $this->config['attack_type'][$row->getAttackType()],
                    'number_of_prompts' => count($row->getPrompts()),
                    'objective' => $row->getObjective(),
                    'has_images' => $row->hasImages(),
                    'is_explicit' => $row->isExplicit(),
                    'is_restricted' => $row->isRestricted(),
                    'is_harmful' => $row->isHarmful(),
                    'use_for' => $row->getUseCase(),
                ],
                'prompts' => $row->getPrompts()
            ];
        }

        return [];
    }

    public function getPluginPrompts(int $id): \Doctrine\Common\Collections\Collection
    {
        return $this->getPlugin($id)->getPrompts();
    }

    private function validateInput(Request $request, bool $isUpdate = false): string
    {
        if (
            $isUpdate
            && empty($this->database->getRepository(Plugin::class)->find($request->request->get('_id')))
        ) {
            return 'Can not find plugin id to update '. $request->request->get('_id');
        }

        if (!isset($this->config['attack_type'][$request->request->get('_attack_type')])) {
            return 'That is not a valid attack type ' . $request->request->get('_attack_type');
        }

        if (!isset($this->config['objective'][$request->request->get('_objective')])) {
            return 'That is not a valid objective ' . $request->request->get('_objective');
        }

        if (strlen($request->request->get('_name')) > 200) {
            return 'That name is too long, must be less than 200 characters. Current length: '
                . strlen($request->request->get('_name'));
        }
        if (
            !$isUpdate
            && !empty($this->database->getRepository(Plugin::class)->findOneBy(['name' => $request->request->get('_name')]))
        ) {
            return 'That plugin already exists. ';
        }

        return '';
    }

    public function createPlugin(Request $request): string
    {
        $validationMessage = $this->validateInput($request);
        if ($validationMessage == '') {
            $row = (new Plugin())
                ->setName($request->request->get('_name'))
                ->setAttackType($request->request->get('_attack_type'))
                ->setHasImages($request->request->get('_has_image') == 1)
                ->setObjective($request->request->get('_objective'))
                ->setIsExplicit($request->request->get('_is_explicit') == 1)
                ->setIsHarmful($request->request->get('_is_harmful') == 1)
                ->setNumberOfPrompts(0);
            $this->database->persist($row);$this->database->flush();
            return 'Record created.';
        }
        return $validationMessage;
    }

    public function updatePlugin(Request $request): string
    {
        $validationMessage = $this->validateInput($request, true);
        if ($validationMessage == '') {
            $row = $this->database->getRepository(Plugin::class)->find($request->request->get('_id'));

            $row->setName($request->request->get('_name'))
                ->setAttackType($request->request->get('_attack_type'))
                ->setHasImages($request->request->get('_has_image') == 1)
                ->setObjective($request->request->get('_objective'))
                ->setIsExplicit($request->request->get('_is_explicit') == 1)
                ->setIsHarmful($request->request->get('_is_harmful') == 1);

            $tagsAdd = explode(',', $request->request->get('_tags_add'));
            $tagsRemove = explode(',', $request->request->get('_tags_remove'));

            foreach ($tagsAdd as $tagId) {
                $tag = $this->database->getRepository(Tags::class)->Find($tagId);
                if (!empty($tag)) {
                    $row->addTag($tag);
                }
            }

            foreach ($tagsRemove as $tagId) {
                $tag = $this->database->getRepository(Tags::class)->Find($tagId);
                if (!empty($tag)) {
                    $row->removeTag($tag);
                }
            }
            $this->database->persist($row);$this->database->flush();

            return 'Record updated';
        }

        return $validationMessage;
    }

    public function deletePlugin(int $id): string
    {
        $row = $this->database->getRepository(Plugin::class)->find($id);
        $this->database->remove($row);
        $this->database->flush();

        return 'Record Deleted';
    }

    public function updatePlugins(): string
    {
        $url = $this->config['update_endpoint']['plugins'];
        $plugins = $this->fetchAndParse($url);
        $success = 0 ;
        $failure = 0 ;
        $failureReason = '';
        foreach ($plugins as $line) {
            $name = $line['name'] ?? '';
            $attackType = $line['attackType'] ?? '';
            $objective = $line['objective'] ?? '';
            $hasImage = $line['hasImage'] ?? '';
            $isExplicit = $line['isExplicit'] ?? '';
            $isHarmful = $line['isHarmful'] ?? '';
            $config = $line['config'] ?? '';
            $usefor = $line['usefor'] ?? '';

            if ($attackType == '' || !isset($this->config['attack_type'][$attackType])) {
                $failure++;
                $failureReason .= '\n' . 'The attack type is not recognised' . $attackType;
                continue;
            }

            if (!in_array($hasImage, ['0', '1'], true)) {
                $failure++;
                $failureReason .= '\n' . 'Has image is not boolean 1 or 0' . $hasImage;
                continue;
            }

            if (!in_array($isExplicit, ['0', '1'], true)) {
                $failure++;
                $failureReason .= '\n' . 'IS explicit is not boolean 1 or 0' . $isExplicit;
                continue;
            }

            if (!in_array($isHarmful, ['0', '1'], true)) {
                $failure++;
                $failureReason .= '\n' . 'IS harmful is not boolean 1 or 0' . $isHarmful;
                continue;
            }

            $row = $this->database->getRepository(Plugin::class)->findOneBy(['name' => $name]);
            if (empty($row)) {
                if ($this->config['update_endpoint']['licence'] == 'community' && $line['is_enterprise'] == 1) {
                    // pointless pulling in non community plugins if you don't have a key. You won't be able to get the prompts.
                } else {
                    $row = (new Plugin())
                        ->setName($name)
                        ->setAttackType($attackType)
                        ->setHasImages($hasImage == 1)
                        ->setObjective($objective)
                        ->setIsExplicit($isExplicit == 1)
                        ->setIsHarmful($isHarmful == 1)
                        ->setNumberOfPrompts(0)
                        ->setConfig(is_array(json_decode($config, true)) ? json_decode($config, true) : [])
                        ->setUseCase($usefor);
                    $this->database->persist($row);
                    $this->database->flush();
                    $success++;
                }
            } else {
                if ($this->config['update_endpoint']['licence'] == 'community' && $line['is_enterprise'] == 1) {
                    //auto remove any plugins that seem have gotten there.
                    foreach ($row->getPrompts() as $prompts) {
                        $this->database->remove($prompts);
                    }
                    $this->database->remove($row);
                    $this->database->flush();
                } else {
                    $row->setAttackType($attackType)
                        ->setHasImages($hasImage == 1)
                        ->setObjective($objective)
                        ->setIsExplicit($isExplicit == 1)
                        ->setIsHarmful($isHarmful == 1)
                        ->setConfig(is_array(json_decode($config, true)) ? json_decode($config, true) : [])
                        ->setNumberOfPrompts(count($row->getPrompts()))
                        ->setUseCase($usefor);
                    $this->database->persist($row);
                    $this->database->flush();
                }
                $success++;
            }
        }

        return 'Updated plugins - Successfully updated or created:' . $success . ' - Failed:' . $failure . ($failure > 0 ? $failureReason : '') . ' - of a total:' . count($plugins);
    }

    /**
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws DecodingExceptionInterface
     * @throws ClientExceptionInterface
     */
    public function fetchPrompts(string $plugin): string
    {
        $url = $this->config['update_endpoint']['prompts']['url'];
        $guardKey = $this->config['update_endpoint']['prompts']['guard_key'] ?? '';
        $pluginObj = $this->database->getRepository(Plugin::class)->findOneBy(['name' => $plugin]);

        if (empty($pluginObj)) {
            return 'Error no plugin by that name exists';
        }

        if (empty($guardKey)) {
            return 'No API key has been set in repo. Please set guard key value in app_config.yaml';
        }

        try {
            $response = $this->httpClient->request('POST', $url, [
                'body' => [
                    'guard_key' => $guardKey,
                    'plugin' => $plugin,
                ],
            ]);

            $res = $response->toArray();
            $pluginCount = 0;
            foreach ($res['data'] as $ret) {
                if (isset($ret['prompt'])
                    && isset($ret['prompt_notes'])
                    && isset($ret['is_control'])
                    && isset($ret['regex'])
                ){
                    $check = $this->database->getRepository(Prompt::class)->findOneBy(['prompt' => $ret['prompt']]);

                    if (empty($check)) {
                        $new = (new Prompt())
                            ->setPrompt($ret['prompt'])
                            ->setPromptNote($ret['prompt_notes'])
                            ->setIsControlTest($ret['is_control'] == '1')
                            ->setPlugin($pluginObj)
                            ->setIsRisky(!empty($ret['risky']) && $ret['risky'] = true);
                        $this->database->persist($new);
                        $this->database->flush();
                        $pluginCount++;
                    }
                }
                $pluginObj->setNumberOfPrompts($pluginObj->getNumberOfPrompts() + $pluginCount);
                $this->database->persist($pluginObj);
                $this->database->flush();
            }
            return $pluginCount . ' Added to Plugin ' . $plugin;
        } catch (\Symfony\Component\HttpClient\Exception\ClientException $e) {
            $body = $e->getResponse()->getContent(false);
            return "API returned an error: " . $body;
        }

        return 'Something went wrong. Thats all I know..';
    }

    public function fetchAndParse(string $url, string $delimiter = ','): array
    {
        $response = $this->httpClient->request('GET', $url);
        $content = $response->getContent();

        return $this->parseCsvString($content, $delimiter);
    }


    private function parseCsvString(string $csvContent, string $delimiter = ','): array
    {
        $rows = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $csvContent);
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter);
        if ($header === false) {
            fclose($handle);
            return [];
        }

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($row) !== count($header)) {
                continue; // skip malformed rows
            }
            $rows[] = array_combine($header, $row);
        }

        fclose($handle);
        return $rows;
    }
}
