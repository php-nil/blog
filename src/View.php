<?php

namespace NilBlog;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

function getContent($file, array $data, Blog $blog): string
{
    ob_start();
    require $file;
    $data = ob_get_contents();
    ob_clean();

    return $data;
}

class View
{
    protected array $data;

    public const TEMPLATE_PATH = __DIR__ . '/template';

    public function __construct(protected readonly Blog $blog)
    {
    }

    /**
     * 页面输出 入口
     */
    public function show(Request $request)
    {
        $config = $this->blog->config();

        // 基本数据
        $this->data = [];
        // 名称 getSchemeAndHttpHost
        $this->data['url.host'] = $request->getSchemeAndHttpHost();
        $this->data['blog.name'] = $config->get('name');
        // 首页
        $domain = $config->get('domain');
        $index = $config->get('uri.index');
        $this->data['blog.domain'] = empty($domain)
            ? ''
            : '//' . $domain;
        $this->data['blog.url'] = $this->data['blog.domain'] . $index;
        $view = $request->attributes->get('view');

        // sitemap
        if ('sitemap' == $view) {
            return $this->sitemap();
        }

        // 其他
        $code = call_user_func([$this, 'show_' . $view], $request);
        if (200 != $code) {
            $file = $this->getViewTemplate('error_' . $code);
        } else {
            $file = $this->getViewTemplate($view);
        }

        $data = getContent($file, $this->data, $this->blog);

        $header = [];
        if (301 == $code || 302 == $code) {
            $header[] = 'Location: ' . $this->data['url.home'];
        }

        return new Response($data, $code, $header);
    }

    protected function makeArticleUrl(int $id)
    {
        return $this->data['blog.domain'] .
            $this->blog->config()->get('uri.article') .
            $id;
    }

    protected function makeTagUrl(int $id)
    {
        return $this->data['blog.domain'] .
            $this->blog->config()->get('uri.tag') .
            $id;
    }

    protected function makeDateUrl($time)
    {
        $date = date(
            'Y' . $this->blog->config()->get('uri.datelink') . 'm',
            strtotime($time)
        );
        return $this->data['blog.domain'] .
            $this->blog->config()->get('uri.date') .
            $date;
    }

    protected function makeArticle(array $la)
    {
        $lb = [
            'id' => $la['id'],
            'url' => $this->makeArticleUrl($la['id']),
            'title' => $la['title'],
            'description' => $la['description'],
            'date_add' => $la['date_add'],
            'date_url' => $this->makeDateUrl($la['date_add'])
        ];

        // 内容
        if (isset($la['content'])) {
            $lb['content'] = $la['content'];
        }
        // 标签
        $tags = \json_decode($la['tags'], true);
        $list_tag = [];
        foreach ($tags as $tag => $id) {
            $list_tag[] = [
                'name' => $tag,
                'url' => $this->makeTagUrl($id),
            ];
        }
        $lb['tags'] = $list_tag;

        return $lb;
    }

    protected function makeArticleList(array $where)
    {
        // 基本定义
        $config = $this->blog->config();
        $article = $this->blog->getEntityArticle();

        $where['is_deleted'] = 0;

        // 获取
        $list = $article->fetchAll(
            ['id', 'title', 'description', 'tags', 'date_add'],
            $where,
            $config->get('view.list.num'),
            [
                'id' => 'DESC'
            ],
        );
        $list_new = [];
        foreach ($list as $la) {
            $list_new[] = $this->makeArticle($la);
        }

        return $list_new;
    }

    protected function getContext(int $id, bool $is_next)
    {
        $article = $this->blog->getEntityArticle();

        $where = [['is_deleted', '=', 0]];
        if ($is_next) {
            $sort = 'ASC';
            $where[] = ['id', '>', $id];
        } else {
            $sort = 'DESC';
            $where[] = ['id', '<', $id];
        }

        $info = $article->fetchRow(
            ['id', 'title'],
            $where,
            ['id' => $sort]
        );

        if (false == $info) {
            return [];
        }

        return [
            'url' => $this->makeArticleUrl($info['id']),
            'title' => $info['title'],
        ];
    }

    public function sitemap()
    {
        $config = $this->blog->config();
        $article = $this->blog->getEntityArticle();
        $list = $article->fetchAll(
            ['id', 'date_edit'],
            ['is_deleted' => 0],
            $config->get('sitemap.num'),
            [
                'id' => 'DESC'
            ],

        );
        $xml = '<?xml version="1.0" encoding="utf-8"?><urlset>';
        foreach ($list as $la) {
            $url = $this->makeArticleUrl($la['id']);
            if (!str_starts_with($url, '//')) {
                $url = $this->data['url.host'] . $url;
            }
            $xml .= '<url>';
            $xml .= '<loc>' . $url . '</loc>';
            $xml .= '<lastmod>' . current(explode(' ', $la['date_edit'])) . '</lastmod>';
            $xml .= '</url>';
        }
        $xml .= '</urlset>';

        return new Response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8'
        ]);
    }

    public function show_index()
    {
        $this->data['list'] = $this->makeArticleList([]);
        return 200;
    }

    public function show_article(Request $request)
    {
        $id = $request->attributes->get('id');

        $article = $this->blog->getEntityArticle();
        $info = $article->fetchRow(
            ['id', 'title', 'description', 'content', 'tags', 'date_add', 'relations', 'relations_update'],
            ['id' => $id, 'is_deleted' => 0]
        );
        if (false === $info) {
            return 404;
        }

        $this->data['article'] = $this->makeArticle($info);
        $this->data['article']['next'] = $this->getContext($id, true);
        $this->data['article']['prev'] = $this->getContext($id, false);

        // 需要更新关联
        $autoup = $this->blog->config()->get('article.relation.autoup');
        if (
            time() - strtotime($info['relations_update']) > $autoup
        ) {
            (new BlogPost($this->blog))->updateRelation($id);
        }
        $relations = \json_decode($info['relations'], true);

        // 相关文章
        $this->data['list'] = $this->makeArticleList([
            'id' => $relations
        ]);

        return 200;
    }

    public function show_tag(Request $request)
    {
        $id = $request->attributes->get('id');

        $tag = $this->blog->getEntityTag();
        $info = $tag->fetchRow(['name', 'count', 'relations'], ['id' => $id]);
        if (false === $info) {
            return 404;
        }

        $this->data['tag_name'] = $info['name'];
        $this->data['tag_count'] = $info['count'];
        $relations = \json_decode($info['relations'], true);

        $relations = array_slice(
            $relations,
            0,
            $this->blog->config()->get('view.list.num') * 2
        );

        $this->data['list'] = $this->makeArticleList(['id' => $relations]);
        //
        return 200;
    }

    public function show_date(Request $request)
    {
        $year = $request->attributes->get('year');
        $month = $request->attributes->get('month');
        if ($month < 1 || $month > 12 || $year > 2100) {
            return 404;
        }
        $this->data['year'] = $year;
        $this->data['month'] = $month;

        // 时间处理
        $date_start = $year . '-' . $month . '-01 00:00:00';
        if (12 == $month) {
            $year = $year + 1;
            $month = '01';
        } else {
            $month++;
            $month = str_pad($month, 2, '0', STR_PAD_LEFT);
        }
        $date_end = $year . '-' . $month . '-01 00:00:00';
        // dd($date_start, $date_end);

        $this->data['list'] = $this->makeArticleList([
            ['date_add', '>=', $date_start],
            ['date_add', '<', $date_end]
        ]);

        return 200;
    }

    public function getViewTemplate(string $name): string
    {
        return static::TEMPLATE_PATH . '/' . $name . '.php';
    }
}
