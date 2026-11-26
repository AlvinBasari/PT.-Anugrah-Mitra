<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockOpname;
use App\Models\User;
use App\Notifications\LowStockRopNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_login_with_username_and_password(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin',
            'password' => 'admin123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_seeded_dashboard_and_analysis_pages_load_cleanly(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/analysis')->assertOk();
        $this->actingAs($admin)->get('/items')->assertOk();
        $this->actingAs($admin)->get('/reports')->assertOk();
        $this->actingAs($admin)->get('/activity-logs')->assertOk();
    }

    public function test_rbac_prevents_unauthorized_access(): void
    {
        $gudang = User::where('username', 'gudang')->firstOrFail();
        $poPending = PurchaseOrder::where('status', 'pending')->firstOrFail();

        // Staff Gudang tidak boleh akses Manajemen User
        $this->actingAs($gudang)->get('/users')->assertForbidden();

        // Staff Gudang tidak boleh Approve PO
        $this->actingAs($gudang)->post(route('purchase-orders.approve', $poPending))->assertForbidden();
    }

    public function test_multi_item_outbound_updates_stock_and_triggers_rop_notification(): void
    {
        Notification::fake();

        $gudang = User::where('username', 'gudang')->firstOrFail();
        $item = Item::where('code', 'BRG-0001')->firstOrFail();
        $initialStock = $item->current_stock;

        $response = $this->actingAs($gudang)->post(route('transactions.store'), [
            'type' => 'out',
            'transaction_date' => now()->toDateString(),
            'recipient' => 'Proyek Uji Coba',
            'items' => [
                [
                    'item_id' => $item->id,
                    'quantity' => 2,
                    'unit_price' => $item->selling_price,
                ],
            ],
        ]);

        $response->assertRedirect();
        $item->refresh();
        $this->assertEquals($initialStock - 2, $item->current_stock);

        if ($item->current_stock <= $item->effectiveThreshold()) {
            Notification::assertSentTo(
                User::where('username', 'manager')->first(),
                LowStockRopNotification::class
            );
        }
    }

    public function test_purchase_order_approval_and_goods_receipt_increments_stock(): void
    {
        $manager = User::where('username', 'manager')->firstOrFail();
        $gudang = User::where('username', 'gudang')->firstOrFail();
        $po = PurchaseOrder::where('status', 'pending')->with('items.item')->firstOrFail();
        $firstPoItem = $po->items->first();
        $stockBefore = $firstPoItem->item->current_stock;

        // 1. Manager menyetujui PO
        $this->actingAs($manager)
            ->post(route('purchase-orders.approve', $po))
            ->assertRedirect();

        $this->assertEquals('approved', $po->fresh()->status);

        // 2. Staff Gudang menerima barang (Goods Receipt)
        $this->actingAs($gudang)
            ->post(route('purchase-orders.receive', $po))
            ->assertRedirect();

        $this->assertEquals('received', $po->fresh()->status);
        $this->assertEquals($stockBefore + $firstPoItem->quantity, $firstPoItem->item->fresh()->current_stock);
    }

    public function test_stock_opname_completion_adjusts_system_stock(): void
    {
        $gudang = User::where('username', 'gudang')->firstOrFail();
        $manager = User::where('username', 'manager')->firstOrFail();
        $item = Item::where('code', 'BRG-0010')->firstOrFail();

        $this->actingAs($gudang)->post(route('stock-opnames.store'), [
            'opname_date' => now()->toDateString(),
            'notes' => 'Uji opname',
            'items' => [
                [
                    'item_id' => $item->id,
                    'physical_stock' => 27,
                    'notes' => '3 unit rusak',
                ],
            ],
        ])->assertRedirect();

        $opname = StockOpname::latest('id')->firstOrFail();
        $this->assertEquals('draft', $opname->status);

        $this->actingAs($manager)
            ->post(route('stock-opnames.complete', $opname))
            ->assertRedirect();

        $this->assertEquals('completed', $opname->fresh()->status);
        $this->assertEquals(27, $item->fresh()->current_stock);
    }

    public function test_pdf_and_excel_reports_can_be_exported(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('reports.stock-pdf'))->assertOk();
        $this->actingAs($admin)->get(route('reports.analysis-pdf'))->assertOk();
        $this->actingAs($admin)->get(route('reports.stock-excel'))->assertOk();
    }
}
