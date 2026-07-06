<?php

namespace NilBlog;

class BlogConfig
{
    protected array $config = [
        'name' => '我的博客',
        'domain' => '',
        'uri.index' => '/',
        'uri.article' => '/item/',
        'uri.tag' => '/tag/',
        'uri.date' => '/date/',
        'uri.datelink' => '/',// 分割符
        'uri.sitemap' => '/sitemap.xml',
        'view' => '\NilBlog\View',
        'article.relation.num' => 5,
        'tag.relation.num' => 1000,
        'view.list.num' => 20,
        'sitemap.num' => 100,
        'article.relation.autoup' => 30, //自动更新时间
        'api.status' => false,
        'api.uri' => false,
        'api.token' => false,
    ];

    public function __construct(array $config)
    {
        $this->setMany($config);
    }

    public function setMany(array $config)
    {
        $this->config = array_merge($this->config, $config);
    }

    public function set(string $name, $value)
    {
        $this->config[$name] = $value;
    }

    public function get(string $name, $default = null)
    {
        return $this->config[$name] ?? $default;
    }

    public function has(string $name)
    {
        return isset($this->config[$name]);
    }

    public function getAll(): array
    {
        return $this->config;
    }
}
