<?php

namespace Database\Seeders;

use App\Models\Connection;
use App\Models\NumberRange;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for a presentable dashboard: a manager with agents and
 * clients, ranges with a numbers pool, live-looking connections and
 * ~30 days of SMS traffic. Safe to run more than once: it skips
 * everything when the demo manager already exists.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('username', 'manager1')->exists()) {
            $this->command?->warn('Demo data already present; nothing done.');

            return;
        }

        $admin = User::where('role', 'admin')->first()
            ?? User::factory()->admin()->create(['username' => 'admin', 'password' => Hash::make('admin123')]);

        $manager = User::factory()->manager($admin)->create(['username' => 'manager1']);

        $agents = collect(['Sanukhan', 'RazaRathour', 'imwasimarif', 'Asher7886', 'Hamzu2'])
            ->map(fn (string $name) => User::factory()->agent($manager)->create(['username' => $name]));

        foreach ($agents->take(3) as $agent) {
            User::factory()->client($agent)->create();
        }
        User::factory()->test()->create(['username' => 'tester1']);

        $ranges = collect([
            ['name' => 'PK Zong Premium', 'country_code' => 'PK', 'country_name' => 'Pakistan', 'operator' => 'Zong', 'prefix' => '92311'],
            ['name' => 'PK Jazz Gold', 'country_code' => 'PK', 'country_name' => 'Pakistan', 'operator' => 'Jazz', 'prefix' => '92300'],
            ['name' => 'UK Vodafone', 'country_code' => 'GB', 'country_name' => 'United Kingdom', 'operator' => 'Vodafone', 'prefix' => '4474'],
        ])->map(fn (array $attrs) => NumberRange::factory()->create($attrs + [
            'daily_limit' => 500,
            'weekly_limit' => 3000,
            'created_by' => $admin->id,
        ]));

        // Numbers pool: 120 per range, ~70% assigned to a random agent.
        $msisdns = [];
        foreach ($ranges as $range) {
            $rows = [];
            for ($i = 0; $i < 120; $i++) {
                $msisdn = $range->prefix.str_pad((string) $i, 12 - strlen($range->prefix), '0', STR_PAD_LEFT);
                $assigned = $i < 84;
                $agentId = $assigned ? $agents->random()->id : null;
                $rows[] = [
                    'range_id' => $range->id,
                    'msisdn' => $msisdn,
                    'status' => $assigned ? 'assigned' : 'free',
                    'assigned_agent_id' => $agentId,
                    'payment_term' => $assigned ? 'postpaid' : null,
                    'allocated_at' => $assigned ? now()->subDays(rand(1, 29)) : null,
                    'created_at' => now()->subDays(30),
                    'updated_at' => now()->subDays(30),
                ];
                if ($assigned) {
                    $msisdns[] = ['msisdn' => $msisdn, 'range_id' => $range->id, 'agent_id' => $agentId];
                }
            }
            DB::table('numbers')->insert($rows);
        }

        // Connections, so CONNECTIVITY shows live figures.
        foreach ([['PK-Zong-SMPP', 2775], ['PK-Jazz-SMPP', 2776], ['UK-Voda-SMPP', 2777]] as [$name, $port]) {
            Connection::create([
                'kind' => 'smpp_receive', 'name' => $name, 'mode' => 'server', 'port' => $port,
                'system_id' => strtolower(str_replace('-', '_', $name)), 'password' => 'demo1234',
                'state' => 'bound', 'enabled' => true,
            ]);
        }
        Connection::create([
            'kind' => 'http_receive', 'name' => 'HTTP-Inbound', 'mode' => 'server',
            'ip_whitelist' => ['127.0.0.1'], 'field_map' => ['zong' => ['range_id' => $ranges[0]->id]],
            'state' => 'listening', 'enabled' => true,
        ]);

        // ~30 days of SMS traffic, heavier in recent days.
        $clis = ['Viber', 'WhatsApp', 'Facebook', 'Google', 'ALIPAY', 'Apple', 'Yango', 'Telegram', 'TikTok'];
        // Numbers only get their ids on insert, so map them back for number_id.
        $numberIds = DB::table('numbers')->pluck('id', 'msisdn');
        $rows = [];
        for ($day = 29; $day >= 0; $day--) {
            $count = $day === 0 ? 100 : rand(150, 350);
            for ($i = 0; $i < $count; $i++) {
                $n = $msisdns[array_rand($msisdns)];
                $status = rand(1, 100) <= 82 ? 'delivered' : (rand(1, 100) <= 75 ? 'rejected' : 'failed');
                $delivered = $status === 'delivered';
                // Provider pays us the rate; manager and agent take their cut, the rest is the house's.
                $rate = $delivered ? rand(100, 600) / 10000 : 0;
                $agentPayout = round($rate * 0.8, 4);
                $managerPayout = round($rate * 0.05, 4);
                $rows[] = [
                    'msisdn' => $n['msisdn'],
                    'cli' => $clis[array_rand($clis)],
                    'message' => 'Your verification code is '.rand(100000, 999999),
                    'provider' => 'Zenix',
                    'source' => rand(1, 100) <= 70 ? 'smpp' : 'http',
                    'status' => $status,
                    'reject_reason' => $status === 'rejected' ? 'daily_cap' : null,
                    'range_id' => $n['range_id'],
                    'number_id' => $numberIds[$n['msisdn']] ?? null,
                    'agent_id' => $n['agent_id'],
                    'manager_id' => $manager->id,
                    'provider_rate' => $rate,
                    'manager_payout' => $managerPayout,
                    'agent_payout' => $agentPayout,
                    'admin_payout' => round($rate - $agentPayout - $managerPayout, 4),
                    'received_at' => now()->subDays($day)->setTime(rand(0, 23), rand(0, 59), rand(0, 59)),
                ];
                if (count($rows) === 500) {
                    DB::table('sms_messages')->insert($rows);
                    $rows = [];
                }
            }
        }
        if ($rows !== []) {
            DB::table('sms_messages')->insert($rows);
        }

        $this->command?->info('Demo data seeded: '.User::count().' users, '
            .DB::table('numbers')->count().' numbers, '
            .DB::table('sms_messages')->count().' sms messages.');
    }
}
