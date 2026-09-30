# Nil Blog

Nil framework 的博客组件：以实体（Entity）为基础存储文章与标签，自动注册路由并提供页面渲染与 HTTP API。

## Requirements

- PHP >= 8.5.0
- doctrine/dbal ^4.4
- 运行于 Nil Kernel（提供 `Nil\Kernel\*`、`NilDB\*`、`Symfony\Component\HttpFoundation` 等运行时依赖）

## Installation

```bash
composer require php-nil/blog
```

## Quick start

### 1. 创建博客

```php
use NilBlog\Manager;
use NilBlog\BlogConfig;

// 创建后会在 NilDB 中建立文章表与标签表
$id = Manager::createBlog('my-blog', new BlogConfig([
    'name' => '我的博客',
    'domain' => 'blog.example.com',
]));
```

### 2. 注册到内核

```php
use NilBlog\Manager;

// 从数据库载入已创建的博客
Manager::makeAPP('my-blog');

// 注册路由（监听 kernel.router 事件）
$dispatcher->addListener('kernel.router', [Manager::class, 'kernelEvent']);
```

注册后，分发请求即由 `Manager::View()` 处理，并按 `view` 属性渲染对应页面。

### 3. 获取博客实例

```php
$blog = Manager::getBlog('my-blog');   // Blog|false
$blog->config()->set('name', '新名称');
$blog->saveConfig();                   // 持久化配置
```

## Configuration

`BlogConfig` 的配置项与默认值：

| 配置项 | 默认值 | 说明 |
| --- | --- | --- |
| `name` | `我的博客` | 站点名称 |
| `domain` | `''` | 绑定域名（用于路由 host 匹配与 URL 生成） |
| `uri.index` | `/` | 首页路径 |
| `uri.article` | `/item/` | 文章路径前缀（后接 `{id}`） |
| `uri.tag` | `/tag/` | 标签路径前缀（后接 `{id}`） |
| `uri.date` | `/date/` | 归档路径前缀（后接 `{year}/{month}`） |
| `uri.datelink` | `/` | 归档年月分隔符 |
| `uri.sitemap` | `/sitemap.xml` | 站点地图路径 |
| `view` | `\NilBlog\View` | 页面渲染类，需实现 `show(Request): Response` |
| `view.list.num` | `20` | 列表每页文章数 |
| `article.relation.num` | `5` | 相关文章数量上限 |
| `article.relation.autoup` | `30` | 相关文章自动更新间隔（秒） |
| `tag.relation.num` | `1000` | 单个标签关联文章数上限 |
| `sitemap.num` | `100` | sitemap 收录文章数上限 |
| `api.status` | `false` | 是否启用 HTTP API |
| `api.uri` | `false` | API 路径前缀 |
| `api.token` | `false` | API 校验 token |

## Routes

| 路径 | 视图 |
| --- | --- |
| `uri.index` | 首页 |
| `uri.article` + `{id}` | 文章页 |
| `uri.tag` + `{id}` | 标签页 |
| `uri.date` + `{year}/{month}` | 归档页 |
| `uri.sitemap` | sitemap（当 `uri.sitemap` 非空） |
| `api.uri` + `{action}` | API（当 `api.status === true`，支持 GET/POST/OPTIONS） |

## HTTP API

启用后所有请求需携带 `token` 参数（与 `api.token` 一致），响应统一为 JSON：

```json
{ "code": 0, "status": "ok", "data": null }
```

`code` 为 `0` 表示成功，非 `0` 为业务错误（HTTP 状态码固定为 200）。

| `action` | 参数 | 说明 |
| --- | --- | --- |
| `list` | `sort`(ASC/DESC)、`number`(5-100) | 文章列表 |
| `view` | `id` | 文章详情 |
| `write` | `title`、`content`、可选 `date`/`description`/`tags` | 新建文章 |
| `edit` | `id`、可选 `title`/`content`/`tags`/`description` | 修改文章 |
| `delete` | `id` | 软删除文章（`is_deleted = 1`） |

`tags` 以英文逗号分隔，例如 `php,framework`。

## License

MIT