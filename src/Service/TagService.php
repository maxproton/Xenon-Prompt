<?php

namespace App\Service;

use App\Entity\Plugin;
use App\Entity\Tags;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class TagService
{
    private array $config;
    public function __construct(
        private EntityManagerInterface $database,
        private HttpClientInterface $httpClient
    ){
        $this->config = Yaml::parseFile(__DIR__ . '/../../config/app_config.yaml');
    }

    public function getTags(): array
    {
        return $this->database->getRepository(Tags::class)->findAll();
    }

    public function getTag(Request $request): Tags
    {
        return $this->database->getRepository(Tags::class)->findOneBy($request->request->get('_id'));
    }

    public function updateTag(Request $request): string
    {
        $row = $this->database->getRepository(Tags::class)->find($request->request->get('_id'));

        if (empty($row)) {
            return 'Record not found';
        }

        $row->setTagName($request->request->get('_name'))
            ->setDescription($request->request->get('_description'));

        $this->database->persist($row); $this->database->flush();

        return 'Record updated';
    }

    public function createTag(Request $request): string
    {
        $check = $this->database->getRepository(Tags::class)->findOneBy([ 'tag_name' => $request->request->get('_id') ]);

        if (!empty($check)) {
            return 'A record already exists with that name';
        }

        $row = (new Tags())
            ->setTagName($request->request->get('_name'))
            ->setDescription($request->request->get('_description'));

        $this->database->persist($row); $this->database->flush();

        return 'Record updated.';
    }

    public function deleteTag(Request $request): string
    {
        $tag = $this->database->getRepository(Tags::class)->find($request->request->get('_id'));

        if (empty($tag)) {
            return 'No tag by that ID found.';
        }

        $plugins = $this->database->getRepository(Plugin::class)->findAll();

        foreach ($plugins as $plugin) {
            foreach ($plugin->getTags() as $tg) {
                if ($tg->getId() == $tag->getId()) {
                    $tg->removePlugin($plugin);
                }
            }
            $this->database->persist($plugin); $this->database->flush();
        }

        $this->database->remove($tag); $this->database->flush();

        return 'Tag and all associated links to plugins deleted.';
    }
}
