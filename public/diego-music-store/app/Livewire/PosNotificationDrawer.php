<?php

namespace App\Livewire;

use App\Filament\Resources\StockTransferResource;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\EmployeeTask;
use App\Models\StockTransfer;
use Livewire\Component;

class PosNotificationDrawer extends Component
{
    public function markAsRead($notificationId)
    {
        $notification = auth()->user()->notifications()->find($notificationId);
        if ($notification) {
            $notification->markAsRead();
        }
    }

    public function completeTask($notificationId, $taskId)
    {
        $task = EmployeeTask::find($taskId);
        if (! $task) {
            $this->markAsRead($notificationId);
            return;
        }

        // Announcements never require camera completion; simply mark as read.
        if ($task->isAnnouncement()) {
            $this->markAsRead($notificationId);
            return;
        }

        // Do NOT mark task notification as read before live camera photo proof is actually submitted.
        if (in_array($task->status, ['pending', 'rejected'], true)) {
            return $this->redirect('/pos/employee-tasks?complete_task=' . $task->id);
        }

        $this->markAsRead($notificationId);
    }

    public function markAllAsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = auth()->user();
        if (!$user) {
            return <<<'HTML'
<div></div>
HTML;
        }

        $unreadNotifications = $user->unreadNotifications;

        try {
            $activeBranchId = BranchHelper::getActiveBranchId();
        } catch (\Throwable $e) {
            $activeBranchId = null;
        }

        // Incoming inter-branch stock transfers strictly for the active receiving branch
        $incomingTransfers = $activeBranchId
            ? StockTransfer::query()
                ->with(['fromBranch', 'toBranch'])
                ->withCount('items')
                ->where('to_branch_id', $activeBranchId)
                ->whereIn('status', ['IN_TRANSIT', 'APPROVED'])
                ->latest('in_transit_at')
                ->latest('id')
                ->get()
            : collect();

        $unreadCount = $unreadNotifications->count() + $incomingTransfers->count();

        // Separate notifications by type logic
        $productNotifications = $unreadNotifications->where('data.type', 'produk');
        $taskNotifications = $unreadNotifications->where('data.type', '!=', 'produk');

        $canOpenTransfer = PermissionHelper::canAccessBackofficeFeature($user, 'bo.stock_transfers.view');

        $this->dispatch('notifications-updated', count: $unreadCount);

        return view('livewire.pos-notification-drawer', [
            'unreadCount' => $unreadCount,
            'dbUnreadCount' => $unreadNotifications->count(),
            'productNotifications' => $productNotifications,
            'taskNotifications' => $taskNotifications,
            'incomingTransfers' => $incomingTransfers,
            'canOpenTransfer' => $canOpenTransfer,
            'transferUrlResolver' => fn (StockTransfer $transfer): string => StockTransferResource::getUrl('index') . '?tableSearch=' . urlencode($transfer->transfer_number),
        ]);
    }
}
