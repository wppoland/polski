<?php

declare(strict_types=1);

namespace Polski\Tests\Unit\Rest;

use PHPUnit\Framework\TestCase;
use Polski\Rest\SettingsController;

final class SettingsControllerCodeFieldsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['polski_test_options'] = [
            'polski_custom_integrations' => ['snippets' => '[]'],
        ];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['polski_test_caps']);
        parent::tearDown();
    }

    private function put(string $snippets): void
    {
        $request = new \WP_REST_Request('PUT', '/polski/v1/settings/custom_integrations');
        $request->set_json_params(['group' => 'custom_integrations', 'snippets' => $snippets]);
        (new SettingsController())->updateGroupSettings($request);
    }

    public function testUserWithoutUnfilteredHtmlCannotChangeSnippets(): void
    {
        $GLOBALS['polski_test_caps'] = ['manage_woocommerce'];
        $this->put('[{"category":"necessary","code":"\u003cscript\u003ex\u003c/script\u003e"}]');

        $this->assertSame('[]', $GLOBALS['polski_test_options']['polski_custom_integrations']['snippets']);
    }

    public function testUserWithUnfilteredHtmlCanChangeSnippets(): void
    {
        $GLOBALS['polski_test_caps'] = ['manage_woocommerce', 'unfiltered_html'];
        $this->put('[{"label":"x"}]');

        $this->assertSame('[{"label":"x"}]', $GLOBALS['polski_test_options']['polski_custom_integrations']['snippets']);
    }
}
