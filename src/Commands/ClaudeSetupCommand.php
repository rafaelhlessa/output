<?php

namespace Hisoft\Conventions\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Command to install Claude Code CLI configuration.
 *
 * Copies CLAUDE.md (with conventions embedded) to the project root
 * and creates .claude/settings.json with permissions and hooks,
 * allowing Claude Code CLI to automatically load the project conventions.
 *
 * @package Hisoft\Conventions\Commands
 */
class ClaudeSetupCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'hisoft:claude
                            {--api : Install configuration for API projects (PHP only)}
                            {--inertia : Install configuration for Inertia projects (PHP + Vue/React)}
                            {--force : Overwrite existing files without confirmation}';

    /**
     * @var string
     */
    protected $description = 'Install Claude Code CLI configuration for Hisoft conventions';

    /**
     * Execute the command.
     */
    public function handle(): int
    {
        $type = $this->resolveType();

        if ($type === null) {
            return self::FAILURE;
        }

        $claudeMdSource = __DIR__ . "/../../resources/claude/hisoft-{$type}.md";
        $settingsSource = __DIR__ . "/../../resources/claude/settings-{$type}.json";

        $claudeMdTarget  = base_path('CLAUDE.md');
        $settingsTarget  = base_path('.claude/settings.json');

        if (! File::exists($claudeMdSource)) {
            $this->error('CLAUDE.md template not found in package.');
            return self::FAILURE;
        }

        if (! File::exists($settingsSource)) {
            $this->error('settings.json template not found in package.');
            return self::FAILURE;
        }

        // Install CLAUDE.md
        if (File::exists($claudeMdTarget) && ! $this->option('force')) {
            if (! $this->confirm('File CLAUDE.md already exists. Overwrite?')) {
                $this->info('Operation cancelled.');
                return self::SUCCESS;
            }
        }

        File::copy($claudeMdSource, $claudeMdTarget);
        $this->info("✓ CLAUDE.md ({$type}) installed at CLAUDE.md");

        // Install .claude/settings.json
        if (File::exists($settingsTarget) && ! $this->option('force')) {
            if (! $this->confirm('File .claude/settings.json already exists. Overwrite?')) {
                $this->info('.claude/settings.json skipped.');
                return self::SUCCESS;
            }
        }

        File::ensureDirectoryExists(dirname($settingsTarget));
        File::copy($settingsSource, $settingsTarget);
        $this->info("✓ Claude settings ({$type}) installed at .claude/settings.json");

        return self::SUCCESS;
    }

    /**
     * Resolve the project type from options or prompt.
     */
    private function resolveType(): ?string
    {
        if ($this->option('api') && $this->option('inertia')) {
            $this->error('Cannot use both --api and --inertia options.');
            return null;
        }

        if ($this->option('api')) {
            return 'api';
        }

        if ($this->option('inertia')) {
            return 'inertia';
        }

        $choice = $this->choice(
            'What type of project is this?',
            ['api' => 'API (PHP only)', 'inertia' => 'Inertia (PHP + Vue/React)'],
            'api'
        );

        return $choice;
    }
}
