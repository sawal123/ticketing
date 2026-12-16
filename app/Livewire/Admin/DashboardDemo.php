<?php

namespace App\Livewire\Admin;

use App\Models\Cart;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Reports\FinancialSnapshotService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class DashboardDemo extends Component
{
    use WithPagination;

    public $search = '';

    public function mount(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }

    public function render()
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);

        $snapshot = app(FinancialSnapshotService::class);
        $ownerRevenueExpression = $snapshot->ownerRevenueSqlExpression();

        // 1. Core Metrics
        $totalUsers = User::where('role', 'user')->count();

        $totalOmset = (int) Cart::query()
            ->from('carts')
            ->leftJoinSub($snapshot->cartLineSnapshotSubquery(), 'line_snapshots', function ($join) {
                $join->on('line_snapshots.uid', '=', 'carts.uid');
            })
            ->where('carts.status', Cart::STATUS_SUCCESS)
            ->whereNull('carts.deleted_at')
            ->selectRaw("COALESCE(SUM($ownerRevenueExpression), 0) as total_omset")
            ->value('total_omset');

        $totalTransactions = Cart::where('status', Cart::STATUS_SUCCESS)->count();

        // 2. Demographic Data (Gender & Age aggregated in SQL)
        $genderExpression = "LOWER(TRIM(COALESCE(CASE WHEN carts.payment_type = 'cash' THEN cashes.gender ELSE users.gender END, '')))";
        $birthdayExpression = "CASE WHEN carts.payment_type = 'cash' THEN cashes.lahir ELSE users.birthday END";

        $demographics = Cart::query()
            ->from('carts')
            ->leftJoin('users', 'users.uid', '=', 'carts.user_uid')
            ->leftJoin('cashes', function ($join) {
                $join->on('cashes.uid', '=', 'carts.uid')
                    ->whereNull('cashes.deleted_at');
            })
            ->where('carts.status', Cart::STATUS_SUCCESS)
            ->whereNull('carts.deleted_at')
            ->selectRaw("$genderExpression as gender, $birthdayExpression as birthday, COUNT(*) as aggregate_count")
            ->groupByRaw("$genderExpression, $birthdayExpression")
            ->get();

        $genderData = ['pria' => 0, 'wanita' => 0];
        $ageData = ['<18' => 0, '18-25' => 0, '>25' => 0];

        foreach ($demographics as $row) {
            $count = (int) ($row->aggregate_count ?? 0);

            if ($row->gender === 'laki-laki' || $row->gender === 'pria') {
                $genderData['pria'] += $count;
            } elseif ($row->gender === 'perempuan' || $row->gender === 'wanita') {
                $genderData['wanita'] += $count;
            }

            try {
                $age = filled($row->birthday) ? Carbon::parse($row->birthday)->age : null;
            } catch (Throwable) {
                $age = null;
            }

            if ($age !== null) {
                if ($age < 18) {
                    $ageData['<18'] += $count;
                } elseif ($age <= 25) {
                    $ageData['18-25'] += $count;
                } else {
                    $ageData['>25'] += $count;
                }
            }
        }

        // 3. Trend Data (Last 7 days)
        $last7Days = collect(range(6, 0))->map(function ($days) {
            return Carbon::now()->subDays($days)->format('Y-m-d');
        });

        $dailyRows = Cart::query()
            ->from('carts')
            ->leftJoinSub($snapshot->cartLineSnapshotSubquery(), 'line_snapshots', function ($join) {
                $join->on('line_snapshots.uid', '=', 'carts.uid');
            })
            ->where('carts.status', Cart::STATUS_SUCCESS)
            ->whereNull('carts.deleted_at')
            ->where('carts.created_at', '>=', Carbon::now()->subDays(7)->startOfDay())
            ->selectRaw("
                DATE(carts.created_at) as date,
                SUM($ownerRevenueExpression) as revenue,
                SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' THEN COALESCE(line_snapshots.total_quantity, 0) ELSE 0 END) as cash_qty,
                SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) != 'cash' THEN COALESCE(line_snapshots.total_quantity, 0) ELSE 0 END) as noncash_qty
            ")
            ->groupByRaw('DATE(carts.created_at)')
            ->get()
            ->keyBy('date');

        $revenueTrend = $last7Days->map(fn ($date) => (int) ($dailyRows->has($date) ? $dailyRows[$date]->revenue : 0))->toArray();
        $cashTrend = $last7Days->map(fn ($date) => (int) ($dailyRows->has($date) ? $dailyRows[$date]->cash_qty : 0))->toArray();
        $nonCashTrend = $last7Days->map(fn ($date) => (int) ($dailyRows->has($date) ? $dailyRows[$date]->noncash_qty : 0))->toArray();
        $chartLabels = $last7Days->map(fn ($date) => Carbon::parse($date)->format('d M'))->toArray();

        // 4. Recent Transactions for Table
        $recentRelations = ['user', 'event'];
        if (Schema::hasTable('carts')) {
            $recentRelations[] = 'cart.hargaCarts';
            if (Schema::hasTable('cashes')) {
                $recentRelations[] = 'cart.cashBuyer';
            }
        }

        $recentTransactions = Transaction::with($recentRelations)
            ->where('status_transaksi', 'SUCCESS')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('livewire.admin.dashboard-demo', [
            'totalUsers' => $totalUsers,
            'totalOmset' => $totalOmset,
            'totalTransactions' => $totalTransactions,
            'genderData' => $genderData,
            'ageData' => $ageData,
            'revenueTrend' => $revenueTrend,
            'cashTrend' => $cashTrend,
            'nonCashTrend' => $nonCashTrend,
            'chartLabels' => $chartLabels,
            'recentTransactions' => $recentTransactions,
        ])->layout('admin.layout', ['title' => 'Dashboard Demo']);
    }
}
