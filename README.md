# Lettermint PHP SDK

[![Latest Version on Packagist](https://img.shields.io/packagist/v/lettermint/lettermint-php.svg?style=flat-square)](https://packagist.org/packages/lettermint/lettermint-php)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/lettermint/lettermint-php/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/lettermint/lettermint-php/actions?query=workflow%3Arun-tests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/lettermint/lettermint-php.svg?style=flat-square)](https://packagist.org/packages/lettermint/lettermint-php)
[![Join our Discord server](https://img.shields.io/discord/1305510095588819035?logo=discord&logoColor=eee&label=Discord&labelColor=464ce5&color=0D0E28&cacheSeconds=43200)](https://lettermint.co/r/discord)

The official PHP SDK for [Lettermint](https://lettermint.co): send email, manage your team's resources through the Team API, and verify webhooks. For Laravel, use [lettermint/lettermint-laravel](https://github.com/lettermint/lettermint-laravel), which builds on this SDK.

Upgrading from 2.x? Read [UPGRADE.md](UPGRADE.md).

## Requirements

- PHP 8.2 or later
- Guzzle 7.15.2 or later, or Guzzle 8

## Installation

```bash
composer require lettermint/lettermint-php
```

## Quick start

Create a client with a project sending token and send an email:

```php
use Lettermint\Lettermint;

$lettermint = new Lettermint(sendingToken: getenv('LETTERMINT_PROJECT_TOKEN'));

$result = $lettermint->emails->send([
    'from' => 'Acme <hello@acme.com>',
    'to' => ['jane@example.com'],
    'subject' => 'Welcome to Acme',
    'html' => '<p>Thanks for signing up.</p>',
    'text' => 'Thanks for signing up.',
]);

echo $result->message_id, ' ', $result->status; // "…", "pending"
```

## Tokens

Lettermint has two kinds of API tokens:

| Argument | Token | Used by | Sent as |
| --- | --- | --- | --- |
| `sendingToken` | Project sending token (`lm_…`) | `$lettermint->emails` | `x-lettermint-token` header |
| `teamToken` | Team API token (`lm_team_…`) | Every other part (domains, messages, projects, …) | `Authorization: Bearer` header |

Pass one or both as named arguments:

```php
$lettermint = new Lettermint(
    sendingToken: getenv('LETTERMINT_PROJECT_TOKEN'),
    teamToken: getenv('LETTERMINT_TEAM_TOKEN'),
);
```

Each part uses its own token and never falls back to the other one. If the token a method needs is missing, the method throws a `LettermintConfigException` that names the argument (`domains.list needs teamToken; …`) before any request. `$lettermint->ping()` uses the team token when it is set, otherwise the sending token. `messages->reschedule()`, `messages->cancel()` and `messages->resend()` accept either token in the same way.

You can also pass a single token as the first argument. The SDK chooses its type by the format: `lm_team_` followed by letters and digits is a team token, and `lm_` followed by letters and digits is a sending token. Any other value, such as an SSO verification token (`lm_sso_…`) or an empty string, throws a `LettermintConfigException`; pass `sendingToken:` or `teamToken:` explicitly in that case.

```php
$lettermint = new Lettermint(getenv('LETTERMINT_TOKEN'));
$lettermint = new Lettermint(getenv('LETTERMINT_TOKEN'), timeout: 10);
```

Error messages never contain the token.

### Options

| Argument | Default | Description |
| --- | --- | --- |
| `sendingToken` | | Project sending token. |
| `teamToken` | | Team API token. |
| `baseUrl` | `https://api.lettermint.co/v1` | API base URL, including its path. |
| `timeout` | `30` | Request timeout in seconds. It covers connecting, sending and reading the whole response. |
| `httpClient` | a new `GuzzleHttp\Client` | A Guzzle client, for example with a proxy or a test handler. The SDK still disables redirects and sets the timeout on every request. |

The client holds no per-request state, so create it once and share it, also in long-running workers such as Octane, Horizon or Symfony Messenger.

## Sending email

### The email builder

`$lettermint->emails->compose()` returns an immutable builder. Every setter returns a new builder and leaves the original unchanged, so you can keep a base builder and reuse it:

```php
$welcome = $lettermint->emails->compose()
    ->from('Acme <hello@acme.com>')
    ->subject('Welcome to Acme')
    ->tags([['name' => 'campaign', 'value' => 'welcome']]);

$welcome->to('jane@example.com')->html('<p>Hi Jane</p>')->send();
$welcome->to('john@example.com')->html('<p>Hi John</p>')->send();
```

When you build an email over several statements, keep the returned builder:

```php
$email = $lettermint->emails->compose()->from('hello@acme.com')->to($user->email)->subject('Your invoice');
if ($user->accountant !== null) {
    $email = $email->cc($user->accountant);
}
$email->html($invoiceHtml)->send();
```

Builder methods:

| Method | Description |
| --- | --- |
| `from($address)` | Sender, for example `Acme <hello@acme.com>`. |
| `to(...$addresses)`, `cc(...)`, `bcc(...)`, `replyTo(...)` | Replace the recipient list. |
| `subject($text)` | Subject line. |
| `html($html)`, `text($text)` | Bodies. `null` removes one. |
| `headers($headers)` | Custom email headers. |
| `metadata($metadata)` | Data stored with the message, not added as headers. |
| `tags([['name' => …, 'value' => …]])`, `tag($name)` | Name/value tags, and the legacy single tag (`null` removes it). |
| `route($slug)` | The route to send through. |
| `scheduledAt($when)` | Delivery time: a `DateTimeInterface`, ISO 8601, or English such as `tomorrow 9am`. `null` removes it. |
| `settings(['track_opens' => …, 'track_clicks' => …, 'tls' => …])` | Per-email settings that override the route. |
| `sandboxResult($result)` | The result a Sandbox project simulates. |
| `attach($attachment)` | Adds an `Attachment`, or an array in the API's format. |
| `idempotencyKey($key)` | The email's idempotency key in `sendBatch()` (1 to 255 characters). `send()` rejects a builder with one; use `send(idempotencyKey: …)`. `null` removes it. |
| `send(idempotencyKey: …)` | Sends the email. The builder can be sent again. |
| `build()` | Returns the message in the API's format. |

`$lettermint->emails->compose($message)` starts a builder from an existing message array.

### Arrays

`$lettermint->emails->send()` takes the message in the API's format (`reply_to`, `scheduled_at`, `sandbox_result`, …). PHPStan and IDEs know the shape as `SendMailRequest`:

```php
$lettermint->emails->send([
    'from' => 'Acme <hello@acme.com>',
    'to' => ['jane@example.com'],
    'reply_to' => ['support@acme.com'],
    'subject' => 'Your order has shipped',
    'html' => $html,
    'metadata' => ['order_id' => '1234'],
]);
```

### Batch sending

Send up to 500 emails in one request. The list may mix arrays and builders. The result is a list with one `SendMailResponse` per email:

```php
$results = $lettermint->emails->sendBatch([
    ['from' => 'hello@acme.com', 'to' => ['jane@example.com'], 'subject' => 'Hi Jane', 'text' => 'Hello'],
    $welcome->to('john@example.com')->html('<p>Hi John</p>'),
]);
```

Give each email an `idempotency_key` (1 to 255 characters, unique within the batch) to retry a batch safely. If an email with the same key and content was accepted in the last 24 hours, the API returns its original result and does not send it again. Reusing a key with different content rejects the whole batch with a `ConflictException` (`IDEMPOTENCY_CONFLICT`), and nothing is sent:

```php
$results = $lettermint->emails->sendBatch([
    ['from' => 'hello@acme.com', 'to' => ['jane@example.com'], 'subject' => 'Hi Jane', 'text' => 'Hello', 'idempotency_key' => 'welcome-jane'],
    $welcome->to('john@example.com')->html('<p>Hi John</p>')->idempotencyKey('welcome-john'),
]);
```

Emails are accepted in order. When one fails, the emails before it may already be accepted. The `ApiException` then lists them in `$e->details['accepted']`, each with its `index` in the batch and its `message_id`.

### Idempotency

Pass an idempotency key to make retries safe. The API processes a key once, so a retry with the same key does not send the email again. The key applies only to the call it is passed to.

```php
$lettermint->emails->send($message, idempotencyKey: "order-{$order->id}-confirmation");
$builder->send(idempotencyKey: 'welcome-jane');
$lettermint->emails->sendBatch($messages, idempotencyKey: 'newsletter-2026-10');
```

The SDK never retries on its own.

### Scheduling

```php
$result = $lettermint->emails->compose()
    ->from('hello@acme.com')
    ->to('jane@example.com')
    ->subject('Your trial ends tomorrow')
    ->text('…')
    ->scheduledAt(new DateTimeImmutable('+1 day'))
    ->send();

if ($result->status === \Lettermint\Types\MessageStatus::SCHEDULED) {
    echo $result->scheduled_at;
}

$lettermint->messages->reschedule($result->message_id, ['scheduled_at' => '2026-10-20T09:00:00Z']);
$lettermint->messages->cancel($result->message_id);
```

### Resending

`messages->resend()` sends the stored content of a sent message again, as a new message with its own ID. Leave out `recipients` to resend to every original recipient. A message can be resent while its content is retained (the API answers 410 once it is not), at most 5 times in 24 hours.

```php
$resent = $lettermint->messages->resend($messageId);
$resent = $lettermint->messages->resend($messageId, ['recipients' => ['jane@example.com']], idempotencyKey: "resend-{$messageId}");

echo $resent->message_id; // the new message
```

### Sandbox

In a Sandbox project, nothing is delivered. Choose the simulated result per email:

```php
$result = $lettermint->emails->compose()
    ->from('hello@acme.com')
    ->to('jane@example.com')
    ->subject('Test')
    ->text('Test')
    ->sandboxResult('hard_bounced')
    ->send();

var_dump($result->sandbox, $result->sandbox_result); // true, "hard_bounced"
```

### Tags

`tags()` accepts up to 20 case-sensitive name/value tags (19 when the legacy `tag()` is also set). Names match `^[A-Za-z0-9_-]{1,32}$`, may not start with `__lettermint` and must be unique. Values match `^[A-Za-z0-9_-]{1,64}$`. The SDK checks this before the request and throws `LettermintValidationException`. Because builders are immutable, a rejected tag leaves the builder unchanged.

### Attachments

`Attachment` takes raw bytes and base64-encodes them for you:

```php
use Lettermint\Attachment;

$lettermint->emails->compose()
    ->from('billing@acme.com')
    ->to('jane@example.com')
    ->subject('Your invoice')
    ->html('<img src="cid:logo"> Your invoice is attached.')
    ->attach(Attachment::fromPath('/path/to/invoice.pdf', contentType: 'application/pdf'))
    ->attach(new Attachment('report.csv', $csvBytes, 'text/csv'))
    ->attach(Attachment::fromBase64('logo.png', $logoBase64, contentId: 'logo'))
    ->send();
```

In a message array, attachments use the API's format with base64 content: `['filename' => 'invoice.pdf', 'content' => base64_encode($pdf)]`, or `Attachment::fromPath(...)->toArray()`.

`$lettermint->blockedFileTypes()` lists the extensions and MIME types the API rejects.

## Team API

With a team token, the client manages domains, messages, projects, routes, statistics, suppressions, the team and webhooks:

```php
$lettermint = new Lettermint(teamToken: getenv('LETTERMINT_TEAM_TOKEN'));

$domain = $lettermint->domains->create(['domain' => 'acme.com']);
$lettermint->domains->verifyDnsRecords($domain->id);

$project = $lettermint->projects->create(['name' => 'Production']);
echo $project->api_token; // the new project's sending token, shown once

$stats = $lettermint->stats->retrieve(['from' => '2026-10-01', 'to' => '2026-10-31']);
echo $stats->totals->complaint_rate; // spam complaints per delivered email, or null
$html = $lettermint->messages->html('message-id');
```

| Property | Methods |
| --- | --- |
| `domains` | `list`, `iterate`, `create`, `retrieve`, `delete`, `verifyDnsRecords`, `verifyDnsRecord`, `updateProjects`, `reactivate`, `startDkimUpgrade`, `cancelDkimUpgrade`, `activateDkimUpgrade`, `rotateDkimKey` |
| `messages` | `list`, `iterate`, `retrieve`, `events`, `iterateEvents`, `source`, `html`, `text`, `reschedule`, `cancel`, `resend`, `process` |
| `projects` | `list`, `iterate`, `create`, `retrieve`, `update`, `delete`, `rotateToken` |
| `projects->reportForwarding` | `retrieve`, `update`, `delete`, `verify`, `resendCode` |
| `projects->trackingDomain` | `retrieve`, `update`, `delete`, `verify` |
| `projects->apiTokens` | `list($projectId)`, `iterate($projectId)`, `create($projectId, …)`, `delete($projectId, $tokenId)` |
| `routes` | `list($projectId)`, `iterate($projectId)`, `create($projectId, …)`, `retrieve`, `update`, `delete`, `verifyInboundDomain` |
| `routes->inboundRules` | `list($routeId)`, `create($routeId, …)`, `update($routeId, $ruleId, …)`, `delete($routeId, $ruleId)` |
| `stats` | `retrieve` |
| `suppressions` | `list`, `iterate`, `create`, `delete` |
| `team` | `retrieve`, `update`, `usage`, `roles`, `retrieveRole`, `createRole`, `updateRole`, `deleteRole`, `duplicateRole` |
| `team->members` | `list`, `iterate`, `retrieve`, `updateAssignment`, `remove` |
| `team->invites` | `list`, `iterate`, `retrieve`, `create`, `update`, `revoke` |
| `team->apiTokens` | `list`, `iterate`, `create`, `update`, `delete` |
| `webhooks` | `list`, `iterate`, `create`, `retrieve`, `update`, `delete`, `test`, `regenerateSecret` |
| `webhooks->deliveries` | `list($webhookId)`, `iterate($webhookId)`, `retrieve($webhookId, $deliveryId)`, `retry($webhookId, $deliveryId)` |
| (root) | `ping`, `analytics`, `analyticsPages`, `blockedFileTypes` |

A domain that is not verified for 30 days becomes inactive: `deactivated_at` is set, Lettermint removes its DKIM records, the domain cannot send, and verifying its DNS records throws a `ConflictException` (409, `DOMAIN_INACTIVE`). `domains->reactivate()` starts verification again, with a new 30 days. For a domain with managed DKIM it creates two new DKIM CNAME records: update them in your DNS, because the old targets no longer exist. A domain with a DKIM TXT record keeps its record. Calling it for an active domain changes nothing. A domain that cannot be reactivated throws a `ValidationException` (422, `DOMAIN_REACTIVATION_UNAVAILABLE`):

```php
$domain = $lettermint->domains->retrieve('domain-id');
if ($domain->deactivated_at !== null) {
    $domain = $lettermint->domains->reactivate('domain-id')->data;
    // update the DKIM CNAME records in $domain->dns_records in your DNS, then verify them
}
```

`domains->startDkimUpgrade()` moves a domain with a DKIM TXT record (`dkim_mode` `legacy_txt`) to managed DKIM. The domain's `dns_records` then list two new DKIM CNAME records with `verification_scope` `migration`; add them to your DNS, and the old TXT record keeps signing in the meantime. `dkim_transition` shows where the upgrade is. When its `state` is `ready_to_activate`, `activateDkimUpgrade()` starts a grace period in which both keys are published; the upgrade completes at `completes_after`, after which you can remove the TXT record. `cancelDkimUpgrade()` stops an upgrade before its grace period. `rotateDkimKey()` replaces the key of a managed DKIM domain early, without DNS changes (Lettermint also rotates keys on a schedule). A domain that is not in the right state throws a `ValidationException` (422):

```php
use Lettermint\Types\DkimTransitionPhase;

$domain = $lettermint->domains->startDkimUpgrade('domain-id')->data;
// ... add the new CNAME records, then later:
$domain = $lettermint->domains->retrieve('domain-id');
if ($domain->dkim_transition?->state === DkimTransitionPhase::READY_TO_ACTIVATE) {
    $lettermint->domains->activateDkimUpgrade('domain-id');
}
```

`projects->apiTokens->create()` creates a Project API token (a sending token for the project). The response holds the token's value once (`data->token`), so store it right away; `list()` and `iterate()` return the tokens without their values. Use the token to send through the API, or as the SMTP password when SMTP is enabled for the project (`smtp` then holds the host, ports and username). `delete()` makes a token stop working immediately:

```php
$created = $lettermint->projects->apiTokens->create('project-id', ['name' => 'Production']);
$token = $created->data->token; // shown once
$lettermint->projects->apiTokens->delete('project-id', $created->data->id);
```

`projects->trackingDomain->update()` sets the domain that open and click tracking links of the project use, on plans that include custom tracking domains. Add a CNAME record for it that points to `cname_target`. Lettermint checks the record in the background, or `verify()` checks it now; tracking links keep using the Lettermint tracking domain until it is verified. When the check fails, `verify()` throws a `ValidationException` (422) whose `body` holds the outcome. `delete()` goes back to the Lettermint tracking domain:

```php
use Lettermint\Exceptions\ValidationException;
use Lettermint\Types\ProjectTrackingDomainVerificationResponse;

$tracking = $lettermint->projects->trackingDomain->update('project-id', ['domain' => 'track.acme.com'])->data;
echo $tracking->cname_target; // point a CNAME record for track.acme.com here

try {
    $lettermint->projects->trackingDomain->verify('project-id');
} catch (ValidationException $e) {
    $outcome = is_array($e->body) ? ProjectTrackingDomainVerificationResponse::from($e->body) : null;
    // $outcome?->data->found_cname, $outcome?->data->temporary_error
}
```

An inbound route quarantines a message in which the malware scanner finds malware, whatever its spam score; the message's `malware` lists the signatures that matched (`signatures`, and `detections` with the `kind`, `platform` and `family` of each). Set `inbound_quarantine_malware` to `false` on `routes->create()` or `routes->update()` to process such messages like any other; the `message.inbound` webhook still names the malware. `inbound_unmatched_action` decides what happens to messages that no inbound rule of the route matches: `spam_filter` (the default) lets the spam threshold decide, `quarantine` holds them and `reject` refuses them during the SMTP transaction:

```php
use Lettermint\Types\InboundUnmatchedAction;

$lettermint->routes->update('route-id', [
    'inbound_unmatched_action' => InboundUnmatchedAction::QUARANTINE,
    'inbound_quarantine_malware' => true,
]);

$malware = $lettermint->messages->retrieve('message-id')->malware; // null when no malware was found
```

`routes->inboundRules` manages the inbound rules of an inbound route. A rule allows, quarantines or rejects the email of a list of senders, each an email address or a domain (which also covers its subdomains). The rules are checked in order, and the first rule that matches the From address of a message decides it; messages that no rule matches follow the route's `inbound_unmatched_action`. `allow` skips the spam threshold, but only for senders that pass DMARC, or aligned DKIM or SPF. `reject` refuses the message during the SMTP transaction with a 550 reply; it is not stored or billed. A route has up to 50 rules and 1,000 senders together. `create()` adds a rule below the others unless you give a `position`; `update()` changes only the fields you send, and `senders` replaces the rule's senders. A sender can be in only one rule with the same action; a duplicate throws a `ValidationException` (422):

```php
use Lettermint\Types\InboundRuleAction;

$rule = $lettermint->routes->inboundRules->create('route-id', [
    'action' => InboundRuleAction::ALLOW,
    'senders' => ['partner.example', 'ceo@client.example'],
])->data;

$lettermint->routes->inboundRules->update('route-id', $rule->id, ['position' => 1]);
foreach ($lettermint->routes->inboundRules->list('route-id')->data as $rule) {
    echo $rule->position, ' ', $rule->action, ' ', count($rule->senders), PHP_EOL;
}
$lettermint->routes->inboundRules->delete('route-id', $rule->id);
```

`team->members->list()` and `iterate()` take `['filter' => ['project_id' => …]]` to return only the members who can access that project: members with access to all projects and members selected for it. `team->members->remove()` removes a member from the team; the Owner cannot be removed.

`team->invites->create()` sends the invitation email; the team needs a free seat, and the Owner role cannot be assigned. `team->invites->update()` replaces the email, role and project access of a pending invite and sends a new email only when the address changes:

```php
$invite = $lettermint->team->invites->create([
    'email' => 'jane@acme.com',
    'role_id' => 'role-id',
    'project_access' => ['scope' => 'selected', 'project_ids' => ['project-id']],
]);
$lettermint->team->invites->revoke($invite->id);
```

`team->apiTokens->create()` creates a Team API token. The new token can only have abilities that the requesting token has; it copies the requesting token's IP allowlist and can't outlive it (`expires_at` defaults to the requesting token's expiry). The response holds the token's value once (`data->token`), so store it right away; `list()` and `iterate()` return the tokens without their values. `update()` renames a token or replaces its full list of abilities; a token can only change tokens whose abilities it also has, and only to abilities it has. `delete()` makes a token stop working immediately; a token can only delete tokens whose abilities it also has:

```php
$created = $lettermint->team->apiTokens->create([
    'name' => 'Terraform',
    'abilities' => ['read:projects', 'write:projects'],
    'expires_at' => '2027-01-01T00:00:00Z',
]);
$token = $created->data->token; // shown once
$lettermint->team->apiTokens->update($created->data->id, ['abilities' => ['read:projects']]);
$lettermint->team->apiTokens->delete($created->data->id);
```

`team->createRole()` creates a custom role, on plans that include custom roles; the permissions must include everything they depend on. `team->updateRole()` replaces a custom role's name, description and permissions, and `team->duplicateRole()` copies a role under a new name. Built-in roles cannot be changed or deleted. A role that is still assigned to members, invites or SCIM groups needs a replacement role when you delete it:

```php
use Lettermint\Types\RbacPermission;

$role = $lettermint->team->createRole([
    'name' => 'Support',
    'description' => 'Reads messages.',
    'permissions' => [RbacPermission::MESSAGES_READ],
]);
$lettermint->team->deleteRole($role->id, ['replacement_role_id' => 'other-role-id']);
```

`webhooks->test()` sends a test delivery to a webhook. Without a body it sends a `webhook.test` event. Pass `event` to send a sample of one of the webhook's events instead, with the shape of the real event, and `email` to choose the address in it (the recipient of an outbound message event, the sender of an inbound event, or the suppressed address of a suppression event). A sample has `"test": true` and IDs that do not exist in Lettermint:

```php
use Lettermint\Types\WebhookEvent;

$lettermint->webhooks->test('webhook-id'); // webhook.test
$lettermint->webhooks->test('webhook-id', [
    'event' => WebhookEvent::MESSAGE_DELIVERED,
    'email' => 'jane@example.com',
]);
```

`webhooks->deliveries->retry()` sends a delivery's original payload to the webhook again now; when the delivery cannot be retried, it throws a `ConflictException` whose `errorCode` says why.

### Responses

Responses are read-only objects from `Lettermint\Types`, such as `DomainData`, `MessageData` and `SendMailResponse`. Their fields have PHPStan types and IDE completion:

```php
$message = $lettermint->messages->retrieve('message-id');
echo $message->subject;
foreach ($message->to ?? [] as $recipient) {
    echo $recipient->email;
}
$message['subject'];   // array access works too
$message->toArray();   // the JSON as the API sent it
$message->has('spam_score'); // whether an optional field is present
```

Fields and enum values that this SDK version does not know yet pass through: read them with `$object['field']` or `$object->get('field')`. Enums are open: a status the API adds later is returned as it is. The enum classes, such as `MessageStatus` and `WebhookEvent`, have one constant per known value; give `match` expressions a `default` arm.

### Query parameters and pagination

Query parameters are nested arrays. The SDK sends them in the API's bracket syntax (`page[size]=30&filter[status]=verified&sort=-created_at`):

```php
$page = $lettermint->domains->list([
    'page' => ['size' => 30],
    'filter' => ['status' => 'verified'],
    'sort' => ['-created_at'],
]);

echo count($page), ' ', $page->next_cursor;
$next = $lettermint->domains->list(['page' => ['size' => 30, 'cursor' => $page->next_cursor]]);
```

A page (`CursorPage`) has `data`, `next_cursor` and `hasMore()`, and you can `foreach` over it. Every list also has an `iterate()` method, a generator that follows `next_cursor` until the last page and requests a page only when you get to it:

```php
foreach ($lettermint->messages->iterate(['filter' => ['status' => 'hard_bounced']]) as $message) {
    echo $message->id, ' ', $message->subject, PHP_EOL;
}
```

### Analytics

`$lettermint->analytics($query)` runs one analytics query. `metrics` is the only required field; by default the API returns a summary of the last 30 days:

```php
$result = $lettermint->analytics([
    'metrics' => ['delivered', 'bounced', 'delivery_rate'],
    'from' => '2026-10-01',
    'to' => '2026-10-31',
    'timezone' => 'Europe/Amsterdam',
]);

var_dump($result->data->summary?->metrics->delivery_rate); // 0.9836, or null when there is no data
var_dump($result->meta->partial, $result->meta->effective_to);
```

Add `include` to ask for a `time_series` or a `breakdown`. A breakdown needs `group_by`, and the API returns its rows in pages of `limit` (at most 200). `analyticsPages()` follows `pagination.next_cursor` for you. It is a generator that yields one whole `AnalyticsResponse` per request, so each page keeps its `meta` and `pagination`:

```php
$query = [
    'metrics' => ['delivered', 'bounced'],
    'include' => ['breakdown'],
    'group_by' => ['recipient_domain'],
    'sort' => ['metric' => 'bounced', 'direction' => 'desc'],
    'limit' => 200,
];

$rows = [];
foreach ($lettermint->analyticsPages($query) as $page) {
    array_push($rows, ...($page->data->breakdown ?? []));
    if ($page->pagination->truncated) {
        error_log('More groups exist than the API ranks.');
    }
}
```

A cursor expires 60 seconds after its response, so read the next page promptly. An expired cursor throws a `ValidationException` with `errors['cursor']`; run the query again to start over.

A few things to know when you read a response:

- A metric is `null` when the API cannot measure it for that row or bucket, and a rate is `null` when its denominator is zero. `0` means a measured zero.
- `data->summary`, `data->time_series` and `data->breakdown` are present only when `include` asks for them. `previous`, `change` and `meta->comparison` are present only with `compare`. An absent field reads as `null`.
- `smtp_response_group` can be used in `group_by` but not as a filter dimension.
- Analytics can answer `503` or `504` when a query takes too long or the service is busy. Both throw a `ServerException`; see [Errors](#errors).

## Errors

Every exception the SDK throws extends `Lettermint\Exceptions\LettermintException`:

| Class | When | Properties |
| --- | --- | --- |
| `ApiException` | Any 4xx or 5xx JSON (or empty) response | `status`, `errorCode`, `getMessage()`, `details`, `body` |
| `AuthenticationException` | 401 | |
| `PermissionException` | 403 | |
| `NotFoundException` | 404 | |
| `ConflictException` | 409 | |
| `ValidationException` | 422 | `errors` (field errors) |
| `RateLimitException` | 429 | `retryAfter` (seconds) |
| `ServerException` | 5xx | `retryAfter` (seconds, when the API sent `Retry-After`) |
| `TimeoutException` | No complete response within the timeout | `timeout` |
| `ConnectionException` | The request failed (DNS, TLS, refused, reset) | |
| `UnexpectedResponseException` | An empty or non-JSON body where JSON was expected, or an error page such as a proxy's HTML 502 | `status`, `bodyExcerpt` |
| `RedirectException` | A 3xx response. Redirects are never followed, so tokens never go elsewhere. | `status` |
| `LettermintConfigException` | A missing or unrecognised token, an invalid option or ID | |
| `LettermintValidationException` | The SDK rejected the request before sending it, such as invalid tags | `field` |
| `WebhookVerificationException` | A webhook delivery is not genuine | `reason` |

The `ApiException` subclasses extend `ApiException`, and `getCode()` returns the HTTP status. `errorCode` and the message come from the API's error body (`{"error": {"code", "message", "details"}}` or `{"message", "errors"}`).

```php
use Lettermint\Exceptions\ApiException;
use Lettermint\Exceptions\RateLimitException;
use Lettermint\Exceptions\TimeoutException;
use Lettermint\Exceptions\ValidationException;

try {
    $lettermint->emails->send($message, idempotencyKey: $key);
} catch (ValidationException $e) {
    report($e->getMessage(), $e->errors);
} catch (RateLimitException $e) {
    sleep($e->retryAfter ?? 1); // then retry with the same idempotency key
} catch (TimeoutException $e) {
    // The outcome is unknown. Retry with the same idempotency key.
} catch (ApiException $e) {
    report($e->status, $e->errorCode, $e->getMessage());
}
```

Exceptions never contain request headers or tokens. The SDK keeps tokens in `SensitiveParameterValue` objects and marks token arguments with `#[\SensitiveParameter]`, so `var_dump()`, `print_r()`, `var_export()`, `json_encode()` and stack traces show them as redacted or not at all. Clients, builders and webhook verifiers cannot be serialized.

## Webhooks

Verify each webhook delivery before you trust it. Use the webhook's signing secret (`whsec_…`), not an API token, and pass the **raw** request body: the signature covers the exact bytes, so decoding and re-encoding the JSON breaks it.

```php
use Lettermint\Exceptions\WebhookVerificationException;
use Lettermint\Webhook;

$webhook = new Webhook(getenv('LETTERMINT_WEBHOOK_SECRET'));

try {
    $payload = $webhook->verify($request->getContent(), $request->headers);
} catch (WebhookVerificationException $e) {
    return new Response('Invalid signature', 400);
}

echo $payload->event; // "message.delivered"
$payload->data;      // the event data
```

`verify($rawBody, $headers)` takes the headers as an array (`['X-Lettermint-Signature' => '…']`, or lists of values as from `$request->headers->all()`), a Symfony or Laravel `HeaderBag`, or a PSR-7 message. Header names are case-insensitive. It requires `X-Lettermint-Signature` and `X-Lettermint-Delivery`, checks the HMAC-SHA256 signature with a constant-time comparison, checks that the delivery timestamp equals the signed one and is within the tolerance, and returns a `WebhookPayload` (`id`, `event`, `timestamp`, `data`, and `toArray()` for the whole payload). Otherwise it throws `WebhookVerificationException` with a `reason`: `signature_header_missing`, `signature_header_malformed`, `delivery_header_missing`, `delivery_timestamp_mismatch`, `timestamp_out_of_tolerance`, `signature_mismatch`, `body_invalid` or `payload_invalid` (constants on the exception class).

With PSR-7:

```php
$payload = $webhook->verify((string) $request->getBody(), $request);
```

The default tolerance is 300 seconds in either direction. Change it with `new Webhook($secret, tolerance: 60)`. `0` accepts only the current second; it does not disable the check. A valid signature does not prevent a repeated delivery within the tolerance, so track `$payload->id` if you must not process an event twice. If the headers are not at hand, call `$webhook->verifySignature($rawBody, $signatureHeader, $deliveryHeader)`.

## Development

```bash
composer install
composer test
composer analyse
composer format
```

`src/Types/` is generated by the private [SDK generator](https://github.com/lettermint/sdk-generator). Do not edit it by hand. With a checkout of the generator, `composer generate` regenerates the files and `composer generate:check` verifies them; set `LETTERMINT_SDK_GENERATOR` to the checkout (default `../sdk-generator`). Without the generator, as in CI, `composer generate:check` only verifies the generated headers.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Bjarn Bronsveld](https://github.com/bjarn)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
