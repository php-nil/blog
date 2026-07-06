<?php

namespace NilBlog;

use NilDB\Entity\Entity;

class BlogPost
{


    /**
     * 数据库对bool支持
     */
    public readonly bool $isBoolInt;

    public function __construct(public readonly Blog $blog)
    {
        $this->isBoolInt = $blog->config()->get('isboolint', false);
    }



    public function write(string $title, string $content, array $others = [])
    {
        // 描述没有的 自动生成 description
        if (!isset($others['description'])) {
            $description = str_replace([' ', "\n", "\r"], '', strip_tags($content));
            $description = mb_substr($description, 0, 180);
        } else {
            $description = $others['description'];
        }

        // 插入文章 获取id
        $date = date('Y-m-d H:i:s');
        $id = $this->blog->getEntityArticle()->insert([
            'title' => $title,
            'is_deleted' => 0,
            'description' => $description,
            'tags' => '{}',
            'date_add' => $others['date'] ?? $date, // 定义的时间
            'date_edit' => $date,
            'content' => $content,
            'relations' => '{}',
            'relations_update' => $date
        ]);
        $tags = [];
        if (isset($others['tags'])) {
            $tags = $this->makeAritcleTag($id, (array) $others['tags'], []);
        }

        // relation
        $relations = [];
        if (count($tags) > 0) {
            $relations = $this->makeArticleRelation($id, array_values($tags));
        }

        // 更新
        if (count($tags) > 0 || count($relations) > 0) {
            $this->blog->getEntityArticle()->updateByID([
                'tags' => \json_encode($tags),
                'relations' => \json_encode($relations)
            ], $id);
        }

        return $id;
    }

    /**
     * 删除文章
     */
    public function delete(int $id, bool $is_real = false)
    {
        // 标记为删除
        if (!$is_real) {
            $n = $this->blog->getEntityArticle()->updateByID([
                'is_deleted' => 1
            ], $id);
            return $n > 0;
        }

        // 真的删除
        $tags = $this->blog->getEntityArticle()->fetchOne(['tags'], [
            'id' => $id,
        ]);
        if (false === $tags) {
            // 不存在
            return false;
        }
        // 标签清理
        $tags = \json_decode($tags, true);
        if (!empty($tags)) {
            $this->removeTagArticle($id, array_values($tags));
        }
        $this->blog->getEntityArticle()->deleteByID($id);

        return true;
    }

    /**
     * 修改文章
     */
    public function edit(int $id, array $edit)
    {
        // 获取整个
        $article = $this->blog->getEntityArticle()->fetchRow(['title', 'description', 'content', 'tags'], [
            'id' => $id,
            'is_deleted' => 0
        ]);
        if (false === $article) {
            return false;
        }

        $edit_new = [];

        // 标签
        if (isset($edit['tags'])) {
            $tags = \json_decode($article['tags'], true);
            $tags_new = $this->makeAritcleTag($id, (array) $edit['tags'], $tags);
            $edit_new['tags'] = \json_encode($tags_new);
        }

        // 三个字段
        $columns = ['title', 'description', 'content'];
        foreach ($columns as $column) {
            if (
                isset($edit[$column])
                && $edit[$column] != $article[$column]
            ) {
                $edit_new[$column] = $edit[$column];
            }
        }

        if (empty($edit_new)) {
            return false;
        }

        $num = $this->blog->getEntityArticle()->updateByID($edit_new, $id);

        return $num > 0;
    }

    /**
     * 更新文章关系
     */
    public function updateRelation(int $id)
    {
        $tags = $this->blog->getEntityArticle()->fetchOne(['tags'], [
            'id' => $id,
            'is_deleted' => 0
        ]);
        if (false === $tags) {
            return false;
        }
        $tags = \json_decode($tags, true);
        if (empty($tags)) {
            return false;
        }

        // 更新
        $ids = $this->makeArticleRelation($id, array_values($tags));
        $this->blog->getEntityArticle()->updateByID([
            'relations' => \json_encode($ids)
        ], $id);

        return true;
    }

    // 设置文章标签
    protected function makeAritcleTag(int $id, array $tags, array $tag_map_old = [])
    {
        // 当前的map
        $tag_map_old = [];
        //$tag_relation = []; // contexts 只有添加的时候有 价值几何?
        $tag_map = []; // tags
        $tag_delete = [];
        $tag_add = [];
        foreach ($tag_map_old as $tag => $tag_id) {
            if (in_array($tag, $tags)) {
                // 存在
                $tag_map[$tag] = $tag_id;
            } else {
                // 不存在 即删除
                $tag_delete[] = $tag;
            }
        }
        foreach ($tags as $tag) {
            if (!isset($tag_map_old[$tag])) {
                // 增加
                $tag_add[] = $tag;
            }
        }

        // 增加的
        if (!empty($tag_add)) {
            $list_tags = $this->blog->getEntityTag()->fetchAll(
                ['name', 'id', 'count', 'relations'],
                ['name' => $tag_add]
            );
            $list_tags = array_column($list_tags, null, 'name');
            foreach ($tag_add as $tag) {
                if (isset($list_tags[$tag])) {
                    // 存在tag
                    $info = $list_tags[$tag];
                    $relations = \json_decode($info['relations'], true);

                    // 总数量限制
                    if (
                        \count($relations) >= $this->blog->config()->get('tag.relation.num')
                    ) {
                        array_pop($relations);
                    }
                    array_unshift($relations, $id);

                    $tag_map[$tag] = $info['id'];

                    $this->blog->getEntityTag()->updateByID([
                        'count' => $info['count'] + 1,
                        'relations' => \json_encode($relations)
                    ], $info['id']);
                } else {
                    // 不存在
                    $tag_id = $this->blog->getEntityTag()->insert([
                        'name' => $tag,
                        'count' => 1,
                        'relations' => \json_encode([$id])
                    ]);
                    $tag_map[$tag] = $tag_id;
                }
            }
        }

        // 删除的
        if (!empty($tag_delete)) {
            $list_tags = $this->blog->getEntityTag()->fetchAll(
                ['id', 'count', 'relations'],
                ['name' => $tag_delete]
            );
            foreach ($list_tags as $info) {
                $relations = \json_decode($info['relations'], true);
                $k = array_search($id, $relations);
                if (false !== $k) {
                    $info['count']--;
                    unset($relations[$k]);
                    $this->blog->getEntityTag()->updateByID([
                        'count' => $info['count'],
                        'relations' => \json_encode($relations)
                    ], $info['id']);
                }
            }
        }

        return $tag_map; //
    }

    // 生成关联
    protected function makeArticleRelation(int $id, array $tag_id)
    {
        $relations = $this->blog->getEntityTag()->fetchAll(
            ['relations'],
            ['id' => $tag_id]
        );
        $article_id = [];
        foreach ($relations as $la) {
            $article_id = array_merge($article_id, json_decode($la['relations'], true));
        }
        $article_id = array_unique($article_id);
        $k = array_search($id, $article_id);
        if ($k !== false) {
            unset($article_id[$k]);
        }
        $num = $this->blog->config()->get('article.relation.num');
        if (count($article_id) > $num) {
            shuffle($article_id);
            $article_id = array_slice($article_id, 0, $num);
        }

        // 返回ids
        return $article_id;
    }

    protected function removeTagArticle(int $articleid, $tagid)
    {
        $list_tags = $this->blog->getEntityTag()->fetchAll(
            ['id', 'count', 'relations'],
            ['id' => $tagid]
        );
        foreach ($list_tags as $tag) {
            $relations = \json_decode($tag['relations'], true);
            $k = array_search($articleid, $relations);
            if (false !== $k) {
                unset($relations[$k]);
                $tag['count']--;
                $this->blog->getEntityTag()->updateByID([
                    'count' => $tag['count'],
                    'relations' => \json_encode($relations)
                ], $tag['id']);
            }
        }
    }
}
