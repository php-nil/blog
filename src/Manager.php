<?php

namespace NilBlog;

use Nil\Kernel\EventCollectorInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use NilDB\Data;
use NilDB\Entity\Entities;
use NilDB\Entity\EntityCreater;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use const Nil\Kernel\DEFAULT_NAME;

class Manager implements EventCollectorInterface
{
    /**
     * 基础/默认 名称
     * @var string
     */
    public const string NAME = 'nilblog';

    protected static function getEntities(?string $database = null): Entities
    {
        return Data::get($database ?? DEFAULT_NAME)->entities(self::NAME);
    }

    /**
     * 创建博客
     * 
     * @param string $name
     * @param BlogConfig $config
     * @param mixed $database
     * 
     * @return bool|int|string
     */
    public static function createBlog(string $name, BlogConfig $config, ?string $database = null)
    {
        $entities = self::getEntities($database);

        $option = $entities->getOption();
        $id = $option->add(self::NAME, $name);
        // 文章
        $article_name = self::NAME . '_' . $id . '_article';
        $articleCreater = new EntityCreater;
        $articleCreater
            ->addColumn('is_deleted', 'smallint')
            ->addColumn('title', 'string')
            ->addColumn('description', 'string')
            ->addColumn('tags', 'json')
            ->addColumn('date_add', 'datetime')
            ->addColumn('date_edit', 'datetime')
            ->addColumn('content', 'text', 'more')
            ->addColumn('relations', 'json', 'more')
            ->addColumn('relations_update', 'datetime', 'more')
            ->addIndex(['date_add']);
        $article_id = $entities->createEntity($article_name, $articleCreater)->id;
        // 标签
        $tag_name = self::NAME . '_' . $id . '_tag';
        $tagCreater = new EntityCreater;
        $tagCreater
            ->addColumn('name', 'string')
            ->addColumn('count', 'integer')
            ->addColumn('relations', 'json')
            ->addIndex(['name']);
        $tag_id = $entities->createEntity($tag_name, $tagCreater)->id;
        // 更新 信息
        $opt = [
            'config' => $config->getAll(),
            'entity_article' => $article_id,
            'entity_tag' => $tag_id
        ];
        $option->updateOption($id, $opt);

        return $id;
    }

    /**
     * 获取博客
     * 
     * @param string $name
     * @param mixed $database
     * 
     * @return Blog|false
     */
    public static function getBlog(string $name, ?string $database = null): Blog|false
    {
        $entities = self::getEntities($database);

        $row = $entities->getOption()->sheet->fetchRow(
            ['id', 'options'],
            ['type' => self::NAME, 'name' => $name]
        );
        if (null === $row) {
            return false;
        }

        return new Blog(
            $entities,
            $row['id'],
            $name,
            json_decode($row['options'], true)
        );
    }

    /**
     * Summary of blogs
     * @var array[string=>Blog]
     */
    protected static array $blogs = [];

    public static function makeAPP(string $name, ?string $database = null)
    {
        $blog = self::getBlog($name, $database);
        if (false === $blog) {
            return false;
        }

        // 唯一ID;
        $key = $blog->entities->data->name . '_' . $blog->id;

        self::$blogs[$key] = $blog;
    }

    /**
     * 事件收集器
     * @param EventDispatcher $dispatcher
     */
    public static function kernelEvent(EventDispatcher $dispatcher)
    {
        foreach (self::$blogs as $blog) {
            $blog->kernelEvent($dispatcher);
        }
    }

    /**
     * 页面输出 入口
     */
    public static function View(Request $request): Response
    {
        $blog_id = $request->attributes->get('blog_id');
        $dbal_name = $request->attributes->get('dbal_name');
        $key = $dbal_name . '_' . $blog_id;
        if (isset(self::$blogs[$key])) {
            $blog = self::$blogs[$key];
        } else {
            return new Response('Blog not found', 404);
        }

        $view = $request->attributes->get('view');

        // API接口
        if ('api' === $view) {
            return new Api($blog)->handle($request);
        }

        // 页面输出
        $view = $blog->config()->get('view');
        return new $view($blog)->show($request);
    }
}
