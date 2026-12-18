<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;

class CustomerOrderTracking
{
    /**
     * @var list<array{label: string, description: string}>
     */
    private const STAGES = [
        ['label' => 'Order placed', 'description' => 'We received your order'],
        ['label' => 'Accepted', 'description' => 'Approved by our team'],
        ['label' => 'In progress', 'description' => 'Placement work is underway'],
        ['label' => 'On the way', 'description' => 'Your link is published'],
        ['label' => 'Delivered', 'description' => 'Placement approved'],
    ];

    /**
     * @return array{
     *     order: Order,
     *     label: string,
     *     payment_label: string,
     *     current_step: int,
     *     progress_percent: int,
     *     started_count: int,
     *     live_count: int,
     *     delivered_count: int,
     *     placement_count: int,
     *     needs_payment: bool,
     *     placements: list<array<string, mixed>>,
     *     milestones: list<array<string, mixed>>
     * }
     */
    public function present(Order $order): array
    {
        $placements = $order->items->map(fn (OrderItem $item): array => $this->presentPlacement($order, $item))->values()->all();
        $placementCount = count($placements);
        $currentStep = $placementCount > 0
            ? min(array_column($placements, 'current_step'))
            : 0;
        $startedCount = count(array_filter($placements, fn (array $placement): bool => $placement['current_step'] >= 2));
        $liveCount = count(array_filter($placements, fn (array $placement): bool => $placement['current_step'] >= 3));
        $deliveredCount = count(array_filter($placements, fn (array $placement): bool => $placement['current_step'] >= 4));
        $accepted = in_array($order->order_status, ['processing', 'completed'], true) && $order->payment_status === 'paid';
        $needsPayment = in_array($order->payment_status, ['pending', 'failed'], true);
        $allDelivered = $placementCount > 0 && $deliveredCount === $placementCount;

        $label = match (true) {
            $needsPayment => $order->payment_status === 'failed' ? 'Payment failed' : 'Payment required',
            $allDelivered => 'Delivered',
            $order->order_status === 'awaiting_approval' => 'Awaiting admin approval',
            $liveCount > 0 => $liveCount.' of '.$placementCount.' placements live',
            $startedCount > 0 => 'Placement work in progress',
            $accepted => 'Order accepted',
            default => 'Order placed',
        };

        return [
            'order' => $order,
            'label' => $label,
            'payment_label' => ucfirst(str_replace('_', ' ', $order->payment_status)),
            'current_step' => $currentStep,
            'progress_percent' => (int) round(($currentStep / (count(self::STAGES) - 1)) * 100),
            'started_count' => $startedCount,
            'live_count' => $liveCount,
            'delivered_count' => $deliveredCount,
            'placement_count' => $placementCount,
            'needs_payment' => $needsPayment,
            'placements' => $placements,
            'milestones' => $this->milestones($currentStep, $order),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPlacement(Order $order, OrderItem $item): array
    {
        $assignmentStatus = $item->assignment?->status;
        $project = $item->project;
        $article = $item->article;
        $projectStatus = $project?->status;
        $articleStatus = $article?->status;

        $accepted = in_array($order->order_status, ['processing', 'completed'], true) && $order->payment_status === 'paid';
        $started = in_array($assignmentStatus, ['in_progress', 'published', 'completed'], true)
            || in_array($projectStatus, ['processing', 'published', 'completed'], true)
            || in_array($articleStatus, ['pending_admin', 'in_review', 'corrections_requested', 'rejected', 'admin_approved', 'published'], true);
        $liveUrl = filled($project?->published_url) ? $project->published_url : $article?->viewUrl();
        $delivered = $project?->verification_status === 'approved' || $projectStatus === 'completed';
        $currentStep = match (true) {
            $delivered => 4,
            filled($liveUrl) => 3,
            $started => 2,
            $accepted => 1,
            default => 0,
        };
        $websiteName = $item->website?->website_name
            ?? $item->website?->domain
            ?? $project?->name
            ?? $item->item_name;
        $eventTimes = [
            $order->created_at,
            null,
            null,
            $article?->published_at,
            $project?->completed_at,
        ];
        $waitingMessage = match ($currentStep) {
            0 => $order->payment_status !== 'paid' ? 'Complete payment to begin tracking.' : 'Waiting for admin approval.',
            1 => 'Waiting for the placement work to start.',
            2 => 'Waiting for publication and a live URL.',
            3 => 'Review this live placement to complete delivery.',
            default => 'All placement milestones are complete.',
        };

        return [
            'item' => $item,
            'name' => $websiteName,
            'current_step' => $currentStep,
            'status_label' => self::STAGES[$currentStep]['label'],
            'live_url' => $liveUrl,
            'needs_review' => $currentStep === 3 && $project?->verification_status === 'pending',
            'latest_milestone' => self::STAGES[$currentStep]['label'],
            'latest_milestone_time' => $eventTimes[$currentStep],
            'waiting_message' => $waitingMessage,
            'milestones' => $this->milestones($currentStep, $order, $eventTimes),
        ];
    }

    /**
     * @param  list<mixed>|null  $eventTimes
     * @return list<array{label: string, description: string, state: string, time: mixed, time_label: string}>
     */
    private function milestones(int $currentStep, Order $order, ?array $eventTimes = null): array
    {
        $eventTimes ??= [$order->created_at, null, null, null, null];

        return array_map(function (array $stage, int $index) use ($currentStep, $eventTimes): array {
            $state = $index < $currentStep ? 'complete' : ($index === $currentStep ? 'current' : 'upcoming');
            $time = $eventTimes[$index] ?? null;
            $timeLabel = $state === 'upcoming'
                ? 'Waiting'
                : ($time ? $time->format('M j, Y g:i A') : 'Time not recorded');

            return [...$stage, 'state' => $state, 'time' => $time, 'time_label' => $timeLabel];
        }, self::STAGES, array_keys(self::STAGES));
    }
}
