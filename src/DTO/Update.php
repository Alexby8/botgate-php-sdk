<?php

declare(strict_types=1);

namespace BotGate\DTO;

use BotGate\Exception\BotGateException;

/**
 * Decoded Telegram Update delivered to a webhook.
 *
 * Sub-objects are exposed as raw associative arrays; richer typed objects
 * (Message, Chat, ...) can be layered on top later without breaking this API.
 */
final readonly class Update
{
    /**
     * @param array<string,mixed> $payload
     */
    public function __construct(
        public int $updateId,
        public array $payload,
    ) {
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $updateId = isset($data['update_id']) && is_numeric($data['update_id'])
            ? (int) $data['update_id']
            : 0;

        return new self($updateId, $data);
    }

    /**
     * Build an Update from a raw webhook request body.
     *
     * @throws BotGateException when the body is not a JSON object.
     */
    public static function fromJson(string $json): self
    {
        $decoded = json_decode($json, true);

        if (!is_array($decoded)) {
            throw new BotGateException('Invalid webhook payload: expected a JSON object.');
        }

        /** @var array<string,mixed> $decoded */
        return self::fromArray($decoded);
    }

    public function type(): UpdateType
    {
        return UpdateType::fromPayload($this->payload);
    }

    public function is(UpdateType $type): bool
    {
        return $this->type() === $type;
    }

    /**
     * Sub-payload for a given update type, or null when absent.
     *
     * @return array<string,mixed>|null
     */
    public function get(UpdateType $type): ?array
    {
        $value = $this->payload[$type->value] ?? null;

        if (!is_array($value)) {
            return null;
        }

        /** @var array<string,mixed> $value */
        return $value;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function message(): ?array
    {
        return $this->get(UpdateType::Message);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function editedMessage(): ?array
    {
        return $this->get(UpdateType::EditedMessage);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function channelPost(): ?array
    {
        return $this->get(UpdateType::ChannelPost);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function callbackQuery(): ?array
    {
        return $this->get(UpdateType::CallbackQuery);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function inlineQuery(): ?array
    {
        return $this->get(UpdateType::InlineQuery);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function myChatMember(): ?array
    {
        return $this->get(UpdateType::MyChatMember);
    }
}
