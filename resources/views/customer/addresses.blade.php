@extends('layouts.customer')

@section('title', 'Billing Addresses')

@section('content')
    @php
        $addressFields = [
            'label' => ['Label', 'Enter a label', ''],
            'full_name' => ['Full name', 'Enter your name', ''],
            'company' => ['Company', 'Enter company', 'col-span-2'],
            'address_line_1' => ['Street', 'Enter street', 'col-span-2'],
            'address_line_2' => ['Suite', 'Enter suite', 'col-span-2'],
            'city' => ['City', 'Enter city', ''],
            'state' => ['State', 'Enter state', ''],
            'postal_code' => ['Postal code', 'Enter code', ''],
            'country' => ['Country', 'Enter country', ''],
        ];
    @endphp
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold tracking-wider text-brand uppercase">My account</p>
                <h1 class="mt-2 text-3xl font-semibold">Billing addresses</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-navy/60">These addresses appear on invoices. Mark one as the default so it is used automatically.</p>
            </div>
            <p class="rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-navy shadow-[0_8px_20px_-16px_rgba(21,32,41,0.6)] ring-1 ring-[#E6E8EB]">{{ $addresses->count() }} saved</p>
        </div>
        @if (session('success'))
            <div class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        <section class="panel overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E8EB] px-5 py-4">
                <h2 class="text-lg font-semibold">Add a billing address</h2>
                <p class="text-sm text-navy/55">Shown on invoices</p>
            </div>
            <form method="POST" action="{{ route('customer.addresses.store') }}" class="grid grid-cols-2 gap-3 p-5 lg:grid-cols-4">
                @csrf
                @foreach ($addressFields as $name => [$label, $placeholder, $span])
                    <div @class([$span => $span !== ''])>
                        <label class="text-xs font-medium" for="new-{{ $name }}">{{ $label }}</label>
                        <input id="new-{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" placeholder="{{ $placeholder }}" @if (! in_array($name, ['company', 'address_line_2', 'state'], true)) required @endif @if ($name === 'country') maxlength="2" @endif class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2 text-sm">
                    </div>
                @endforeach
                <label class="col-span-2 flex items-center gap-2 text-sm"><input name="is_default" type="checkbox" value="1" class="rounded border-navy/30 text-brand focus:ring-brand">Set as default</label>
                <div class="col-span-2 lg:text-right"><button class="btn-primary w-full sm:w-auto" type="submit">Save address</button></div>
            </form>
        </section>

        <section class="space-y-4" aria-label="Saved billing addresses">
                @forelse ($addresses as $address)
                    <article @class(['panel overflow-hidden', 'ring-2 ring-[#FF4917]/25' => $address->is_default])>
                        <div class="flex items-start gap-4 p-5 sm:p-6">
                            <span @class(['grid h-11 w-11 shrink-0 place-items-center rounded-2xl', 'bg-[#152029] text-white' => $address->is_default, 'bg-[#FFF4EF] text-[#D63A10]' => ! $address->is_default]) aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.4"/></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-semibold">{{ $address->label }}</h2>
                                    @if ($address->is_default)
                                        <span class="rounded-full bg-[#FFF1EC] px-2.5 py-0.5 text-[11px] font-semibold tracking-wide text-[#D63A10] uppercase">Default</span>
                                    @endif
                                </div>
                                @if ($address->company)
                                    <p class="mt-1 text-sm text-navy/55">{{ $address->company }}</p>
                                @endif
                                <p class="mt-3 text-sm leading-6 text-navy">
                                    <span class="font-semibold">{{ $address->full_name }}</span><br>
                                    {{ $address->address_line_1 }}
                                    @if ($address->address_line_2)
                                        <br>{{ $address->address_line_2 }}
                                    @endif
                                    <br>{{ collect([$address->city, $address->state, $address->postal_code])->filter()->implode(', ') }}
                                </p>
                                @if ($address->country)
                                    <p class="mt-3 inline-flex rounded-full bg-[#F4F6F8] px-2.5 py-1 text-[11px] font-semibold tracking-[0.14em] text-navy/70 uppercase">{{ $address->country }}</p>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('customer.addresses.destroy', $address) }}">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-full px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-50" type="submit">Remove</button>
                            </form>
                        </div>
                        <details class="group border-t border-[#E6E8EB] bg-[#F8F9FB]">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 text-sm font-semibold text-[#152029] sm:px-6 [&::-webkit-details-marker]:hidden">
                                <span>Edit address</span>
                                <span class="text-xs font-medium text-navy/45 group-open:hidden">Show form</span>
                                <span class="hidden text-xs font-medium text-navy/45 group-open:inline">Hide form</span>
                            </summary>
                            <form method="POST" action="{{ route('customer.addresses.update', $address) }}" class="grid grid-cols-2 gap-3 px-5 pb-5 sm:px-6 lg:grid-cols-4">
                                @csrf
                                @method('PATCH')
                                @foreach ($addressFields as $name => [$label, $placeholder, $span])
                                    <div @class([$span => $span !== ''])>
                                        <label class="text-xs font-medium" for="{{ $name }}-{{ $address->id }}">{{ $label }}</label>
                                        <input id="{{ $name }}-{{ $address->id }}" name="{{ $name }}" value="{{ $address->{$name} }}" placeholder="{{ $placeholder }}" @if (! in_array($name, ['company', 'address_line_2', 'state'], true)) required @endif @if ($name === 'country') maxlength="2" @endif class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2 text-sm">
                                    </div>
                                @endforeach
                                <label class="col-span-2 flex items-center gap-2 text-sm"><input name="is_default" type="checkbox" value="1" @checked($address->is_default) class="rounded border-navy/30 text-brand focus:ring-brand">Set as default</label>
                                <div class="col-span-2 lg:text-right"><button class="btn-navy" type="submit">Save changes</button></div>
                            </form>
                        </details>
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-[#E6E8EB] bg-white/70 px-5 py-6 text-center text-sm text-navy/55">No billing addresses saved yet.</p>
                @endforelse
            </section>
    </div>
@endsection
