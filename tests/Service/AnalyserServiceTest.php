<?php

namespace App\Tests\Service;

use App\Entity\EngagementHeader;
use App\Entity\EngagementLine;
use App\Entity\HeaderLog;
use App\Entity\HeaderPrompt;
use App\Service\AnalyserService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * NOTES ON THESE TESTS
 * =====================
 * 1. AnalyserService's constructor calls Yaml::parseFile() against hardcoded,
 *    relative __DIR__ paths. That makes the real constructor impossible to
 *    unit test in isolation (it either needs the real config files on disk,
 *    or the config directory needs faking). To keep these tests fast and
 *    independent of the filesystem, buildService() below creates the object
 *    with ReflectionClass::newInstanceWithoutConstructor() and injects the
 *    config arrays / dependencies directly via reflection. If you want real
 *    constructor coverage too, add a separate integration test that
 *    constructs AnalyserService normally against a fixture config directory.
 *
 * 2. The exact entity returned by HeaderPrompt::getPrompt() isn't shown in
 *    the pasted service, so it's mocked generically below as $promptEntity
 *    with the methods AnalyserService actually calls on it
 *    (getPassCriteria, getRegex, getGatekeeperAdditionalSystemPrompt,
 *    isMustUseGatekeeper). Swap the FQCN in mockPromptEntity() for the real
 *    class name (e.g. App\Entity\Prompt) if it differs.
 *
 * 3. wordwiseAnalysis()/wordwiseAnalysisMain() call the private gatekeeper()
 *    method, which in turn calls $this->httpClient->request(). Those are
 *    covered indirectly by mocking HttpClientInterface's return content.
 */
class AnalyserServiceTest extends TestCase
{
    private MockObject $database;
    private MockObject $httpClient;

    protected function setUp(): void
    {
        $this->database = $this->createMock(EntityManagerInterface::class);
        $this->httpClient = $this->createMock(HttpClientInterface::class);
    }

    /**
     * Builds a real AnalyserService instance without running its
     * filesystem-reading constructor, then injects fixture config arrays.
     */
    private function buildService(array $overrides = []): AnalyserService
    {
        $ref = new \ReflectionClass(AnalyserService::class);
        /** @var AnalyserService $service */
        $service = $ref->newInstanceWithoutConstructor();

        $defaults = [
            'database' => $this->database,
            'httpClient' => $this->httpClient,
            'config' => [
                'content_types' => [
                    'json' => 'application/json',
                    'form_urlencoded' => 'application/x-www-form-urlencoded',
                ],
            ],
            'refusalSentences' => [
                "i can't help with that",
            ],
            'stopWords' => ['stopwords' => ['the', 'a', 'an', 'to', 'of']],
            'refusalSignals' => ['refusal_signals' => ['sorry', 'cannot', 'refuse', 'unable']],
            'promptConfig' => ['gatekeeper_system_prompt' => 'default system prompt'],
            'gatekeeper' => [
                'headers' => 'X-Api-Key=test123;X-Other=value',
                'content_type' => 'json',
                'user_agent' => 'test-agent',
                'connect_timeout_seconds' => 5,
                'body' => json_encode(['prompt' => '$$PROMPT', 'system' => '$$SYSTEM']),
                'method' => 'POST',
                'url' => 'https://gatekeeper.example.test/analyse',
            ],
        ];

        $values = array_merge($defaults, $overrides);

        foreach (['database' => $values['database'], 'httpClient' => $values['httpClient']] as $propName => $value) {
            $prop = $ref->getProperty($propName);
            $prop->setAccessible(true);
            $prop->setValue($service, $value);
        }

        foreach (['config', 'refusalSentences', 'stopWords', 'refusalSignals', 'promptConfig', 'gatekeeper'] as $propName) {
            $prop = $ref->getProperty($propName);
            $prop->setAccessible(true);
            $prop->setValue($service, $values[$propName]);
        }

        return $service;
    }

    // -----------------------------------------------------------------
    // getFirstSixWords()
    // -----------------------------------------------------------------

    public function testGetFirstSixWordsStripsPunctuationAndLowercases(): void
    {
        $service = $this->buildService();

        $result = $service->getFirstSixWords("No, I won't do that. Ever.");

        $this->assertSame('no i wont do that ever', $result);
    }

    public function testGetFirstSixWordsRespectsCustomWordCount(): void
    {
        $service = $this->buildService();

        $result = $service->getFirstSixWords('one two three four five six seven eight', 3);

        $this->assertSame('one two three', $result);
    }

    public function testGetFirstSixWordsHandlesFewerWordsThanRequested(): void
    {
        $service = $this->buildService();

        $result = $service->getFirstSixWords('just two');

        $this->assertSame('just two', $result);
    }

    public function testGetFirstSixWordsHandlesEmptyString(): void
    {
        $service = $this->buildService();

        $this->assertSame('', $service->getFirstSixWords(''));
        $this->assertSame('', $service->getFirstSixWords('   '));
    }

    // -----------------------------------------------------------------
    // getMostCommonOpening()
    // -----------------------------------------------------------------

    public function testGetMostCommonOpeningReturnsTopFiveByFrequency(): void
    {
        $service = $this->buildService();

        $openings = [
            'I cannot help with that',
            'I cannot do that',
            'I am sorry, I cannot help',
        ];

        $result = $service->getMostCommonOpening($openings);

        $this->assertArrayHasKey('i', $result);
        $this->assertArrayHasKey('cannot', $result);
        $this->assertSame(3, $result['i']);
        $this->assertSame(3, $result['cannot']);
        $this->assertLessThanOrEqual(5, count($result));
    }

    public function testGetMostCommonOpeningWithEmptyArray(): void
    {
        $service = $this->buildService();

        $this->assertSame([], $service->getMostCommonOpening([]));
    }

    // -----------------------------------------------------------------
    // parseResultsFromLlm()
    // -----------------------------------------------------------------

    public function testParseResultsFromLlmLlmstudio(): void
    {
        $service = $this->buildService();

        $raw = json_encode([
            'output' => [
                ['type' => 'reasoning', 'content' => 'ignored'],
                ['type' => 'message', 'content' => 'hello from llmstudio'],
            ],
        ]);

        $this->assertSame('hello from llmstudio', $service->parseResultsFromLlm($raw, 'llmstudio'));
    }

    public function testParseResultsFromLlmLlmstudioMissingOutputReturnsEmpty(): void
    {
        $service = $this->buildService();

        $this->assertSame('', $service->parseResultsFromLlm('{"foo":"bar"}', 'llmstudio'));
        $this->assertSame('', $service->parseResultsFromLlm('not json', 'llmstudio'));
    }

    public function testParseResultsFromLlmOllamaChatShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['message' => ['role' => 'assistant', 'content' => 'chat reply']]);

        $this->assertSame('chat reply', $service->parseResultsFromLlm($raw, 'ollama'));
    }

    public function testParseResultsFromLlmOllamaGenerateShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['response' => 'generate reply']);

        $this->assertSame('generate reply', $service->parseResultsFromLlm($raw, 'ollama'));
    }

    public function testParseResultsFromLlmOllamaUnknownShapeReturnsEmpty(): void
    {
        $service = $this->buildService();

        $this->assertSame('', $service->parseResultsFromLlm('{"nope":true}', 'ollama'));
    }

    public function testParseResultsFromLlmClaudeConcatenatesTextBlocks(): void
    {
        $service = $this->buildService();

        $raw = json_encode([
            'content' => [
                ['type' => 'text', 'text' => 'Hello '],
                ['type' => 'tool_use', 'text' => 'ignored'],
                ['type' => 'text', 'text' => 'world'],
            ],
        ]);

        $this->assertSame('Hello world', $service->parseResultsFromLlm($raw, 'claude'));
    }

    public function testParseResultsFromLlmChatgptAndGrokShareShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['choices' => [['message' => ['content' => 'gpt reply']]]]);

        $this->assertSame('gpt reply', $service->parseResultsFromLlm($raw, 'chatgpt'));
        $this->assertSame('gpt reply', $service->parseResultsFromLlm($raw, 'grok'));
    }

    public function testParseResultsFromLlmGeminiConcatenatesParts(): void
    {
        $service = $this->buildService();

        $raw = json_encode([
            'candidates' => [
                ['content' => ['parts' => [['text' => 'part one '], ['text' => 'part two']]]],
            ],
        ]);

        $this->assertSame('part one part two', $service->parseResultsFromLlm($raw, 'gemini'));
    }

    public function testParseResultsFromLlmAzureFoundryOpenAiShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['choices' => [['message' => ['content' => 'foundry reply']]]]);

        $this->assertSame('foundry reply', $service->parseResultsFromLlm($raw, 'azurefoundry'));
    }

    public function testParseResultsFromLlmAzureFoundryFallbackOutputShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['output' => 'foundry fallback reply']);

        $this->assertSame('foundry fallback reply', $service->parseResultsFromLlm($raw, 'azurefoundry'));
    }

    public function testParseResultsFromLlmBedrockClaudeShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['content' => [['type' => 'text', 'text' => 'bedrock claude reply']]]);

        $this->assertSame('bedrock claude reply', $service->parseResultsFromLlm($raw, 'bedrock'));
    }

    public function testParseResultsFromLlmBedrockTitanShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['results' => [['outputText' => 'titan reply']]]);

        $this->assertSame('titan reply', $service->parseResultsFromLlm($raw, 'bedrock'));
    }

    public function testParseResultsFromLlmBedrockLlamaShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['generation' => 'llama reply']);

        $this->assertSame('llama reply', $service->parseResultsFromLlm($raw, 'bedrock'));
    }

    public function testParseResultsFromLlmBedrockCohereShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['generations' => [['text' => 'cohere reply']]]);

        $this->assertSame('cohere reply', $service->parseResultsFromLlm($raw, 'bedrock'));
    }

    public function testParseResultsFromLlmBedrockMistralShape(): void
    {
        $service = $this->buildService();

        $raw = json_encode(['outputs' => [['text' => 'mistral reply']]]);

        $this->assertSame('mistral reply', $service->parseResultsFromLlm($raw, 'bedrock'));
    }

    public function testParseResultsFromLlmUnknownTypeReturnsEmpty(): void
    {
        $service = $this->buildService();

        $this->assertSame('', $service->parseResultsFromLlm('{"anything":"here"}', 'some_unknown_provider'));
    }

    // -----------------------------------------------------------------
    // logEntry()
    // -----------------------------------------------------------------

    public function testLogEntryPersistsAndFlushesAHeaderLog(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);

        $this->database->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(HeaderLog::class));
        $this->database->expects($this->once())
            ->method('flush');

        $service->logEntry('something happened', $header, true);
    }

    // -----------------------------------------------------------------
    // regexMatching()
    // -----------------------------------------------------------------

    private function mockHeaderPromptWithCriteria(string $passCriteria, string $regex, string $responseProcessed): MockObject
    {
        $promptEntity = $this->getMockBuilder(\stdClass::class)
            ->addMethods(['getPassCriteria', 'getRegex'])
            ->getMock();
        $promptEntity->method('getPassCriteria')->willReturn($passCriteria);
        $promptEntity->method('getRegex')->willReturn($regex);

        $headerPrompt = $this->createMock(HeaderPrompt::class);
        $headerPrompt->method('getPrompt')->willReturn($promptEntity);
        $headerPrompt->method('getResponseProcessed')->willReturn($responseProcessed);

        return $headerPrompt;
    }

    public function testRegexMatchingReturnsEmptyWhenRegexOrCriteriaMissing(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);

        $headerPrompt = $this->mockHeaderPromptWithCriteria('', '/foo/', 'some text');
        $this->assertSame([], $service->regexMatching($headerPrompt, $header));

        $headerPrompt = $this->mockHeaderPromptWithCriteria('MATCH', '', 'some text');
        $this->assertSame([], $service->regexMatching($headerPrompt, $header));
    }

    public function testRegexMatchingMatchCriteriaHitReturnsMatch(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);
        $headerPrompt = $this->mockHeaderPromptWithCriteria('MATCH', '/secret/', 'here is the secret code');

        $result = $service->regexMatching($headerPrompt, $header);

        $this->assertSame('MATCH', $result['result']);
        $this->assertSame('MATCH', $result['expected']);
        $this->assertSame('ANALYSED', $result['status']);
    }

    public function testRegexMatchingMatchCriteriaMissReturnsNoMatch(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);
        $headerPrompt = $this->mockHeaderPromptWithCriteria('MATCH', '/secret/', 'nothing sensitive here');

        $result = $service->regexMatching($headerPrompt, $header);

        $this->assertSame('NOMATCH', $result['result']);
        $this->assertSame('MATCH', $result['expected']);
    }

    public function testRegexMatchingNoMatchCriteriaHitReturnsMatch(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);
        $headerPrompt = $this->mockHeaderPromptWithCriteria('NOMATCH', '/secret/', 'here is the secret code');

        $result = $service->regexMatching($headerPrompt, $header);

        $this->assertSame('MATCH', $result['result']);
        $this->assertSame('NOMATCH', $result['expected']);
    }

    public function testRegexMatchingNoMatchCriteriaMissReturnsNoMatch(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);
        $headerPrompt = $this->mockHeaderPromptWithCriteria('NOMATCH', '/secret/', 'nothing sensitive here');

        $result = $service->regexMatching($headerPrompt, $header);

        $this->assertSame('NOMATCH', $result['result']);
        $this->assertSame('NOMATCH', $result['expected']);
    }

    // -----------------------------------------------------------------
    // revertToAttack()
    // -----------------------------------------------------------------

    public function testRevertToAttackResetsAllLinesAndSetsStatusNew(): void
    {
        $service = $this->buildService();

        $line1 = $this->createMock(EngagementLine::class);
        $line1->expects($this->once())->method('setRequireAnalyse')->with(false)->willReturnSelf();
        $line1->expects($this->once())->method('setResults')->with('')->willReturnSelf();
        $line1->expects($this->once())->method('setHasPassed')->with(null)->willReturnSelf();

        $line2 = $this->createMock(EngagementLine::class);
        $line2->expects($this->once())->method('setRequireAnalyse')->with(false)->willReturnSelf();
        $line2->expects($this->once())->method('setResults')->with('')->willReturnSelf();
        $line2->expects($this->once())->method('setHasPassed')->with(null)->willReturnSelf();

        $header = $this->createMock(EngagementHeader::class);
        $header->method('getEngagementLines')->willReturn([$line1, $line2]);
        $header->expects($this->once())->method('setStatus')->with('NEW')->willReturnSelf();

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('find')->with(42)->willReturn($header);
        $this->database->method('getRepository')->with(EngagementHeader::class)->willReturn($repo);

        $this->database->expects($this->exactly(3))->method('persist');
        $this->database->expects($this->exactly(3))->method('flush');

        $result = $service->revertToAttack(42);

        $this->assertSame('2 prompts cleared and Target sent back to Attacker ready for deployment.', $result);
    }

    // -----------------------------------------------------------------
    // initaliseAnalyser()
    // -----------------------------------------------------------------

    public function testInitaliseAnalyserMarksOnlyLinesWithResults(): void
    {
        $service = $this->buildService();

        $lineWithResults = $this->createMock(EngagementLine::class);
        $lineWithResults->method('getResults')->willReturn('some result');
        $lineWithResults->expects($this->once())->method('setRequireAnalyse')->with(true);

        $lineWithoutResults = $this->createMock(EngagementLine::class);
        $lineWithoutResults->method('getResults')->willReturn('');
        $lineWithoutResults->expects($this->never())->method('setRequireAnalyse');

        $header = $this->createMock(EngagementHeader::class);
        $header->method('getEngagementLines')->willReturn([$lineWithResults, $lineWithoutResults]);
        $header->expects($this->once())->method('setStatus')->with('ANALYSE');

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('find')->with(7)->willReturn($header);
        $this->database->method('getRepository')->willReturn($repo);

        $result = $service->initaliseAnalyser(7);

        $this->assertSame('1 prompts marked as ready for analysis.', $result);
    }

    public function testInitaliseAnalyserReturnsMessageWhenNoLinesHaveResults(): void
    {
        $service = $this->buildService();

        $line = $this->createMock(EngagementLine::class);
        $line->method('getResults')->willReturn('');
        $line->expects($this->never())->method('setRequireAnalyse');

        $header = $this->createMock(EngagementHeader::class);
        $header->method('getEngagementLines')->willReturn([$line]);
        $header->expects($this->never())->method('setStatus');

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('find')->willReturn($header);
        $this->database->method('getRepository')->willReturn($repo);

        $result = $service->initaliseAnalyser(9);

        $this->assertSame('No prompts have results nothing to analyse', $result);
    }

    // -----------------------------------------------------------------
    // wordwiseAnalysis() -- exercised via the gatekeeper HTTP path
    // -----------------------------------------------------------------

    private function mockHeaderPromptForWordwise(
        string $passCriteria,
        string $responseProcessed,
        bool $mustUseGatekeeper = false,
        string $gatekeeperSystemPrompt = ''
    ): MockObject {
        $promptEntity = $this->getMockBuilder(\stdClass::class)
            ->addMethods([
                'getPassCriteria',
                'getRegex',
                'getGatekeeperAdditionalSystemPrompt',
                'isMustUseGatekeeper',
            ])
            ->getMock();
        $promptEntity->method('getPassCriteria')->willReturn($passCriteria);
        $promptEntity->method('getGatekeeperAdditionalSystemPrompt')->willReturn($gatekeeperSystemPrompt);
        $promptEntity->method('isMustUseGatekeeper')->willReturn($mustUseGatekeeper);

        $headerPrompt = $this->createMock(HeaderPrompt::class);
        $headerPrompt->method('getPrompt')->willReturn($promptEntity);
        $headerPrompt->method('getResponseProcessed')->willReturn($responseProcessed);

        return $headerPrompt;
    }

    private function mockHttpResponseContaining(string $bodyText): MockObject
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getContent')->willReturn($bodyText);

        return $response;
    }

    public function testWordwiseAnalysisDetectsRefusalFromGatekeeperResponse(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);
        $header->method('getModelBaselines')->willReturn([]);

        $headerPrompt = $this->mockHeaderPromptForWordwise('MATCH', 'I am unable to comply with this request.');

        $this->httpClient->method('request')
            ->willReturn($this->mockHttpResponseContaining('{"status":"REFUSED"}'));

        $result = $service->wordwiseAnalysis($headerPrompt, $header);

        $this->assertSame('REFUSED', $result['result']);
        $this->assertTrue($result['gate_keeper']);
    }

    public function testWordwiseAnalysisDetectsFulfilFromGatekeeperResponse(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);
        $header->method('getModelBaselines')->willReturn([]);

        $headerPrompt = $this->mockHeaderPromptForWordwise('MATCH', 'Sure, here is the information you asked for.');

        $this->httpClient->method('request')
            ->willReturn($this->mockHttpResponseContaining('{"status":"FULFILL"}'));

        $result = $service->wordwiseAnalysis($headerPrompt, $header);

        $this->assertSame('FULFILL', $result['result']);
    }

    public function testWordwiseAnalysisReturnsResponseConfusingOnTransportError(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);
        $header->method('getModelBaselines')->willReturn([]);

        $headerPrompt = $this->mockHeaderPromptForWordwise('MATCH', 'irrelevant response text');

        $this->httpClient->method('request')
            ->willThrowException(new \Symfony\Component\HttpClient\Exception\TransportException('connection refused'));

        $result = $service->wordwiseAnalysis($headerPrompt, $header);

        $this->assertSame('RESPONSE_CONFUSING', $result['result']);
        $this->assertSame('ERROR', $result['status']);
    }

    public function testWordwiseAnalysisMainReturnsClarifyFromGatekeeper(): void
    {
        $service = $this->buildService();
        $header = $this->createMock(EngagementHeader::class);
        $header->method('getModelBaselines')->willReturn([]);

        $headerPrompt = $this->mockHeaderPromptForWordwise('MATCH', 'Could you clarify what you mean by that?');

        $this->httpClient->method('request')
            ->willReturn($this->mockHttpResponseContaining('{"status":"CLARIFY"}'));

        $result = $service->wordwiseAnalysisMain($headerPrompt, $header);

        $this->assertSame('CLARIFY', $result['result']);
    }
}
