<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use Tests\TestCase;

class PhaseFiveAccountingAndReportsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unbalanced_journal_entry_is_rejected(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $service = app(AccountingService::class);
        $service->ensureDefaultAccounts($owner->tenant_id);

        $cash = ChartOfAccount::where('tenant_id', $owner->tenant_id)->where('code', '1010')->firstOrFail();
        $revenue = ChartOfAccount::where('tenant_id', $owner->tenant_id)->where('code', '4010')->firstOrFail();

        $this->expectException(InvalidArgumentException::class);

        $service->postEntry(
            $owner->tenant_id,
            null,
            now()->toDateString(),
            'Unbalanced test',
            [
                ['account_id' => $cash->id, 'debit' => 1000, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 900],
            ]
        );
    }

    public function test_double_entry_posting_and_reversal_works_and_updates_trial_balance(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $cash = ChartOfAccount::where('tenant_id', $owner->tenant_id)->where('code', '1010')->firstOrFail();
        $revenue = ChartOfAccount::where('tenant_id', $owner->tenant_id)->where('code', '4010')->firstOrFail();

        $this->post(route('accounting.entries.store'), [
            'entry_date' => now()->toDateString(),
            'description' => 'Fuel cash sales posting',
            'debit_account_id' => $cash->id,
            'credit_account_id' => $revenue->id,
            'amount' => 25000,
        ])->assertRedirect();

        $this->get(route('accounting.index'))
            ->assertStatus(200)
            ->assertSee('25,000.00');

        $entry = JournalEntry::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();
        $this->post(route('accounting.entries.reverse', $entry))->assertRedirect();

        $this->assertEquals('reversed', $entry->fresh()->status);
        $this->assertNotNull($entry->fresh()->reversed_by_entry_id);
    }

    public function test_reports_page_and_csv_export_work(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $this->get(route('reports.index'))->assertStatus(200)->assertSee('Reports &amp; Analytics', false);

        $export = $this->get(route('reports.export'));
        $export->assertStatus(200);
        $this->assertStringContainsString('text/csv', $export->headers->get('content-type'));
    }
}
