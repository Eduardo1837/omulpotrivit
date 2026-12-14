<?php

namespace App\Console\Commands;

use App\Services\EntityLogService;
use Illuminate\Console\Command;

class TestSlackLogCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:test-slack {--level=info : Log level to send (info, warning, error)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test entity operation log through the entities channel (local file + Slack webhook)';

    /**
     * Execute the console command.
     */
    public function handle(EntityLogService $entityLog): int
    {
        $webhookUrl = config('logging.channels.entities_slack.url');

        if (empty($webhookUrl)) {
            $this->error('LOG_SLACK_WEBHOOK_URL is not configured.');
            $this->line('Add LOG_SLACK_WEBHOOK_URL=https://hooks.slack.com/services/... to your .env file, run `php artisan config:clear`, and try again.');

            return self::FAILURE;
        }

        $level = strtolower((string) $this->option('level'));
        if (!in_array($level, ['info', 'warning', 'error'], true)) {
            $this->error("Invalid level '{$level}'. Supported levels: info, warning, error.");

            return self::FAILURE;
        }

        $entityLog->log($level, EntityLogService::ENTITY_LISTING, 'slack_test', 0, [
            'message' => 'Test entity log message from php artisan logs:test-slack',
            'environment' => app()->environment(),
        ]);

        $this->info("Test [{$level}] entity log sent to entities_file and entities_slack.");

        return self::SUCCESS;
    }
}
