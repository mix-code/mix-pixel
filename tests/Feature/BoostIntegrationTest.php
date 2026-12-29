<?php

use Illuminate\Support\Collection;
use Laravel\Boost\Concerns\RendersBladeGuidelines;
use Laravel\Boost\Install\GuidelineAssist;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\Skill;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Install\SkillWriter;
use Laravel\Boost\Support\RenderFailures;
use Laravel\Boost\Support\SkillParseFailures;
use Laravel\Roster\ProjectManager;

it('renders the Boost package guideline cleanly with zero failures or raw Blade artifacts', function () {
    app(RenderFailures::class)->flush();

    $renderer = new class
    {
        use RendersBladeGuidelines;

        public function render(string $path): string
        {
            return $this->renderBladeFile($path);
        }

        protected function getGuidelineAssist(): GuidelineAssist
        {
            return new GuidelineAssist(app(ProjectManager::class), new GuidelineConfig);
        }
    };

    $guidelinePath = dirname(__DIR__, 2).'/resources/boost/guidelines/core.blade.php';

    expect(file_exists($guidelinePath))->toBeTrue();

    $rendered = $renderer->render($guidelinePath);

    expect(app(RenderFailures::class)->paths())->toBe([])
        ->and($rendered)->toContain('# MixPixel')
        ->and($rendered)->toContain('php artisan mix-pixel:diagnose')
        ->and($rendered)->toContain('mix-pixel-development')
        ->and($rendered)->toContain('mix-pixel-testing')
        ->and($rendered)->toContain('<!-- Track a Conversion -->')
        ->and($rendered)->not->toContain('@boostsnippet')
        ->and($rendered)->not->toContain('@php')
        ->and($rendered)->not->toContain('{{');
});

it('exposes valid discoverable Boost skills with clean YAML frontmatter and rendered Blade output', function () {
    app(SkillParseFailures::class)->flush();
    app(RenderFailures::class)->flush();

    $composer = new class(app(ProjectManager::class)) extends SkillComposer
    {
        /**
         * @return Collection<string, Skill>
         */
        public function discover(string $directory): Collection
        {
            return $this->discoverSkillsFromDirectory($directory, 'mix-code/mix-pixel');
        }

        public function renderSkill(string $path): string
        {
            return $this->renderBladeFile($path);
        }
    };

    $skillsDir = dirname(__DIR__, 2).'/resources/boost/skills';
    $skills = $composer->discover($skillsDir);
    $names = $skills->keys()->sort()->values()->all();

    expect(app(SkillParseFailures::class)->all())->toBe([])
        ->and(app(RenderFailures::class)->paths())->toBe([])
        ->and($names)->toBe(['mix-pixel-development', 'mix-pixel-testing']);

    foreach ($skills as $skill) {
        expect(SkillWriter::isValidSkillName($skill->name))->toBeTrue()
            ->and(basename($skill->path))->toBe($skill->name)
            ->and($skill->description)->toStartWith('Use when');

        $rendered = $composer->renderSkill($skill->path.'/SKILL.blade.php');

        expect($rendered)->not->toContain('@boostsnippet')
            ->and($rendered)->not->toContain('@php')
            ->and($rendered)->not->toContain('{{');
    }

    expect(file_exists($skillsDir.'/mix-pixel-development/references/providers-and-mapping.md'))->toBeTrue();
});

it('references only existing MixPixel classes, interfaces, and enums in Boost docs', function () {
    $root = dirname(__DIR__, 2).'/resources/boost';
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
    $missing = [];
    $checked = 0;

    foreach ($iterator as $file) {
        if (! $file->isFile()) {
            continue;
        }

        $content = (string) file_get_contents($file->getRealPath());
        preg_match_all('/MixCode\\\\MixPixel(?:\\\\[A-Z][A-Za-z0-9_]*)+/', $content, $matches);

        foreach (array_unique($matches[0]) as $fqcn) {
            $checked++;

            if (! class_exists($fqcn) && ! interface_exists($fqcn) && ! enum_exists($fqcn)) {
                $missing[] = $file->getFilename().': '.$fqcn;
            }
        }
    }

    expect($checked)->toBeGreaterThan(10)
        ->and($missing)->toBe([]);
});

it('does not exclude resources/boost from Composer distributions via .gitattributes', function () {
    $gitattributes = (string) file_get_contents(dirname(__DIR__, 2).'/.gitattributes');

    expect($gitattributes)->not->toMatch('/^\/resources\s+export-ignore/m')
        ->and($gitattributes)->not->toMatch('/^\/resources\/boost\s+export-ignore/m');
});
