<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

it('ships a guideline that starts with a heading', function (): void {
    $guideline = (string) file_get_contents(dirname(__DIR__, 2).'/resources/boost/guidelines/core.md');

    expect($guideline)->toStartWith('# State Machine');
});

it('ships skills whose frontmatter Boost can install', function (string $skillDirectory): void {
    $content = (string) file_get_contents($skillDirectory.'/SKILL.md');

    expect($content)->toMatch('/^---\R.+?\R---\R/s');

    $frontmatter = Yaml::parse(Str::between($content, "---\n", "\n---"));

    expect($frontmatter)->toBeArray()->toHaveKey('name', basename($skillDirectory))
        ->and(data_get($frontmatter, 'description'))->toBeString()->toMatch('/^.{1,1024}$/su');
})->with(fn (): array => collect(glob(dirname(__DIR__, 2).'/resources/boost/skills/*', GLOB_ONLYDIR) ?: [])
    ->mapWithKeys(fn (string $skillDirectory): array => [basename($skillDirectory) => [$skillDirectory]])
    ->all());
