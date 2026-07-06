<?php

namespace NilBlog;

use Nil\Nil;
use NilDB\Data;
use NilDB\Entity\Entities;
use NilDB\Entity\EntityCreater;

use const Nil\Kernel\DEFAULT_NAME;

class Manager
{
    /**
     * 基础/默认 名称
     * @var string
     */
    public const string NAME = 'nilblog';

    protected static function getEntities(?string $database = null, ?string $entity = null): Entities
    {
        return Data::get($database ?? DEFAULT_NAME)->entities($entity ?? self::NAME);
    }

    /**
     * 创建博客
     * 
     * @param string $name
     * @param BlogConfig $config
     * @param mixed $database
     * @param mixed $entity
     * 
     * @return bool|int|string
     */
    public static function createBlog(string $name, BlogConfig $config, ?string $database = null, ?string $entity = null)
    {
        $entities = self::getEntities($database, $entity);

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
     * @param mixed $entity
     * 
     * @return Blog|false
     */
    public static function getBlog(string $name, ?string $database = null, ?string $entity = null): Blog|false
    {
        $entities = self::getEntities($database, $entity);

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

    public static function makeAPP(string $name, ?string $database = null): string
    {
        $blog = self::getBlog($name, $database);
        if (false === $blog) {
            return false;
        }

        $app_name = uniqid('blog_' . $blog->id);

        Nil::app()->set($app_name, $blog);

        return $app_name;
    }
}
