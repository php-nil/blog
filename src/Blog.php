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

    public function config(): BlogConfig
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

        // $controller = [new $view($this), 'show'];
        $defaults = [
            '_controller' => [Manager::class, 'View'],
            'blog_id' => $this->id,
            'dbal_name' => $this->entities->data->name
        ];

        // 首页路由
        $defaults_index = $defaults;
        $defaults_index['view'] = 'index';
        $event->add(new Route(
            $this->config->get('uri.index'),
            $defaults_index,
            [],
            [],
            $domain,
            [],
            ['GET']
        ));
        // 文章页路由
        $defaults_article = $defaults;
        $defaults_article['view'] = 'article';
        $event->add(new Route(
            $this->config->get('uri.article') . '{id<\d+>}',
            $defaults_article,
            [],
            [],
            $domain,
            [],
            ['GET']
        ));
        // 标签页路由
        $defaults_tag = $defaults;
        $defaults_tag['view'] = 'tag';
        $event->add(new Route(
            $this->config->get('uri.tag') . '{id<\d+>}',
            $defaults_tag,
            [],
            [],
            $domain,
            [],
            ['GET']
        ));
        // 归档页路由
        $datelink = $this->config->get('uri.datelink');
        $defaults_date = $defaults;
        $defaults_date['view'] = 'date';
        $event->add(new Route(
            $this->config->get('uri.date') . '{year<\d{4}>}' . $datelink . '{month<\d{2}>}',
            $defaults_date,
            [],
            [],
            $domain,
            [],
            ['GET']
        ));

        // sitemap
        $sitemap = $this->config->get('uri.sitemap');
        if ($sitemap) {
            $defaults_sitemap = $defaults;
            $defaults_sitemap['view'] = 'sitemap';
            $event->add(new Route(
                $sitemap,
                $defaults_sitemap,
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
            $defaults_api = $defaults;
            $defaults_api['view'] = 'api';

            $event->add(new Route(
                $this->config->get('api.uri') . '{action<\w+>}',
                $defaults_api,
                [],
                [],
                $domain,
                [],
                ['POST', 'GET', 'OPTIONS']
            ));
        }
    }
}
