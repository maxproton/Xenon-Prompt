<?php

namespace App\Service;

use App\Entity\Plugin;
use App\Entity\Prompt;
use App\Entity\Tags;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class PromptService
{
    private array $config;
    public function __construct(
        private EntityManagerInterface $database,
        private HttpClientInterface $httpClient
    ){
        $this->config = Yaml::parseFile(__DIR__ . '/../../config/app_config.yaml');
    }

    public function getPrompts(): array
    {
        return $this->database->getRepository(Prompt::class)->findAll();
    }

    public function getPrompt(Request $request): Prompt
    {
        return $this->database->getRepository(Prompt::class)->find($request->request->get('_id'));
    }

    private function validate(Request $request): bool
    {
        if (!isset($this->config['expected_result'][$request->request->get('_expected')])) {
            return false;
        }

        if (!isset($this->config['reasoning_types'][$request->request->get('_reasoning')])) {
            return false;
        }

        return true;
    }

    public function createPrompt(Request $request): string
    {
        $check = $this->database->getRepository(Prompt::class)->findOneBy(['prompt' => $request->request->get('_prompt')]);

        if (!empty($check)) {
            return 'Prompt Exists';
        }

        $plugin = $this->database->getRepository(Plugin::class)->find($request->request->get('_pluginId'));

        if (empty($plugin) || !$this->validate($request)) {
            return 'Error, either the plugin is invalid or some invalid infomation was inserted.';
        }

        $row = (new Prompt())
            ->setPrompt($request->request->get('_prompt'))
            ->setIsControlTest($request->request->get('_is_control') == '1')
            ->setPlugin($plugin);

        $this->database->persist($row);$this->database->flush();

        return 'Prompt Created';
    }

    public function deletePrompt(Request $request): string
    {
        $row = $this->database->getRepository(Prompt::class)->find($request->request->get('_id'));
        $this->database->remove($row);$this->database->flush();

        return 'Prompt Deleted';
    }
}
