<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'clients' => $this->countTable('investors'),
            'traders' => $this->countFirstExisting(['copy_traders']),
            'plans' => $this->countFirstExisting(['investment_plans', 'investmentplans']),
            'stocks' => $this->countFirstExisting(['stock', 'stocks']),
            'wallets' => $this->countFirstExisting(['walletaddress', 'walletaddresses']),
            'posts' => $this->countFirstExisting(['posts']),
        ];

        $clients = Investor::query()->orderByDesc('id')->get();

        return view('manager.admin.dashboard', compact('stats', 'clients'));
    }

    /**
     * Render a Manager module using the real database table available in the
     * existing installation. No migrations or replacement tables are used.
     */
    public function page(string $module)
    {
        $key = Str::slug($module);
        $meta = config("admin_pages.pages.{$key}");

        abort_unless(is_array($meta), 404, 'Manager module not found.');

        $table = $this->resolveTable($key, $meta['table'] ?? null);
        $rows = [];
        $columns = [];
        $schemaColumns = [];

        if ($table !== null) {
            try {
                $rows = DB::table($table)
                    ->orderByDesc($this->orderColumn($table))
                    ->limit(50)
                    ->get()
                    ->map(fn ($row) => (array) $row)
                    ->all();

                $columns = $rows
                    ? array_keys($rows[0])
                    : Schema::getColumnListing($table);
                $schemaColumns = Schema::getColumns($table);
            } catch (\Throwable $e) {
                Log::error('Manager module database read failed', [
                    'module' => $key,
                    'table' => $table,
                    'error' => $e->getMessage(),
                ]);

                session()->flash('error', 'The Manager module could not read its configured data source.');
            }
        }

        return view('manager.admin.modules.page', [
            'meta' => $meta,
            'rows' => $rows,
            'columns' => $columns,
            'schemaColumns' => $schemaColumns,
            'table' => $table,
            'key' => $key,
        ]);
    }

    /**
     * Keep legacy admin endpoints inside Laravel while only touching an
     * existing table/column when it is actually present.
     */
    public function operation(Request $request, string $operation)
    {
        $key = Str::slug($operation);
        $meta = config("admin_pages.pages.{$key}");

        if (!is_array($meta)) {
            return response()->json([
                'success' => false,
                'message' => 'Unknown admin operation.',
            ], 404);
        }

        if ($key === 'addplan') {
            $table = $this->resolveTable('investmentplan', 'investmentplans');
            abort_unless($table, 404, 'Investment plan storage is unavailable.');

            $schemaColumns = Schema::getColumns($table);
            $rules = ['plan_fields' => ['required', 'array']];
            $fillable = [];
            $columnMetadata = [];

            foreach ($schemaColumns as $column) {
                $name = $column['name'];
                $type = strtolower($column['type'] ?? 'string');

                if (in_array(strtolower($name), ['id', 'created_at', 'updated_at'], true) || !empty($column['auto_increment'])) {
                    continue;
                }

                $fillable[] = $name;
                $columnMetadata[$name] = $column;
                $fieldRules = [];
                $required = empty($column['nullable']) && ($column['default'] ?? null) === null;

                $fieldRules[] = $required ? 'required' : 'nullable';

                if (str_contains($type, 'json')) {
                    $fieldRules[] = 'json';
                } elseif (preg_match('/int|bool/', $type)) {
                    $fieldRules[] = 'integer';
                } elseif (preg_match('/decimal|numeric|float|double|real/', $type)) {
                    $fieldRules[] = 'numeric';
                } elseif (str_contains($type, 'date') || str_contains($type, 'time')) {
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:100';
                } else {
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:'.(str_contains($type, 'char') ? 255 : 10000);
                }

                $rules['plan_fields.'.$name] = $fieldRules;
            }

            $validated = $request->validate($rules);
            $submitted = $validated['plan_fields'] ?? [];
            $insert = [];

            foreach ($fillable as $name) {
                if (!array_key_exists($name, $submitted)) {
                    continue;
                }

                $value = $submitted[$name];

                if ($value === '') {
                    if (!empty($columnMetadata[$name]['nullable'])) {
                        $value = null;
                    } elseif (($columnMetadata[$name]['default'] ?? null) !== null) {
                        continue;
                    }
                }

                $insert[$name] = $value;
            }

            if (Schema::hasColumn($table, 'created_at')) {
                $insert['created_at'] = now();
            }
            if (Schema::hasColumn($table, 'updated_at')) {
                $insert['updated_at'] = now();
            }

            $planId = DB::table($table)->insertGetId($insert);

            Log::info('Admin added an investment plan', [
                'plan_id' => $planId,
                'admin_id' => session('Boss_id'),
                'table' => $table,
            ]);

            return back()->with('success', 'Investment plan added successfully.');
        }

        if ($key === 'addwallet') {
            $data = $request->validate([
                'wallet_address' => ['required', 'string', 'max:2048'],
                'wallet_type' => ['required', 'string', 'max:100'],
                'network' => ['nullable', 'string', 'max:100'],
            ]);

            $table = $this->resolveTable('mywallets', 'walletaddress');
            abort_unless($table, 404, 'Wallet address storage is unavailable.');

            $normalized = [];
            foreach (Schema::getColumnListing($table) as $column) {
                $normalized[strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $column))] = $column;
            }

            $fieldCandidates = [
                'wallet_address' => ['walletaddress', 'wallet_address', 'address', 'wallet'],
                'wallet_type' => ['wallettype', 'wallet_type', 'currency', 'type'],
                'network' => ['network', 'walletnetwork', 'wallet_network', 'chain'],
            ];

            $insert = [];
            foreach ($fieldCandidates as $input => $candidates) {
                $column = null;
                foreach ($candidates as $candidate) {
                    $candidate = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $candidate));
                    if (isset($normalized[$candidate])) {
                        $column = $normalized[$candidate];
                        break;
                    }
                }

                if (!$column) {
                    return back()->withInput()->with('error', 'The wallet table is missing a column for '.str_replace('_', ' ', $input).'.');
                }

                $insert[$column] = $data[$input] ?? '';
            }

            if (isset($normalized['createdat'])) {
                $insert[$normalized['createdat']] = now();
            }

            $walletId = DB::table($table)->insertGetId($insert);

            Log::info('Admin added a wallet address', [
                'wallet_id' => $walletId,
                'admin_id' => session('Boss_id'),
                'table' => $table,
            ]);

            return back()->with('success', 'Wallet address added successfully.');
        }

        if ($key === 'deleteplan') {
            $data = $request->validate([
                'id' => ['required', 'integer', 'min:1'],
            ]);

            $table = $this->resolveTable('investmentplan', 'investmentplans');
            abort_unless($table && Schema::hasColumn($table, 'id'), 404, 'Investment plan storage is unavailable.');

            try {
                $deleted = DB::table($table)->where('id', $data['id'])->delete();
            } catch (\\Illuminate\\Database\\QueryException $e) {
                Log::warning('Admin investment plan deletion was blocked', [
                    'plan_id' => $data['id'],
                    'admin_id' => session('Boss_id'),
                    'error' => $e->getMessage(),
                ]);

                return back()->with('error', 'This plan cannot be deleted because it is being used by existing investment records.');
            }

            if (!$deleted) {
                return back()->with('error', 'Investment plan was not found or has already been deleted.');
            }

            Log::warning('Admin deleted an investment plan', [
                'plan_id' => $data['id'],
                'admin_id' => session('Boss_id'),
                'table' => $table,
            ]);

            return back()->with('success', 'Investment plan deleted successfully.');
        }

        if ($key === 'deletewallet') {
            $data = $request->validate([
                'id' => ['required', 'integer', 'min:1'],
            ]);

            $table = $this->resolveTable('mywallets', 'walletaddress');
            abort_unless($table && Schema::hasColumn($table, 'id'), 404, 'Wallet address storage is unavailable.');

            $deleted = DB::table($table)->where('id', $data['id'])->delete();

            if (!$deleted) {
                return back()->with('error', 'Wallet address was not found or has already been deleted.');
            }

            Log::warning('Admin deleted a wallet address', [
                'wallet_id' => $data['id'],
                'admin_id' => session('Boss_id'),
                'table' => $table,
            ]);

            return back()->with('success', 'Wallet address deleted successfully.');
        }

        Log::info('Admin operation requested', [
            'operation' => $key,
            'admin_id' => session('Boss_id'),
            'payload_keys' => array_keys($request->except(['password', 'Password'])),
        ]);

        return response()->json([
            'success' => true,
            'message' => $meta['title'].' request received.',
            'operation' => $key,
        ]);
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login.admin')->with('success', 'You have been signed out.');
    }

    private function resolveTable(string $module, ?string $configured): ?string
    {
        $aliases = [
            'investmentplan' => ['investment_plans', 'investmentplans'],
            'selectinvestmentplans' => ['investment_plans', 'investmentplans'],
            'addplan' => ['investment_plans', 'investmentplans'],
            'updatedesc' => ['investment_plans', 'investmentplans'],
            'mywallets' => ['walletaddress', 'walletaddresses'],
            'selectwallet' => ['walletaddress', 'walletaddresses'],
            'addwallet' => ['walletaddress', 'walletaddresses'],
            'deletewallet' => ['walletaddress', 'walletaddresses'],
            'mystocks' => ['stock', 'stocks'],
            'addstock' => ['stock', 'stocks'],
            'processstock' => ['stock', 'stocks'],
            'insertstock' => ['stock', 'stocks'],
            'deletestock' => ['stock', 'stocks'],
            'selectfaq' => ['faqs', 'faq'],
            'faqcontainer' => ['faqs', 'faq'],
            'insertfaq' => ['faqs', 'faq'],
            'deletefaq' => ['faqs', 'faq'],
            'verification' => ['VerificationDocs', 'verification'],
            'addverificationlevel' => ['verification', 'VerificationDocs'],
            'deleteverification' => ['verification', 'VerificationDocs'],
            'deleteverificationdoc' => ['VerificationDocs', 'verification'],
            'resources' => ['resources'],
            'chat' => ['chat', 'chats'],
            'sendchat' => ['chats', 'chat'],
            'pages' => ['pages'],
            'editcontent' => ['pages'],
            'myagents' => ['agent'],
            'agentprofile' => ['agent'],
            'myclients' => ['investors'],
            'mytraders' => ['copy_traders'],
            'selecttraders' => ['copy_traders'],
        ];

        $candidates = $aliases[$module] ?? ($configured ? [$configured] : []);

        if ($configured && !in_array($configured, $candidates, true)) {
            array_unshift($candidates, $configured);
        }

        foreach (array_unique($candidates) as $candidate) {
            if (Schema::hasTable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function orderColumn(string $table): string
    {
        return Schema::hasColumn($table, 'id') ? 'id' : Schema::getColumnListing($table)[0] ?? 'id';
    }

    private function countFirstExisting(array $tables): int
    {
        foreach ($tables as $table) {
            if ($this->tableExists($table)) {
                return $this->countTable($table);
            }
        }

        return 0;
    }

    private function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    private function countTable(string $table): int
    {
        try {
            return Schema::hasTable($table) ? DB::table($table)->count() : 0;
        } catch (\Throwable) {
            return 0;
        }
    }
}
