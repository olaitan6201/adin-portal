<?php

namespace App\Console\Commands;

use App\Services\Sso\SsoOperationsHealth;
use Illuminate\Console\Command;

class SsoOperationsStatus extends Command
{
    protected $signature = 'sso:operations:status
        {--window=15 : Audit window in minutes (1-1440)}
        {--json : Output redacted JSON signals}';

    protected $description = 'Show redacted SSO provider health signals and alerts';

    public function handle(SsoOperationsHealth $health): int
    {
        $window = max(1, min(1440, (int) $this->option('window')));
        $snapshot = $health->snapshot($window);

        if ($this->option('json')) {
            $this->line(json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        } else {
            $this->info('SSO status: '.$snapshot['status']);
            $this->line('Alert route: '.$snapshot['alert_route']);
            $this->line('Responsible responder: '.$snapshot['responsible_responder']);
            $this->table(['Signal', 'Value'], collect($snapshot['signals'])->map(fn ($value, $key) => [$key, $value])->values()->all());
            $this->line('Alerts: '.($snapshot['alerts'] === [] ? 'none' : implode(', ', $snapshot['alerts'])));
        }

        return $snapshot['status'] === 'ok' ? self::SUCCESS : self::FAILURE;
    }
}
