<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\ApprovalSnapshot;
use App\Models\AuditLog;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetDemoData extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:reset-demo-data
        {--force : Run without interactive confirmation}
        {--keep-audit : Keep audit_logs rows}';

    /**
     * @var string
     */
    protected $description = 'Clear demo/operational records so production starts from a clean slate (keeps Owner/Manager/Dev, SiteSetting, catalog/public structure).';

    public function handle(): int
    {
        $keep = [
            'owner@tendaroderindonesia.my.id',
            'manager@tendaroderindonesia.my.id',
            'developer@tendaroderindonesia.my.id',
        ];

        $this->warn('This will DELETE operational/demo data.');
        $this->line('Keeps: users '.implode(', ', $keep).'; SiteSetting; catalog/packages/categories; gallery/media; testimonials; areas; blog; wiki.');
        $this->line('Deletes: events, kebutuhan_events, vendors, event_vendors, budget_events, pengeluaran, orders, order_items, approval_snapshots, audit_logs (unless --keep-audit), promotions, license legal doc, and all other user accounts (clients/staff/vendors/demo).');

        if (! $this->option('force') && ! $this->confirm('Continue?', false)) {
            $this->info('Cancelled.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($keep): void {
            // Children first.
            DB::table('pengeluaran')->delete();
            DB::table('budget_events')->delete();
            DB::table('event_vendors')->delete();
            DB::table('kebutuhan_events')->delete();
            DB::table('events')->delete();
            DB::table('order_items')->delete();
            DB::table('orders')->delete();
            DB::table('approval_snapshots')->delete();
            // Vendor accounts reference vendors; detach then delete vendors.
            DB::table('users')->whereNotNull('vendor_id')->update(['vendor_id' => null]);
            DB::table('vendors')->delete();

            // Emptied per production decision: promos and license are filled by manager/owner.
            // Terms/privacy are kept (can be edited in dashboard).
            DB::table('promotions')->delete();
            DB::table('site_legal_documents')->where('doc_type', 'license')->delete();

            if (! $this->option('keep-audit')) {
                DB::table('audit_logs')->delete();
            }

            // Remove demo/client/staff/vendor user accounts; keep the 3 essentials.
            DB::table('users')
                ->whereNotIn('email', $keep)
                ->delete();

            // Ensure kept accounts are active, named generically, and not flagged as AIO.
            DB::table('users')->whereIn('email', $keep)->update(['is_aio' => false]);
        });

        $this->info('Demo/operational data cleared.');
        $this->line('Remaining users:');
        foreach (User::query()->orderBy('id')->get(['id','nama','email','peran','status']) as $u) {
            $this->line(" - #{$u->id} {$u->nama} <{$u->email}> {$u->peran->value} {$u->status->value}");
        }

        return self::SUCCESS;
    }
}
