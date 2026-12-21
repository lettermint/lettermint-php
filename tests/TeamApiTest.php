<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Lettermint\ApiObject;
use Lettermint\Exceptions\ApiException;
use Lettermint\Exceptions\ConflictException;
use Lettermint\Exceptions\LettermintConfigException;
use Lettermint\Exceptions\NotFoundException;
use Lettermint\Exceptions\PermissionException;
use Lettermint\Exceptions\UnexpectedResponseException;
use Lettermint\Exceptions\ValidationException;
use Lettermint\Lettermint;
use Lettermint\Tests\Support\RecordedRequest;
use Lettermint\Types\ApiTokenSource;
use Lettermint\Types\DkimMode;
use Lettermint\Types\DkimTransitionPhase;
use Lettermint\Types\DkimTransitionType;
use Lettermint\Types\DnsVerificationScope;
use Lettermint\Types\DomainData;
use Lettermint\Types\DomainDkimTransition;
use Lettermint\Types\DomainDnsRecordData;
use Lettermint\Types\DomainListData;
use Lettermint\Types\DomainMutationResponse;
use Lettermint\Types\InboundMalwareKind;
use Lettermint\Types\InboundRule;
use Lettermint\Types\InboundRuleAction;
use Lettermint\Types\InboundRuleListResponse;
use Lettermint\Types\InboundRuleMutationResponse;
use Lettermint\Types\InboundRuleSender;
use Lettermint\Types\InboundSenderType;
use Lettermint\Types\InboundUnmatchedAction;
use Lettermint\Types\ListProjectApiTokensResponse;
use Lettermint\Types\ListTeamApiTokensResponse;
use Lettermint\Types\ListTeamInvitesResponse;
use Lettermint\Types\MessageData;
use Lettermint\Types\MessageEventData;
use Lettermint\Types\MessageEventType;
use Lettermint\Types\MessageListData;
use Lettermint\Types\MessageMalwareData;
use Lettermint\Types\MessageMalwareDetectionData;
use Lettermint\Types\MessageResponse;
use Lettermint\Types\Operations;
use Lettermint\Types\PendingSendMailResponse;
use Lettermint\Types\ProjectApiToken;
use Lettermint\Types\ProjectApiTokenCreatedResponse;
use Lettermint\Types\ProjectApiTokenSecret;
use Lettermint\Types\ProjectListData;
use Lettermint\Types\ProjectTrackingDomain;
use Lettermint\Types\ProjectTrackingDomainMutationResponse;
use Lettermint\Types\ProjectTrackingDomainVerification;
use Lettermint\Types\ProjectTrackingDomainVerificationResponse;
use Lettermint\Types\RbacConflictCode;
use Lettermint\Types\RbacPermission;
use Lettermint\Types\RetryWebhookDeliveryResponse;
use Lettermint\Types\RouteData;
use Lettermint\Types\RouteListData;
use Lettermint\Types\SendMailResponse;
use Lettermint\Types\SmtpCredentials;
use Lettermint\Types\StatsTotalsData;
use Lettermint\Types\SuppressedRecipientData;
use Lettermint\Types\TeamApiToken;
use Lettermint\Types\TeamApiTokenCreatedResponse;
use Lettermint\Types\TeamApiTokenSecret;
use Lettermint\Types\TeamInviteData;
use Lettermint\Types\TeamInviteDataRole;
use Lettermint\Types\TeamMemberData;
use Lettermint\Types\TeamMemberProjectAccessData;
use Lettermint\Types\TeamRoleData;
use Lettermint\Types\TestWebhookResponse;
use Lettermint\Types\WebhookDeliveryData;
use Lettermint\Types\WebhookDeliveryListData;
use Lettermint\Types\WebhookDeliveryStatus;
use Lettermint\Types\WebhookEvent;
use Lettermint\Types\WebhookListData;
use Lettermint\Types\WebhookScope;

const IDS = [
    'domainId' => 'domain/1',
    'recordId' => 'record 1',
    'messageId' => 'message?1',
    'projectId' => 'project#1',
    'routeId' => 'route_1',
    'ruleId' => 'rule/1',
    'suppressionId' => 'suppression_1',
    'userId' => 'user/id',
    'inviteId' => 'invite/1',
    'roleId' => 'role/1',
    'tokenId' => 'token/1',
    'webhookId' => 'webhook_1',
    'deliveryId' => 'delivery_1',
];

/**
 * Operations with an optional request body that operationCalls() calls without
 * one, so that no body is sent.
 */
const CALLS_WITHOUT_OPTIONAL_BODY = [
    'POST /webhooks/{webhookId}/test',
];

/**
 * Every operation of the API, called through its public SDK method.
 *
 * @return array<string, Closure(Lettermint): mixed>
 */
function operationCalls(): array
{
    $ids = IDS;

    return [
        'DELETE /domains/{domainId}' => fn (Lettermint $l) => $l->domains->delete($ids['domainId']),
        'DELETE /domains/{domainId}/dkim/upgrade' => fn (Lettermint $l) => $l->domains->cancelDkimUpgrade($ids['domainId']),
        'DELETE /projects/{projectId}' => fn (Lettermint $l) => $l->projects->delete($ids['projectId']),
        'DELETE /projects/{projectId}/api-tokens/{tokenId}' => fn (Lettermint $l) => $l->projects->apiTokens->delete($ids['projectId'], $ids['tokenId']),
        'DELETE /projects/{projectId}/report-forwarding' => fn (Lettermint $l) => $l->projects->reportForwarding->delete($ids['projectId']),
        'DELETE /projects/{projectId}/tracking-domain' => fn (Lettermint $l) => $l->projects->trackingDomain->delete($ids['projectId']),
        'DELETE /routes/{routeId}' => fn (Lettermint $l) => $l->routes->delete($ids['routeId']),
        'DELETE /routes/{routeId}/inbound-rules/{ruleId}' => fn (Lettermint $l) => $l->routes->inboundRules->delete($ids['routeId'], $ids['ruleId']),
        'DELETE /suppressions/{suppressionId}' => fn (Lettermint $l) => $l->suppressions->delete($ids['suppressionId']),
        'DELETE /team/api-tokens/{tokenId}' => fn (Lettermint $l) => $l->team->apiTokens->delete($ids['tokenId']),
        'DELETE /team/invites/{inviteId}' => fn (Lettermint $l) => $l->team->invites->revoke($ids['inviteId']),
        'DELETE /team/members/{userId}' => fn (Lettermint $l) => $l->team->members->remove($ids['userId']),
        'DELETE /team/roles/{roleId}' => fn (Lettermint $l) => $l->team->deleteRole($ids['roleId']),
        'DELETE /webhooks/{webhookId}' => fn (Lettermint $l) => $l->webhooks->delete($ids['webhookId']),
        'GET /blocked-file-types' => fn (Lettermint $l) => $l->blockedFileTypes(),
        'GET /domains' => fn (Lettermint $l) => $l->domains->list(),
        'GET /domains/{domainId}' => fn (Lettermint $l) => $l->domains->retrieve($ids['domainId']),
        'GET /messages' => fn (Lettermint $l) => $l->messages->list(),
        'GET /messages/{messageId}' => fn (Lettermint $l) => $l->messages->retrieve($ids['messageId']),
        'GET /messages/{messageId}/events' => fn (Lettermint $l) => $l->messages->events($ids['messageId']),
        'GET /messages/{messageId}/html' => fn (Lettermint $l) => $l->messages->html($ids['messageId']),
        'GET /messages/{messageId}/source' => fn (Lettermint $l) => $l->messages->source($ids['messageId']),
        'GET /messages/{messageId}/text' => fn (Lettermint $l) => $l->messages->text($ids['messageId']),
        'GET /ping' => fn (Lettermint $l) => $l->ping(),
        'GET /projects' => fn (Lettermint $l) => $l->projects->list(),
        'GET /projects/{projectId}' => fn (Lettermint $l) => $l->projects->retrieve($ids['projectId']),
        'GET /projects/{projectId}/api-tokens' => fn (Lettermint $l) => $l->projects->apiTokens->list($ids['projectId']),
        'GET /projects/{projectId}/report-forwarding' => fn (Lettermint $l) => $l->projects->reportForwarding->retrieve($ids['projectId']),
        'GET /projects/{projectId}/tracking-domain' => fn (Lettermint $l) => $l->projects->trackingDomain->retrieve($ids['projectId']),
        'GET /projects/{projectId}/routes' => fn (Lettermint $l) => $l->routes->list($ids['projectId']),
        'GET /routes/{routeId}' => fn (Lettermint $l) => $l->routes->retrieve($ids['routeId']),
        'GET /routes/{routeId}/inbound-rules' => fn (Lettermint $l) => $l->routes->inboundRules->list($ids['routeId']),
        'GET /stats' => fn (Lettermint $l) => $l->stats->retrieve(['from' => '2026-01-01', 'to' => '2026-01-31']),
        'GET /suppressions' => fn (Lettermint $l) => $l->suppressions->list(),
        'GET /team' => fn (Lettermint $l) => $l->team->retrieve(),
        'GET /team/api-tokens' => fn (Lettermint $l) => $l->team->apiTokens->list(),
        'GET /team/invites' => fn (Lettermint $l) => $l->team->invites->list(),
        'GET /team/invites/{inviteId}' => fn (Lettermint $l) => $l->team->invites->retrieve($ids['inviteId']),
        'GET /team/members' => fn (Lettermint $l) => $l->team->members->list(),
        'GET /team/members/{userId}' => fn (Lettermint $l) => $l->team->members->retrieve($ids['userId']),
        'GET /team/roles' => fn (Lettermint $l) => $l->team->roles(),
        'GET /team/roles/{roleId}' => fn (Lettermint $l) => $l->team->retrieveRole($ids['roleId']),
        'GET /team/usage' => fn (Lettermint $l) => $l->team->usage(),
        'GET /webhooks' => fn (Lettermint $l) => $l->webhooks->list(),
        'GET /webhooks/{webhookId}' => fn (Lettermint $l) => $l->webhooks->retrieve($ids['webhookId']),
        'GET /webhooks/{webhookId}/deliveries' => fn (Lettermint $l) => $l->webhooks->deliveries->list($ids['webhookId']),
        'GET /webhooks/{webhookId}/deliveries/{deliveryId}' => fn (Lettermint $l) => $l->webhooks->deliveries->retrieve($ids['webhookId'], $ids['deliveryId']),
        'PATCH /messages/{messageId}' => fn (Lettermint $l) => $l->messages->reschedule($ids['messageId'], ['scheduled_at' => '2026-10-01T09:00:00Z']),
        'PATCH /routes/{routeId}/inbound-rules/{ruleId}' => fn (Lettermint $l) => $l->routes->inboundRules->update($ids['routeId'], $ids['ruleId'], ['action' => 'reject']),
        'POST /analytics' => fn (Lettermint $l) => $l->analytics(['metrics' => ['accepted']]),
        'POST /domains' => fn (Lettermint $l) => $l->domains->create(['domain' => 'example.test']),
        'POST /domains/{domainId}/dkim/rotate' => fn (Lettermint $l) => $l->domains->rotateDkimKey($ids['domainId']),
        'POST /domains/{domainId}/dkim/upgrade' => fn (Lettermint $l) => $l->domains->startDkimUpgrade($ids['domainId']),
        'POST /domains/{domainId}/dkim/upgrade/activate' => fn (Lettermint $l) => $l->domains->activateDkimUpgrade($ids['domainId']),
        'POST /domains/{domainId}/dns-records/verify' => fn (Lettermint $l) => $l->domains->verifyDnsRecords($ids['domainId']),
        'POST /domains/{domainId}/dns-records/{recordId}/verify' => fn (Lettermint $l) => $l->domains->verifyDnsRecord($ids['domainId'], $ids['recordId']),
        'POST /domains/{domainId}/reactivate' => fn (Lettermint $l) => $l->domains->reactivate($ids['domainId']),
        'POST /messages/{messageId}/cancel' => fn (Lettermint $l) => $l->messages->cancel($ids['messageId']),
        'POST /messages/{messageId}/process' => fn (Lettermint $l) => $l->messages->process($ids['messageId']),
        'POST /messages/{messageId}/resend' => fn (Lettermint $l) => $l->messages->resend($ids['messageId']),
        'POST /projects' => fn (Lettermint $l) => $l->projects->create(['name' => 'Production']),
        'POST /projects/{projectId}/api-tokens' => fn (Lettermint $l) => $l->projects->apiTokens->create($ids['projectId'], ['name' => 'Production']),
        'POST /projects/{projectId}/report-forwarding/resend-code' => fn (Lettermint $l) => $l->projects->reportForwarding->resendCode($ids['projectId']),
        'POST /projects/{projectId}/report-forwarding/verify' => fn (Lettermint $l) => $l->projects->reportForwarding->verify($ids['projectId'], ['code' => '123456']),
        'POST /projects/{projectId}/rotate-token' => fn (Lettermint $l) => $l->projects->rotateToken($ids['projectId']),
        'POST /projects/{projectId}/tracking-domain/verify' => fn (Lettermint $l) => $l->projects->trackingDomain->verify($ids['projectId']),
        'POST /projects/{projectId}/routes' => fn (Lettermint $l) => $l->routes->create($ids['projectId'], ['name' => 'Inbound', 'route_type' => 'inbound']),
        'POST /routes/{routeId}/inbound-rules' => fn (Lettermint $l) => $l->routes->inboundRules->create($ids['routeId'], ['action' => 'allow', 'senders' => ['partner.example']]),
        'POST /routes/{routeId}/verify-inbound-domain' => fn (Lettermint $l) => $l->routes->verifyInboundDomain($ids['routeId']),
        'POST /send' => fn (Lettermint $l) => $l->emails->send(['from' => 'a@example.test', 'to' => ['b@example.test'], 'subject' => 'x']),
        'POST /send/batch' => fn (Lettermint $l) => $l->emails->sendBatch([['from' => 'a@example.test', 'to' => ['b@example.test'], 'subject' => 'x']]),
        'POST /suppressions' => fn (Lettermint $l) => $l->suppressions->create(['reason' => 'manual', 'scope' => 'team', 'emails' => ['blocked@example.test']]),
        'POST /team/api-tokens' => fn (Lettermint $l) => $l->team->apiTokens->create(['name' => 'Terraform', 'abilities' => ['read:projects']]),
        'POST /team/invites' => fn (Lettermint $l) => $l->team->invites->create(['email' => 'jane@example.test', 'role_id' => 'role_1', 'project_access' => ['scope' => 'all']]),
        'POST /team/roles' => fn (Lettermint $l) => $l->team->createRole(['name' => 'Support', 'permissions' => ['messages:read']]),
        'POST /team/roles/{roleId}/duplicate' => fn (Lettermint $l) => $l->team->duplicateRole($ids['roleId'], ['name' => 'Support copy']),
        'POST /webhooks' => fn (Lettermint $l) => $l->webhooks->create(['name' => 'Hook', 'url' => 'https://example.test/hook', 'events' => ['message.sent']]),
        'POST /webhooks/{webhookId}/deliveries/{deliveryId}/retry' => fn (Lettermint $l) => $l->webhooks->deliveries->retry($ids['webhookId'], $ids['deliveryId']),
        'POST /webhooks/{webhookId}/regenerate-secret' => fn (Lettermint $l) => $l->webhooks->regenerateSecret($ids['webhookId']),
        'POST /webhooks/{webhookId}/test' => fn (Lettermint $l) => $l->webhooks->test($ids['webhookId']),
        'PUT /domains/{domainId}/projects' => fn (Lettermint $l) => $l->domains->updateProjects($ids['domainId'], ['project_ids' => ['p']]),
        'PUT /projects/{projectId}' => fn (Lettermint $l) => $l->projects->update($ids['projectId'], ['name' => 'Renamed']),
        'PUT /projects/{projectId}/report-forwarding' => fn (Lettermint $l) => $l->projects->reportForwarding->update($ids['projectId'], ['destination' => 'reports@example.test']),
        'PUT /projects/{projectId}/tracking-domain' => fn (Lettermint $l) => $l->projects->trackingDomain->update($ids['projectId'], ['domain' => 'track.example.test']),
        'PUT /routes/{routeId}' => fn (Lettermint $l) => $l->routes->update($ids['routeId'], ['name' => 'Renamed']),
        'PUT /team' => fn (Lettermint $l) => $l->team->update(['name' => 'Acme']),
        'PUT /team/api-tokens/{tokenId}' => fn (Lettermint $l) => $l->team->apiTokens->update($ids['tokenId'], ['name' => 'Renamed']),
        'PUT /team/invites/{inviteId}' => fn (Lettermint $l) => $l->team->invites->update($ids['inviteId'], ['email' => 'jane@example.test', 'role_id' => 'role_1', 'project_access' => ['scope' => 'all']]),
        'PUT /team/members/{userId}/assignment' => fn (Lettermint $l) => $l->team->members->updateAssignment($ids['userId'], ['role_id' => 'role_1', 'project_access' => ['scope' => 'all']]),
        'PUT /team/roles/{roleId}' => fn (Lettermint $l) => $l->team->updateRole($ids['roleId'], ['name' => 'Support', 'permissions' => ['messages:read']]),
        'PUT /webhooks/{webhookId}' => fn (Lettermint $l) => $l->webhooks->update($ids['webhookId'], ['basic_auth' => null]),
    ];
}

function responseFor(string $key): Response
{
    $response = Operations::ALL[$key]['response'];
    if ($response['type'] === 'empty') {
        return new Response(204);
    }
    if ($response['type'] === 'text') {
        return text(200, 'pong');
    }
    if ($response['type'] === 'SendBatchMailResponse') {
        return json($response['status'][0], [['message_id' => 'm', 'status' => 'pending']]);
    }

    return json($response['status'][0], ['data' => [], 'next_cursor' => null]);
}

describe('operation coverage', function () {
    it('has an SDK method for every operation in the generated table', function () {
        $calls = array_keys(operationCalls());
        $operations = array_keys(Operations::ALL);
        sort($calls);
        sort($operations);
        expect($calls)->toBe($operations)
            ->and($operations)->toHaveCount(91);
        foreach (CALLS_WITHOUT_OPTIONAL_BODY as $key) {
            expect(Operations::ALL[$key]['request']['required'] ?? null)->toBeFalse();
        }
    });

    it('calls the operation with the right method, path, token and result type', function (string $key) {
        $operation = Operations::ALL[$key];
        [$lettermint, $api] = client(fn () => responseFor($key));
        $result = operationCalls()[$key]($lettermint);
        expect($api->requests)->toHaveCount(1);
        $request = $api->last();
        $path = (string) preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => rawurlencode(IDS[$m[1]]), $operation['path']);
        expect($request->method)->toBe($operation['method'])
            ->and(explode('?', $request->url)[0])->toBe(BASE_URL.$path)
            ->and($request->headers['accept'])->toBe('application/json');
        if ($operation['auth'] === 'sending') {
            expect($request->headers['x-lettermint-token'])->toBe(SENDING_TOKEN)
                ->and($request->headers)->not->toHaveKey('authorization');
        } else {
            expect($request->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
                ->and($request->headers)->not->toHaveKey('x-lettermint-token');
        }
        if ($operation['request'] !== null && ! in_array($key, CALLS_WITHOUT_OPTIONAL_BODY, true)) {
            expect($request->headers['content-type'])->toBe('application/json');
        } else {
            expect($request->rawBody)->toBe('')
                ->and($request->headers)->not->toHaveKey('content-type');
        }
        $type = $operation['response']['type'];
        match (true) {
            $type === 'empty' => expect($result)->toBeNull(),
            $type === 'text' => expect($result)->toBe('pong'),
            $type === 'SendBatchMailResponse' => expect($result[0])->toBeInstanceOf(SendMailResponse::class),
            default => expect($result)->toBeInstanceOf(ApiObject::class)
                ->and(get_class($result))->toBe('Lettermint\\Types\\'.$type),
        };
    })->with(array_keys(Operations::ALL));
});

describe('request bodies and options', function () {
    it('sends request bodies as JSON', function () {
        [$lettermint, $api] = client();
        $assignment = ['role_id' => 'role_123', 'project_access' => ['scope' => 'all']];
        $lettermint->team->members->updateAssignment('user/id', $assignment);
        expect($api->last()->json())->toBe($assignment);
        $lettermint->messages->reschedule('message/id', ['scheduled_at' => '2026-08-27T09:00:00Z']);
        expect($api->last()->json())->toBe(['scheduled_at' => '2026-08-27T09:00:00Z']);
    });

    it('sends an Idempotency-Key for processing an inbound message', function () {
        [$lettermint, $api] = client(fn () => json(202, ['data' => ['message_id' => 'm']]));
        $lettermint->messages->process('m', idempotencyKey: 'process-1');
        $lettermint->messages->process('m');
        expect($api->requests[0]->headers['idempotency-key'])->toBe('process-1')
            ->and($api->requests[1]->headers)->not->toHaveKey('idempotency-key');
    });

    it('resends a message to every or to chosen recipients', function () {
        [$lettermint, $api] = client(fn () => json(202, ['message_id' => 'resent-1', 'status' => 'pending']));
        $result = $lettermint->messages->resend('message/id');
        expect($result)->toBeInstanceOf(PendingSendMailResponse::class)
            ->and($result->message_id)->toBe('resent-1')
            ->and($result->status)->toBe('pending')
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/messages/message%2Fid/resend')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->rawBody)->toBe('{}')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key');
        $lettermint->messages->resend('message/id', ['recipients' => ['jane@example.com']]);
        expect($api->last()->rawBody)->toBe('{"recipients":["jane@example.com"]}');
    });

    it('sends an Idempotency-Key for resending a message', function () {
        [$lettermint, $api] = client(fn () => json(202, ['message_id' => 'resent-1', 'status' => 'pending']));
        $lettermint->messages->resend('m', idempotencyKey: 'resend-1');
        $lettermint->messages->resend('m', ['recipients' => ['jane@example.com']], 'resend-2');
        expect($api->requests[0]->headers['idempotency-key'])->toBe('resend-1')
            ->and($api->requests[0]->rawBody)->toBe('{}')
            ->and($api->requests[1]->headers['idempotency-key'])->toBe('resend-2')
            ->and($api->requests[1]->json())->toBe(['recipients' => ['jane@example.com']]);
    });

    it('throws an ApiException when the content of a message to resend is gone', function () {
        [$lettermint] = client(fn () => json(410, ['error' => ['code' => 'MESSAGE_CONTENT_UNAVAILABLE', 'message' => 'The content of this message is no longer retained.']]));
        $error = thrown(fn () => $lettermint->messages->resend('m'));
        expect($error::class)->toBe(ApiException::class)
            ->and($error->status)->toBe(410)
            ->and($error->errorCode)->toBe('MESSAGE_CONTENT_UNAVAILABLE')
            ->and($error->getMessage())->toBe('The content of this message is no longer retained.');
    });

    it('retries a webhook delivery without a body', function () {
        [$lettermint, $api] = client(fn () => json(202, ['message' => 'The delivery is being retried.', 'delivery_id' => 'delivery/1']));
        $result = $lettermint->webhooks->deliveries->retry('webhook/1', 'delivery/1');
        expect($result)->toBeInstanceOf(RetryWebhookDeliveryResponse::class)
            ->and($result->message)->toBe('The delivery is being retried.')
            ->and($result->delivery_id)->toBe('delivery/1')
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/webhooks/webhook%2F1/deliveries/delivery%2F1/retry')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->headers)->not->toHaveKey('content-type')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->rawBody)->toBe('');
    });

    it('throws a ConflictException when a webhook delivery cannot be retried', function () {
        [$lettermint] = client(fn () => json(409, ['error' => ['code' => 'WEBHOOK_DELIVERY_NOT_RETRYABLE', 'message' => 'This delivery cannot be retried.']]));
        $error = thrown(fn () => $lettermint->webhooks->deliveries->retry('w', 'd'));
        expect($error::class)->toBe(ConflictException::class)
            ->and($error)->toBeInstanceOf(ApiException::class)
            ->and($error->status)->toBe(409)
            ->and($error->errorCode)->toBe('WEBHOOK_DELIVERY_NOT_RETRYABLE')
            ->and($error->getMessage())->toBe('This delivery cannot be retried.');
    });

    it('reads when the next automatic retry of a delivery is due', function () {
        [$lettermint] = client(fn () => json(200, ['id' => 'd1', 'next_retry_at' => '2026-10-18T12:00:00+00:00']));
        $delivery = $lettermint->webhooks->deliveries->retrieve('w', 'd1');
        expect($delivery)->toBeInstanceOf(WebhookDeliveryData::class)
            ->and($delivery->next_retry_at)->toBe('2026-10-18T12:00:00+00:00');
        $none = WebhookDeliveryData::from(['id' => 'd2', 'next_retry_at' => null]);
        expect($none->next_retry_at)->toBeNull()
            ->and($none->has('next_retry_at'))->toBeTrue()
            ->and(WebhookDeliveryListData::from(['id' => 'd3'])->next_retry_at)->toBeNull();
    });

    it('keeps the webhook basic-auth state', function (array $state) {
        [$lettermint, $api] = client(fn () => json(200, ['data' => ['has_basic_auth' => true]]));
        $create = ['name' => 'Fixture', 'url' => 'https://example.test/hook', 'events' => ['message.sent'], ...$state];
        expect($lettermint->webhooks->create($create)->data?->has_basic_auth)->toBeTrue()
            ->and($lettermint->webhooks->update('webhook-id', $state)->data?->has_basic_auth)->toBeTrue()
            ->and($api->requests[0]->json())->toBe($create)
            ->and($api->requests[1]->rawBody)->toBe(json_encode($state === [] ? new stdClass : $state));
    })->with([
        'omit' => [[]],
        'set' => [['basic_auth' => ['username' => ' fixture user ', 'password' => '']]],
        'remove' => [['basic_auth' => null]],
    ]);

    it('sends analytics queries and report forwarding payloads', function () {
        $analytics = [
            'metrics' => ['accepted', 'delivered'],
            'include' => ['summary', 'time_series'],
            'interval' => 'day',
            'filters' => [['dimension' => 'project_id', 'operator' => 'eq', 'values' => ['project/id']]],
            'sort' => ['metric' => 'accepted', 'direction' => 'desc'],
            'limit' => 10,
        ];
        [$lettermint, $api] = client(fn () => json(200, ['data' => ['summary' => ['metrics' => ['accepted' => 12, 'delivery_rate' => null]]], 'meta' => ['timezone' => 'UTC']]));
        $result = $lettermint->analytics($analytics);
        expect($result->meta?->timezone)->toBe('UTC')
            ->and($result->data?->summary?->metrics?->accepted)->toBe(12)
            ->and($api->last()->json())->toBe($analytics);
        $lettermint->projects->reportForwarding->update('project/id', ['destination' => 'reports@example.test']);
        expect($api->last()->json())->toBe(['destination' => 'reports@example.test']);
    });

    it('keeps an inbound route domain that is set, null or absent', function (?string $domain, bool $present) {
        $route = [
            'id' => 'route_1', 'project_id' => 'project_1', 'slug' => 'incoming', 'name' => 'Incoming',
            'route_type' => 'inbound', 'is_default' => false, 'created_at' => '2026-10-01T12:00:00Z', 'updated_at' => '2026-10-01T12:00:00Z',
            ...($present ? ['inbound_route_domain' => $domain] : []),
        ];
        [$lettermint] = client(fn () => json(200, $route));
        $result = $lettermint->routes->retrieve('route_1');
        expect($result)->toBeInstanceOf(RouteData::class)
            ->and($result->inbound_route_domain)->toBe($domain)
            ->and($result->has('inbound_route_domain'))->toBe($present)
            ->and($result->toArray())->toBe($route);
    })->with([
        'set' => ['incoming.example.com', true],
        'null' => [null, true],
        'absent' => [null, false],
    ]);
});

const INVITE = [
    'id' => 'invite_1',
    'email' => 'jane@example.test',
    'role' => ['id' => 'role_1', 'name' => 'Developer'],
    'project_access' => ['scope' => 'selected', 'projects' => [['id' => 'project_1', 'name' => 'Production']]],
    'created_at' => '2026-10-20T09:00:00Z',
];

describe('team invites', function () {
    it('invites a person with a role and project access', function () {
        [$lettermint, $api] = client(fn () => json(201, INVITE));
        $body = ['email' => 'jane@example.test', 'role_id' => 'role_1', 'project_access' => ['scope' => 'selected', 'project_ids' => ['project_1']]];
        $invite = $lettermint->team->invites->create($body);
        expect($invite)->toBeInstanceOf(TeamInviteData::class)
            ->and($invite->id)->toBe('invite_1')
            ->and($invite->email)->toBe('jane@example.test')
            ->and($invite->role)->toBeInstanceOf(TeamInviteDataRole::class)
            ->and($invite->role->name)->toBe('Developer')
            ->and($invite->project_access)->toBeInstanceOf(TeamMemberProjectAccessData::class)
            ->and($invite->project_access->scope)->toBe('selected')
            ->and($invite->project_access->projects[0]->id)->toBe('project_1')
            ->and($invite->created_at)->toBe('2026-10-20T09:00:00Z')
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/invites')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->json())->toBe($body);
    });

    it('lists, retrieves, replaces and revokes invites', function () {
        [$lettermint, $api] = client(fn (RecordedRequest $request) => match ($request->method) {
            'GET' => json(200, str_ends_with(explode('?', $request->url)[0], '/team/invites') ? ['data' => [INVITE], 'next_cursor' => 'c2'] : INVITE),
            'PUT' => json(200, ['email' => 'john@example.test'] + INVITE),
            default => json(200, ['message' => 'The invite was revoked.']),
        });

        $page = $lettermint->team->invites->list(['page' => ['size' => 10, 'cursor' => 'c1']]);
        expect($page)->toBeInstanceOf(ListTeamInvitesResponse::class)
            ->and($page->data[0])->toBeInstanceOf(TeamInviteData::class)
            ->and($page->next_cursor)->toBe('c2')
            ->and($api->last()->query)->toBe(['page[size]' => '10', 'page[cursor]' => 'c1']);

        expect($lettermint->team->invites->retrieve('invite/1')->role->id)->toBe('role_1')
            ->and($api->last()->method)->toBe('GET')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/invites/invite%2F1');

        $body = ['email' => 'john@example.test', 'role_id' => 'role_2', 'project_access' => ['scope' => 'all']];
        expect($lettermint->team->invites->update('invite/1', $body)->email)->toBe('john@example.test')
            ->and($api->last()->method)->toBe('PUT')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/invites/invite%2F1')
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->json())->toBe($body);

        $revoked = $lettermint->team->invites->revoke('invite/1');
        expect($revoked)->toBeInstanceOf(MessageResponse::class)
            ->and($revoked->message)->toBe('The invite was revoked.')
            ->and($api->last()->method)->toBe('DELETE')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/invites/invite%2F1')
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type');

        foreach ($api->requests as $request) {
            expect($request->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN);
        }
    });

    it('throws a ConflictException when the team has no free seat', function () {
        [$lettermint] = client(fn () => json(409, ['error' => ['code' => 'stale_resource', 'message' => 'The team has no free seat.']]));
        $error = thrown(fn () => $lettermint->team->invites->create(['email' => 'jane@example.test', 'role_id' => 'role_1', 'project_access' => ['scope' => 'all']]));
        expect($error::class)->toBe(ConflictException::class)
            ->and($error->status)->toBe(409)
            ->and($error->errorCode)->toBe(RbacConflictCode::STALE_RESOURCE)
            ->and($error->getMessage())->toBe('The team has no free seat.');
    });

    it('throws a ValidationException for an invalid invite', function () {
        [$lettermint] = client(fn () => json(422, ['message' => 'The email field must be a valid email address.', 'errors' => ['email' => ['The email field must be a valid email address.']]]));
        $error = thrown(fn () => $lettermint->team->invites->update('invite_1', ['email' => 'nope', 'role_id' => 'role_1', 'project_access' => ['scope' => 'all']]));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->errors)->toBe(['email' => ['The email field must be a valid email address.']]);
    });

    it('rejects an empty invite ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        $body = ['email' => 'jane@example.test', 'role_id' => 'role_1', 'project_access' => ['scope' => 'all']];
        expect(fn () => $lettermint->team->invites->retrieve($id))
            ->toThrow(LettermintConfigException::class, 'team.invites.retrieve: inviteId must be a non-empty string other than "." and "..".')
            ->and(fn () => $lettermint->team->invites->update($id, $body))
            ->toThrow(LettermintConfigException::class, 'team.invites.update: inviteId')
            ->and(fn () => $lettermint->team->invites->revoke($id))
            ->toThrow(LettermintConfigException::class, 'team.invites.revoke: inviteId')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

const ROLE = [
    'id' => 'role_1',
    'name' => 'Support',
    'description' => 'Reads messages and adds suppressions.',
    'system_key' => null,
    'permissions' => ['messages:read', 'suppressions:add'],
    'assignable' => true,
];

describe('team roles', function () {
    it('creates a custom role', function () {
        [$lettermint, $api] = client(fn () => json(201, ROLE));
        $body = ['name' => 'Support', 'description' => 'Reads messages and adds suppressions.', 'permissions' => [RbacPermission::MESSAGES_READ, 'suppressions:add']];
        $role = $lettermint->team->createRole($body);
        expect($role)->toBeInstanceOf(TeamRoleData::class)
            ->and($role->id)->toBe('role_1')
            ->and($role->name)->toBe('Support')
            ->and($role->description)->toBe('Reads messages and adds suppressions.')
            ->and($role->system_key)->toBeNull()
            ->and($role->permissions)->toBe(['messages:read', 'suppressions:add'])
            ->and($role->assignable)->toBeTrue()
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/roles')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->json())->toBe($body);
        $lettermint->team->createRole(['name' => 'Viewer', 'permissions' => []]);
        expect($api->last()->rawBody)->toBe('{"name":"Viewer","permissions":[]}');
    });

    it('reads a role description that is set, null or absent', function (?string $description, bool $present) {
        $role = ['id' => 'role_1', 'name' => 'Support', 'permissions' => [], 'assignable' => true];
        if ($present) {
            $role['description'] = $description;
        }
        [$lettermint, $api] = client(fn () => json(200, $role));
        $result = $lettermint->team->retrieveRole('role/1');
        expect($result)->toBeInstanceOf(TeamRoleData::class)
            ->and($result->description)->toBe($description)
            ->and($result->has('description'))->toBe($present)
            ->and($api->last()->method)->toBe('GET')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/roles/role%2F1')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN);
    })->with([
        'set' => ['Reads messages.', true],
        'null' => [null, true],
        'absent' => [null, false],
    ]);

    it('replaces and duplicates a role', function () {
        [$lettermint, $api] = client(fn (RecordedRequest $request) => json($request->method === 'POST' ? 201 : 200, ROLE));
        $body = ['name' => 'Support', 'description' => null, 'permissions' => ['messages:read']];
        expect($lettermint->team->updateRole('role/1', $body))->toBeInstanceOf(TeamRoleData::class)
            ->and($api->last()->method)->toBe('PUT')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/roles/role%2F1')
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->rawBody)->toBe('{"name":"Support","description":null,"permissions":["messages:read"]}');

        expect($lettermint->team->duplicateRole('role/1', ['name' => 'Support copy'])->name)->toBe('Support')
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/roles/role%2F1/duplicate')
            ->and($api->last()->rawBody)->toBe('{"name":"Support copy"}');
        $lettermint->team->duplicateRole('role/1', ['name' => 'Support copy', 'description' => 'A copy.']);
        expect($api->last()->json())->toBe(['name' => 'Support copy', 'description' => 'A copy.']);

        foreach ($api->requests as $request) {
            expect($request->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN);
        }
    });

    it('deletes a role with or without a replacement role', function () {
        [$lettermint, $api] = client(fn () => json(200, ['message' => 'The role was deleted.']));
        $result = $lettermint->team->deleteRole('role/1');
        expect($result)->toBeInstanceOf(MessageResponse::class)
            ->and($result->message)->toBe('The role was deleted.')
            ->and($api->last()->method)->toBe('DELETE')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/roles/role%2F1')
            ->and($api->last()->query)->toBe([])
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN);
        $lettermint->team->deleteRole('role/1', ['replacement_role_id' => 'role/2']);
        expect($api->last()->url)->toBe(BASE_URL.'/team/roles/role%2F1?replacement_role_id=role%2F2')
            ->and($api->last()->query)->toBe(['replacement_role_id' => 'role/2']);
        $lettermint->team->deleteRole('role/1', ['replacement_role_id' => null]);
        expect($api->last()->url)->toBe(BASE_URL.'/team/roles/role%2F1');
    });

    it('throws a ConflictException for a built-in role', function () {
        [$lettermint] = client(fn () => json(409, ['error' => ['code' => 'built_in_role_immutable', 'message' => 'Built-in roles cannot be changed.']]));
        $error = thrown(fn () => $lettermint->team->updateRole('role_owner', ['name' => 'Boss', 'permissions' => []]));
        expect($error::class)->toBe(ConflictException::class)
            ->and($error->status)->toBe(409)
            ->and($error->errorCode)->toBe(RbacConflictCode::BUILT_IN_ROLE_IMMUTABLE)
            ->and($error->getMessage())->toBe('Built-in roles cannot be changed.');
    });

    it('throws a ValidationException when a replacement role is needed', function () {
        [$lettermint] = client(fn () => json(422, ['message' => 'The replacement role id field is required.', 'errors' => ['replacement_role_id' => ['The replacement role id field is required.']]]));
        $error = thrown(fn () => $lettermint->team->deleteRole('role_1'));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->errors)->toBe(['replacement_role_id' => ['The replacement role id field is required.']]);
    });

    it('rejects an empty role ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->team->retrieveRole($id))
            ->toThrow(LettermintConfigException::class, 'team.retrieveRole: roleId must be a non-empty string other than "." and "..".')
            ->and(fn () => $lettermint->team->updateRole($id, ['name' => 'x', 'permissions' => []]))
            ->toThrow(LettermintConfigException::class, 'team.updateRole: roleId')
            ->and(fn () => $lettermint->team->deleteRole($id))
            ->toThrow(LettermintConfigException::class, 'team.deleteRole: roleId')
            ->and(fn () => $lettermint->team->duplicateRole($id, ['name' => 'x']))
            ->toThrow(LettermintConfigException::class, 'team.duplicateRole: roleId')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

describe('team members', function () {
    it('removes a member', function () {
        [$lettermint, $api] = client(fn () => json(200, ['message' => 'The member was removed.']));
        $result = $lettermint->team->members->remove('user/id');
        expect($result)->toBeInstanceOf(MessageResponse::class)
            ->and($result->message)->toBe('The member was removed.')
            ->and($api->last()->method)->toBe('DELETE')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/members/user%2Fid')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->headers)->not->toHaveKey('content-type')
            ->and($api->last()->rawBody)->toBe('');
    });

    it('throws a ConflictException when the Owner is removed', function () {
        [$lettermint] = client(fn () => json(409, ['error' => ['code' => 'owner_protected', 'message' => 'The Owner cannot be removed.']]));
        $error = thrown(fn () => $lettermint->team->members->remove('owner'));
        expect($error::class)->toBe(ConflictException::class)
            ->and($error->status)->toBe(409)
            ->and($error->errorCode)->toBe(RbacConflictCode::OWNER_PROTECTED)
            ->and($error->getMessage())->toBe('The Owner cannot be removed.');
    });

    it('throws a NotFoundException for an unknown member', function () {
        [$lettermint] = client(fn () => json(404, ['message' => 'Not found.']));
        expect(thrown(fn () => $lettermint->team->members->remove('nobody')))->toBeInstanceOf(NotFoundException::class);
    });

    it('rejects an empty user ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->team->members->remove($id))
            ->toThrow(LettermintConfigException::class, 'team.members.remove: userId must be a non-empty string other than "." and "..".')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);

    it('lists only the members who can access a project', function () {
        $pages = [
            'first' => ['data' => [['id' => 'u1']], 'next_cursor' => 'c2'],
            'c2' => ['data' => [['id' => 'u2']], 'next_cursor' => null],
        ];
        [$lettermint, $api] = client(fn (RecordedRequest $request) => json(200, $pages[$request->query['page[cursor]'] ?? 'first']));
        $page = $lettermint->team->members->list(['filter' => ['project_id' => 'project/1'], 'page' => ['size' => 1]]);
        expect($page->data[0])->toBeInstanceOf(TeamMemberData::class)
            ->and($api->last()->url)->toBe(BASE_URL.'/team/members?filter%5Bproject_id%5D=project%2F1&page%5Bsize%5D=1')
            ->and($api->last()->query)->toBe(['filter[project_id]' => 'project/1', 'page[size]' => '1']);

        $members = iterator_to_array($lettermint->team->members->iterate(['filter' => ['project_id' => 'project/1']]), false);
        expect(array_map(fn (TeamMemberData $member): string => $member->id, $members))->toBe(['u1', 'u2'])
            ->and(array_map(fn (RecordedRequest $r): array => $r->query, array_slice($api->requests, 1)))->toBe([
                ['filter[project_id]' => 'project/1'],
                ['filter[project_id]' => 'project/1', 'page[cursor]' => 'c2'],
            ]);
    });
});

const PROJECT_API_TOKEN = [
    'id' => 'token_1',
    'project_id' => 'project_1',
    'name' => 'Production',
    'short_token' => false,
    'created_via' => 'api',
    'allowed_ips' => [],
    'last_used_at' => null,
    'created_at' => '2026-10-29T09:00:00Z',
];

describe('project API tokens', function () {
    it('creates a token and returns its value with the SMTP settings', function () {
        $created = [
            'data' => ['token' => 'lm_secret_value'] + PROJECT_API_TOKEN,
            'smtp' => ['host' => 'smtp.lettermint.co', 'ports' => [465, 587], 'username' => 'lettermint'],
            'message' => 'The token was created.',
        ];
        [$lettermint, $api] = client(fn () => json(201, $created));
        $result = $lettermint->projects->apiTokens->create('project/1', ['name' => 'Production']);
        expect($result)->toBeInstanceOf(ProjectApiTokenCreatedResponse::class)
            ->and($result->data)->toBeInstanceOf(ProjectApiTokenSecret::class)
            ->and($result->data->token)->toBe('lm_secret_value')
            ->and($result->data->id)->toBe('token_1')
            ->and($result->data->project_id)->toBe('project_1')
            ->and($result->data->short_token)->toBeFalse()
            ->and($result->data->created_via)->toBe(ApiTokenSource::API)
            ->and($result->smtp)->toBeInstanceOf(SmtpCredentials::class)
            ->and($result->smtp?->host)->toBe('smtp.lettermint.co')
            ->and($result->smtp?->ports)->toBe([465, 587])
            ->and($result->message)->toBe('The token was created.')
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/projects/project%2F1/api-tokens')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->rawBody)->toBe('{"name":"Production"}');
        $lettermint->projects->apiTokens->create('project/1', ['name' => 'Printer', 'short_token' => true]);
        expect($api->last()->json())->toBe(['name' => 'Printer', 'short_token' => true]);
    });

    it('returns no SMTP settings when SMTP is disabled for the project', function () {
        [$lettermint] = client(fn () => json(201, ['data' => ['token' => 'lm_secret_value'] + PROJECT_API_TOKEN, 'smtp' => null, 'message' => 'The token was created.']));
        $result = $lettermint->projects->apiTokens->create('project_1', ['name' => 'Production']);
        expect($result->smtp)->toBeNull()
            ->and($result->has('smtp'))->toBeTrue()
            ->and($result->data->token)->toBe('lm_secret_value');
    });

    it('lists, iterates and deletes tokens', function () {
        [$lettermint, $api] = client(fn (RecordedRequest $request) => match ($request->method) {
            'GET' => json(200, ['data' => [PROJECT_API_TOKEN], 'next_cursor' => null]),
            default => json(200, ['message' => 'The token was deleted.']),
        });

        $page = $lettermint->projects->apiTokens->list('project/1', ['page' => ['size' => 10, 'cursor' => 'c1'], 'sort' => ['-created_at']]);
        expect($page)->toBeInstanceOf(ListProjectApiTokensResponse::class)
            ->and($page->data[0])->toBeInstanceOf(ProjectApiToken::class)
            ->and($page->data[0]->name)->toBe('Production')
            ->and($page->data[0]->has('token'))->toBeFalse()
            ->and($api->last()->method)->toBe('GET')
            ->and($api->last()->url)->toStartWith(BASE_URL.'/projects/project%2F1/api-tokens?')
            ->and($api->last()->query)->toBe(['page[size]' => '10', 'page[cursor]' => 'c1', 'sort' => '-created_at']);

        $tokens = iterator_to_array($lettermint->projects->apiTokens->iterate('project/1'), false);
        expect($tokens)->toHaveCount(1)
            ->and($tokens[0])->toBeInstanceOf(ProjectApiToken::class);

        $deleted = $lettermint->projects->apiTokens->delete('project/1', 'token/1');
        expect($deleted)->toBeInstanceOf(MessageResponse::class)
            ->and($deleted->message)->toBe('The token was deleted.')
            ->and($api->last()->method)->toBe('DELETE')
            ->and($api->last()->url)->toBe(BASE_URL.'/projects/project%2F1/api-tokens/token%2F1')
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key');

        foreach ($api->requests as $request) {
            expect($request->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
                ->and($request->headers)->not->toHaveKey('x-lettermint-token');
        }
    });

    it('throws a ValidationException for an invalid token name', function () {
        [$lettermint] = client(fn () => json(422, ['message' => 'The name field is required.', 'errors' => ['name' => ['The name field is required.']]]));
        $error = thrown(fn () => $lettermint->projects->apiTokens->create('project_1', ['name' => '']));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->errors)->toBe(['name' => ['The name field is required.']]);
    });

    it('throws a NotFoundException for an unknown token', function () {
        [$lettermint] = client(fn () => json(404, ['message' => 'Not found.']));
        expect(thrown(fn () => $lettermint->projects->apiTokens->delete('project_1', 'nope')))->toBeInstanceOf(NotFoundException::class);
    });

    it('rejects an empty project or token ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->projects->apiTokens->list($id))
            ->toThrow(LettermintConfigException::class, 'projects.apiTokens.list: projectId must be a non-empty string other than "." and "..".')
            ->and(fn () => $lettermint->projects->apiTokens->iterate($id))
            ->toThrow(LettermintConfigException::class, 'projects.apiTokens.iterate: projectId')
            ->and(fn () => $lettermint->projects->apiTokens->create($id, ['name' => 'x']))
            ->toThrow(LettermintConfigException::class, 'projects.apiTokens.create: projectId')
            ->and(fn () => $lettermint->projects->apiTokens->delete($id, 'token_1'))
            ->toThrow(LettermintConfigException::class, 'projects.apiTokens.delete: projectId')
            ->and(fn () => $lettermint->projects->apiTokens->delete('project_1', $id))
            ->toThrow(LettermintConfigException::class, 'projects.apiTokens.delete: tokenId')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

const TEAM_API_TOKEN = [
    'id' => 'token_1',
    'name' => 'Terraform',
    'abilities' => ['read:projects', 'write:projects'],
    'allowed_ips' => ['203.0.113.0/24'],
    'created_via' => 'api',
    'expires_at' => '2027-01-01T00:00:00Z',
    'last_used_at' => null,
    'created_at' => '2026-10-29T09:00:00Z',
];

describe('team API tokens', function () {
    it('creates a token and returns its value', function () {
        [$lettermint, $api] = client(fn () => json(201, ['data' => ['token' => 'lm_team_secret_value'] + TEAM_API_TOKEN, 'message' => 'The token was created.']));
        $body = ['name' => 'Terraform', 'abilities' => ['read:projects', 'write:projects'], 'expires_at' => '2027-01-01T00:00:00Z'];
        $result = $lettermint->team->apiTokens->create($body);
        expect($result)->toBeInstanceOf(TeamApiTokenCreatedResponse::class)
            ->and($result->data)->toBeInstanceOf(TeamApiTokenSecret::class)
            ->and($result->data->token)->toBe('lm_team_secret_value')
            ->and($result->data->id)->toBe('token_1')
            ->and($result->data->abilities)->toBe(['read:projects', 'write:projects'])
            ->and($result->data->allowed_ips)->toBe(['203.0.113.0/24'])
            ->and($result->data->created_via)->toBe(ApiTokenSource::API)
            ->and($result->data->expires_at)->toBe('2027-01-01T00:00:00Z')
            ->and($result->message)->toBe('The token was created.')
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/api-tokens')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->json())->toBe($body);
        $lettermint->team->apiTokens->create(['name' => 'CI', 'abilities' => ['read:projects']]);
        expect($api->last()->rawBody)->toBe('{"name":"CI","abilities":["read:projects"]}');
        $lettermint->team->apiTokens->create(['name' => 'CI', 'abilities' => [], 'expires_at' => null]);
        expect($api->last()->rawBody)->toBe('{"name":"CI","abilities":[],"expires_at":null}');
    });

    it('lists, iterates and deletes tokens', function () {
        [$lettermint, $api] = client(fn (RecordedRequest $request) => match ($request->method) {
            'GET' => json(200, ['data' => [TEAM_API_TOKEN], 'next_cursor' => null]),
            default => json(200, ['message' => 'The token was deleted.']),
        });

        $page = $lettermint->team->apiTokens->list(['page' => ['size' => 10, 'cursor' => 'c1'], 'sort' => ['name']]);
        expect($page)->toBeInstanceOf(ListTeamApiTokensResponse::class)
            ->and($page->data[0])->toBeInstanceOf(TeamApiToken::class)
            ->and($page->data[0]->abilities)->toBe(['read:projects', 'write:projects'])
            ->and($page->data[0]->has('token'))->toBeFalse()
            ->and($api->last()->method)->toBe('GET')
            ->and($api->last()->url)->toStartWith(BASE_URL.'/team/api-tokens?')
            ->and($api->last()->query)->toBe(['page[size]' => '10', 'page[cursor]' => 'c1', 'sort' => 'name']);

        $tokens = iterator_to_array($lettermint->team->apiTokens->iterate(), false);
        expect($tokens)->toHaveCount(1)
            ->and($tokens[0])->toBeInstanceOf(TeamApiToken::class);

        $deleted = $lettermint->team->apiTokens->delete('token/1');
        expect($deleted)->toBeInstanceOf(MessageResponse::class)
            ->and($deleted->message)->toBe('The token was deleted.')
            ->and($api->last()->method)->toBe('DELETE')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/api-tokens/token%2F1')
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key');

        foreach ($api->requests as $request) {
            expect($request->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
                ->and($request->headers)->not->toHaveKey('x-lettermint-token');
        }
    });

    it('throws a ValidationException for an ability the requesting token does not have', function () {
        [$lettermint] = client(fn () => json(422, ['message' => 'The token cannot grant abilities it does not have.', 'errors' => ['abilities' => ['The token cannot grant abilities it does not have.']]]));
        $error = thrown(fn () => $lettermint->team->apiTokens->create(['name' => 'Admin', 'abilities' => ['*']]));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->errors)->toBe(['abilities' => ['The token cannot grant abilities it does not have.']]);
    });

    it('throws a PermissionException when the token may not delete another token', function () {
        [$lettermint] = client(fn () => json(403, ['message' => 'This action is unauthorized.']));
        $error = thrown(fn () => $lettermint->team->apiTokens->delete('token_1'));
        expect($error::class)->toBe(PermissionException::class)
            ->and($error->status)->toBe(403);
    });

    it('updates a token\'s name and abilities', function () {
        $updated = ['name' => 'Renamed', 'abilities' => ['read:projects']] + TEAM_API_TOKEN;
        [$lettermint, $api] = client(fn () => json(200, $updated));
        $body = ['name' => 'Renamed', 'abilities' => ['read:projects']];
        $result = $lettermint->team->apiTokens->update('token/1', $body);
        expect($result)->toBeInstanceOf(TeamApiToken::class)
            ->and($result->id)->toBe('token_1')
            ->and($result->name)->toBe('Renamed')
            ->and($result->abilities)->toBe(['read:projects'])
            ->and($result->created_via)->toBe(ApiTokenSource::API)
            ->and($result->has('token'))->toBeFalse()
            ->and($api->last()->method)->toBe('PUT')
            ->and($api->last()->url)->toBe(BASE_URL.'/team/api-tokens/token%2F1')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->json())->toBe($body);
        $lettermint->team->apiTokens->update('token_1', ['name' => 'CI']);
        expect($api->last()->rawBody)->toBe('{"name":"CI"}');
        $lettermint->team->apiTokens->update('token_1', ['abilities' => []]);
        expect($api->last()->rawBody)->toBe('{"abilities":[]}');
        $lettermint->team->apiTokens->update('token_1');
        expect($api->last()->rawBody)->toBe('{}')
            ->and($api->last()->headers['content-type'])->toBe('application/json');
    });

    it('throws a PermissionException when the token may not grant an ability', function () {
        [$lettermint] = client(fn () => json(403, ['error' => ['code' => 'ABILITY_NOT_HELD', 'message' => 'The token cannot grant abilities it does not have.']]));
        $error = thrown(fn () => $lettermint->team->apiTokens->update('token_1', ['abilities' => ['*']]));
        expect($error::class)->toBe(PermissionException::class)
            ->and($error->status)->toBe(403)
            ->and($error->errorCode)->toBe('ABILITY_NOT_HELD');
    });

    it('throws a ValidationException for an invalid update', function () {
        [$lettermint] = client(fn () => json(422, ['message' => 'The name field must not be greater than 255 characters.', 'errors' => ['name' => ['The name field must not be greater than 255 characters.']]]));
        $error = thrown(fn () => $lettermint->team->apiTokens->update('token_1', ['name' => str_repeat('x', 256)]));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->errors)->toBe(['name' => ['The name field must not be greater than 255 characters.']]);
    });

    it('rejects an empty token ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->team->apiTokens->delete($id))
            ->toThrow(LettermintConfigException::class, 'team.apiTokens.delete: tokenId must be a non-empty string other than "." and "..".')
            ->and(fn () => $lettermint->team->apiTokens->update($id, ['name' => 'x']))
            ->toThrow(LettermintConfigException::class, 'team.apiTokens.update: tokenId must be a non-empty string other than "." and "..".')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

const DKIM_DOMAIN = [
    'id' => 'domain_1',
    'domain' => 'acme.com',
    'dkim_mode' => 'legacy_txt',
    'rotation_ready' => false,
    'dkim_transition' => ['type' => 'legacy_upgrade', 'state' => 'awaiting_dns', 'completes_after' => null],
    'status_changed_at' => null,
    'dns_records' => [[
        'id' => 'record_1',
        'type' => 'CNAME',
        'hostname' => 'lm1._domainkey',
        'fqdn' => 'lm1._domainkey.acme.com',
        'content' => 'lm1.dkim.lettermint.co',
        'status' => 'pending',
        'purpose' => 'dkim',
        'verification_scope' => 'migration',
        'required_for_verification' => false,
        'verified_at' => null,
        'last_checked_at' => null,
    ]],
    'created_at' => '2026-11-01T09:00:00Z',
];

describe('DKIM upgrade and rotation', function () {
    it('starts, activates and cancels the upgrade and rotates the key', function (string $method, string $httpMethod, string $path, int $status) {
        [$lettermint, $api] = client(fn () => json($status, ['data' => DKIM_DOMAIN, 'message' => 'Done.']));
        $result = $lettermint->domains->{$method}('domain/1');
        expect($result)->toBeInstanceOf(DomainMutationResponse::class)
            ->and($result->data)->toBeInstanceOf(DomainData::class)
            ->and($result->message)->toBe('Done.')
            ->and($api->requests)->toHaveCount(1)
            ->and($api->last()->method)->toBe($httpMethod)
            ->and($api->last()->url)->toBe(BASE_URL.'/domains/domain%2F1'.$path)
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key');
    })->with([
        'start (202)' => ['startDkimUpgrade', 'POST', '/dkim/upgrade', 202],
        'start on a managed domain (200)' => ['startDkimUpgrade', 'POST', '/dkim/upgrade', 200],
        'cancel' => ['cancelDkimUpgrade', 'DELETE', '/dkim/upgrade', 200],
        'activate' => ['activateDkimUpgrade', 'POST', '/dkim/upgrade/activate', 200],
        'rotate' => ['rotateDkimKey', 'POST', '/dkim/rotate', 202],
    ]);

    it('reads the transition and the migration records of the domain', function () {
        [$lettermint] = client(fn () => json(202, ['data' => DKIM_DOMAIN, 'message' => 'The DKIM upgrade started.']));
        $domain = $lettermint->domains->startDkimUpgrade('domain_1')->data;
        expect($domain->dkim_mode)->toBe(DkimMode::LEGACY_TXT)
            ->and($domain->dkim_transition)->toBeInstanceOf(DomainDkimTransition::class)
            ->and($domain->dkim_transition?->type)->toBe(DkimTransitionType::LEGACY_UPGRADE)
            ->and($domain->dkim_transition?->state)->toBe(DkimTransitionPhase::AWAITING_DNS)
            ->and($domain->dkim_transition?->completes_after)->toBeNull()
            ->and($domain->dns_records[0] ?? null)->toBeInstanceOf(DomainDnsRecordData::class)
            ->and($domain->dns_records[0]->verification_scope ?? null)->toBe(DnsVerificationScope::MIGRATION);
    });

    it('reads a rotation in its grace period, and no transition', function () {
        $rotating = ['dkim_mode' => 'managed_cname', 'dkim_transition' => ['type' => 'rotation', 'state' => 'grace_period', 'completes_after' => '2026-11-30T09:00:00Z']] + DKIM_DOMAIN;
        $done = ['dkim_mode' => 'managed_cname', 'dkim_transition' => null] + DKIM_DOMAIN;
        $legacy = DKIM_DOMAIN;
        unset($legacy['dkim_transition']);
        $responses = [$rotating, $done, $legacy];
        [$lettermint] = client(function () use (&$responses) {
            return json(200, ['data' => array_shift($responses), 'message' => 'Done.']);
        });
        $transition = $lettermint->domains->rotateDkimKey('domain_1')->data->dkim_transition;
        expect($transition?->type)->toBe(DkimTransitionType::ROTATION)
            ->and($transition?->state)->toBe(DkimTransitionPhase::GRACE_PERIOD)
            ->and($transition?->completes_after)->toBe('2026-11-30T09:00:00Z')
            ->and($lettermint->domains->activateDkimUpgrade('domain_1')->data->dkim_transition)->toBeNull()
            ->and($lettermint->domains->cancelDkimUpgrade('domain_1')->data->dkim_transition)->toBeNull();
    });

    it('throws a ValidationException when the domain is not in the right state', function () {
        [$lettermint] = client(fn () => json(422, ['error' => ['code' => 'DKIM_UPGRADE_NOT_READY', 'message' => 'The DKIM CNAME records are not verified yet.']]));
        $error = thrown(fn () => $lettermint->domains->activateDkimUpgrade('domain_1'));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->errorCode)->toBe('DKIM_UPGRADE_NOT_READY')
            ->and($error->getMessage())->toBe('The DKIM CNAME records are not verified yet.');
    });

    it('rejects an empty domain ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        foreach (['startDkimUpgrade', 'cancelDkimUpgrade', 'activateDkimUpgrade', 'rotateDkimKey'] as $method) {
            expect(fn () => $lettermint->domains->{$method}($id))
                ->toThrow(LettermintConfigException::class, "domains.{$method}: domainId must be a non-empty string other than \".\" and \"..\".");
        }
        expect($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

describe('domain reactivation', function () {
    it('reactivates a domain without a body', function () {
        $reactivated = ['deactivated_at' => null, 'status' => 'pending_verification'] + DKIM_DOMAIN;
        [$lettermint, $api] = client(fn () => json(200, ['data' => $reactivated, 'message' => 'The domain was reactivated.']));
        $result = $lettermint->domains->reactivate('domain/1');
        expect($result)->toBeInstanceOf(DomainMutationResponse::class)
            ->and($result->message)->toBe('The domain was reactivated.')
            ->and($result->data)->toBeInstanceOf(DomainData::class)
            ->and($result->data->deactivated_at)->toBeNull()
            ->and($result->data->has('deactivated_at'))->toBeTrue()
            ->and($result->data->dns_records[0] ?? null)->toBeInstanceOf(DomainDnsRecordData::class)
            ->and($api->requests)->toHaveCount(1)
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/domains/domain%2F1/reactivate')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key');
    });

    it('throws a ValidationException when the domain cannot be reactivated', function () {
        [$lettermint] = client(fn () => json(422, ['error' => ['code' => 'DOMAIN_REACTIVATION_UNAVAILABLE', 'message' => 'This domain cannot be reactivated.']]));
        $error = thrown(fn () => $lettermint->domains->reactivate('domain_1'));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->errorCode)->toBe('DOMAIN_REACTIVATION_UNAVAILABLE')
            ->and($error->getMessage())->toBe('This domain cannot be reactivated.');
    });

    it('throws a NotFoundException for an unknown domain', function () {
        [$lettermint] = client(fn () => json(404, ['error' => ['code' => 'RESOURCE_NOT_FOUND', 'message' => 'Domain not found.']]));
        expect(thrown(fn () => $lettermint->domains->reactivate('missing'))::class)->toBe(NotFoundException::class);
    });

    it('throws a ConflictException when the DNS records of an inactive domain are verified', function () {
        [$lettermint] = client(fn () => json(409, ['error' => ['code' => 'DOMAIN_INACTIVE', 'message' => 'Reactivate the domain first.']]));
        foreach ([fn () => $lettermint->domains->verifyDnsRecords('domain_1'), fn () => $lettermint->domains->verifyDnsRecord('domain_1', 'record_1')] as $call) {
            $error = thrown($call);
            expect($error::class)->toBe(ConflictException::class)
                ->and($error->status)->toBe(409)
                ->and($error->errorCode)->toBe('DOMAIN_INACTIVE');
        }
    });

    it('reads when a domain became inactive, and its DKIM selector prefix', function () {
        $inactive = ['deactivated_at' => '2026-12-01T00:00:00Z', 'dkim_selector_prefix' => 'acme'] + DKIM_DOMAIN;
        $legacy = DKIM_DOMAIN;
        [$lettermint] = client(fn () => json(200, ['data' => [
            ['id' => 'domain_1', 'domain' => 'acme.com', 'deactivated_at' => '2026-12-01T00:00:00Z'],
            ['id' => 'domain_2', 'domain' => 'example.com'],
        ], 'next_cursor' => null]));
        $domain = DomainData::from($inactive);
        $page = $lettermint->domains->list();
        expect($domain->deactivated_at)->toBe('2026-12-01T00:00:00Z')
            ->and($domain->dkim_selector_prefix)->toBe('acme')
            ->and(DomainData::from($legacy)->deactivated_at)->toBeNull()
            ->and(DomainData::from($legacy)->has('deactivated_at'))->toBeFalse()
            ->and(DomainData::from($legacy)->dkim_selector_prefix)->toBeNull()
            ->and($page->data[0])->toBeInstanceOf(DomainListData::class)
            ->and($page->data[0]->deactivated_at)->toBe('2026-12-01T00:00:00Z')
            ->and($page->data[1]->deactivated_at)->toBeNull();
    });

    it('sends a DKIM selector prefix when a domain is created', function () {
        [$lettermint, $api] = client(fn () => json(201, ['dkim_selector_prefix' => 'acme'] + DKIM_DOMAIN));
        $domain = $lettermint->domains->create(['domain' => 'acme.com', 'dkim_selector_prefix' => 'acme']);
        expect($api->last()->json())->toBe(['domain' => 'acme.com', 'dkim_selector_prefix' => 'acme'])
            ->and($domain->dkim_selector_prefix)->toBe('acme');
        $lettermint->domains->create(['domain' => 'acme.com']);
        expect($api->last()->json())->toBe(['domain' => 'acme.com']);
    });

    it('rejects an empty domain ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->domains->reactivate($id))
            ->toThrow(LettermintConfigException::class, 'domains.reactivate: domainId must be a non-empty string other than "." and "..".')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

describe('webhook test samples', function () {
    it('sends a webhook.test delivery without a body', function () {
        [$lettermint, $api] = client(fn () => json(200, ['message' => 'Test webhook dispatched.', 'delivery_id' => 'delivery_1']));
        $result = $lettermint->webhooks->test('webhook/1');
        expect($result)->toBeInstanceOf(TestWebhookResponse::class)
            ->and($result->message)->toBe('Test webhook dispatched.')
            ->and($result->delivery_id)->toBe('delivery_1')
            ->and($api->requests)->toHaveCount(1)
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/webhooks/webhook%2F1/test')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type');
        $lettermint->webhooks->test('webhook/1', null);
        expect($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type');
    });

    it('sends a sample of an event, with or without an email address', function (array $body, string $json) {
        [$lettermint, $api] = client(fn () => json(200, ['message' => 'Test webhook dispatched.', 'delivery_id' => 'delivery_1']));
        $result = $lettermint->webhooks->test('webhook_1', $body);
        expect($result)->toBeInstanceOf(TestWebhookResponse::class)
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/webhooks/webhook_1/test')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->rawBody)->toBe($json);
    })->with([
        'event and email' => [['event' => WebhookEvent::MESSAGE_DELIVERED, 'email' => 'jane@example.test'], '{"event":"message.delivered","email":"jane@example.test"}'],
        'event only' => [['event' => WebhookEvent::INBOUND_REJECTED], '{"event":"inbound.rejected"}'],
        'email null' => [['event' => WebhookEvent::MESSAGE_SENT, 'email' => null], '{"event":"message.sent","email":null}'],
        'email only' => [['email' => 'jane@example.test'], '{"email":"jane@example.test"}'],
        'empty body' => [[], '{}'],
    ]);

    it('throws a ValidationException for an event the webhook does not send', function () {
        [$lettermint] = client(fn () => json(422, ['message' => 'The selected event is invalid.', 'errors' => ['event' => ['The selected event is invalid.']]]));
        $error = thrown(fn () => $lettermint->webhooks->test('webhook_1', ['event' => WebhookEvent::MESSAGE_HARD_BOUNCED]));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->errors)->toBe(['event' => ['The selected event is invalid.']]);
    });

    it('rejects an empty webhook ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->webhooks->test($id, ['event' => WebhookEvent::MESSAGE_SENT]))
            ->toThrow(LettermintConfigException::class, 'webhooks.test: webhookId must be a non-empty string other than "." and "..".')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

describe('webhook scopes and delivery status', function () {
    it('sends the except_projects and except_routes scopes when a webhook is created or updated', function () {
        [$lettermint, $api] = client(fn () => json(200, ['data' => ['id' => 'webhook_1', 'scope' => 'except_projects']]));
        $create = ['name' => 'Hook', 'url' => 'https://example.test/hook', 'events' => ['message.sent'], 'scope' => WebhookScope::EXCEPT_PROJECTS, 'project_ids' => ['project_1']];
        $lettermint->webhooks->create($create);
        expect($api->last()->json())->toBe($create);
        $update = ['scope' => WebhookScope::EXCEPT_ROUTES, 'route_ids' => ['route_1', 'route_2']];
        $lettermint->webhooks->update('webhook_1', $update);
        expect($api->last()->json())->toBe($update)
            ->and(WebhookScope::VALUES)->toContain('except_projects', 'except_routes');
    });

    it('reads a delivery that failed with a connection error', function () {
        $delivery = WebhookDeliveryData::from(['id' => 'd1', 'status' => 'connection_error']);
        expect($delivery->status)->toBe(WebhookDeliveryStatus::CONNECTION_ERROR);
    });
});

const TRACKING_DOMAIN = [
    'domain' => 'track.acme.com',
    'verified' => false,
    'active' => false,
    'verified_at' => null,
    'last_verification_at' => null,
    'cname_target' => 'track.lettermint.co',
];

const TRACKING_DOMAIN_VERIFICATION = [
    'domain' => 'track.acme.com',
    'verified' => true,
    'verified_at' => '2026-11-26T09:00:00Z',
    'expected_cname' => 'track.lettermint.co',
    'found_cname' => 'track.lettermint.co',
    'temporary_error' => false,
];

describe('project tracking domain', function () {
    it('retrieves the tracking domain', function () {
        [$lettermint, $api] = client(fn () => json(200, TRACKING_DOMAIN));
        $result = $lettermint->projects->trackingDomain->retrieve('project/1');
        expect($result)->toBeInstanceOf(ProjectTrackingDomain::class)
            ->and($result->domain)->toBe('track.acme.com')
            ->and($result->verified)->toBeFalse()
            ->and($result->active)->toBeFalse()
            ->and($result->cname_target)->toBe('track.lettermint.co')
            ->and($api->last()->method)->toBe('GET')
            ->and($api->last()->url)->toBe(BASE_URL.'/projects/project%2F1/tracking-domain')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->rawBody)->toBe('');
    });

    it('reads a project without a custom tracking domain', function () {
        [$lettermint] = client(fn () => json(200, ['domain' => null] + TRACKING_DOMAIN));
        expect($lettermint->projects->trackingDomain->retrieve('project_1')->domain)->toBeNull();
    });

    it('sets the tracking domain', function () {
        [$lettermint, $api] = client(fn () => json(200, ['data' => TRACKING_DOMAIN, 'message' => 'The tracking domain was saved.']));
        $result = $lettermint->projects->trackingDomain->update('project/1', ['domain' => 'track.acme.com']);
        expect($result)->toBeInstanceOf(ProjectTrackingDomainMutationResponse::class)
            ->and($result->data)->toBeInstanceOf(ProjectTrackingDomain::class)
            ->and($result->data->domain)->toBe('track.acme.com')
            ->and($result->message)->toBe('The tracking domain was saved.')
            ->and($api->last()->method)->toBe('PUT')
            ->and($api->last()->url)->toBe(BASE_URL.'/projects/project%2F1/tracking-domain')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->rawBody)->toBe('{"domain":"track.acme.com"}');
    });

    it('removes the tracking domain (HTTP 204)', function () {
        [$lettermint, $api] = client(fn () => new Response(204));
        expect($lettermint->projects->trackingDomain->delete('project/1'))->toBeNull()
            ->and($api->last()->method)->toBe('DELETE')
            ->and($api->last()->url)->toBe(BASE_URL.'/projects/project%2F1/tracking-domain')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type');
    });

    it('verifies the tracking domain', function () {
        [$lettermint, $api] = client(fn () => json(200, ['data' => TRACKING_DOMAIN_VERIFICATION, 'message' => 'The tracking domain is verified.']));
        $result = $lettermint->projects->trackingDomain->verify('project/1');
        expect($result)->toBeInstanceOf(ProjectTrackingDomainVerificationResponse::class)
            ->and($result->data)->toBeInstanceOf(ProjectTrackingDomainVerification::class)
            ->and($result->data->verified)->toBeTrue()
            ->and($result->data->found_cname)->toBe('track.lettermint.co')
            ->and($result->data->temporary_error)->toBeFalse()
            ->and($result->message)->toBe('The tracking domain is verified.')
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/projects/project%2F1/tracking-domain/verify')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key');
    });

    it('throws a ValidationException with the outcome when the CNAME check fails', function () {
        $failed = ['verified' => false, 'verified_at' => null, 'found_cname' => null] + TRACKING_DOMAIN_VERIFICATION;
        [$lettermint] = client(fn () => json(422, ['data' => $failed, 'message' => 'No CNAME record was found for track.acme.com.']));
        $error = thrown(fn () => $lettermint->projects->trackingDomain->verify('project_1'));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->getMessage())->toBe('No CNAME record was found for track.acme.com.')
            ->and($error->body)->toBe(['data' => $failed, 'message' => 'No CNAME record was found for track.acme.com.']);
        $outcome = ProjectTrackingDomainVerificationResponse::from($error->body);
        expect($outcome->data->verified)->toBeFalse()
            ->and($outcome->data->found_cname)->toBeNull()
            ->and($outcome->data->expected_cname)->toBe('track.lettermint.co');
    });

    it('throws a ValidationException for an invalid domain', function () {
        [$lettermint] = client(fn () => json(422, ['message' => 'The domain field format is invalid.', 'errors' => ['domain' => ['The domain field format is invalid.']]]));
        $error = thrown(fn () => $lettermint->projects->trackingDomain->update('project_1', ['domain' => 'not a domain']));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->errors)->toBe(['domain' => ['The domain field format is invalid.']]);
    });

    it('rejects an empty project ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->projects->trackingDomain->retrieve($id))
            ->toThrow(LettermintConfigException::class, 'projects.trackingDomain.retrieve: projectId must be a non-empty string other than "." and "..".')
            ->and(fn () => $lettermint->projects->trackingDomain->update($id, ['domain' => 'track.acme.com']))
            ->toThrow(LettermintConfigException::class, 'projects.trackingDomain.update: projectId')
            ->and(fn () => $lettermint->projects->trackingDomain->delete($id))
            ->toThrow(LettermintConfigException::class, 'projects.trackingDomain.delete: projectId')
            ->and(fn () => $lettermint->projects->trackingDomain->verify($id))
            ->toThrow(LettermintConfigException::class, 'projects.trackingDomain.verify: projectId')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

const INBOUND_ROUTE = [
    'id' => 'route_1', 'project_id' => 'project_1', 'slug' => 'incoming', 'name' => 'Incoming',
    'route_type' => 'inbound', 'is_default' => false,
    'inbound_spam_threshold' => 5,
    'inbound_unmatched_action' => 'quarantine',
    'inbound_quarantine_malware' => false,
    'created_at' => '2026-12-01T09:00:00Z', 'updated_at' => '2026-12-01T09:00:00Z',
];

describe('inbound malware quarantine, unmatched action and complaint rate', function () {
    it('sends the malware quarantine and the unmatched action when a route is created or updated', function () {
        [$lettermint, $api] = client(fn (RecordedRequest $request) => json($request->method === 'POST' ? 201 : 200, ['data' => INBOUND_ROUTE, 'message' => 'Done.']));
        $create = [
            'name' => 'Incoming',
            'route_type' => 'inbound',
            'inbound_unmatched_action' => InboundUnmatchedAction::QUARANTINE,
            'inbound_quarantine_malware' => false,
        ];
        $route = $lettermint->routes->create('project/1', $create)->data;
        expect($route)->toBeInstanceOf(RouteData::class)
            ->and($route->inbound_unmatched_action)->toBe(InboundUnmatchedAction::QUARANTINE)
            ->and($route->inbound_quarantine_malware)->toBeFalse()
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/projects/project%2F1/routes')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->rawBody)->toBe('{"name":"Incoming","route_type":"inbound","inbound_unmatched_action":"quarantine","inbound_quarantine_malware":false}');

        $update = ['inbound_unmatched_action' => InboundUnmatchedAction::REJECT, 'inbound_quarantine_malware' => true];
        $lettermint->routes->update('route/1', $update);
        expect($api->last()->method)->toBe('PUT')
            ->and($api->last()->url)->toBe(BASE_URL.'/routes/route%2F1')
            ->and($api->last()->json())->toBe($update);

        $nested = ['inbound_settings' => ['inbound_unmatched_action' => InboundUnmatchedAction::SPAM_FILTER, 'inbound_quarantine_malware' => true, 'inbound_spam_threshold' => 6]];
        $lettermint->routes->update('route_1', $nested);
        expect($api->last()->json())->toBe($nested);
        $lettermint->routes->create('project_1', ['name' => 'Incoming', 'route_type' => 'inbound', ...$nested]);
        expect($api->last()->json())->toBe(['name' => 'Incoming', 'route_type' => 'inbound', ...$nested]);

        $lettermint->routes->update('route_1', ['name' => 'Renamed']);
        expect($api->last()->rawBody)->toBe('{"name":"Renamed"}');
    });

    it('reads a route without the new settings', function () {
        $route = INBOUND_ROUTE;
        unset($route['inbound_unmatched_action'], $route['inbound_quarantine_malware']);
        [$lettermint] = client(fn () => json(200, $route));
        $result = $lettermint->routes->retrieve('route_1');
        expect($result->inbound_unmatched_action)->toBeNull()
            ->and($result->inbound_quarantine_malware)->toBeNull()
            ->and($result->has('inbound_unmatched_action'))->toBeFalse();
    });

    it('reads the malware found in an inbound message', function () {
        $message = [
            'id' => 'message_1', 'type' => 'inbound', 'status' => 'quarantined',
            'malware' => [
                'signatures' => ['Win.Trojan.Agent-123', 'Some.Unknown.Name'],
                'detections' => [
                    ['signature' => 'Win.Trojan.Agent-123', 'kind' => 'trojan', 'platform' => 'win', 'family' => 'Agent'],
                    ['signature' => 'Some.Unknown.Name', 'kind' => 'other', 'platform' => null, 'family' => null],
                ],
            ],
        ];
        [$lettermint] = client(fn () => json(200, $message));
        $malware = $lettermint->messages->retrieve('message_1')->malware;
        expect($malware)->toBeInstanceOf(MessageMalwareData::class)
            ->and($malware?->signatures)->toBe(['Win.Trojan.Agent-123', 'Some.Unknown.Name'])
            ->and($malware?->detections[0] ?? null)->toBeInstanceOf(MessageMalwareDetectionData::class)
            ->and($malware?->detections[0]->kind ?? null)->toBe(InboundMalwareKind::TROJAN)
            ->and($malware?->detections[0]->platform ?? null)->toBe('win')
            ->and($malware?->detections[0]->family ?? null)->toBe('Agent')
            ->and($malware?->detections[1]->kind ?? null)->toBe(InboundMalwareKind::OTHER)
            ->and($malware?->detections[1]?->platform)->toBeNull()
            ->and($malware?->detections[1]?->has('platform'))->toBeTrue()
            ->and($malware?->toArray())->toBe($message['malware'])
            ->and(MessageData::from(['id' => 'message_2'])->malware)->toBeNull()
            ->and(MessageData::from(['id' => 'message_2'])->has('malware'))->toBeFalse();
    });

    it('reads the inbound_malware_detected message event', function () {
        [$lettermint] = client(fn () => json(200, ['data' => [['message_id' => 'message_1', 'event' => 'inbound_malware_detected', 'tags' => [], 'timestamp' => '2026-12-01T09:00:00Z']], 'next_cursor' => null]));
        $events = $lettermint->messages->events('message_1')->data;
        expect($events[0] ?? null)->toBeInstanceOf(MessageEventData::class)
            ->and($events[0]->event ?? null)->toBe(MessageEventType::INBOUND_MALWARE_DETECTED)
            ->and(MessageEventType::VALUES)->toContain('inbound_malware_detected');
    });

    it('reads the complaint rate of the stats when it is set, null or absent', function (array $extra, float|int|null $rate, bool $present) {
        $totals = ['sent' => 1000, 'delivered' => 990, 'hard_bounced' => 3, 'spam_complaints' => 2, 'opened' => null, 'clicked' => null, 'inbound' => ['received' => 0], ...$extra];
        [$lettermint, $api] = client(fn () => json(200, ['from' => '2026-11-01', 'to' => '2026-11-30', 'totals' => $totals, 'daily' => []]));
        $stats = $lettermint->stats->retrieve(['from' => '2026-11-01', 'to' => '2026-11-30']);
        expect($stats->totals)->toBeInstanceOf(StatsTotalsData::class)
            ->and($stats->totals->complaint_rate)->toBe($rate)
            ->and($stats->totals->has('complaint_rate'))->toBe($present)
            ->and($stats->totals->spam_complaints)->toBe(2)
            ->and($api->last()->url)->toBe(BASE_URL.'/stats?from=2026-11-01&to=2026-11-30');
    })->with([
        'set' => [['complaint_rate' => 0.002], 0.002, true],
        'zero' => [['complaint_rate' => 0], 0, true],
        'null' => [['complaint_rate' => null], null, true],
        'absent' => [[], null, false],
    ]);
});

const INBOUND_RULE = [
    'id' => 'rule_1',
    'position' => 1,
    'action' => 'allow',
    'senders' => [
        ['type' => 'domain', 'value' => 'partner.example'],
        ['type' => 'email', 'value' => 'ceo@client.example'],
    ],
    'last_matched_at' => null,
    'created_at' => '2026-12-01T09:00:00Z',
];

describe('route inbound rules', function () {
    it('lists the rules of a route in the order they are checked', function () {
        $second = ['id' => 'rule_2', 'position' => 2, 'action' => 'reject', 'senders' => [['type' => 'domain', 'value' => 'spam.example']], 'last_matched_at' => '2026-12-01T10:00:00Z'] + INBOUND_RULE;
        [$lettermint, $api] = client(fn () => json(200, ['data' => [INBOUND_RULE, $second]]));
        $result = $lettermint->routes->inboundRules->list('route/1');
        expect($result)->toBeInstanceOf(InboundRuleListResponse::class)
            ->and($result->data)->toHaveCount(2)
            ->and($result->data[0] ?? null)->toBeInstanceOf(InboundRule::class)
            ->and($result->data[0]->action ?? null)->toBe(InboundRuleAction::ALLOW)
            ->and($result->data[0]->senders[0] ?? null)->toBeInstanceOf(InboundRuleSender::class)
            ->and($result->data[0]->senders[0]->type ?? null)->toBe(InboundSenderType::DOMAIN)
            ->and($result->data[0]->senders[1]->value ?? null)->toBe('ceo@client.example')
            ->and($result->data[0]?->last_matched_at)->toBeNull()
            ->and($result->data[1]->position ?? null)->toBe(2)
            ->and($result->data[1]->last_matched_at ?? null)->toBe('2026-12-01T10:00:00Z')
            ->and($api->last()->method)->toBe('GET')
            ->and($api->last()->url)->toBe(BASE_URL.'/routes/route%2F1/inbound-rules')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->rawBody)->toBe('');
    });

    it('adds a rule, with or without a position', function () {
        [$lettermint, $api] = client(fn () => json(201, ['data' => INBOUND_RULE, 'message' => 'The inbound rule was added.']));
        $body = ['action' => InboundRuleAction::ALLOW, 'senders' => ['partner.example', 'ceo@client.example']];
        $result = $lettermint->routes->inboundRules->create('route/1', $body);
        expect($result)->toBeInstanceOf(InboundRuleMutationResponse::class)
            ->and($result->data)->toBeInstanceOf(InboundRule::class)
            ->and($result->data->id)->toBe('rule_1')
            ->and($result->data->senders)->toHaveCount(2)
            ->and($result->message)->toBe('The inbound rule was added.')
            ->and($api->last()->method)->toBe('POST')
            ->and($api->last()->url)->toBe(BASE_URL.'/routes/route%2F1/inbound-rules')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->rawBody)->toBe('{"action":"allow","senders":["partner.example","ceo@client.example"]}');
        $lettermint->routes->inboundRules->create('route_1', ['action' => InboundRuleAction::REJECT, 'senders' => ['spam.example'], 'position' => 1]);
        expect($api->last()->rawBody)->toBe('{"action":"reject","senders":["spam.example"],"position":1}');
    });

    it('changes a rule with PATCH and sends only the given fields', function () {
        $changed = ['action' => 'quarantine', 'position' => 2] + INBOUND_RULE;
        [$lettermint, $api] = client(fn () => json(200, ['data' => $changed, 'message' => 'The inbound rule was updated.']));
        $result = $lettermint->routes->inboundRules->update('route/1', 'rule/1', ['action' => InboundRuleAction::QUARANTINE, 'position' => 2]);
        expect($result)->toBeInstanceOf(InboundRuleMutationResponse::class)
            ->and($result->data->action)->toBe(InboundRuleAction::QUARANTINE)
            ->and($result->data->position)->toBe(2)
            ->and($result->message)->toBe('The inbound rule was updated.')
            ->and($api->last()->method)->toBe('PATCH')
            ->and($api->last()->url)->toBe(BASE_URL.'/routes/route%2F1/inbound-rules/rule%2F1')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->headers)->not->toHaveKey('x-lettermint-token')
            ->and($api->last()->headers['content-type'])->toBe('application/json')
            ->and($api->last()->headers)->not->toHaveKey('idempotency-key')
            ->and($api->last()->rawBody)->toBe('{"action":"quarantine","position":2}');
        $lettermint->routes->inboundRules->update('route_1', 'rule_1', ['senders' => ['new.example']]);
        expect($api->last()->rawBody)->toBe('{"senders":["new.example"]}');
        $lettermint->routes->inboundRules->update('route_1', 'rule_1');
        expect($api->last()->rawBody)->toBe('{}')
            ->and($api->last()->headers['content-type'])->toBe('application/json');
    });

    it('deletes a rule', function () {
        [$lettermint, $api] = client(fn () => json(200, ['message' => 'The inbound rule was deleted.']));
        $result = $lettermint->routes->inboundRules->delete('route/1', 'rule/1');
        expect($result)->toBeInstanceOf(MessageResponse::class)
            ->and($result->message)->toBe('The inbound rule was deleted.')
            ->and($api->last()->method)->toBe('DELETE')
            ->and($api->last()->url)->toBe(BASE_URL.'/routes/route%2F1/inbound-rules/rule%2F1')
            ->and($api->last()->headers['authorization'])->toBe('Bearer '.TEAM_TOKEN)
            ->and($api->last()->rawBody)->toBe('')
            ->and($api->last()->headers)->not->toHaveKey('content-type');
    });

    it('throws a ValidationException for a duplicate sender', function () {
        $errors = ['senders.0' => ['partner.example is already in another allow rule of this route.']];
        [$lettermint] = client(fn () => json(422, ['message' => 'partner.example is already in another allow rule of this route.', 'errors' => $errors]));
        $error = thrown(fn () => $lettermint->routes->inboundRules->create('route_1', ['action' => 'allow', 'senders' => ['partner.example']]));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422)
            ->and($error->errors)->toBe($errors);
        $error = thrown(fn () => $lettermint->routes->inboundRules->update('route_1', 'rule_1', ['senders' => ['partner.example']]));
        expect($error::class)->toBe(ValidationException::class)
            ->and($error->status)->toBe(422);
    });

    it('throws a NotFoundException for an unknown rule', function () {
        [$lettermint] = client(fn () => json(404, ['message' => 'Not found.']));
        $error = thrown(fn () => $lettermint->routes->inboundRules->delete('route_1', 'rule_9'));
        expect($error::class)->toBe(NotFoundException::class)
            ->and($error->status)->toBe(404);
    });

    it('rejects an empty route or rule ID before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->routes->inboundRules->list($id))
            ->toThrow(LettermintConfigException::class, 'routes.inboundRules.list: routeId must be a non-empty string other than "." and "..".')
            ->and(fn () => $lettermint->routes->inboundRules->create($id, ['action' => 'allow', 'senders' => ['partner.example']]))
            ->toThrow(LettermintConfigException::class, 'routes.inboundRules.create: routeId')
            ->and(fn () => $lettermint->routes->inboundRules->update($id, 'rule_1', ['action' => 'reject']))
            ->toThrow(LettermintConfigException::class, 'routes.inboundRules.update: routeId')
            ->and(fn () => $lettermint->routes->inboundRules->update('route_1', $id, ['action' => 'reject']))
            ->toThrow(LettermintConfigException::class, 'routes.inboundRules.update: ruleId must be a non-empty string other than "." and "..".')
            ->and(fn () => $lettermint->routes->inboundRules->delete($id, 'rule_1'))
            ->toThrow(LettermintConfigException::class, 'routes.inboundRules.delete: routeId')
            ->and(fn () => $lettermint->routes->inboundRules->delete('route_1', $id))
            ->toThrow(LettermintConfigException::class, 'routes.inboundRules.delete: ruleId')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});

describe('query parameters', function () {
    it('serializes nested arrays to the bracket syntax', function () {
        [$lettermint, $api] = client(fn () => json(200, ['data' => [], 'next_cursor' => null]));
        $lettermint->domains->list([
            'page' => ['size' => 10, 'cursor' => 'abc'],
            'filter' => ['status' => 'verified', 'domain' => 'acme'],
            'sort' => ['-created_at', 'domain'],
        ]);
        expect($api->last()->query)->toBe([
            'page[size]' => '10',
            'page[cursor]' => 'abc',
            'filter[status]' => 'verified',
            'filter[domain]' => 'acme',
            'sort' => '-created_at,domain',
        ])->and($api->last()->url)->toContain('page%5Bsize%5D=10');
    });

    it('serializes booleans as 1/0, tag pairs with indexes and skips null', function () {
        [$lettermint, $api] = client(fn () => json(200, ['data' => [], 'next_cursor' => null]));
        $lettermint->messages->list(['filter' => [
            'tags' => [['name' => 'campaign', 'value' => 'welcome'], ['name' => 'tier', 'value' => 'gold']],
            'status' => null,
            'search' => 'hello world',
        ]]);
        expect($api->last()->url)->toContain('filter%5Bsearch%5D=hello+world')
            ->and($api->last()->query)->toBe([
                'filter[tags][0][name]' => 'campaign',
                'filter[tags][0][value]' => 'welcome',
                'filter[tags][1][name]' => 'tier',
                'filter[tags][1][value]' => 'gold',
                'filter[search]' => 'hello world',
            ]);
        $lettermint->webhooks->list(['filter' => ['enabled' => false], 'cursor' => 'c1', 'page' => ['size' => 5]]);
        expect($api->last()->query)->toBe(['filter[enabled]' => '0', 'cursor' => 'c1', 'page[size]' => '5']);
        $lettermint->messages->events('m', ['include_machine_events' => true, 'page' => ['size' => 2]]);
        expect($api->last()->query)->toBe(['include_machine_events' => '1', 'page[size]' => '2']);
        $lettermint->domains->retrieve('d', ['include' => ['dnsRecords', 'projects']]);
        expect($api->last()->query)->toBe(['include' => 'dnsRecords,projects']);
        $lettermint->stats->retrieve(['from' => '2026-01-01', 'to' => '2026-01-31', 'project_id' => null]);
        expect($api->last()->query)->toBe(['from' => '2026-01-01', 'to' => '2026-01-31']);
    });
});

describe('pagination', function () {
    it('follows next_cursor in page[cursor] until it is null', function () {
        $pages = [
            'first' => ['data' => [['id' => 'd1'], ['id' => 'd2']], 'next_cursor' => 'c2'],
            'c2' => ['data' => [['id' => 'd3']], 'next_cursor' => 'c3'],
            'c3' => ['data' => [], 'next_cursor' => null],
        ];
        [$lettermint, $api] = client(fn (RecordedRequest $request) => json(200, $pages[$request->query['page[cursor]'] ?? 'first']));
        $ids = [];
        foreach ($lettermint->domains->iterate(['page' => ['size' => 2], 'filter' => ['status' => 'verified']]) as $domain) {
            $ids[] = $domain->id;
        }
        expect($ids)->toBe(['d1', 'd2', 'd3'])
            ->and(array_map(fn (RecordedRequest $r): array => $r->query, $api->requests))->toBe([
                ['page[size]' => '2', 'filter[status]' => 'verified'],
                ['page[size]' => '2', 'page[cursor]' => 'c2', 'filter[status]' => 'verified'],
                ['page[size]' => '2', 'page[cursor]' => 'c3', 'filter[status]' => 'verified'],
            ]);
    });

    it('uses the cursor parameter where the table says so', function () {
        [$lettermint, $api] = client(fn (RecordedRequest $request) => json(200, isset($request->query['cursor'])
            ? ['data' => [['id' => 'w2']], 'next_cursor' => null]
            : ['data' => [['id' => 'w1']], 'next_cursor' => 'next']));
        $ids = [];
        foreach ($lettermint->webhooks->deliveries->iterate('hook/1') as $delivery) {
            $ids[] = $delivery->id;
        }
        expect($ids)->toBe(['w1', 'w2'])
            ->and($api->requests[1]->url)->toBe(BASE_URL.'/webhooks/hook%2F1/deliveries?cursor=next')
            ->and(Operations::ALL['GET /webhooks/{webhookId}/deliveries']['pagination']['cursorParam'] ?? null)->toBe('cursor');
    });

    it('iterates every list', function (Closure $iterate, string $itemClass) {
        [$lettermint, $api] = client(fn (RecordedRequest $request, int $index) => json(200, $index === 0
            ? ['data' => [['id' => '1']], 'next_cursor' => 'n']
            : ['data' => [['id' => '2']], 'next_cursor' => null]));
        $items = iterator_to_array($iterate($lettermint), false);
        expect(array_map(fn (ApiObject $item): mixed => $item->toArray(), $items))->toBe([['id' => '1'], ['id' => '2']])
            ->and($items[0])->toBeInstanceOf($itemClass)
            ->and($api->requests)->toHaveCount(2);
    })->with([
        'domains' => [fn (Lettermint $l) => $l->domains->iterate(), DomainListData::class],
        'messages' => [fn (Lettermint $l) => $l->messages->iterate(), MessageListData::class],
        'message events' => [fn (Lettermint $l) => $l->messages->iterateEvents('m'), MessageEventData::class],
        'projects' => [fn (Lettermint $l) => $l->projects->iterate(), ProjectListData::class],
        'routes' => [fn (Lettermint $l) => $l->routes->iterate('p'), RouteListData::class],
        'suppressions' => [fn (Lettermint $l) => $l->suppressions->iterate(), SuppressedRecipientData::class],
        'team members' => [fn (Lettermint $l) => $l->team->members->iterate(), TeamMemberData::class],
        'team invites' => [fn (Lettermint $l) => $l->team->invites->iterate(), TeamInviteData::class],
        'project API tokens' => [fn (Lettermint $l) => $l->projects->apiTokens->iterate('p'), ProjectApiToken::class],
        'team API tokens' => [fn (Lettermint $l) => $l->team->apiTokens->iterate(), TeamApiToken::class],
        'webhooks' => [fn (Lettermint $l) => $l->webhooks->iterate(), WebhookListData::class],
        'webhook deliveries' => [fn (Lettermint $l) => $l->webhooks->deliveries->iterate('w'), WebhookDeliveryListData::class],
    ]);

    it('stops when the API repeats a cursor', function () {
        [$lettermint, $api] = client(fn () => json(200, ['data' => [['id' => 'x']], 'next_cursor' => 'same']));
        $items = iterator_to_array($lettermint->projects->iterate(), false);
        expect($api->requests)->toHaveCount(2)
            ->and($items)->toHaveCount(2);
    });

    it('requests the next page only when the caller gets to it', function () {
        [$lettermint, $api] = client(fn () => json(200, ['data' => [['id' => 'x'], ['id' => 'y']], 'next_cursor' => 'n']));
        foreach ($lettermint->suppressions->iterate() as $item) {
            break;
        }
        expect($api->requests)->toHaveCount(1);
    });

    it('rejects a page without a data list', function () {
        [$lettermint] = client(fn () => json(200, ['data' => 'nope', 'next_cursor' => null]));
        expect(fn () => iterator_to_array($lettermint->domains->iterate()))
            ->toThrow(UnexpectedResponseException::class, 'without a data list');
    });

    it('returns a typed page that can be counted and iterated', function () {
        [$lettermint] = client(fn () => json(200, ['data' => [['id' => 'd1', 'domain' => 'acme.com']], 'next_cursor' => 'n', 'per_page' => 30]));
        $page = $lettermint->domains->list(['page' => ['size' => 30]]);
        expect($page)->toHaveCount(1)
            ->and($page->hasMore())->toBeTrue()
            ->and($page->data[0])->toBeInstanceOf(DomainListData::class)
            ->and(iterator_to_array($page)[0]->domain)->toBe('acme.com');
    });
});

describe('path parameters', function () {
    it('encodes path parameters', function () {
        [$lettermint, $api] = client();
        $lettermint->domains->verifyDnsRecord('domain/../x', 'record?a=b#c');
        expect($api->last()->url)->toBe(BASE_URL.'/domains/domain%2F..%2Fx/dns-records/record%3Fa%3Db%23c/verify');
    });

    it('rejects empty, . and .. before any request', function (string $id) {
        [$lettermint, $api] = client();
        expect(fn () => $lettermint->domains->retrieve($id))
            ->toThrow(LettermintConfigException::class, 'domains.retrieve: domainId must be a non-empty string other than "." and "..".')
            ->and(fn () => $lettermint->webhooks->deliveries->retrieve('w', $id))
            ->toThrow(LettermintConfigException::class, 'webhooks.deliveries.retrieve: deliveryId')
            ->and(fn () => $lettermint->webhooks->deliveries->retry($id, 'd'))
            ->toThrow(LettermintConfigException::class, 'webhooks.deliveries.retry: webhookId')
            ->and(fn () => $lettermint->webhooks->deliveries->retry('w', $id))
            ->toThrow(LettermintConfigException::class, 'webhooks.deliveries.retry: deliveryId')
            ->and(fn () => $lettermint->routes->iterate($id))
            ->toThrow(LettermintConfigException::class, 'routes.iterate: projectId')
            ->and($api->requests)->toBeEmpty();
    })->with(['', '.', '..']);
});
