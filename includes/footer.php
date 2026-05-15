        </main>
    </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<!-- Toast notification -->
<div class="toast" id="toast"></div>

<!-- Generic Confirm Modal -->
<div class="modal-backdrop" id="confirmModal" style="display:none;">
    <div class="modal" style="max-width:420px;">
        <div class="modal-header">
            <h3 class="modal-title" id="confirmTitle">Confirm Action</h3>
        </div>
        <div class="modal-body">
            <p id="confirmMessage">Are you sure?</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeConfirmModal()">Cancel</button>
            <button class="btn btn-danger" id="confirmBtn">Delete</button>
        </div>
    </div>
</div>

</body>
</html>
