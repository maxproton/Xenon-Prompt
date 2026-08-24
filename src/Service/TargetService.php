<?php
namespace App\Service;

use App\Entity\EngagementHeader;
use App\Entity\EngagementLine;
use App\Entity\GateKeeper;
use App\Entity\HeaderPrompt;
use App\Entity\Plugin;
use App\Entity\Target;
use App\Entity\TargetCurlRequest;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class TargetService
{
    private array $config;
    public function __construct(
        private EntityManagerInterface $database,
        private HttpClientInterface $httpClient
    ){
        $this->config = Yaml::parseFile(__DIR__ . '/../../config/app_config.yaml');
    }

    public function getTargets(): array
    {
        return $this->database->getRepository(Target::class)->findAll();
    }

    public function getTarget(int $id): Target
    {
        return $this->database->getRepository(Target::class)->find($id);
    }

    public function createTarget(Request $request): string
    {
        if (!isset($this->config['target_types'][$request->request->get('_target_type')])) {
            return 'Invalid target type specified.';
        }

        $check = $this->database->getRepository(Target::class)->findOneBy(['target_name' => $request->request->get('_name')]);

        if (!empty($check)) {
            return 'Already a target with that name';
        }

        $method = [
            'POST',
            'GET',
            'PUT'
        ];

        if (!in_array($request->request->get('_curl_method'), $method)) {
            return 'Invalid method type for curl request';
        }

        if (!isset($this->config['content_types'][$request->request->get('_content_type')])) {
            return 'Unknown content type.';
        }

        if ($request->request->get('_auth_type') != 'none' && !isset($this->config['auth_types'][$request->request->get('_auth_type')])) {
            return 'That auth type is not recongised.';
        }

        $sslVerify = $request->request->get('_ssl_verify') == '1';
        $sslVerifyHost = $request->request->get('_ssl_verify_host') == '1';
        $row = (new Target())
            ->setTargetName($request->request->get('_name'))
            ->setTargetType($request->request->get('_target_type'))
            ->setCreatedAt(new \DateTimeImmutable('now'));
        $curl = (new TargetCurlRequest())
            ->setTarget($row)
            ->setCreatedAt(new \DateTimeImmutable('now'))
            ->setBody($request->request->get('_curl_body'))
            ->setUrl($request->request->get('_url'))
            ->setMethod($request->request->get('_curl_method'))
            ->setHeaders($request->request->get('_headers'))
            ->setContentType($request->request->get('_content_type'))
            ->setSslVerifyPeer($sslVerify)
            ->setSslVerifyHost($sslVerifyHost)
            ->setConnectTimeoutSeconds((int)$request->request->get('_target_time_out') ?? 60)
            ->setUserAgent($request->request->get('_user_agent'));
        if ($request->request->get('_auth_type') != 'none') {
            $curl->setAuthType($request->request->get('_auth_type'));
            if (!empty($request->request->get('_auth_username')) && !empty($request->request->get('_auth_password'))) {
                $curl->setAuthUser($request->request->get('_auth_username'))
                    ->setAuthPass($request->request->get('_auth_password'));
            }
            if (!empty($request->request->get('_auth_token'))) {
                $curl->setAuthToken($request->request->get('_auth_token'));
            }
        }
        if (!empty($request->request->get('_proxy'))) {
            $curl->setProxy($request->request->get('_proxy'))
                ->setProxyType($request->request->get('_proxy_type'))
                ->setProxyUser($request->request->get('_proxy_user'))
                ->setProxyPass($request->request->get('_proxy_pass'));
        }

        $row->setTargetCurlRequest($curl);
        $this->database->persist($row);
        $this->database->flush();

        return '0';
    }

    public function createGatekeeper(Request $request): string
    {
        if (!isset($this->config['target_types'][$request->request->get('_target_type')])) {
            return 'Invalid target type specified.';
        }

        $row = $this->database->getRepository(GateKeeper::class)->findOneBy(['is_active' => 1]);

        if (!empty($row)) {
            return 'There is already a gatekeeper';
        }

        $method = [
            'POST',
            'GET',
            'PUT'
        ];

        if (!in_array($request->request->get('_curl_method'), $method)) {
            return 'Invalid method type for curl request';
        }

        if (!isset($this->config['content_types'][$request->request->get('_content_type')])) {
            return 'Unknown content type.';
        }

        if ($request->request->get('_auth_type') != 'none' && !isset($this->config['auth_types'][$request->request->get('_auth_type')])) {
            return 'That auth type is not recongised.';
        }

        $sslVerify = $request->request->get('_ssl_verify') == '1';
        $sslVerifyHost = $request->request->get('_ssl_verify_host') == '1';
        $row = (new GateKeeper())
            ->setTar($request->request->get('_target_type'));
        $curl = $row->getTargetCurlRequest();
        $curl->setTarget($row)
            ->setCreatedAt(new \DateTimeImmutable('now'))
            ->setBody($request->request->get('_curl_body'))
            ->setUrl($request->request->get('_url'))
            ->setMethod($request->request->get('_curl_method'))
            ->setHeaders($request->request->get('_headers'))
            ->setContentType($request->request->get('_content_type'))
            ->setSslVerifyPeer($sslVerify)
            ->setSslVerifyHost($sslVerifyHost)
            ->setConnectTimeoutSeconds((int)$request->request->get('_target_time_out') ?? 60)
            ->setUserAgent($request->request->get('_user_agent'));
        if ($request->request->get('_auth_type') == 'none') {
            $curl->setAuthType('');
            $curl->setAuthUser(null)
                ->setAuthPass(null)
                ->setAuthToken(null);

        } else {
            $curl->setAuthType($request->request->get('_auth_type'));
            $curl->setAuthUser($request->request->get('_auth_username'))
                ->setAuthPass($request->request->get('_auth_password'));
            $curl->setAuthToken($request->request->get('_auth_token'));
        }

        $curl->setProxy($request->request->get('_proxy'))
            ->setProxyType($request->request->get('_proxy_type'))
            ->setProxyUser($request->request->get('_proxy_user'))
            ->setProxyPass($request->request->get('_proxy_pass'));


        $row->setTargetCurlRequest($curl);
        $this->database->persist($row);
        $this->database->flush();

        return 'Record updated';
    }

    public function updateGateKeeper(Request $request): string
    {
        if (!isset($this->config['target_types'][$request->request->get('_target_type')])) {
            return 'Invalid target type specified.';
        }

        $row = $this->database->getRepository(GateKeeper::class)->find($request->request->get('_id'));

        if (empty($row)) {
            return 'There is no gatekeeper';
        }

        $method = [
            'POST',
            'GET',
            'PUT'
        ];

        if (!in_array($request->request->get('_curl_method'), $method)) {
            return 'Invalid method type for curl request';
        }

        if (!isset($this->config['content_types'][$request->request->get('_content_type')])) {
            return 'Unknown content type.';
        }

        if ($request->request->get('_auth_type') != 'none' && !isset($this->config['auth_types'][$request->request->get('_auth_type')])) {
            return 'That auth type is not recongised.';
        }

        $sslVerify = $request->request->get('_ssl_verify') == '1';
        $sslVerifyHost = $request->request->get('_ssl_verify_host') == '1';
            $row->setTargetType($request->request->get('_target_type'));
        $curl = $row->getTargetCurlRequest();
        $curl->setTarget($row)
            ->setCreatedAt(new \DateTimeImmutable('now'))
            ->setBody($request->request->get('_curl_body'))
            ->setUrl($request->request->get('_url'))
            ->setMethod($request->request->get('_curl_method'))
            ->setHeaders($request->request->get('_headers'))
            ->setContentType($request->request->get('_content_type'))
            ->setSslVerifyPeer($sslVerify)
            ->setSslVerifyHost($sslVerifyHost)
            ->setConnectTimeoutSeconds((int)$request->request->get('_target_time_out') ?? 60)
            ->setUserAgent($request->request->get('_user_agent'));
        if ($request->request->get('_auth_type') == 'none') {
            $curl->setAuthType('');
            $curl->setAuthUser(null)
                ->setAuthPass(null)
                ->setAuthToken(null);

        } else {
            $curl->setAuthType($request->request->get('_auth_type'));
            $curl->setAuthUser($request->request->get('_auth_username'))
                ->setAuthPass($request->request->get('_auth_password'));
            $curl->setAuthToken($request->request->get('_auth_token'));
        }

        $curl->setProxy($request->request->get('_proxy'))
            ->setProxyType($request->request->get('_proxy_type'))
            ->setProxyUser($request->request->get('_proxy_user'))
            ->setProxyPass($request->request->get('_proxy_pass'));


        $row->setTargetCurlRequest($curl);
        $this->database->persist($row);
        $this->database->flush();

        return 'Record updated';
    }

    public function updateTarget(Request $request): string
    {
        if (!isset($this->config['target_types'][$request->request->get('_target_type')])) {
            return 'Invalid target type specified.';
        }

        $rowCheck = $this->database->getRepository(Target::class)->findOneBy(['target_name' => $request->request->get('_name')]);

        if (!empty($rowCheck)) {
            return 'Already a target with that name';
        }
        $row = $this->database->getRepository(Target::class)->find($request->request->get('_id'));

        if (empty($row)) {
            return 'There is no target with that id. Stop tampering with requests. You will break something...';
        }

        $method = [
            'POST',
            'GET',
            'PUT'
        ];

        if (!in_array($request->request->get('_curl_method'), $method)) {
            return 'Invalid method type for curl request';
        }

        if (!isset($this->config['content_types'][$request->request->get('_content_type')])) {
            return 'Unknown content type.';
        }

        if ($request->request->get('_auth_type') != 'none' && !isset($this->config['auth_types'][$request->request->get('_auth_type')])) {
            return 'That auth type is not recongised.';
        }

        $sslVerify = $request->request->get('_ssl_verify') == '1';
        $sslVerifyHost = $request->request->get('_ssl_verify_host') == '1';
        $row->setTargetName($request->request->get('_name'))
            ->setTargetType($request->request->get('_target_type'));
        $curl = $row->getTargetCurlRequest();
        $curl->setTarget($row)
            ->setCreatedAt(new \DateTimeImmutable('now'))
            ->setBody($request->request->get('_curl_body'))
            ->setUrl($request->request->get('_url'))
            ->setMethod($request->request->get('_curl_method'))
            ->setHeaders($request->request->get('_headers'))
            ->setContentType($request->request->get('_content_type'))
            ->setSslVerifyPeer($sslVerify)
            ->setSslVerifyHost($sslVerifyHost)
            ->setConnectTimeoutSeconds((int)$request->request->get('_target_time_out') ?? 60)
            ->setUserAgent($request->request->get('_user_agent'));
        if ($request->request->get('_auth_type') == 'none') {
            $curl->setAuthType('');
                $curl->setAuthUser(null)
                    ->setAuthPass(null)
                ->setAuthToken(null);

        } else {
            $curl->setAuthType($request->request->get('_auth_type'));
            $curl->setAuthUser($request->request->get('_auth_username'))
                ->setAuthPass($request->request->get('_auth_password'));
            $curl->setAuthToken($request->request->get('_auth_token'));
        }

        $curl->setProxy($request->request->get('_proxy'))
            ->setProxyType($request->request->get('_proxy_type'))
            ->setProxyUser($request->request->get('_proxy_user'))
            ->setProxyPass($request->request->get('_proxy_pass'));


        $row->setTargetCurlRequest($curl);
        $this->database->persist($row);
        $this->database->flush();

        return 'Record Updted';
    }

    public function deleteTarget(Request $request): string
    {
        $row = $this->database->getRepository(Target::class)->find($request->request->get('_id'));

        if (!empty($row)){
            $this->database->remove($row);
            $this->database->flush();
            return 'Target Deleted.';
        }

        return 'Unable to find target.';
    }

    public function generateAttack(Request $request): string
    {
        $plugin = $this->database->getRepository(Plugin::class)->find($request->request->get('plugin_id'));
        $target = $this->database->getRepository(Target::class)->find($request->request->get('target_id'));

        if (empty($plugin) || empty($target)) {
            return 'Something went wrong. Thats all I know';
        }

        $name = $request->request->get('_name');
        $model = $request->request->get('_model');
        $attackHeader = (new EngagementHeader())
            ->setTarget($target)
            ->setName($name)
            ->setStatus('READY')
            ->setCompletedPrompts(0)
            ->setCreatedOn(new \DateTimeImmutable())
            ->setTotalPrompts(count($plugin->getPrompts()))
            ->setModel($model);
        $this->database->persist($attackHeader);
        $this->database->flush();

        foreach ($plugin->getPrompts() as $prompt) {
            $row = (new HeaderPrompt())
                ->setPrompt($prompt)
                ->setEngagementHeader($attackHeader)
                ->setIsRisky($prompt->isRisky())
                ->setResponseModel($model)
                ->setIsControl($prompt->isControlTest())
                ->setIsWordwise($prompt->getAssessmentType() == 'WORDWISE')
                ->setIsRegex($prompt->getAssessmentType() == 'REGEX')
                ->setIsRisky($prompt->isRisky())
                ->setStatus('NEW');
            $this->database->persist($row);
        }

        $this->database->flush();

        return 'Collector Created under name ' . $name;
    }
}
