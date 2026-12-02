<?php

declare(strict_types=1);

namespace Lettermint\Resources;

use Lettermint\Types\InboundRuleListResponse;
use Lettermint\Types\InboundRuleMutationResponse;
use Lettermint\Types\MessageResponse;

/**
 * The inbound rules of an inbound route: lists of senders whose email is
 * allowed, quarantined or rejected. The rules are checked in order, and the
 * first rule that matches the From address of a message decides it. Messages
 * that no rule matches follow the route's `inbound_unmatched_action`. Needs
 * the team token.
 *
 * @phpstan-import-type CreateInboundRuleRequest from \Lettermint\Types\ApiTypes
 * @phpstan-import-type UpdateInboundRuleRequest from \Lettermint\Types\ApiTypes
 */
final class InboundRules extends Resource
{
    /**
     * Lists the inbound rules of a route in the order they are checked. A
     * route has up to 50 rules, so the list is not paginated.
     */
    public function list(string $routeId): InboundRuleListResponse
    {
        return $this->transport->object(InboundRuleListResponse::class, 'GET /routes/{routeId}/inbound-rules', 'routes.inboundRules.list', ['routeId' => $routeId]);
    }

    /**
     * Adds an inbound rule to a route. `action` is `allow`, `quarantine` or
     * `reject` (InboundRuleAction); `senders` lists email addresses or domains,
     * and a domain also covers its subdomains. Without a `position` the rule
     * goes below the other rules.
     *
     * An allow rule skips the spam threshold, but only for senders that pass
     * DMARC, or aligned DKIM or SPF. A reject rule refuses the message during
     * the SMTP transaction with a 550 reply; it is not stored or billed. A
     * route has up to 50 rules and 1,000 senders together. A sender can be in
     * only one rule with the same action; a duplicate throws a
     * ValidationException (422).
     *
     * @param  CreateInboundRuleRequest  $body
     */
    public function create(string $routeId, array $body): InboundRuleMutationResponse
    {
        return $this->transport->object(InboundRuleMutationResponse::class, 'POST /routes/{routeId}/inbound-rules', 'routes.inboundRules.create', ['routeId' => $routeId], json: $body);
    }

    /**
     * Changes an inbound rule of a route. Send only the fields to change:
     * `senders` replaces the current senders of the rule, and a new `position`
     * moves the other rules to make room. An empty body is sent as `{}`. A
     * sender can be in only one rule with the same action; a duplicate throws
     * a ValidationException (422). The change applies to the next inbound
     * message.
     *
     * @param  UpdateInboundRuleRequest  $body
     */
    public function update(string $routeId, string $ruleId, array $body = []): InboundRuleMutationResponse
    {
        return $this->transport->object(InboundRuleMutationResponse::class, 'PATCH /routes/{routeId}/inbound-rules/{ruleId}', 'routes.inboundRules.update', ['routeId' => $routeId, 'ruleId' => $ruleId], json: $body);
    }

    /**
     * Deletes an inbound rule of a route. The rules below it move up one
     * position. The change applies to the next inbound message.
     */
    public function delete(string $routeId, string $ruleId): MessageResponse
    {
        return $this->transport->object(MessageResponse::class, 'DELETE /routes/{routeId}/inbound-rules/{ruleId}', 'routes.inboundRules.delete', ['routeId' => $routeId, 'ruleId' => $ruleId]);
    }
}
