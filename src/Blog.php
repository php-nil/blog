<?php

namespace NilBlog;

use NilDB\Entity\Entities;
use NilDB\Entity\Entity;
use Nil\Kernel\Event\RouterEvent;
use Symfony\Component\Routing\Route;
use Nil\Kernel\EventAppInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;

class Blog implements EventAppInterface
{
    /**
     * 配置
     * @var BlogConfig
     */
    protected BlogConfig $config;

    /**
     * @var Entity
     */
    protected Entity $entityArticle;
    /**
     * @var Entity
     */
    protected Entity $entityTag;

    public function __construct(public readonly Entities $entities, public readonly int $id, public readonly string $name, array $options)
    {
        $this->config = new BlogConfig($options['config']);

        $this->entityArticle = $entities->getEntity($options['entity_article']);
        $this->entityTag = $entities->getEntity($options['entity_tag']);
    }

    public function config()
    {
        return $this->config;
    }

    public function saveConfig(?array $config = null)
    {
        if (null !== $config) {
            $this->config->setMany($config);
        }

        $this->entities->getOption()->updateOption(
            $this->id,
            $this->config->getAll()
        );
    }

    public function getEntityArticle(): Entity
    {
        return $this->entityArticle;
    }

    public function getEntityTag(): Entity
    {
        return $this->entityTag;
    }

    public function kernelEvent(EventDispatcher $dispatcher)
    {
        $dispatcher->addListener('kernel.router', function ($event) {
            // 路由
            $this->router($event);
        });
    }

    protected function router(RouterEvent $event)
    {
        $domain = $this->config->get('domain');
        $view = $this->config->get('view');

        $controller = [new $view($this), 'show'];
        // 首页路由
        $event->add(new Route(
            $this->config->get('uri.index'),
            ['_controller' => $controller, 'view' => 'index'],
            [],
            [],
            $domain,
            [],
            ['GET']
        ));
        // 文章页路由
        $event->add(new Route(
            $this->config->get('uri.article') . '{id<\d+>}',
            ['_controller' => $controller, 'view' => 'article'],
            [],
            [],
            $domain,
            [],
            ['GET']
        ));
        // 标签页路由
        $event->add(new Route(
            $this->config->get('uri.tag') . '{id<\d+>}',
            ['_controller' => $controller, 'view' => 'tag'],
            [],
            [],
            $domain,
            [],
            ['GET']
        ));
        // 归档页路由
        $datelink = $this->config->get('uri.datelink');
        $event->add(new Route(
            $this->config->get('uri.date') . '{year<\d{4}>}' . $datelink . '{month<\d{2}>}',
            ['_controller' => $controller, 'view' => 'date'],
            [],
            [],
            $domain,
            [],
            ['GET']
        ));

        // sitemap
        $sitemap = $this->config->get('uri.sitemap');
        if ($sitemap) {
            $event->add(new Route(
                $sitemap,
                ['_controller' => $controller, 'view' => 'sitemap'],
                [],
                [],
                $domain,
                [],
                ['GET']
            ));
        }

        // API接口
        $status = $this->config->get('api.status');
        if (true === $status) {
            $api = [new Api($this), 'handel'];

            $event->add(new Route(
                $this->config->get('api.uri') . '{action<\w+>}',
                ['_controller' => $api],
                [],
                [],
                $domain,
                [],
                ['POST', 'GET', 'OPTIONS']
            ));
        }
    }
}
