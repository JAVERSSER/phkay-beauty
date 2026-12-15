<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $product_variant_id
 * @property string $product_name
 * @property string $variant_name
 * @property int $price
 * @property int $quantity
 */
#[Fillable(['product_variant_id', 'product_name', 'variant_name', 'price', 'quantity'])]
class OrderItem extends Model {}
