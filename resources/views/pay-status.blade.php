@extends('layouts.base')
@section('title', 'Payment status · '.$order->order_no)

@php
    $merchant = $order->user->displayName();
    $amount = number_format($order->amount, 2);

    // [label, badge classes, explanation]
    [$label, $badge, $explain] = match ($order->status) {
        'paid' => ['Paid', 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'Your payment has been confirmed. Thank you!'],
        'review' => ['Pending confirmation', 'bg-amber-50 text-amber-800 ring-amber-200',
            "We've received your payment details. {$merchant} is confirming the payment with their bank; this page updates automatically once it's confirmed."],
        'expired' => ['Expired', 'bg-slate-100 text-slate-600 ring-slate-200',
            "This payment link has expired. If money was debited from your account, don't pay again; contact {$merchant} with your UTR."],
        'failed' => ['Failed', 'bg-red-50 text-red-700 ring-red-200',
            "The payment could not be completed. If money was debited, contact {$merchant}."],
        default => ['Awaiting payment', 'bg-sky-50 text-sky-700 ring-sky-200',
            "We haven't received a payment for this order yet."],
    };

    // Timeline: [title, time or null, done?]
    $steps = [
        ['Order created', $order->created_at, true],
        ['Payment details submitted', $order->utr_submitted_at, $order->utr_submitted_at !== null || $order->status === 'paid'],
        ['Payment confirmed', $order->paid_at, $order->status === 'paid'],
    ];
@endphp

@push('head')
<meta name="robots" content="noindex">
<link rel="stylesheet" href="{{ asset('css/pay.css') }}">
@endpush

@section('body')
<div class="min-h-full bg-slate-100 flex flex-col">
    <div class="flex-1 flex items-center justify-center p-4 sm:p-8">
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-pop ring-1 ring-slate-200 overflow-hidden">

            {{-- Header --}}
            <div class="relative bg-slate-950 text-white px-6 py-6 sm:px-8 overflow-hidden">
                <div class="hero-gradient absolute inset-0 opacity-50"></div>
                <div class="relative flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-avatar :name="$merchant" size="w-11 h-11 text-base" class="!bg-white/10 !text-white ring-1 ring-white/20" />
                        <div class="min-w-0">
                            <div class="text-xs text-slate-400">Payment status board</div>
                            <div class="font-semibold truncate">{{ $merchant }}</div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs uppercase tracking-wider text-slate-400">Amount</div>
                        <div class="text-2xl font-bold tracking-tight tabular-nums">₹{{ $amount }}</div>
                    </div>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                {{-- Status --}}
                <div class="flex items-center justify-between gap-4">
                    <h1 class="text-lg font-semibold text-slate-900">Payment status</h1>
                    <span id="status-badge" data-status="{{ $order->status }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold ring-1 {{ $badge }}">
                        @if (in_array($order->status, ['pending', 'review']))
                            <svg class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        @endif
                        {{ $label }}
                    </span>
                </div>
                <p class="mt-2 text-sm text-slate-500">{{ $explain }}</p>

                @if ($order->status === 'pending' && $order->review_note)
                    <div class="mt-4 flex items-start gap-2 rounded-lg bg-red-50 ring-1 ring-red-200 px-3 py-2 text-sm text-red-700">
                        <x-icon name="alert" class="w-5 h-5" />
                        <div><b>Your last UTR couldn't be verified.</b> {{ $order->review_note }}</div>
                    </div>
                @endif

                {{-- Order details --}}
                <h2 class="mt-8 text-xs font-bold uppercase tracking-wider text-slate-500">Order details</h2>
                <dl class="mt-3 rounded-xl bg-slate-50 ring-1 ring-slate-200 divide-y divide-slate-200 text-sm">
                    <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-500">Order ID</dt><dd class="font-mono text-xs font-medium text-slate-900 truncate">{{ $order->order_no }}</dd></div>
                    @if ($order->note)
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-500">Reference</dt><dd class="font-medium text-slate-900 truncate">{{ $order->note }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-500">Amount</dt><dd class="font-medium text-slate-900 tabular-nums">₹{{ $amount }}</dd></div>
                    <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-500">Paid to</dt><dd class="font-medium text-slate-900 truncate">{{ $merchant }}</dd></div>
                    @if ($order->paymentAccount->upi_id)
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-500">UPI ID</dt><dd class="font-mono text-xs font-medium text-slate-900 truncate">{{ $order->paymentAccount->upi_id }}</dd></div>
                    @endif
                    @if ($order->customer_name)
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-500">Customer</dt><dd class="font-medium text-slate-900 truncate">{{ $order->customer_name }}</dd></div>
                    @endif
                    @if ($order->utr || $order->customer_utr)
                        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-500">UTR</dt><dd class="font-mono font-medium text-slate-900">{{ $order->utr ?: $order->customer_utr }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-slate-500">Status</dt><dd class="font-semibold text-slate-900">{{ $label }}</dd></div>
                </dl>

                {{-- Timeline --}}
                <h2 class="mt-8 text-xs font-bold uppercase tracking-wider text-slate-500">Progress</h2>
                <ol class="mt-3 space-y-4">
                    @foreach ($steps as [$title, $at, $done])
                        <li class="flex items-start gap-3">
                            <span @class([
                                'mt-0.5 grid place-items-center w-6 h-6 rounded-full shrink-0',
                                'bg-emerald-500 text-white' => $done,
                                'bg-white ring-2 ring-slate-200 text-slate-300' => ! $done,
                            ])>
                                @if ($done)<x-icon name="check" class="w-3.5 h-3.5" />@endif
                            </span>
                            <div class="text-sm">
                                <div @class(['font-medium', 'text-slate-900' => $done, 'text-slate-400' => ! $done])>{{ $title }}</div>
                                <div class="text-xs text-slate-500">{{ $at ? $at->format('d M Y, h:i A') : ($done ? '' : 'Waiting…') }}</div>
                            </div>
                        </li>
                    @endforeach
                </ol>

                {{-- Actions --}}
                <div class="mt-8 space-y-3">
                    @if ($returnUrl)
                        <a href="{{ $returnUrl }}" class="btn btn-primary btn-lg w-full">Continue to {{ $merchant }}</a>
                    @endif
                    @if ($order->status === 'pending')
                        <a href="{{ route('pay.show', $order) }}" class="btn btn-primary btn-lg w-full">Go to payment page</a>
                    @else
                        <a href="{{ route('pay.show', $order) }}" class="btn btn-secondary w-full">Back to payment page</a>
                    @endif
                </div>

                @if (in_array($order->status, ['pending', 'review']))
                    <p class="mt-6 text-center text-xs text-slate-400">This page refreshes automatically. You can bookmark it to check your status later.</p>
                @endif
            </div>
        </div>
    </div>

    <footer class="pb-6 flex flex-col items-center gap-2 text-xs text-slate-400">
        <div class="flex items-center gap-1.5"><x-icon name="lock" class="w-3.5 h-3.5" /> Secured by <span class="font-semibold text-slate-500">{{ config('app.name') }}</span></div>
        <div>Payments go directly to the merchant's bank account via UPI.</div>
    </footer>
</div>
@endsection

@if (in_array($order->status, ['pending', 'review']))
@push('scripts')
<script nonce="{{ $csp_nonce }}">
(() => {
    const initialStatus = @json($order->status);
    const statusUrl = @json(route('pay.status', $order));

    // Reload this board (not the checkout page) as soon as the status changes.
    const poll = async () => {
        try {
            const res = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                if (data.status !== initialStatus) {
                    window.location.reload();
                    return;
                }
            }
        } catch (e) {}
        setTimeout(poll, 5000);
    };
    setTimeout(poll, 5000);
})();
</script>
@endpush
@endif
