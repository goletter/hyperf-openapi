# goletter/hyperf-openapi

自动扫描分发式 Controller，**按 API 版本**生成 OpenAPI 3（无需注解），可直接导入 Apifox。

## 生成

```bash
# 生成全部已有 Controller 的版本
php bin/hyperf.php openapi:generate

# 只生成 v1（不要用 --version，会与框架全局参数冲突）
php bin/hyperf.php openapi:generate --api-version=v1

# 兜底脚本（不经 Hyperf Command）
php bin/openapi-generate.php v1
```

输出示例：

```
storage/openapi/openapi.v1.json
storage/openapi/openapi.v2.json
storage/openapi/openapi.v3.json
storage/openapi/index.json
```

## HTTP

| URL | 说明 |
|-----|------|
| `/openapi.json` | **全量**合并规格（Apifox URL 导入推荐） |
| `/openapi/versions.json` | 版本列表索引 |
| `/openapi/v1.json` | 仅 v1 |
| `/openapi/v2.json` | 仅 v2 |
| `/openapi/v1.yaml` | YAML |

## 导入 Apifox

### URL 定时同步（推荐）

1. 数据源格式选 **OpenAPI (Swagger)**（不要选 Apifox）  
2. URL：`http://127.0.0.1:{port}/openapi.json`  
3. 运行于本机；Hyperf 需已启动且可访问该端口  

也可按版本：`/openapi/v1.json`。

### 本地文件导入

每个版本**单独导入**一次，或一次导入全量 `storage/openapi/openapi.json`：

1. 项目设置 → 导入数据 → OpenAPI/Swagger  
2. 选 `storage/openapi/openapi.json`（全量）或 `openapi.v1.json`  
3. **「导入到」选「创建新模块」**（导入到旧模块时经常不带前置 URL）  
4. **勾选「导入 Servers 为环境」**  
5. 若前置 URL 仍空：环境管理 → `…` → 导入 `storage/openapi/apifox.environments.json`  
6. 右上角切换到「开发环境」，确认该模块前置 URL

`servers.description` 建议用 `开发环境` / `测试环境` / `生产环境`（与 Apifox 默认环境名一致）。  
`servers.url` 为绝对地址、无尾斜杠；接口 path 已含 `/api`。  
环境变量：`OPENAPI_SERVER_URL`、`OPENAPI_SERVER_URL_TEST`、`OPENAPI_SERVER_URL_PROD`。

## 配置

`config/autoload/openapi.php`：

```php
// 推荐与 goletter/hyperf-server 的 api_dispatcher.php 共用版本列表：
$apiDispatcher = is_file(__DIR__ . '/api_dispatcher.php') ? require __DIR__ . '/api_dispatcher.php' : [];
'versions' => $apiDispatcher['versions'] ?? [], // 空则回退 api_dispatcher.versions / 扫 Vn

'gateways' => [
    [
        'prefix' => '/api',
        'namespace' => 'App\\Controller\\Api',
        'path' => BASE_PATH . '/app/Controller/Api',
        'folder' => 'Api',   // Apifox 目录：v1/Api；也用于 common_headers.groups 匹配
    ],
    [
        'prefix' => '/api/admin',
        'namespace' => 'App\\Controller\\Admin',
        'path' => BASE_PATH . '/app/Controller/Admin',
        'folder' => 'Admin', // Apifox 目录：v1/Admin
    ],
],

// 公共 header：shared 全网关；groups key = gateways[].folder
'common_headers' => [
    'shared' => [
        'Authorization' => ['description' => 'Bearer 访问令牌', 'required' => false, 'type' => 'string'],
        'X-API-Version' => ['description' => 'API 版本', 'required' => true, 'type' => 'string'],
    ],
    'groups' => [
        'Api' => [
            'X-Tenant-Id' => ['description' => '租户ID', 'required' => false, 'type' => 'integer'],
            'X-Company-Id' => ['description' => '公司ID', 'required' => false, 'type' => 'integer'],
            'X-User-Id' => ['description' => '用户ID', 'required' => false, 'type' => 'integer'],
        ],
        'Admin' => [
            // Admin 专用头；与 Api 不同的写这里
        ],
    ],
],
```

旧扁平 `common_headers`（无 `shared`/`groups`）仍兼容，视为全部进 `shared`。

目录结构（`x-apifox-folder`）：`v1/Api`、`v1/Admin`、`v2/Api`…  
一次导入全量用 `storage/openapi/openapi.json`。

## 扫描约定

| 方法 | 路径 | HTTP |
|------|------|------|
| `index` / `store` / `create` | `/{prefix}/{resource}` | **默认 POST** |
| `show` / `update` 等 | `/{prefix}/{resource}/{id}` | **默认 POST** |
| 其它 | `/{prefix}/{resource}/{action}` | **默认 POST** |
| 任意 | 路径规则不变 | 仅注释 `@method GET/PUT/...` 可覆盖 |

资源名默认：`AccountDemandController` → `account_demands`（`snake_plural`）。

### 注释 / Request / Resource

| 来源 | 用途 |
|------|------|
| Controller 类注释 | Tag 名（如「需求管理」）、模块说明 |
| 方法注释 | `@desc` → summary；注释正文 → 接口说明（description）；`@method GET/POST/...` |
| `operation_description_meta` | 默认 `false`；为 `true` 时 description 追加「模块/请求/响应/关联」 |
| `Request::rules()` + `attributes()` | **请求参数 / requestBody 唯一来源**（不再用数据库/migration 补全） |
| 方法里 `XxxResource::class` | 响应 `data` 结构 |
| Resource `toArray()` 强转 | 响应字段类型（`(int)`→integer 等）；嵌套 `[...]` → object |
| Resource `descriptions()` | 响应字段中文说明；支持嵌套 `'extra'=>['a'=>'说明']` |
| Resource 空时回落同名 Model `$fillable`/`$casts` | 响应字段 |
| 无 FormRequest 的列表 | 回落 `Model/Filters/{Resource}Filter` 作 query；有 FormRequest 则只用 Request |
| 统一信封 | `success/status/code/message/data`；列表默认顶层 `total`（对齐 `ResponseFormatMiddleware`） |

### Request 目录约定

支持扁平与按资源分子目录；解析顺序：

1. Controller `use` 导入的 FQCN  
2. `app/Request/{Api|Admin}/V{n}/{Class}.php`  
3. `app/Request/{Api|Admin}/V{n}/{Resource}/{Class}.php`  
4. 对应版本目录下按类名递归查找  

```
app/Request/Api/V1/Account/StoreAccountRequest.php
app/Request/Api/V1/AccountDemand/StoreAccountDemandRequest.php
```

示例：

```php
use App\Request\Api\V1\AccountDemand\StoreAccountDemandRequest;
use App\Resource\Api\V1\AccountDemandResource;

/**
 * 需求管理 接口
 */
class AccountDemandController {
    /** 需求添加 */
    public function store(StoreAccountDemandRequest $request): Resource {
        return $this->success($data, AccountDemandResource::class);
    }
}
```

`rules()` 为空则不生成 body/query 业务字段；请在 Request 中补全校验与 `attributes()` 中文说明。

### 嵌套 / 数组通配规则

支持 Laravel/Hyperf 风格路径，并折叠进 OpenAPI schema：

| rules 键 | 生成结果 |
|----------|----------|
| `items` + `array` | `type: array` |
| `items.*.name` | `items.items.properties.name` |
| `profile.city` | `profile.properties.city` |

```php
public function rules(): array
{
    return [
        'items' => 'required|array|min:1',
        'items.*.name' => 'required|string|max:100',
        'items.*.money' => 'required|integer|min:1',
    ];
}
```

`attributes()` 中的 `items.*.name` 会写入对应字段的 `description` / `title`，便于 Apifox 展示中文名。
