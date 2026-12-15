<?php

declare(strict_types=1);

namespace App\Tests\EndToEnd;

use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

use function Safe\json_decode;

/**
 * End to end, a few on purpose: the service booted as `public/index.php` boots it, its middleware
 * included, on the test container's stores; the contract's endpoints answered, and a document
 * saved and read back through GraphQL. The rules are the features', the answers the port tests'.
 */
final class ApplicationTest extends TestCase
{
    public function testTheContractsEndpointsAnswer(): void
    {
        $kernel = TestContainer::kernel();

        $health = $kernel->handle(Requests::get('/health'));
        $metrics = $kernel->handle(Requests::get('/metrics'));
        $tools = $kernel->handle(Requests::get('/mcp-tools/admin.graphql'));

        self::assertSame(['status' => 'ok', 'checks' => ['database' => 'ok']], Responses::json($health));
        self::assertStringContainsString("preferences_documents_total 0\n", (string) $metrics->getBody());
        self::assertSame(404, Responses::status($tools), 'no tools for Claude');
        self::assertNotSame('', $health->getHeaderLine('x-correlation-id'), 'the middleware ran');
    }

    public function testADocumentSavedIsReadBack(): void
    {
        $kernel = TestContainer::kernel();

        $kernel->handle(Requests::json('/graphql/admin', json_decode(
            '{"query": "mutation($d: JSON!) { savePreferences(key: \"dashboard.phone\", document: $d) '
            . '{ userErrors { code } } }", "variables": {"d": {"widgets": [{"id": "matters.due", "options": {}}]}}}',
        )));
        $read = $kernel->handle(Requests::json('/graphql/admin', [
            'query' => '{ preferences(key: "dashboard.phone") { document updatedAt } }',
        ]));

        self::assertSame(
            '{"data":{"preferences":{"document":{"widgets":[{"id":"matters.due","options":{}}]},'
            . '"updatedAt":"2026-12-15T09:00:00.000Z"}}}',
            (string) $read->getBody(),
        );
    }
}
