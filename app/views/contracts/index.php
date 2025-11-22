<?php
// FILE: /app/views/contracts/index.php
?>
<div class="flex justify-between align-center mb-20">
    <h1>Contracts</h1>
    <a href="/contracts/create" class="btn btn-primary">+ Create Contract</a>
</div>

<!-- Filters -->
<div class="card mb-20">
    <form method="GET" action="/contracts">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <div class="form-group">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-input" value="<?php echo $this->e($filters['search']); ?>" placeholder="Contract number, title...">
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="draft" <?php echo $filters['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                    <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="pending_signature" <?php echo $filters['status'] === 'pending_signature' ? 'selected' : ''; ?>>Pending Signature</option>
                    <option value="expired" <?php echo $filters['status'] === 'expired' ? 'selected' : ''; ?>>Expired</option>
                </select>
            </div>
            <div style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
        </div>
    </form>
</div>

<!-- Contracts Table -->
<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Contract Number</th>
                <th>Title</th>
                <th>Type</th>
                <th>Party</th>
                <th>Status</th>
                <th>End Date</th>
                <th>Value</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($contracts)): ?>
            <tr>
                <td colspan="8" class="text-center">No contracts found</td>
            </tr>
            <?php else: ?>
                <?php foreach ($contracts as $contract): ?>
                <tr>
                    <td>
                        <a href="/contracts/<?php echo $contract['id']; ?>" style="color: var(--primary-color); text-decoration: none;">
                            <?php echo $this->e($contract['contract_number']); ?>
                        </a>
                    </td>
                    <td><?php echo $this->e($contract['title']); ?></td>
                    <td><?php echo $this->e($contract['contract_type']); ?></td>
                    <td><?php echo $this->e($contract['primary_party_name'] ?? 'N/A'); ?></td>
                    <td>
                        <span class="badge badge-<?php
                            echo $contract['status'] === 'active' ? 'success' :
                                ($contract['status'] === 'expired' ? 'danger' : 'info');
                        ?>">
                            <?php echo $this->e($contract['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $this->e($contract['end_date'] ?? 'N/A'); ?></td>
                    <td>
                        <?php if ($contract['contract_value']): ?>
                            <?php echo $this->e($contract['currency']); ?> <?php echo number_format($contract['contract_value'], 2); ?>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="/contracts/<?php echo $contract['id']; ?>" class="btn btn-sm btn-primary">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $currentPage): ?>
                <span class="active"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="?page=<?php echo $i; ?><?php echo $filters['search'] ? '&search=' . urlencode($filters['search']) : ''; ?><?php echo $filters['status'] ? '&status=' . urlencode($filters['status']) : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
