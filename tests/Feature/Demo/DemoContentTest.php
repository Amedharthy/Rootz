<?php

namespace Tests\Feature\Demo;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Finder\Finder;
use Tests\Concerns\UsesDemo;
use Tests\TestCase;

/** Nothing from the New York prototype, and no claim to measure what we do not. */
class DemoContentTest extends TestCase
{
    use RefreshDatabase;
    use UsesDemo;

    private const BANNED = '/Butterhead|Green Leaf|Red Oak|Romaine|Greenpoint|Red Hook|Navy Yard|Verdura|Marlow|Hearth & Vine|Fulton|Alvarez|\bDLI\b|CO₂|\bCO2\b|rootz\.farm|RootzVision|\$\d/iu';

    public function test_no_demo_page_sends_prototype_content(): void
    {
        $this->seedDemo();
        $this->asGuest();

        foreach (['/farm', '/farm/batches', '/farm/batches/create', '/farm/batches/RZ-26-0141', '/farm/batches/RZ-26-0134', '/farm/ai', '/client', '/batch/RZ-26-0142'] as $path) {
            $json = json_encode($this->props($this->get($path)->assertOk()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->assertDoesNotMatchRegularExpression(self::BANNED, $json, $path);
        }
    }

    public function test_no_screen_hard_codes_prototype_content(): void
    {
        $files = Finder::create()->files()->name(['*.tsx', '*.ts'])->in([
            resource_path('js/pages/farm'), resource_path('js/pages/client'), resource_path('js/pages/batch'),
            resource_path('js/components/demo'), resource_path('js/components/landing'), resource_path('js/data'),
        ]);

        $this->assertNotEmpty(iterator_to_array($files));

        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression(self::BANNED, $file->getContents(), $file->getRelativePathname());
        }
    }

    public function test_preview_answers_agree_with_the_dashboard(): void
    {
        $this->seedDemo();
        $this->asGuest();

        $answers = array_column($this->props($this->get('/farm/ai'))['examples'], 'answer', 'question');
        $this->assertCount(4, $answers);

        $this->assertStringContainsString('RZ-26-0141 in Channel B', $answers['Which batch needs attention today?']);
        $this->assertStringContainsString('RZ-26-0138 is ready to harvest', $answers['Which batch needs attention today?']);
        $this->assertStringContainsString('22.6 °C', $answers['Why did water temperature rise in Channel B?']);
        $this->assertStringContainsString('Chiller output low', $answers['Why did water temperature rise in Channel B?']);
        $this->assertStringContainsString('day 22 of 45', $answers['When will RZ-26-0142 be ready?']);
        $this->assertStringContainsString('in 23 days', $answers['When will RZ-26-0142 be ready?']);
        $this->assertStringContainsString('360 of 600', $answers['How much space is free in the Nursery?']);
    }
}
