<?php

namespace Typefoundry\LetterpressBladeDocs\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Typefoundry\Letterpress\Blade\EmailRendererBuilder;
use Typefoundry\Letterpress\Component\BuiltinComponents;
use Typefoundry\Letterpress\Component\UnknownComponentException;
use Typefoundry\Letterpress\Highlight\CodeHighlighter;
use Typefoundry\Letterpress\Inspection\Lint\EmailWarning;
use Typefoundry\Letterpress\Theme\ThemeCss;
use Typefoundry\LetterpressBladeDocs\BladeEngine;
use Typefoundry\LetterpressBladeDocs\SiteBuilder;

/**
 * The Markdown: a page for each built-in component, its examples render without a warning, the Blade is valid.
 */
final class ExamplesTest extends TestCase
{
    private static ?BladeEngine $engine = null;

    private static string $directory;

    public static function setUpBeforeClass(): void
    {
        self::$directory = sys_get_temp_dir().'/letterpress-blade-docs-'.bin2hex(random_bytes(4));
        mkdir(self::$directory);
    }

    public static function tearDownAfterClass(): void
    {
        exec('rm -rf '.escapeshellarg(self::$directory));
    }

    public function testEachBuiltinComponentHasAPage(): void
    {
        $written = array_map(static fn (string $file): string => basename($file, '.md'), glob(\dirname(__DIR__).'/components/*.md') ?: []);
        self::assertEqualsCanonicalizing(BuiltinComponents::names(), $written, 'Each component has its components/<Name>.md');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function demos(): iterable
    {
        foreach (self::files() as $file) {
            foreach (SiteBuilder::demos((string) file_get_contents($file)) as $index => $source) {
                yield basename($file).' #'.$index => [$source];
            }
        }
    }

    #[DataProvider('demos')]
    public function testDemoRendersWithoutWarnings(string $source): void
    {
        self::$engine ??= new BladeEngine(self::$directory.'/demo');
        $rendered = self::$engine->render(SiteBuilder::demoTemplate($source), 'demo');

        $warnings = array_map(
            static fn (EmailWarning $warning): string => $warning->message,
            array_filter($rendered->warnings, static fn (EmailWarning $warning): bool => EmailWarning::INFO !== $warning->level),
        );
        self::assertSame([], array_values($warnings));
        self::assertDoesNotMatchRegularExpression('/\{%|@(?:foreach|endforeach|php|if)\b/', $rendered->html);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function code(): iterable
    {
        foreach (self::files() as $file) {
            preg_match_all('/^```(\w+)\n(.*?)^```$/ms', (string) file_get_contents($file), $blocks, \PREG_SET_ORDER);
            foreach ($blocks as $index => [, $language, $code]) {
                yield basename($file).' #'.$index.' '.$language => [$language, $code];
            }
        }
    }

    #[DataProvider('code')]
    public function testTheCode(string $language, string $code): void
    {
        self::assertSame($code, html_entity_decode(strip_tags(CodeHighlighter::highlight($code, $language)), \ENT_QUOTES | \ENT_HTML5));
        self::assertDoesNotMatchRegularExpression('/\{%|\btwig\b/i', $code, 'Twig in the documentation of Blade');

        if ('blade' === $language) {
            $file = self::$directory.'/'.hash('xxh128', $code).'.blade.php';
            file_put_contents($file, $code);
            try {
                self::builder()->build()->check($file);
            } catch (UnknownComponentException) {
                // A component of the examples
            }
        }
    }

    /**
     * The files of the guide put where it says: the first email and the components are rendered as it tells.
     */
    public function testTheEmailsOfTheGuide(): void
    {
        preg_match_all('~^```(?:blade|css)\n(?:\{\{--|/\*) resources/(\S+) (?:--\}\}|\*/)\n(.*?)^```$~ms', (string) file_get_contents(\dirname(__DIR__).'/index.md'), $files, \PREG_SET_ORDER);
        $resources = self::$directory.'/resources';
        foreach ($files as [, $path, $content]) {
            @mkdir(\dirname($resources.'/'.$path), 0o777, true);
            // The first theme and the first card are the ones of the guide's e-mail
            is_file($resources.'/'.$path) || file_put_contents($resources.'/'.$path, $content);
        }
        $renderer = self::builder()
            ->addTemplatePath($resources.'/views')
            ->setComponentDirectory('emails/components')
            ->setTheme(ThemeCss::theme($resources.'/css/email.css'))
            ->addDirective('unused', static fn (): string => '')
            ->build();

        $rendered = $renderer->renderHtmlAndText('emails.welcome', ['name' => 'Ann', 'url' => 'https://example.com']);
        self::assertStringContainsString('Hello, Ann!', $rendered->text);
        self::assertStringContainsString('#4f46e5', $rendered->html);
        self::assertSame([], $rendered->errors());

        $card = $renderer->renderString('<Html><Body><Container><Card title="Your order" noborder><Text>Three items</Text><Slot name="footer">Questions?</Slot></Card><Card title="B">b</Card></Container></Body></Html>');
        self::assertMatchesRegularExpression('/Your order.*Three items.*Questions\?/s', $card->text);
        self::assertSame(1, preg_match_all('/class="[^"]*\bcard-border\b/', $card->html));

        $button = $renderer->renderString('<Html><Body><Container><PrimaryButton href="https://example.com/pay" class="wide" width="full">Pay</PrimaryButton></Container></Body></Html>')->html;
        self::assertStringContainsString('cta', $button);
        self::assertStringContainsString('https://example.com/pay', $button);
        self::assertStringContainsString('v:roundrect', $button);
    }

    private static function builder(): EmailRendererBuilder
    {
        return EmailRendererBuilder::create()->setCacheDirectory(self::$directory.'/cache');
    }

    /**
     * @return list<string>
     */
    private static function files(): array
    {
        return glob(\dirname(__DIR__).'/{*,components/*}.md', \GLOB_BRACE) ?: [];
    }
}
