<?php
// FILE: /app/views/contracts/create.php
?>
<h1>Create Contract</h1>

<div class="card">
    <form method="POST" action="/contracts/create">
        <input type="hidden" name="csrf_token" value="<?php echo $this->e($csrf_token); ?>">

        <div class="form-group">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-input" required>
        </div>

        <div class="form-group">
            <label class="form-label">Contract Type *</label>
            <input type="text" name="contract_type" class="form-input" placeholder="e.g., Service Agreement, NDA, Employment" required>
        </div>

        <div class="form-group">
            <label class="form-label">Primary Party</label>
            <select name="primary_party_id" class="form-select">
                <option value="">Select Party</option>
                <?php foreach ($parties as $party): ?>
                    <option value="<?php echo $party['id']; ?>">
                        <?php echo $this->e($party['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">Contract Owner</label>
            <select name="owner_user_id" class="form-select">
                <option value="">Current User</option>
                <?php foreach ($owners as $owner): ?>
                    <option value="<?php echo $owner['id']; ?>">
                        <?php echo $this->e($owner['first_name'] . ' ' . $owner['last_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label class="form-label">Start Date *</label>
                <input type="date" name="start_date" class="form-input" required>
            </div>

            <div class="form-group">
                <label class="form-label">End Date *</label>
                <input type="date" name="end_date" class="form-input" required>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
            <div class="form-group">
                <label class="form-label">Contract Value</label>
                <input type="number" step="0.01" name="contract_value" class="form-input">
            </div>

            <div class="form-group">
                <label class="form-label">Currency</label>
                <select name="currency" class="form-select">
                    <option value="USD">USD</option>
                    <option value="EUR">EUR</option>
                    <option value="GBP">GBP</option>
                </select>
            </div>
        </div>

        <div class="flex gap-10">
            <button type="submit" class="btn btn-primary">Create Contract</button>
            <a href="/contracts" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
