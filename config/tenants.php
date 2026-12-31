<?php


/**
 * Env vars for the tenant/branding system — see config/tenants.php (single source of truth
 * per tenant) and config/tenants/tenantPattern.md (full mechanism writeup).
 *
 * @var string      APP_TENANT           Active tenant slug (default: fateh). Selects the config/tenants.php entry that drives every key below.
 *
 * Optional per-deployment overrides — set ONLY to override the active tenant's own value; leave unset to use the tenant's value as-is:
 * @var string|null APP_NAME
 * @var string|null APP_NAME_EN
 * @var string|null APP_NAME_ALT
 * @var string|null APP_ORGANIZATION
 * @var string|null APP_ORGANIZATION_EN
 * @var string|null APP_SLOGAN
 * @var string|null APP_SLOGAN_EN
 * @var string|null COMPANY_LOGO
 * @var string|null APP_LOGO_LIGHT
 * @var string|null APP_LOGO_DARK
 * @var string|null APP_FAVICON
 * @var string|null APP_BACKGROUND_IMAGE
 * @var string|null APP_OFFICE_PHONE
 * @var string|null APP_INSTAGRAM
 * @var string|null APP_LINKEDIN
 * @var string|null      AI_ASSISTANT_URL     Overrides the active tenant's own 'ai.assistant.url' key.
 * @var bool|string|null AI_ASSISTANT_ACCESS  Overrides the active tenant's own 'ai.assistant.access' key (true|false|'lock').
 * @var bool|null        AI_DOCUMENT_ACCESS   Overrides the active tenant's own 'ai.document.access' key.
 * @var bool|null        AI_DOCUMENT_AI       Overrides the active tenant's own 'ai.document.ai' key.
 * @var bool|null        AI_DOCUMENT_CHAT     Overrides the active tenant's own 'ai.document.chat' key.
 * @var string|null      APP_OFF              Comma-separated module ids and 'module:view' keys to hide; when set it replaces the active tenant's own 'modules' map.
 *
 * Each tenant may carry an optional 'modules' map: 'modules' => ['reservation' => false, 'status:chart' => false].
 * Keys are module ids from config/modules.php or 'module:view' keys; false hides it, true (or an unlisted key)
 * leaves it on, so a missing key never needs a tenant edit and a sub-tenant can set true to un-hide.
 * A list of department codes is a pilot: 'forms' => ['PBS', 'PS', 'BS'] shows it only to those departments and developers.
 * Small tools have no registry entry: 'radio' => false, 'calculator' => false, 'stopwatch' => false hide the tool's
 * menu item and floating panel. 'auth:sibling' => false hides the login card's sibling-apps flip (its list is the
 * tenant's top-level 'sibling' => tenantSiblings('<slug>', [...]); logos are matched by name in resources/assets/img/<slug>/sibling/).
 *
 * Per-tenant plan-tier flags live in each tenant's 'ai' group below (not env vars by default). 'ai' nests one
 * array per AI feature:
 * 'ai' => ['assistant' => [...], 'document' => [...]].
 * - 'assistant' => ['access' => true|false|'lock', 'lang' => ...] is the chat assistant widget. A tenant that omits
 *   'access' behaves as false — the widget renders nothing. true shows the full working widget. 'lock' shows the
 *   header icon with a lock badge and an "upgrade your plan" toast on click, but never opens the actual chat panel.
 * - 'document' => ['access' => bool, 'modules' => [...], 'ai' => bool, 'chat' => bool] is the Document AI engine bridge: 'access'
 *   switches the whole bridge (and Smart search, no AI), 'modules' lists the module keys sent to the engine
 *   (e.g. ['dms']), 'ai' switches AI find (token cost) independently, 'chat' switches the document chat (a separate later module, token cost; nothing reads it yet). Missing keys behave as off/empty.
 *
 * Each tenant nests related settings into eight groups rather than ~24 flat sibling keys — see
 * config/tenants/tenantPattern.md's "Nested tenant setting groups" section for what belongs in each and why:
 * 'app' (the SaaS product's own identity: name/slogan/logo/favicon), 'company' (the actual tenant
 * organization's identity — distinct from 'app', see that section for why they were never the same
 * thing despite the old flat 'company_name' key actually meaning "app name, alternate form" —
 * 'company' also nests 'social' (instagram/linkedin), since social links belong to the real
 * organization, not the product), 'background', 'videos', 'backdrop', 'logo_display'
 * (reverse/use-company-logo behavior flags), 'ai' (nests 'assistant' and 'document'). config/app.php is the sole reader of
 * this nested shape — every other file in the app keeps reading the same flat config('app.*') keys
 * it always has.
 */

return collect(glob(__DIR__ . '/tenants/*.php'))
    ->filter(fn(string $file) => preg_match('/^_?[a-z0-9-]+\.php$/', basename($file)))
    ->mapWithKeys(fn(string $file) => [basename($file, '.php') => require $file])
    ->pipe(fn($tenants) => $tenants
        ->except('_base')
        ->map(fn(array $tenant) => array_replace_recursive($tenants['_base'], $tenant))
    )
    ->all();
