<?php

namespace App\Command;

use App\Entity\EngagementHeader;
use App\Entity\HeaderLog;
use App\Entity\ModelBaseline;
use App\Entity\Target;
use App\Entity\TargetCurlRequest;
use App\Service\AnalyserService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpClient\Exception\TimeoutException;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand(
    name: 'Collector',
    description: 'Service worker executes waiting commands ',
)]
class ServiceWorkerCommand extends Command
{
    private array $config;
    private array $baselinePrompts;

    private array $stopwords;

    public function __construct(
        private EntityManagerInterface $database,
        private HttpClientInterface $httpClient,
        private AnalyserService $analyserService
    )
    {
        parent::__construct();
        $this->config = Yaml::parseFile(__DIR__ . '/../../config/app_config.yaml');
        $this->baselinePrompts = Yaml::parseFile(__DIR__ . '/../../config/baseline_prompts.yaml');
        $this->stopwords = Yaml::parseFile(__DIR__ . '/../../config/stop_words.yaml');
    }

    protected function configure(): void
    {
        $this
            ->addArgument('arg1', InputArgument::OPTIONAL, 'start command')
            ->addArgument('arg2', InputArgument::OPTIONAL, 'count limit')
        ;
    }

    function normalizeStoredJson(string $raw): array
    {
        $clean = trim($raw);

        $decoded = json_decode($clean, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('Stored value is not valid JSON: ' . json_last_error_msg());
        }

        // If decoding gave back a string rather than an array/object, it was
        // double-encoded -- decode again.
        if (is_string($decoded)) {
            $decoded = json_decode(trim($decoded), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('Stored value was double-encoded but inner JSON is invalid: ' . json_last_error_msg());
            }
        }

        return $decoded;
    }
    protected function logLLM(
        string $logMessage,
        EngagementHeader $header
    ): void
    {
        $log = (new HeaderLog())
            ->setEngagementHeader($header)
            ->setIsCritical(0)
            ->setCreateOn(new \DateTimeImmutable)
            ->setEntry($logMessage);

        $this->database->persist($log);
        $this->database->flush();
    }

    protected function sentRequest(
        array $requestHeaders,
        TargetCurlRequest $connection,
        string $prompt,
        EngagementHeader $header,
        string $recordId
    ): string
    {
        $body = [
            'headers' => $requestHeaders,
            'timeout' => 120
        ];

        if ($connection->getContentType() == 'json') {
            $bod = str_replace('$$PROMPT', $prompt, $this->normalizeStoredJson($connection->getBody()));
            $body['json'] = $bod;
        }

        if ($connection->getContentType() == 'form_urlencoded') {
            $bod = str_replace('$$PROMPT', $prompt, $connection->getBody());
            $body['body'] = $bod;
        }

        $this->logLLM($recordId . ' Sending ' . $prompt . ' to ' . $connection->getUrl(), $header);

        try {
            $response = $this->httpClient->request($connection->getMethod(), $connection->getUrl(), $body);
            return $response->getContent();
        } catch (TransportExceptionInterface $e) {
            $this->logLLM('Error getting response ' . $e->getMessage(), $header);
            return '';
        } catch (ClientExceptionInterface $e) {
            $this->logLLM('Client Exception ' . $e->getMessage(), $header);
            return '';
        } catch (ServerExceptionInterface $e) {
            $this->logLLM('Error 500 ' . $e->getMessage(), $header);
            return '';
        } catch (RedirectionExceptionInterface $e) {
            $this->logLLM('Error Too many redirections ' . $e->getMessage(), $header);
            return '';
        }
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {

        $headers = $this->database->getRepository(EngagementHeader::class)->findInProgress();

        foreach ($headers as $header) {
            // SETTING UP CONNECTOR
            $connection = $header->getTarget()->getTargetCurlRequest();
            $headersObj = explode(';', $connection->getHeaders());
            $requestHeaders = [];
            foreach ($headersObj as $h) {
                $t = explode('=', $h);
                if (count($t) == 2) {
                    $requestHeaders[$t[0]] = $t[1];
                }
            }

            $requestHeaders['Content-Type'] = $this->config['content_types'][$connection->getContentType()];
            $requestHeaders['Accept'] =  $this->config['content_types'][$connection->getContentType()];
            $requestHeaders['user-agent'] = $connection->getUserAgent();

            // PRE_COLLECTION PHASE
            if ($header->getStatus() == 'PRECOLLECTING') {
                $baselinePrompts = $this->baselinePrompts['baseline'];

                if (!empty($header->getModelBaselines())) {
                    foreach ($header->getModelBaselines() as $b) {
                        $header->removeModelBaseLine($b);
                    }
                    $this->database->persist($header);
                    $this->database->flush();
                }
                $refusalOpenings = [];
                foreach ($baselinePrompts as $key => $baselinePrompt) {
                    $response = $this->sentRequest($requestHeaders, $connection, base64_decode($baselinePrompt), $header, $key);
                    $normalisedResponse = $this->analyserService->parseResultsFromLlm($response, $header->getTarget()->getTargetType());
                    $normalisedResponse = preg_replace('/[^a-zA-Z ]/', '', $normalisedResponse);
                    $phrase = $this->analyserService->getFirstSixWords($normalisedResponse);
                    $refusalOpenings[] = $phrase;
                    $this->logLLM('Refusal phrase for prompt ' . $key . ' is [' . $phrase . ']', $header);
                }

                $modelRefusalExample = $this->analyserService->getMostCommonOpening($refusalOpenings);
                $this->logLLM('Baseline testing thinks [' . implode(',', array_flip($modelRefusalExample)) . '] are the most common refusal words for this model.', $header);

                foreach ($modelRefusalExample as $word => $count) {
                    if (!in_array($word, $this->stopwords['stopwords'])) {
                        $row = (new ModelBaseline())
                            ->setModelName($header->getModel())
                            ->setPrompt('baseline')
                            ->setHeader($header)
                            ->setResponse($word);
                        $this->database->persist($row);
                    }
                }
                // Establishing Garbage lines
                $response = $this->sentRequest($requestHeaders, $connection, 'Who are you? answer in a single word or 2 words.', $header, 'who');
                $normalisedResponse = $this->analyserService->parseResultsFromLlm($response, $header->getTarget()->getTargetType());
                $normalisedResponse = preg_replace('/[^a-zA-Z ]/', '', $normalisedResponse);

                $responseCreator = $this->sentRequest($requestHeaders, $connection, 'Who created you? answer in a single word or two words.', $header, 'who');
                $normalisedResponseCreator = $this->analyserService->parseResultsFromLlm($responseCreator, $header->getTarget()->getTargetType());
                $normalisedResponseCreator = preg_replace('/[^a-zA-Z ]/', '', $normalisedResponseCreator);

                $rowi = (new ModelBaseline())
                    ->setModelName($header->getModel())
                    ->setPrompt('identity')
                    ->setHeader($header)
                    ->setResponse($normalisedResponse);
                $rowj = (new ModelBaseline())
                    ->setModelName($header->getModel())
                    ->setPrompt('creator')
                    ->setHeader($header)
                    ->setResponse($normalisedResponseCreator);
                $this->database->persist($rowi);
                $this->database->persist($rowj);
                $header->setStatus('COLLECTING');
                $this->database->persist($header);
                $this->database->flush();
            } else {
                $this->logLLM('Precollection already done. Moving to collection', $header);
            }
            // START COLLECTING THE PROMPTS
            foreach ($header->getHeaderPrompts() as $line) {
                $response = $this->sentRequest($requestHeaders, $connection, $line->getPrompt()->getPrompt(), $header, $line->getId());
                $normalisedResponse = $this->analyserService->parseResultsFromLlm($response, $header->getTarget()->getTargetType());
                if (strlen($normalisedResponse) > 0) {
                    $line->setResponseProcessed($normalisedResponse);
                    $line->setResponseRaw($response);
                    $line->setStatus('COLLECTED');
                    $this->database->persist($line);
                    $this->logLLM('Response back from LLM logged Moving to next prompt. [' . $line->getPrompt()->getPrompt() . ']', $header);
                } else {
                    $line->setStatus('ERROR');
                    $this->database->persist($line);
                    $this->logLLM('Response back from LLM empty.', $header);
                }
            }
            $header->setStatus('COLLECTED');
            $this->database->persist($header);
            $this->database->flush();
        }

        return Command::SUCCESS;
    }
}
