<?php

namespace Typefoundry\LetterpressBladeDocs;

use Typefoundry\Letterpress\Blade\EmailRenderer;
use Typefoundry\Letterpress\Blade\EmailRendererBuilder;
use Typefoundry\Letterpress\RenderedEmail;

final class BladeEngine implements DocsEngine
{
    private readonly EmailRenderer $renderer;

    /**
     * @param string $cacheDirectory of the compiled templates
     */
    public function __construct(string $cacheDirectory)
    {
        // As the documentation is read: with Tailwind, the classes of the examples are their props
        $this->renderer = EmailRendererBuilder::create()->setCacheDirectory($cacheDirectory)->enableTailwind()->build();
    }

    public function render(string $template, string $name): RenderedEmail
    {
        return $this->renderer->renderString($template);
    }

    public function tabs(string $source): array
    {
        return ['blade' => ['label' => 'Blade', 'tooltip' => '', 'code' => $source]];
    }

    public function language(): string
    {
        return 'blade';
    }
}
