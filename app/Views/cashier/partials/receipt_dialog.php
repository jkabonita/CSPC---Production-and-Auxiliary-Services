<div
    id="receipt-dialog"
    class="staff-modal hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="receipt-title"
>
    <div class="staff-modal-panel">
        <h2 id="receipt-title">Record official receipt</h2>
        <p id="receipt-description"></p>
        <form id="receipt-form">
            <div class="staff-field">
                <label for="receipt-number">Official receipt number</label
                ><input
                    id="receipt-number"
                    name="or_number"
                    required
                    maxlength="100"
                    autocomplete="off"
                    placeholder="Enter the issued OR number"
                /><small class="staff-muted">Verify the reference and amount before saving.</small>
            </div>
            <div
                id="receipt-error"
                class="staff-notice"
                data-type="error"
                role="alert"
                hidden
            ></div>
            <div class="staff-button-row">
                <button class="staff-button secondary" type="button" id="receipt-cancel">
                    Cancel</button
                ><button class="staff-button" type="submit" id="receipt-save">Save receipt</button>
            </div>
        </form>
    </div>
</div>
