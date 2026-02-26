<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    File::delete(base_path('CLAUDE.md'));
    File::deleteDirectory(base_path('.claude'));
});

it('installs CLAUDE.md and settings for api projects', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    expect(base_path('CLAUDE.md'))->toBeFile();
    expect(base_path('.claude/settings.json'))->toBeFile();
});

it('installs CLAUDE.md and settings for inertia projects', function (): void {
    Artisan::call('hisoft:claude', ['--inertia' => true]);

    expect(base_path('CLAUDE.md'))->toBeFile();
    expect(base_path('.claude/settings.json'))->toBeFile();
});

it('CLAUDE.md for api contains shared and api conventions', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $content = File::get(base_path('CLAUDE.md'));

    expect($content)->toContain('Hisoft Laravel Conventions (API)');
    expect($content)->toContain('Engineering Conventions');
    expect($content)->toContain('Exception Handling');
    expect($content)->toContain('Testing Strategy');
    expect($content)->toContain('PHPDoc Conventions');
    expect($content)->toContain('Static Analysis Conventions');
    expect($content)->toContain('CRUD Guidelines');
    expect($content)->toContain('API Resources');
});

it('CLAUDE.md for api does not contain inertia conventions', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $content = File::get(base_path('CLAUDE.md'));

    expect($content)->not->toContain('Inertia Pages Conventions');
    expect($content)->not->toContain('Inertia Forms Conventions');
    expect($content)->not->toContain('Inertia Props Conventions');
    expect($content)->not->toContain('Inertia Components Conventions');
    expect($content)->not->toContain('useForm');
});

it('CLAUDE.md for inertia contains shared and inertia conventions', function (): void {
    Artisan::call('hisoft:claude', ['--inertia' => true]);

    $content = File::get(base_path('CLAUDE.md'));

    expect($content)->toContain('Hisoft Laravel Conventions (Inertia)');
    expect($content)->toContain('Engineering Conventions');
    expect($content)->toContain('Exception Handling');
    expect($content)->toContain('Testing Strategy');
    expect($content)->toContain('PHPDoc Conventions');
    expect($content)->toContain('Static Analysis Conventions');
    expect($content)->toContain('Inertia Pages Conventions');
    expect($content)->toContain('Inertia Forms Conventions');
    expect($content)->toContain('Inertia Props Conventions');
    expect($content)->toContain('Inertia Components Conventions');
    expect($content)->toContain('useForm');
});

it('CLAUDE.md for inertia does not contain api-only conventions', function (): void {
    Artisan::call('hisoft:claude', ['--inertia' => true]);

    $content = File::get(base_path('CLAUDE.md'));

    expect($content)->not->toContain('CRUD Guidelines');
    expect($content)->not->toContain('API Resources');
});

it('settings.json for api allows php artisan commands', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $settings = json_decode(File::get(base_path('.claude/settings.json')), true);

    expect($settings['permissions']['allow'])->toContain('Bash(php artisan *)');
    expect($settings['permissions']['allow'])->toContain('Bash(./vendor/bin/pest *)');
    expect($settings['permissions']['allow'])->toContain('Bash(./vendor/bin/pint *)');
    expect($settings['permissions']['allow'])->toContain('Bash(./vendor/bin/phpstan *)');
});

it('settings.json for api denies reading env files', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $settings = json_decode(File::get(base_path('.claude/settings.json')), true);

    expect($settings['permissions']['deny'])->toContain('Read(./.env)');
    expect($settings['permissions']['deny'])->toContain('Read(./.env.*)');
    expect($settings['permissions']['deny'])->toContain('Bash(git push *)');
});

it('settings.json for api does not include frontend tools', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $settings = json_decode(File::get(base_path('.claude/settings.json')), true);

    expect($settings['permissions']['allow'])->not->toContain('Bash(npm run *)');
    expect($settings['permissions']['allow'])->not->toContain('Bash(npx prettier *)');
    expect($settings['permissions']['allow'])->not->toContain('Bash(npx tsc *)');
});

it('settings.json for inertia includes frontend tools', function (): void {
    Artisan::call('hisoft:claude', ['--inertia' => true]);

    $settings = json_decode(File::get(base_path('.claude/settings.json')), true);

    expect($settings['permissions']['allow'])->toContain('Bash(npm run *)');
    expect($settings['permissions']['allow'])->toContain('Bash(npx prettier *)');
    expect($settings['permissions']['allow'])->toContain('Bash(npx tsc *)');
});

it('settings.json is valid json', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $raw = File::get(base_path('.claude/settings.json'));

    expect(json_decode($raw))->not->toBeNull();
    expect(json_last_error())->toBe(JSON_ERROR_NONE);
});

it('settings.json contains hooks for post tool use', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $settings = json_decode(File::get(base_path('.claude/settings.json')), true);

    expect($settings)->toHaveKey('hooks');
    expect($settings['hooks'])->toHaveKey('PostToolUse');
});

it('prompts for project type when no option is provided', function (): void {
    $this->artisan('hisoft:claude')
        ->expectsChoice('What type of project is this?', 'api', ['api' => 'API (PHP only)', 'inertia' => 'Inertia (PHP + Vue/React)'])
        ->assertSuccessful();

    expect(base_path('CLAUDE.md'))->toBeFile();

    $content = File::get(base_path('CLAUDE.md'));
    expect($content)->toContain('Hisoft Laravel Conventions (API)');
});

it('fails when both api and inertia options are provided', function (): void {
    $this->artisan('hisoft:claude', ['--api' => true, '--inertia' => true])
        ->assertFailed();
});

it('does not overwrite CLAUDE.md without force flag', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $targetPath = base_path('CLAUDE.md');
    $customContent = "# Custom Rules\n\nThis was modified.";
    File::put($targetPath, $customContent);

    $this->artisan('hisoft:claude', ['--api' => true])
        ->expectsConfirmation('File CLAUDE.md already exists. Overwrite?', 'no')
        ->assertSuccessful();

    expect(File::get($targetPath))->toBe($customContent);
});

it('overwrites CLAUDE.md with force flag', function (): void {
    Artisan::call('hisoft:claude', ['--api' => true]);

    $targetPath = base_path('CLAUDE.md');
    $customContent = "# Custom Rules\n\nThis was modified.";
    File::put($targetPath, $customContent);

    Artisan::call('hisoft:claude', ['--api' => true, '--force' => true]);

    $content = File::get($targetPath);
    expect($content)->toContain('Hisoft Laravel Conventions');
    expect($content)->not->toBe($customContent);
});

it('creates .claude directory if it does not exist', function (): void {
    expect(base_path('.claude'))->not->toBeDirectory();

    Artisan::call('hisoft:claude', ['--api' => true]);

    expect(base_path('.claude'))->toBeDirectory();
    expect(base_path('.claude/settings.json'))->toBeFile();
});
