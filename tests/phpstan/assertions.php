<?php

// Type-level checks of the public API, analysed (not run) by PHPStan:
// `vendor/bin/phpstan analyse` includes this file.

declare(strict_types=1);

use Lettermint\Lettermint;
use Lettermint\Types\AnalyticsResponse;
use Lettermint\Types\DomainListData;
use Lettermint\Types\DomainMutationResponse;
use Lettermint\Types\InboundRuleListResponse;
use Lettermint\Types\InboundRuleMutationResponse;
use Lettermint\Types\ListDomainsResponse;
use Lettermint\Types\PendingSendMailResponse;
use Lettermint\Types\ProjectApiToken;
use Lettermint\Types\ProjectApiTokenCreatedResponse;
use Lettermint\Types\ProjectTrackingDomain;
use Lettermint\Types\ProjectTrackingDomainVerificationResponse;
use Lettermint\Types\RetryWebhookDeliveryResponse;
use Lettermint\Types\SendMailResponse;
use Lettermint\Types\TeamApiToken;
use Lettermint\Types\TeamApiTokenCreatedResponse;
use Lettermint\Types\TeamInviteData;
use Lettermint\Types\TeamRoleData;
use Lettermint\Types\TestWebhookResponse;
use Lettermint\Types\WebhookEvent;
use Lettermint\Types\WebhookMutationResponse;
use Lettermint\Types\WebhookScope;
use Lettermint\Types\WebhookSecretResponse;
use Lettermint\Webhook;

use function PHPStan\Testing\assertType;

function lettermintTypeAssertions(Lettermint $lettermint): void
{
    $sent = $lettermint->emails->send(['from' => 'a@example.test', 'to' => ['b@example.test'], 'subject' => 'Hi']);
    assertType(SendMailResponse::class, $sent);
    assertType('string', $sent->message_id);
    assertType('string', $sent->status);
    assertType('string|null', $sent->scheduled_at);
    assertType('list<Lettermint\Types\SendMailResponse>', $lettermint->emails->sendBatch([]));
    assertType('list<Lettermint\Types\SendMailResponse>', $lettermint->emails->sendBatch([
        ['from' => 'a@example.test', 'to' => ['b@example.test'], 'subject' => 'Hi', 'idempotency_key' => 'k1'],
        $lettermint->emails->compose()->from('a@example.test')->idempotencyKey('k2'),
    ], idempotencyKey: 'batch'));
    assertType(SendMailResponse::class, $lettermint->emails->compose()->from('a@example.test')->send(idempotencyKey: 'k'));

    $page = $lettermint->domains->list(['page' => ['size' => 30], 'filter' => ['status' => 'verified'], 'sort' => ['-created_at']]);
    assertType(ListDomainsResponse::class, $page);
    assertType('list<Lettermint\Types\DomainListData>', $page->data);
    assertType('string|null', $page->next_cursor);
    foreach ($lettermint->domains->iterate() as $domain) {
        assertType(DomainListData::class, $domain);
    }
    foreach ($page as $item) {
        assertType(DomainListData::class, $item);
    }

    foreach ($lettermint->analyticsPages(['metrics' => ['delivered'], 'include' => ['breakdown'], 'group_by' => ['recipient_domain']]) as $analytics) {
        assertType(AnalyticsResponse::class, $analytics);
        assertType('list<Lettermint\Types\AnalyticsBreakdownRow>|null', $analytics->data->breakdown);
        assertType('string|null', $analytics->pagination->next_cursor);
    }

    assertType('list<Lettermint\Types\DomainDnsRecordData>|null', $lettermint->domains->retrieve('d')->dns_records);
    assertType('string', $lettermint->messages->html('m'));
    assertType(PendingSendMailResponse::class, $lettermint->messages->resend('m', ['recipients' => ['a@example.test']], 'k'));
    assertType('string|null', $lettermint->messages->retrieve('m')->resent_from_message_id);
    assertType('string|null', $lettermint->routes->retrieve('r')->inbound_route_domain);
    $route = $lettermint->routes->create('p', ['name' => 'Inbound', 'route_type' => 'inbound', 'inbound_unmatched_action' => 'reject', 'inbound_quarantine_malware' => false])->data;
    assertType('string|null', $route->inbound_unmatched_action);
    assertType('bool|null', $route->inbound_quarantine_malware);
    $lettermint->routes->update('r', ['inbound_settings' => ['inbound_unmatched_action' => 'quarantine', 'inbound_quarantine_malware' => true]]);
    $malware = $lettermint->messages->retrieve('m')->malware;
    assertType('Lettermint\Types\MessageMalwareData|null', $malware);
    assertType('list<string>|null', $malware?->signatures);
    assertType('list<Lettermint\Types\MessageMalwareDetectionData>|null', $malware?->detections);
    assertType('float|int|null', $lettermint->stats->retrieve(['from' => '2026-11-01', 'to' => '2026-11-30'])->totals->complaint_rate);
    $rules = $lettermint->routes->inboundRules->list('r');
    assertType(InboundRuleListResponse::class, $rules);
    assertType('list<Lettermint\Types\InboundRule>', $rules->data);
    $rule = $lettermint->routes->inboundRules->create('r', ['action' => 'allow', 'senders' => ['partner.example'], 'position' => 1]);
    assertType(InboundRuleMutationResponse::class, $rule);
    assertType('list<Lettermint\Types\InboundRuleSender>', $rule->data->senders);
    assertType('string|null', $rule->data->last_matched_at);
    assertType(InboundRuleMutationResponse::class, $lettermint->routes->inboundRules->update('r', 'rule', ['senders' => ['new.example']]));
    assertType(InboundRuleMutationResponse::class, $lettermint->routes->inboundRules->update('r', 'rule'));
    assertType('string', $lettermint->routes->inboundRules->delete('r', 'rule')->message);
    assertType(RetryWebhookDeliveryResponse::class, $lettermint->webhooks->deliveries->retry('w', 'd'));
    assertType('string', $lettermint->webhooks->deliveries->retry('w', 'd')->delivery_id);
    assertType('string|null', $lettermint->webhooks->deliveries->retrieve('w', 'd')->next_retry_at);
    $invite = $lettermint->team->invites->create(['email' => 'a@example.test', 'role_id' => 'r', 'project_access' => ['scope' => 'selected', 'project_ids' => ['p']]]);
    assertType(TeamInviteData::class, $invite);
    assertType('string', $invite->role->name);
    assertType('list<Lettermint\Types\TeamInviteData>', $lettermint->team->invites->list(['page' => ['size' => 10]])->data);
    foreach ($lettermint->team->invites->iterate() as $pending) {
        assertType(TeamInviteData::class, $pending);
    }
    assertType('string', $lettermint->team->invites->revoke('i')->message);
    $role = $lettermint->team->createRole(['name' => 'Support', 'description' => null, 'permissions' => ['messages:read']]);
    assertType(TeamRoleData::class, $role);
    assertType('string|null', $role->description);
    assertType(TeamRoleData::class, $lettermint->team->duplicateRole('r', ['name' => 'Copy']));
    assertType('string', $lettermint->team->deleteRole('r', ['replacement_role_id' => 'r2'])->message);
    assertType('string', $lettermint->team->members->remove('u')->message);
    assertType('list<Lettermint\Types\TeamMemberData>', $lettermint->team->members->list(['filter' => ['project_id' => 'p']])->data);
    $projectToken = $lettermint->projects->apiTokens->create('p', ['name' => 'Production', 'short_token' => true]);
    assertType(ProjectApiTokenCreatedResponse::class, $projectToken);
    assertType('string', $projectToken->data->token);
    assertType('Lettermint\Types\SmtpCredentials|null', $projectToken->smtp);
    assertType('list<Lettermint\Types\ProjectApiToken>', $lettermint->projects->apiTokens->list('p', ['page' => ['size' => 10], 'sort' => ['-created_at']])->data);
    foreach ($lettermint->projects->apiTokens->iterate('p') as $token) {
        assertType(ProjectApiToken::class, $token);
    }
    assertType('string', $lettermint->projects->apiTokens->delete('p', 't')->message);
    $teamToken = $lettermint->team->apiTokens->create(['name' => 'Terraform', 'abilities' => ['read:projects'], 'expires_at' => null]);
    assertType(TeamApiTokenCreatedResponse::class, $teamToken);
    assertType('string', $teamToken->data->token);
    assertType('list<string>', $teamToken->data->abilities);
    assertType('string|null', $teamToken->data->expires_at);
    assertType('list<Lettermint\Types\TeamApiToken>', $lettermint->team->apiTokens->list(['page' => ['size' => 10]])->data);
    foreach ($lettermint->team->apiTokens->iterate() as $token) {
        assertType(TeamApiToken::class, $token);
    }
    $updatedToken = $lettermint->team->apiTokens->update('t', ['name' => 'Renamed', 'abilities' => ['read:projects']]);
    assertType(TeamApiToken::class, $updatedToken);
    assertType('list<string>', $updatedToken->abilities);
    assertType(TeamApiToken::class, $lettermint->team->apiTokens->update('t'));
    assertType('string', $lettermint->team->apiTokens->delete('t')->message);
    $upgrade = $lettermint->domains->startDkimUpgrade('d');
    assertType(DomainMutationResponse::class, $upgrade);
    assertType('Lettermint\Types\DomainDkimTransition|null', $upgrade->data->dkim_transition);
    assertType('string|null', $upgrade->data->dkim_transition?->completes_after);
    assertType(DomainMutationResponse::class, $lettermint->domains->cancelDkimUpgrade('d'));
    assertType(DomainMutationResponse::class, $lettermint->domains->activateDkimUpgrade('d'));
    assertType(DomainMutationResponse::class, $lettermint->domains->rotateDkimKey('d'));
    $reactivated = $lettermint->domains->reactivate('d');
    assertType(DomainMutationResponse::class, $reactivated);
    assertType('string|null', $reactivated->data->deactivated_at);
    assertType('string|null', $lettermint->domains->list()->data[0]->deactivated_at);
    $created = $lettermint->domains->create(['domain' => 'acme.com', 'dkim_selector_prefix' => 'acme']);
    assertType('string|null', $created->dkim_selector_prefix);
    assertType(WebhookSecretResponse::class, $lettermint->webhooks->create(['name' => 'Hook', 'url' => 'https://example.test/hook', 'events' => ['message.sent'], 'scope' => WebhookScope::EXCEPT_PROJECTS, 'project_ids' => ['p']]));
    assertType(WebhookMutationResponse::class, $lettermint->webhooks->update('w', ['scope' => WebhookScope::EXCEPT_ROUTES, 'route_ids' => ['r']]));
    assertType(TestWebhookResponse::class, $lettermint->webhooks->test('w'));
    assertType(TestWebhookResponse::class, $lettermint->webhooks->test('w', null));
    $sample = $lettermint->webhooks->test('w', ['event' => WebhookEvent::MESSAGE_DELIVERED, 'email' => 'jane@example.test']);
    assertType(TestWebhookResponse::class, $sample);
    assertType('string', $sample->delivery_id);
    assertType(TestWebhookResponse::class, $lettermint->webhooks->test('w', ['email' => null]));
    $tracking = $lettermint->projects->trackingDomain->retrieve('p');
    assertType(ProjectTrackingDomain::class, $tracking);
    assertType('string|null', $tracking->domain);
    assertType('bool', $tracking->verified);
    assertType(ProjectTrackingDomain::class, $lettermint->projects->trackingDomain->update('p', ['domain' => 'track.example.test'])->data);
    $verification = $lettermint->projects->trackingDomain->verify('p');
    assertType(ProjectTrackingDomainVerificationResponse::class, $verification);
    assertType('bool', $verification->data->temporary_error);
    assertType('string|null', $verification->data->found_cname);
    assertType('Lettermint\Types\ProjectTrackingDomain|null', $lettermint->projects->retrieve('p')->tracking_domain);
    assertType('string', (new Webhook('whsec_x'))->verify('{}', [])->event);
}
