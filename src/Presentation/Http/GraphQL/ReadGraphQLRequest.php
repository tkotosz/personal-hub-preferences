<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use JsonException;
use stdClass;
use Turnout\Http\Routing\Matched;

/**
 * The GraphQL request read from the JSON body: `query`, and `variables` and `operationName` when
 * sent. Read here, not with `MapRequest`: the variables are any JSON, which the framework's strict
 * input mapping refuses.
 *
 * The body is decoded with its objects as `stdClass`, and only the body and the variables map made
 * into arrays: a variable's value keeps its objects (a document's `{}` stays an object, where an
 * array would be written back as `[]`). The schema takes no input objects, which GraphQL would
 * want as arrays.
 */
final readonly class ReadGraphQLRequest
{
    /** @param Matched<array{}> $matched the route has no parameters */
    public function __invoke(Matched $matched): GraphQLRequest|NoGraphQLRequest
    {
        try {
            $body = json_decode((string) $matched->request->getBody(), false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return new NoGraphQLRequest();
        }
        if (!$body instanceof stdClass || !isset($body->query) || !is_string($body->query)) {
            return new NoGraphQLRequest();
        }
        $variables = $body->variables ?? null;
        $operationName = $body->operationName ?? null;

        return new GraphQLRequest(
            $body->query,
            $variables instanceof stdClass ? self::named($variables) : null,
            is_string($operationName) ? $operationName : null,
        );
    }

    /** @return array<string, mixed> */
    private static function named(stdClass $variables): array
    {
        $named = [];
        foreach (get_object_vars($variables) as $name => $value) {
            $named[(string) $name] = $value;
        }

        return $named;
    }
}
