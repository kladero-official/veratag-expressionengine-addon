<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class Attempt
{
    public function __construct(public int $code, public string $status, public string $message, public bool $ok, public ?int $count, public StatusSource $source, public string $updatedAt)
    {
    }

    public static function initial(): self
    {
        return new self(0, '', '', false, null, StatusSource::LOCAL_PLUGIN, '');
    }

    public static function decode(JsonObject $value): self
    {
        $source = StatusSource::tryFrom($value->string('statusSource'));
        if ($source === null) {
            throw new DomainError('veratag_invalid_data', 'Invalid attempt source.', 500);
        }
        return new self($value->integer('httpResponseCode'), $value->string('httpStatusText'), $value->string('message'), $value->boolean('ok'), $value->nullableInteger('receivedDisclosureEntryCount'), $source, $value->string('updated_at'));
    }

    public function json(): JsonObject
    {
        return new JsonObject(['httpResponseCode' => $this->code, 'httpStatusText' => $this->status, 'message' => $this->message, 'ok' => $this->ok, 'receivedDisclosureEntryCount' => $this->count, 'statusSource' => $this->source->value, 'updated_at' => $this->updatedAt]);
    }
}
