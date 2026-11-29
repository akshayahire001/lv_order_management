<x-mail::message>
# Thank you for your order, {{ $customerName }}!

We have received your order **#{{ $order->id }}** and it is currently **{{ $order->status->value }}**.

<x-mail::table>
| Product | SKU | Qty | Unit price | Total |
|:--------|:----|----:|-----------:|------:|
@foreach ($order->items as $item)
| {{ $item->product_name }} | {{ $item->product_sku }} | {{ $item->quantity }} | {{ $item->unit_price }} | {{ $item->line_total }} |
@endforeach
</x-mail::table>

**Order total: {{ $order->total }}**

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
