<?php

use App\Enums\OrderStatus;
use App\Models\Expense;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('customers and guests cannot see the dashboard or the expenses', function () {
    $expense = Expense::create(['spent_on' => '2026-12-01', 'category' => 'rent', 'amount' => 100]);
    $requests = [
        ['get', route('admin.home')], ['get', route('admin.expenses.index')],
        ['post', route('admin.expenses.store')], ['delete', route('admin.expenses.destroy', $expense)],
    ];

    foreach ($requests as [$method, $url]) {
        $this->{$method}($url)->assertRedirect(route('admin.login'));
    }

    // A customer logged in to the shop is a guest in the admin, which has its own login...
    $this->actingAs(User::factory()->create());

    foreach ($requests as [$method, $url]) {
        $this->{$method}($url)->assertRedirect(route('admin.login'));
    }

    // ...and is refused even when logged in there.
    $this->actingAs(User::factory()->create(), 'admin');

    foreach ($requests as [$method, $url]) {
        $this->{$method}($url)->assertForbidden();
    }

    expect(Expense::count())->toBe(1);
});

test('the dashboard works in an empty shop', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.home'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/dashboard')->has('months', 6)
            ->where('months.0.profit', 0)->where('stock.value', 0)->where('feedback.count', 0));
});

test('income counts orders that are delivered or paid, in the month of Cambodia', function () {
    $this->travelTo('2026-12-16 12:00:00');
    $customer = User::factory()->create();
    $order = function (OrderStatus $status, string $date, bool $paid = false) use ($customer): void {
        $order = orderFor($customer); // $10.00
        $order->forceFill(['status' => $status, 'created_at' => $date])->save();

        if ($paid) {
            $order->payment()->create(['tran_id' => "T{$order->id}", 'expires_at' => now(), 'paid_at' => now()]);
        }
    };

    $order(OrderStatus::Delivered, '2026-12-10 00:00:00');
    $order(OrderStatus::Confirmed, '2026-12-10 00:00:00', paid: true);
    $order(OrderStatus::Delivered, '2026-11-30 17:30:00'); // Already 1 December in Cambodia.
    $order(OrderStatus::Delivered, '2026-11-30 16:30:00');
    $order(OrderStatus::Shipped, '2026-12-10 00:00:00');
    $order(OrderStatus::Cancelled, '2026-12-10 00:00:00', paid: true);

    Expense::create(['spent_on' => '2026-12-01', 'category' => 'rent', 'amount' => 3500]);
    Expense::create(['spent_on' => '2026-11-30', 'category' => 'stock', 'amount' => 200]);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('months.0', ['month' => '2026-12', 'income' => 3000, 'expenses' => 3500, 'profit' => -500])
            ->where('months.1', ['month' => '2026-11', 'income' => 1000, 'expenses' => 200, 'profit' => 800])
            ->where('expected', 1000));
});

test('the dashboard shows stock and feedback', function () {
    $low = ProductVariant::factory()->create(['price' => 500, 'stock' => 2]);
    ProductVariant::factory()->create(['price' => 100, 'stock' => 50]);
    Review::create(['product_id' => $low->product_id, 'user_id' => User::factory()->create(['name' => 'Dara'])->id, 'rating' => 4, 'comment' => 'Good']);
    Review::create(['product_id' => $low->product_id, 'user_id' => User::factory()->create()->id, 'rating' => 5]);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stock.pieces', 52)->where('stock.value', 6000)->where('stock.low', 1)
            ->where('stock.lowest.0.id', $low->id)
            ->where('feedback.count', 2)->where('feedback.average', 4.5)
            ->where('feedback.latest.1.comment', 'Good')->where('feedback.latest.1.customer', 'Dara'));
});

test('admins add and delete expenses', function () {
    $this->actingAs(User::factory()->admin()->create());
    $today = now('Asia/Phnom_Penh')->toDateString();
    $form = ['spent_on' => $today, 'category' => 'marketing', 'amount' => '19.99', 'note' => 'Facebook'];

    $this->post(route('admin.expenses.store'), $form)->assertSessionHasNoErrors();
    $expense = Expense::sole();
    expect($expense->amount)->toBe(1999);

    $this->get(route('admin.expenses.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/expenses/index')->where('expenses.data.0.spent_on', $today)->where('expenses.data.0.note', 'Facebook'));

    foreach (['spent_on' => '2999-01-01', 'category' => 'x', 'amount' => '0'] as $field => $value) {
        $this->post(route('admin.expenses.store'), [$field => $value] + $form)->assertSessionHasErrors($field);
    }

    $this->delete(route('admin.expenses.destroy', $expense));
    expect(Expense::count())->toBe(0);
});
