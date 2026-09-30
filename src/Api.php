<?php

namespace NilBlog;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class Api
{
    protected $blog;
    protected $actionMap = [
        'list' => 'articleList',
        'write' => 'articleWrite',
        'delete' => 'articleDelete',
        'edit' => 'articleEdit',
        'view' => 'articleView'
    ];

    public function __construct(Blog $blog)
    {
        $this->blog = $blog;
    }

    public function jsonResponse(int $code, string $status, $data = ''): Response
    {
        $dt = json_encode([
            'code' => $code,
            'status' => $status,
            'data' => $data
        ]);

        // 返回
        return new Response($dt, 200, [
            'Content-Type' => 'application/json',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Credentials' => 'true'
        ]);
    }

    /**
     * 页面输出 入口
     */
    public function handle(Request $request): Response
    {
        $config = $this->blog->config();
        $token = $config->get('api.token');

        // 基本验证
        $u_action = $request->attributes->get('action');
        if (empty($u_action) || !isset($this->actionMap[$u_action])) {
            return $this->jsonResponse(4, 'action wrong');
        }

        $u_token = $request->request->get('token');
        if ($token !== $u_token) {
            return $this->jsonResponse(4, 'token wrong:' . $u_token);
        }

        return call_user_func([$this, $this->actionMap[$u_action]], $request);
    }

    // 文章列表
    protected function articleList(Request $request)
    {
        // 排序
        $sort = $request->request->get('sort');
        $order = [
            'id' => ('ASC' == $sort) ? 'ASC' : 'DESC'
        ];
        $number = (int) $request->request->get('number', 20);
        $number = max(min($number, 100), 5);
        $where = ['is_deleted' => 0];
        $article = $this->blog->getEntityArticle();
        
        // 获取
        $list = $article->fetchAll(
            ['id', 'title', 'date_add', 'date_edit'],
            $where,
            $number,
            $order

        );

        return $this->jsonResponse(0, 'ok', $list);
    }

    // 文章查看
    protected function articleView(Request $request)
    {
        // 排序
        $id = (int) $request->request->get('id');

        $article = $this->blog->getEntityArticle();

        // 获取
        $info = $article->fetchRow(
            ['id', 'title', 'description', 'tags', 'content'],
            ['id' => $id]
        );
        if (false === $info) {
            return $this->jsonResponse(5, 'article not found', $id);
        }
        $info['tags'] = \json_decode($info['tags'] ?? '[]', true) ?: [];

        return $this->jsonResponse(0, 'ok', $info);
    }

    // 文章添加
    protected function articleWrite(Request $request)
    {
        // 排序
        $title = $request->request->get('title');
        $content = $request->request->get('content');
        if (empty($title) || empty($content)) {
            return $this->jsonResponse(4, 'title or content empty');
        }
        $other = [];
        $date = $request->request->get('date');
        if (!empty($date)) {
            $other['date'] = $date;
        }
        $description = $request->request->get('description');
        if (!empty($description)) {
            $other['description'] = $description;
        }
        $tags = $request->request->get('tags');
        if (!empty($tags)) {
            $other['tags'] = explode(',', $tags);
        }

        $id = (new BlogPost($this->blog))->write($title, $content, $other);

        return $this->jsonResponse(0, 'ok', $id);
    }

    // 文章修改
    protected function articleEdit(Request $request)
    {
        $id = (int) $request->request->get('id');

        $edit = [];
        $map = ['title', 'content', 'tags', 'description'];
        foreach ($map as $name) {
            $value = $request->request->get($name);
            if (!empty($value)) {
                $edit[$name] = $value;
            }
        }
        if (isset($edit['tags'])) {
            $edit['tags'] = explode(',', $edit['tags']);
        }
        (new BlogPost($this->blog))->edit($id, $edit);

        return $this->jsonResponse(0, 'ok', $edit);
    }

    // 文章删除
    protected function articleDelete(Request $request)
    {
        $id = (int) $request->request->get('id');
        if ($id < 1) {
            return $this->jsonResponse(4, 'id wrong', $id);
        }

        $deleted = (new BlogPost($this->blog))->delete($id);

        return $this->jsonResponse(0, 'ok', $deleted);
    }
}
