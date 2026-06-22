<?php

declare(strict_types=1);

namespace BotGate\Http;

use Psr\Http\Message\StreamInterface;

/**
 * A single part of a multipart/form-data request body.
 */
final readonly class MultipartField
{
    /**
     * @param  string|resource|StreamInterface  $contents
     */
    public function __construct(
        public string $name,
        public mixed $contents,
        public ?string $filename = null,
        public ?string $contentType = null,
    ) {}

    /**
     * Create a plain scalar form field.
     */
    public static function field(string $name, string|int|float|bool $value): self
    {
        if (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        }

        return new self($name, (string) $value);
    }

    /**
     * Create a file field.
     *
     * @param  string|resource|StreamInterface  $contents
     */
    public static function file(
        string $name,
        mixed $contents,
        ?string $filename = null,
        ?string $contentType = null,
    ): self {
        return new self($name, $contents, $filename, $contentType);
    }

    /**
     * Convert to the array shape understood by Guzzle's MultipartStream.
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        $element = [
            'name' => $this->name,
            'contents' => $this->contents,
        ];

        if ($this->filename !== null) {
            $element['filename'] = $this->filename;
        }

        if ($this->contentType !== null) {
            $element['headers'] = ['Content-Type' => $this->contentType];
        }

        return $element;
    }
}
