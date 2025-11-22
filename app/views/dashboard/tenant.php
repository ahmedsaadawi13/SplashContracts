<?php
// FILE: /app/views/dashboard/tenant.php
?>
<h1>Dashboard</h1>

<?php if (isset($currentTenant)): ?>
<p>Welcome to <?php echo $this->e($currentTenant['name']); ?></p>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="card-stats">
    <div class="stat-card">
        <div class="stat-label">Total Contracts</div>
        <div class="stat-value"><?php echo intval($stats['total_contracts']); ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Active Contracts</div>
        <div class="stat-value"><?php echo intval($stats['active_contracts']); ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Expiring in 30 Days</div>
        <div class="stat-value"><?php echo intval($stats['expiring_30_days']); ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Pending Signature</div>
        <div class="stat-value"><?php echo intval($stats['pending_signature']); ?></div>
    </div>
</div>

<!-- Pending Approvals -->
<?php if (!empty($pendingApprovals)): ?>
<div class="card">
    <div class="card-header">Pending Approvals</div>
    <table class="table">
        <thead>
            <tr>
                <th>Contract Number</th>
                <th>Title</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pendingApprovals as $approval): ?>
            <tr>
                <td><?php echo $this->e($approval['contract_number']); ?></td>
                <td><?php echo $this->e($approval['title']); ?></td>
                <td><span class="badge badge-warning"><?php echo $this->e($approval['contract_status']); ?></span></td>
                <td>
                    <a href="/contracts/<?php echo $approval['contract_id']; ?>" class="btn btn-sm btn-primary">Review</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Expiring Contracts -->
<?php if (!empty($expiringContracts)): ?>
<div class="card">
    <div class="card-header">Contracts Expiring Soon</div>
    <table class="table">
        <thead>
            <tr>
                <th>Contract Number</th>
                <th>Title</th>
                <th>Party</th>
                <th>End Date</th>
                <th>Owner</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($expiringContracts as $contract): ?>
            <tr>
                <td>
                    <a href="/contracts/<?php echo $contract['id']; ?>">
                        <?php echo $this->e($contract['contract_number']); ?>
                    </a>
                </td>
                <td><?php echo $this->e($contract['title']); ?></td>
                <td><?php echo $this->e($contract['primary_party_name'] ?? 'N/A'); ?></td>
                <td><?php echo $this->e($contract['end_date']); ?></td>
                <td><?php echo $this->e(($contract['owner_first_name'] ?? '') . ' ' . ($contract['owner_last_name'] ?? '')); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
