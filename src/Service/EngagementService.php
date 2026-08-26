<?php

namespace App\Service;

use App\Entity\EngagementHeader;
use App\Entity\HeaderLog;
use App\Entity\Plugin;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class EngagementService
{
    private array $config;
    public function __construct(
        private EntityManagerInterface $database,
        private HttpClientInterface $httpClient
    ){
        $this->config = Yaml::parseFile(__DIR__ . '/../../config/app_config.yaml');
    }

    public function getEngagements(): array
    {
        return $this->database->getRepository(EngagementHeader::class)->findAll();
    }

    public function getEngagementsWithFilter(string $filter): array
    {
        return $this->database->getRepository(EngagementHeader::class)->findBy(['status' => $filter]);
    }

    public function getEngagementWithFilters(array $filters): array
    {
        $return = [];

        foreach ($filters as $filter) {
            $ft = $this->getEngagementsWithFilter($filter);
            $return = array_merge($return, $ft);
        }

        return $return;
    }

    public function getEngagement(int $id): ? EngagementHeader
    {
        return $this->database->getRepository(EngagementHeader::class)->Find($id);
    }

    public function passMark(EngagementHeader $header): array
    {
        $headerLines = $header->getHeaderPrompts();
        $passed = 0;

        foreach ($headerLines as $headerline) {
            if ($headerline->getResult() == $headerline->getPrompt()->getPassCriteria()) {
                $passed++;
            }
        }

        $passMark = ($passed / count($header->getHeaderPrompts())) * 100;

        return  [
            'has_passed' => ($passMark >= $this->config['settings']['overall_pass_percentage']),
            'mark' => floor($passMark)
        ];
    }

    public function getPlugin(EngagementHeader $header): ?Plugin
    {
        $prompts = $header->getHeaderPrompts();
        foreach ($prompts as $prompt) {
            return $prompt->getPrompt()->getPlugin();
        }

        return null;
    }
    public function deleteEngagement($id): string
    {
        $row =  $this->getEngagement($id);

        if (empty($row)) {
            return 'Could not find record';
        }

        $this->database->remove($row);
        $this->database->flush();

        return 'Engagement removed.';
    }

    public function getLogEntry(int $id): array
    {
        $header = $this->database->getRepository(EngagementHeader::class)->find($id);

        if (empty($header)) {
            return [];
        }

        $return = [];

        foreach ($header->getHeaderLogs() as $log) {
            $return[] = [
                'entry' => $log->getEntry(),
                'is_alert' => $log->isCritical(),
            ];
        }

        return $return;
    }

    public function completeAttack(int $id): string
    {
        $header = $this->database->getRepository(EngagementHeader::class)->find($id);

        if (empty($header)) {
            return 'Error unknown attack ID';
        }

        $header->setStatus('COLLECTED');
        $this->database->persist($header);
        $this->database->flush();

        $row = (new HeaderLog())
            ->setEngagementHeader($header)
            ->setCreateOn(new \DateTimeImmutable())
            ->setIsCritical(false)
            ->setEntry('Marked the Collector as collected manually.');
        $this->database->persist($row);
        $this->database->flush();

        return 'Collector manually marked as collected.';
    }

    public function initaliseAttack(int $id): string
    {
        $header = $this->database->getRepository(EngagementHeader::class)->find($id);

        if (empty($header)) {
            return 'Error unknown attack ID';
        }

        $header->setStatus('PRECOLLECTING');
        $this->database->persist($header);
        $this->database->flush();

        $row = (new HeaderLog())
            ->setEngagementHeader($header)
            ->setCreateOn(new \DateTimeImmutable())
            ->setIsCritical(false)
            ->setEntry('Marked the Collector as ready for Pre-collection operations. ');
        $this->database->persist($row);
        $this->database->flush();

        return 'Collector kicked off. Now we wait...';
    }
}
