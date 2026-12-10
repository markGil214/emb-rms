<?php

use CodeIgniter\Test\CIUnitTestCase;

class ButtonComponentTest extends CIUnitTestCase
{
    public function testRootRelativeLinkUsesApplicationBaseUrl(): void
    {
        $html = view('components/button', [
            'label' => 'Documents',
            'url' => '/document-records',
        ]);

        $this->assertStringContainsString(
            'href="' . esc(base_url('document-records'), 'attr') . '"',
            $html
        );
    }

    public function testRootRelativeFormActionUsesApplicationBaseUrl(): void
    {
        $html = view('components/button', [
            'label' => 'Approve',
            'type' => 'submit',
            'action' => '/document-records/42/approve',
        ]);

        $this->assertStringContainsString(
            'action="' . esc(base_url('document-records/42/approve'), 'attr') . '"',
            $html
        );
    }
}
