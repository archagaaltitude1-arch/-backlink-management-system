@foreach ($order->items as $item)
    @php
        $assignmentStatus = $item->assignment?->status;
        $assignee = $item->assignment?->staff?->name;
        $assignmentLabel = match ($assignmentStatus) {
            'assigned' => 'Assigned to '.$assignee,
            'in_progress' => 'In progress with '.$assignee,
            'published' => 'Waiting for customer approval · '.$assignee,
            'completed' => 'Approved · '.$assignee,
            default => 'Needs SEO staff',
        };
    @endphp
    <form method="POST" action="{{ route('admin.orders.assign', [$order, $item]) }}" class="{{ $formClass ?? 'grid gap-3 px-5 py-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_16rem_auto] lg:items-end' }}">
        @csrf
        <div class="min-w-0">
            <p class="font-medium">{{ $item->item_name }}</p>
            <p class="mt-1 text-xs text-navy/60">{{ $assignmentLabel }}</p>
        </div>
        <div>
            <label for="{{ $inputPrefix ?? 'staff' }}-{{ $item->id }}" class="text-sm font-medium">SEO staff</label>
            <select id="{{ $inputPrefix ?? 'staff' }}-{{ $item->id }}" name="staff_id" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30" @disabled($staff->isEmpty())>
                @forelse ($staff as $member)
                    <option value="{{ $member->id }}" @selected($item->assignment?->staff_id === $member->id)>{{ $member->name }}</option>
                @empty
                    <option value="">No active SEO staff</option>
                @endforelse
            </select>
        </div>
        <button type="submit" class="btn-navy" @disabled($staff->isEmpty())>{{ $assignee ? 'Reassign' : 'Assign to SEO staff' }}</button>
    </form>
@endforeach
