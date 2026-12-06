<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Admin;

use VeraTag\ExpressionEngine\Backend\Verb;
use VeraTag\ExpressionEngine\Domain\{JsonObject,JsonCodec,DomainError,SortField,SortDirection};
use VeraTag\ExpressionEngine\Persistence\ContentQuery;

final readonly class Request
{
    /** @param array<string,string|list<string>> $query */
    public function __construct(public Verb $method, public JsonObject $body, private array $query)
    {
    }
    public static function fromNative(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? null;
        $verb = is_string($method) ? Verb::tryFrom($method) : null;
        if ($verb === null) {
            throw new DomainError('veratag_method', 'Method not allowed.', 405);
        }
        $query = [];
        foreach ($_GET as $key => $value) {
            if (!is_string($key)) {
                throw new DomainError('veratag_query', 'Invalid query.');
            }if (is_string($value)) {
                $query[$key] = $value;
            } elseif (is_array($value) && array_is_list($value)) {
                $items = [];
                foreach ($value as $item) {
                    if (!is_string($item)) {
                        throw new DomainError('veratag_query', 'Invalid query value.');
                    }
                    $items[] = $item;
                }
                $query[$key] = $items;
            } else {
                throw new DomainError('veratag_query', 'Invalid query value.');
            }
        }
        $raw = file_get_contents('php://input', false, null, 0, 1048577);
        if ($raw === false || strlen($raw) > 1048576) {
            throw new DomainError('veratag_body', 'Invalid request size.', 413);
        }
        return new self($verb, $raw === '' ? new JsonObject([]) : JsonCodec::object($raw), $query);
    }
    public function text(string $key, string $default): string
    {
        $value = $this->query[$key] ?? $default;
        if (!is_string($value)) {
            throw new DomainError('veratag_query', 'Expected string: ' . $key);
        }return $value;
    }
    /** @return list<string> */
    public function strings(string $key): array
    {
        $value = $this->query[$key] ?? [];
        if (!is_array($value)) {
            throw new DomainError('veratag_query', 'Expected list: ' . $key);
        }return $value;
    }
    public function number(string $key, int $default, int $max): int
    {
        $value = $this->text($key, (string)$default);
        if (preg_match('/\A[1-9][0-9]{0,8}\z/D', $value) !== 1) {
            throw new DomainError('veratag_query', 'Invalid paging value.');
        }return min((int)$value, $max);
    }
    public function contentQuery(): ContentQuery
    {
        $sort = SortField::tryFrom($this->text('sortBy', 'ADDED_ORDER'));
        $dir = SortDirection::tryFrom($this->text('sortDir', 'desc'));
        $disclosed = $this->text('isDisclosed', '');
        if ($sort === null || $dir === null || !in_array($disclosed, ['','true','false'], true)) {
            throw new DomainError('veratag_query', 'Invalid content filter.');
        }
        return new ContentQuery($this->text('searchText', ''), $this->strings('contentType'), $this->strings('disclosureType'), $this->strings('pageUrl'), $disclosed === '' ? null : $disclosed === 'true', $this->strings('issueImpact'), $sort, $dir, $this->number('pageNumber', 1, 1000000), $this->number('pageSize', 15, 100));
    }
}
