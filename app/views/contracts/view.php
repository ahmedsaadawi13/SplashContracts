<?php
// FILE: /app/views/contracts/view.php
?>
<div class="flex justify-between align-center mb-20">
    <h1><?php echo $this->e($contract['contract_number']); ?></h1>
    <div class="flex gap-10">
        <span class="badge badge-<?php
            echo $contract['status'] === 'active' ? 'success' :
                ($contract['status'] === 'expired' ? 'danger' : 'info');
        ?>" style="padding: 10px 20px; font-size: 14px;">
            <?php echo $this->e(strtoupper($contract['status'])); ?>
        </span>
    </div>
</div>

<!-- Contract Details -->
<div class="card">
    <div class="card-header">Contract Information</div>
    <table style="width: 100%;">
        <tr>
            <td style="padding: 10px; font-weight: 600; width: 200px;">Title:</td>
            <td style="padding: 10px;"><?php echo $this->e($contract['title']); ?></td>
        </tr>
        <tr>
            <td style="padding: 10px; font-weight: 600;">Type:</td>
            <td style="padding: 10px;"><?php echo $this->e($contract['contract_type']); ?></td>
        </tr>
        <tr>
            <td style="padding: 10px; font-weight: 600;">Primary Party:</td>
            <td style="padding: 10px;"><?php echo $this->e($contract['primary_party_name'] ?? 'N/A'); ?></td>
        </tr>
        <tr>
            <td style="padding: 10px; font-weight: 600;">Owner:</td>
            <td style="padding: 10px;">
                <?php echo $this->e(($contract['owner_first_name'] ?? '') . ' ' . ($contract['owner_last_name'] ?? 'N/A')); ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 10px; font-weight: 600;">Start Date:</td>
            <td style="padding: 10px;"><?php echo $this->e($contract['start_date'] ?? 'N/A'); ?></td>
        </tr>
        <tr>
            <td style="padding: 10px; font-weight: 600;">End Date:</td>
            <td style="padding: 10px;"><?php echo $this->e($contract['end_date'] ?? 'N/A'); ?></td>
        </tr>
        <tr>
            <td style="padding: 10px; font-weight: 600;">Contract Value:</td>
            <td style="padding: 10px;">
                <?php if ($contract['contract_value']): ?>
                    <?php echo $this->e($contract['currency']); ?> <?php echo number_format($contract['contract_value'], 2); ?>
                <?php else: ?>
                    N/A
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 10px; font-weight: 600;">Created:</td>
            <td style="padding: 10px;"><?php echo $this->e($contract['created_at']); ?></td>
        </tr>
    </table>
</div>

<!-- Contract Documents -->
<div class="card">
    <div class="card-header">Documents</div>
    <?php if (empty($documents)): ?>
        <p>No documents uploaded yet.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Filename</th>
                    <th>Type</th>
                    <th>Size</th>
                    <th>Version</th>
                    <th>Uploaded</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $doc): ?>
                <tr>
                    <td><?php echo $this->e($doc['original_filename']); ?></td>
                    <td><?php echo $this->e($doc['document_type']); ?></td>
                    <td><?php echo FileUpload::formatSize($doc['file_size']); ?></td>
                    <td>v<?php echo $doc['version_number']; ?></td>
                    <td><?php echo $this->e($doc['created_at']); ?></td>
                    <td>
                        <a href="/contracts/download/<?php echo $doc['id']; ?>" class="btn btn-sm btn-primary">Download</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Contract Parties -->
<?php if (!empty($contractParties)): ?>
<div class="card">
    <div class="card-header">Associated Parties</div>
    <table class="table">
        <thead>
            <tr>
                <th>Party Name</th>
                <th>Type</th>
                <th>Role</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contractParties as $cp): ?>
            <tr>
                <td><?php echo $this->e($cp['name']); ?></td>
                <td><?php echo $this->e($cp['type']); ?></td>
                <td><?php echo $this->e($cp['role'] ?? 'N/A'); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
