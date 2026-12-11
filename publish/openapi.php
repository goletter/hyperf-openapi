<?php

declare(strict_types=1);

use function Hyperf\Support\env;

$apiDispatcherFile = __DIR__ . '/api_dispatcher.php';
$apiDispatcher = is_file($apiDispatcherFile) ? require $apiDispatcherFile : [];

/**
 * goletter/hyperf-openapi — 按 API 版本分别生成，可导入 Apifox。
 *
 *   php bin/hyperf.php openapi:generate
 *   php bin/hyperf.php openapi:generate --api-version=v1
 *
 * versions 优先引用同目录 api_dispatcher.php（goletter/hyperf-server 发布）；
 * 若尚未发布 api_dispatcher，则回退为空数组（生成时再读 config 或扫 Vn 目录）。
 */
return [
    'enable' => (bool) env('OPENAPI_ENABLE', true),

    /**
     * 与 api_dispatcher.versions 同源；勿在此单独维护列表。
     * 空数组时 OpenApiGenerator 仍会回退 config('api_dispatcher.versions')，再否则扫 Vn。
     */
    'versions' => $apiDispatcher['versions'] ?? [],

    /**
     * folder：Apifox 二级目录名（最终 = {version}/{folder}/{模块名}，如 v1/Api/需求管理）。
     * 模块名取自 Controller 类注释首行，无注释时回退为资源名（AccountDemand）。
     */
    'gateways' => [
        [
            'prefix' => '/api',
            'namespace' => 'App\\Controller\\Api',
            'path' => BASE_PATH . '/app/Controller/Api',
            'folder' => 'Api',
        ],
        [
            'prefix' => '/api/admin',
            'namespace' => 'App\\Controller\\Admin',
            'path' => BASE_PATH . '/app/Controller/Admin',
            'folder' => 'Admin',
        ],
    ],

    /** camel | snake | snake_plural(默认, account_demands) | kebab | kebab_plural */
    'resource_case' => env('OPENAPI_RESOURCE_CASE', 'snake_plural'),
    'operation_security' => (bool) env('OPENAPI_OPERATION_SECURITY', true),
    /**
     * 接口说明（description）：
     * - false（默认）：只用方法注释正文，可自定义；无正文则留空
     * - true：追加「模块/请求/响应/关联」自动行
     */
    'operation_description_meta' => (bool) env('OPENAPI_OPERATION_DESCRIPTION_META', false),

    /**
     * 响应信封：
     * - formatted（默认）：对齐 ResponseFormatMiddleware，列表为顶层 total
     * - raw：Resource 原始输出，列表保留 meta
     */
    'response_envelope' => env('OPENAPI_RESPONSE_ENVELOPE', 'formatted'),

    'output' => [
        'dir' => BASE_PATH . '/storage/openapi',
        'json_pattern' => 'openapi.{version}.json',
        'yaml_pattern' => 'openapi.{version}.yaml',
    ],

    'info' => [
        'title' => env('OPENAPI_TITLE', 'Goletter API'),
        'version' => env('OPENAPI_VERSION', '1.0.0'),
        'description' => env('OPENAPI_DESCRIPTION', '按版本自动扫描 Controller，可导入 Apifox'),
    ],

    // Apifox 前置 URL；需要多环境时再往数组里追加即可
    'servers' => [
        [
            'url' => env('OPENAPI_SERVER_URL', env('APP_URL', 'http://127.0.0.1:' . env('SERVER_PORT', 8501))),
            'description' => env('OPENAPI_SERVER_DESCRIPTION', '开发环境'),
        ],
    ],

    'security_schemes' => [
        'bearerAuth' => [
            'type' => 'http',
            'scheme' => 'bearer',
            'bearerFormat' => 'JWT',
        ],
    ],

    /**
     * 公共 header：components.parameters 定义一次，operation 按网关引用。
     *
     * - shared：所有网关都带
     * - groups：key 与 gateways[].folder 对齐（如 Api / Admin）
     *
     * 旧扁平写法 ['X-Tenant-Id' => [...], ...] 仍兼容，视为全部进 shared。
     */
    'common_headers' => [
        'shared' => [
            'Authorization' => ['description' => 'Bearer 访问令牌', 'required' => false, 'type' => 'string'],
            // 分版本文档按当前文件版本写死 enum/default/example（如 v1）
            'X-API-Version' => ['description' => 'API 版本（分版本文档导出时写死为该文件版本）', 'required' => true, 'type' => 'string'],
        ],
        'groups' => [
            'Api' => [
                'X-Tenant-Id' => ['description' => '租户ID', 'required' => false, 'type' => 'integer'],
                'X-Company-Id' => ['description' => '公司ID', 'required' => false, 'type' => 'integer'],
                'X-User-Id' => ['description' => '用户ID', 'required' => false, 'type' => 'integer'],
            ],
            'Admin' => [
                // Admin 与 Api 不同的头写在这里；不需要的头不要放进 shared
                // 'X-Admin-Id' => ['description' => '管理员ID', 'required' => false, 'type' => 'integer'],
            ],
        ],
    ],

    'security' => [],

    'route' => [
        'enable' => (bool) env('OPENAPI_ROUTE_ENABLE', true),
        // 全量合并 OpenAPI（Apifox 数据源 URL 用这个）
        'index_path' => '/openapi.json',
        // 版本列表索引
        'versions_path' => '/openapi/versions.json',
        'json_path' => '/openapi/{version}.json',
        'yaml_path' => '/openapi/{version}.yaml',
        'mode' => env('OPENAPI_ROUTE_MODE', 'generate'),
    ],
];
